<?php
/**
 * Admin sign-out — POST /api/admin/logout.php
 */
declare(strict_types=1);

require_once __DIR__ . '/../_bootstrap.php';

api_method('POST');
api_require_csrf();

admin_logout_session();

api_json([
    'ok' => true,
    'csrfToken' => csrf_token(),
]);
