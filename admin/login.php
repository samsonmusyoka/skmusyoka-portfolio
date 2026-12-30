<?php
/**
 * Admin login with CSRF protection, per-account lockout, and timing-safe
 * credential checks.
 */
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

if (admin_user() !== null) {
    redirect(admin_url('index.php'));
}

$error = '';
$email = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $token = $_POST['csrf_token'] ?? null;
    $email = strtolower(admin_post_string('email', 190));
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

    if (!verify_csrf(is_string($token) ? $token : null)) {
        $error = 'Your session expired for security reasons. Please try again.';
    } elseif ($email === '' || $password === '') {
        $error = 'Please enter your email address and password.';
    } else {
        try {
            $pdo = db_or_fail();
            $stmt = $pdo->prepare('SELECT * FROM admin_users WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            $admin = $stmt->fetch() ?: null;

            $now = new DateTimeImmutable('now');
            $lockedUntil = null;
            if (is_array($admin) && !empty($admin['locked_until'])) {
                try {
                    $lockedUntil = new DateTimeImmutable((string) $admin['locked_until']);
                } catch (Throwable) {
                    $lockedUntil = null;
                }
            }

            if ($lockedUntil !== null && $lockedUntil > $now) {
                $minutes = max(1, (int) ceil(($lockedUntil->getTimestamp() - $now->getTimestamp()) / 60));
                $error = 'Too many failed attempts. Please try again in ' . $minutes . ' minute' . ($minutes === 1 ? '' : 's') . '.';
            } else {
                // Valid bcrypt hash used only to equalise timing when the account does not exist.
                $dummyHash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';
                $hash = is_array($admin) ? (string) $admin['password_hash'] : $dummyHash;
                $valid = password_verify($password, $hash);

                if (is_array($admin) && $valid) {
                    $reset = $pdo->prepare('UPDATE admin_users SET failed_attempts = 0, locked_until = NULL, last_login_at = NOW() WHERE id = ?');
                    $reset->execute([(int) $admin['id']]);

                    if (password_needs_rehash((string) $admin['password_hash'], PASSWORD_DEFAULT)) {
                        $rehash = $pdo->prepare('UPDATE admin_users SET password_hash = ? WHERE id = ?');
                        $rehash->execute([password_hash($password, PASSWORD_DEFAULT), (int) $admin['id']]);
                    }

                    session_regenerate_id(true);
                    $_SESSION['admin_id'] = (int) $admin['id'];
                    $_SESSION['admin_name'] = (string) $admin['name'];
                    $_SESSION['admin_email'] = (string) $admin['email'];
                    $_SESSION['admin_role'] = (string) $admin['role'];
                    $_SESSION['admin_last_activity'] = time();

                    flash('success', 'Welcome back, ' . $admin['name'] . '.');
                    redirect(admin_url('index.php'));
                }

                if (is_array($admin)) {
                    $attempts = (int) $admin['failed_attempts'] + 1;
                    if ($attempts >= 5) {
                        $lock = $pdo->prepare('UPDATE admin_users SET failed_attempts = 0, locked_until = ? WHERE id = ?');
                        $lock->execute([(new DateTimeImmutable('+15 minutes'))->format('Y-m-d H:i:s'), (int) $admin['id']]);
                        $error = 'Too many failed attempts. Please try again in 15 minutes.';
                    } else {
                        $bump = $pdo->prepare('UPDATE admin_users SET failed_attempts = ? WHERE id = ?');
                        $bump->execute([$attempts, (int) $admin['id']]);
                        $error = 'The email or password is incorrect.';
                    }
                } else {
                    $error = 'The email or password is incorrect.';
                }

                usleep(300000);
            }
        } catch (Throwable $e) {
            error_log('[admin login] ' . $e->getMessage());
            $error = 'The admin database is unavailable right now. Check your .env database settings and try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Admin Sign In · SK Musyoka</title>
    <link rel="icon" href="<?= e(asset('assets/img/favicon-64.png')) ?>" type="image/png" sizes="64x64">
    <link rel="icon" href="<?= e(asset('assets/img/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(asset('assets/css/admin.css')) ?>">
</head>
<body class="auth-body">
<main class="auth-shell">
    <section class="auth-card" aria-labelledby="login-title">
        <a class="admin-brand admin-brand--auth" href="<?= e(url()) ?>">
            <span class="admin-brand__mark" aria-hidden="true">
                <img src="<?= e(asset('assets/img/logo-96.png')) ?>" alt="" width="96" height="96" decoding="async">
            </span>
            <span><strong>SK Musyoka</strong><small>Cloud · Automation · ICT</small></span>
        </a>
        <p class="auth-eyebrow">Admin access</p>
        <h1 id="login-title">Sign in to manage content.</h1>
        <p class="auth-lead">Use your administrator account to manage case studies, insights, and inquiries.</p>

        <?php if ($error !== ''): ?>
        <div class="admin-flash admin-flash--error" role="alert"><span><?= e($error) ?></span></div>
        <?php elseif (isset($_GET['setup']) && $_GET['setup'] === '1'): ?>
        <div class="admin-flash admin-flash--success" role="status"><span>Administrator created. Sign in with your new credentials.</span></div>
        <?php endif; ?>

        <form class="auth-form" action="<?= e(admin_url('login.php')) ?>" method="post">
            <?= csrf_field() ?>
            <div class="admin-field">
                <label for="login-email">Email address</label>
                <input type="email" id="login-email" name="email" value="<?= e($email) ?>" required autocomplete="username" autofocus>
            </div>
            <div class="admin-field">
                <label for="login-password">Password</label>
                <input type="password" id="login-password" name="password" required autocomplete="current-password" minlength="1">
            </div>
            <button class="admin-btn admin-btn--primary admin-btn--block" type="submit"><?= icon('lock') ?><span>Sign in securely</span></button>
        </form>

        <p class="auth-help">First-time installation? <a href="<?= e(admin_url('setup.php')) ?>">Create the first administrator</a>.</p>
        <p class="auth-help"><a href="<?= e(url()) ?>">&larr; Back to website</a></p>
    </section>

    <aside class="auth-aside" aria-hidden="true">
        <div class="auth-aside__orb auth-aside__orb--one"></div>
        <div class="auth-aside__orb auth-aside__orb--two"></div>
        <p class="auth-aside__eyebrow">SK Musyoka Admin</p>
        <h2>Publish with clarity.<br>Measure what matters.</h2>
        <ul>
            <li>Manage case studies &amp; insights</li>
            <li>Track consultation inquiries</li>
            <li>Keep SEO content fresh</li>
        </ul>
    </aside>
</main>
</body>
</html>
