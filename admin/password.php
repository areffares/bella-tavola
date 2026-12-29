<?php
/**
 * Bella Tavola - Admin: change password
 * File: admin/password.php
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

const PASSWORD_MIN_LENGTH = 10;
const PASSWORD_MAX_LENGTH = 200;

$admin = require_admin();
$pdo   = db();

$errors = [];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {

    $str = static fn(string $key): string =>
        (isset($_POST[$key]) && is_string($_POST[$key])) ? $_POST[$key] : '';   // passwords are never trimmed

    $current = $str('current_password');
    $new     = $str('new_password');
    $confirm = $str('confirm_password');

    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $errors['form'] = 'Your session expired. Please try again.';

    } elseif (login_is_locked($pdo)) {
        // Same lockout as the login page: stops password guessing from a stolen session
        $errors['form'] = 'Too many failed attempts. Please try again in about ' . LOGIN_LOCK_MINUTES . ' minutes.';

    } else {
        $stmt = $pdo->prepare('SELECT password_hash FROM admins WHERE id = ?');
        $stmt->execute([(int) $admin['id']]);
        $hash = (string) $stmt->fetchColumn();

        if ($current === '' || !password_verify($current, $hash)) {
            record_failed_login($pdo, (string) $admin['username']);
            $errors['current_password'] = 'Your current password is not correct.';
        }

        $newLength = mb_strlen($new);

        if ($newLength < PASSWORD_MIN_LENGTH) {
            $errors['new_password'] = 'The new password must be at least ' . PASSWORD_MIN_LENGTH . ' characters long.';
        } elseif ($newLength > PASSWORD_MAX_LENGTH) {
            $errors['new_password'] = 'The new password is too long.';
        } elseif ($new === $current) {
            $errors['new_password'] = 'The new password must be different from the current one.';
        } elseif (stripos($new, (string) $admin['username']) !== false) {
            $errors['new_password'] = 'The new password must not contain your username.';
        } elseif (count(array_unique(mb_str_split($new))) < 5) {
            $errors['new_password'] = 'Please use a password with more variety of characters.';
        }

        if (!isset($errors['new_password']) && $new !== $confirm) {
            $errors['confirm_password'] = 'The two new passwords do not match.';
        }

        if (!$errors) {
            $pdo->prepare('UPDATE admins SET password_hash = ? WHERE id = ?')
                ->execute([password_hash($new, PASSWORD_DEFAULT), (int) $admin['id']]);

            session_regenerate_id(true);   // fresh session ID after a security change
            clear_failed_logins($pdo);

            set_flash('success', 'Your password was changed.');
            redirect('admin/dashboard.php');
        }
    }
}

$invalid = static fn(string $key): string => isset($errors[$key]) ? ' is-invalid' : '';
$err     = static fn(string $key): string => isset($errors[$key])
    ? '<span class="form-error is-visible">' . e($errors[$key]) . '</span>'
    : '';

$adminTitle = 'Change password';
$adminPage  = 'password';

require_once __DIR__ . '/includes/admin-header.php';
?>

<section class="panel form-panel" style="max-width: 560px;">
    <div class="panel__body">

<?php if (!empty($errors['form'])): ?>
        <div class="alert alert--error" role="alert"><?= e($errors['form']) ?></div>
<?php elseif ($errors): ?>
        <div class="alert alert--error" role="alert">Please correct the errors below.</div>
<?php endif; ?>

        <form action="<?= e(url('admin/password.php')) ?>" method="post" novalidate>
            <?= csrf_field() ?>

            <div class="form-group">
                <label class="form-label" for="current_password">Current password</label>
                <input class="form-control<?= $invalid('current_password') ?>" type="password" id="current_password"
                       name="current_password" required maxlength="<?= PASSWORD_MAX_LENGTH ?>" autocomplete="current-password">
                <?= $err('current_password') ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="new_password">New password</label>
                <input class="form-control<?= $invalid('new_password') ?>" type="password" id="new_password"
                       name="new_password" required minlength="<?= PASSWORD_MIN_LENGTH ?>" maxlength="<?= PASSWORD_MAX_LENGTH ?>"
                       autocomplete="new-password" aria-describedby="password-hint">
                <p class="form-hint" id="password-hint">At least <?= PASSWORD_MIN_LENGTH ?> characters. A few random words, or a mix of letters, numbers and symbols, works well.</p>
                <?= $err('new_password') ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="confirm_password">Repeat the new password</label>
                <input class="form-control<?= $invalid('confirm_password') ?>" type="password" id="confirm_password"
                       name="confirm_password" required maxlength="<?= PASSWORD_MAX_LENGTH ?>" autocomplete="new-password">
                <?= $err('confirm_password') ?>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn--primary">Change password</button>
                <a class="btn btn--outline" href="<?= e(url('admin/dashboard.php')) ?>">Cancel</a>
            </div>
        </form>

    </div>
</section>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>