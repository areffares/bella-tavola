<?php
/**
 * Bella Tavola - Admin login
 * File: admin/login.php
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

send_admin_headers();

/* Already logged in? Go straight to the dashboard */
if (admin_check() !== null) {
    redirect('admin/dashboard.php');
}

/* ---------- Form submission ---------- */
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {

    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        set_flash('error', 'Your session expired. Please try again.');
        redirect('admin/login.php');
    }

    $username = is_string($_POST['username'] ?? null) ? clean_text($_POST['username']) : '';
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';   // never trim passwords

    if ($username === '' || $password === '' || mb_strlen($username) > 50 || strlen($password) > 200) {
        set_flash('error', 'Please enter your username and password.');
        set_old(['username' => $username]);
        redirect('admin/login.php');
    }

    $result = admin_login($username, $password);

    if ($result['ok']) {
        redirect('admin/dashboard.php');
    }

    set_flash('error', $result['error']);
    set_old(['username' => $username]);
    redirect('admin/login.php');
}

/* ---------- Messages ---------- */
$flash = get_flash();

if ($flash === null && isset($_GET['expired'])) {
    $flash = ['type' => 'info', 'message' => 'Your session expired because of inactivity. Please sign in again.'];
} elseif ($flash === null && isset($_GET['logged_out'])) {
    $flash = ['type' => 'success', 'message' => 'You have been signed out.'];
}

$alertClass = ['success' => 'alert--success', 'error' => 'alert--error', 'info' => 'alert--info'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Admin Login | <?= e(SITE_NAME) ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lato:wght@400;700&family=Playfair+Display:ital,wght@0,600;1,600&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="<?= e(asset('css/variables.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/base.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/components.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
</head>
<body class="admin">

<main class="login-page">
    <div class="login-card">

        <span class="login-card__logo">Bella <span>Tavola</span></span>
        <p class="login-card__sub">Admin Panel</p>

<?php if ($flash): ?>
        <div class="alert <?= e($alertClass[$flash['type']] ?? 'alert--info') ?>" role="alert"><?= e($flash['message']) ?></div>
<?php endif; ?>

        <form action="<?= e(url('admin/login.php')) ?>" method="post" autocomplete="on">
            <?= csrf_field() ?>

            <div class="form-group">
                <label class="form-label" for="username">Username</label>
                <input class="form-control" type="text" id="username" name="username"
                       value="<?= e(old('username')) ?>" required maxlength="50"
                       autocomplete="username" autofocus>
            </div>

            <div class="form-group">
                <label class="form-label" for="password">Password</label>
                <input class="form-control" type="password" id="password" name="password"
                       required maxlength="200" autocomplete="current-password">
            </div>

            <button type="submit" class="btn btn--primary btn--block">Sign In</button>
        </form>

        <p class="login-card__back"><a href="<?= e(url('')) ?>">&larr; Back to website</a></p>

    </div>
</main>

</body>
</html>