<?php
/**
 * Home page.
 *
 * Positioning, services, featured case studies with category filters,
 * technical stack, testimonials, latest insights, FAQ (with FAQPage schema),
 * and the consultation form.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$loadHero3d = true;
$page = 'home';

$services = get_services();
$featuredProjects = get_projects(null, null, true);
$testimonials = get_testimonials(3);
$latestPosts = get_posts(null, 3);
$faqs = get_faqs();

$projectCategoriesInUse = [];
foreach ($featuredProjects as $project) {
    $projectCategoriesInUse[$project['category']] = category_label($project['category']);
}

$meta = [
    'title' => 'Samson Musyoka — Cloud Engineer, AWS Solutions Architect & n8n Expert',
    'description' => 'Samson Musyoka (SK Musyoka) is a Nairobi-based Cloud Engineer, AWS Solutions Architect, n8n Automation Expert & ICT Consultant for SMEs and startups.',
    'canonical' => '',
    'og_type' => 'website',
];

$schemaNodes = [
    schema_webpage('WebPage', url(), $meta['title'], $meta['description'], [
        'primaryImageOfPage' => ['@type' => 'ImageObject', 'url' => url('assets/img/og-cover.svg')],
        'breadcrumb' => ['@id' => url() . '#breadcrumb'],
    ]),
    schema_breadcrumbs([['name' => 'Home', 'url' => url()]], url()),
    schema_item_list($featuredProjects, 'Featured cloud, automation and software case studies', url(), 'Article'),
    schema_item_list($latestPosts, 'Latest insights on AWS, n8n automation and ICT strategy', url(), 'BlogPosting'),
    schema_faq_page($faqs, url()),
];

require __DIR__ . '/includes/header.php';
?>

<!-- ======================================================================
     Hero
     ====================================================================== -->
<section class="hero" aria-labelledby="hero-title">
    <div class="hero__glow hero__glow--one" aria-hidden="true"></div>
    <div class="hero__glow hero__glow--two" aria-hidden="true"></div>

    <div class="container hero__grid">
        <div class="hero__copy">
            <p class="hero__eyebrow"><span class="hero__eyebrow-dot" aria-hidden="true"></span> SK Musyoka · Nairobi, Kenya <span aria-hidden="true">→</span> Worldwide</p>
            <p class="availability"><span class="availability__dot" aria-hidden="true"></span> Available for 2026 Projects</p>

            <h1 id="hero-title" class="hero__title">
                Samson Musyoka
                <span class="hero__role">Cloud Engineer, AWS Solutions Architect &amp; n8n Automation Expert</span>
            </h1>

            <p class="hero__lead">
                I help SMEs and startups in Kenya and around the world migrate to AWS, automate repetitive work with n8n, and build dependable digital systems — without enterprise overhead or jargon.
            </p>

            <div class="hero__actions">
                <a class="btn btn--primary btn--lg" href="<?= e(consultation_url()) ?>"<?= booking_url() !== '' ? ' target="_blank" rel="noopener noreferrer"' : '' ?>>
                    <?= icon('calendar') ?>
                    <span>Book a Free Consultation</span>
                </a>
                <a class="btn btn--ghost-light btn--lg" href="#projects">
                    <span>View Case Studies</span>
                    <?= icon('arrow-right') ?>
                </a>
            </div>

            <ul class="hero__proof" aria-label="How I work">
                <li><?= icon('check') ?><span>AWS-first architecture</span></li>
                <li><?= icon('check') ?><span>Automation that pays for itself</span></li>
                <li><?= icon('check') ?><span>Clear scope, documented handover</span></li>
            </ul>
        </div>

        <div class="hero__visual">
            <div class="scene-wrap" data-scene-wrap>
                <canvas id="hero-scene" class="hero-scene" aria-hidden="true"></canvas>
                <div class="scene-fallback" aria-hidden="true">
                    <div class="scene-fallback__core">
                        <img src="<?= e(asset('assets/img/logo-96.png')) ?>" alt="" width="96" height="96">
                    </div>
                    <div class="scene-fallback__ring scene-fallback__ring--one"></div>
                    <div class="scene-fallback__ring scene-fallback__ring--two"></div>
                    <div class="scene-fallback__ring scene-fallback__ring--three"></div>
                </div>
                <div class="scene-chip scene-chip--top">
                    <span class="scene-chip__pulse" aria-hidden="true"></span>
                    <span>Live cloud architecture · 3D</span>
                </div>
                <div class="scene-chip scene-chip--bottom" aria-hidden="true">
                    <span>AWS</span><span>n8n</span><span>Docker</span><span>Linux</span><span>APIs</span><span>MySQL</span>
                </div>
            </div>

            <div class="hero__facts">
                <div class="fact-card">
                    <strong>Cloud-first</strong>
                    <span>AWS architecture &amp; migration</span>
                </div>
                <div class="fact-card">
                    <strong>Automation-native</strong>
                    <span>n8n workflows &amp; API integrations</span>
                </div>
                <div class="fact-card">
                    <strong>Nairobi, Kenya</strong>
                    <span>EAT (UTC+3) · remote worldwide</span>
                </div>
                <div class="fact-card">
                    <strong>1 business day</strong>
                    <span>Typical reply to new inquiries</span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ======================================================================
     Services
     ====================================================================== -->
<section class="section" id="services" aria-labelledby="services-title">
    <div class="container">
        <div class="section-head">
            <div class="section-head__copy">
                <p class="eyebrow">What I do</p>
                <h2 id="services-title">Four ways I help you move faster.</h2>
                <p class="lead">Strategy, hands-on engineering, and documentation in one engagement — so improvements stay in place after the project ends.</p>
            </div>
            <a class="btn btn--outline section-head__link" href="<?= e(url('contact')) ?>#contact-form">
                <span>Discuss your project</span>
                <?= icon('arrow-right') ?>
            </a>
        </div>

        <div class="services-grid">
            <?php foreach ($services as $index => $service): ?>
            <article class="service-card card tilt reveal" data-tilt>
                <div class="service-card__top">
                    <span class="icon-box icon-box--<?= e($service['accent']) ?>"><?= icon(category_icon((string) $service['icon'])) ?></span>
                    <span class="service-card__index" aria-hidden="true"><?= e(str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT)) ?></span>
                </div>
                <h3><?= e($service['title']) ?></h3>
                <p class="service-card__tagline"><?= e($service['tagline']) ?></p>
                <p class="service-card__desc"><?= e($service['description']) ?></p>
                <?php if ($service['deliverables'] !== []): ?>
                <ul class="check-list">
                    <?php foreach ($service['deliverables'] as $deliverable): ?>
                    <li><?= icon('check') ?><span><?= e($deliverable) ?></span></li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>
                <a class="text-link" href="<?= e(url('contact')) ?>?service=<?= e(rawurlencode((string) $service['slug'])) ?>#contact-form">
                    <span>Scope this service</span>
                    <?= icon('arrow-up-right') ?>
                </a>
            </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ======================================================================
     Featured projects
     ====================================================================== -->
<section class="section section--alt" id="projects" aria-labelledby="projects-title">
    <div class="container">
        <div class="section-head">
            <div class="section-head__copy">
                <p class="eyebrow">Selected work</p>
                <h2 id="projects-title">Problem → architecture → measurable result.</h2>
                <p class="lead">Every case study follows the same structure: the business problem, the architecture I designed, what we delivered, and the outcome leadership can measure.</p>
            </div>
            <a class="btn btn--outline section-head__link" href="<?= e(url('projects')) ?>">
                <span>All case studies</span>
                <?= icon('arrow-right') ?>
            </a>
        </div>

        <?php if ($featuredProjects !== []): ?>
        <div class="filter-bar" role="group" aria-label="Filter featured projects by category">
            <button class="filter-btn is-active" type="button" data-filter="all" aria-pressed="true">All</button>
            <?php foreach ($projectCategoriesInUse as $slug => $label): ?>
            <button class="filter-btn" type="button" data-filter="<?= e($slug) ?>" aria-pressed="false"><?= e($label) ?></button>
            <?php endforeach; ?>
        </div>

        <div class="projects-grid" data-filter-grid>
            <?php foreach ($featuredProjects as $project): ?>
            <article class="project-card card tilt reveal" data-category="<?= e($project['category']) ?>" data-tilt>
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
        <p class="filter-empty" data-filter-empty hidden>No featured projects in this category yet. <a href="<?= e(url('projects')) ?>">Browse all case studies</a>.</p>
        <?php else: ?>
        <div class="empty-state">
            <h3>Case studies are on their way.</h3>
            <p>In the meantime, <a href="<?= e(url('contact')) ?>#contact-form">start a conversation</a> about what you are building.</p>
        </div>
        <?php endif; ?>
    </div>
</section>

<!-- ======================================================================
     Why work with me + technical stack
     ====================================================================== -->
<section class="section" id="why" aria-labelledby="why-title">
    <div class="container">
        <div class="split-layout">
            <div class="split-layout__intro">
                <p class="eyebrow">Why work with me</p>
                <h2 id="why-title">Senior engineering, without the agency layers.</h2>
                <p class="lead">You work directly with the person designing and building your systems. That means faster decisions, honest trade-offs, and documentation your team can own.</p>
                <a class="btn btn--primary" href="<?= e(consultation_url()) ?>"<?= booking_url() !== '' ? ' target="_blank" rel="noopener noreferrer"' : '' ?>>
                    <?= icon('calendar') ?><span>Book a free consultation</span>
                </a>
            </div>

            <div class="why-grid">
                <article class="why-card reveal">
                    <span class="icon-box icon-box--blue"><?= icon('compass') ?></span>
                    <h3>Business-first architecture</h3>
                    <p>We start with the outcome — uptime, cost, speed, risk — and design the simplest AWS or automation architecture that delivers it.</p>
                </article>
                <article class="why-card reveal">
                    <span class="icon-box icon-box--emerald"><?= icon('workflow') ?></span>
                    <h3>Automation with a measurable return</h3>
                    <p>Every n8n workflow is tied to hours saved, errors removed, or revenue unlocked. If it does not pay for itself, we do not build it.</p>
                </article>
                <article class="why-card reveal">
                    <span class="icon-box icon-box--violet"><?= icon('shield') ?></span>
                    <h3>Security and resilience by default</h3>
                    <p>Least-privilege access, encryption, tested backups, monitoring, and a documented recovery plan are part of the build — not an upsell.</p>
                </article>
                <article class="why-card reveal">
                    <span class="icon-box icon-box--amber"><?= icon('code') ?></span>
                    <h3>Documentation and handover</h3>
                    <p>Runbooks, architecture diagrams, and a walkthrough session so your team can operate the system confidently after launch.</p>
                </article>
            </div>
        </div>

        <div class="stack-panel reveal" aria-labelledby="stack-title">
            <div class="stack-panel__head">
                <h3 id="stack-title">Technical stack</h3>
                <p>Tools I use every week to design, build, and operate reliable systems.</p>
            </div>
            <div class="stack-marquee" aria-label="AWS, Linux, Docker, n8n, PHP, Python, MySQL, APIs, Terraform, CloudWatch, PostgreSQL, Git">
                <ul class="stack-track">
                    <li><?= icon('cloud') ?>AWS</li>
                    <li><?= icon('server') ?>Linux</li>
                    <li><?= icon('database') ?>MySQL</li>
                    <li><?= icon('workflow') ?>n8n</li>
                    <li><?= icon('code') ?>PHP 8</li>
                    <li><?= icon('code') ?>Python</li>
                    <li><?= icon('zap') ?>Docker</li>
                    <li><?= icon('sparkles') ?>REST APIs</li>
                    <li><?= icon('shield') ?>Terraform</li>
                    <li><?= icon('clock') ?>CloudWatch</li>
                </ul>
                <ul class="stack-track" aria-hidden="true">
                    <li><?= icon('cloud') ?>AWS</li>
                    <li><?= icon('server') ?>Linux</li>
                    <li><?= icon('database') ?>MySQL</li>
                    <li><?= icon('workflow') ?>n8n</li>
                    <li><?= icon('code') ?>PHP 8</li>
                    <li><?= icon('code') ?>Python</li>
                    <li><?= icon('zap') ?>Docker</li>
                    <li><?= icon('sparkles') ?>REST APIs</li>
                    <li><?= icon('shield') ?>Terraform</li>
                    <li><?= icon('clock') ?>CloudWatch</li>
                </ul>
            </div>
        </div>
    </div>
</section>

<!-- ======================================================================
     Testimonials
     ====================================================================== -->
<?php if ($testimonials !== []): ?>
<section class="section section--alt" id="testimonials" aria-labelledby="testimonials-title">
    <div class="container">
        <div class="section-head section-head--center">
            <div class="section-head__copy">
                <p class="eyebrow">Client perspective</p>
                <h2 id="testimonials-title">What it is like to work together.</h2>
                <p class="lead">A few words from the people who trusted me with their infrastructure, workflows, and roadmaps.</p>
            </div>
        </div>

        <div class="testimonials-grid">
            <?php foreach ($testimonials as $testimonial): ?>
            <figure class="testimonial-card card reveal">
                <div class="testimonial-card__top">
                    <span class="quote-icon"><?= icon('quote') ?></span>
                    <span class="stars" aria-label="<?= e((string) $testimonial['rating']) ?> out of 5 stars">
                        <?php for ($i = 0; $i < $testimonial['rating']; $i++): ?><span aria-hidden="true">★</span><?php endfor; ?>
                    </span>
                </div>
                <blockquote><p><?= e($testimonial['quote']) ?></p></blockquote>
                <figcaption>
                    <span class="avatar" aria-hidden="true"><?= e(mb_substr((string) $testimonial['author_name'], 0, 1)) ?></span>
                    <span>
                        <strong><?= e($testimonial['author_name']) ?></strong>
                        <small><?= e(trim($testimonial['author_role'] . ', ' . $testimonial['author_company'], ', ')) ?></small>
                    </span>
                </figcaption>
            </figure>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- ======================================================================
     Latest insights
     ====================================================================== -->
<section class="section" id="insights" aria-labelledby="insights-title">
    <div class="container">
        <div class="section-head">
            <div class="section-head__copy">
                <p class="eyebrow">Insights</p>
                <h2 id="insights-title">Field notes on cloud, automation, and ICT.</h2>
                <p class="lead">Practical guides for founders and operations leaders — written from real engagements, not theory.</p>
            </div>
            <a class="btn btn--outline section-head__link" href="<?= e(url('insights')) ?>">
                <span>All insights</span>
                <?= icon('arrow-right') ?>
            </a>
        </div>

        <div class="posts-grid">
            <?php foreach ($latestPosts as $post): ?>
            <article class="post-card card tilt reveal" data-tilt>
                <a class="post-card__cover" href="<?= e($post['url']) ?>" tabindex="-1" aria-hidden="true">
                    <?= item_cover($post, category_label((string) $post['category'], 'post'), 'SK', 'grid') ?>
                </a>
                <div class="post-card__body">
                    <div class="meta-row">
                        <span class="tag tag--<?= e($post['accent']) ?>"><?= e(category_label((string) $post['category'], 'post')) ?></span>
                        <span class="meta-muted"><?= e((string) $post['read_time']) ?> min read</span>
                    </div>
                    <h3><a href="<?= e($post['url']) ?>"><?= e($post['title']) ?></a></h3>
                    <p><?= e($post['excerpt']) ?></p>
                    <div class="post-card__foot">
                        <time datetime="<?= e(iso_date($post['published_at'] ?? null)) ?>"><?= e(format_date($post['published_at'] ?? null)) ?></time>
                        <a class="text-link" href="<?= e($post['url']) ?>"><span>Read article</span><?= icon('arrow-right') ?></a>
                    </div>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ======================================================================
     FAQ
     ====================================================================== -->
<section class="section section--alt" id="faq" aria-labelledby="faq-title">
    <div class="container">
        <div class="faq-layout">
            <div class="faq-layout__intro">
                <p class="eyebrow">Questions, answered</p>
                <h2 id="faq-title">Before you get in touch.</h2>
                <p class="lead">Straight answers on scope, cost, working remotely, and — yes — the name.</p>
                <p class="faq-layout__note">Still unsure? <a href="<?= e(url('contact')) ?>#contact-form">Ask me directly</a> and I will reply within one business day.</p>
            </div>

            <div class="faq-list">
                <?php foreach ($faqs as $faqIndex => $faq): ?>
                <details class="faq-item"<?= $faqIndex === 0 ? ' open' : '' ?>>
                    <summary>
                        <span><?= e($faq['question']) ?></span>
                        <?= icon('chevron-down') ?>
                    </summary>
                    <div class="faq-item__answer">
                        <p><?= e($faq['answer']) ?></p>
                    </div>
                </details>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<!-- ======================================================================
     Contact / consultation
     ====================================================================== -->
<section class="section section--contact" id="contact" aria-labelledby="contact-title">
    <div class="container">
        <div class="contact-layout">
            <div class="contact-layout__intro">
                <p class="eyebrow">Let's talk</p>
                <h2 id="contact-title">Bring me the problem that is slowing your business down.</h2>
                <p class="lead">Whether you need a second opinion on an AWS plan, a workflow that stops your team copying data between tools, or a technology roadmap for the next 12 months — start here.</p>

                <ul class="contact-points">
                    <li>
                        <span class="icon-box icon-box--blue"><?= icon('mail') ?></span>
                        <span><strong>Email</strong><a href="mailto:<?= e(contact_email()) ?>"><?= e(contact_email()) ?></a></span>
                    </li>
                    <li>
                        <span class="icon-box icon-box--emerald"><?= icon('pin') ?></span>
                        <span><strong>Location</strong>Nairobi, Kenya · remote worldwide</span>
                    </li>
                    <li>
                        <span class="icon-box icon-box--violet"><?= icon('clock') ?></span>
                        <span><strong>Response time</strong>Within one business day (EAT, UTC+3)</span>
                    </li>
                </ul>

                <ol class="next-steps">
                    <li><span>01</span><div><strong>Free 30-minute consultation</strong><p>We clarify the problem, constraints, and what a good outcome looks like.</p></div></li>
                    <li><span>02</span><div><strong>Written scope and estimate</strong><p>You receive a clear plan with deliverables, timeline, and pricing.</p></div></li>
                    <li><span>03</span><div><strong>Build, launch, hand over</strong><p>I deliver in milestones, document the system, and train your team.</p></div></li>
                </ol>
            </div>

            <?php
            $contactState = pull_contact_form_state();
            $formContext = 'home';
            $preselectService = '';
            require __DIR__ . '/includes/contact-form.php';
            ?>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
