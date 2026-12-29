<?php
/**
 * Bella Tavola - Reservation logic
 * File: includes/reservations.php
 */

declare(strict_types=1);

require_once __DIR__ . '/functions.php';

/* =====================================================
 * OPENING HOURS AND TIME SLOTS
 * ===================================================== */

/** Opening hours for an ISO weekday (1 = Monday ... 7 = Sunday), or null if closed. */
function hours_for_weekday(int $isoDay): ?array
{
    foreach (OPENING_HOURS as [, $days, $open, $close]) {
        if (in_array($isoDay, $days, true)) {
            return ['open' => $open, 'close' => $close];
        }
    }
    return null;
}

function time_to_minutes(string $time): int
{
    [$hours, $minutes] = array_map('intval', explode(':', $time));
    return $hours * 60 + $minutes;
}

function minutes_to_time(int $minutes): string
{
    return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
}

/** All bookable start times for a weekday, e.g. ['12:00', '12:30', ...]. Empty if closed. */
function reservation_slots_for_weekday(int $isoDay): array
{
    $hours = hours_for_weekday($isoDay);

    if ($hours === null) {
        return [];
    }

    $first = time_to_minutes($hours['open']);
    $last  = time_to_minutes($hours['close']) - RESERVATION_LAST_SEATING_MINUTES;
    $slots = [];

    for ($m = $first; $m <= $last; $m += RESERVATION_SLOT_MINUTES) {
        $slots[] = minutes_to_time($m);
    }
    return $slots;
}

/** Slots for all 7 weekdays (sent to JavaScript): [1 => [...], 2 => [...], ...] */
function reservation_schedule(): array
{
    $schedule = [];
    for ($day = 1; $day <= 7; $day++) {
        $schedule[$day] = reservation_slots_for_weekday($day);
    }
    return $schedule;
}

/** Every slot that exists on any day (the starting list for the time dropdown). */
function reservation_all_slots(): array
{
    $all = [];
    for ($day = 1; $day <= 7; $day++) {
        $all = array_merge($all, reservation_slots_for_weekday($day));
    }
    $all = array_values(array_unique($all));
    sort($all);
    return $all;
}

/** [earliest date, latest date] as YYYY-MM-DD. */
function reservation_date_bounds(): array
{
    $today = new DateTimeImmutable('today');
    return [
        $today->format('Y-m-d'),
        $today->modify('+' . RESERVATION_MAX_DAYS_AHEAD . ' days')->format('Y-m-d'),
    ];
}

/** Bookable times for one specific date (removes times too close to "now" if it is today). */
function reservation_slots_for_date(string $date): array
{
    $day = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

    if ($day === false) {
        return [];
    }

    $slots = reservation_slots_for_weekday((int) $day->format('N'));
    $now   = new DateTimeImmutable('now');

    if ($day->format('Y-m-d') === $now->format('Y-m-d')) {
        $earliest = time_to_minutes($now->format('H:i')) + RESERVATION_MIN_NOTICE_MINUTES;

        $slots = array_values(array_filter(
            $slots,
            static fn(string $slot): bool => time_to_minutes($slot) >= $earliest
        ));
    }
    return $slots;
}

/* =====================================================
 * VALIDATION
 * Returns [cleanData, errors]. Errors are translation keys.
 * ===================================================== */
function validate_reservation(array $input): array
{
    $get = static fn(string $key): string =>
        isset($input[$key]) && is_scalar($input[$key]) ? (string) $input[$key] : '';

    $data = [
        'name'   => clean_text($get('name')),
        'email'  => clean_text($get('email')),
        'phone'  => clean_text($get('phone')),
        'date'   => clean_text($get('date')),
        'time'   => clean_text($get('time')),
        'guests' => clean_text($get('guests')),
        'notes'  => clean_multiline($get('notes')),
    ];

    $errors = [];

    // Name
    $nameLength = mb_strlen($data['name']);
    if ($nameLength < 2 || $nameLength > 100) {
        $errors['name'] = 'res.err.name';
    }

    // Email and phone
    if (!is_valid_email($data['email'])) {
        $errors['email'] = 'res.err.email';
    }
    if (!is_valid_phone($data['phone'])) {
        $errors['phone'] = 'res.err.phone';
    }

    // Guests
    if (!ctype_digit($data['guests'])
        || (int) $data['guests'] < 1
        || (int) $data['guests'] > MAX_GUESTS_PER_BOOKING) {
        $errors['guests'] = 'res.err.guests';
    }

    // Notes
    if (mb_strlen($data['notes']) > 500) {
        $errors['notes'] = 'res.err.notes';
    }

    // Date and time
    [$minDate, $maxDate] = reservation_date_bounds();
    $timeIsValid = is_valid_time($data['time']);

    if (!$timeIsValid) {
        $errors['time'] = 'res.err.time';
    }

    if (!is_valid_date($data['date']) || $data['date'] < $minDate || $data['date'] > $maxDate) {
        $errors['date'] = 'res.err.date';
    } else {
        $slots = reservation_slots_for_date($data['date']);

        if (!$slots) {
            $errors['date'] = 'res.err.date_closed';
        } elseif ($timeIsValid && !in_array($data['time'], $slots, true)) {
            $errors['time'] = 'res.err.time';
        }
    }

    if (!$errors) {
        $data['guests'] = (int) $data['guests'];
    }

    return [$data, $errors];
}

/* =====================================================
 * SAVING (capacity check and insert happen in ONE transaction)
 * Returns ['ok' => true, 'id' => 12]
 *      or ['ok' => false, 'field' => 'time', 'error' => 'res.err.slot_full']
 * ===================================================== */
function save_reservation(PDO $pdo, array $data): array
{
    $pdo->beginTransaction();

    try {
        // Lock this time slot while we count the seats already taken,
        // so two visitors cannot both take the last seats.
        $stmt = $pdo->prepare(
            "SELECT COALESCE(SUM(guests), 0)
               FROM reservations
              WHERE reservation_date = ?
                AND reservation_time = ?
                AND status <> 'cancelled'
                FOR UPDATE"
        );
        $stmt->execute([$data['date'], $data['time']]);
        $taken = (int) $stmt->fetchColumn();

        if ($taken + (int) $data['guests'] > MAX_GUESTS_PER_SLOT) {
            $pdo->rollBack();
            return ['ok' => false, 'field' => 'time', 'error' => 'res.err.slot_full'];
        }

        // Same person, same date and time: probably a double click or a repeat
        $stmt = $pdo->prepare(
            "SELECT COUNT(*)
               FROM reservations
              WHERE email = ?
                AND reservation_date = ?
                AND reservation_time = ?
                AND status <> 'cancelled'"
        );
        $stmt->execute([$data['email'], $data['date'], $data['time']]);

        if ((int) $stmt->fetchColumn() > 0) {
            $pdo->rollBack();
            return ['ok' => false, 'field' => 'form', 'error' => 'res.err.duplicate'];
        }

        $stmt = $pdo->prepare(
            'INSERT INTO reservations
                (name, email, phone, reservation_date, reservation_time, guests, notes, language)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $data['name'],
            $data['email'],
            $data['phone'],
            $data['date'],
            $data['time'],
            $data['guests'],
            $data['notes'] !== '' ? $data['notes'] : null,
            current_lang(),
        ]);

        $id = (int) $pdo->lastInsertId();
        $pdo->commit();

        return ['ok' => true, 'id' => $id];

    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/* =====================================================
 * RATE LIMIT (basic: per browser session, per 15 minutes)
 * ===================================================== */
function reservation_rate_limited(): bool
{
    $cutoff   = time() - 900;
    $attempts = array_filter(
        $_SESSION['reservation_attempts'] ?? [],
        static fn($timestamp): bool => $timestamp > $cutoff
    );
    $_SESSION['reservation_attempts'] = array_values($attempts);

    return count($attempts) >= RESERVATION_MAX_PER_SESSION;
}

function reservation_record_attempt(): void
{
    $_SESSION['reservation_attempts'][] = time();
}

/* =====================================================
 * DISPLAY HELPERS
 * ===================================================== */
function reservation_reference(int $id): string
{
    return 'BT-' . str_pad((string) $id, 5, '0', STR_PAD_LEFT);
}

/** English: "Friday, December 18, 2026"   Italian: "venerdì 18 dicembre 2026" */
function format_long_date(string $date, ?string $lang = null): string
{
    $lang ??= current_lang();
    $day = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

    if ($day === false) {
        return $date;
    }

    if ($lang === 'it') {
        $days   = [1 => 'lunedì', 'martedì', 'mercoledì', 'giovedì', 'venerdì', 'sabato', 'domenica'];
        $months = [1 => 'gennaio', 'febbraio', 'marzo', 'aprile', 'maggio', 'giugno',
                   'luglio', 'agosto', 'settembre', 'ottobre', 'novembre', 'dicembre'];

        return $days[(int) $day->format('N')] . ' ' . $day->format('j') . ' '
             . $months[(int) $day->format('n')] . ' ' . $day->format('Y');
    }
    return $day->format('l, F j, Y');
}

/** English: "7:30 PM"   Italian: "19:30" */
function format_time_display(string $time, ?string $lang = null): string
{
    $lang ??= current_lang();

    if ($lang === 'it') {
        return $time;
    }

    $parsed = DateTimeImmutable::createFromFormat('H:i', $time);
    return $parsed !== false ? $parsed->format('g:i A') : $time;
}