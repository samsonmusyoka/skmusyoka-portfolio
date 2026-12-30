<?php
/**
 * Admin bootstrap: authentication, session timeout and helpers.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

const ADMIN_IDLE_TIMEOUT = 7200; // 2 hours

function admin_url(string $path = ''): string
{
    return url('admin/' . ltrim($path, '/'));
}

/**
 * Current authenticated administrator, or null. Enforces idle timeout.
 */
function admin_user(): ?array
{
    if (empty($_SESSION['admin_id'])) {
        return null;
    }

    $lastActivity = (int) ($_SESSION['admin_last_activity'] ?? 0);
    if ($lastActivity > 0 && (time() - $lastActivity) > ADMIN_IDLE_TIMEOUT) {
        admin_logout_session();
        flash('error', 'Your session expired after a period of inactivity. Please sign in again.');
        return null;
    }

    $_SESSION['admin_last_activity'] = time();

    // Deleting an administrator ends any existing session for that account.
    try {
        $pdo = db();
        if ($pdo instanceof PDO) {
            $exists = $pdo->prepare('SELECT COUNT(*) FROM admin_users WHERE id = ?');
            $exists->execute([(int) $_SESSION['admin_id']]);
            if ((int) $exists->fetchColumn() === 0) {
                admin_logout_session();
                return null;
            }
        }
    } catch (Throwable $e) {
        error_log('[admin session] ' . $e->getMessage());
    }

    return [
        'id' => (int) $_SESSION['admin_id'],
        'name' => (string) ($_SESSION['admin_name'] ?? 'Administrator'),
        'email' => (string) ($_SESSION['admin_email'] ?? ''),
        'role' => (string) ($_SESSION['admin_role'] ?? 'admin'),
    ];
}

function admin_logout_session(): void
{
    unset(
        $_SESSION['admin_id'],
        $_SESSION['admin_name'],
        $_SESSION['admin_email'],
        $_SESSION['admin_role'],
        $_SESSION['admin_last_activity']
    );
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
}

/**
 * Redirect unauthenticated visitors to the login screen.
 */
function require_admin(): array
{
    $user = admin_user();
    if ($user === null) {
        redirect(admin_url('login.php'));
    }
    return $user;
}

/**
 * Verify a POST request and its CSRF token, or flash + redirect back.
 */
function admin_require_post(string $redirectTo): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        redirect($redirectTo);
    }
    $token = $_POST['csrf_token'] ?? null;
    if (!verify_csrf(is_string($token) ? $token : null)) {
        flash('error', 'Your session expired for security reasons. Please try again.');
        redirect($redirectTo);
    }
}

function admin_post_string(string $key, int $maxLength = 500): string
{
    $value = $_POST[$key] ?? '';
    $value = is_string($value) ? trim($value) : '';
    return mb_substr($value, 0, $maxLength);
}

function admin_post_int(string $key, int $default = 0): int
{
    $value = $_POST[$key] ?? null;
    return is_numeric($value) ? (int) $value : $default;
}

function admin_datetime_local_to_sql(string $value): ?string
{
    $value = trim($value);
    if ($value === '') {
        return null;
    }
    $value = str_replace('T', ' ', $value);
    try {
        return (new DateTimeImmutable($value))->format('Y-m-d H:i:s');
    } catch (Throwable) {
        return null;
    }
}

function admin_datetime_to_local(?string $value): string
{
    if ($value === null || trim($value) === '') {
        return '';
    }
    try {
        return (new DateTimeImmutable($value))->format('Y-m-d\TH:i');
    } catch (Throwable) {
        return '';
    }
}

function admin_selected(string $value, string $current): string
{
    return $value === $current ? ' selected' : '';
}

function admin_checked(bool $condition): string
{
    return $condition ? ' checked' : '';
}

function admin_status_label(string $status): string
{
    return [
        'new' => 'New',
        'read' => 'Read',
        'replied' => 'Replied',
        'archived' => 'Archived',
    ][$status] ?? ucfirst($status);
}

/**
 * Authenticate an administrator by email and password, with per-account
 * lockout after 5 failed attempts and timing-safe checks.
 *
 * Shared by the PHP admin login form (admin/login.php) and the JSON API used
 * by the React admin (api/admin/login.php).
 *
 * @return array{ok: bool, status?: int, error?: string, user?: array{id: int, name: string, email: string, role: string}}
 */
function admin_authenticate(PDO $pdo, string $email, string $password): array
{
    $email = strtolower(trim($email));
    $email = mb_substr($email, 0, 190);

    if ($email === '' || $password === '') {
        return ['ok' => false, 'status' => 400, 'error' => 'Please enter your email address and password.'];
    }

    $stmt = $pdo->prepare('SELECT * FROM admin_users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $admin = $stmt->fetch() ?: null;

    $now = new DateTimeImmutable('now');
    $lockedUntil = null;
    if (is_array($admin) && !empty($admin['locked_until'])) {
        try {
            $lockedUntil = new DateTimeImmutable((string) $admin['locked_until']);
        } catch (Throwable) {
            $lockedUntil = null;
        }
    }

    if ($lockedUntil !== null && $lockedUntil > $now) {
        $minutes = max(1, (int) ceil(($lockedUntil->getTimestamp() - $now->getTimestamp()) / 60));
        return [
            'ok' => false,
            'status' => 423,
            'error' => 'Too many failed attempts. Please try again in ' . $minutes . ' minute' . ($minutes === 1 ? '' : 's') . '.',
        ];
    }

    // Valid bcrypt hash used only to equalise timing when the account does not exist.
    $dummyHash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';
    $hash = is_array($admin) ? (string) $admin['password_hash'] : $dummyHash;
    $valid = password_verify($password, $hash);

    if (is_array($admin) && $valid) {
        $reset = $pdo->prepare('UPDATE admin_users SET failed_attempts = 0, locked_until = NULL, last_login_at = NOW() WHERE id = ?');
        $reset->execute([(int) $admin['id']]);

        if (password_needs_rehash((string) $admin['password_hash'], PASSWORD_DEFAULT)) {
            $rehash = $pdo->prepare('UPDATE admin_users SET password_hash = ? WHERE id = ?');
            $rehash->execute([password_hash($password, PASSWORD_DEFAULT), (int) $admin['id']]);
        }

        session_regenerate_id(true);
        unset($_SESSION['csrf_token']);
        $_SESSION['admin_id'] = (int) $admin['id'];
        $_SESSION['admin_name'] = (string) $admin['name'];
        $_SESSION['admin_email'] = (string) $admin['email'];
        $_SESSION['admin_role'] = (string) $admin['role'];
        $_SESSION['admin_last_activity'] = time();

        return [
            'ok' => true,
            'user' => [
                'id' => (int) $admin['id'],
                'name' => (string) $admin['name'],
                'email' => (string) $admin['email'],
                'role' => (string) $admin['role'],
            ],
        ];
    }

    if (is_array($admin)) {
        $attempts = (int) $admin['failed_attempts'] + 1;
        if ($attempts >= 5) {
            $lock = $pdo->prepare('UPDATE admin_users SET failed_attempts = 0, locked_until = ? WHERE id = ?');
            $lock->execute([(new DateTimeImmutable('+15 minutes'))->format('Y-m-d H:i:s'), (int) $admin['id']]);
            $error = 'Too many failed attempts. Please try again in 15 minutes.';
            $status = 423;
        } else {
            $bump = $pdo->prepare('UPDATE admin_users SET failed_attempts = ? WHERE id = ?');
            $bump->execute([$attempts, (int) $admin['id']]);
            $error = 'The email or password is incorrect.';
            $status = 401;
        }
    } else {
        $error = 'The email or password is incorrect.';
        $status = 401;
    }

    usleep(300000);
    return ['ok' => false, 'status' => $status, 'error' => $error];
}

/**
 * Ensure a slug is unique in a table, appending -2, -3 ... when needed.
 */
function admin_unique_slug(PDO $pdo, string $table, string $slug, ?int $ignoreId = null): string
{
    $allowedTables = ['projects', 'blog_posts'];
    if (!in_array($table, $allowedTables, true)) {
        throw new InvalidArgumentException('Unsupported table for slug lookup.');
    }

    $base = $slug !== '' ? $slug : 'item';
    $candidate = $base;
    $suffix = 2;

    while (true) {
        $sql = 'SELECT id FROM ' . $table . ' WHERE slug = ?' . ($ignoreId !== null ? ' AND id <> ?' : '') . ' LIMIT 1';
        $stmt = $pdo->prepare($sql);
        $params = [$candidate];
        if ($ignoreId !== null) {
            $params[] = $ignoreId;
        }
        $stmt->execute($params);
        if ($stmt->fetchColumn() === false) {
            return $candidate;
        }
        $candidate = $base . '-' . $suffix;
        $suffix++;
    }
}

/**
 * Password policy shared by the account APIs — same rule as /admin/setup.php
 * and scripts/create-admin.php: at least 12 characters with a letter and a
 * number. Returns the problem message, or null when the password is fine.
 */
function admin_password_problem(string $password): ?string
{
    if (strlen($password) < 12 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        return 'The password must be at least 12 characters and include at least one letter and one number.';
    }
    return null;
}

/**
 * Shape an admin_users row for JSON responses (camelCase, ISO 8601 dates).
 *
 * @return array{id: int, name: string, email: string, role: string, lastLoginAt: ?string, createdAt: ?string, isSelf: bool}
 */
function admin_account_payload(array $row, bool $isSelf = false): array
{
    $iso = static function (?string $value): ?string {
        if ($value === null || trim($value) === '') {
            return null;
        }
        try {
            return (new DateTimeImmutable($value))->format('c');
        } catch (Throwable) {
            return null;
        }
    };

    return [
        'id' => (int) $row['id'],
        'name' => (string) $row['name'],
        'email' => (string) $row['email'],
        'role' => (string) ($row['role'] ?? 'admin'),
        'lastLoginAt' => $iso(isset($row['last_login_at']) ? (string) $row['last_login_at'] : null),
        'createdAt' => $iso(isset($row['created_at']) ? (string) $row['created_at'] : null),
        'isSelf' => $isSelf,
    ];
}
