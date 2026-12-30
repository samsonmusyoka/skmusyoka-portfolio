<?php
/**
 * Custom 404 page.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
http_response_code(404);

$page = '404';
$meta = [
    'title' => 'Page Not Found (404) | Samson Musyoka',
    'description' => 'The page you requested could not be found. Explore Samson Musyoka’s case studies, insights, or get in touch.',
    'canonical' => '404',
    'robots' => 'noindex, follow',
    'og_type' => 'website',
];
$schemaNodes = [];

require __DIR__ . '/includes/header.php';
?>

<section class="error-page" aria-labelledby="error-title">
    <div class="container container--narrow">
        <div class="error-page__art" aria-hidden="true">
            <span class="error-page__code">404</span>
            <span class="error-page__ring error-page__ring--one"></span>
            <span class="error-page__ring error-page__ring--two"></span>
            <span class="error-page__node">SK</span>
        </div>
        <p class="eyebrow">Error 404</p>
        <h1 id="error-title">This page took an unscheduled outage.</h1>
        <p class="lead">The link may be outdated, or the page may have moved. Here are the places most people are looking for.</p>
        <div class="error-page__actions">
            <a class="btn btn--primary btn--lg" href="<?= e(url()) ?>"><?= icon('arrow-right', 'icon--flip') ?><span>Back to home</span></a>
            <a class="btn btn--outline btn--lg" href="<?= e(url('projects')) ?>"><span>Browse case studies</span><?= icon('arrow-right') ?></a>
            <a class="btn btn--outline btn--lg" href="<?= e(url('insights')) ?>"><span>Read insights</span><?= icon('arrow-right') ?></a>
        </div>
        <p class="error-page__help">Still stuck? <a href="<?= e(url('contact')) ?>#contact-form">Send me a message</a> and I will point you in the right direction.</p>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
