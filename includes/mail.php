<?php
/**
 * Bella Tavola - Email sending engine
 * File: includes/mail.php
 */

declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;

require_once __DIR__ . '/functions.php';

/** Removes line breaks so nobody can inject extra email headers. */
function mail_clean_header(string $text): string
{
    return trim((string) preg_replace('/[\r\n\t]+/', ' ', $text));
}

/**
 * Sends one email. Never throws: returns true on success, false on failure
 * (the reason is written to the PHP error log).
 */
function send_mail(
    string $toEmail,
    string $toName,
    string $subject,
    string $html,
    string $text,
    ?string $replyToEmail = null,
    ?string $replyToName = null
): bool {
    if (MAIL_DRIVER === 'off') {
        return false;
    }

    $toEmail = mail_clean_header($toEmail);

    if (!is_valid_email($toEmail)) {
        error_log('Email not sent: invalid recipient address.');
        return false;
    }

    $toName  = mb_substr(mail_clean_header($toName), 0, 100);
    $subject = mb_substr(mail_clean_header($subject), 0, 200);

    if ($replyToEmail !== null) {
        $replyToEmail = mail_clean_header($replyToEmail);
        $replyToName  = mb_substr(mail_clean_header((string) $replyToName), 0, 100);

        if (!is_valid_email($replyToEmail)) {
            $replyToEmail = null;
        }
    }

    try {
        return MAIL_DRIVER === 'smtp'
            ? mail_via_smtp($toEmail, $toName, $subject, $html, $text, $replyToEmail, $replyToName)
            : mail_to_file($toEmail, $toName, $subject, $html, $replyToEmail);
    } catch (Throwable $e) {
        error_log('Email could not be sent: ' . $e->getMessage());
        return false;
    }
}

/** Testing mode: saves the email as an HTML file you can open in a browser. */
function mail_to_file(string $toEmail, string $toName, string $subject, string $html, ?string $replyTo): bool
{
    if (!is_dir(MAIL_LOG_DIR) && !mkdir(MAIL_LOG_DIR, 0755, true) && !is_dir(MAIL_LOG_DIR)) {
        throw new RuntimeException('The mail folder does not exist: ' . MAIL_LOG_DIR);
    }

    $lines = [
        'To'       => $toName !== '' ? $toName . ' <' . $toEmail . '>' : $toEmail,
        'From'     => MAIL_FROM_NAME . ' <' . MAIL_FROM_EMAIL . '>',
        'Reply-To' => $replyTo ?? '-',
        'Subject'  => $subject,
    ];

    $banner = '<div style="background:#222;color:#eee;padding:12px 18px;font:13px/1.7 Consolas,monospace;">';
    foreach ($lines as $label => $value) {
        $banner .= '<strong style="color:#C9A24B;">' . e($label) . ':</strong> ' . e($value) . '<br>';
    }
    $banner .= '</div>';

    $file = MAIL_LOG_DIR . date('Y-m-d_H-i-s') . '_' . bin2hex(random_bytes(3)) . '.html';

    if (file_put_contents($file, $banner . $html, LOCK_EX) === false) {
        throw new RuntimeException('The email file could not be written.');
    }
    return true;
}

/** Live mode: sends through an SMTP server with PHPMailer. */
function mail_via_smtp(string $toEmail, string $toName, string $subject, string $html, string $text, ?string $replyTo, ?string $replyName): bool
{
    $dir = __DIR__ . '/vendor/PHPMailer/';

    if (!is_file($dir . 'PHPMailer.php')) {
        throw new RuntimeException('PHPMailer is not installed (expected in includes/vendor/PHPMailer/).');
    }

    require_once $dir . 'Exception.php';
    require_once $dir . 'PHPMailer.php';
    require_once $dir . 'SMTP.php';

    $mail = new PHPMailer(true);

    $mail->isSMTP();
    $mail->Host        = SMTP_HOST;
    $mail->Port        = SMTP_PORT;
    $mail->SMTPAuth    = SMTP_USER !== '';
    $mail->Username    = SMTP_USER;
    $mail->Password    = SMTP_PASS;
    $mail->SMTPSecure  = match (SMTP_SECURE) {
        'tls'   => PHPMailer::ENCRYPTION_STARTTLS,
        'ssl'   => PHPMailer::ENCRYPTION_SMTPS,
        default => '',
    };
    $mail->SMTPAutoTLS = SMTP_SECURE !== '';
    $mail->Timeout     = 10;          // never keep a visitor waiting long
    $mail->CharSet     = 'UTF-8';

    // The "From" is always our own address (other servers reject forged senders).
    // The guest's address only ever goes in Reply-To.
    $mail->setFrom(MAIL_FROM_EMAIL, MAIL_FROM_NAME);
    $mail->addAddress($toEmail, $toName);

    if ($replyTo !== null) {
        $mail->addReplyTo($replyTo, (string) $replyName);
    }

    $mail->isHTML(true);
    $mail->Subject = $subject;
    $mail->Body    = $html;
    $mail->AltBody = $text;

    return $mail->send();
}