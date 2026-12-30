<?php
/**
 * Dynamic XML sitemap.
 *
 * Mapped to /sitemap.xml by .htaccess (and by router.php for local preview).
 * Includes static pages plus every published project and article.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

header('Content-Type: application/xml; charset=UTF-8');
header('Cache-Control: public, max-age=3600');

$xml = static fn (string $value): string => htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');

$urls = [];
$projects = get_projects();
$posts = get_posts();

$dates = [strtotime(date('Y-m-d'))];
foreach ($projects as $project) {
    $timestamp = strtotime((string) ($project['updated_at'] ?? $project['published_at'] ?? ''));
    if ($timestamp !== false) {
        $dates[] = $timestamp;
    }
}
foreach ($posts as $post) {
    $timestamp = strtotime((string) ($post['updated_at'] ?? $post['published_at'] ?? ''));
    if ($timestamp !== false) {
        $dates[] = $timestamp;
    }
}
$siteUpdated = date('Y-m-d', max($dates));

$urls[] = ['loc' => url(), 'lastmod' => $siteUpdated, 'changefreq' => 'weekly', 'priority' => '1.0'];
$urls[] = ['loc' => url('about'), 'lastmod' => $siteUpdated, 'changefreq' => 'monthly', 'priority' => '0.8'];
$urls[] = ['loc' => url('projects'), 'lastmod' => $siteUpdated, 'changefreq' => 'weekly', 'priority' => '0.9'];
$urls[] = ['loc' => url('insights'), 'lastmod' => $siteUpdated, 'changefreq' => 'weekly', 'priority' => '0.9'];
$urls[] = ['loc' => url('contact'), 'lastmod' => $siteUpdated, 'changefreq' => 'monthly', 'priority' => '0.8'];
$urls[] = ['loc' => url('privacy'), 'lastmod' => $siteUpdated, 'changefreq' => 'yearly', 'priority' => '0.3'];

foreach ($projects as $project) {
    $timestamp = strtotime((string) ($project['updated_at'] ?? $project['published_at'] ?? ''));
    $urls[] = [
        'loc' => (string) $project['url'],
        'lastmod' => date('Y-m-d', $timestamp !== false ? $timestamp : time()),
        'changefreq' => 'monthly',
        'priority' => '0.8',
    ];
}

foreach ($posts as $post) {
    $timestamp = strtotime((string) ($post['updated_at'] ?? $post['published_at'] ?? ''));
    $urls[] = [
        'loc' => (string) $post['url'],
        'lastmod' => date('Y-m-d', $timestamp !== false ? $timestamp : time()),
        'changefreq' => 'monthly',
        'priority' => '0.7',
    ];
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<?php foreach ($urls as $entry): ?>
    <url>
        <loc><?= $xml($entry['loc']) ?></loc>
        <lastmod><?= $xml($entry['lastmod']) ?></lastmod>
        <changefreq><?= $xml($entry['changefreq']) ?></changefreq>
        <priority><?= $xml($entry['priority']) ?></priority>
    </url>
<?php endforeach; ?>
</urlset>
