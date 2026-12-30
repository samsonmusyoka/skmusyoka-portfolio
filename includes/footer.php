<?php
/**
 * Shared site footer and deferred scripts.
 */
declare(strict_types=1);

$footerServices = get_services();
$socials = social_links();
$footerYear = date('Y');
$booking = booking_url();
$ctaHref = consultation_url();
?>
</main>

<footer class="site-footer" aria-labelledby="footer-heading">
    <h2 id="footer-heading" class="sr-only">Site footer</h2>
    <div class="container footer__top">
        <div class="footer__brand">
            <a class="brand brand--footer" href="<?= e(url()) ?>" aria-label="Samson Musyoka — home">
                <span class="brand__mark" aria-hidden="true">
                    <img src="<?= e(asset('assets/img/logo-96.png')) ?>" alt="" width="96" height="96" loading="lazy" decoding="async">
                </span>
                <span class="brand__text">
                    <span class="brand__name">Samson Musyoka</span>
                    <span class="brand__role">Cloud · Automation · ICT</span>
                </span>
            </a>
            <p class="footer__blurb">
                Independent cloud engineering, AWS migration, n8n workflow automation, and ICT consulting for SMEs and startups in Kenya and worldwide.
            </p>
            <ul class="social-list" aria-label="Social profiles">
                <li><a class="social-link" href="<?= e($socials['linkedin']) ?>" target="_blank" rel="noopener noreferrer" aria-label="Samson Musyoka on LinkedIn"><?= icon('linkedin') ?></a></li>
                <li><a class="social-link" href="<?= e($socials['github']) ?>" target="_blank" rel="noopener noreferrer" aria-label="Samson Musyoka on GitHub"><?= icon('github') ?></a></li>
                <li><a class="social-link" href="<?= e($socials['x']) ?>" target="_blank" rel="noopener noreferrer" aria-label="Samson Musyoka (@skmusyoka_) on X"><?= icon('x') ?></a></li>
            </ul>
        </div>

        <nav class="footer__col" aria-label="Footer navigation">
            <h3>Explore</h3>
            <ul class="footer__links">
                <li><a href="<?= e(url()) ?>">Home</a></li>
                <li><a href="<?= e(url('about')) ?>">About Samson</a></li>
                <li><a href="<?= e(url('projects')) ?>">Case Studies</a></li>
                <li><a href="<?= e(url('insights')) ?>">Insights</a></li>
                <li><a href="<?= e(url('contact')) ?>">Contact</a></li>
            </ul>
        </nav>

        <nav class="footer__col" aria-label="Services">
            <h3>Services</h3>
            <ul class="footer__links">
                <?php foreach ($footerServices as $service): ?>
                <li><a href="<?= e(url('contact')) ?>?service=<?= e(rawurlencode((string) $service['slug'])) ?>#contact-form"><?= e($service['title']) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </nav>

        <div class="footer__col">
            <h3>Start a conversation</h3>
            <ul class="footer__contact">
                <li><?= icon('mail') ?><a href="mailto:<?= e(contact_email()) ?>"><?= e(contact_email()) ?></a></li>
                <li><?= icon('pin') ?><span>Nairobi, Kenya · serving clients worldwide</span></li>
                <li><?= icon('clock') ?><span>Replies within one business day (EAT, UTC+3)</span></li>
            </ul>
            <a class="btn btn--outline btn--sm footer__cta" href="<?= e($ctaHref) ?>"<?= $booking !== '' ? ' target="_blank" rel="noopener noreferrer"' : '' ?>>
                <?= icon('calendar') ?><span>Book a free consultation</span>
            </a>
        </div>
    </div>

    <div class="container footer__bottom">
        <p>&copy; <?= e($footerYear) ?> Samson Musyoka (SK Musyoka). All rights reserved.</p>
        <p class="footer__legal">
            <a href="<?= e(url('privacy')) ?>">Privacy</a>
            <span aria-hidden="true">·</span>
            <a href="<?= e(url('sitemap.xml')) ?>">Sitemap</a>
            <span aria-hidden="true">·</span>
            <span>Nairobi, Kenya</span>
        </p>
    </div>
</footer>

<button class="to-top" type="button" data-back-to-top aria-label="Back to top" title="Back to top">
    <?= icon('arrow-right') ?>
</button>

<?= announcements_render_popup($siteAnnouncements ?? announcements_active_safe()) ?>

<?php if (!empty($loadHero3d)): ?>
<script src="<?= e(asset('assets/js/hero-3d.js')) ?>" defer></script>
<?php endif; ?>
<script src="<?= e(asset('assets/js/main.js')) ?>" defer></script>
</body>
</html>
