<?php
/**
 * Privacy policy page.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$page = 'privacy';
$meta = [
    'title' => 'Privacy Policy | Samson Musyoka (SK Musyoka)',
    'description' => 'How Samson Musyoka (SK Musyoka) collects, uses, stores, and protects the personal information you share through this website.',
    'canonical' => 'privacy',
    'og_type' => 'website',
];

$schemaNodes = [
    schema_webpage('WebPage', url('privacy'), $meta['title'], $meta['description']),
    schema_breadcrumbs([
        ['name' => 'Home', 'url' => url()],
        ['name' => 'Privacy Policy', 'url' => url('privacy')],
    ], url('privacy')),
];

require __DIR__ . '/includes/header.php';
?>

<section class="page-hero page-hero--compact" aria-labelledby="privacy-title">
    <div class="container container--narrow">
        <nav class="breadcrumbs" aria-label="Breadcrumb">
            <a href="<?= e(url()) ?>">Home</a><span aria-hidden="true">/</span><span aria-current="page">Privacy Policy</span>
        </nav>
        <p class="eyebrow">Your information</p>
        <h1 id="privacy-title">Privacy Policy</h1>
        <p class="lead">This policy explains what information this website collects, why it is collected, and how you can exercise your rights. Last updated: December 30, 2026.</p>
    </div>
</section>

<section class="section">
    <div class="container container--narrow prose">
        <h2>1. Who is responsible for your data?</h2>
        <p>This website is operated by <strong>Samson Musyoka (SK Musyoka)</strong>, an independent cloud engineer and ICT consultant based in Nairobi, Kenya. For privacy questions or requests, email <a href="mailto:<?= e(contact_email()) ?>"><?= e(contact_email()) ?></a>.</p>

        <h2>2. What information is collected</h2>
        <p>I collect only the information you choose to provide through the consultation form:</p>
        <ul>
            <li>Your name, email address, phone number (optional), and company (optional).</li>
            <li>The service you are interested in, your indicative budget range, and your project description.</li>
            <li>A hashed form of your IP address and your browser user-agent string, used for spam prevention and security.</li>
        </ul>
        <p>The site also stores your light/dark theme preference in your browser's local storage. This preference stays on your device and is not sent to the server.</p>

        <h2>3. Why the information is used</h2>
        <ul>
            <li>To respond to your inquiry and prepare a relevant proposal.</li>
            <li>To protect the website and the contact form against spam, abuse, and fraud.</li>
            <li>To keep a record of client communications where necessary for the professional relationship.</li>
        </ul>
        <p>If you are in Kenya, the Kenya Data Protection Act 2019 applies. Where you submit the form, you consent to the processing described here. You can withdraw that consent at any time by contacting me.</p>

        <h2>4. How information is stored and protected</h2>
        <p>Inquiries are stored in a MySQL database hosted on the infrastructure that runs this website. Access is restricted to authorised administrators, transmitted over HTTPS, and protected with access controls and security updates. Email notifications are sent to the business mailbox through the website host's mail service.</p>
        <p>I do not sell, rent, or trade your personal information. Information is shared only with service providers that host the website, database, or email service, and only to the extent needed to operate this site — or where required by law.</p>

        <h2>5. How long information is kept</h2>
        <p>Inquiry records are kept for as long as needed to respond, follow up on a potential engagement, and maintain business records. Records that are no longer needed are deleted periodically. You can ask for your inquiry to be deleted sooner using the contact details below.</p>

        <h2>6. Your rights</h2>
        <p>Subject to applicable law, you may ask to:</p>
        <ul>
            <li>Access the personal information I hold about you.</li>
            <li>Correct information that is inaccurate or incomplete.</li>
            <li>Delete your information where there is no lawful reason to keep it.</li>
            <li>Object to or restrict certain processing.</li>
            <li>Withdraw consent for future processing.</li>
        </ul>
        <p>Email <a href="mailto:<?= e(contact_email()) ?>"><?= e(contact_email()) ?></a> with “Privacy request” in the subject line and I will respond within a reasonable period, normally within 30 days.</p>

        <h2>7. Cookies and third parties</h2>
        <p>This website does not use advertising trackers or third-party analytics cookies. It uses a strictly necessary session cookie to protect forms against cross-site request forgery. Theme preference is stored locally in your browser. If analytics or embedded media are added in future, this policy will be updated first.</p>

        <h2>8. Changes to this policy</h2>
        <p>This policy may be updated to reflect changes in the website or legal requirements. The “last updated” date at the top of this page shows when it last changed. Significant changes affecting how your information is used will be highlighted on this page.</p>

        <h2>9. Contact</h2>
        <p>Questions about this policy or your information can be sent to <a href="mailto:<?= e(contact_email()) ?>"><?= e(contact_email()) ?></a> or through the <a href="<?= e(url('contact')) ?>#contact-form">contact form</a>.</p>

        <div class="callout">
            <span class="callout__icon"><?= icon('shield') ?></span>
            <div>
                <h3>Short version</h3>
                <p>I use your details only to reply to your inquiry, keep them secure, and delete them when they are no longer needed. No selling, no ad tracking.</p>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
