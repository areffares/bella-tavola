<?php
/**
 * Bella Tavola - 404 page
 * File: 404.php
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

http_response_code(404);

$pageTitle         = t_raw('meta.404.title');
$pageDescription   = t_raw('meta.404.description');
$headerTransparent = true;
$headExtra         = '<meta name="robots" content="noindex">';

require_once __DIR__ . '/includes/header.php';
?>

<section class="error-page">
    <div class="container">
        <span class="error-page__code" aria-hidden="true">404</span>
        <span class="script error-page__exclaim"><?= t('404.exclaim') ?></span>
        <h1><?= t('404.title') ?></h1>
        <p><?= t('404.text') ?></p>

        <div class="hero__actions">
            <a href="<?= e(url('')) ?>" class="btn btn--gold btn--lg"><?= t('404.home') ?></a>
            <a href="<?= e(url('menu.php')) ?>" class="btn btn--outline-light btn--lg"><?= t('home.hero.cta_menu') ?></a>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>