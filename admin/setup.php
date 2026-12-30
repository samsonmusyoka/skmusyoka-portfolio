<?php
/**
 * One-time first administrator setup.
 *
 * Disabled automatically after the first admin exists. Requires the
 * ADMIN_SETUP_KEY value from .env, so it cannot be claimed by a random visitor.
 */
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

if (admin_user() !== null) {
    redirect(admin_url('index.php'));
}

$error = '';
$name = '';
$email = '';
$setupKey = trim((string) env('ADMIN_SETUP_KEY', ''));
$dbError = '';
$setupComplete = false;

try {
    $pdo = db_or_fail();
    $adminCount = (int) $pdo->query('SELECT COUNT(*) FROM admin_users')->fetchColumn();
    $setupComplete = $adminCount > 0;
} catch (Throwable $e) {
    error_log('[admin setup] ' . $e->getMessage());
    $pdo = null;
    $dbError = 'The database is not available yet. Import database.sql and check the DB_* values in .env, then reload this page.';
}

if ($pdo instanceof PDO && !$setupComplete && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $name = admin_post_string('name', 120);
    $email = strtolower(admin_post_string('email', 190));
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $confirm = is_string($_POST['password_confirm'] ?? null) ? $_POST['password_confirm'] : '';
    $keyInput = is_string($_POST['setup_key'] ?? null) ? trim($_POST['setup_key']) : '';

    $token = $_POST['csrf_token'] ?? null;
    if (!verify_csrf(is_string($token) ? $token : null)) {
        $error = 'Your session expired for security reasons. Please try again.';
    } elseif ($setupKey === '') {
        $error = 'First-time setup is disabled because ADMIN_SETUP_KEY is not set in .env.';
    } elseif (!hash_equals($setupKey, $keyInput)) {
        $error = 'The setup key is incorrect. Use the ADMIN_SETUP_KEY value from your .env file.';
    } elseif (mb_strlen($name) < 2) {
        $error = 'Please enter your full name.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 12 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        $error = 'The password must be at least 12 characters and include at least one letter and one number.';
    } elseif (!hash_equals($password, $confirm)) {
        $error = 'The two passwords do not match.';
    } else {
        try {
            $stmt = $pdo->prepare('INSERT INTO admin_users (name, email, password_hash, role) VALUES (?, ?, ?, ?)');
            $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), 'admin']);
            redirect(admin_url('login.php?setup=1'));
        } catch (Throwable $e) {
            error_log('[admin setup] ' . $e->getMessage());
            $error = 'The administrator could not be created. The email may already be registered.';
        }
    }
}

if ($pdo instanceof PDO && $setupComplete) {
    redirect(admin_url('login.php'));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>First-Time Setup · SK Musyoka Admin</title>
    <link rel="icon" href="<?= e(asset('assets/img/favicon-64.png')) ?>" type="image/png" sizes="64x64">
    <link rel="icon" href="<?= e(asset('assets/img/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(asset('assets/css/admin.css')) ?>">
</head>
<body class="auth-body">
<main class="auth-shell">
    <section class="auth-card auth-card--wide" aria-labelledby="setup-title">
        <a class="admin-brand admin-brand--auth" href="<?= e(url()) ?>">
            <span class="admin-brand__mark" aria-hidden="true">
                <img src="<?= e(asset('assets/img/logo-96.png')) ?>" alt="" width="96" height="96" decoding="async">
            </span>
            <span><strong>SK Musyoka</strong><small>Cloud · Automation · ICT</small></span>
        </a>
        <p class="auth-eyebrow">First-time setup</p>
        <h1 id="setup-title">Create the first administrator.</h1>
        <p class="auth-lead">This page works only once. After your account exists, setup closes automatically and you can sign in.</p>

        <?php if ($dbError !== ''): ?>
        <div class="admin-flash admin-flash--error" role="alert"><span><?= e($dbError) ?></span></div>
        <?php elseif ($setupKey === ''): ?>
        <div class="admin-flash admin-flash--error" role="alert"><span>First-time setup is disabled. Set a strong ADMIN_SETUP_KEY in your <code>.env</code> file and reload this page.</span></div>
        <?php else: ?>
            <?php if ($error !== ''): ?>
            <div class="admin-flash admin-flash--error" role="alert"><span><?= e($error) ?></span></div>
            <?php endif; ?>

            <form class="auth-form" action="<?= e(admin_url('setup.php')) ?>" method="post">
                <?= csrf_field() ?>
                <div class="admin-field">
                    <label for="setup-key">Setup key <span class="admin-required">*</span></label>
                    <input type="password" id="setup-key" name="setup_key" required autocomplete="off" placeholder="ADMIN_SETUP_KEY from .env">
                    <p class="admin-hint">Find this in your server's <code>.env</code> file. Remove or rotate it after setup.</p>
                </div>
                <div class="admin-field">
                    <label for="setup-name">Full name <span class="admin-required">*</span></label>
                    <input type="text" id="setup-name" name="name" value="<?= e($name) ?>" required minlength="2" maxlength="120" autocomplete="name" placeholder="Samson Musyoka">
                </div>
                <div class="admin-field">
                    <label for="setup-email">Email address <span class="admin-required">*</span></label>
                    <input type="email" id="setup-email" name="email" value="<?= e($email) ?>" required maxlength="190" autocomplete="username" placeholder="admin@skmusyoka.in">
                </div>
                <div class="admin-field-row">
                    <div class="admin-field">
                        <label for="setup-password">Password <span class="admin-required">*</span></label>
                        <input type="password" id="setup-password" name="password" required minlength="12" autocomplete="new-password">
                        <p class="admin-hint">At least 12 characters, with a letter and a number.</p>
                    </div>
                    <div class="admin-field">
                        <label for="setup-confirm">Confirm password <span class="admin-required">*</span></label>
                        <input type="password" id="setup-confirm" name="password_confirm" required minlength="12" autocomplete="new-password">
                    </div>
                </div>
                <button class="admin-btn admin-btn--primary admin-btn--block" type="submit"><?= icon('shield') ?><span>Create administrator</span></button>
            </form>
        <?php endif; ?>

        <p class="auth-help"><a href="<?= e(admin_url('login.php')) ?>">Already set up? Sign in</a></p>
    </section>

    <aside class="auth-aside" aria-hidden="true">
        <div class="auth-aside__orb auth-aside__orb--one"></div>
        <div class="auth-aside__orb auth-aside__orb--two"></div>
        <p class="auth-aside__eyebrow">Before you begin</p>
        <h2>Three steps to a secure launch.</h2>
        <ul>
            <li>Import <code>database.sql</code> and run <code>scripts/seed.php</code></li>
            <li>Set a long random <code>APP_KEY</code> and <code>ADMIN_SETUP_KEY</code> in <code>.env</code></li>
            <li>Create your admin account here, then remove the setup key</li>
        </ul>
    </aside>
</main>
</body>
</html>
