<?php
/**
 * Bella Tavola - Configuration
 * File: includes/config.php
 *
 * Settings that differ per server (database, domain, SMTP) can be overridden
 * in includes/config.local.php, which is never uploaded to GitHub.
 */

declare(strict_types=1);

/* -----------------------------------------------------
 * Local overrides (loaded first, so they win)
 * ----------------------------------------------------- */
$localConfig = __DIR__ . '/config.local.php';

if (is_file($localConfig)) {
    require $localConfig;
}
unset($localConfig);

/* -----------------------------------------------------
 * Environment: 'development' shows errors on screen,
 * 'production' hides them and logs them instead.
 * ----------------------------------------------------- */
defined('APP_ENV') || define('APP_ENV', 'development');

error_reporting(E_ALL);
if (APP_ENV === 'development') {
    ini_set('display_errors', '1');
} else {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
}

/* -----------------------------------------------------
 * Site information
 * ----------------------------------------------------- */
define('SITE_NAME', 'Bella Tavola');
define('SITE_TAGLINE_EN', 'Authentic Italian Cuisine');
define('SITE_TAGLINE_IT', 'Autentica Cucina Italiana');

// Folder name inside htdocs (leading slash, no trailing slash).
// On a real domain root this is '' (set it in config.local.php).
defined('BASE_URL') || define('BASE_URL', '/bella-tavola');

// Absolute path on disk to the project root
define('ROOT_PATH', dirname(__DIR__));

// Restaurant contact details (footer, contact page, emails)
defined('RESTAURANT_PHONE')   || define('RESTAURANT_PHONE', '+39 06 1234 5678');
defined('RESTAURANT_EMAIL')   || define('RESTAURANT_EMAIL', 'info@bellatavola.test');
defined('RESTAURANT_ADDRESS') || define('RESTAURANT_ADDRESS', 'Via Roma 12, 00184 Roma, Italia');

/* -----------------------------------------------------
 * Timezone (affects reservation dates and times)
 * ----------------------------------------------------- */
define('TIMEZONE', 'Europe/Rome');
date_default_timezone_set(TIMEZONE);

/* -----------------------------------------------------
 * Currency
 * ----------------------------------------------------- */
defined('CURRENCY_SYMBOL') || define('CURRENCY_SYMBOL', '$');

/* -----------------------------------------------------
 * Public address of the site (links inside emails)
 * No trailing slash. Example: https://www.yourdomain.com
 * ----------------------------------------------------- */
defined('SITE_URL') || define('SITE_URL', 'http://localhost');

/* -----------------------------------------------------
 * Email
 * MAIL_DRIVER:  'log'  = save each email as a file in storage/mail/ (testing)
 *               'smtp' = really send through an SMTP server (needs PHPMailer)
 *               'off'  = send nothing
 * ----------------------------------------------------- */
defined('MAIL_DRIVER')     || define('MAIL_DRIVER', 'log');
defined('MAIL_FROM_EMAIL') || define('MAIL_FROM_EMAIL', 'no-reply@bellatavola.test');
defined('MAIL_FROM_NAME')  || define('MAIL_FROM_NAME', SITE_NAME);
defined('MAIL_NOTIFY_TO')  || define('MAIL_NOTIFY_TO', RESTAURANT_EMAIL);
define('MAIL_LOG_DIR', ROOT_PATH . '/storage/mail/');

// SMTP settings (only used when MAIL_DRIVER is 'smtp')
defined('SMTP_HOST')   || define('SMTP_HOST', 'localhost');
defined('SMTP_PORT')   || define('SMTP_PORT', 1025);
defined('SMTP_USER')   || define('SMTP_USER', '');
defined('SMTP_PASS')   || define('SMTP_PASS', '');
defined('SMTP_SECURE') || define('SMTP_SECURE', '');   // 'tls' (port 587), 'ssl' (port 465), or ''

/* -----------------------------------------------------
 * Database (XAMPP defaults: user "root", empty password)
 * ----------------------------------------------------- */
defined('DB_HOST') || define('DB_HOST', 'localhost');
defined('DB_NAME') || define('DB_NAME', 'bella_tavola');
defined('DB_USER') || define('DB_USER', 'root');
defined('DB_PASS') || define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

/* -----------------------------------------------------
 * Languages
 * ----------------------------------------------------- */
define('SUPPORTED_LANGS', ['en', 'it']);
define('DEFAULT_LANG', 'en');

/* -----------------------------------------------------
 * Opening hours (single source of truth: used by the footer,
 * the reservations page and the booking time slots)
 * Each row: [label key, ISO weekdays (1 = Mon ... 7 = Sun), opens, closes]
 * A weekday that appears in no row is treated as closed.
 * Note: closing times after midnight are not supported.
 * ----------------------------------------------------- */
defined('OPENING_HOURS') || define('OPENING_HOURS', [
    ['hours.mon_thu', [1, 2, 3, 4], '12:00', '22:30'],
    ['hours.fri_sat', [5, 6],       '12:00', '23:30'],
    ['hours.sun',     [7],          '12:00', '22:00'],
]);

/* -----------------------------------------------------
 * Reservations
 * ----------------------------------------------------- */
define('MAX_GUESTS_PER_BOOKING', 12);             // largest party allowed online
define('MAX_GUESTS_PER_SLOT', 40);                // total seats available per time slot
define('RESERVATION_SLOT_MINUTES', 30);           // a time option every 30 minutes
define('RESERVATION_LAST_SEATING_MINUTES', 90);   // last table starts this long before closing
define('RESERVATION_MIN_NOTICE_MINUTES', 60);     // no bookings for the next hour
define('RESERVATION_MAX_DAYS_AHEAD', 60);         // how far ahead guests can book
define('RESERVATION_MAX_PER_SESSION', 5);         // submissions allowed per 15 minutes

/* -----------------------------------------------------
 * File uploads (admin dish images)
 * ----------------------------------------------------- */
define('UPLOAD_DIR', ROOT_PATH . '/uploads/menu/');
define('UPLOAD_URL', BASE_URL . '/uploads/menu/');
define('MAX_UPLOAD_SIZE', 2 * 1024 * 1024);   // 2 MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/webp']);

/* -----------------------------------------------------
 * Secure session setup
 * ----------------------------------------------------- */
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_name('bella_tavola_session');
    session_set_cookie_params([
        'lifetime' => 0,                       // until browser closes
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']),
        'httponly' => true,                    // JS cannot read the cookie
        'samesite' => 'Lax',                   // basic CSRF protection
    ]);
    session_start();
}