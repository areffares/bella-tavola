<?php
/**
 * Bella Tavola - Gallery page
 * File: gallery.php
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/db.php';

$photos = db()->query(
    'SELECT * FROM gallery_images ORDER BY sort_order, id'
)->fetchAll();

$bannerStyle = has_image('hero/banner-gallery.jpg')
    ? "--banner-image: url('" . asset('images/hero/banner-gallery.jpg') . "');"
    : '';

/* ---------- Page settings ---------- */
$pageTitle         = t_raw('meta.gallery.title');
$pageDescription   = t_raw('meta.gallery.description');
$headerTransparent = true;
$ogImage           = 'images/hero/banner-gallery.jpg';
$pageScripts       = ['lightbox.js'];

require_once __DIR__ . '/includes/header.php';
?>

<!-- =====================================================
     BANNER
     ===================================================== -->
<section class="page-banner" style="<?= e($bannerStyle) ?>">
    <div class="container">
        <span class="script text-gold" style="font-size: 2.2rem;"><?= t('home.hero.welcome') ?></span>
        <h1><?= t('gallery.banner.title') ?></h1>
        <span class="divider" aria-hidden="true"></span>
        <p class="page-banner__subtitle"><?= t('gallery.banner.subtitle') ?></p>
    </div>
</section>

<!-- =====================================================
     PHOTO GRID
     ===================================================== -->
<section class="section section--parchment">
    <div class="container">

<?php if ($photos): ?>
        <div class="masonry">
<?php foreach ($photos as $i => $photo): ?>
<?php $src = image_url('gallery/' . basename($photo['filename'])); ?>
            <a href="<?= e($src) ?>" class="masonry__item reveal"
               data-lightbox data-alt="<?= e(loc($photo, 'alt')) ?>"
               style="--reveal-delay: <?= ($i % 3) * 0.12 ?>s">
                <img src="<?= e($src) ?>"
                     alt="<?= e(loc($photo, 'alt')) ?>"
                     width="1000" height="750" loading="lazy">
            </a>
<?php endforeach; ?>
        </div>
<?php else: ?>
        <p class="text-center text-muted"><?= t('gallery.empty') ?></p>
<?php endif; ?>

    </div>
</section>

<!-- =====================================================
     LIGHTBOX (hidden until a photo is clicked)
     ===================================================== -->
<dialog class="lightbox" id="lightbox"
        aria-label="<?= t('lightbox.label') ?>"
        data-counter="<?= t('lightbox.counter') ?>">
    <div class="lightbox__stage">

        <span class="lightbox__counter" aria-live="polite"></span>

        <button type="button" class="lightbox__btn lightbox__close" aria-label="<?= t('common.close') ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
            </svg>
        </button>

        <button type="button" class="lightbox__btn lightbox__prev" aria-label="<?= t('common.prev') ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 18 9 12 15 6"/></svg>
        </button>

        <img class="lightbox__img" src="" alt="">
        <p class="lightbox__caption"></p>

        <button type="button" class="lightbox__btn lightbox__next" aria-label="<?= t('common.next') ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>
        </button>

    </div>
</dialog>

<?php require_once __DIR__ . '/includes/footer.php'; ?>