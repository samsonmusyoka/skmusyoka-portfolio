<?php
/**
 * Single entry point for configuration and shared libraries.
 * Include this at the top of every public and admin page.
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/content.php';
require_once __DIR__ . '/schema.php';
require_once __DIR__ . '/site-content.php';
require_once __DIR__ . '/announcements.php';
