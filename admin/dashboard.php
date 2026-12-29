<?php
/**
 * Bella Tavola - Admin dashboard
 * File: admin/dashboard.php
 */

declare(strict_types=1);

$adminTitle = 'Dashboard';
$adminPage  = 'dashboard';

require_once __DIR__ . '/includes/admin-header.php';

$pdo   = db();
$today = date('Y-m-d');

/* ---------- Today's reservations (not cancelled) ---------- */
$stmt = $pdo->prepare(
    "SELECT * FROM reservations
      WHERE reservation_date = ? AND status <> 'cancelled'
      ORDER BY reservation_time, id"
);
$stmt->execute([$today]);
$todayRows = $stmt->fetchAll();

$todayCount  = count($todayRows);
$todayGuests = array_sum(array_column($todayRows, 'guests'));

/* ---------- Pending requests (from today onwards) ---------- */
$stmt = $pdo->prepare(
    "SELECT * FROM reservations
      WHERE status = 'pending' AND reservation_date >= ?
      ORDER BY reservation_date, reservation_time
      LIMIT 5"
);
$stmt->execute([$today]);
$pendingRows = $stmt->fetchAll();

$pendingCount = $badges['pending'];
$unreadCount  = $badges['unread'];

/* ---------- Latest messages ---------- */
$latestMessages = $pdo->query(
    'SELECT id, name, subject, is_read, created_at
       FROM contact_messages
      ORDER BY created_at DESC, id DESC
      LIMIT 5'
)->fetchAll();

/* ---------- Greeting ---------- */
$hour     = (int) date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
?>

<h2 class="admin-greeting"><?= e($greeting) ?>, <?= e($admin['username']) ?></h2>
<p class="admin-date"><?= e(date('l, F j, Y')) ?></p>

<!-- ---------- Numbers ---------- -->
<div class="stat-grid">
    <a class="stat" href="<?= e(url('admin/reservations.php?when=today')) ?>">
        <span class="stat__label">Today’s reservations</span>
        <span class="stat__value"><?= $todayCount ?></span>
    </a>

    <div class="stat">
        <span class="stat__label">Guests today</span>
        <span class="stat__value"><?= (int) $todayGuests ?></span>
    </div>

    <a class="stat<?= $pendingCount > 0 ? ' stat--alert' : '' ?>" href="<?= e(url('admin/reservations.php?status=pending')) ?>">
        <span class="stat__label">Pending requests</span>
        <span class="stat__value"><?= $pendingCount ?></span>
    </a>

    <a class="stat<?= $unreadCount > 0 ? ' stat--alert' : '' ?>" href="<?= e(url('admin/messages.php')) ?>">
        <span class="stat__label">Unread messages</span>
        <span class="stat__value"><?= $unreadCount ?></span>
    </a>
</div>

<div class="dash-grid dash-grid--2">

    <!-- ---------- Today ---------- -->
    <section class="panel" aria-labelledby="today-title">
        <div class="panel__head">
            <h3 class="panel__title" id="today-title">Today’s reservations</h3>
            <a class="panel__link" href="<?= e(url('admin/reservations.php')) ?>">View all</a>
        </div>

<?php if ($todayRows): ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">Time</th>
                        <th scope="col">Name</th>
                        <th scope="col">Guests</th>
                        <th scope="col">Phone</th>
                        <th scope="col">Status</th>
                    </tr>
                </thead>
                <tbody>
<?php foreach ($todayRows as $row): ?>
                    <tr>
                        <td><strong><?= e(substr($row['reservation_time'], 0, 5)) ?></strong></td>
                        <td><?= e($row['name']) ?></td>
                        <td><?= (int) $row['guests'] ?></td>
                        <td><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $row['phone'])) ?>"><?= e($row['phone']) ?></a></td>
                        <td><span class="badge badge--<?= e($row['status']) ?>"><?= e($row['status']) ?></span></td>
                    </tr>
<?php endforeach; ?>
                </tbody>
            </table>
        </div>
<?php else: ?>
        <p class="empty">No reservations for today.</p>
<?php endif; ?>
    </section>

    <!-- ---------- Right column ---------- -->
    <div>

        <section class="panel" aria-labelledby="pending-title">
            <div class="panel__head">
                <h3 class="panel__title" id="pending-title">Pending requests</h3>
                <a class="panel__link" href="<?= e(url('admin/reservations.php')) ?>">Manage</a>
            </div>

<?php if ($pendingRows): ?>
            <ul class="mini-list">
<?php foreach ($pendingRows as $row): ?>
                <li>
                    <a href="<?= e(url('admin/reservations.php')) ?>">
                        <span class="mini-list__top">
                            <span class="mini-list__name"><?= e($row['name']) ?></span>
                            <span class="mini-list__date"><?= (int) $row['guests'] ?> guests</span>
                        </span>
                        <span class="mini-list__subject"><?= e(date('D, M j', strtotime($row['reservation_date']))) ?> at <?= e(substr($row['reservation_time'], 0, 5)) ?></span>
                    </a>
                </li>
<?php endforeach; ?>
            </ul>
<?php else: ?>
            <p class="empty">No pending requests. 🎉</p>
<?php endif; ?>
        </section>

        <section class="panel" aria-labelledby="messages-title" style="margin-top: var(--space-4);">
            <div class="panel__head">
                <h3 class="panel__title" id="messages-title">Latest messages</h3>
                <a class="panel__link" href="<?= e(url('admin/messages.php')) ?>">View all</a>
            </div>

<?php if ($latestMessages): ?>
            <ul class="mini-list">
<?php foreach ($latestMessages as $msg): ?>
                <li class="<?= $msg['is_read'] ? '' : 'is-unread' ?>">
                    <a href="<?= e(url('admin/messages.php?id=' . (int) $msg['id'])) ?>">
                        <span class="mini-list__top">
                            <span class="mini-list__name"><?= e($msg['name']) ?></span>
                            <span class="mini-list__date"><?= e(date('M j', strtotime($msg['created_at']))) ?></span>
                        </span>
                        <span class="mini-list__subject"><?= e($msg['subject']) ?></span>
                    </a>
                </li>
<?php endforeach; ?>
            </ul>
<?php else: ?>
            <p class="empty">No messages yet.</p>
<?php endif; ?>
        </section>

    </div>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>