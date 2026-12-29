<?php
/**
 * Bella Tavola - Public page header
 * File: includes/header.php
 *
 * Variables a page can set BEFORE including this file:
 *   $pageTitle          string  Browser tab title
 *   $pageDescription    string  Meta description
 *   $headerTransparent  bool    true if the page starts with a hero/banner
 *   $bodyClass          string  Extra class for <body>
 *   $extraCss           array   Extra CSS files inside assets/css/
 *   $ogImage            string  Image path inside assets/ for social sharing
 */

declare(strict_types=1);

require_once __DIR__ . '/functions.php';

send_security_headers();
header('Content-Type: text/html; charset=utf-8');

$pageTitle         = $pageTitle         ?? SITE_NAME;
$pageDescription   = $pageDescription   ?? t_raw('meta.home.description');
$headerTransparent = $headerTransparent ?? false;
$bodyClass         = $bodyClass         ?? '';
$extraCss          = $extraCss          ?? [];
$ogImage           = $ogImage           ?? 'images/hero/hero-home.jpg';
$headExtra         = $headExtra         ?? '';

$lang   = current_lang();
$origin = (!empty($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');

$cssFiles = array_merge(
    ['variables.css', 'base.css', 'components.css', 'layout.css', 'pages.css'],
    $extraCss
);

$navItems = [
    'index.php'   => 'nav.home',
    'menu.php'    => 'nav.menu',
    'about.php'   => 'nav.about',
    'gallery.php' => 'nav.gallery',
    'contact.php' => 'nav.contact',
];

$bodyClasses = trim($bodyClass . ($headerTransparent ? ' has-hero' : ''));
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="<?= e($pageDescription) ?>">
    <meta name="theme-color" content="#1C1411">

    <!-- Language alternates -->
    <link rel="alternate" hreflang="en" href="<?= e($origin . lang_url('en')) ?>">
    <link rel="alternate" hreflang="it" href="<?= e($origin . lang_url('it')) ?>">

    <!-- Open Graph (social sharing previews) -->
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="<?= e(SITE_NAME) ?>">
    <meta property="og:title" content="<?= e($pageTitle) ?>">
    <meta property="og:description" content="<?= e($pageDescription) ?>">
    <meta property="og:locale" content="<?= $lang === 'it' ? 'it_IT' : 'en_US' ?>">
    <meta property="og:image" content="<?= e($origin . asset($ogImage)) ?>">
    

        <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="<?= e(asset('images/favicon.svg')) ?>">

    <!-- Lets CSS know JavaScript works (so reveal animations are safe) -->
    <script>document.documentElement.classList.add('js');</script>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Great+Vibes&family=Lato:wght@400;700&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,500;1,600&display=swap" rel="stylesheet">

    <!-- Site CSS -->
<?php foreach ($cssFiles as $cssFile): ?>
<?php if (is_file(ROOT_PATH . '/assets/css/' . $cssFile)): ?>
    <link rel="stylesheet" href="<?= e(asset('css/' . $cssFile)) ?>">
<?php endif; ?>
<?php endforeach; ?>
<?= $headExtra ?>
</head>
<body class="<?= e($bodyClasses) ?>">

<a href="#main" class="skip-link"><?= t('a11y.skip_to_content') ?></a>

<header class="site-header<?= $headerTransparent ? ' site-header--transparent' : '' ?>" id="site-header">
    <div class="container site-header__inner">

        <a href="<?= e(url('')) ?>" class="logo" aria-label="<?= e(SITE_NAME) ?>">Bella <span>Tavola</span></a>

        <button class="nav-toggle" type="button"
                aria-controls="primary-nav" aria-expanded="false"
                aria-label="<?= t('a11y.toggle_nav') ?>">
            <span class="nav-toggle__bar"></span>
            <span class="nav-toggle__bar"></span>
            <span class="nav-toggle__bar"></span>
        </button>

        <div class="nav-backdrop" aria-hidden="true"></div>

        <nav class="main-nav" id="primary-nav" aria-label="Primary">
            <ul class="main-nav__list">
<?php foreach ($navItems as $file => $labelKey): ?>
                <li>
                    <a class="main-nav__link <?= nav_active($file) ?>"
                       href="<?= e(url($file)) ?>"<?= nav_active($file) ? ' aria-current="page"' : '' ?>><?= t($labelKey) ?></a>
                </li>
<?php endforeach; ?>
            </ul>

            <div class="main-nav__actions">
                <div class="lang-switch" role="group" aria-label="<?= t('a11y.language') ?>">
                    <a href="<?= e(lang_url('en')) ?>" lang="en" hreflang="en"
                       class="lang-switch__link"<?= $lang === 'en' ? ' aria-current="true"' : '' ?>>EN</a>
                    <a href="<?= e(lang_url('it')) ?>" lang="it" hreflang="it"
                       class="lang-switch__link"<?= $lang === 'it' ? ' aria-current="true"' : '' ?>>IT</a>
                </div>

                <a href="<?= e(url('reservations.php')) ?>" class="btn btn--gold btn--sm"><?= t('nav.reserve') ?></a>
            </div>
        </nav>

    </div>
</header>

<main id="main" class="site-main" tabindex="-1">