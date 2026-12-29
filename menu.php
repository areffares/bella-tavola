<?php
/**
 * Bella Tavola - Menu page
 * File: menu.php
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/db.php';

$pdo = db();

/* ---------- Load categories and dishes ---------- */
$categories = $pdo->query(
    'SELECT * FROM categories ORDER BY sort_order, id'
)->fetchAll();

$dishRows = $pdo->query(
    'SELECT * FROM menu_items WHERE is_available = 1 ORDER BY sort_order, id'
)->fetchAll();

// Group the dishes by category id
$dishesByCategory = [];
foreach ($dishRows as $dish) {
    $dishesByCategory[(int) $dish['category_id']][] = $dish;
}

// Only keep categories that actually have dishes
$categories = array_values(array_filter(
    $categories,
    static fn(array $cat): bool => !empty($dishesByCategory[(int) $cat['id']])
));

/* ---------- Which category is selected? (?category=pizza) ---------- */
$validSlugs = array_column($categories, 'slug');
$active     = 'all';

if (isset($_GET['category']) && is_string($_GET['category'])
    && in_array($_GET['category'], $validSlugs, true)) {
    $active = $_GET['category'];
}

/* ---------- Banner image (falls back to a dark background) ---------- */
$bannerStyle = has_image('hero/banner-menu.jpg')
    ? "--banner-image: url('" . asset('images/hero/banner-menu.jpg') . "');"
    : '';

/* ---------- Page settings ---------- */
$pageTitle         = t_raw('meta.menu.title');
$pageDescription   = t_raw('meta.menu.description');
$headerTransparent = true;
$ogImage           = 'images/hero/banner-menu.jpg';
$pageScripts       = ['menu-filter.js'];

require_once __DIR__ . '/includes/header.php';
?>

<!-- =====================================================
     BANNER
     ===================================================== -->
<section class="page-banner" style="<?= e($bannerStyle) ?>">
    <div class="container">
        <span class="script text-gold" style="font-size: 2.2rem;"><?= t('home.hero.welcome') ?></span>
        <h1><?= t('menu.banner.title') ?></h1>
        <span class="divider" aria-hidden="true"></span>
        <p class="page-banner__subtitle"><?= t('menu.banner.subtitle') ?></p>
    </div>
</section>

<?php if ($categories): ?>

<!-- =====================================================
     CATEGORY FILTER (sticky)
     ===================================================== -->
<nav class="menu-filter" data-menu-filter aria-label="<?= t('menu.filter.label') ?>">
    <ul class="menu-filter__list">
        <li>
            <a href="<?= e(url('menu.php')) ?>"
               class="menu-filter__tab<?= $active === 'all' ? ' is-active' : '' ?>"
               data-filter="all"<?= $active === 'all' ? ' aria-current="true"' : '' ?>><?= t('menu.filter.all') ?></a>
        </li>
<?php foreach ($categories as $cat): ?>
        <li>
            <a href="<?= e(url('menu.php?category=' . $cat['slug'])) ?>"
               class="menu-filter__tab<?= $active === $cat['slug'] ? ' is-active' : '' ?>"
               data-filter="<?= e($cat['slug']) ?>"<?= $active === $cat['slug'] ? ' aria-current="true"' : '' ?>><?= e(loc($cat, 'name')) ?></a>
        </li>
<?php endforeach; ?>
    </ul>
</nav>

<!-- =====================================================
     MENU
     ===================================================== -->
<section class="section section--parchment" id="menu-content">
    <div class="container">

<?php foreach ($categories as $cat): ?>
<?php
    $slug   = $cat['slug'];
    $isHere = ($active === 'all' || $active === $slug);
?>
        <div class="menu-group" data-category="<?= e($slug) ?>"<?= $isHere ? '' : ' hidden' ?>>

            <div class="menu-group__head">
                <h2><?= e(loc($cat, 'name')) ?></h2>
                <span class="divider" aria-hidden="true"></span>
            </div>

            <div class="menu-grid">
<?php foreach ($dishesByCategory[(int) $cat['id']] as $i => $dish): ?>
<?php $hasPhoto = !empty($dish['image']); ?>
                <article class="dish-card<?= $hasPhoto ? '' : ' dish-card--text' ?> reveal"
                         style="--reveal-delay: <?= ($i % 3) * 0.12 ?>s">
<?php if ($hasPhoto): ?>
                    <div class="dish-card__media">
                        <img src="<?= e(menu_image_url($dish['image'])) ?>"
                             alt="<?= e(loc($dish, 'name')) ?>"
                             width="800" height="600" loading="lazy">
                    </div>
<?php endif; ?>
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

        </div>
<?php endforeach; ?>

        <p class="menu-note"><?= t('menu.note') ?></p>

    </div>
</section>

<?php else: ?>

<section class="section section--parchment">
    <div class="container">
        <p class="text-center text-muted"><?= t('menu.empty') ?></p>
    </div>
</section>

<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>