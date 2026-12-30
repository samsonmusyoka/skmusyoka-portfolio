<?php
/**
 * Consultation request form — POST /api/contact.php
 *
 * Accepts the React booking form as JSON, validates it server-side, stores the
 * inquiry in `contact_inquiries` (the same table the PHP admin reads) and
 * attempts a plain-text notification email. Never claims success when the
 * inquiry was not stored.
 */
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

api_method('POST');

$input = api_body();

// Honeypot: bots that fill the hidden "website" field get a silent success.
$honeypot = is_string($input['website'] ?? null) ? trim((string) $input['website']) : '';
if ($honeypot !== '') {
    api_json(['ok' => true, 'message' => 'Thank you. Your inquiry has been received.'], 201);
}

$str = static function (string $key, int $max) use ($input): string {
    $value = $input[$key] ?? '';
    return is_string($value) ? mb_substr(trim($value), 0, $max) : '';
};

$name = $str('name', 120);
$email = strtolower($str('email', 200));
$company = $str('company', 140);
$projectType = $str('projectType', 80);
$message = $str('message', 6000);

$fields = [];

if (mb_strlen($name) < 2 || mb_strlen($name) > 100 || preg_match('/[\r\n\t]/', $name) === 1) {
    $fields['name'] = 'Please enter your full name (2–100 characters).';
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
    $fields['email'] = 'Please enter a valid email address, for example you@company.co.ke.';
}
if (mb_strlen($company) > 120) {
    $fields['company'] = 'Company name is too long (maximum 120 characters).';
}
if ($projectType === '') {
    $fields['projectType'] = 'Choose the option closest to your project.';
}
$messageLength = mb_strlen($message);
if ($messageLength < 12 || $messageLength > 5000) {
    $fields['message'] = 'Tell me a little more — 12 to 5,000 characters.';
}

if ($fields !== []) {
    api_error('Please review the highlighted fields and try again.', 422, ['fields' => $fields]);
}

// Optional client timestamp (ms): reject instant bot submissions.
$startedAt = $input['startedAt'] ?? null;
if (is_numeric($startedAt) && $startedAt > 0) {
    $elapsed = (int) round(microtime(true) * 1000 - (float) $startedAt);
    if ($elapsed >= 0 && $elapsed < 1000) {
        api_error('Please take a moment to check your details, then send the request again.', 422, ['fields' => ['form' => 'Please take a moment to check your details, then send the request again.']]);
    }
}

$lastInquiry = (int) ($_SESSION['last_inquiry_at'] ?? 0);
if ($lastInquiry > 0 && (time() - $lastInquiry) < 20) {
    api_error('Please wait a few seconds before sending another inquiry.', 429);
}

try {
    $pdo = db_or_fail();
} catch (Throwable $e) {
    api_error(
        'We could not save your inquiry just now. Please email ' . contact_email() . ' directly and I will respond right away.',
        503,
        ['code' => 'database']
    );
}

$ipHash = client_ip_hash();

try {
    $recent = $pdo->prepare('SELECT COUNT(*) FROM contact_inquiries WHERE ip_hash = ? AND created_at > (NOW() - INTERVAL 30 SECOND)');
    $recent->execute([$ipHash]);
    if ((int) $recent->fetchColumn() > 0) {
        api_error('Please wait a few seconds before sending another inquiry.', 429);
    }
} catch (Throwable $e) {
    // Table missing or query issue is reported by the INSERT below.
}

$source = 'react-app';

try {
    $stmt = $pdo->prepare(
        'INSERT INTO contact_inquiries
            (name, email, phone, company, service_interest, budget_range, message, source_page, status, mail_sent, ip_hash, user_agent)
         VALUES (?, ?, "", ?, ?, "", ?, ?, "new", 0, ?, ?)'
    );
    $stmt->execute([$name, $email, $company, $projectType, $message, $source, $ipHash, user_agent()]);
    $inquiryId = (int) $pdo->lastInsertId();
} catch (Throwable $e) {
    error_log('[api contact] ' . $e->getMessage());
    api_error(
        'We could not save your inquiry just now. Please email ' . contact_email() . ' directly and I will respond right away.',
        503,
        ['code' => 'database']
    );
}

$mailSent = send_inquiry_notification([
    'name' => $name,
    'email' => $email,
    'phone' => '',
    'company' => $company,
    'service_interest' => $projectType,
    'budget_range' => '',
    'source_page' => $source,
    'message' => $message,
]);
if ($mailSent) {
    try {
        $update = $pdo->prepare('UPDATE contact_inquiries SET mail_sent = 1 WHERE id = ?');
        $update->execute([$inquiryId]);
    } catch (Throwable $e) {
        error_log('[api contact] ' . $e->getMessage());
    }
}

$_SESSION['last_inquiry_at'] = time();

api_json([
    'ok' => true,
    'message' => 'Thank you, ' . $name . '. Your inquiry has been received — I will reply within one business day.',
], 201);
