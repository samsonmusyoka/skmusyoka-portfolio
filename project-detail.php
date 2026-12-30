<?php
/**
 * Case study detail page.
 *
 * URL: /projects/{slug} (rewritten by .htaccess / router.php)
 * Structure: problem -> architecture -> solution -> measurable result.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$slug = isset($_GET['slug']) && is_string($_GET['slug']) ? trim($_GET['slug']) : '';
$project = get_project($slug);

if ($project === null) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}

$page = 'projects';
$projectUrl = (string) $project['url'];
$meta = [
    'title' => $project['title'] . ' — Case Study | Samson Musyoka',
    'description' => excerpt_text((string) $project['summary'], 155),
    'canonical' => 'projects/' . $project['slug'],
    'og_type' => 'article',
    'article' => [
        'published_time' => $project['published_at'] ?? null,
        'modified_time' => $project['updated_at'] ?? $project['published_at'] ?? null,
        'section' => category_label((string) $project['category']),
        'tags' => $project['tech_stack'],
    ],
];

$schemaNodes = [
    schema_webpage('WebPage', $projectUrl, $meta['title'], $meta['description'], [
        'primaryImageOfPage' => ['@type' => 'ImageObject', 'url' => url('assets/img/og-cover.svg')],
    ]),
    schema_breadcrumbs([
        ['name' => 'Home', 'url' => url()],
        ['name' => 'Case Studies', 'url' => url('projects')],
        ['name' => $project['title'], 'url' => $projectUrl],
    ], $projectUrl),
    schema_case_study($project),
];

$renderProse = static function (string $text): string {
    $parts = preg_split('/\R{2,}/', trim($text)) ?: [];
    $html = '';
    foreach ($parts as $part) {
        $part = trim($part);
        if ($part !== '') {
            $html .= '<p>' . e($part) . '</p>';
        }
    }
    return $html;
};

$otherProjects = array_values(array_filter(get_projects(), static fn (array $p): bool => (int) $p['id'] !== (int) $project['id']));
$otherProjects = array_slice($otherProjects, 0, 3);

$serviceMap = [
    'cloud'      => 'cloud-migration',
    'automation' => 'n8n-workflow-automation',
    'consulting' => 'ict-consulting',
    'software'   => 'custom-software',
];
$relatedService = $serviceMap[$project['category']] ?? 'not-sure';

require __DIR__ . '/includes/header.php';
?>

<article class="case-study" aria-labelledby="case-title">
    <header class="page-hero case-hero">
        <div class="container">
            <nav class="breadcrumbs" aria-label="Breadcrumb">
                <a href="<?= e(url()) ?>">Home</a><span aria-hidden="true">/</span>
                <a href="<?= e(url('projects')) ?>">Case Studies</a><span aria-hidden="true">/</span>
                <span aria-current="page"><?= e($project['title']) ?></span>
            </nav>

            <div class="case-hero__grid">
                <div class="case-hero__copy">
                    <div class="meta-row">
                        <span class="tag tag--<?= e($project['accent']) ?>"><?= e(category_label((string) $project['category'])) ?></span>
                        <span class="meta-muted"><?= e($project['client_label']) ?></span>
                    </div>
                    <h1 id="case-title"><?= e($project['title']) ?></h1>
                    <p class="lead"><?= e($project['summary']) ?></p>
                    <div class="case-hero__meta">
                        <span><?= icon('calendar') ?><time datetime="<?= e(iso_date($project['published_at'] ?? null)) ?>"><?= e(format_date($project['published_at'] ?? null)) ?></time></span>
                        <span><?= icon('clock') ?>Updated <?= e(format_date($project['updated_at'] ?? $project['published_at'] ?? null)) ?></span>
                    </div>
                </div>

                <div class="case-hero__cover">
                    <?= item_cover($project, category_label((string) $project['category']), category_mark((string) $project['category']), 'orbit', $project['title'] . ' cover illustration') ?>
                </div>
            </div>

            <?php if ($project['metrics'] !== []): ?>
            <dl class="results-band" aria-label="Measurable results">
                <?php foreach ($project['metrics'] as $metric): ?>
                <div class="result-stat">
                    <dt><?= e($metric['label']) ?></dt>
                    <dd><?= e($metric['value']) ?></dd>
                </div>
                <?php endforeach; ?>
            </dl>
            <?php endif; ?>
        </div>
    </header>

    <div class="section">
        <div class="container case-layout">
            <div class="case-layout__main">
                <section class="case-section" aria-labelledby="case-problem">
                    <p class="case-section__label"><span>01</span> The problem</p>
                    <h2 id="case-problem">What was not working</h2>
                    <div class="case-section__body">
                        <?= $renderProse((string) $project['problem']) ?>
                    </div>
                </section>

                <section class="case-section case-section--architecture" aria-labelledby="case-architecture">
                    <p class="case-section__label"><span>02</span> The architecture</p>
                    <h2 id="case-architecture">How the solution was designed</h2>
                    <div class="case-section__body">
                        <?= $renderProse((string) $project['architecture']) ?>
                    </div>
                    <?php if ($project['tech_stack'] !== []): ?>
                    <div class="architecture-stack">
                        <h3>Stack &amp; building blocks</h3>
                        <ul class="tag-cloud tag-cloud--lg">
                            <?php foreach ($project['tech_stack'] as $tech): ?>
                            <li><?= e($tech) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <?php endif; ?>
                </section>

                <section class="case-section" aria-labelledby="case-solution">
                    <p class="case-section__label"><span>03</span> The delivery</p>
                    <h2 id="case-solution">What we built and rolled out</h2>
                    <div class="case-section__body">
                        <?= $renderProse((string) $project['solution']) ?>
                    </div>
                </section>

                <section class="case-section case-section--result" aria-labelledby="case-result">
                    <p class="case-section__label"><span>04</span> The result</p>
                    <h2 id="case-result">The measurable business outcome</h2>
                    <div class="case-section__body">
                        <?= $renderProse((string) $project['result']) ?>
                    </div>
                    <?php if ($project['metrics'] !== []): ?>
                    <ul class="result-list">
                        <?php foreach ($project['metrics'] as $metric): ?>
                        <li><?= icon('check') ?><span><strong><?= e($metric['value']) ?></strong> — <?= e($metric['label']) ?></span></li>
                        <?php endforeach; ?>
                    </ul>
                    <?php endif; ?>
                </section>
            </div>

            <aside class="case-layout__aside" aria-label="Case study sidebar">
                <div class="side-card side-card--sticky">
                    <h3>At a glance</h3>
                    <dl class="side-facts">
                        <div><dt>Client</dt><dd><?= e($project['client_label']) ?></dd></div>
                        <div><dt>Category</dt><dd><?= e(category_label((string) $project['category'])) ?></dd></div>
                        <div><dt>Published</dt><dd><?= e(format_date($project['published_at'] ?? null)) ?></dd></div>
                        <?php if ($project['tech_stack'] !== []): ?>
                        <div><dt>Stack</dt><dd><?= e(implode(', ', $project['tech_stack'])) ?></dd></div>
                        <?php endif; ?>
                    </dl>
                    <div class="side-card__divider"></div>
                    <h3>Need an outcome like this?</h3>
                    <p>Bring your current setup to a free 30-minute consultation. We will map the first practical steps together.</p>
                    <a class="btn btn--primary btn--block" href="<?= e(consultation_url()) ?>"<?= booking_url() !== '' ? ' target="_blank" rel="noopener noreferrer"' : '' ?>><?= icon('calendar') ?><span>Book a free consultation</span></a>
                    <a class="text-link" href="<?= e(url('contact')) ?>?service=<?= e(rawurlencode($relatedService)) ?>#contact-form"><span>Discuss a similar project</span><?= icon('arrow-up-right') ?></a>
                </div>

                <div class="side-card side-card--accent">
                    <span class="icon-box icon-box--emerald"><?= icon('shield') ?></span>
                    <h3>A note on results</h3>
                    <p>Figures reflect the specific engagement described. Every business is different — we will define the right success measures for yours before work begins.</p>
                </div>
            </aside>
        </div>
    </div>
</article>

<?php if ($otherProjects !== []): ?>
<section class="section section--alt" aria-labelledby="more-cases-title">
    <div class="container">
        <div class="section-head">
            <div class="section-head__copy">
                <p class="eyebrow">More case studies</p>
                <h2 id="more-cases-title">See how other problems were solved.</h2>
            </div>
            <a class="btn btn--outline section-head__link" href="<?= e(url('projects')) ?>"><span>All case studies</span><?= icon('arrow-right') ?></a>
        </div>
        <div class="projects-grid">
            <?php foreach ($otherProjects as $other): ?>
            <article class="project-card card tilt reveal" data-tilt>
                <a class="project-card__cover" href="<?= e($other['url']) ?>" tabindex="-1" aria-hidden="true">
                    <?= item_cover($other, category_label((string) $other['category']), category_mark((string) $other['category']), 'orbit') ?>
                </a>
                <div class="project-card__body">
                    <div class="meta-row">
                        <span class="tag tag--<?= e($other['accent']) ?>"><?= e(category_label((string) $other['category'])) ?></span>
                        <span class="meta-muted"><?= e($other['client_label']) ?></span>
                    </div>
                    <h3><a href="<?= e($other['url']) ?>"><?= e($other['title']) ?></a></h3>
                    <p><?= e($other['summary']) ?></p>
                    <a class="text-link" href="<?= e($other['url']) ?>"><span>Read case study</span><?= icon('arrow-right') ?></a>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="section section--cta" aria-labelledby="case-cta-title">
    <div class="container">
        <div class="cta-band">
            <div>
                <p class="eyebrow eyebrow--light">Free 30-minute consultation</p>
                <h2 id="case-cta-title">Let's write your case study next.</h2>
                <p>Share the problem, the constraints, and the deadline. You will get a clear, honest view of what it takes to fix it.</p>
            </div>
            <div class="cta-band__actions">
                <a class="btn btn--light btn--lg" href="<?= e(consultation_url()) ?>"<?= booking_url() !== '' ? ' target="_blank" rel="noopener noreferrer"' : '' ?>><?= icon('calendar') ?><span>Book a free consultation</span></a>
                <a class="btn btn--ghost-light btn--lg" href="mailto:<?= e(contact_email()) ?>"><?= icon('mail') ?><span><?= e(contact_email()) ?></span></a>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
