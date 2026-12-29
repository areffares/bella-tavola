<?php
/**
 * Bella Tavola - Admin page header (sidebar + top bar)
 * File: admin/includes/admin-header.php
 *
 * Variables a page can set BEFORE including this file:
 *   $adminTitle  string  Page title (top bar and browser tab)
 *   $adminPage   string  Sidebar item to highlight:
 *                        dashboard | reservations | menu | messages
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';

$admin  = require_admin();     // redirects to the login page if not signed in
$badges = admin_badges();

$adminTitle = $adminTitle ?? 'Dashboard';
$adminPage  = $adminPage  ?? '';

$navItems = [
    ['dashboard',    'dashboard.php',    'Dashboard',    null,
     '<rect x="3" y="3" width="7" height="9"/><rect x="14" y="3" width="7" height="5"/><rect x="14" y="12" width="7" height="9"/><rect x="3" y="16" width="7" height="5"/>'],
    ['reservations', 'reservations.php', 'Reservations', $badges['pending'],
     '<rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>'],
    ['menu',         'menu-manager.php', 'Menu',         null,
     '<path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/><path d="M7 2v20"/><path d="M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"/>'],
    ['categories',   'categories.php',   'Categories',   null,
     '<path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/>'],
    ['messages',     'messages.php',     'Messages',     $badges['unread'],
     '<path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/>'],
];

$flash      = get_flash();
$alertClass = ['success' => 'alert--success', 'error' => 'alert--error', 'info' => 'alert--info'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($adminTitle) ?> | Admin | <?= e(SITE_NAME) ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lato:wght@400;700&family=Playfair+Display:ital,wght@0,500;0,600;1,600&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="<?= e(asset('css/variables.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/base.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/components.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
</head>
<body class="admin">

<div class="admin-shell">

    <aside class="admin-sidebar" id="admin-sidebar" aria-label="Admin navigation">
        <a href="<?= e(url('admin/dashboard.php')) ?>" class="admin-brand">Bella <span>Tavola</span><small>Admin</small></a>

        <nav class="admin-nav">
<?php foreach ($navItems as [$key, $file, $label, $count, $icon]): ?>
            <a class="admin-nav__link<?= $adminPage === $key ? ' is-active' : '' ?>"
               href="<?= e(url('admin/' . $file)) ?>"<?= $adminPage === $key ? ' aria-current="page"' : '' ?>>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $icon ?></svg>
                <?= e($label) ?>
<?php if ($count): ?>
                <span class="admin-nav__count"><?= (int) $count ?></span>
<?php endif; ?>
            </a>
<?php endforeach; ?>
        </nav>

        <div class="admin-sidebar__foot">
                        <a class="admin-nav__link<?= $adminPage === 'password' ? ' is-active' : '' ?>"
               href="<?= e(url('admin/password.php')) ?>"<?= $adminPage === 'password' ? ' aria-current="page"' : '' ?>>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                Change password
            </a>
            <a class="admin-nav__link" href="<?= e(url('')) ?>" target="_blank" rel="noopener">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                View website
            </a>

            <form action="<?= e(url('admin/logout.php')) ?>" method="post">
                <?= csrf_field() ?>
                <button type="submit" class="admin-nav__link">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                    Sign out
                </button>
            </form>
        </div>
    </aside>

    <div class="admin-backdrop" aria-hidden="true"></div>

    <div class="admin-main">

        <header class="admin-topbar">
            <button type="button" class="admin-toggle" aria-controls="admin-sidebar" aria-expanded="false" aria-label="Open or close the menu">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
            </button>
            <h1 class="admin-topbar__title"><?= e($adminTitle) ?></h1>
            <span class="admin-topbar__user">Signed in as <strong><?= e($admin['username']) ?></strong></span>
        </header>

        <main class="admin-content" id="main">

        <?php if ($flash): ?>
<?php
    $flashColors = [
        'success' => ['#E6F2E8', '#2F6B3A', '#2F6B3A'],   // background, border, text
        'error'   => ['#FBEAE8', '#B3261E', '#B3261E'],
        'info'    => ['#FBF3DC', '#C9A24B', '#7A5C14'],
    ];
    $flashType   = isset($flashColors[$flash['type']]) ? $flash['type'] : 'info';
    [$flashBg, $flashBorder, $flashText] = $flashColors[$flashType];
?>
            <div class="alert alert--<?= e($flashType) ?>" role="status" data-flash-type="<?= e($flashType) ?>"
                 style="background-color: <?= $flashBg ?>; border-color: <?= $flashBorder ?>; color: <?= $flashText ?>;"><?= e($flash['message']) ?></div>
<?php endif; ?>