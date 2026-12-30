<?php
/**
 * My account — /api/admin/account.php
 *
 *   GET                  → { user: { id, name, email, role, lastLoginAt, createdAt, isSelf } }
 *   PUT  { name, email } → update your own name / sign-in email, returns { user }
 *   POST { currentPassword, newPassword, confirmPassword }
 *                        → change your password (requires the current one)
 *
 * Errors: 401 not signed in, 403 bad CSRF, 422 validation (code=validation,
 * fields{}), 503 database unavailable.
 */
declare(strict_types=1);

require_once __DIR__ . '/../_bootstrap.php';

$method = api_method('GET', 'PUT', 'POST');
$user = api_require_admin();

try {
    $pdo = db_or_fail();
} catch (Throwable $e) {
    api_database_unavailable($e, 'admin account');
}

$loadSelf = static function (PDO $pdo, int $id): ?array {
    $stmt = $pdo->prepare('SELECT id, name, email, role, last_login_at, created_at FROM admin_users WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row === false ? null : $row;
};

if ($method === 'GET') {
    try {
        $row = $loadSelf($pdo, (int) $user['id']);
    } catch (Throwable $e) {
        error_log('[api admin account] ' . $e->getMessage());
        api_error('Your account could not be loaded. Make sure database.sql has been imported.', 500, ['code' => 'account']);
    }
    if ($row === null) {
        api_error('Please sign in to continue.', 401, ['code' => 'unauthenticated']);
    }
    api_json(['ok' => true, 'user' => admin_account_payload($row, true)]);
}

api_require_csrf();
$input = api_body();

if ($method === 'PUT') {
    $name = is_string($input['name'] ?? null) ? trim($input['name']) : '';
    $email = is_string($input['email'] ?? null) ? strtolower(trim($input['email'])) : '';
    $fields = [];

    if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
        $fields['name'] = 'Enter your full name (2–120 characters).';
    }
    if ($email === '' || mb_strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $fields['email'] = 'Enter a valid email address.';
    }

    try {
        if ($fields === []) {
            $taken = $pdo->prepare('SELECT id FROM admin_users WHERE email = ? AND id <> ? LIMIT 1');
            $taken->execute([$email, (int) $user['id']]);
            if ($taken->fetchColumn() !== false) {
                $fields['email'] = 'That email address is already used by another administrator.';
            }
        }

        if ($fields !== []) {
            api_error('Fix the highlighted fields.', 422, ['code' => 'validation', 'fields' => $fields]);
        }

        $update = $pdo->prepare('UPDATE admin_users SET name = ?, email = ? WHERE id = ?');
        $update->execute([$name, $email, (int) $user['id']]);
        $_SESSION['admin_name'] = $name;
        $_SESSION['admin_email'] = $email;
        $row = $loadSelf($pdo, (int) $user['id']);
    } catch (Throwable $e) {
        error_log('[api admin account update] ' . $e->getMessage());
        api_error('Your account could not be updated. Please try again.', 500, ['code' => 'update']);
    }

    if ($row === null) {
        api_error('Please sign in to continue.', 401, ['code' => 'unauthenticated']);
    }
    api_json(['ok' => true, 'user' => admin_account_payload($row, true), 'csrfToken' => csrf_token()]);
}

// POST: change password
$current = is_string($input['currentPassword'] ?? null) ? (string) $input['currentPassword'] : '';
$new = is_string($input['newPassword'] ?? null) ? (string) $input['newPassword'] : '';
$confirm = is_string($input['confirmPassword'] ?? null) ? (string) $input['confirmPassword'] : '';
$fields = [];

if ($current === '') {
    $fields['currentPassword'] = 'Enter your current password.';
}
$problem = admin_password_problem($new);
if ($problem !== null) {
    $fields['newPassword'] = str_replace('The password', 'The new password', $problem);
}
if ($confirm === '') {
    $fields['confirmPassword'] = 'Confirm the new password.';
} elseif ($new !== '' && !hash_equals($new, $confirm)) {
    $fields['confirmPassword'] = 'The two new passwords do not match.';
}

try {
    if ($fields === []) {
        $stmt = $pdo->prepare('SELECT password_hash FROM admin_users WHERE id = ?');
        $stmt->execute([(int) $user['id']]);
        $hash = $stmt->fetchColumn();

        if ($hash === false) {
            api_error('Please sign in to continue.', 401, ['code' => 'unauthenticated']);
        }
        if (!password_verify($current, (string) $hash)) {
            api_error('Your current password is incorrect.', 422, [
                'code' => 'validation',
                'fields' => ['currentPassword' => 'Your current password is incorrect.'],
            ]);
        }
        if (hash_equals($new, $current)) {
            api_error('Fix the highlighted fields.', 422, [
                'code' => 'validation',
                'fields' => ['newPassword' => 'Choose a password that is different from your current one.'],
            ]);
        }

        $update = $pdo->prepare('UPDATE admin_users SET password_hash = ?, failed_attempts = 0, locked_until = NULL WHERE id = ?');
        $update->execute([password_hash($new, PASSWORD_DEFAULT), (int) $user['id']]);
    } else {
        api_error('Fix the highlighted fields.', 422, ['code' => 'validation', 'fields' => $fields]);
    }
} catch (Throwable $e) {
    error_log('[api admin account password] ' . $e->getMessage());
    api_error('Your password could not be updated. Please try again.', 500, ['code' => 'password']);
}

session_regenerate_id(true);

api_json([
    'ok' => true,
    'message' => 'Password updated. Use it the next time you sign in.',
    'csrfToken' => csrf_token(),
]);
