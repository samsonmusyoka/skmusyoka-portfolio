<?php
/**
 * Public site content — GET /api/content.php
 *
 * Returns the React portfolio content document stored in MySQL. Supports
 * ETag revalidation (If-None-Match → 304) keyed on the stored version.
 */
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

api_method('GET');

try {
    $pdo = db_or_fail();
} catch (Throwable $e) {
    api_database_unavailable($e, 'content');
}

try {
    $doc = site_content_load($pdo);
} catch (Throwable $e) {
    error_log('[api content] ' . $e->getMessage());
    api_error('The site content could not be read.', 500, ['code' => 'content']);
}

$etag = 'W/"content-v' . $doc['version'] . '"';
header('Cache-Control: no-cache');
header('ETag: ' . $etag);
header('X-Content-Version: ' . $doc['version']);

$ifNoneMatch = $_SERVER['HTTP_IF_NONE_MATCH'] ?? '';
if (is_string($ifNoneMatch) && trim($ifNoneMatch) === $etag) {
    http_response_code(304);
    exit;
}

api_json($doc['content']);
