<?php
/**
 * Idempotent content seeder.
 *
 * Inserts the sample services, projects, and articles from data/fallback.php
 * into MySQL. Existing rows (matched by slug) are never overwritten, so it is
 * safe to run again after editing content in the admin panel.
 *
 * Usage: php scripts/seed.php
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This script can only be run from the command line.\n");
}

require_once __DIR__ . '/../includes/bootstrap.php';

try {
    $pdo = db_or_fail();
} catch (Throwable $e) {
    fwrite(STDERR, 'Database error: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

$data = fallback_data();
$inserted = ['services' => 0, 'projects' => 0, 'posts' => 0];

try {
    $pdo->beginTransaction();

    $serviceStmt = $pdo->prepare(
        'INSERT IGNORE INTO services (slug, title, tagline, description, deliverables, icon, accent, sort_order, is_active)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    foreach ($data['services'] ?? [] as $row) {
        $serviceStmt->execute([
            $row['slug'], $row['title'], $row['tagline'], $row['description'],
            is_string($row['deliverables'] ?? null) ? $row['deliverables'] : json_encode($row['deliverables'] ?? []),
            $row['icon'] ?? 'sparkles', $row['accent'] ?? 'blue', (int) ($row['sort_order'] ?? 0), (int) ($row['is_active'] ?? 1),
        ]);
        $inserted['services'] += $serviceStmt->rowCount();
    }

    $projectStmt = $pdo->prepare(
        'INSERT IGNORE INTO projects
            (slug, title, category, client_label, summary, problem, architecture, solution, result, metrics, tech_stack, cover_image, accent, featured, published, sort_order, published_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    foreach ($data['projects'] ?? [] as $row) {
        $projectStmt->execute([
            $row['slug'], $row['title'], $row['category'], $row['client_label'], $row['summary'],
            $row['problem'], $row['architecture'], $row['solution'], $row['result'],
            is_string($row['metrics'] ?? null) ? $row['metrics'] : json_encode($row['metrics'] ?? []),
            is_string($row['tech_stack'] ?? null) ? $row['tech_stack'] : json_encode($row['tech_stack'] ?? []),
            $row['cover_image'] ?? '', $row['accent'] ?? 'blue',
            (int) ($row['featured'] ?? 0), (int) ($row['published'] ?? 1), (int) ($row['sort_order'] ?? 0),
            $row['published_at'] ?? null,
        ]);
        $inserted['projects'] += $projectStmt->rowCount();
    }

    $postStmt = $pdo->prepare(
        'INSERT IGNORE INTO blog_posts
            (slug, title, category, tags, excerpt, content, cover_image, accent, featured, published, read_time, published_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    foreach ($data['posts'] ?? [] as $row) {
        $postStmt->execute([
            $row['slug'], $row['title'], $row['category'], $row['tags'] ?? '', $row['excerpt'], $row['content'],
            $row['cover_image'] ?? '', $row['accent'] ?? 'blue',
            (int) ($row['featured'] ?? 0), (int) ($row['published'] ?? 1),
            (int) ($row['read_time'] ?? reading_time((string) $row['content'])), $row['published_at'] ?? null,
        ]);
        $inserted['posts'] += $postStmt->rowCount();
    }

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, 'Seeding failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

echo "Seed complete (existing slugs are left untouched).\n";
echo "  Services inserted:  {$inserted['services']}\n";
echo "  Projects inserted:  {$inserted['projects']}\n";
echo "  Articles inserted:  {$inserted['posts']}\n";
echo "Next: open /admin/setup.php to create the first administrator.\n";
