<?php
/**
 * Admin announcements — /api/admin/announcements.php
 *
 *   GET                  → { announcements: [...], now }
 *   POST  { title, message, type, tone, display, startsAt, endsAt, isPublished }
 *                        → create, returns { announcement }
 *   PUT   { id, ...same fields }
 *                        → update, returns { announcement }
 *   DELETE ?id=<n>       → permanently delete
 *
 * Validation errors: 422 { code: "validation", fields: { field: message } }.
 */
declare(strict_types=1);

require_once __DIR__ . '/../_bootstrap.php';

$method = api_method('GET', 'POST', 'PUT', 'DELETE');
$user = api_require_admin();

try {
    $pdo = db_or_fail();
} catch (Throwable $e) {
    api_database_unavailable($e, 'admin announcements');
}

if ($method === 'GET') {
    try {
        $rows = announcements_all($pdo);
    } catch (Throwable $e) {
        error_log('[api admin announcements] ' . $e->getMessage());
        api_error('Announcements could not be loaded. Make sure database.sql has been imported.', 500, ['code' => 'announcements']);
    }

    api_json([
        'ok' => true,
        'announcements' => array_map('announcement_admin_payload', $rows),
        'now' => announcement_iso(announcement_now()),
    ]);
}

api_require_csrf();

if ($method === 'POST') {
    $input = api_body();
    $result = announcements_validate($input);
    if ($result['fields'] !== []) {
        api_error('Fix the highlighted fields.', 422, ['code' => 'validation', 'fields' => $result['fields']]);
    }

    try {
        $row = announcement_create($pdo, $result['values'], (string) $user['email']);
    } catch (Throwable $e) {
        error_log('[api admin announcements create] ' . $e->getMessage());
        api_error('The announcement could not be saved. Please try again.', 500, ['code' => 'save']);
    }
    if ($row === []) {
        api_error('The announcement could not be saved. Please try again.', 500, ['code' => 'save']);
    }

    api_json(['ok' => true, 'announcement' => announcement_admin_payload($row)], 201);
}

if ($method === 'PUT') {
    $input = api_body();
    $id = is_numeric($input['id'] ?? null) ? (int) $input['id'] : 0;
    if ($id <= 0) {
        api_error('The announcement id is required.', 400, ['code' => 'id']);
    }

    $result = announcements_validate($input);
    if ($result['fields'] !== []) {
        api_error('Fix the highlighted fields.', 422, ['code' => 'validation', 'fields' => $result['fields']]);
    }

    try {
        $row = announcement_update($pdo, $id, $result['values'], (string) $user['email']);
    } catch (Throwable $e) {
        error_log('[api admin announcements update] ' . $e->getMessage());
        api_error('The announcement could not be updated. Please try again.', 500, ['code' => 'update']);
    }
    if ($row === null) {
        api_error('That announcement no longer exists.', 404, ['code' => 'not_found']);
    }

    api_json(['ok' => true, 'announcement' => announcement_admin_payload($row)]);
}

// DELETE
$id = isset($_GET['id']) && is_numeric($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) {
    api_error('The announcement id is required.', 400, ['code' => 'id']);
}

try {
    $deleted = announcement_delete($pdo, $id);
} catch (Throwable $e) {
    error_log('[api admin announcements delete] ' . $e->getMessage());
    api_error('The announcement could not be deleted. Please try again.', 500, ['code' => 'delete']);
}
if (!$deleted) {
    api_error('That announcement no longer exists.', 404, ['code' => 'not_found']);
}

api_json(['ok' => true, 'id' => $id]);
