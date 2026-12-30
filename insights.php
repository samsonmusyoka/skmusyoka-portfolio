<?php
/**
 * Insights / blog listing with category filtering, search and pagination.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$page = 'insights';
$categories = insight_categories();
$activeCategory = isset($_GET['category']) && is_string($_GET['category']) ? trim($_GET['category']) : '';
if ($activeCategory !== '' && !array_key_exists($activeCategory, $categories)) {
    $activeCategory = '';
}
$search = isset($_GET['q']) && is_string($_GET['q']) ? mb_substr(trim($_GET['q']), 0, 100) : '';

$perPage = 6;
$currentPage = max(1, (int) ($_GET['page'] ?? 1));
$totalPosts = count_posts($activeCategory, $search);
$totalPages = max(1, (int) ceil($totalPosts / $perPage));
if ($currentPage > $totalPages) {
    $currentPage = $totalPages;
}
$posts = get_posts($activeCategory, $perPage, ($currentPage - 1) * $perPage, false, $search);
$highlightFirst = $activeCategory === '' && $search === '' && $currentPage === 1 && count($posts) > 1;

$query = [];
if ($activeCategory !== '') {
    $query['category'] = $activeCategory;
}
if ($search !== '') {
    $query['q'] = $search;
}
if ($currentPage > 1) {
    $query['page'] = $currentPage;
}
$canonicalPath = 'insights' . ($query !== [] ? '?' . http_build_query($query) : '');
$canonicalUrl = canonical_url($canonicalPath);

$categoryLabel = $activeCategory !== '' ? $categories[$activeCategory] : '';
if ($search !== '') {
    $metaTitle = 'Search: “' . $search . '” — Insights | Samson Musyoka';
    $metaDescription = 'Search results for “' . $search . '” across articles on AWS, n8n automation, cloud security and ICT strategy.';
} elseif ($activeCategory !== '') {
    $metaTitle = $categoryLabel . ' Articles — Insights | Samson Musyoka';
    $metaDescription = 'Practical ' . strtolower($categoryLabel) . ' articles by Samson Musyoka (SK Musyoka), Cloud Engineer and AWS Solutions Architect in Nairobi, Kenya.';
} else {
    $metaTitle = 'Insights — AWS, n8n Automation & ICT Guides | Samson Musyoka';
    $metaDescription = 'Technical guides and field notes by Samson Musyoka (SK Musyoka) on AWS cloud migration, n8n workflow automation, cloud costs, and ICT strategy for SMEs.';
}

$meta = [
    'title' => $metaTitle,
    'description' => $metaDescription,
    'canonical' => $canonicalPath,
    'robots' => $search !== '' ? 'noindex, follow' : 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1',
    'og_type' => 'website',
];

$breadcrumbItems = [
    ['name' => 'Home', 'url' => url()],
    ['name' => 'Insights', 'url' => url('insights')],
];
if ($activeCategory !== '') {
    $breadcrumbItems[] = ['name' => $categoryLabel, 'url' => url('insights') . '?category=' . rawurlencode($activeCategory)];
}
$schemaNodes = [
    schema_webpage('CollectionPage', $canonicalUrl, $metaTitle, $metaDescription, [
        'mainEntity' => ['@id' => $canonicalUrl . '#itemlist'],
    ]),
    schema_breadcrumbs($breadcrumbItems, $canonicalUrl),
    schema_item_list($posts, 'Insights by Samson Musyoka', $canonicalUrl, 'BlogPosting'),
];

$insightsLink = static function (array $overrides = []) use ($activeCategory, $search): string {
    $params = array_filter([
        'category' => $overrides['category'] ?? $activeCategory,
        'q' => $overrides['q'] ?? $search,
        'page' => $overrides['page'] ?? null,
    ], static fn ($value): bool => $value !== null && $value !== '' && $value !== 1);
    return url('insights') . ($params !== [] ? '?' . http_build_query($params) : '');
};

require __DIR__ . '/includes/header.php';
?>

<section class="page-hero page-hero--compact" aria-labelledby="insights-title">
    <div class="container">
        <nav class="breadcrumbs" aria-label="Breadcrumb">
            <a href="<?= e(url()) ?>">Home</a><span aria-hidden="true">/</span><span aria-current="page">Insights</span>
        </nav>
        <div class="page-hero__grid page-hero__grid--wide">
            <div>
                <p class="eyebrow">Insights &amp; field notes</p>
                <h1 id="insights-title">Practical thinking for cloud-first businesses.</h1>
                <p class="lead">Guides on AWS migration, n8n automation, cloud costs, and ICT strategy — written for founders and operations leaders who need results, not buzzwords.</p>
            </div>
            <div class="page-hero__search">
                <p>Looking for something specific?</p>
                <form class="search-form" action="<?= e(url('insights')) ?>" method="get" role="search">
                    <label class="sr-only" for="insights-search">Search insights</label>
                    <?php if ($activeCategory !== ''): ?>
                    <input type="hidden" name="category" value="<?= e($activeCategory) ?>">
                    <?php endif; ?>
                    <input type="search" id="insights-search" name="q" value="<?= e($search) ?>" placeholder="Search: AWS, n8n, costs…" maxlength="100">
                    <button class="btn btn--primary" type="submit"><?= icon('sparkles') ?><span>Search</span></button>
                </form>
            </div>
        </div>
    </div>
</section>

<section class="section" aria-labelledby="insights-list-title">
    <div class="container">
        <h2 id="insights-list-title" class="sr-only">Articles</h2>

        <div class="filter-bar filter-bar--links" role="navigation" aria-label="Filter insights by category">
            <a class="filter-btn<?= $activeCategory === '' ? ' is-active' : '' ?>" href="<?= e($insightsLink(['category' => ''])) ?>"<?= $activeCategory === '' ? ' aria-current="true"' : '' ?>>All</a>
            <?php foreach ($categories as $slug => $label): ?>
            <a class="filter-btn<?= $activeCategory === $slug ? ' is-active' : '' ?>" href="<?= e($insightsLink(['category' => $slug])) ?>"<?= $activeCategory === $slug ? ' aria-current="true"' : '' ?>><?= e($label) ?></a>
            <?php endforeach; ?>
        </div>

        <div class="results-count results-count--split" role="status">
            <span>
                <?php if ($search !== ''): ?>
                Results for <strong>“<?= e($search) ?>”</strong> — <?= e((string) $totalPosts) ?> article<?= $totalPosts === 1 ? '' : 's' ?>.
                <?php elseif ($activeCategory !== ''): ?>
                <strong><?= e((string) $totalPosts) ?></strong> article<?= $totalPosts === 1 ? '' : 's' ?> in <strong><?= e($categoryLabel) ?></strong>.
                <?php else: ?>
                <strong><?= e((string) $totalPosts) ?></strong> article<?= $totalPosts === 1 ? '' : 's' ?> on cloud, automation, and ICT strategy.
                <?php endif; ?>
            </span>
            <?php if ($search !== '' || $activeCategory !== '' || $currentPage > 1): ?>
            <a class="text-link" href="<?= e(url('insights')) ?>"><span>Reset filters</span><?= icon('close') ?></a>
            <?php endif; ?>
        </div>

        <?php if ($posts !== []): ?>
        <div class="posts-grid<?= $highlightFirst ? ' posts-grid--featured' : '' ?>">
            <?php foreach ($posts as $index => $post): ?>
            <article class="post-card card tilt reveal<?= $highlightFirst && $index === 0 ? ' post-card--featured' : '' ?>" data-tilt>
                <a class="post-card__cover" href="<?= e($post['url']) ?>" tabindex="-1" aria-hidden="true">
                    <?= item_cover($post, category_label((string) $post['category'], 'post'), 'SK', $index % 2 === 0 ? 'grid' : 'wave') ?>
                </a>
                <div class="post-card__body">
                    <div class="meta-row">
                        <span class="tag tag--<?= e($post['accent']) ?>"><?= e(category_label((string) $post['category'], 'post')) ?></span>
                        <?php if ($highlightFirst && $index === 0): ?><span class="tag tag--featured">Featured</span><?php endif; ?>
                        <span class="meta-muted"><?= e((string) $post['read_time']) ?> min read</span>
                    </div>
                    <h3><a href="<?= e($post['url']) ?>"><?= e($post['title']) ?></a></h3>
                    <p><?= e($post['excerpt']) ?></p>
                    <?php if ($highlightFirst && $index === 0 && $post['tags'] !== []): ?>
                    <ul class="tag-cloud" aria-label="Topics">
                        <?php foreach (array_slice($post['tags'], 0, 4) as $tag): ?><li><?= e($tag) ?></li><?php endforeach; ?>
                    </ul>
                    <?php endif; ?>
                    <div class="post-card__foot">
                        <time datetime="<?= e(iso_date($post['published_at'] ?? null)) ?>"><?= e(format_date($post['published_at'] ?? null)) ?></time>
                        <a class="text-link" href="<?= e($post['url']) ?>"><span>Read article</span><?= icon('arrow-right') ?></a>
                    </div>
                </div>
            </article>
            <?php endforeach; ?>
        </div>

        <?php if ($totalPages > 1): ?>
        <nav class="pagination" aria-label="Insights pagination">
            <?php if ($currentPage > 1): ?>
            <a class="pagination__link" href="<?= e($insightsLink(['page' => $currentPage - 1])) ?>" rel="prev"><?= icon('arrow-right', 'icon--flip') ?><span>Previous</span></a>
            <?php endif; ?>
            <ol class="pagination__pages">
                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                <li>
                    <?php if ($p === $currentPage): ?>
                    <span class="pagination__page is-active" aria-current="page"><?= e((string) $p) ?></span>
                    <?php else: ?>
                    <a class="pagination__page" href="<?= e($insightsLink(['page' => $p])) ?>"><?= e((string) $p) ?></a>
                    <?php endif; ?>
                </li>
                <?php endfor; ?>
            </ol>
            <?php if ($currentPage < $totalPages): ?>
            <a class="pagination__link" href="<?= e($insightsLink(['page' => $currentPage + 1])) ?>" rel="next"><span>Next</span><?= icon('arrow-right') ?></a>
            <?php endif; ?>
        </nav>
        <?php endif; ?>

        <?php else: ?>
        <div class="empty-state">
            <h3>No articles matched your search.</h3>
            <p>Try a broader term such as “AWS”, “n8n”, or “cost”, or <a href="<?= e(url('insights')) ?>">browse all insights</a>.</p>
        </div>
        <?php endif; ?>
    </div>
</section>

<section class="section section--cta" aria-labelledby="insights-cta-title">
    <div class="container">
        <div class="cta-band">
            <div>
                <p class="eyebrow eyebrow--light">From reading to results</p>
                <h2 id="insights-cta-title">Want this applied to your business?</h2>
                <p>Reading is a good start. A 30-minute consultation turns the ideas into a plan for your actual stack.</p>
            </div>
            <div class="cta-band__actions">
                <a class="btn btn--light btn--lg" href="<?= e(consultation_url()) ?>"<?= booking_url() !== '' ? ' target="_blank" rel="noopener noreferrer"' : '' ?>><?= icon('calendar') ?><span>Book a free consultation</span></a>
                <a class="btn btn--ghost-light btn--lg" href="<?= e(url('projects')) ?>"><span>See case studies</span><?= icon('arrow-right') ?></a>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
