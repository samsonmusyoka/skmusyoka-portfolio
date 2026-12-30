<?php
/**
 * Router for PHP's built-in development server.
 *
 * Usage: php -S 127.0.0.1:8000 router.php
 * Production uses .htaccess (Apache/LiteSpeed) instead of this file.
 *
 * Serves the PHP site, the JSON API under /api/ and the built React app
 * (frontend build output) under /app/, including the admin at /app/admin/.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli-server') {
    http_response_code(403);
    exit("This router is for local development only.\n");
}

$uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
$path = parse_url($uri, PHP_URL_PATH);
$path = is_string($path) ? rawurldecode($path) : '/';
$path = trim($path, '/');

if ($path === '') {
    require __DIR__ . '/index.php';
    return true;
}

// Internal API bootstrap (never a public endpoint).
if (str_starts_with($path, 'api/_')) {
    http_response_code(403);
    exit("Forbidden\n");
}

// API endpoints run directly.
if (preg_match('#^api/(?:admin/)?[a-z0-9-]+\.php$#', $path) === 1 && is_file(__DIR__ . '/' . $path)) {
    return false;
}

// Built React app: /app/ and /app/admin/ are the SPA shells; assets are static files.
if ($path === 'app') {
    header('Content-Type: text/html; charset=utf-8');
    readfile(__DIR__ . '/app/index.html');
    return true;
}
if ($path === 'app/admin') {
    header('Content-Type: text/html; charset=utf-8');
    readfile(__DIR__ . '/app/admin/index.html');
    return true;
}
if (str_starts_with($path, 'app/') && !str_contains($path, '..') && is_file(__DIR__ . '/' . $path)) {
    return false;
}

// Static assets and crawler files.
if (str_starts_with($path, 'assets/') && !str_contains($path, '..') && is_file(__DIR__ . '/' . $path)) {
    return false;
}
if (in_array($path, ['robots.txt', 'favicon.ico'], true) && is_file(__DIR__ . '/' . $path)) {
    return false;
}

// Admin top-level PHP pages (never admin/includes).
if (preg_match('#^admin/[a-z0-9-]+\.php$#', $path) === 1 && is_file(__DIR__ . '/' . $path)) {
    return false;
}

// Root-level PHP pages, excluding this router.
if (preg_match('#^[a-z0-9-]+\.php$#', $path) === 1 && $path !== 'router.php' && is_file(__DIR__ . '/' . $path)) {
    return false;
}

// Clean URLs mirroring .htaccess.
$routes = [
    'about'       => 'about.php',
    'projects'    => 'projects.php',
    'insights'    => 'insights.php',
    'contact'     => 'contact.php',
    'privacy'     => 'privacy.php',
    'sitemap.xml' => 'sitemap.php',
];

if (preg_match('#^projects/([a-zA-Z0-9-]+)$#', $path, $matches) === 1) {
    $_GET['slug'] = $matches[1];
    require __DIR__ . '/project-detail.php';
    return true;
}

if (preg_match('#^insights/([a-zA-Z0-9-]+)$#', $path, $matches) === 1) {
    $_GET['slug'] = $matches[1];
    require __DIR__ . '/post.php';
    return true;
}

if (isset($routes[$path])) {
    require __DIR__ . '/' . $routes[$path];
    return true;
}

http_response_code(404);
require __DIR__ . '/404.php';
return true;
