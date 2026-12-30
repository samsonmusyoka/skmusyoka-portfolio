<?php
/**
 * Projects / case studies listing with server-side category filtering and
 * pagination. Each card summarises the problem, architecture and result.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$page = 'projects';
$categories = project_categories();
$activeCategory = isset($_GET['category']) && is_string($_GET['category']) ? trim($_GET['category']) : '';
if ($activeCategory !== '' && !array_key_exists($activeCategory, $categories)) {
    $activeCategory = '';
}

$perPage = 9;
$currentPage = max(1, (int) ($_GET['page'] ?? 1));
$totalProjects = count_projects($activeCategory);
$totalPages = max(1, (int) ceil($totalProjects / $perPage));
if ($currentPage > $totalPages) {
    $currentPage = $totalPages;
}
$projects = get_projects($activeCategory, $perPage, false, ($currentPage - 1) * $perPage);

$canonicalPath = 'projects';
$query = [];
if ($activeCategory !== '') {
    $query['category'] = $activeCategory;
}
if ($currentPage > 1) {
    $query['page'] = $currentPage;
}
if ($query !== []) {
    $canonicalPath .= '?' . http_build_query($query);
}

$categoryLabel = $activeCategory !== '' ? $categories[$activeCategory] : '';
$meta = [
    'title' => $activeCategory !== ''
        ? $categoryLabel . ' Case Studies — Samson Musyoka (SK Musyoka)'
        : 'Case Studies — AWS, n8n Automation & ICT Projects | Samson Musyoka',
    'description' => $activeCategory !== ''
        ? 'Read ' . strtolower($categoryLabel) . ' case studies by Samson Musyoka (SK Musyoka): the business problem, the architecture, and the measurable result.'
        : 'Real cloud migration, n8n automation, ICT consulting and custom software case studies by Samson Musyoka (SK Musyoka), Nairobi, Kenya.',
    'canonical' => $canonicalPath,
    'og_type' => 'website',
];

$canonicalUrl = canonical_url($canonicalPath);
$breadcrumbItems = [
    ['name' => 'Home', 'url' => url()],
    ['name' => 'Case Studies', 'url' => url('projects')],
];
if ($activeCategory !== '') {
    $breadcrumbItems[] = ['name' => $categoryLabel, 'url' => url('projects') . '?category=' . rawurlencode($activeCategory)];
}
$schemaNodes = [
    schema_webpage('CollectionPage', $canonicalUrl, $meta['title'], $meta['description'], [
        'mainEntity' => ['@id' => $canonicalUrl . '#itemlist'],
    ]),
    schema_breadcrumbs($breadcrumbItems, $canonicalUrl),
    schema_item_list($projects, 'Case studies by Samson Musyoka', $canonicalUrl, 'Article'),
];

$pageLink = static function (int $targetPage) use ($activeCategory): string {
    $params = [];
    if ($activeCategory !== '') {
        $params['category'] = $activeCategory;
    }
    if ($targetPage > 1) {
        $params['page'] = $targetPage;
    }
    return url('projects') . ($params !== [] ? '?' . http_build_query($params) : '');
};

require __DIR__ . '/includes/header.php';
?>

<section class="page-hero page-hero--compact" aria-labelledby="projects-title">
    <div class="container">
        <nav class="breadcrumbs" aria-label="Breadcrumb">
            <a href="<?= e(url()) ?>">Home</a><span aria-hidden="true">/</span><span aria-current="page">Case Studies</span>
        </nav>
        <div class="page-hero__grid page-hero__grid--wide">
            <div>
                <p class="eyebrow">Case studies</p>
                <h1 id="projects-title">Systems that work in the real world.</h1>
                <p class="lead">Cloud migrations, automation builds, ICT roadmaps, and custom applications — each documented as <strong>problem → architecture → solution → measurable result</strong>.</p>
            </div>
            <ul class="page-hero__points" aria-label="Case study structure">
                <li><span>01</span><strong>Problem</strong><p>The business pain, in plain language.</p></li>
                <li><span>02</span><strong>Architecture</strong><p>The design choices that addressed it.</p></li>
                <li><span>03</span><strong>Result</strong><p>The outcome leadership can measure.</p></li>
            </ul>
        </div>
    </div>
</section>

<section class="section" aria-labelledby="projects-list-title">
    <div class="container">
        <h2 id="projects-list-title" class="sr-only">All case studies</h2>

        <div class="filter-bar filter-bar--links" role="navigation" aria-label="Filter case studies by category">
            <a class="filter-btn<?= $activeCategory === '' ? ' is-active' : '' ?>" href="<?= e(url('projects')) ?>"<?= $activeCategory === '' ? ' aria-current="true"' : '' ?>>All</a>
            <?php foreach ($categories as $slug => $label): ?>
            <a class="filter-btn<?= $activeCategory === $slug ? ' is-active' : '' ?>" href="<?= e(url('projects')) ?>?category=<?= e(rawurlencode($slug)) ?>"<?= $activeCategory === $slug ? ' aria-current="true"' : '' ?>><?= e($label) ?></a>
            <?php endforeach; ?>
        </div>

        <p class="results-count" role="status">
            <?php if ($activeCategory !== ''): ?>
            Showing <strong><?= e((string) count($projects)) ?></strong> of <?= e((string) $totalProjects) ?> case studies in <strong><?= e($categoryLabel) ?></strong>.
            <?php else: ?>
            Showing <strong><?= e((string) count($projects)) ?></strong> of <?= e((string) $totalProjects) ?> case studies.
            <?php endif; ?>
        </p>

        <?php if ($projects !== []): ?>
        <div class="projects-grid">
            <?php foreach ($projects as $project): ?>
            <article class="project-card card tilt reveal" data-tilt>
                <a class="project-card__cover" href="<?= e($project['url']) ?>" tabindex="-1" aria-hidden="true">
                    <?= item_cover($project, category_label((string) $project['category']), category_mark((string) $project['category']), 'orbit') ?>
                </a>
                <div class="project-card__body">
                    <div class="meta-row">
                        <span class="tag tag--<?= e($project['accent']) ?>"><?= e(category_label((string) $project['category'])) ?></span>
                        <span class="meta-muted"><?= e($project['client_label']) ?></span>
                    </div>
                    <h3><a href="<?= e($project['url']) ?>"><?= e($project['title']) ?></a></h3>
                    <p><?= e($project['summary']) ?></p>

                    <?php if ($project['metrics'] !== []): ?>
                    <ul class="metric-chips" aria-label="Key results">
                        <?php foreach (array_slice($project['metrics'], 0, 2) as $metric): ?>
                        <li><strong><?= e($metric['value']) ?></strong><span><?= e($metric['label']) ?></span></li>
                        <?php endforeach; ?>
                    </ul>
                    <?php endif; ?>

                    <?php if ($project['tech_stack'] !== []): ?>
                    <ul class="tech-list" aria-label="Technologies used">
                        <?php foreach (array_slice($project['tech_stack'], 0, 4) as $tech): ?>
                        <li><?= e($tech) ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <?php endif; ?>

                    <a class="text-link" href="<?= e($project['url']) ?>">
                        <span>Read case study</span>
                        <?= icon('arrow-right') ?>
                    </a>
                </div>
            </article>
            <?php endforeach; ?>
        </div>

        <?php if ($totalPages > 1): ?>
        <nav class="pagination" aria-label="Case studies pagination">
            <?php if ($currentPage > 1): ?>
            <a class="pagination__link" href="<?= e($pageLink($currentPage - 1)) ?>" rel="prev"><?= icon('arrow-right', 'icon--flip') ?><span>Previous</span></a>
            <?php endif; ?>
            <ol class="pagination__pages">
                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                <li>
                    <?php if ($p === $currentPage): ?>
                    <span class="pagination__page is-active" aria-current="page"><?= e((string) $p) ?></span>
                    <?php else: ?>
                    <a class="pagination__page" href="<?= e($pageLink($p)) ?>"><?= e((string) $p) ?></a>
                    <?php endif; ?>
                </li>
                <?php endfor; ?>
            </ol>
            <?php if ($currentPage < $totalPages): ?>
            <a class="pagination__link" href="<?= e($pageLink($currentPage + 1)) ?>" rel="next"><span>Next</span><?= icon('arrow-right') ?></a>
            <?php endif; ?>
        </nav>
        <?php endif; ?>

        <?php else: ?>
        <div class="empty-state">
            <h3>No case studies in this category yet.</h3>
            <p>Browse <a href="<?= e(url('projects')) ?>">all case studies</a> or <a href="<?= e(url('contact')) ?>#contact-form">get in touch</a> about a project like this.</p>
        </div>
        <?php endif; ?>
    </div>
</section>

<section class="section section--cta" aria-labelledby="projects-cta-title">
    <div class="container">
        <div class="cta-band">
            <div>
                <p class="eyebrow eyebrow--light">Your project could be next</p>
                <h2 id="projects-cta-title">Have a similar problem on your desk?</h2>
                <p>Tell me where you are today and what a win looks like. I will tell you honestly whether I can help.</p>
            </div>
            <div class="cta-band__actions">
                <a class="btn btn--light btn--lg" href="<?= e(consultation_url()) ?>"<?= booking_url() !== '' ? ' target="_blank" rel="noopener noreferrer"' : '' ?>><?= icon('calendar') ?><span>Book a free consultation</span></a>
                <a class="btn btn--ghost-light btn--lg" href="<?= e(url('insights')) ?>"><span>Read insights</span><?= icon('arrow-right') ?></a>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
