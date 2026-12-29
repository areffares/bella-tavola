<?php
/**
 * Bella Tavola - Contact form handler
 * File: actions/submit-contact.php
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/contact.php';
require_once dirname(__DIR__) . '/includes/mail-templates.php';

send_security_headers();

/* Only accept form submissions */
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    redirect('contact.php');
}

/* 1. CSRF check */
if (!csrf_verify($_POST['csrf_token'] ?? null)) {
    set_errors(['form' => 'contact.err.csrf']);
    set_old($_POST);
    redirect('contact.php#message-form');
}

/* 2. Spam trap: real visitors never see or fill this hidden field */
if (!empty($_POST['company_url_confirm'])) {
    redirect('contact.php');
}

/* 3. Validate everything on the server */
[$data, $errors] = validate_contact($_POST);

if ($errors) {
    set_errors($errors);
    set_old($_POST);
    redirect('contact.php#message-form');
}

/* 4. Rate limit */
if (contact_rate_limited()) {
    set_errors(['form' => 'contact.err.rate']);
    set_old($_POST);
    redirect('contact.php#message-form');
}
contact_record_attempt();

/* 5. Save */
try {
    save_contact_message(db(), $data);
} catch (Throwable $e) {
    error_log('Contact message could not be saved: ' . $e->getMessage());
    set_errors(['form' => 'contact.err.generic']);
    set_old($_POST);
    redirect('contact.php#message-form');
}
/* Tell the restaurant (a mail problem never affects the saved message) */
mail_notify_new_message($data);

/* 6. Success */
$_SESSION['contact_success'] = ['name' => $data['name']];

redirect('contact.php#message-form');