<?php
/**
 * Bella Tavola - Helper functions
 * File: includes/functions.php
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';

/* =====================================================
 * OUTPUT ESCAPING (protects against XSS)
 * Always wrap database/user text with e() before echoing.
 * ===================================================== */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/* =====================================================
 * URLS AND ASSETS
 * ===================================================== */

/** Build a site URL:  url('menu.php')  ->  /bella-tavola/menu.php */
function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

/**
 * Build an asset URL with a version number so browsers reload
 * the file whenever it changes:  asset('css/base.css')
 */
function asset(string $path): string
{
    $path = ltrim($path, '/');
    $file = ROOT_PATH . '/assets/' . $path;
    $url  = BASE_URL . '/assets/' . $path;

    if (is_file($file)) {
        $url .= '?v=' . filemtime($file);
    }
    return $url;
}

/** Redirect to a page inside the site and stop the script. */
function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

/** Returns 'is-active' if $file is the page being viewed (for navigation). */
function nav_active(string $file): string
{
    return basename($_SERVER['SCRIPT_NAME'] ?? '') === $file ? 'is-active' : '';
}

/* =====================================================
 * LANGUAGE (English / Italian)
 * ===================================================== */

/**
 * Detects the language once per request.
 * Priority: ?lang=xx  >  session  >  cookie  >  browser  >  default
 */
function current_lang(): string
{
    static $lang = null;
    if ($lang !== null) {
        return $lang;
    }

    $candidate = null;

    if (isset($_GET['lang']) && is_string($_GET['lang'])
        && in_array($_GET['lang'], SUPPORTED_LANGS, true)) {

        $candidate = $_GET['lang'];

        if (!headers_sent()) {
            setcookie('bt_lang', $candidate, [
                'expires'  => time() + 60 * 60 * 24 * 365,
                'path'     => '/',
                'secure'   => !empty($_SERVER['HTTPS']),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
    } elseif (isset($_SESSION['lang']) && in_array($_SESSION['lang'], SUPPORTED_LANGS, true)) {
        $candidate = $_SESSION['lang'];
    } elseif (isset($_COOKIE['bt_lang']) && in_array($_COOKIE['bt_lang'], SUPPORTED_LANGS, true)) {
        $candidate = $_COOKIE['bt_lang'];
    } else {
        $browser = strtolower(substr($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '', 0, 2));
        if (in_array($browser, SUPPORTED_LANGS, true)) {
            $candidate = $browser;
        }
    }

    $lang = $candidate ?? DEFAULT_LANG;
    $_SESSION['lang'] = $lang;

    return $lang;
}

/** Loads the translation file (falls back to English for missing keys). */
function lang_strings(): array
{
    static $strings = null;
    if ($strings !== null) {
        return $strings;
    }

    $english = require ROOT_PATH . '/includes/lang/en.php';

    if (current_lang() !== 'en') {
        $current = require ROOT_PATH . '/includes/lang/' . current_lang() . '.php';
        $strings = array_merge($english, $current);
    } else {
        $strings = $english;
    }

    return $strings;
}

/**
 * Translate a key and escape it for safe HTML output.
 *   t('nav.home')
 *   t('common.rating', ['rating' => 5])
 */
function t(string $key, array $replace = []): string
{
    return e(t_raw($key, $replace));
}

/** Same as t() but NOT escaped. Use only for trusted text. */
function t_raw(string $key, array $replace = []): string
{
    $text = lang_strings()[$key] ?? $key;   // missing key shows the key itself

    foreach ($replace as $name => $value) {
        $text = str_replace('{' . $name . '}', (string) $value, $text);
    }
    return $text;
}

/**
 * Pick the right language column from a database row.
 *   loc($dish, 'name')  ->  $dish['name_it'] or $dish['name_en']
 * Falls back to English if the Italian text is empty. Result is NOT escaped.
 */
function loc(array $row, string $field): string
{
    $value = $row[$field . '_' . current_lang()] ?? '';

    if ($value === '' || $value === null) {
        $value = $row[$field . '_en'] ?? '';
    }
    return (string) $value;
}

/** URL of the current page with a different language:  lang_url('it') */
function lang_url(string $lang): string
{
    $parts = parse_url($_SERVER['REQUEST_URI'] ?? '/');
    $path  = $parts['path'] ?? '/';

    $query = [];
    if (!empty($parts['query'])) {
        parse_str($parts['query'], $query);
    }
    $query['lang'] = $lang;

    return $path . '?' . http_build_query($query);
}

/* =====================================================
 * FORMATTING
 * ===================================================== */

/**
 * English: $12.00
 * Italian: $12.00 as well, or 12,00 $ if you prefer the Italian style
 *          (change ITALIAN_PRICE_STYLE below)
 */
function format_price($amount): string
{
    $number = (float) $amount;

    // Set to true to show Italian visitors prices like "12,00 $"
    $italianPriceStyle = true;

    if (current_lang() === 'it' && $italianPriceStyle) {
        return number_format($number, 2, ',', '.') . ' ' . CURRENCY_SYMBOL;
    }
    return CURRENCY_SYMBOL . number_format($number, 2, '.', ',');
}

/** Returns the URL of a dish image, or a placeholder if it is missing. */
function menu_image_url(?string $filename): string
{
    if (!empty($filename)) {
        $safe = basename($filename);   // blocks ../ tricks

        if (is_file(ROOT_PATH . '/assets/images/menu/' . $safe)) {
            return asset('images/menu/' . $safe);
        }
        if (is_file(UPLOAD_DIR . $safe)) {
            return UPLOAD_URL . $safe;
        }
    }
    return asset('images/placeholder.svg');
}
/** True if an image file exists inside assets/images/  (e.g. 'hero/hero-home.jpg') */
function has_image(string $relativePath): bool
{
    return is_file(ROOT_PATH . '/assets/images/' . ltrim($relativePath, '/'));
}

/** URL of an image inside assets/images/, or the placeholder if the file is missing. */
function image_url(string $relativePath): string
{
    $relativePath = ltrim($relativePath, '/');

    if (has_image($relativePath)) {
        return asset('images/' . $relativePath);
    }
    return asset('images/placeholder.svg');
}

/* =====================================================
 * CSRF PROTECTION
 * Put <?= csrf_field() ?> inside every POST form, and call
 * csrf_verify($_POST['csrf_token'] ?? null) when processing it.
 * ===================================================== */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_verify($token): bool
{
    return is_string($token)
        && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

/* =====================================================
 * FLASH MESSAGES (one-time messages after a redirect)
 *   set_flash('success', 'Saved!');   ...redirect...
 *   $flash = get_flash();             // ['type' => ..., 'message' => ...]
 * ===================================================== */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

/* =====================================================
 * STICKY FORM VALUES (keep what the user typed after an error)
 *   set_old($_POST);  ...redirect...
 *   <input value="<?= e(old('name')) ?>">
 * ===================================================== */
function set_old(array $data): void
{
    unset($data['csrf_token']);
    $_SESSION['old'] = $data;
}

function old(string $key, string $default = ''): string
{
    static $data = null;

    if ($data === null) {
        $data = $_SESSION['old'] ?? [];
        unset($_SESSION['old']);
    }
    return isset($data[$key]) && is_scalar($data[$key]) ? (string) $data[$key] : $default;
}

/* =====================================================
 * FORM ERRORS
 * The server stores translation KEYS, so the message is shown in
 * the visitor's current language.
 *   set_errors(['email' => 'res.err.email']);  ...redirect...
 *   field_error('email')  ->  translated, NOT escaped (wrap with e())
 * ===================================================== */
function set_errors(array $errors): void
{
    $_SESSION['form_errors'] = $errors;
}

function form_errors(): array
{
    static $errors = null;

    if ($errors === null) {
        $errors = $_SESSION['form_errors'] ?? [];
        unset($_SESSION['form_errors']);
    }
    return $errors;
}

function field_error(string $field): string
{
    $key = form_errors()[$field] ?? '';

    if ($key === '') {
        return '';
    }
    return t_raw($key, [
        'max'  => MAX_GUESTS_PER_BOOKING,
        'days' => RESERVATION_MAX_DAYS_AHEAD,
    ]);
}

/* =====================================================
 * OPENING HOURS (for display)
 * Returns rows like: [['hours.mon_thu', '12:00 – 22:30'], ...]
 * ===================================================== */
function opening_hours_display(): array
{
    return array_map(
        static fn(array $row): array => [$row[0], $row[2] . ' – ' . $row[3]],
        OPENING_HOURS
    );
}

/* =====================================================
 * INPUT CLEANING AND VALIDATION
 * ===================================================== */

/** Single-line text: trims and collapses repeated spaces. */
function clean_text($value): string
{
    $value = trim((string) $value);
    return preg_replace('/\s+/u', ' ', $value) ?? '';
}

/** Multi-line text (messages, notes): trims but keeps line breaks. */
function clean_multiline($value): string
{
    $value = str_replace(["\r\n", "\r"], "\n", trim((string) $value));
    return preg_replace("/\n{3,}/", "\n\n", $value) ?? '';
}

function is_valid_email(string $email): bool
{
    return mb_strlen($email) <= 120
        && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function is_valid_phone(string $phone): bool
{
    return (bool) preg_match('/^[0-9+\-\s()]{7,25}$/', $phone);
}

/** Checks a YYYY-MM-DD string is a real calendar date. */
function is_valid_date(string $date): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d !== false && $d->format('Y-m-d') === $date;
}

/** Checks an HH:MM string is a real time. */
function is_valid_time(string $time): bool
{
    $t = DateTime::createFromFormat('H:i', $time);
    return $t !== false && $t->format('H:i') === $time;
}

/* =====================================================
 * SECURITY HEADERS (call once, before any output)
 * ===================================================== */
function send_security_headers(): void
{
    if (headers_sent()) {
        return;
    }
    header_remove('X-Powered-By');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
}

/* -----------------------------------------------------
 * Initialise language now, before any HTML is sent,
 * so the language cookie can be set.
 * ----------------------------------------------------- */
current_lang();