<?php
/**
 * Bella Tavola - Admin: reservations
 * File: admin/reservations.php
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/reservations.php';
require_once dirname(__DIR__) . '/includes/mail-templates.php';

const RESERVATIONS_PER_PAGE = 15;

$whenOptions   = ['upcoming' => 'Upcoming', 'today' => 'Today', 'past' => 'Past', 'all' => 'All dates'];
$statusOptions = ['all' => 'All', 'pending' => 'Pending', 'confirmed' => 'Confirmed', 'cancelled' => 'Cancelled'];

/* =====================================================
 * Filter helpers: only known values are ever accepted
 * ===================================================== */
function filters_from(array $src, array $whenOptions, array $statusOptions): array
{
    $when = isset($src['when']) && is_string($src['when']) && isset($whenOptions[$src['when']])
        ? $src['when'] : 'upcoming';

    $status = isset($src['status']) && is_string($src['status']) && isset($statusOptions[$src['status']])
        ? $src['status'] : 'all';

    $q = isset($src['q']) && is_string($src['q']) ? mb_substr(clean_text($src['q']), 0, 60) : '';

    $page = isset($src['page']) && is_string($src['page']) && ctype_digit($src['page'])
        ? max(1, (int) $src['page']) : 1;

    return ['when' => $when, 'status' => $status, 'q' => $q, 'page' => $page];
}

/** Builds "?when=past&status=pending" (leaves out default values). */
function filters_query(array $f, array $override = []): string
{
    $f      = array_merge($f, $override);
    $params = [];

    if ($f['when'] !== 'upcoming') { $params['when']   = $f['when']; }
    if ($f['status'] !== 'all')    { $params['status'] = $f['status']; }
    if ($f['q'] !== '')            { $params['q']      = $f['q']; }
    if ($f['page'] > 1)            { $params['page']   = $f['page']; }

    return $params ? '?' . http_build_query($params) : '';
}

require_admin();

$pdo   = db();
$today = date('Y-m-d');

/* =====================================================
 * ACTIONS (POST): confirm, cancel, restore, delete
 * ===================================================== */
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {

    parse_str(is_string($_POST['return'] ?? null) ? $_POST['return'] : '', $returnParams);
    $back = 'admin/reservations.php' . filters_query(filters_from($returnParams, $whenOptions, $statusOptions));

    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        set_flash('error', 'Your session expired. Please try again.');
        redirect($back);
    }

    $id     = isset($_POST['id']) && is_string($_POST['id']) && ctype_digit($_POST['id']) ? (int) $_POST['id'] : 0;
    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';

    $stmt = $pdo->prepare('SELECT * FROM reservations WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();

    $statusMap = ['confirm' => 'confirmed', 'cancel' => 'cancelled', 'reopen' => 'pending'];
    $pastWords = ['confirm' => 'confirmed', 'cancel' => 'cancelled', 'reopen' => 'moved back to pending'];

    if ($row === false) {
        set_flash('error', 'That reservation no longer exists.');
        } elseif (isset($statusMap[$action])) {
        $newStatus = $statusMap[$action];
        $pdo->prepare('UPDATE reservations SET status = ? WHERE id = ?')->execute([$newStatus, $id]);

        $message = reservation_reference($id) . ' (' . $row['name'] . ') ' . $pastWords[$action] . '.';

        // Email the guest when a booking becomes confirmed or cancelled (only if the status really changed)
        if ($row['status'] !== $newStatus && in_array($newStatus, ['confirmed', 'cancelled'], true)) {
            $sent = mail_guest_reservation($row, $newStatus);
            $message .= $sent ? ' The guest was notified by email.' : ' No email was sent to the guest.';
        }

        set_flash('success', $message);
    } elseif ($action === 'delete') {
        $pdo->prepare('DELETE FROM reservations WHERE id = ?')->execute([$id]);
        set_flash('success', reservation_reference($id) . ' (' . $row['name'] . ') was deleted.');
    } else {
        set_flash('error', 'Unknown action.');
    }

    redirect($back);
}

/* =====================================================
 * LIST (GET)
 * ===================================================== */
$f = filters_from($_GET, $whenOptions, $statusOptions);

$where  = [];
$params = [];

if ($f['when'] === 'upcoming') {
    $where[] = 'reservation_date >= ?'; $params[] = $today;
} elseif ($f['when'] === 'today') {
    $where[] = 'reservation_date = ?';  $params[] = $today;
} elseif ($f['when'] === 'past') {
    $where[] = 'reservation_date < ?';  $params[] = $today;
}

if ($f['q'] !== '') {
    if (preg_match('/^BT-?(\d+)$/i', $f['q'], $m)) {
        $where[]  = 'id = ?';
        $params[] = (int) $m[1];
    } else {
        $like     = '%' . addcslashes($f['q'], '%_\\') . '%';
        $where[]  = '(name LIKE ? OR email LIKE ? OR phone LIKE ?)';
        array_push($params, $like, $like, $like);
    }
}

/* Counts per status (for the tabs), within the chosen dates and search */
$scopeSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$stmt = $pdo->prepare("SELECT status, COUNT(*) AS n FROM reservations $scopeSql GROUP BY status");
$stmt->execute($params);

$counts = ['pending' => 0, 'confirmed' => 0, 'cancelled' => 0];
foreach ($stmt->fetchAll() as $r) {
    $counts[$r['status']] = (int) $r['n'];
}
$counts['all'] = array_sum($counts);

/* The rows */
$listWhere  = $where;
$listParams = $params;

if ($f['status'] !== 'all') {
    $listWhere[]  = 'status = ?';
    $listParams[] = $f['status'];
}

$total  = $counts[$f['status']];
$pages  = max(1, (int) ceil($total / RESERVATIONS_PER_PAGE));
$f['page'] = min($f['page'], $pages);
$offset = ($f['page'] - 1) * RESERVATIONS_PER_PAGE;
$order  = in_array($f['when'], ['upcoming', 'today'], true) ? 'ASC' : 'DESC';
$listSql = $listWhere ? 'WHERE ' . implode(' AND ', $listWhere) : '';

$stmt = $pdo->prepare(
    "SELECT * FROM reservations $listSql
      ORDER BY reservation_date $order, reservation_time $order, id $order
      LIMIT " . RESERVATIONS_PER_PAGE . " OFFSET $offset"
);
$stmt->execute($listParams);
$rows = $stmt->fetchAll();

/* Small form builder for the action buttons */
$returnValue = ltrim(filters_query($f), '?');

$actionForm = static function (int $id, string $action, string $label, string $class, string $confirm = '') use ($returnValue): void {
    $onsubmit = $confirm !== '' ? ' onsubmit="return confirm(\'' . e($confirm) . '\');"' : '';

    echo '<form method="post" action="' . e(url('admin/reservations.php')) . '"' . $onsubmit . '>'
       . csrf_field()
       . '<input type="hidden" name="id" value="' . $id . '">'
       . '<input type="hidden" name="action" value="' . e($action) . '">'
       . '<input type="hidden" name="return" value="' . e($returnValue) . '">'
       . '<button type="submit" class="row-btn ' . e($class) . '">' . e($label) . '</button>'
       . '</form>';
};

$adminTitle = 'Reservations';
$adminPage  = 'reservations';

require_once __DIR__ . '/includes/admin-header.php';
?>

<!-- ---------- Filters ---------- -->
<div class="toolbar">
    <nav class="tabs" aria-label="Filter by status">
<?php foreach ($statusOptions as $key => $label): ?>
        <a class="tabs__link<?= $f['status'] === $key ? ' is-active' : '' ?>"
           href="<?= e(url('admin/reservations.php' . filters_query($f, ['status' => $key, 'page' => 1]))) ?>"<?= $f['status'] === $key ? ' aria-current="true"' : '' ?>>
            <?= e($label) ?> <span class="tabs__count"><?= (int) $counts[$key] ?></span>
        </a>
<?php endforeach; ?>
    </nav>

    <form class="filter-form" method="get" action="<?= e(url('admin/reservations.php')) ?>">
<?php if ($f['status'] !== 'all'): ?>
        <input type="hidden" name="status" value="<?= e($f['status']) ?>">
<?php endif; ?>
        <label class="sr-only" for="f-when">Dates</label>
        <select class="form-control form-control--sm" id="f-when" name="when">
<?php foreach ($whenOptions as $key => $label): ?>
            <option value="<?= e($key) ?>"<?= $f['when'] === $key ? ' selected' : '' ?>><?= e($label) ?></option>
<?php endforeach; ?>
        </select>

        <label class="sr-only" for="f-q">Search</label>
        <input class="form-control form-control--sm form-control--search" type="search" id="f-q" name="q"
               value="<?= e($f['q']) ?>" placeholder="Name, email, phone or BT-00001" maxlength="60">

        <button type="submit" class="btn btn--primary btn--sm">Filter</button>
<?php if ($f['when'] !== 'upcoming' || $f['q'] !== '' || $f['status'] !== 'all'): ?>
        <a class="btn btn--outline btn--sm" href="<?= e(url('admin/reservations.php')) ?>">Reset</a>
<?php endif; ?>
    </form>
</div>

<!-- ---------- Table ---------- -->
<section class="panel" aria-label="Reservations">
<?php if ($rows): ?>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th scope="col">Date &amp; time</th>
                    <th scope="col">Guest</th>
                    <th scope="col">Party</th>
                    <th scope="col">Contact</th>
                    <th scope="col">Requests</th>
                    <th scope="col">Status</th>
                    <th scope="col">Actions</th>
                </tr>
            </thead>
            <tbody>
<?php foreach ($rows as $row): ?>
<?php $id = (int) $row['id']; ?>
                <tr>
                    <td>
                        <strong><?= e(date('D, M j, Y', strtotime($row['reservation_date']))) ?></strong>
<?php if ($row['reservation_date'] === $today): ?>
                        <span class="chip chip--today">TODAY</span>
<?php endif; ?>
                        <span class="cell-sub"><?= e(substr($row['reservation_time'], 0, 5)) ?></span>
                    </td>
                    <td>
                        <?= e($row['name']) ?><span class="chip"><?= e(strtoupper($row['language'])) ?></span>
                        <span class="cell-sub"><?= e(reservation_reference($id)) ?></span>
                    </td>
                    <td><?= (int) $row['guests'] ?></td>
                    <td>
                        <a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $row['phone'])) ?>"><?= e($row['phone']) ?></a>
                        <span class="cell-sub"><a href="mailto:<?= e($row['email']) ?>"><?= e($row['email']) ?></a></span>
                    </td>
                    <td class="cell-wrap">
<?php if ($row['notes']): ?>
                        <span class="cell-note"><?= nl2br(e($row['notes'])) ?></span>
<?php else: ?>
                        <span class="text-muted">—</span>
<?php endif; ?>
                    </td>
                    <td><span class="badge badge--<?= e($row['status']) ?>"><?= e($row['status']) ?></span></td>
                    <td>
                        <div class="row-actions">
<?php if ($row['status'] === 'pending'): ?>
<?php $actionForm($id, 'confirm', 'Confirm', 'row-btn--ok'); ?>
<?php $actionForm($id, 'cancel', 'Cancel', 'row-btn--warn', 'Cancel this reservation?'); ?>
<?php elseif ($row['status'] === 'confirmed'): ?>
<?php $actionForm($id, 'cancel', 'Cancel', 'row-btn--warn', 'Cancel this reservation?'); ?>
<?php else: ?>
<?php $actionForm($id, 'reopen', 'Restore', 'row-btn--ok'); ?>
<?php endif; ?>
<?php $actionForm($id, 'delete', 'Delete', 'row-btn--danger', 'Delete this reservation permanently? This cannot be undone.'); ?>
                        </div>
                    </td>
                </tr>
<?php endforeach; ?>
            </tbody>
        </table>
    </div>

<?php if ($pages > 1): ?>
    <div class="pagination">
        <span>Page <?= $f['page'] ?> of <?= $pages ?> &middot; <?= $total ?> reservations</span>
        <span class="pagination__links">
            <a class="row-btn<?= $f['page'] <= 1 ? ' is-disabled' : '' ?>"
               href="<?= e(url('admin/reservations.php' . filters_query($f, ['page' => $f['page'] - 1]))) ?>">&larr; Previous</a>
            <a class="row-btn<?= $f['page'] >= $pages ? ' is-disabled' : '' ?>"
               href="<?= e(url('admin/reservations.php' . filters_query($f, ['page' => $f['page'] + 1]))) ?>">Next &rarr;</a>
        </span>
    </div>
<?php endif; ?>

<?php else: ?>
    <p class="empty">No reservations match these filters.</p>
<?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>