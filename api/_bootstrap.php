<?php
/**
 * Shared bootstrap for the JSON API used by the React portfolio and its admin.
 *
 * Every endpoint returns JSON. Sessions and CSRF reuse the same helpers as the
 * PHP admin, so one administrator account (admin_users) signs in to both.
 */
declare(strict_types=1);

require_once __DIR__ . '/../admin/bootstrap.php';

if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('X-Content-Type-Options: nosniff');
}

/**
 * Emit a JSON response and stop.
 */
function api_json(mixed $data, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Emit a JSON error response and stop.
 *
 * @param array<string, mixed> $extra
 */
function api_error(string $message, int $status, array $extra = []): never
{
    api_json(array_merge(['ok' => false, 'error' => $message], $extra), $status);
}

/**
 * Reject requests whose HTTP method is not allowed.
 */
function api_method(string ...$allowed): string
{
    $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    if (!in_array($method, $allowed, true)) {
        header('Allow: ' . implode(', ', $allowed));
        api_error('Method not allowed.', 405);
    }
    return $method;
}

/**
 * Decode a JSON request body into an associative array.
 *
 * @return array<string, mixed>
 */
function api_body(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        api_error('Request body must be a JSON object.', 400);
    }
    return $decoded;
}

/**
 * Require the per-session CSRF token sent in the X-CSRF-Token header.
 */
function api_require_csrf(): void
{
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
    if (!is_string($token) || !verify_csrf($token)) {
        api_error('Your session expired for security reasons. Reload the page and try again.', 403, ['code' => 'csrf']);
    }
}

/**
 * Require an authenticated administrator (same session as the PHP admin).
 *
 * @return array{id: int, name: string, email: string, role: string}
 */
function api_require_admin(): array
{
    $user = admin_user();
    if ($user === null) {
        api_error('Please sign in to continue.', 401, ['code' => 'unauthenticated']);
    }
    return $user;
}

/**
 * Shape an administrator record for JSON responses.
 *
 * @param array{id: int, name: string, email: string, role: string} $user
 * @return array{id: int, name: string, email: string, role: string}
 */
function api_user_payload(array $user): array
{
    return [
        'id' => (int) $user['id'],
        'name' => (string) $user['name'],
        'email' => (string) $user['email'],
        'role' => (string) $user['role'],
    ];
}

/**
 * Standard "database unavailable" response for write endpoints.
 */
function api_database_unavailable(Throwable $e, string $context): never
{
    error_log('[api ' . $context . '] ' . $e->getMessage());
    api_error(
        'The database is unavailable right now. Check the DB_* values in .env and make sure database.sql has been imported.',
        503,
        ['code' => 'database']
    );
}
