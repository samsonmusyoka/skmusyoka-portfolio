<?php
/**
 * Admin layout header.
 *
 * Expected variables: $adminTitle (string), $adminPage (string), $adminUser (array).
 */
declare(strict_types=1);

$adminTitle = $adminTitle ?? 'Dashboard';
$adminPage = $adminPage ?? 'dashboard';
$adminUser = $adminUser ?? admin_user();
$adminNav = [
    'dashboard'  => ['label' => 'Dashboard', 'icon' => 'sparkles', 'href' => admin_url('index.php')],
    'projects'   => ['label' => 'Case Studies', 'icon' => 'cloud', 'href' => admin_url('projects.php')],
    'posts'      => ['label' => 'Insights', 'icon' => 'code', 'href' => admin_url('posts.php')],
    'inquiries'  => ['label' => 'Inquiries', 'icon' => 'mail', 'href' => admin_url('inquiries.php')],
];
$adminInitial = $adminUser !== null && $adminUser['name'] !== '' ? mb_strtoupper(mb_substr($adminUser['name'], 0, 1)) : 'A';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($adminTitle) ?> · SK Musyoka Admin</title>
    <link rel="icon" href="<?= e(asset('assets/img/favicon-64.png')) ?>" type="image/png" sizes="64x64">
    <link rel="icon" href="<?= e(asset('assets/img/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(asset('assets/css/admin.css')) ?>">
</head>
<body class="admin-body">
<a class="skip-link" href="#admin-main">Skip to main content</a>

<div class="admin-shell">
    <aside class="admin-sidebar" id="admin-sidebar" aria-label="Admin navigation">
        <a class="admin-brand" href="<?= e(admin_url('index.php')) ?>">
            <span class="admin-brand__mark" aria-hidden="true">
                <img src="<?= e(asset('assets/img/logo-96.png')) ?>" alt="" width="96" height="96" decoding="async">
            </span>
            <span>
                <strong>SK Musyoka</strong>
                <small>Content admin</small>
            </span>
        </a>

        <nav class="admin-nav" aria-label="Admin sections">
            <?php foreach ($adminNav as $key => $item): ?>
            <a class="admin-nav__link<?= $adminPage === $key ? ' is-active' : '' ?>" href="<?= e($item['href']) ?>"<?= $adminPage === $key ? ' aria-current="page"' : '' ?>>
                <?= icon($item['icon']) ?>
                <span><?= e($item['label']) ?></span>
            </a>
            <?php endforeach; ?>
        </nav>

        <div class="admin-sidebar__foot">
            <a class="admin-view-site" href="<?= e(url()) ?>" target="_blank" rel="noopener noreferrer">
                <?= icon('arrow-up-right') ?><span>View website</span>
            </a>
            <form action="<?= e(admin_url('logout.php')) ?>" method="post">
                <?= csrf_field() ?>
                <button class="admin-logout" type="submit"><?= icon('lock') ?><span>Sign out</span></button>
            </form>
        </div>
    </aside>
    <div class="admin-sidebar-backdrop" data-admin-nav-close hidden></div>

    <div class="admin-main">
        <header class="admin-topbar">
            <button class="admin-menu-btn" type="button" data-admin-nav-toggle aria-controls="admin-sidebar" aria-expanded="false">
                <span class="sr-only">Toggle admin menu</span>
                <?= icon('menu') ?>
            </button>
            <div class="admin-topbar__title">
                <p class="admin-topbar__eyebrow">Admin panel</p>
                <h1><?= e($adminTitle) ?></h1>
            </div>
            <div class="admin-user">
                <span class="admin-avatar" aria-hidden="true"><?= e($adminInitial) ?></span>
                <span class="admin-user__text">
                    <strong><?= e($adminUser['name'] ?? 'Administrator') ?></strong>
                    <small><?= e($adminUser['email'] ?? '') ?></small>
                </span>
            </div>
        </header>

        <?php $adminFlashes = get_flashes(); ?>
        <?php if ($adminFlashes !== []): ?>
        <div class="admin-flashes" aria-live="polite">
            <?php foreach ($adminFlashes as $flash): ?>
            <div class="admin-flash admin-flash--<?= e($flash['type']) ?>" role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>">
                <span><?= e($flash['message']) ?></span>
                <button type="button" data-dismiss-flash aria-label="Dismiss message"><?= icon('close') ?></button>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <main class="admin-content" id="admin-main">
