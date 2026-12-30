<?php
/**
 * Seed or reset the React portfolio content in MySQL.
 *
 * Usage:
 *   php scripts/seed-content.php            # seed only if no content row exists
 *   php scripts/seed-content.php --reset    # replace stored content with the bundled default
 *   php scripts/seed-content.php --status   # print the stored version
 *
 * The default document lives in frontend/src/data/content.json. The API also
 * seeds automatically on first request, so this script is optional.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This script can only be run from the command line.\n");
}

require_once __DIR__ . '/../includes/bootstrap.php';

$args = array_slice($argv, 1);
$reset = in_array('--reset', $args, true);
$statusOnly = in_array('--status', $args, true);

try {
    $pdo = db_or_fail();
} catch (Throwable $e) {
    fwrite(STDERR, 'Database error: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

try {
    if ($statusOnly) {
        $doc = site_content_load($pdo);
        echo 'Content version ' . $doc['version'] . ' — updated ' . $doc['updatedAt']
            . ($doc['updatedBy'] !== '' ? ' by ' . $doc['updatedBy'] : '') . PHP_EOL;
        exit(0);
    }

    if ($reset) {
        $default = site_content_default();
        $issues = site_content_validate($default);
        if ($issues !== []) {
            fwrite(STDERR, "The bundled default failed validation:\n  - " . implode("\n  - ", $issues) . PHP_EOL);
            exit(1);
        }
        site_content_load($pdo);
        $saved = site_content_save($pdo, $default, (int) site_content_load($pdo)['version'], 'seed', 'Reset to bundled default');
        echo 'Content reset to the bundled default (version ' . $saved['version'] . ').' . PHP_EOL;
        exit(0);
    }

    $before = site_content_fetch_row($pdo);
    $doc = site_content_load($pdo);
    echo $before === null
        ? 'Seeded site content from frontend/src/data/content.json (version ' . $doc['version'] . ').' . PHP_EOL
        : 'Site content already exists (version ' . $doc['version'] . ') — nothing changed. Use --reset to overwrite.' . PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, 'Error: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
