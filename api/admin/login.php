<?php
/**
 * Admin sign-in — POST /api/admin/login.php
 *
 * Body: { email, password } with the X-CSRF-Token header from session.php.
 * Uses the same admin_users accounts and lockout rules as /admin/login.php.
 * On success a new session id and CSRF token are issued.
 */
declare(strict_types=1);

require_once __DIR__ . '/../_bootstrap.php';

api_method('POST');
api_require_csrf();

$input = api_body();
$email = is_string($input['email'] ?? null) ? $input['email'] : '';
$password = is_string($input['password'] ?? null) ? $input['password'] : '';

try {
    $result = admin_authenticate(db_or_fail(), $email, $password);
} catch (Throwable $e) {
    api_database_unavailable($e, 'login');
}

if ($result['ok'] !== true) {
    api_error(
        (string) ($result['error'] ?? 'The email or password is incorrect.'),
        (int) ($result['status'] ?? 401),
        ['code' => (int) ($result['status'] ?? 401) === 423 ? 'locked' : 'invalid_credentials']
    );
}

api_json([
    'ok' => true,
    'user' => $result['user'],
    'csrfToken' => csrf_token(),
]);
