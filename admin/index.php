<?php
/**
 * Admin dashboard: content counts, recent inquiries, and quick actions.
 */
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$adminUser = require_admin();
$adminTitle = 'Dashboard';
$adminPage = 'dashboard';

$pdo = null;
$dbError = '';
try {
    $pdo = db_or_fail();
} catch (Throwable $e) {
    error_log('[admin dashboard] ' . $e->getMessage());
    $dbError = 'The database is unavailable. Check the DB_* values in your .env file and make sure database.sql has been imported.';
}

$stats = ['projects' => 0, 'projects_published' => 0, 'posts' => 0, 'posts_published' => 0, 'inquiries_new' => 0, 'inquiries_total' => 0];
$recentInquiries = [];
$recentProjects = [];
$recentPosts = [];

if ($pdo instanceof PDO) {
    try {
        $stats['projects'] = (int) $pdo->query('SELECT COUNT(*) FROM projects')->fetchColumn();
        $stats['projects_published'] = (int) $pdo->query('SELECT COUNT(*) FROM projects WHERE published = 1')->fetchColumn();
        $stats['posts'] = (int) $pdo->query('SELECT COUNT(*) FROM blog_posts')->fetchColumn();
        $stats['posts_published'] = (int) $pdo->query('SELECT COUNT(*) FROM blog_posts WHERE published = 1')->fetchColumn();
        $stats['inquiries_new'] = (int) $pdo->query("SELECT COUNT(*) FROM contact_inquiries WHERE status = 'new'")->fetchColumn();
        $stats['inquiries_total'] = (int) $pdo->query('SELECT COUNT(*) FROM contact_inquiries')->fetchColumn();

        $recentInquiries = $pdo->query('SELECT id, name, email, service_interest, budget_range, status, created_at FROM contact_inquiries ORDER BY created_at DESC, id DESC LIMIT 5')->fetchAll();
        $recentProjects = $pdo->query('SELECT id, title, slug, published, featured, updated_at FROM projects ORDER BY updated_at DESC, id DESC LIMIT 5')->fetchAll();
        $recentPosts = $pdo->query('SELECT id, title, slug, published, featured, updated_at FROM blog_posts ORDER BY updated_at DESC, id DESC LIMIT 5')->fetchAll();
    } catch (Throwable $e) {
        error_log('[admin dashboard query] ' . $e->getMessage());
        $dbError = 'The database tables could not be read. Make sure database.sql has been imported into the configured database.';
    }
}

$serviceLabels = service_interest_options();

require __DIR__ . '/includes/header.php';
?>

<?php if ($dbError !== ''): ?>
<div class="admin-empty admin-empty--error">
    <span class="admin-empty__icon"><?= icon('database') ?></span>
    <h2>Database unavailable</h2>
    <p><?= e($dbError) ?></p>
    <p class="admin-muted">Once the connection is fixed, reload this page. The public website keeps working with fallback content in the meantime.</p>
</div>
<?php else: ?>

<section class="admin-stats" aria-label="Content overview">
    <article class="admin-stat">
        <span class="admin-stat__icon admin-stat__icon--blue"><?= icon('cloud') ?></span>
        <div>
            <p class="admin-stat__label">Case studies</p>
            <p class="admin-stat__value"><?= e((string) $stats['projects']) ?></p>
            <p class="admin-stat__meta"><?= e((string) $stats['projects_published']) ?> published · <?= e((string) ($stats['projects'] - $stats['projects_published'])) ?> draft</p>
        </div>
    </article>
    <article class="admin-stat">
        <span class="admin-stat__icon admin-stat__icon--emerald"><?= icon('code') ?></span>
        <div>
            <p class="admin-stat__label">Insights</p>
            <p class="admin-stat__value"><?= e((string) $stats['posts']) ?></p>
            <p class="admin-stat__meta"><?= e((string) $stats['posts_published']) ?> published · <?= e((string) ($stats['posts'] - $stats['posts_published'])) ?> draft</p>
        </div>
    </article>
    <article class="admin-stat">
        <span class="admin-stat__icon admin-stat__icon--violet"><?= icon('mail') ?></span>
        <div>
            <p class="admin-stat__label">Inquiries</p>
            <p class="admin-stat__value"><?= e((string) $stats['inquiries_total']) ?></p>
            <p class="admin-stat__meta"><?= e((string) $stats['inquiries_new']) ?> new · awaiting response</p>
        </div>
    </article>
</section>

<section class="admin-quick" aria-label="Quick actions">
    <a class="admin-btn admin-btn--primary" href="<?= e(admin_url('project-form.php')) ?>"><?= icon('cloud') ?><span>New case study</span></a>
    <a class="admin-btn admin-btn--primary" href="<?= e(admin_url('post-form.php')) ?>"><?= icon('code') ?><span>Write insight</span></a>
    <a class="admin-btn admin-btn--outline" href="<?= e(admin_url('inquiries.php')) ?>"><?= icon('mail') ?><span>Review inquiries</span></a>
    <a class="admin-btn admin-btn--outline" href="<?= e(url()) ?>" target="_blank" rel="noopener noreferrer"><?= icon('arrow-up-right') ?><span>View website</span></a>
</section>

<div class="admin-grid admin-grid--2">
    <section class="admin-panel" aria-labelledby="recent-inquiries-title">
        <div class="admin-panel__head">
            <h2 id="recent-inquiries-title">Recent inquiries</h2>
            <a class="admin-text-link" href="<?= e(admin_url('inquiries.php')) ?>">View all <?= icon('arrow-right') ?></a>
        </div>
        <?php if ($recentInquiries !== []): ?>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr><th scope="col">From</th><th scope="col">Interest</th><th scope="col">Status</th><th scope="col">Received</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($recentInquiries as $inquiry): ?>
                    <tr>
                        <td>
                            <strong><?= e($inquiry['name']) ?></strong>
                            <span class="admin-table__sub"><?= e($inquiry['email']) ?></span>
                        </td>
                        <td><?= e($serviceLabels[$inquiry['service_interest']] ?? $inquiry['service_interest']) ?></td>
                        <td><span class="admin-badge admin-badge--<?= e($inquiry['status']) ?>"><?= e(admin_status_label((string) $inquiry['status'])) ?></span></td>
                        <td><?= e(format_date($inquiry['created_at'], 'M j, Y H:i')) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <p class="admin-panel__empty">No inquiries yet. Once the contact form is used, submissions will appear here.</p>
        <?php endif; ?>
    </section>

    <section class="admin-panel" aria-labelledby="recent-content-title">
        <div class="admin-panel__head">
            <h2 id="recent-content-title">Recently updated content</h2>
        </div>
        <h3 class="admin-subhead">Case studies</h3>
        <?php if ($recentProjects !== []): ?>
        <ul class="admin-list">
            <?php foreach ($recentProjects as $item): ?>
            <li>
                <div>
                    <a href="<?= e(admin_url('project-form.php?id=' . (int) $item['id'])) ?>"><?= e($item['title']) ?></a>
                    <span class="admin-table__sub">Updated <?= e(format_date($item['updated_at'], 'M j, Y')) ?></span>
                </div>
                <span class="admin-badge admin-badge--<?= $item['published'] ? 'published' : 'draft' ?>"><?= $item['published'] ? 'Published' : 'Draft' ?></span>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php else: ?>
        <p class="admin-panel__empty">No case studies yet. <a href="<?= e(admin_url('project-form.php')) ?>">Create the first one</a> or run <code>php scripts/seed.php</code>.</p>
        <?php endif; ?>

        <h3 class="admin-subhead">Insights</h3>
        <?php if ($recentPosts !== []): ?>
        <ul class="admin-list">
            <?php foreach ($recentPosts as $item): ?>
            <li>
                <div>
                    <a href="<?= e(admin_url('post-form.php?id=' . (int) $item['id'])) ?>"><?= e($item['title']) ?></a>
                    <span class="admin-table__sub">Updated <?= e(format_date($item['updated_at'], 'M j, Y')) ?></span>
                </div>
                <span class="admin-badge admin-badge--<?= $item['published'] ? 'published' : 'draft' ?>"><?= $item['published'] ? 'Published' : 'Draft' ?></span>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php else: ?>
        <p class="admin-panel__empty">No articles yet. <a href="<?= e(admin_url('post-form.php')) ?>">Write the first insight</a> or run <code>php scripts/seed.php</code>.</p>
        <?php endif; ?>
    </section>
</div>

<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
