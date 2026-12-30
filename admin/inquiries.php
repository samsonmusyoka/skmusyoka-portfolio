<?php
/**
 * Admin: contact inquiries inbox with status updates and deletion.
 */
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$adminUser = require_admin();
$adminTitle = 'Inquiries';
$adminPage = 'inquiries';

$pdo = null;
$dbError = '';
try {
    $pdo = db_or_fail();
} catch (Throwable $e) {
    error_log('[admin inquiries] ' . $e->getMessage());
    $dbError = 'The database is unavailable. Check your .env settings and try again.';
}

$statuses = ['new' => 'New', 'read' => 'Read', 'replied' => 'Replied', 'archived' => 'Archived'];

if ($pdo instanceof PDO && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    admin_require_post(admin_url('inquiries.php'));
    $action = (string) ($_POST['action'] ?? '');
    $id = admin_post_int('id');

    if ($id > 0 && $action === 'update') {
        $status = admin_post_string('status', 20);
        if (array_key_exists($status, $statuses)) {
            $stmt = $pdo->prepare('UPDATE contact_inquiries SET status = ? WHERE id = ?');
            $stmt->execute([$status, $id]);
            flash('success', 'Inquiry marked as ' . strtolower($status) . '.');
        } else {
            flash('error', 'Please choose a valid status.');
        }
    } elseif ($id > 0 && $action === 'delete') {
        $stmt = $pdo->prepare('DELETE FROM contact_inquiries WHERE id = ?');
        $stmt->execute([$id]);
        flash('success', $stmt->rowCount() > 0 ? 'Inquiry deleted.' : 'That inquiry no longer exists.');
    }
    redirect(admin_url('inquiries.php'));
}

$activeStatus = isset($_GET['status']) && is_string($_GET['status']) ? trim($_GET['status']) : '';
if ($activeStatus !== '' && !array_key_exists($activeStatus, $statuses)) {
    $activeStatus = '';
}

$inquiries = [];
$counts = ['new' => 0, 'read' => 0, 'replied' => 0, 'archived' => 0, 'all' => 0];

if ($pdo instanceof PDO) {
    try {
        foreach ($pdo->query('SELECT status, COUNT(*) AS total FROM contact_inquiries GROUP BY status')->fetchAll() as $row) {
            $key = (string) $row['status'];
            if (array_key_exists($key, $counts)) {
                $counts[$key] = (int) $row['total'];
                $counts['all'] += (int) $row['total'];
            }
        }

        if ($activeStatus !== '') {
            $stmt = $pdo->prepare('SELECT * FROM contact_inquiries WHERE status = ? ORDER BY created_at DESC, id DESC LIMIT 200');
            $stmt->execute([$activeStatus]);
            $inquiries = $stmt->fetchAll();
        } else {
            $inquiries = $pdo->query('SELECT * FROM contact_inquiries ORDER BY created_at DESC, id DESC LIMIT 200')->fetchAll();
        }
    } catch (Throwable $e) {
        error_log('[admin inquiries query] ' . $e->getMessage());
        $dbError = 'The contact_inquiries table could not be read. Import database.sql and try again.';
    }
}

$serviceLabels = service_interest_options();
$budgetLabels = budget_options();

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
    <p class="admin-muted">Every submission from the public consultation form, newest first. Showing up to 200 most recent in the selected view.</p>
</div>

<nav class="admin-chips" aria-label="Filter inquiries by status">
    <a class="admin-chip<?= $activeStatus === '' ? ' is-active' : '' ?>" href="<?= e(admin_url('inquiries.php')) ?>">All <span><?= e((string) $counts['all']) ?></span></a>
    <?php foreach ($statuses as $statusKey => $statusLabel): ?>
    <a class="admin-chip<?= $activeStatus === $statusKey ? ' is-active' : '' ?>" href="<?= e(admin_url('inquiries.php')) ?>?status=<?= e($statusKey) ?>"><?= e($statusLabel) ?> <span><?= e((string) $counts[$statusKey]) ?></span></a>
    <?php endforeach; ?>
</nav>

<?php if ($inquiries !== []): ?>
<div class="inquiry-list">
    <?php foreach ($inquiries as $inquiry): ?>
    <article class="inquiry-card" aria-labelledby="inquiry-<?= (int) $inquiry['id'] ?>-name">
        <header class="inquiry-card__head">
            <div>
                <h2 id="inquiry-<?= (int) $inquiry['id'] ?>-name"><?= e($inquiry['name']) ?></h2>
                <p class="inquiry-card__contact">
                    <a href="mailto:<?= e($inquiry['email']) ?>"><?= e($inquiry['email']) ?></a>
                    <?php if ($inquiry['phone'] !== ''): ?><span aria-hidden="true">·</span><span><?= e($inquiry['phone']) ?></span><?php endif; ?>
                    <?php if ($inquiry['company'] !== ''): ?><span aria-hidden="true">·</span><span><?= e($inquiry['company']) ?></span><?php endif; ?>
                </p>
            </div>
            <div class="inquiry-card__badges">
                <span class="admin-badge admin-badge--<?= e($inquiry['status']) ?>"><?= e(admin_status_label((string) $inquiry['status'])) ?></span>
                <span class="admin-badge admin-badge--<?= $inquiry['mail_sent'] ? 'published' : 'draft' ?>"><?= $inquiry['mail_sent'] ? 'Email sent' : 'Email not sent' ?></span>
            </div>
        </header>

        <dl class="inquiry-meta">
            <div><dt>Received</dt><dd><?= e(format_date($inquiry['created_at'], 'M j, Y · H:i')) ?></dd></div>
            <div><dt>Service</dt><dd><?= e($serviceLabels[$inquiry['service_interest']] ?? $inquiry['service_interest']) ?></dd></div>
            <div><dt>Budget</dt><dd><?= e($budgetLabels[$inquiry['budget_range']] ?? $inquiry['budget_range']) ?></dd></div>
            <div><dt>Source</dt><dd><?= e($inquiry['source_page']) ?></dd></div>
        </dl>

        <div class="inquiry-message">
            <h3>Message</h3>
            <p><?= nl2br(e($inquiry['message'])) ?></p>
        </div>

        <form class="inquiry-actions" action="<?= e(admin_url('inquiries.php')) ?>" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $inquiry['id'] ?>">
            <label class="sr-only" for="status-<?= (int) $inquiry['id'] ?>">Status for <?= e($inquiry['name']) ?></label>
            <select id="status-<?= (int) $inquiry['id'] ?>" name="status">
                <?php foreach ($statuses as $statusKey => $statusLabel): ?>
                <option value="<?= e($statusKey) ?>"<?= admin_selected($statusKey, (string) $inquiry['status']) ?>><?= e($statusLabel) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="admin-btn admin-btn--primary admin-btn--sm" type="submit" name="action" value="update"><?= icon('check') ?><span>Update status</span></button>
            <a class="admin-btn admin-btn--outline admin-btn--sm" href="mailto:<?= e($inquiry['email']) ?>?subject=<?= e(rawurlencode('Re: Your inquiry — SK Musyoka')) ?>"><?= icon('mail') ?><span>Reply by email</span></a>
            <button class="admin-btn admin-btn--danger admin-btn--sm" type="submit" name="action" value="delete" data-confirm="Delete the inquiry from <?= e($inquiry['name']) ?>? This cannot be undone."><?= icon('close') ?><span>Delete</span></button>
        </form>
    </article>
    <?php endforeach; ?>
</div>
<?php else: ?>
<div class="admin-empty">
    <span class="admin-empty__icon"><?= icon('mail') ?></span>
    <h2><?= $activeStatus !== '' ? 'No ' . e(strtolower($statuses[$activeStatus])) . ' inquiries' : 'No inquiries yet' ?></h2>
    <p><?= $activeStatus !== '' ? 'Try another status filter to see more inquiries.' : 'When someone submits the consultation form, their inquiry will appear here and a notification email will be sent to ' . e(contact_email()) . '.' ?></p>
    <?php if ($activeStatus !== ''): ?>
    <a class="admin-btn admin-btn--outline" href="<?= e(admin_url('inquiries.php')) ?>"><span>View all inquiries</span></a>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
