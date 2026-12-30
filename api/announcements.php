<?php
/**
 * Public announcements — GET /api/announcements.php
 *
 * Returns the announcements that should be visible right now: published and
 * between startsAt and endsAt. Both public sites (React at /app/ and the PHP
 * pages) read this data; expired or unpublished announcements never appear.
 */
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

api_method('GET');

try {
    $pdo = db_or_fail();
} catch (Throwable $e) {
    api_database_unavailable($e, 'announcements');
}

try {
    $rows = announcements_active($pdo);
} catch (Throwable $e) {
    error_log('[api announcements] ' . $e->getMessage());
    api_error('Announcements could not be loaded.', 500, ['code' => 'announcements']);
}

api_json(['ok' => true, 'announcements' => array_map('announcement_public_payload', $rows)]);
