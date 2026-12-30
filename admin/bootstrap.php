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
