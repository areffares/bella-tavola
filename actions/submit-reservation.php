<?php
/**
 * Bella Tavola - Reservation form handler
 * File: actions/submit-reservation.php
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/reservations.php';
require_once dirname(__DIR__) . '/includes/mail-templates.php';

send_security_headers();

/* Only accept form submissions */
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    redirect('reservations.php');
}

/* 1. CSRF check */
if (!csrf_verify($_POST['csrf_token'] ?? null)) {
    set_errors(['form' => 'res.err.csrf']);
    set_old($_POST);
    redirect('reservations.php#book');
}

/* 2. Spam trap: real visitors never see or fill this hidden field */
if (!empty($_POST['company_url_confirm'])) {
    redirect('reservations.php');
}

/* 3. Validate everything on the server */
[$data, $errors] = validate_reservation($_POST);

if ($errors) {
    set_errors($errors);
    set_old($_POST);
    redirect('reservations.php#book');
}

/* 4. Rate limit */
if (reservation_rate_limited()) {
    set_errors(['form' => 'res.err.rate']);
    set_old($_POST);
    redirect('reservations.php#book');
}
reservation_record_attempt();

/* 5. Save (checks capacity and duplicates inside a transaction) */
try {
    $result = save_reservation(db(), $data);
} catch (Throwable $e) {
    error_log('Reservation could not be saved: ' . $e->getMessage());
    set_errors(['form' => 'res.err.generic']);
    set_old($_POST);
    redirect('reservations.php#book');
}

if (!$result['ok']) {
    set_errors([$result['field'] => $result['error']]);
    set_old($_POST);
    redirect('reservations.php#book');
}

/* 6. Success: remember the details for the confirmation card, then redirect */
$_SESSION['reservation_success'] = [
    'name'      => $data['name'],
    'date'      => $data['date'],
    'time'      => $data['time'],
    'guests'    => $data['guests'],
    'reference' => reservation_reference($result['id']),
];

/* 7. Tell the restaurant (a mail problem never affects the booking) */
mail_notify_new_reservation($result['id'], $data);

redirect('reservations.php#book');