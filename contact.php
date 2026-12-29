<?php
/**
 * Bella Tavola - Contact page
 * File: contact.php
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

/* ---------- One-time data left by the form handler ---------- */
$success = $_SESSION['contact_success'] ?? null;
unset($_SESSION['contact_success']);

$errors = form_errors();

/* ---------- Template helpers ---------- */
$invalid = static fn(string $field): string =>
    field_error($field) !== '' ? ' is-invalid' : '';

$ariaInvalid = static fn(string $field): string =>
    field_error($field) !== '' ? ' aria-invalid="true"' : '';

// Message under a field: the server's message if there is one, otherwise the default
$message = static function (string $field): string {
    $server = field_error($field);
    return $server !== '' ? $server : t_raw('contact.err.' . $field);
};

$phoneLink  = preg_replace('/[^0-9+]/', '', RESTAURANT_PHONE);
$mapUrl     = 'https://www.google.com/maps?q=' . rawurlencode(RESTAURANT_ADDRESS)
            . '&hl=' . current_lang() . '&z=15&output=embed';
$directions = 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode(RESTAURANT_ADDRESS);

$bannerStyle = has_image('hero/banner-contact.jpg')
    ? "--banner-image: url('" . asset('images/hero/banner-contact.jpg') . "');"
    : '';

/* ---------- Page settings ---------- */
$pageTitle         = t_raw('meta.contact.title');
$pageDescription   = t_raw('meta.contact.description');
$headerTransparent = true;
$ogImage           = 'images/hero/banner-contact.jpg';
$pageScripts       = ['validation.js'];

require_once __DIR__ . '/includes/header.php';
?>

<!-- =====================================================
     BANNER
     ===================================================== -->
<section class="page-banner" style="<?= e($bannerStyle) ?>">
    <div class="container">
        <span class="script text-gold" style="font-size: 2.2rem;"><?= t('home.hero.welcome') ?></span>
        <h1><?= t('contact.banner.title') ?></h1>
        <span class="divider" aria-hidden="true"></span>
        <p class="page-banner__subtitle"><?= t('contact.banner.subtitle') ?></p>
    </div>
</section>

<!-- =====================================================
     FORM + CONTACT DETAILS
     ===================================================== -->
<section class="section section--cream" id="message-form">
    <div class="container booking">

        <div class="form-card<?= $success ? ' success-card' : '' ?>">

<?php if ($success): ?>

            <!-- ---------- Confirmation ---------- -->
            <div class="success-card__icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="20 6 9 17 4 12"/>
                </svg>
            </div>

            <h2 role="status"><?= t('contact.success.title', ['name' => $success['name']]) ?></h2>
            <p><?= t('contact.success.text') ?></p>

            <div class="success-card__actions">
                <a href="<?= e(url('contact.php')) ?>" class="btn btn--primary"><?= t('contact.success.another') ?></a>
                <a href="<?= e(url('')) ?>" class="btn btn--outline"><?= t('res.success.home') ?></a>
            </div>

<?php else: ?>

            <!-- ---------- Form ---------- -->
            <div class="form-card__head">
                <h2><?= t('contact.form.title') ?></h2>
                <p><?= t('contact.form.intro') ?></p>
            </div>

<?php if (!empty($errors['form'])): ?>
            <div class="alert alert--error" role="alert"><?= t($errors['form']) ?></div>
<?php elseif ($errors): ?>
            <div class="alert alert--error" role="alert"><?= t('contact.err.summary') ?></div>
<?php endif; ?>

            <p class="form-note"><?= t('res.form.required') ?></p>

            <form id="contact-form"
                  action="<?= e(url('actions/submit-contact.php')) ?>"
                  method="post" novalidate data-validate>

                <?= csrf_field() ?>

                <!-- Spam trap: hidden from people, bots fill it in -->
                <div class="hp-field" aria-hidden="true">
                    <label>Leave this field empty
                        <input type="text" name="company_url_confirm" tabindex="-1" autocomplete="off">
                    </label>
                </div>

                <div class="form-row form-row--2">
                    <div class="form-group">
                        <label class="form-label" for="c-name"><?= t('res.field.name') ?> <span class="required" aria-hidden="true">*</span></label>
                        <input class="form-control<?= $invalid('name') ?>" type="text" id="c-name" name="name"
                               value="<?= e(old('name')) ?>" required minlength="2" maxlength="100"
                               autocomplete="name" data-error="<?= t('contact.err.name') ?>"
                               aria-describedby="c-name-error"<?= $ariaInvalid('name') ?>>
                        <span class="form-error" id="c-name-error"><?= e($message('name')) ?></span>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="c-email"><?= t('res.field.email') ?> <span class="required" aria-hidden="true">*</span></label>
                        <input class="form-control<?= $invalid('email') ?>" type="email" id="c-email" name="email"
                               value="<?= e(old('email')) ?>" required maxlength="120"
                               autocomplete="email" data-check="email"
                               data-error="<?= t('contact.err.email') ?>"
                               aria-describedby="c-email-error"<?= $ariaInvalid('email') ?>>
                        <span class="form-error" id="c-email-error"><?= e($message('email')) ?></span>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="c-subject"><?= t('contact.field.subject') ?> <span class="required" aria-hidden="true">*</span></label>
                    <input class="form-control<?= $invalid('subject') ?>" type="text" id="c-subject" name="subject"
                           value="<?= e(old('subject')) ?>" required minlength="3" maxlength="150"
                           data-error="<?= t('contact.err.subject') ?>"
                           aria-describedby="c-subject-error"<?= $ariaInvalid('subject') ?>>
                    <span class="form-error" id="c-subject-error"><?= e($message('subject')) ?></span>
                </div>

                <div class="form-group">
                    <label class="form-label" for="c-message"><?= t('contact.field.message') ?> <span class="required" aria-hidden="true">*</span></label>
                    <textarea class="form-control<?= $invalid('message') ?>" id="c-message" name="message"
                              required minlength="10" maxlength="2000" rows="6"
                              placeholder="<?= t('contact.placeholder.message') ?>"
                              data-error="<?= t('contact.err.message') ?>"
                              aria-describedby="c-message-error"<?= $ariaInvalid('message') ?>><?= e(old('message')) ?></textarea>
                    <span class="form-error" id="c-message-error"><?= e($message('message')) ?></span>
                </div>

                <button type="submit" class="btn btn--primary btn--lg btn--block"
                        data-loading-text="<?= t('res.sending') ?>"><?= t('contact.submit') ?></button>

                <p class="reply-note"><?= t('contact.reply_time') ?></p>
            </form>

<?php endif; ?>

        </div>

        <!-- ---------- Contact details ---------- -->
        <aside class="info-card">

            <div class="info-card__block">
                <h2 class="info-card__title"><?= t('contact.info.address') ?></h2>
                <address>
                    <p class="info-card__line"><?= e(RESTAURANT_ADDRESS) ?></p>
                </address>
                <a href="<?= e($directions) ?>" class="btn btn--gold btn--sm" target="_blank" rel="noopener noreferrer"><?= t('contact.info.directions') ?></a>
            </div>

            <div class="info-card__block">
                <h2 class="info-card__title"><?= t('contact.info.phone') ?></h2>
                <a class="info-card__phone" href="tel:<?= e($phoneLink) ?>"><?= e(RESTAURANT_PHONE) ?></a>
            </div>

            <div class="info-card__block">
                <h2 class="info-card__title"><?= t('contact.info.email') ?></h2>
                <a href="mailto:<?= e(RESTAURANT_EMAIL) ?>"><?= e(RESTAURANT_EMAIL) ?></a>
            </div>

            <div class="info-card__block">
                <h2 class="info-card__title"><?= t('footer.hours') ?></h2>
                <dl class="hours-list">
<?php foreach (opening_hours_display() as [$labelKey, $times]): ?>
                    <div>
                        <dt><?= t($labelKey) ?></dt>
                        <dd><?= e($times) ?></dd>
                    </div>
<?php endforeach; ?>
                </dl>
            </div>

        </aside>

    </div>
</section>

<!-- =====================================================
     MAP
     ===================================================== -->
<section class="section section--cream map-section" style="padding-top: 0;">
    <div class="container">
        <div class="map-embed reveal">
            <iframe src="<?= e($mapUrl) ?>"
                    title="<?= t('contact.map.title') ?>"
                    loading="lazy"
                    referrerpolicy="no-referrer-when-downgrade"
                    allowfullscreen></iframe>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>