<?php
/**
 * Insight / article detail page.
 *
 * URL: /insights/{slug} (rewritten by .htaccess / router.php)
 * Renders Markdown safely, adds heading IDs and a table of contents, and emits
 * BlogPosting structured data.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$slug = isset($_GET['slug']) && is_string($_GET['slug']) ? trim($_GET['slug']) : '';
$post = get_post($slug);

if ($post === null) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}

$page = 'insights';
$postUrl = (string) $post['url'];
$meta = [
    'title' => $post['title'] . ' | Samson Musyoka',
    'description' => excerpt_text((string) $post['excerpt'], 155),
    'canonical' => 'insights/' . $post['slug'],
    'og_type' => 'article',
    'image_alt' => $post['title'] . ' — article by Samson Musyoka',
    'article' => [
        'published_time' => $post['published_at'] ?? null,
        'modified_time' => $post['updated_at'] ?? $post['published_at'] ?? null,
        'section' => category_label((string) $post['category'], 'post'),
        'tags' => $post['tags'],
    ],
];

$schemaNodes = [
    schema_webpage('WebPage', $postUrl, $meta['title'], $meta['description'], [
        'primaryImageOfPage' => ['@type' => 'ImageObject', 'url' => url('assets/img/og-cover.svg')],
        'datePublished' => iso_date($post['published_at'] ?? null),
        'dateModified' => iso_date($post['updated_at'] ?? $post['published_at'] ?? null),
    ]),
    schema_breadcrumbs([
        ['name' => 'Home', 'url' => url()],
        ['name' => 'Insights', 'url' => url('insights')],
        ['name' => $post['title'], 'url' => $postUrl],
    ], $postUrl),
    schema_article($post),
];

$rendered = build_toc(render_markdown((string) $post['content']));
$articleHtml = $rendered['html'];
$toc = $rendered['toc'];
$relatedPosts = get_related_posts($post, 3);

$publishedTimestamp = strtotime((string) ($post['published_at'] ?? '')) ?: time();
$updatedTimestamp = strtotime((string) ($post['updated_at'] ?? '')) ?: $publishedTimestamp;
$publishedDate = date('Y-m-d', $publishedTimestamp);
$updatedDate = date('Y-m-d', $updatedTimestamp);
$wasUpdated = $updatedDate !== $publishedDate;

$shareText = rawurlencode((string) $post['title']);
$shareUrl = rawurlencode($postUrl);
$xShare = 'https://twitter.com/intent/tweet?text=' . $shareText . '&url=' . $shareUrl . '&via=skmusyoka_';
$linkedinShare = 'https://www.linkedin.com/sharing/share-offsite/?url=' . $shareUrl;

require __DIR__ . '/includes/header.php';
?>
<div class="reading-progress" data-reading-progress aria-hidden="true"></div>

<article class="article" aria-labelledby="post-title">
    <header class="page-hero article-hero">
        <div class="container container--narrow">
            <nav class="breadcrumbs" aria-label="Breadcrumb">
                <a href="<?= e(url()) ?>">Home</a><span aria-hidden="true">/</span>
                <a href="<?= e(url('insights')) ?>">Insights</a><span aria-hidden="true">/</span>
                <span aria-current="page"><?= e($post['title']) ?></span>
            </nav>

            <div class="meta-row">
                <a class="tag tag--<?= e($post['accent']) ?>" href="<?= e(url('insights')) ?>?category=<?= e(rawurlencode((string) $post['category'])) ?>"><?= e(category_label((string) $post['category'], 'post')) ?></a>
                <span class="meta-muted"><?= e((string) $post['read_time']) ?> min read</span>
            </div>

            <h1 id="post-title"><?= e($post['title']) ?></h1>
            <p class="lead"><?= e($post['excerpt']) ?></p>

            <div class="article-byline">
                <span class="avatar" aria-hidden="true">SM</span>
                <div>
                    <strong>By <a href="<?= e(url('about')) ?>">Samson Musyoka</a></strong>
                    <span>
                        <time datetime="<?= e(iso_date($post['published_at'] ?? null)) ?>"><?= e(format_date($post['published_at'] ?? null)) ?></time>
                        <?php if ($wasUpdated): ?> · Updated <time datetime="<?= e(iso_date($post['updated_at'] ?? null)) ?>"><?= e(format_date($post['updated_at'] ?? null)) ?></time><?php endif; ?>
                    </span>
                </div>
            </div>
        </div>

        <div class="container container--narrow">
            <div class="article-cover">
                <?= item_cover($post, category_label((string) $post['category'], 'post'), 'SK', 'grid', $post['title'] . ' cover illustration') ?>
            </div>
        </div>
    </header>

    <div class="section article-body">
        <div class="container container--narrow">
            <div class="article-layout<?= count($toc) >= 2 ? ' article-layout--with-toc' : '' ?>">
                <div class="article-content prose">
                    <?= $articleHtml ?>

                    <?php if ($post['tags'] !== []): ?>
                    <footer class="article-tags">
                        <h2 class="article-tags__title">Topics</h2>
                        <ul class="tag-cloud">
                            <?php foreach ($post['tags'] as $tag): ?>
                            <li><?= e($tag) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </footer>
                    <?php endif; ?>

                    <div class="article-share" aria-label="Share this article">
                        <span>Share:</span>
                        <a class="share-btn" href="<?= e($xShare) ?>" target="_blank" rel="noopener noreferrer" aria-label="Share on X"><?= icon('x') ?><span>X</span></a>
                        <a class="share-btn" href="<?= e($linkedinShare) ?>" target="_blank" rel="noopener noreferrer" aria-label="Share on LinkedIn"><?= icon('linkedin') ?><span>LinkedIn</span></a>
                        <button class="share-btn" type="button" data-copy-url="<?= e($postUrl) ?>" aria-label="Copy article link"><?= icon('sparkles') ?><span data-copy-label>Copy link</span></button>
                    </div>

                    <aside class="author-box" aria-label="About the author">
                        <span class="avatar avatar--lg" aria-hidden="true">SM</span>
                        <div>
                            <p class="eyebrow">Written by</p>
                            <h2>Samson Musyoka (SK Musyoka)</h2>
                            <p>Cloud Engineer, AWS Solutions Architect, n8n Automation Expert, and ICT Consultant based in Nairobi, Kenya. I help SMEs and startups migrate to AWS, automate operations, and build dependable digital systems.</p>
                            <div class="author-box__links">
                                <a class="text-link" href="<?= e(url('about')) ?>"><span>About Samson</span><?= icon('arrow-right') ?></a>
                                <a class="text-link" href="<?= e(consultation_url()) ?>"<?= booking_url() !== '' ? ' target="_blank" rel="noopener noreferrer"' : '' ?>><span>Book a free consultation</span><?= icon('arrow-right') ?></a>
                            </div>
                        </div>
                    </aside>
                </div>

                <?php if (count($toc) >= 2): ?>
                <aside class="article-toc" aria-label="Table of contents">
                    <div class="side-card side-card--sticky">
                        <h2>On this page</h2>
                        <ol>
                            <?php foreach ($toc as $item): ?>
                            <li><a href="#<?= e($item['id']) ?>"><?= e($item['title']) ?></a></li>
                            <?php endforeach; ?>
                        </ol>
                        <div class="side-card__divider"></div>
                        <p class="article-toc__cta">Need help applying this to your business?</p>
                        <a class="btn btn--primary btn--block btn--sm" href="<?= e(consultation_url()) ?>"<?= booking_url() !== '' ? ' target="_blank" rel="noopener noreferrer"' : '' ?>><span>Book a free consultation</span><?= icon('arrow-right') ?></a>
                    </div>
                </aside>
                <?php endif; ?>
            </div>
        </div>
    </div>
</article>

<?php if ($relatedPosts !== []): ?>
<section class="section section--alt" aria-labelledby="related-title">
    <div class="container">
        <div class="section-head">
            <div class="section-head__copy">
                <p class="eyebrow">Keep reading</p>
                <h2 id="related-title">Related insights.</h2>
            </div>
            <a class="btn btn--outline section-head__link" href="<?= e(url('insights')) ?>"><span>All insights</span><?= icon('arrow-right') ?></a>
        </div>
        <div class="posts-grid">
            <?php foreach ($relatedPosts as $related): ?>
            <article class="post-card card tilt reveal" data-tilt>
                <a class="post-card__cover" href="<?= e($related['url']) ?>" tabindex="-1" aria-hidden="true">
                    <?= item_cover($related, category_label((string) $related['category'], 'post'), 'SK', 'wave') ?>
                </a>
                <div class="post-card__body">
                    <div class="meta-row">
                        <span class="tag tag--<?= e($related['accent']) ?>"><?= e(category_label((string) $related['category'], 'post')) ?></span>
                        <span class="meta-muted"><?= e((string) $related['read_time']) ?> min read</span>
                    </div>
                    <h3><a href="<?= e($related['url']) ?>"><?= e($related['title']) ?></a></h3>
                    <p><?= e($related['excerpt']) ?></p>
                    <div class="post-card__foot">
                        <time datetime="<?= e(iso_date($related['published_at'] ?? null)) ?>"><?= e(format_date($related['published_at'] ?? null)) ?></time>
                        <a class="text-link" href="<?= e($related['url']) ?>"><span>Read article</span><?= icon('arrow-right') ?></a>
                    </div>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="section section--cta" aria-labelledby="post-cta-title">
    <div class="container">
        <div class="cta-band">
            <div>
                <p class="eyebrow eyebrow--light">Free 30-minute consultation</p>
                <h2 id="post-cta-title">Turn this guide into a plan for your business.</h2>
                <p>Bring your current setup and the decision you are weighing. You will leave with a clearer next step — whether or not we work together.</p>
            </div>
            <div class="cta-band__actions">
                <a class="btn btn--light btn--lg" href="<?= e(consultation_url()) ?>"<?= booking_url() !== '' ? ' target="_blank" rel="noopener noreferrer"' : '' ?>><?= icon('calendar') ?><span>Book a free consultation</span></a>
                <a class="btn btn--ghost-light btn--lg" href="mailto:<?= e(contact_email()) ?>"><?= icon('mail') ?><span><?= e(contact_email()) ?></span></a>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
