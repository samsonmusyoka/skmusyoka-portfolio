<?php
/**
 * Current admin session — GET /api/admin/session.php
 *
 * Returns whether the visitor is signed in (shared session with the PHP admin)
 * and the CSRF token required by every write request.
 */
declare(strict_types=1);

require_once __DIR__ . '/../_bootstrap.php';

api_method('GET');

$user = admin_user();

api_json([
    'ok' => true,
    'authenticated' => $user !== null,
    'user' => $user !== null ? api_user_payload($user) : null,
    'csrfToken' => csrf_token(),
]);
