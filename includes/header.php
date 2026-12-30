<?php
/**
 * Shared document head, SEO metadata, structured data and site header.
 *
 * Expected variables (optional):
 *   $page        string  Active navigation key.
 *   $meta        array   title, description, canonical, robots, og_type, image, article.
 *   $schemaNodes array   Extra JSON-LD nodes for this page.
 *   $bodyClass   string  Extra classes for <body>.
 */
declare(strict_types=1);

if (!defined('APP_ROOT')) {
    http_response_code(500);
    exit('Bootstrap not loaded.');
}

$page = $page ?? 'home';
$meta = array_merge([
    'title' => 'Samson Musyoka — Cloud Engineer, AWS Solutions Architect & n8n Automation Expert',
    'description' => 'Samson Musyoka (SK Musyoka) is a Nairobi-based Cloud Engineer, AWS Solutions Architect, n8n Automation Expert, and ICT Consultant helping SMEs and startups migrate to AWS, automate workflows, and build reliable systems.',
    'canonical' => '',
    'robots' => 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1',
    'og_type' => 'website',
    'image' => 'assets/img/og-cover.svg',
    'image_alt' => 'Samson Musyoka — Cloud Engineer, AWS Solutions Architect and n8n Automation Expert in Nairobi, Kenya',
    'article' => null,
], $meta ?? []);

$schemaNodes = $schemaNodes ?? [];
$bodyClass = trim('page-' . $page . ' ' . ($bodyClass ?? ''));
$canonical = canonical_url((string) $meta['canonical']);
$ogImage = url((string) $meta['image']);
$booking = booking_url();
$ctaHref = consultation_url();
$ctaExternal = $booking !== '';
$socials = social_links();
$navItems = [
    'home'     => ['label' => 'Home', 'href' => url()],
    'about'    => ['label' => 'About', 'href' => url('about')],
    'projects' => ['label' => 'Case Studies', 'href' => url('projects')],
    'insights' => ['label' => 'Insights', 'href' => url('insights')],
    'contact'  => ['label' => 'Contact', 'href' => url('contact')],
];
$jsonLd = json_ld_encode(schema_graph($schemaNodes));
$siteAnnouncements = announcements_active_safe();
?>
<!DOCTYPE html>
<html lang="en-KE" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($meta['title']) ?></title>
    <meta name="description" content="<?= e($meta['description']) ?>">
    <meta name="robots" content="<?= e($meta['robots']) ?>">
    <meta name="author" content="Samson Musyoka">
    <meta name="color-scheme" content="light dark">
    <meta name="theme-color" content="#07111f" media="(prefers-color-scheme: dark)">
    <meta name="theme-color" content="#f6f8fc" media="(prefers-color-scheme: light)">
    <link rel="canonical" href="<?= e($canonical) ?>">

    <meta property="og:site_name" content="Samson Musyoka — SK Musyoka">
    <meta property="og:locale" content="en_KE">
    <meta property="og:type" content="<?= e($meta['og_type']) ?>">
    <meta property="og:title" content="<?= e($meta['title']) ?>">
    <meta property="og:description" content="<?= e($meta['description']) ?>">
    <meta property="og:url" content="<?= e($canonical) ?>">
    <meta property="og:image" content="<?= e($ogImage) ?>">
    <meta property="og:image:type" content="image/svg+xml">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="<?= e($meta['image_alt']) ?>">
    <?php if (is_array($meta['article'])): ?>
    <meta property="article:published_time" content="<?= e(iso_date($meta['article']['published_time'] ?? null)) ?>">
    <meta property="article:modified_time" content="<?= e(iso_date($meta['article']['modified_time'] ?? $meta['article']['published_time'] ?? null)) ?>">
    <meta property="article:section" content="<?= e($meta['article']['section'] ?? 'Insights') ?>">
    <?php foreach (($meta['article']['tags'] ?? []) as $tag): ?>
    <meta property="article:tag" content="<?= e($tag) ?>">
    <?php endforeach; ?>
    <?php endif; ?>

    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:site" content="@skmusyoka_">
    <meta name="twitter:creator" content="@skmusyoka_">
    <meta name="twitter:title" content="<?= e($meta['title']) ?>">
    <meta name="twitter:description" content="<?= e($meta['description']) ?>">
    <meta name="twitter:image" content="<?= e($ogImage) ?>">
    <meta name="twitter:image:alt" content="<?= e($meta['image_alt']) ?>">

    <link rel="icon" href="<?= e(asset('assets/img/favicon-64.png')) ?>" type="image/png" sizes="64x64">
    <link rel="icon" href="<?= e(asset('assets/img/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="apple-touch-icon" href="<?= e(asset('assets/img/apple-touch-icon.png')) ?>" sizes="180x180">
    <link rel="preload" href="<?= e(asset('assets/css/style.css')) ?>" as="style">
    <link rel="stylesheet" href="<?= e(asset('assets/css/style.css')) ?>">

    <script>
        (function () {
            try {
                var saved = localStorage.getItem('skm-theme');
                var theme = saved === 'dark' || saved === 'light'
                    ? saved
                    : (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
                document.documentElement.setAttribute('data-theme', theme);
            } catch (e) { /* keep the light default */ }
        })();
    </script>

    <script type="application/ld+json"><?= $jsonLd ?></script>
</head>
<body class="<?= e($bodyClass) ?>">
<a class="skip-link" href="#main">Skip to main content</a>

<?= announcements_render_bars($siteAnnouncements) ?>

<header class="site-header" id="site-header">
    <div class="container header__inner">
        <a class="brand" href="<?= e(url()) ?>" aria-label="Samson Musyoka — home">
            <span class="brand__mark" aria-hidden="true">
                <img src="<?= e(asset('assets/img/logo-96.png')) ?>" alt="" width="96" height="96" decoding="async">
            </span>
            <span class="brand__text">
                <span class="brand__name">Samson Musyoka</span>
                <span class="brand__role">Cloud · Automation · ICT</span>
            </span>
        </a>

        <nav class="site-nav" id="site-nav" aria-label="Primary navigation">
            <ul class="site-nav__list">
                <?php foreach ($navItems as $key => $item): ?>
                <li>
                    <a class="site-nav__link" href="<?= e($item['href']) ?>"<?= is_active_page($key, (string) $page) ?>><?= e($item['label']) ?></a>
                </li>
                <?php endforeach; ?>
            </ul>
            <div class="site-nav__actions">
                <a class="btn btn--primary btn--sm" href="<?= e($ctaHref) ?>"<?= $ctaExternal ? ' target="_blank" rel="noopener noreferrer"' : '' ?>>
                    <?= icon('calendar') ?>
                    <span>Book a free consultation</span>
                </a>
            </div>
        </nav>

        <div class="header__actions">
            <button class="icon-btn theme-toggle" type="button" data-theme-toggle aria-label="Switch colour theme" title="Toggle light and dark theme">
                <span class="theme-toggle__sun"><?= icon('sun') ?></span>
                <span class="theme-toggle__moon"><?= icon('moon') ?></span>
            </button>
            <a class="btn btn--primary btn--sm header__cta" href="<?= e($ctaHref) ?>"<?= $ctaExternal ? ' target="_blank" rel="noopener noreferrer"' : '' ?>>
                <span>Book a free consultation</span>
                <?= icon('arrow-right') ?>
            </a>
            <button class="icon-btn nav-toggle" type="button" aria-controls="site-nav" aria-expanded="false" data-nav-toggle>
                <span class="sr-only">Toggle navigation menu</span>
                <span class="nav-toggle__open"><?= icon('menu') ?></span>
                <span class="nav-toggle__close"><?= icon('close') ?></span>
            </button>
        </div>
    </div>
</header>

<main id="main" tabindex="-1">
    <?php $flashes = get_flashes(); ?>
    <?php if ($flashes !== []): ?>
    <div class="container flash-stack" aria-live="polite">
        <?php foreach ($flashes as $flash): ?>
        <div class="flash flash--<?= e($flash['type']) ?>" role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>">
            <span><?= e($flash['message']) ?></span>
            <button class="flash__close" type="button" data-dismiss-flash aria-label="Dismiss message"><?= icon('close') ?></button>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
