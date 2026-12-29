<?php
/**
 * Bella Tavola - Admin logout
 * File: admin/logout.php
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

send_admin_headers();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && csrf_verify($_POST['csrf_token'] ?? null)) {
    admin_logout();
    redirect('admin/login.php?logged_out=1');
}

redirect('admin/dashboard.php');