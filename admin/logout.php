<?php
/**
 * Sign out (POST + CSRF only).
 */
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $token = $_POST['csrf_token'] ?? null;
    if (verify_csrf(is_string($token) ? $token : null)) {
        admin_logout_session();
        flash('success', 'You have been signed out.');
    }
}

redirect(admin_url('login.php'));
