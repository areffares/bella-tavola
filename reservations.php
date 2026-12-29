<?php
/**
 * Bella Tavola - Reservations page
 * File: reservations.php
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/reservations.php';

/* ---------- One-time data left by the form handler ---------- */
$success = $_SESSION['reservation_success'] ?? null;
unset($_SESSION['reservation_success']);

$errors = form_errors();

/* ---------- Booking settings for the form and for JavaScript ---------- */
[$minDate, $maxDate] = reservation_date_bounds();

$now        = new DateTimeImmutable('now');
$nowMinutes = (int) $now->format('G') * 60 + (int) $now->format('i');

$schedule = reservation_schedule();
$allSlots = reservation_all_slots();
$use12h   = current_lang() !== 'it';
$replace  = ['max' => MAX_GUESTS_PER_BOOKING, 'days' => RESERVATION_MAX_DAYS_AHEAD];

$oldTime   = old('time');
$oldGuests = old('guests', '2');

/* ---------- Small template helpers ---------- */
$invalid = static fn(string $field): string =>
    field_error($field) !== '' ? ' is-invalid' : '';

$ariaInvalid = static fn(string $field): string =>
    field_error($field) !== '' ? ' aria-invalid="true"' : '';

// Message under a field: the server's message if there is one, otherwise the default
$message = static function (string $field) use ($replace): string {
    $server = field_error($field);
    return $server !== '' ? $server : t_raw('res.err.' . $field, $replace);
};

$bannerStyle = has_image('hero/banner-reservations.jpg')
    ? "--banner-image: url('" . asset('images/hero/banner-reservations.jpg') . "');"
    : '';

$phoneLink = preg_replace('/[^0-9+]/', '', RESTAURANT_PHONE);

/* ---------- Page settings ---------- */
$pageTitle         = t_raw('meta.reservations.title');
$pageDescription   = t_raw('meta.reservations.description');
$headerTransparent = true;
$ogImage           = 'images/hero/banner-reservations.jpg';
$pageScripts       = ['validation.js'];

require_once __DIR__ . '/includes/header.php';
?>

<!-- =====================================================
     BANNER
     ===================================================== -->
<section class="page-banner" style="<?= e($bannerStyle) ?>">
    <div class="container">
        <span class="script text-gold" style="font-size: 2.2rem;"><?= t('home.hero.welcome') ?></span>
        <h1><?= t('res.banner.title') ?></h1>
        <span class="divider" aria-hidden="true"></span>
        <p class="page-banner__subtitle"><?= t('res.banner.subtitle') ?></p>
    </div>
</section>

<!-- =====================================================
     BOOKING
     ===================================================== -->
<section class="section section--cream" id="book">
    <div class="container booking">

        <div class="form-card<?= $success ? ' success-card' : '' ?>">

<?php if ($success): ?>

            <!-- ---------- Confirmation ---------- -->
            <div class="success-card__icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="20 6 9 17 4 12"/>
                </svg>
            </div>

            <h2 role="status"><?= t('res.success.title', ['name' => $success['name']]) ?></h2>
            <p><?= t('res.success.text') ?></p>

            <dl class="summary-list">
                <div>
                    <dt><?= t('res.success.reference') ?></dt>
                    <dd><?= e($success['reference']) ?></dd>
                </div>
                <div>
                    <dt><?= t('res.field.date') ?></dt>
                    <dd><?= e(format_long_date($success['date'])) ?></dd>
                </div>
                <div>
                    <dt><?= t('res.field.time') ?></dt>
                    <dd><?= e(format_time_display($success['time'])) ?></dd>
                </div>
                <div>
                    <dt><?= t('res.field.guests') ?></dt>
                    <dd><?= (int) $success['guests'] ?></dd>
                </div>
                <div>
                    <dt>Status</dt>
                    <dd><span class="status-pill"><?= t('res.success.status') ?></span></dd>
                </div>
            </dl>

            <div class="success-card__actions">
                <a href="<?= e(url('reservations.php')) ?>" class="btn btn--primary"><?= t('res.success.another') ?></a>
                <a href="<?= e(url('')) ?>" class="btn btn--outline"><?= t('res.success.home') ?></a>
            </div>

<?php else: ?>

            <!-- ---------- Form ---------- -->
            <div class="form-card__head">
                <h2><?= t('res.form.title') ?></h2>
                <p><?= t('res.form.intro') ?></p>
            </div>

<?php if (!empty($errors['form'])): ?>
            <div class="alert alert--error" role="alert"><?= t($errors['form']) ?></div>
<?php elseif ($errors): ?>
            <div class="alert alert--error" role="alert"><?= t('res.err.summary') ?></div>
<?php endif; ?>

            <p class="form-note"><?= t('res.form.required') ?></p>

            <form id="reservation-form"
                  action="<?= e(url('actions/submit-reservation.php')) ?>"
                  method="post" novalidate data-validate
                  data-schedule="<?= e(json_encode($schedule, JSON_THROW_ON_ERROR)) ?>"
                  data-today="<?= e($minDate) ?>"
                  data-now-minutes="<?= $nowMinutes ?>"
                  data-min-notice="<?= RESERVATION_MIN_NOTICE_MINUTES ?>"
                  data-clock="<?= $use12h ? '12' : '24' ?>">

                <?= csrf_field() ?>

                <!-- Spam trap: hidden from people, bots fill it in -->
                <div class="hp-field" aria-hidden="true">
                    <label>Leave this field empty
                        <input type="text" name="company_url_confirm" tabindex="-1" autocomplete="off">
                    </label>
                </div>

                <div class="form-group">
                    <label class="form-label" for="res-name"><?= t('res.field.name') ?> <span class="required" aria-hidden="true">*</span></label>
                    <input class="form-control<?= $invalid('name') ?>" type="text" id="res-name" name="name"
                           value="<?= e(old('name')) ?>" required minlength="2" maxlength="100"
                           autocomplete="name" data-error="<?= t('res.err.name') ?>"
                           aria-describedby="res-name-error"<?= $ariaInvalid('name') ?>>
                    <span class="form-error" id="res-name-error"><?= e($message('name')) ?></span>
                </div>

                <div class="form-row form-row--2">
                    <div class="form-group">
                        <label class="form-label" for="res-email"><?= t('res.field.email') ?> <span class="required" aria-hidden="true">*</span></label>
                        <input class="form-control<?= $invalid('email') ?>" type="email" id="res-email" name="email"
                               value="<?= e(old('email')) ?>" required maxlength="120"
                               autocomplete="email" data-check="email"
                               data-error="<?= t('res.err.email') ?>"
                               aria-describedby="res-email-error"<?= $ariaInvalid('email') ?>>
                        <span class="form-error" id="res-email-error"><?= e($message('email')) ?></span>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="res-phone"><?= t('res.field.phone') ?> <span class="required" aria-hidden="true">*</span></label>
                        <input class="form-control<?= $invalid('phone') ?>" type="tel" id="res-phone" name="phone"
                               value="<?= e(old('phone')) ?>" required maxlength="25"
                               autocomplete="tel" data-check="phone"
                               data-error="<?= t('res.err.phone') ?>"
                               aria-describedby="res-phone-error"<?= $ariaInvalid('phone') ?>>
                        <span class="form-error" id="res-phone-error"><?= e($message('phone')) ?></span>
                    </div>
                </div>

                <div class="form-row form-row--3">
                    <div class="form-group">
                        <label class="form-label" for="res-date"><?= t('res.field.date') ?> <span class="required" aria-hidden="true">*</span></label>
                        <input class="form-control<?= $invalid('date') ?>" type="date" id="res-date" name="date"
                               value="<?= e(old('date')) ?>" min="<?= e($minDate) ?>" max="<?= e($maxDate) ?>"
                               required data-check="date"
                               data-error="<?= t('res.err.date', $replace) ?>"
                               data-error-closed="<?= t('res.err.date_closed') ?>"
                               aria-describedby="res-date-error"<?= $ariaInvalid('date') ?>>
                        <span class="form-error" id="res-date-error"><?= e($message('date')) ?></span>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="res-time"><?= t('res.field.time') ?> <span class="required" aria-hidden="true">*</span></label>
                        <select class="form-control<?= $invalid('time') ?>" id="res-time" name="time" required
                                data-placeholder="<?= t('res.time.choose') ?>"
                                data-error="<?= t('res.err.time') ?>"
                                aria-describedby="res-time-error"<?= $ariaInvalid('time') ?>>
                            <option value=""><?= t('res.time.choose') ?></option>
<?php foreach ($allSlots as $slot): ?>
                            <option value="<?= e($slot) ?>"<?= $oldTime === $slot ? ' selected' : '' ?>><?= e(format_time_display($slot)) ?></option>
<?php endforeach; ?>
                        </select>
                        <span class="form-error" id="res-time-error"><?= e($message('time')) ?></span>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="res-guests"><?= t('res.field.guests') ?> <span class="required" aria-hidden="true">*</span></label>
                        <select class="form-control<?= $invalid('guests') ?>" id="res-guests" name="guests" required
                                data-error="<?= t('res.err.guests', $replace) ?>"
                                aria-describedby="res-guests-error"<?= $ariaInvalid('guests') ?>>
<?php for ($n = 1; $n <= MAX_GUESTS_PER_BOOKING; $n++): ?>
                            <option value="<?= $n ?>"<?= (string) $n === $oldGuests ? ' selected' : '' ?>><?= $n === 1 ? t('res.guests.one') : t('res.guests.many', ['n' => $n]) ?></option>
<?php endfor; ?>
                        </select>
                        <span class="form-error" id="res-guests-error"><?= e($message('guests')) ?></span>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="res-notes"><?= t('res.field.notes') ?></label>
                    <textarea class="form-control<?= $invalid('notes') ?>" id="res-notes" name="notes" maxlength="500"
                              placeholder="<?= t('res.placeholder.notes') ?>"
                              data-error="<?= t('res.err.notes') ?>"
                              aria-describedby="res-notes-error"<?= $ariaInvalid('notes') ?>><?= e(old('notes')) ?></textarea>
                    <span class="form-error" id="res-notes-error"><?= e($message('notes')) ?></span>
                </div>

                <button type="submit" class="btn btn--primary btn--lg btn--block"
                        data-loading-text="<?= t('res.sending') ?>"><?= t('res.submit') ?></button>
            </form>

<?php endif; ?>

        </div>

        <!-- ---------- Side information ---------- -->
        <aside class="info-card">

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

            <div class="info-card__block">
                <h2 class="info-card__title"><?= t('res.info.title') ?></h2>
                <ul class="info-list">
                    <li><?= t('res.info.large_party', $replace) ?></li>
                    <li><?= t('res.info.hold') ?></li>
                    <li><?= t('res.info.advance', $replace) ?></li>
                    <li><?= t('res.info.allergies') ?></li>
                </ul>
            </div>

            <div class="info-card__block">
                <h2 class="info-card__title"><?= t('res.info.call') ?></h2>
                <a class="info-card__phone" href="tel:<?= e($phoneLink) ?>"><?= e(RESTAURANT_PHONE) ?></a>
            </div>

        </aside>

    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>