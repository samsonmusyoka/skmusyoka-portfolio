<?php
/**
 * Admin: case studies list with delete action.
 */
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$adminUser = require_admin();
$adminTitle = 'Case Studies';
$adminPage = 'projects';

$pdo = null;
$dbError = '';
try {
    $pdo = db_or_fail();
} catch (Throwable $e) {
    error_log('[admin projects] ' . $e->getMessage());
    $dbError = 'The database is unavailable. Check your .env settings and try again.';
}

if ($pdo instanceof PDO && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    admin_require_post(admin_url('projects.php'));
    if (($_POST['action'] ?? '') === 'delete') {
        $id = admin_post_int('id');
        if ($id > 0) {
            $stmt = $pdo->prepare('DELETE FROM projects WHERE id = ?');
            $stmt->execute([$id]);
            flash('success', $stmt->rowCount() > 0 ? 'Case study deleted.' : 'That case study no longer exists.');
        }
    }
    redirect(admin_url('projects.php'));
}

$projects = [];
if ($pdo instanceof PDO) {
    try {
        $projects = $pdo->query('SELECT id, title, slug, category, client_label, featured, published, sort_order, updated_at FROM projects ORDER BY sort_order ASC, updated_at DESC')->fetchAll();
    } catch (Throwable $e) {
        error_log('[admin projects query] ' . $e->getMessage());
        $dbError = 'The projects table could not be read. Import database.sql and try again.';
    }
}

require __DIR__ . '/includes/header.php';
?>

<?php if ($dbError !== ''): ?>
<div class="admin-empty admin-empty--error">
    <span class="admin-empty__icon"><?= icon('database') ?></span>
    <h2>Database unavailable</h2>
    <p><?= e($dbError) ?></p>
</div>
<?php else: ?>

<div class="admin-toolbar">
    <p class="admin-muted"><?= e((string) count($projects)) ?> case studie<?= count($projects) === 1 ? '' : 's' ?> total. Published items appear on the public site immediately.</p>
    <a class="admin-btn admin-btn--primary" href="<?= e(admin_url('project-form.php')) ?>"><?= icon('sparkles') ?><span>New case study</span></a>
</div>

<?php if ($projects !== []): ?>
<div class="admin-panel">
    <div class="admin-table-wrap">
        <table class="admin-table admin-table--wide">
            <thead>
                <tr>
                    <th scope="col">Case study</th>
                    <th scope="col">Category</th>
                    <th scope="col">Status</th>
                    <th scope="col">Order</th>
                    <th scope="col">Updated</th>
                    <th scope="col"><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($projects as $project): ?>
                <tr>
                    <td>
                        <strong><?= e($project['title']) ?></strong>
                        <span class="admin-table__sub">/projects/<?= e($project['slug']) ?></span>
                    </td>
                    <td><?= e(category_label((string) $project['category'])) ?></td>
                    <td>
                        <span class="admin-badge admin-badge--<?= $project['published'] ? 'published' : 'draft' ?>"><?= $project['published'] ? 'Published' : 'Draft' ?></span>
                        <?php if ($project['featured']): ?><span class="admin-badge admin-badge--featured">Featured</span><?php endif; ?>
                    </td>
                    <td><?= e((string) $project['sort_order']) ?></td>
                    <td><?= e(format_date($project['updated_at'], 'M j, Y')) ?></td>
                    <td class="admin-table__actions">
                        <a class="admin-icon-link" href="<?= e(admin_url('project-form.php?id=' . (int) $project['id'])) ?>" title="Edit case study" aria-label="Edit <?= e($project['title']) ?>"><?= icon('code') ?></a>
                        <?php if ($project['published']): ?>
                        <a class="admin-icon-link" href="<?= e(url('projects/' . $project['slug'])) ?>" target="_blank" rel="noopener noreferrer" title="View on site" aria-label="View <?= e($project['title']) ?> on site"><?= icon('arrow-up-right') ?></a>
                        <?php endif; ?>
                        <form action="<?= e(admin_url('projects.php')) ?>" method="post" data-confirm-form="Delete “<?= e($project['title']) ?>”? This cannot be undone.">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int) $project['id'] ?>">
                            <button class="admin-icon-link admin-icon-link--danger" type="submit" title="Delete case study" aria-label="Delete <?= e($project['title']) ?>"><?= icon('close') ?></button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php else: ?>
<div class="admin-empty">
    <span class="admin-empty__icon"><?= icon('cloud') ?></span>
    <h2>No case studies yet</h2>
    <p>Create your first case study, or seed the sample content from the command line with <code>php scripts/seed.php</code>.</p>
    <a class="admin-btn admin-btn--primary" href="<?= e(admin_url('project-form.php')) ?>"><?= icon('sparkles') ?><span>Create a case study</span></a>
</div>
<?php endif; ?>

<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
