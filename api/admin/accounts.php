<?php
/**
 * Administrator accounts — /api/admin/accounts.php
 *
 *   GET               → { accounts: [{ id, name, email, role, lastLoginAt, createdAt, isSelf }] }
 *   POST { name, email, password, confirmPassword } → create an administrator
 *   DELETE ?id=<n>    → delete another administrator (not yourself, never the last one)
 *
 * Errors: 401 not signed in, 403 bad CSRF, 404 not found, 422 validation
 * (code=validation, fields{} | code=self | code=last_admin).
 */
declare(strict_types=1);

require_once __DIR__ . '/../_bootstrap.php';

$method = api_method('GET', 'POST', 'DELETE');
$user = api_require_admin();

try {
    $pdo = db_or_fail();
} catch (Throwable $e) {
    api_database_unavailable($e, 'admin accounts');
}

$loadAccount = static function (PDO $pdo, int $id): ?array {
    $stmt = $pdo->prepare('SELECT id, name, email, role, last_login_at, created_at FROM admin_users WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row === false ? null : $row;
};

if ($method === 'GET') {
    try {
        $rows = $pdo->query('SELECT id, name, email, role, last_login_at, created_at FROM admin_users ORDER BY id ASC')->fetchAll();
    } catch (Throwable $e) {
        error_log('[api admin accounts] ' . $e->getMessage());
        api_error('The administrator accounts could not be loaded.', 500, ['code' => 'accounts']);
    }

    $accounts = [];
    foreach ($rows as $row) {
        $accounts[] = admin_account_payload($row, (int) $row['id'] === (int) $user['id']);
    }
    api_json(['ok' => true, 'accounts' => $accounts]);
}

api_require_csrf();

if ($method === 'POST') {
    $input = api_body();
    $name = is_string($input['name'] ?? null) ? trim($input['name']) : '';
    $email = is_string($input['email'] ?? null) ? strtolower(trim($input['email'])) : '';
    $password = is_string($input['password'] ?? null) ? (string) $input['password'] : '';
    $confirm = is_string($input['confirmPassword'] ?? null) ? (string) $input['confirmPassword'] : '';
    $fields = [];

    if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
        $fields['name'] = 'Enter the full name (2–120 characters).';
    }
    if ($email === '' || mb_strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $fields['email'] = 'Enter a valid email address.';
    }
    $problem = admin_password_problem($password);
    if ($problem !== null) {
        $fields['password'] = $problem;
    }
    if ($confirm === '') {
        $fields['confirmPassword'] = 'Confirm the password.';
    } elseif ($password !== '' && !hash_equals($password, $confirm)) {
        $fields['confirmPassword'] = 'The two passwords do not match.';
    }

    try {
        if ($fields === []) {
            $taken = $pdo->prepare('SELECT id FROM admin_users WHERE email = ? LIMIT 1');
            $taken->execute([$email]);
            if ($taken->fetchColumn() !== false) {
                $fields['email'] = 'That email address is already used by another administrator.';
            }
        }
        if ($fields !== []) {
            api_error('Fix the highlighted fields.', 422, ['code' => 'validation', 'fields' => $fields]);
        }

        $stmt = $pdo->prepare('INSERT INTO admin_users (name, email, password_hash, role) VALUES (?, ?, ?, ?)');
        $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), 'admin']);
        $row = $loadAccount($pdo, (int) $pdo->lastInsertId());
    } catch (Throwable $e) {
        error_log('[api admin accounts create] ' . $e->getMessage());
        api_error('The administrator could not be created. Please try again.', 500, ['code' => 'create']);
    }

    if ($row === null) {
        api_error('The administrator could not be created. Please try again.', 500, ['code' => 'create']);
    }
    api_json(['ok' => true, 'account' => admin_account_payload($row, false)], 201);
}

// DELETE
$id = isset($_GET['id']) && is_numeric($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) {
    api_error('The account id is required.', 400, ['code' => 'id']);
}
if ($id === (int) $user['id']) {
    api_error('You cannot delete the account you are signed in with.', 422, ['code' => 'self']);
}

try {
    if ($loadAccount($pdo, $id) === null) {
        api_error('That administrator no longer exists.', 404, ['code' => 'not_found']);
    }
    $count = (int) $pdo->query('SELECT COUNT(*) FROM admin_users')->fetchColumn();
    if ($count <= 1) {
        api_error('Keep at least one administrator account.', 422, ['code' => 'last_admin']);
    }
    $stmt = $pdo->prepare('DELETE FROM admin_users WHERE id = ?');
    $stmt->execute([$id]);
} catch (Throwable $e) {
    error_log('[api admin accounts delete] ' . $e->getMessage());
    api_error('The administrator could not be deleted. Please try again.', 500, ['code' => 'delete']);
}

api_json(['ok' => true, 'id' => $id]);
