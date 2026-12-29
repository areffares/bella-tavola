<?php
/**
 * Bella Tavola - Contact form logic
 * File: includes/contact.php
 */

declare(strict_types=1);

require_once __DIR__ . '/functions.php';

const CONTACT_MAX_PER_SESSION = 3;   // messages allowed per 15 minutes

/**
 * Validates the contact form.
 * Returns [cleanData, errors]. Errors are translation keys.
 */
function validate_contact(array $input): array
{
    $get = static fn(string $key): string =>
        isset($input[$key]) && is_scalar($input[$key]) ? (string) $input[$key] : '';

    $data = [
        'name'    => clean_text($get('name')),
        'email'   => clean_text($get('email')),
        'subject' => clean_text($get('subject')),
        'message' => clean_multiline($get('message')),
    ];

    $errors = [];

    $nameLength = mb_strlen($data['name']);
    if ($nameLength < 2 || $nameLength > 100) {
        $errors['name'] = 'contact.err.name';
    }

    if (!is_valid_email($data['email'])) {
        $errors['email'] = 'contact.err.email';
    }

    $subjectLength = mb_strlen($data['subject']);
    if ($subjectLength < 3 || $subjectLength > 150) {
        $errors['subject'] = 'contact.err.subject';
    }

    $messageLength = mb_strlen($data['message']);
    if ($messageLength < 10 || $messageLength > 2000) {
        $errors['message'] = 'contact.err.message';
    }

    return [$data, $errors];
}

/** Saves a message to the database. Returns the new row id. */
function save_contact_message(PDO $pdo, array $data): int
{
    $stmt = $pdo->prepare(
        'INSERT INTO contact_messages (name, email, subject, message)
         VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([
        $data['name'],
        $data['email'],
        $data['subject'],
        $data['message'],
    ]);

    return (int) $pdo->lastInsertId();
}

/* ---------- Rate limit (per browser session, per 15 minutes) ---------- */
function contact_rate_limited(): bool
{
    $cutoff   = time() - 900;
    $attempts = array_filter(
        $_SESSION['contact_attempts'] ?? [],
        static fn($timestamp): bool => $timestamp > $cutoff
    );
    $_SESSION['contact_attempts'] = array_values($attempts);

    return count($attempts) >= CONTACT_MAX_PER_SESSION;
}

function contact_record_attempt(): void
{
    $_SESSION['contact_attempts'][] = time();
}