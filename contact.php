<?php
/**
 * Contact page and form handler.
 *
 * Security: CSRF token, honeypot field, submit-timing check, session rate limit,
 * server-side validation, PDO prepared statement, and a plain-text email
 * notification. Inquiries are always stored in MySQL before mail is attempted.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$serviceOptions = service_interest_options();
$budgetOptions = budget_options();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $returnTo = (($_POST['return_to'] ?? 'contact') === 'home') ? 'home' : 'contact';
    $redirectBack = $returnTo === 'home' ? url() . '#contact' : url('contact') . '#contact-form';

    $raw = static function (string $key): string {
        $value = $_POST[$key] ?? '';
        return is_string($value) ? trim($value) : '';
    };

    // Honeypot: bots that fill the hidden "website" field get a silent success.
    if ($raw('website') !== '') {
        flash('success', 'Thank you. Your inquiry has been received.');
        redirect(url('contact') . '#contact-form');
    }

    $old = [
        'name'             => mb_substr($raw('name'), 0, 120),
        'email'            => mb_substr($raw('email'), 0, 200),
        'phone'            => mb_substr($raw('phone'), 0, 40),
        'company'          => mb_substr($raw('company'), 0, 140),
        'service_interest' => mb_substr($raw('service_interest'), 0, 80),
        'budget_range'     => mb_substr($raw('budget_range'), 0, 40),
        'message'          => mb_substr($raw('message'), 0, 6000),
        'consent'          => $raw('consent') === '1' ? '1' : '',
    ];

    $errors = [];

    $csrf = $_POST['csrf_token'] ?? null;
    if (!verify_csrf(is_string($csrf) ? $csrf : null)) {
        $errors['form'] = 'Your session expired for security reasons. Please check your details and submit the form again.';
    }

    $startedAt = (int) ($_POST['form_started_at'] ?? 0);
    if ($errors === [] && ($startedAt <= 0 || (time() - $startedAt) < 2 || (time() - $startedAt) > 86400)) {
        $errors['form'] = 'Please take a moment to check your details, then submit the form again.';
    }

    if ($errors === [] && isset($_SESSION['last_inquiry_at']) && (time() - (int) $_SESSION['last_inquiry_at']) < 20) {
        $errors['form'] = 'Please wait a few seconds before sending another inquiry.';
    }

    $name = $old['name'];
    if ($name === '' || mb_strlen($name) < 2 || mb_strlen($name) > 100 || preg_match('/[\r\n\t]/', $name) === 1) {
        $errors['name'] = 'Please enter your full name (2–100 characters).';
    }

    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($old['email']) > 190) {
        $errors['email'] = 'Please enter a valid email address, for example you@company.co.ke.';
    }

    if ($old['phone'] !== '' && preg_match('/^[0-9+().\-\s]{5,30}$/', $old['phone']) !== 1) {
        $errors['phone'] = 'Please enter a valid phone number, or leave this field blank.';
    }

    if (mb_strlen($old['company']) > 120) {
        $errors['company'] = 'Company name is too long (maximum 120 characters).';
    }

    if ($old['service_interest'] === '' || !array_key_exists($old['service_interest'], $serviceOptions)) {
        $errors['service_interest'] = 'Please choose the service you are interested in.';
    }

    if ($old['budget_range'] === '' || !array_key_exists($old['budget_range'], $budgetOptions)) {
        $errors['budget_range'] = 'Please choose an indicative budget range.';
    }

    $messageLength = mb_strlen($old['message']);
    if ($messageLength < 20 || $messageLength > 5000) {
        $errors['message'] = 'Please describe your project in 20 to 5,000 characters.';
    }

    if ($old['consent'] !== '1') {
        $errors['consent'] = 'Please confirm that you agree to the Privacy Policy so I can respond.';
    }

    if ($errors !== []) {
        set_contact_form_state($errors, $old);
        redirect($redirectBack);
    }

    $sourcePage = $returnTo === 'home' ? 'home' : 'contact';

    try {
        $pdo = db_or_fail();
        $stmt = $pdo->prepare(
            'INSERT INTO contact_inquiries
                (name, email, phone, company, service_interest, budget_range, message, source_page, status, mail_sent, ip_hash, user_agent)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, "new", 0, ?, ?)'
        );
        $stmt->execute([
            $old['name'],
            strtolower($old['email']),
            $old['phone'],
            $old['company'],
            $old['service_interest'],
            $old['budget_range'],
            $old['message'],
            $sourcePage,
            client_ip_hash(),
            user_agent(),
        ]);
        $inquiryId = (int) $pdo->lastInsertId();
    } catch (Throwable $e) {
        error_log('[contact] Could not save inquiry: ' . $e->getMessage());
        $errors['form'] = 'We could not save your inquiry just now. Please email ' . contact_email() . ' directly and I will respond right away.';
        set_contact_form_state($errors, $old);
        redirect($redirectBack);
    }

    $inquiry = array_merge($old, ['source_page' => $sourcePage]);
    $mailSent = send_inquiry_notification($inquiry);
    if ($mailSent) {
        try {
            $update = $pdo->prepare('UPDATE contact_inquiries SET mail_sent = 1 WHERE id = ?');
            $update->execute([$inquiryId]);
        } catch (Throwable $e) {
            error_log('[contact] Could not update mail_sent flag: ' . $e->getMessage());
        }
    }

    $_SESSION['last_inquiry_at'] = time();
    unset($_SESSION['contact_form_state']);
    flash('success', 'Thank you, ' . $old['name'] . '. Your inquiry has been received — I will reply within one business day.');
    redirect(url('contact') . '#contact-form');
}

$page = 'contact';
$preselectService = '';
if (isset($_GET['service']) && is_string($_GET['service']) && array_key_exists($_GET['service'], $serviceOptions)) {
    $preselectService = $_GET['service'];
}
$contactState = pull_contact_form_state();
$formContext = 'contact';

$meta = [
    'title' => 'Contact Samson Musyoka — Book a Free Cloud or Automation Consultation',
    'description' => 'Contact Samson Musyoka (SK Musyoka) in Nairobi, Kenya to discuss AWS migration, n8n workflow automation, ICT consulting, or custom software. Free 30-minute consultation.',
    'canonical' => 'contact',
    'og_type' => 'website',
];

$schemaNodes = [
    schema_webpage('ContactPage', url('contact'), $meta['title'], $meta['description'], [
        'mainEntity' => ['@id' => base_url() . '/#business'],
    ]),
    schema_breadcrumbs([
        ['name' => 'Home', 'url' => url()],
        ['name' => 'Contact', 'url' => url('contact')],
    ], url('contact')),
];

require __DIR__ . '/includes/header.php';
?>

<section class="page-hero page-hero--compact" aria-labelledby="contact-title">
    <div class="container">
        <nav class="breadcrumbs" aria-label="Breadcrumb">
            <a href="<?= e(url()) ?>">Home</a><span aria-hidden="true">/</span><span aria-current="page">Contact</span>
        </nav>
        <div class="page-hero__grid page-hero__grid--wide">
            <div>
                <p class="eyebrow">Contact</p>
                <h1 id="contact-title">Let's scope your next cloud or automation win.</h1>
                <p class="lead">Tell me what is slowing your business down. I reply to every serious inquiry within one business day — with useful next steps, not a sales pitch.</p>
            </div>
            <ul class="contact-quick" aria-label="Contact summary">
                <li><?= icon('mail') ?><span><strong>Email</strong><a href="mailto:<?= e(contact_email()) ?>"><?= e(contact_email()) ?></a></span></li>
                <li><?= icon('pin') ?><span><strong>Location</strong>Nairobi, Kenya · remote worldwide</span></li>
                <li><?= icon('clock') ?><span><strong>Hours</strong>Mon–Fri, 8:00–17:00 EAT (UTC+3)</span></li>
            </ul>
        </div>
    </div>
</section>

<section class="section section--contact" aria-labelledby="contact-form-title">
    <div class="container">
        <div class="contact-layout">
            <div class="contact-layout__intro">
                <p class="eyebrow">Start here</p>
                <h2 id="contact-form-title">A free 30-minute consultation, with no obligation.</h2>
                <p class="lead">Use the form to share where you are today and what a good outcome looks like. If a call is a better first step, book one directly.</p>

                <?php if (booking_url() !== ''): ?>
                <a class="btn btn--primary" href="<?= e(booking_url()) ?>" target="_blank" rel="noopener noreferrer"><?= icon('calendar') ?><span>Book on my calendar</span><?= icon('arrow-up-right') ?></a>
                <?php else: ?>
                <a class="btn btn--primary" href="#contact-form"><?= icon('calendar') ?><span>Jump to the form</span><?= icon('arrow-down') ?></a>
                <?php endif; ?>

                <ul class="contact-points">
                    <li>
                        <span class="icon-box icon-box--blue"><?= icon('mail') ?></span>
                        <span><strong>Prefer email?</strong><a href="mailto:<?= e(contact_email()) ?>"><?= e(contact_email()) ?></a></span>
                    </li>
                    <li>
                        <span class="icon-box icon-box--emerald"><?= icon('pin') ?></span>
                        <span><strong>Based in</strong>Nairobi, Kenya · serving Kenya and worldwide clients remotely</span>
                    </li>
                    <li>
                        <span class="icon-box icon-box--violet"><?= icon('clock') ?></span>
                        <span><strong>Response time</strong>Within one business day, Monday to Friday (EAT)</span>
                    </li>
                    <li>
                        <span class="icon-box icon-box--amber"><?= icon('shield') ?></span>
                        <span><strong>Your privacy</strong>Your details are used only to respond to this inquiry. Read the <a href="<?= e(url('privacy')) ?>">Privacy Policy</a>.</span>
                    </li>
                </ul>

                <ol class="next-steps">
                    <li><span>01</span><div><strong>I read your inquiry</strong><p>You receive a personal reply within one business day, often with a few clarifying questions.</p></div></li>
                    <li><span>02</span><div><strong>Free 30-minute consultation</strong><p>We discuss the problem, constraints, and what success looks like — no obligation.</p></div></li>
                    <li><span>03</span><div><strong>Written proposal</strong><p>If we are a good fit, you receive a clear scope, timeline, and price before any work begins.</p></div></li>
                </ol>

                <div class="contact-help">
                    <h3>Helpful to include</h3>
                    <ul class="check-list">
                        <li><?= icon('check') ?><span>What is happening today and why it hurts</span></li>
                        <li><?= icon('check') ?><span>The tools, cloud provider, or systems already in use</span></li>
                        <li><?= icon('check') ?><span>Any deadline, budget range, or compliance requirement</span></li>
                        <li><?= icon('check') ?><span>Who needs to be involved in the decision</span></li>
                    </ul>
                </div>
            </div>

            <?php require __DIR__ . '/includes/contact-form.php'; ?>
        </div>
    </div>
</section>

<section class="section section--alt" aria-labelledby="contact-faq-title">
    <div class="container">
        <div class="faq-layout">
            <div class="faq-layout__intro">
                <p class="eyebrow">Common questions</p>
                <h2 id="contact-faq-title">Quick answers before you write.</h2>
                <p class="lead">More detail lives in the <a href="<?= e(url()) ?>#faq">home page FAQ</a>.</p>
            </div>
            <div class="faq-list">
                <details class="faq-item" open>
                    <summary><span>How quickly will I hear back?</span><?= icon('chevron-down') ?></summary>
                    <div class="faq-item__answer"><p>Within one business day (Monday–Friday, East Africa Time). If your message arrives on a weekend or public holiday, expect a reply on the next business day.</p></div>
                </details>
                <details class="faq-item">
                    <summary><span>Do you sign NDAs before a first call?</span><?= icon('chevron-down') ?></summary>
                    <div class="faq-item__answer"><p>Yes. If your project involves sensitive information, send your NDA with the inquiry or mention it in the message and I will return a signed copy before we speak.</p></div>
                </details>
                <details class="faq-item">
                    <summary><span>How are projects priced?</span><?= icon('chevron-down') ?></summary>
                    <div class="faq-item__answer"><p>Most projects are quoted as a fixed price per milestone after a short discovery. Ongoing advisory and support can be arranged as a monthly retainer. You always receive a written scope and estimate before committing.</p></div>
                </details>
                <details class="faq-item">
                    <summary><span>Can you work with our existing developer or IT team?</span><?= icon('chevron-down') ?></summary>
                    <div class="faq-item__answer"><p>Absolutely. I often work alongside in-house teams as an architect, reviewer, or fractional CTO. The goal is to make your team more effective, not to replace them.</p></div>
                </details>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
