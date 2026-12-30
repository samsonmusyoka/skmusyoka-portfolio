<?php
/**
 * About page: professional bio, entity disambiguation, expertise, philosophy
 * and location context.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$page = 'about';
$meta = [
    'title' => 'About Samson Musyoka (SK Musyoka) — Cloud Engineer & ICT Consultant',
    'description' => 'Meet Samson Musyoka (SK Musyoka), a Nairobi-based Cloud Engineer, AWS Solutions Architect, n8n Automation Expert and ICT Consultant serving SMEs and startups worldwide.',
    'canonical' => 'about',
    'og_type' => 'profile',
];

$schemaNodes = [
    schema_webpage('AboutPage', url('about'), $meta['title'], $meta['description'], [
        'mainEntity' => ['@id' => base_url() . '/#person'],
    ]),
    schema_breadcrumbs([
        ['name' => 'Home', 'url' => url()],
        ['name' => 'About', 'url' => url('about')],
    ], url('about')),
];

require __DIR__ . '/includes/header.php';
?>

<section class="page-hero" aria-labelledby="about-title">
    <div class="container">
        <nav class="breadcrumbs" aria-label="Breadcrumb">
            <a href="<?= e(url()) ?>">Home</a><span aria-hidden="true">/</span><span aria-current="page">About</span>
        </nav>
        <div class="page-hero__grid">
            <div>
                <p class="eyebrow">About SK Musyoka</p>
                <h1 id="about-title">Cloud engineering with a business outcome attached.</h1>
                <p class="lead">I am Samson Musyoka — known online as <strong>SK Musyoka</strong> — a Nairobi-based Cloud Engineer, AWS Solutions Architect, n8n Automation Expert, and ICT Consultant. I help SMEs and startups turn fragile IT into dependable systems that support growth.</p>
                <div class="page-hero__actions">
                    <a class="btn btn--primary" href="<?= e(consultation_url()) ?>"<?= booking_url() !== '' ? ' target="_blank" rel="noopener noreferrer"' : '' ?>><?= icon('calendar') ?><span>Book a free consultation</span></a>
                    <a class="btn btn--outline" href="<?= e(url('projects')) ?>"><span>See case studies</span><?= icon('arrow-right') ?></a>
                </div>
            </div>
            <aside class="profile-card reveal" aria-label="Profile summary">
                <div class="profile-visual" aria-hidden="true">
                    <div class="profile-visual__ring profile-visual__ring--one"></div>
                    <div class="profile-visual__ring profile-visual__ring--two"></div>
                    <div class="profile-visual__ring profile-visual__ring--three"></div>
                    <div class="profile-visual__core">
                        <img src="<?= e(asset('assets/img/logo-96.png')) ?>" alt="" width="96" height="96">
                    </div>
                    <span class="profile-visual__node profile-visual__node--one">AWS</span>
                    <span class="profile-visual__node profile-visual__node--two">n8n</span>
                    <span class="profile-visual__node profile-visual__node--three">ICT</span>
                </div>
                <dl class="profile-facts">
                    <div><dt>Based in</dt><dd>Nairobi, Kenya</dd></div>
                    <div><dt>Time zone</dt><dd>East Africa Time (UTC+3)</dd></div>
                    <div><dt>Working with</dt><dd>SMEs, startups &amp; growing teams</dd></div>
                    <div><dt>Service area</dt><dd>Kenya &amp; worldwide, remotely</dd></div>
                </dl>
            </aside>
        </div>
    </div>
</section>

<section class="section" aria-labelledby="story-title">
    <div class="container">
        <div class="about-layout">
            <div class="about-layout__main prose">
                <p class="eyebrow">The short version</p>
                <h2 id="story-title">I sit between the boardroom and the terminal.</h2>
                <p>Most technology projects do not fail because the engineering is impossible. They fail because nobody connected the technical decision to the business outcome — or because the people who built the system left before anyone else learned how to run it.</p>
                <p>My work is to close that gap. I translate goals like <em>“we cannot afford another day of downtime”</em>, <em>“our team spends half the week copying data between tools”</em>, or <em>“we need to know whether this vendor is worth the money”</em> into concrete architectures, workflows, and roadmaps. Then I stay hands-on until they are live, documented, and understood by the people who use them every day.</p>

                <div class="callout callout--disambiguation">
                    <span class="callout__icon"><?= icon('sparkles') ?></span>
                    <div>
                        <h3>A quick clarification on the name</h3>
                        <p>I am Samson Musyoka (SK Musyoka), the cloud engineer and ICT consultant in Nairobi. I am <strong>not</strong> the Kenyan gospel musician or the footballer who share the same name. If you came here for AWS, n8n automation, or ICT strategy, you are in the right place.</p>
                    </div>
                </div>

                <h3>What I do</h3>
                <p>I run an independent consulting practice focused on four closely related areas:</p>
                <ul>
                    <li><strong>AWS cloud migration and architecture</strong> — landing zones, networking, compute, databases, backup, monitoring, and cost control for SMEs that have outgrown a server room but do not need an enterprise platform team.</li>
                    <li><strong>n8n workflow automation</strong> — self-hosted or cloud workflows that connect the tools a business already uses, with validation, retries, alerts, and documentation.</li>
                    <li><strong>ICT consulting and fractional CTO support</strong> — technology audits, 12-month roadmaps, vendor selection, security baselines, and hiring support for founders and directors.</li>
                    <li><strong>Custom software development</strong> — focused PHP 8 and MySQL applications such as client portals, internal dashboards, booking systems, and API integrations.</li>
                </ul>

                <h3>How I work</h3>
                <p>Every engagement follows a simple arc: <strong>understand, simplify, build, hand over</strong>. I would rather deliver three high-impact changes that your team can operate than a sprawling transformation programme that depends on me forever. That is why scope, pricing, and success measures are agreed in writing before work begins — and why documentation is a deliverable, not an afterthought.</p>

                <h3>Why Nairobi, serving the world</h3>
                <p>Being based in Nairobi gives me a close view of the practical realities facing Kenyan businesses: intermittent connectivity, foreign-currency cloud bills, lean teams wearing many hats, and fast-changing regulation. Working remotely with clients in Europe, the Middle East, and North America keeps my practice calibrated to international standards. I schedule calls to overlap with your working day, regardless of where you are.</p>
            </div>

            <aside class="about-layout__aside">
                <div class="side-card reveal">
                    <h3>Engineering philosophy</h3>
                    <ol class="principle-list">
                        <li><span>01</span><div><strong>Outcome before tooling</strong><p>The business result defines the stack — not the other way round.</p></div></li>
                        <li><span>02</span><div><strong>Simple enough to operate</strong><p>If your team cannot run it on a normal Tuesday, it is too complicated.</p></div></li>
                        <li><span>03</span><div><strong>Cost is an architectural requirement</strong><p>Every design comes with a monthly estimate and guardrails.</p></div></li>
                        <li><span>04</span><div><strong>Security and recovery are not optional</strong><p>Least privilege, tested backups, and a written recovery plan come standard.</p></div></li>
                        <li><span>05</span><div><strong>Leave the team stronger</strong><p>Knowledge transfer is part of delivery, not a line item.</p></div></li>
                    </ol>
                </div>
                <div class="side-card side-card--accent reveal">
                    <span class="icon-box icon-box--blue"><?= icon('pin') ?></span>
                    <h3>Working with Nairobi, Kenya</h3>
                    <p>East Africa Time (UTC+3). I work with clients across Kenya, wider Africa, Europe, the Middle East, and North America.</p>
                    <a class="text-link" href="<?= e(url('contact')) ?>#contact-form"><span>Start a conversation</span><?= icon('arrow-right') ?></a>
                </div>
            </aside>
        </div>
    </div>
</section>

<section class="section section--alt" aria-labelledby="expertise-title">
    <div class="container">
        <div class="section-head section-head--center">
            <div class="section-head__copy">
                <p class="eyebrow">Certifications &amp; core competencies</p>
                <h2 id="expertise-title">Depth where it matters to your business.</h2>
                <p class="lead">A focused set of skills, applied end to end — from the first architecture sketch to the runbook your team uses at 2 a.m.</p>
            </div>
        </div>

        <div class="expertise-grid">
            <article class="expertise-card card reveal">
                <span class="icon-box icon-box--blue"><?= icon('cloud') ?></span>
                <h3>AWS Solutions Architect</h3>
                <p>Resilient, secure, cost-aware architectures: VPC design, EC2 and containers, RDS, S3, IAM, CloudWatch, AWS Backup, and Well-Architected reviews.</p>
                <ul class="tag-cloud">
                    <li>Migration</li><li>Landing zones</li><li>Cost optimisation</li>
                </ul>
            </article>
            <article class="expertise-card card reveal">
                <span class="icon-box icon-box--emerald"><?= icon('workflow') ?></span>
                <h3>n8n Workflow Automation</h3>
                <p>Self-hosted and cloud n8n builds, API and webhook integrations, human-in-the-loop approvals, error handling, monitoring, and workflow version control.</p>
                <ul class="tag-cloud">
                    <li>Integrations</li><li>Self-hosting</li><li>Process design</li>
                </ul>
            </article>
            <article class="expertise-card card reveal">
                <span class="icon-box icon-box--violet"><?= icon('server') ?></span>
                <h3>Linux, Docker &amp; Operations</h3>
                <p>Production Linux servers, Dockerised services, reverse proxies with TLS, database backups, log management, and pragmatic monitoring that alerts the right person.</p>
                <ul class="tag-cloud">
                    <li>Linux</li><li>Docker</li><li>Monitoring</li>
                </ul>
            </article>
            <article class="expertise-card card reveal">
                <span class="icon-box icon-box--amber"><?= icon('code') ?></span>
                <h3>Custom Software &amp; APIs</h3>
                <p>Maintainable PHP 8 and MySQL applications, admin dashboards, client portals, and API integrations — built with semantic HTML, clean CSS, and progressive JavaScript.</p>
                <ul class="tag-cloud">
                    <li>PHP 8</li><li>MySQL</li><li>REST APIs</li>
                </ul>
            </article>
        </div>

        <p class="section-note">Credential details and certification IDs are available on request. <a href="<?= e(url('contact')) ?>#contact-form">Request a capability statement</a>.</p>
    </div>
</section>

<section class="section" aria-labelledby="process-title">
    <div class="container">
        <div class="section-head">
            <div class="section-head__copy">
                <p class="eyebrow">How an engagement runs</p>
                <h2 id="process-title">A clear path from problem to result.</h2>
                <p class="lead">No long discovery theatre. Each phase has a deliverable you can review before we move on.</p>
            </div>
        </div>

        <ol class="process-grid">
            <li class="process-step reveal">
                <span class="process-step__num">01</span>
                <h3>Discover</h3>
                <p>A free 30-minute call, followed by a short scoping questionnaire. We agree the problem, constraints, and definition of success.</p>
            </li>
            <li class="process-step reveal">
                <span class="process-step__num">02</span>
                <h3>Architect</h3>
                <p>You receive a written proposal with the recommended architecture, phased plan, timeline, monthly running estimate, and fixed or milestone pricing.</p>
            </li>
            <li class="process-step reveal">
                <span class="process-step__num">03</span>
                <h3>Build</h3>
                <p>Delivery happens in short milestones with weekly updates. You see working software and tested infrastructure early, not at the end.</p>
            </li>
            <li class="process-step reveal">
                <span class="process-step__num">04</span>
                <h3>Operate &amp; transfer</h3>
                <p>Runbooks, diagrams, monitoring, and a recorded handover session. Optional monthly support keeps things patched, optimised, and accountable.</p>
            </li>
        </ol>
    </div>
</section>

<section class="section section--cta" aria-labelledby="about-cta-title">
    <div class="container">
        <div class="cta-band">
            <div>
                <p class="eyebrow eyebrow--light">Available for 2026 projects</p>
                <h2 id="about-cta-title">Let's build something your team is proud to run.</h2>
                <p>Tell me what is slowing you down. If I am not the right fit, I will tell you and point you in a useful direction.</p>
            </div>
            <div class="cta-band__actions">
                <a class="btn btn--light btn--lg" href="<?= e(consultation_url()) ?>"<?= booking_url() !== '' ? ' target="_blank" rel="noopener noreferrer"' : '' ?>><?= icon('calendar') ?><span>Book a free consultation</span></a>
                <a class="btn btn--ghost-light btn--lg" href="mailto:<?= e(contact_email()) ?>"><?= icon('mail') ?><span><?= e(contact_email()) ?></span></a>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
