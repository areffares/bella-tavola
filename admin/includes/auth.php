<?php
/**
 * Bella Tavola - Admin authentication
 * File: admin/includes/auth.php
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/db.php';

const ADMIN_IDLE_TIMEOUT = 1800;   // log out after 30 minutes of inactivity
const LOGIN_MAX_ATTEMPTS = 5;      // failed attempts allowed ...
const LOGIN_LOCK_MINUTES = 15;     // ... within this many minutes

// Checked when the username does not exist, so a wrong username takes as long
// to reject as a wrong password (prevents guessing which usernames exist).
const LOGIN_DUMMY_HASH = '$2y$10$2KprBLLY1O6uF4yUNZd.wOpDiR2rKaBMD5U3xs81FTVFW3I2jHq7q';

/* =====================================================
 * HEADERS
 * ===================================================== */
function send_admin_headers(): void
{
    send_security_headers();

    if (!headers_sent()) {
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('X-Robots-Tag: noindex, nofollow');
    }
}

function client_ip(): string
{
    // REMOTE_ADDR only: headers like X-Forwarded-For can be faked by attackers
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 0, 45);
}

/* =====================================================
 * BRUTE-FORCE PROTECTION (stored in the database)
 * ===================================================== */
function login_is_locked(PDO $pdo): bool
{
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM login_attempts
          WHERE ip = ?
            AND attempted_at > (NOW() - INTERVAL ' . (int) LOGIN_LOCK_MINUTES . ' MINUTE)'
    );
    $stmt->execute([client_ip()]);

    return (int) $stmt->fetchColumn() >= LOGIN_MAX_ATTEMPTS;
}

function record_failed_login(PDO $pdo, string $username): void
{
    $stmt = $pdo->prepare('INSERT INTO login_attempts (ip, username) VALUES (?, ?)');
    $stmt->execute([client_ip(), mb_substr($username, 0, 50)]);

    // Housekeeping: remove records older than a day
    $pdo->exec('DELETE FROM login_attempts WHERE attempted_at < (NOW() - INTERVAL 1 DAY)');
}

function clear_failed_logins(PDO $pdo): void
{
    $stmt = $pdo->prepare('DELETE FROM login_attempts WHERE ip = ?');
    $stmt->execute([client_ip()]);
}

/* =====================================================
 * LOGIN
 * Returns ['ok' => true] or ['ok' => false, 'error' => 'message']
 * ===================================================== */
function admin_login(string $username, string $password): array
{
    $pdo = db();

    if (login_is_locked($pdo)) {
        return [
            'ok'    => false,
            'error' => 'Too many failed attempts. Please try again in about '
                     . LOGIN_LOCK_MINUTES . ' minutes.',
        ];
    }

    $stmt = $pdo->prepare('SELECT id, username, password_hash FROM admins WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    $hash  = $user['password_hash'] ?? LOGIN_DUMMY_HASH;
    $valid = password_verify($password, $hash) && $user !== false;

    if (!$valid) {
        record_failed_login($pdo, $username);
        return ['ok' => false, 'error' => 'Incorrect username or password.'];
    }

    // Success
    clear_failed_logins($pdo);

    // New session ID after login: prevents session fixation
    session_regenerate_id(true);
    unset($_SESSION['csrf_token']);

    $_SESSION['admin'] = [
        'id'            => (int) $user['id'],
        'last_activity' => time(),
    ];

    $pdo->prepare('UPDATE admins SET last_login = NOW() WHERE id = ?')->execute([$user['id']]);

    // Upgrade the stored hash if PHP's recommended algorithm or cost has changed
    if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
        $pdo->prepare('UPDATE admins SET password_hash = ? WHERE id = ?')
            ->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
    }

    return ['ok' => true];
}

/* =====================================================
 * SESSION CHECK
 * Returns the logged-in admin (id, username, email) or null.
 * ===================================================== */
function admin_check(): ?array
{
    static $admin = false;

    if ($admin !== false) {
        return $admin;
    }

    $admin   = null;
    $session = $_SESSION['admin'] ?? null;

    if (!is_array($session) || empty($session['id'])) {
        return null;
    }

    // Idle timeout
    if (time() - (int) ($session['last_activity'] ?? 0) > ADMIN_IDLE_TIMEOUT) {
        unset($_SESSION['admin']);
        return null;
    }

    // The admin must still exist in the database
    $stmt = db()->prepare('SELECT id, username, email FROM admins WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $session['id']]);
    $row = $stmt->fetch();

    if ($row === false) {
        unset($_SESSION['admin']);
        return null;
    }

    $_SESSION['admin']['last_activity'] = time();
    $admin = $row;

    return $admin;
}

/** Put this at the top of every protected page. */
function require_admin(): array
{
    send_admin_headers();

    $hadSession = !empty($_SESSION['admin']);
    $admin      = admin_check();

    if ($admin === null) {
        redirect('admin/login.php' . ($hadSession ? '?expired=1' : ''));
    }
    return $admin;
}

/* =====================================================
 * LOGOUT
 * ===================================================== */
function admin_logout(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 42000,
            'path'     => $p['path'],
            'domain'   => $p['domain'],
            'secure'   => $p['secure'],
            'httponly' => $p['httponly'],
            'samesite' => $p['samesite'] ?: 'Lax',
        ]);
    }

    session_destroy();
}

/* =====================================================
 * SIDEBAR BADGES
 * ===================================================== */
function admin_badges(): array
{
    $pdo = db();

    $pending = $pdo->prepare(
        "SELECT COUNT(*) FROM reservations WHERE status = 'pending' AND reservation_date >= ?"
    );
    $pending->execute([date('Y-m-d')]);

    $unread = $pdo->query('SELECT COUNT(*) FROM contact_messages WHERE is_read = 0');

    return [
        'pending' => (int) $pending->fetchColumn(),
        'unread'  => (int) $unread->fetchColumn(),
    ];
}