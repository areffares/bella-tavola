<?php
/**
 * Bella Tavola - Home page
 * File: index.php
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/db.php';

$pdo = db();

/* ---------- Data for the page ---------- */
$featuredDishes = $pdo->query(
    'SELECT m.*
       FROM menu_items m
       JOIN categories c ON c.id = m.category_id
      WHERE m.is_featured = 1 AND m.is_available = 1
      ORDER BY c.sort_order, m.sort_order
      LIMIT 4'
)->fetchAll();

$testimonials = $pdo->query(
    'SELECT * FROM testimonials WHERE is_visible = 1 ORDER BY id'
)->fetchAll();

$galleryImages = $pdo->query(
    'SELECT * FROM gallery_images ORDER BY sort_order LIMIT 6'
)->fetchAll();

/* ---------- Background photos (fall back to gradients if missing) ---------- */
$heroStyle = has_image('hero/hero-home.jpg')
    ? "--hero-image: url('" . asset('images/hero/hero-home.jpg') . "');"
    : '';

$ctaStyle = has_image('hero/banner-reservations.jpg')
    ? "--cta-image: url('" . asset('images/hero/banner-reservations.jpg') . "');"
    : '';

/* ---------- Page settings (used by header.php and footer.php) ---------- */
$pageTitle         = t_raw('meta.home.title');
$pageDescription   = t_raw('meta.home.description');
$headerTransparent = true;
$pageScripts       = ['slider.js'];

/* ---------- Structured data for search engines (schema.org Restaurant) ---------- */
$origin   = (!empty($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
$dayNames = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];

$hoursSpec = [];
foreach (OPENING_HOURS as [, $days, $open, $close]) {
    $hoursSpec[] = [
        '@type'     => 'OpeningHoursSpecification',
        'dayOfWeek' => array_map(static fn(int $d): string => $dayNames[$d], $days),
        'opens'     => $open,
        'closes'    => $close,
    ];
}

$schema = [
    '@context'                  => 'https://schema.org',
    '@type'                     => 'Restaurant',
    'name'                      => SITE_NAME,
    'url'                       => $origin . url(''),
    'telephone'                 => RESTAURANT_PHONE,
    'email'                     => RESTAURANT_EMAIL,
    'address'                   => RESTAURANT_ADDRESS,
    'servesCuisine'             => ['Italian', 'Pizza'],
    'image'                     => $origin . asset('images/hero/hero-home.jpg'),
    'acceptsReservations'       => 'True',
    'openingHoursSpecification' => $hoursSpec,
];

$headExtra = '<script type="application/ld+json">'
    . json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR)
    . '</script>';

require_once __DIR__ . '/includes/header.php';
?>

<!-- =====================================================
     HERO
     ===================================================== -->
<section class="hero" style="<?= e($heroStyle) ?>">
    <div class="container hero__content">
        <span class="script hero__welcome"><?= t('home.hero.welcome') ?></span>
        <h1 class="hero__title"><?= t('home.hero.title') ?></h1>
        <p class="hero__subtitle"><?= t('home.hero.subtitle') ?></p>
        <div class="hero__actions">
            <a href="<?= e(url('reservations.php')) ?>" class="btn btn--gold btn--lg"><?= t('home.hero.cta_reserve') ?></a>
            <a href="<?= e(url('menu.php')) ?>" class="btn btn--outline-light btn--lg"><?= t('home.hero.cta_menu') ?></a>
        </div>
    </div>
</section>

<!-- =====================================================
     ABOUT TEASER
     ===================================================== -->
<section class="section section--cream">
    <div class="container split">

        <figure class="split__media reveal">
            <img src="<?= e(image_url('hero/about-story.jpg')) ?>"
                 alt="<?= t('home.about.image_alt') ?>"
                 width="1200" height="800" loading="lazy">
        </figure>

        <div class="split__text reveal" style="--reveal-delay: .15s">
            <span class="eyebrow"><?= t('home.about.eyebrow') ?></span>
            <h2><?= t('home.about.title') ?></h2>
            <span class="divider divider--left" aria-hidden="true"></span>
            <p><?= t('home.about.text') ?></p>
            <a href="<?= e(url('about.php')) ?>" class="btn btn--outline"><?= t('home.about.link') ?></a>
        </div>

    </div>
</section>

<!-- =====================================================
     FEATURED DISHES
     ===================================================== -->
<?php if ($featuredDishes): ?>
<section class="section section--parchment">
    <div class="container">

        <div class="section-head reveal">
            <span class="eyebrow"><?= t('home.featured.eyebrow') ?></span>
            <h2><?= t('home.featured.title') ?></h2>
            <span class="divider" aria-hidden="true"></span>
            <p><?= t('home.featured.subtitle') ?></p>
        </div>

        <div class="dish-grid">
<?php foreach ($featuredDishes as $i => $dish): ?>
            <article class="dish-card reveal" style="--reveal-delay: <?= $i * 0.12 ?>s">
                <div class="dish-card__media">
                    <img src="<?= e(menu_image_url($dish['image'])) ?>"
                         alt="<?= e(loc($dish, 'name')) ?>"
                         width="800" height="600" loading="lazy">
                </div>
                <div class="dish-card__body">
                    <div class="dish-card__top">
                        <h3 class="dish-card__title"><?= e(loc($dish, 'name')) ?></h3>
                        <span class="dish-card__price"><?= e(format_price($dish['price'])) ?></span>
                    </div>
                    <p class="dish-card__desc"><?= e(loc($dish, 'description')) ?></p>
<?php if ($dish['is_vegetarian'] || $dish['is_spicy'] || $dish['is_gluten_free']): ?>
                    <ul class="tag-list">
<?php if ($dish['is_vegetarian']): ?>
                        <li class="tag tag--veg"><?= t('menu.tag.vegetarian') ?></li>
<?php endif; ?>
<?php if ($dish['is_spicy']): ?>
                        <li class="tag tag--spicy"><?= t('menu.tag.spicy') ?></li>
<?php endif; ?>
<?php if ($dish['is_gluten_free']): ?>
                        <li class="tag tag--gf"><?= t('menu.tag.gluten_free') ?></li>
<?php endif; ?>
                    </ul>
<?php endif; ?>
                </div>
            </article>
<?php endforeach; ?>
        </div>

        <div class="section-cta reveal">
            <a href="<?= e(url('menu.php')) ?>" class="btn btn--primary"><?= t('home.featured.cta') ?></a>
        </div>

    </div>
</section>
<?php endif; ?>

<!-- =====================================================
     WHY CHOOSE US
     ===================================================== -->
<section class="section section--dark">
    <div class="container">

        <div class="section-head reveal">
            <span class="eyebrow"><?= t('home.why.eyebrow') ?></span>
            <h2><?= t('home.why.title') ?></h2>
            <span class="divider" aria-hidden="true"></span>
        </div>

        <div class="features">

            <div class="feature reveal">
                <div class="feature__icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/>
                        <path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/>
                    </svg>
                </div>
                <h3><?= t('home.why.fresh.title') ?></h3>
                <p><?= t('home.why.fresh.text') ?></p>
            </div>

            <div class="feature reveal" style="--reveal-delay: .15s">
                <div class="feature__icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5z"/>
                    </svg>
                </div>
                <h3><?= t('home.why.oven.title') ?></h3>
                <p><?= t('home.why.oven.text') ?></p>
            </div>

            <div class="feature reveal" style="--reveal-delay: .3s">
                <div class="feature__icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/>
                    </svg>
                </div>
                <h3><?= t('home.why.family.title') ?></h3>
                <p><?= t('home.why.family.text') ?></p>
            </div>

        </div>
    </div>
</section>

<!-- =====================================================
     TESTIMONIALS
     ===================================================== -->
<?php if ($testimonials): ?>
<section class="section section--cream">
    <div class="container">

        <div class="section-head reveal">
            <span class="eyebrow"><?= t('home.testimonials.eyebrow') ?></span>
            <h2><?= t('home.testimonials.title') ?></h2>
            <span class="divider" aria-hidden="true"></span>
        </div>

        <div class="slider reveal"
             data-slider
             data-interval="6500"
             data-label-goto="<?= t('slider.go_to') ?>"
             data-label-slide="<?= t('slider.slide') ?>"
             role="region"
             aria-roledescription="carousel"
             aria-label="<?= t('home.testimonials.title') ?>">

            <div class="slider__viewport">
                <div class="slider__track">
<?php foreach ($testimonials as $review): ?>
<?php $rating = max(1, min(5, (int) $review['rating'])); ?>
                    <figure class="slide testimonial">
                        <span class="stars" role="img" aria-label="<?= t('common.rating', ['rating' => $rating]) ?>"><?= str_repeat('★', $rating) ?></span>
                        <blockquote class="testimonial__quote">
                            <p>“<?= e(loc($review, 'quote')) ?>”</p>
                        </blockquote>
                        <figcaption class="testimonial__author"><?= e($review['author_name']) ?></figcaption>
                    </figure>
<?php endforeach; ?>
                </div>
            </div>

            <div class="slider__controls">
                <button type="button" class="slider__btn" data-slider-prev aria-label="<?= t('common.prev') ?>">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 18 9 12 15 6"/></svg>
                </button>
                <div class="slider__dots"></div>
                <button type="button" class="slider__btn" data-slider-next aria-label="<?= t('common.next') ?>">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>
                </button>
            </div>

        </div>
    </div>
</section>
<?php endif; ?>

<!-- =====================================================
     GALLERY PREVIEW
     ===================================================== -->
<?php if ($galleryImages): ?>
<section class="section section--parchment">
    <div class="container">

        <div class="section-head reveal">
            <span class="eyebrow"><?= t('home.gallery.eyebrow') ?></span>
            <h2><?= t('home.gallery.title') ?></h2>
            <span class="divider" aria-hidden="true"></span>
            <p><?= t('home.gallery.subtitle') ?></p>
        </div>

        <div class="gallery-preview">
<?php foreach ($galleryImages as $i => $photo): ?>
            <a href="<?= e(url('gallery.php')) ?>" class="gallery-preview__item reveal"
               style="--reveal-delay: <?= ($i % 3) * 0.12 ?>s">
                <img src="<?= e(image_url('gallery/' . basename($photo['filename']))) ?>"
                     alt="<?= e(loc($photo, 'alt')) ?>"
                     width="600" height="600" loading="lazy">
            </a>
<?php endforeach; ?>
        </div>

        <div class="section-cta reveal">
            <a href="<?= e(url('gallery.php')) ?>" class="btn btn--outline"><?= t('home.gallery.cta') ?></a>
        </div>

    </div>
</section>
<?php endif; ?>

<!-- =====================================================
     RESERVATION CALL-TO-ACTION
     ===================================================== -->
<section class="cta-banner" style="<?= e($ctaStyle) ?>">
    <div class="container cta-banner__inner reveal">
        <span class="script text-gold" style="font-size: 2.4rem;">Buon appetito</span>
        <h2><?= t('home.cta.title') ?></h2>
        <p><?= t('home.cta.text') ?></p>
        <a href="<?= e(url('reservations.php')) ?>" class="btn btn--gold btn--lg"><?= t('home.cta.button') ?></a>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>