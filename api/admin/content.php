<?php
/**
 * Admin content endpoint — GET / PUT /api/admin/content.php
 *
 *   GET                    → { content, version, updatedAt, updatedBy, revisions }
 *   GET ?revision=<n>      → { revision: { version, content, note, savedBy, createdAt } }
 *   PUT  { content, version, note }
 *                          → validates, saves with optimistic locking, returns the
 *                            new version and the refreshed revision list.
 *
 * Errors: 401 not signed in, 403 bad CSRF, 409 version conflict (code=conflict,
 * currentVersion), 422 validation issues (code=validation, issues[]).
 */
declare(strict_types=1);

require_once __DIR__ . '/../_bootstrap.php';

$method = api_method('GET', 'PUT');
$user = api_require_admin();

if ($method === 'GET') {
    try {
        $pdo = db_or_fail();
    } catch (Throwable $e) {
        api_database_unavailable($e, 'admin content');
    }

    $revisionParam = $_GET['revision'] ?? null;
    if (is_string($revisionParam) && $revisionParam !== '') {
        try {
            $revision = site_content_find_revision($pdo, (int) $revisionParam);
        } catch (Throwable $e) {
            api_database_unavailable($e, 'admin content revision');
        }
        if ($revision === null) {
            api_error('That saved version was not found.', 404, ['code' => 'revision']);
        }
        api_json(['ok' => true, 'revision' => $revision]);
    }

    try {
        $doc = site_content_load($pdo);
        $revisions = site_content_revisions($pdo, 20);
    } catch (Throwable $e) {
        error_log('[api admin content] ' . $e->getMessage());
        api_error('The site content could not be read.', 500, ['code' => 'content']);
    }

    api_json([
        'ok' => true,
        'content' => $doc['content'],
        'version' => $doc['version'],
        'updatedAt' => $doc['updatedAt'],
        'updatedBy' => $doc['updatedBy'],
        'revisions' => $revisions,
    ]);
}

// PUT
api_require_csrf();
$input = api_body();

$content = $input['content'] ?? null;
$version = $input['version'] ?? null;
$note = is_string($input['note'] ?? null) ? trim((string) $input['note']) : '';

if (!is_array($content) || ($content !== [] && array_is_list($content))) {
    api_error('The request must include the content document.', 400, ['code' => 'content']);
}
if (!is_numeric($version) || (int) $version < 0) {
    api_error('The request must include the version you started from.', 400, ['code' => 'version']);
}

$issues = site_content_validate($content);
if ($issues !== []) {
    api_error('Fix the validation issues before saving.', 422, ['code' => 'validation', 'issues' => $issues]);
}

try {
    $pdo = db_or_fail();
} catch (Throwable $e) {
    api_database_unavailable($e, 'admin content save');
}

try {
    // Guarantees the row (and tables) exist before the locking transaction.
    site_content_load($pdo);
    $saved = site_content_save($pdo, $content, (int) $version, (string) $user['email'], $note);
    $revisions = site_content_revisions($pdo, 20);
} catch (SiteContentConflictException $e) {
    api_error(
        'The content was changed somewhere else since you loaded it. Reload, then re-apply your changes.',
        409,
        ['code' => 'conflict', 'currentVersion' => $e->currentVersion]
    );
} catch (Throwable $e) {
    error_log('[api admin content save] ' . $e->getMessage());
    api_error('The content could not be saved right now. Please try again.', 500, ['code' => 'save']);
}

api_json([
    'ok' => true,
    'content' => $saved['content'],
    'version' => $saved['version'],
    'updatedAt' => $saved['updatedAt'],
    'updatedBy' => $saved['updatedBy'],
    'revisions' => $revisions,
]);
