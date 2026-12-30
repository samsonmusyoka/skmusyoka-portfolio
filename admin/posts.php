<?php
/**
 * Admin: insights list with delete action.
 */
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$adminUser = require_admin();
$adminTitle = 'Insights';
$adminPage = 'posts';

$pdo = null;
$dbError = '';
try {
    $pdo = db_or_fail();
} catch (Throwable $e) {
    error_log('[admin posts] ' . $e->getMessage());
    $dbError = 'The database is unavailable. Check your .env settings and try again.';
}

if ($pdo instanceof PDO && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    admin_require_post(admin_url('posts.php'));
    if (($_POST['action'] ?? '') === 'delete') {
        $id = admin_post_int('id');
        if ($id > 0) {
            $stmt = $pdo->prepare('DELETE FROM blog_posts WHERE id = ?');
            $stmt->execute([$id]);
            flash('success', $stmt->rowCount() > 0 ? 'Article deleted.' : 'That article no longer exists.');
        }
    }
    redirect(admin_url('posts.php'));
}

$posts = [];
if ($pdo instanceof PDO) {
    try {
        $posts = $pdo->query('SELECT id, title, slug, category, featured, published, read_time, published_at, updated_at FROM blog_posts ORDER BY published_at DESC, id DESC')->fetchAll();
    } catch (Throwable $e) {
        error_log('[admin posts query] ' . $e->getMessage());
        $dbError = 'The blog_posts table could not be read. Import database.sql and try again.';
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
    <p class="admin-muted"><?= e((string) count($posts)) ?> article<?= count($posts) === 1 ? '' : 's' ?> total. Markdown is rendered safely on the public site.</p>
    <a class="admin-btn admin-btn--primary" href="<?= e(admin_url('post-form.php')) ?>"><?= icon('sparkles') ?><span>Write insight</span></a>
</div>

<?php if ($posts !== []): ?>
<div class="admin-panel">
    <div class="admin-table-wrap">
        <table class="admin-table admin-table--wide">
            <thead>
                <tr>
                    <th scope="col">Article</th>
                    <th scope="col">Category</th>
                    <th scope="col">Status</th>
                    <th scope="col">Read time</th>
                    <th scope="col">Published</th>
                    <th scope="col"><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($posts as $post): ?>
                <tr>
                    <td>
                        <strong><?= e($post['title']) ?></strong>
                        <span class="admin-table__sub">/insights/<?= e($post['slug']) ?></span>
                    </td>
                    <td><?= e(category_label((string) $post['category'], 'post')) ?></td>
                    <td>
                        <span class="admin-badge admin-badge--<?= $post['published'] ? 'published' : 'draft' ?>"><?= $post['published'] ? 'Published' : 'Draft' ?></span>
                        <?php if ($post['featured']): ?><span class="admin-badge admin-badge--featured">Featured</span><?php endif; ?>
                    </td>
                    <td><?= e((string) $post['read_time']) ?> min</td>
                    <td><?= e(format_date($post['published_at'], 'M j, Y')) ?></td>
                    <td class="admin-table__actions">
                        <a class="admin-icon-link" href="<?= e(admin_url('post-form.php?id=' . (int) $post['id'])) ?>" title="Edit article" aria-label="Edit <?= e($post['title']) ?>"><?= icon('code') ?></a>
                        <?php if ($post['published']): ?>
                        <a class="admin-icon-link" href="<?= e(url('insights/' . $post['slug'])) ?>" target="_blank" rel="noopener noreferrer" title="View on site" aria-label="View <?= e($post['title']) ?> on site"><?= icon('arrow-up-right') ?></a>
                        <?php endif; ?>
                        <form action="<?= e(admin_url('posts.php')) ?>" method="post" data-confirm-form="Delete “<?= e($post['title']) ?>”? This cannot be undone.">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int) $post['id'] ?>">
                            <button class="admin-icon-link admin-icon-link--danger" type="submit" title="Delete article" aria-label="Delete <?= e($post['title']) ?>"><?= icon('close') ?></button>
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
    <span class="admin-empty__icon"><?= icon('code') ?></span>
    <h2>No articles yet</h2>
    <p>Write your first insight, or seed the sample content with <code>php scripts/seed.php</code>.</p>
    <a class="admin-btn admin-btn--primary" href="<?= e(admin_url('post-form.php')) ?>"><?= icon('sparkles') ?><span>Write an insight</span></a>
</div>
<?php endif; ?>

<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
