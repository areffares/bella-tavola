<?php
/**
 * Bella Tavola - Email templates
 * File: includes/mail-templates.php
 */

declare(strict_types=1);

require_once __DIR__ . '/mail.php';
require_once __DIR__ . '/reservations.php';

/* =====================================================
 * TEXTS FOR GUESTS (guest emails use the language they booked in)
 * ===================================================== */
function mail_strings(string $lang): array
{
    $all = [
        'en' => [
            'confirmed.subject' => 'Your reservation at {site} is confirmed ({ref})',
            'confirmed.heading' => 'Your table is confirmed',
            'confirmed.intro'   => 'Dear {name}, we are delighted to confirm your reservation. We look forward to welcoming you!',
            'confirmed.outro'   => 'If your plans change, please call us on {phone} or reply to this email so we can free the table for another guest.',
            'confirmed.signoff' => 'Buon appetito!',

            'cancelled.subject' => 'Your reservation at {site} has been cancelled ({ref})',
            'cancelled.heading' => 'Your reservation was cancelled',
            'cancelled.intro'   => 'Dear {name}, we are sorry to let you know that we had to cancel the reservation below.',
            'cancelled.outro'   => 'We would be happy to find another time for you. Please call us on {phone} or make a new booking on our website.',
            'cancelled.signoff' => 'The {site} team',

            'label.reference'   => 'Reference',
            'label.date'        => 'Date',
            'label.time'        => 'Time',
            'label.guests'      => 'Guests',
            'label.requests'    => 'Special requests',
            'label.address'     => 'Address',
        ],
        'it' => [
            'confirmed.subject' => 'La tua prenotazione da {site} è confermata ({ref})',
            'confirmed.heading' => 'Il tuo tavolo è confermato',
            'confirmed.intro'   => 'Gentile {name}, siamo lieti di confermare la tua prenotazione. Non vediamo l’ora di accoglierti!',
            'confirmed.outro'   => 'Se i tuoi programmi cambiano, chiamaci al {phone} o rispondi a questa email, così potremo liberare il tavolo per un altro ospite.',
            'confirmed.signoff' => 'Buon appetito!',

            'cancelled.subject' => 'La tua prenotazione da {site} è stata annullata ({ref})',
            'cancelled.heading' => 'La tua prenotazione è stata annullata',
            'cancelled.intro'   => 'Gentile {name}, ci dispiace informarti che abbiamo dovuto annullare la prenotazione qui sotto.',
            'cancelled.outro'   => 'Saremo felici di trovare un altro orario per te. Chiamaci al {phone} oppure fai una nuova prenotazione sul nostro sito.',
            'cancelled.signoff' => 'Il team di {site}',

            'label.reference'   => 'Riferimento',
            'label.date'        => 'Data',
            'label.time'        => 'Orario',
            'label.guests'      => 'Persone',
            'label.requests'    => 'Richieste speciali',
            'label.address'     => 'Indirizzo',
        ],
    ];

    return $all[$lang] ?? $all['en'];
}

/** Fills {placeholders}. With $escape = true the values are made safe for HTML. */
function mail_fill(string $text, array $vars, bool $escape): string
{
    foreach ($vars as $key => $value) {
        $text = str_replace('{' . $key . '}', $escape ? e($value) : (string) $value, $text);
    }
    return $text;
}

/* =====================================================
 * LAYOUT
 * ===================================================== */

/** [label => plain text value] as a tidy HTML table. Values are escaped here. */
function mail_details_table(array $rows): string
{
    $html = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" '
          . 'style="margin:20px 0;border-top:1px solid #E4D9C3;">';

    foreach ($rows as $label => $value) {
        $html .= '<tr>'
               . '<td style="padding:11px 0;border-bottom:1px solid #E4D9C3;color:#7A6F66;font-size:14px;width:38%;vertical-align:top;">' . e($label) . '</td>'
               . '<td style="padding:11px 0;border-bottom:1px solid #E4D9C3;font-size:15px;font-weight:bold;color:#1C1411;vertical-align:top;">' . nl2br(e($value)) . '</td>'
               . '</tr>';
    }
    return $html . '</table>';
}

/** Plain-text version of the same rows (for mail programs that do not show HTML). */
function mail_details_text(array $rows): string
{
    $lines = [];
    foreach ($rows as $label => $value) {
        $lines[] = $label . ': ' . $value;
    }
    return implode("\n", $lines);
}

/** Wraps the content in the branded email frame. $content must already be safe HTML. */
function mail_layout(string $lang, string $heading, string $content): string
{
    return '<!DOCTYPE html><html lang="' . e($lang) . '"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1"></head>'
        . '<body style="margin:0;padding:0;background:#F1E8D6;">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F1E8D6;padding:24px 12px;"><tr><td align="center">'
        . '<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:12px;overflow:hidden;font-family:Arial,Helvetica,sans-serif;color:#2B2522;">'

        . '<tr><td align="center" style="background:#1C1411;padding:26px 20px;border-bottom:3px solid #C9A24B;">'
        . '<span style="font-family:Georgia,\'Times New Roman\',serif;font-size:30px;color:#FAF5EC;">Bella <i style="color:#C9A24B;">Tavola</i></span>'
        . '</td></tr>'

        . '<tr><td style="padding:32px 32px 24px;font-size:16px;line-height:1.65;">'
        . '<h1 style="margin:0 0 16px;font-family:Georgia,\'Times New Roman\',serif;font-size:25px;line-height:1.25;color:#1C1411;">' . e($heading) . '</h1>'
        . $content
        . '</td></tr>'

        . '<tr><td align="center" style="background:#FAF5EC;padding:20px 24px;font-size:13px;line-height:1.6;color:#7A6F66;">'
        . e(SITE_NAME) . ' &middot; ' . e(RESTAURANT_ADDRESS) . '<br>' . e(RESTAURANT_PHONE) . ' &middot; ' . e(RESTAURANT_EMAIL)
        . '</td></tr>'

        . '</table></td></tr></table></body></html>';
}

function mail_button(string $url, string $label): string
{
    return '<p style="margin:24px 0 0;"><a href="' . e($url) . '" '
         . 'style="display:inline-block;background:#9B2226;color:#ffffff;padding:13px 26px;border-radius:4px;'
         . 'text-decoration:none;font-weight:bold;font-size:14px;">' . e($label) . '</a></p>';
}

/* =====================================================
 * EMAIL TO THE GUEST: reservation confirmed / cancelled
 * $res is a row of the reservations table.
 * ===================================================== */
function mail_guest_reservation(array $res, string $kind): bool
{
    $kind = $kind === 'cancelled' ? 'cancelled' : 'confirmed';
    $lang = (isset($res['language']) && in_array($res['language'], SUPPORTED_LANGS, true))
        ? $res['language']
        : DEFAULT_LANG;
    $s = mail_strings($lang);

    $vars = [
        'name'  => (string) $res['name'],
        'site'  => SITE_NAME,
        'phone' => RESTAURANT_PHONE,
        'ref'   => reservation_reference((int) $res['id']),
    ];

    $details = [
        $s['label.reference'] => $vars['ref'],
        $s['label.date']      => format_long_date((string) $res['reservation_date'], $lang),
        $s['label.time']      => format_time_display(substr((string) $res['reservation_time'], 0, 5), $lang),
        $s['label.guests']    => (string) (int) $res['guests'],
    ];

    if (!empty($res['notes'])) {
        $details[$s['label.requests']] = (string) $res['notes'];
    }
    if ($kind === 'confirmed') {
        $details[$s['label.address']] = RESTAURANT_ADDRESS;
    }

    $subject = mail_fill($s[$kind . '.subject'], $vars, false);
    $heading = $s[$kind . '.heading'];

    $html = mail_layout($lang, $heading,
        '<p>' . mail_fill($s[$kind . '.intro'], $vars, true) . '</p>'
        . mail_details_table($details)
        . '<p>' . mail_fill($s[$kind . '.outro'], $vars, true) . '</p>'
        . '<p style="margin-top:24px;font-family:Georgia,\'Times New Roman\',serif;font-size:19px;color:#9B2226;">'
        . mail_fill($s[$kind . '.signoff'], $vars, true) . '</p>'
    );

    $text = $heading . "\n\n"
          . mail_fill($s[$kind . '.intro'], $vars, false) . "\n\n"
          . mail_details_text($details) . "\n\n"
          . mail_fill($s[$kind . '.outro'], $vars, false) . "\n\n"
          . mail_fill($s[$kind . '.signoff'], $vars, false) . "\n";

    // Replies go to the restaurant, not to the "no-reply" sender address
    return send_mail((string) $res['email'], (string) $res['name'], $subject, $html, $text, MAIL_NOTIFY_TO, SITE_NAME);
}

/* =====================================================
 * EMAIL TO THE RESTAURANT: new reservation request
 * $data is the validated booking (name, email, phone, date, time, guests, notes)
 * ===================================================== */
function mail_notify_new_reservation(int $id, array $data): bool
{
    $ref  = reservation_reference($id);
    $date = format_long_date((string) $data['date'], 'en');
    $time = format_time_display((string) $data['time'], 'en');

    $details = [
        'Reference' => $ref,
        'Guest'     => (string) $data['name'],
        'Date'      => $date,
        'Time'      => $time,
        'Guests'    => (string) (int) $data['guests'],
        'Phone'     => (string) $data['phone'],
        'Email'     => (string) $data['email'],
        'Language'  => strtoupper(current_lang()),
    ];

    if (!empty($data['notes'])) {
        $details['Special requests'] = (string) $data['notes'];
    }

    $subject = 'New reservation request: ' . $data['name'] . ', ' . (int) $data['guests'] . ' guests, '
             . $date . ' at ' . $time . ' (' . $ref . ')';
    $link    = SITE_URL . url('admin/reservations.php?status=pending');

    $html = mail_layout('en', 'New reservation request',
        '<p>A guest has just requested a table. It is waiting for your confirmation.</p>'
        . mail_details_table($details)
        . mail_button($link, 'Open reservations')
    );

    $text = "New reservation request\n\n" . mail_details_text($details) . "\n\nManage it here: " . $link . "\n";

    return send_mail(MAIL_NOTIFY_TO, SITE_NAME, $subject, $html, $text, (string) $data['email'], (string) $data['name']);
}

/* =====================================================
 * EMAIL TO THE RESTAURANT: new contact message
 * ===================================================== */
function mail_notify_new_message(array $data): bool
{
    $subject = 'New message from ' . $data['name'] . ': ' . $data['subject'];
    $link    = SITE_URL . url('admin/messages.php');

    $details = [
        'From'    => $data['name'] . ' <' . $data['email'] . '>',
        'Subject' => (string) $data['subject'],
    ];

    $html = mail_layout('en', 'New contact message',
        mail_details_table($details)
        . '<div style="margin:0 0 8px;padding:16px 18px;background:#FAF5EC;border-left:4px solid #C9A24B;border-radius:4px;">'
        . nl2br(e((string) $data['message'])) . '</div>'
        . '<p style="font-size:14px;color:#7A6F66;">Press Reply in your mail program to answer the guest directly.</p>'
        . mail_button($link, 'Open messages')
    );

    $text = "New contact message\n\n" . mail_details_text($details) . "\n\n" . $data['message']
          . "\n\nOpen messages: " . $link . "\n";

    return send_mail(MAIL_NOTIFY_TO, SITE_NAME, $subject, $html, $text, (string) $data['email'], (string) $data['name']);
}