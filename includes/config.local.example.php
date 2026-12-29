<?php
/**
 * Bella Tavola - Server-specific settings (TEMPLATE)
 * File: includes/config.local.example.php
 *
 * On the live server: copy this file to  config.local.php  and fill in the real values.
 * config.local.php must never be uploaded to GitHub.
 */

define('APP_ENV', 'production');

// '' when the site is at the root of the domain, '/subfolder' otherwise
define('BASE_URL', '');

// The public address, with https and no trailing slash
define('SITE_URL', 'https://www.example.com');

// Database (create these in your hosting control panel)
define('DB_HOST', 'localhost');
define('DB_NAME', 'account_bella');
define('DB_USER', 'account_bella');
define('DB_PASS', 'put-a-long-random-password-here');

// The restaurant's real details
define('RESTAURANT_PHONE', '+39 06 1234 5678');
define('RESTAURANT_EMAIL', 'info@example.com');
define('RESTAURANT_ADDRESS', 'Via Roma 12, 00184 Roma, Italia');

// Email (see Step 17). Use a mailbox on the restaurant's own domain.
define('MAIL_DRIVER', 'smtp');
define('MAIL_FROM_EMAIL', 'no-reply@example.com');
define('MAIL_NOTIFY_TO', 'info@example.com');
define('SMTP_HOST', 'mail.example.com');
define('SMTP_PORT', 465);
define('SMTP_USER', 'no-reply@example.com');
define('SMTP_PASS', 'the-mailbox-password');
define('SMTP_SECURE', 'ssl');   // 'ssl' with port 465, or 'tls' with port 587