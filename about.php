<?php
/**
 * Bella Tavola - About page
 * File: about.php
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

/* ---------- Background photos (fall back to dark/gradient if missing) ---------- */
$bannerStyle = has_image('hero/banner-about.jpg')
    ? "--banner-image: url('" . asset('images/hero/banner-about.jpg') . "');"
    : '';

$ctaStyle = has_image('hero/banner-reservations.jpg')
    ? "--cta-image: url('" . asset('images/hero/banner-reservations.jpg') . "');"
    : '';

/* ---------- Values (icons are trusted SVG paths, not user input) ---------- */
$values = [
    [
        'key'  => 'tradition',
        'icon' => '<path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>',
    ],
    [
        'key'  => 'quality',
        'icon' => '<circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/>',
    ],
    [
        'key'  => 'hospitality',
        'icon' => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
    ],
    [
        'key'  => 'seasons',
        'icon' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"/>',
    ],
];

/* ---------- Timeline years (titles and texts come from the language files) ---------- */
$timelineYears = [1968, 1989, 2009, 2024];

/* ---------- Page settings ---------- */
$pageTitle         = t_raw('meta.about.title');
$pageDescription   = t_raw('meta.about.description');
$headerTransparent = true;
$ogImage           = 'images/hero/banner-about.jpg';

require_once __DIR__ . '/includes/header.php';
?>

<!-- =====================================================
     BANNER
     ===================================================== -->
<section class="page-banner" style="<?= e($bannerStyle) ?>">
    <div class="container">
        <span class="script text-gold" style="font-size: 2.2rem;"><?= t('home.hero.welcome') ?></span>
        <h1><?= t('about.banner.title') ?></h1>
        <span class="divider" aria-hidden="true"></span>
        <p class="page-banner__subtitle"><?= t('about.banner.subtitle') ?></p>
    </div>
</section>

<!-- =====================================================
     OUR STORY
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
            <h2><?= t('about.story.title') ?></h2>
            <span class="divider divider--left" aria-hidden="true"></span>
            <p><?= t('about.story.p1') ?></p>
            <p><?= t('about.story.p2') ?></p>
        </div>

    </div>
</section>

<!-- =====================================================
     VALUES
     ===================================================== -->
<section class="section section--dark">
    <div class="container">

        <div class="section-head reveal">
            <span class="eyebrow"><?= t('about.values.eyebrow') ?></span>
            <h2><?= t('about.values.title') ?></h2>
            <span class="divider" aria-hidden="true"></span>
        </div>

        <div class="features features--four">
<?php foreach ($values as $i => $value): ?>
            <div class="feature reveal" style="--reveal-delay: <?= $i * 0.12 ?>s">
                <div class="feature__icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <?= $value['icon'] ?>
                    </svg>
                </div>
                <h3><?= t('about.values.' . $value['key'] . '.title') ?></h3>
                <p><?= t('about.values.' . $value['key'] . '.text') ?></p>
            </div>
<?php endforeach; ?>
        </div>

    </div>
</section>

<!-- =====================================================
     MEET THE CHEF
     ===================================================== -->
<section class="section section--cream">
    <div class="container split split--reverse">

        <figure class="split__media split__media--portrait reveal">
            <img src="<?= e(image_url('hero/chef.jpg')) ?>"
                 alt="<?= t('about.chef.image_alt') ?>"
                 width="800" height="1000" loading="lazy">
        </figure>

        <div class="split__text reveal" style="--reveal-delay: .15s">
            <span class="eyebrow"><?= t('about.chef.eyebrow') ?></span>
            <h2><?= t('about.chef.name') ?></h2>
            <span class="chef-role"><?= t('about.chef.role') ?></span>
            <blockquote class="chef-quote">
                <p>“<?= t('about.chef.quote') ?>”</p>
            </blockquote>
            <p><?= t('about.chef.text') ?></p>
        </div>

    </div>
</section>

<!-- =====================================================
     TIMELINE
     ===================================================== -->
<section class="section section--parchment">
    <div class="container">

        <div class="section-head reveal">
            <span class="eyebrow"><?= t('about.timeline.eyebrow') ?></span>
            <h2><?= t('about.timeline.title') ?></h2>
            <span class="divider" aria-hidden="true"></span>
        </div>

        <ol class="timeline">
<?php foreach ($timelineYears as $i => $year): ?>
<?php $n = $i + 1; ?>
            <li class="timeline__item reveal">
                <span class="timeline__year"><?= (int) $year ?></span>
                <h3><?= t('about.timeline.' . $n . '.title') ?></h3>
                <p><?= t('about.timeline.' . $n . '.text') ?></p>
            </li>
<?php endforeach; ?>
        </ol>

    </div>
</section>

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