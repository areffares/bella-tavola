<?php
/**
 * Bella Tavola - Admin: contact messages
 * File: admin/messages.php
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

const MESSAGES_PER_PAGE = 15;

require_admin();

$pdo = db();

/* =====================================================
 * ACTIONS (POST): mark unread, delete
 * ===================================================== */
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {

    $back = 'admin/messages.php' . (($_POST['show'] ?? '') === 'unread' ? '?show=unread' : '');

    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        set_flash('error', 'Your session expired. Please try again.');
        redirect($back);
    }

    $id     = isset($_POST['id']) && is_string($_POST['id']) && ctype_digit($_POST['id']) ? (int) $_POST['id'] : 0;
    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';

    $stmt = $pdo->prepare('SELECT id, name FROM contact_messages WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();

    if ($row === false) {
        set_flash('error', 'That message no longer exists.');
    } elseif ($action === 'unread') {
        $pdo->prepare('UPDATE contact_messages SET is_read = 0 WHERE id = ?')->execute([$id]);
        set_flash('success', 'Message from ' . $row['name'] . ' marked as unread.');
    } elseif ($action === 'delete') {
        $pdo->prepare('DELETE FROM contact_messages WHERE id = ?')->execute([$id]);
        set_flash('success', 'Message from ' . $row['name'] . ' was deleted.');
    } else {
        set_flash('error', 'Unknown action.');
    }

    redirect($back);
}

/* =====================================================
 * SINGLE MESSAGE (GET ?id=5): opening it marks it as read
 * ===================================================== */
$viewId  = isset($_GET['id']) && is_string($_GET['id']) && ctype_digit($_GET['id']) ? (int) $_GET['id'] : 0;
$message = null;

if ($viewId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM contact_messages WHERE id = ?');
    $stmt->execute([$viewId]);
    $message = $stmt->fetch();

    if ($message === false) {
        set_flash('error', 'Message not found.');
        redirect('admin/messages.php');
    }

    if (!$message['is_read']) {
        $pdo->prepare('UPDATE contact_messages SET is_read = 1 WHERE id = ?')->execute([$viewId]);
        $message['is_read'] = 1;
    }
}

/* =====================================================
 * LIST (GET)
 * ===================================================== */
$show = (isset($_GET['show']) && $_GET['show'] === 'unread') ? 'unread' : 'all';
$rows = [];

if ($message === null) {
    $totals = $pdo->query(
        'SELECT COUNT(*) AS total, COALESCE(SUM(is_read = 0), 0) AS unread FROM contact_messages'
    )->fetch();

    $countAll    = (int) $totals['total'];
    $countUnread = (int) $totals['unread'];

    $total = $show === 'unread' ? $countUnread : $countAll;
    $pages = max(1, (int) ceil($total / MESSAGES_PER_PAGE));
    $page  = isset($_GET['page']) && is_string($_GET['page']) && ctype_digit($_GET['page'])
        ? min($pages, max(1, (int) $_GET['page'])) : 1;
    $offset = ($page - 1) * MESSAGES_PER_PAGE;

    $stmt = $pdo->query(
        'SELECT id, name, email, subject, message, is_read, created_at
           FROM contact_messages '
         . ($show === 'unread' ? 'WHERE is_read = 0 ' : '')
         . 'ORDER BY created_at DESC, id DESC
            LIMIT ' . MESSAGES_PER_PAGE . ' OFFSET ' . $offset
    );
    $rows = $stmt->fetchAll();
}

$listUrl = static fn(array $q): string =>
    url('admin/messages.php' . ($q ? '?' . http_build_query($q) : ''));

$adminTitle = $message ? 'Message' : 'Messages';
$adminPage  = 'messages';

require_once __DIR__ . '/includes/admin-header.php';   // badges are counted after the update above
?>

<?php if ($message): ?>

<!-- =====================================================
     ONE MESSAGE
     ===================================================== -->
<a class="back-link" href="<?= e(url('admin/messages.php')) ?>">&larr; Back to messages</a>

<article class="panel message-view">
    <div class="message-view__head">
        <h2><?= e($message['subject']) ?></h2>
        <p class="message-view__meta">
            From <strong><?= e($message['name']) ?></strong>
            &lt;<a href="mailto:<?= e($message['email']) ?>"><?= e($message['email']) ?></a>&gt;
            &middot; <?= e(date('M j, Y \a\t H:i', strtotime($message['created_at']))) ?>
        </p>
    </div>

    <div class="message-view__body"><?= nl2br(e($message['message'])) ?></div>

    <div class="message-view__actions">
        <a class="btn btn--primary btn--sm"
           href="mailto:<?= e($message['email']) ?>?subject=<?= e(rawurlencode('Re: ' . $message['subject'])) ?>">Reply by email</a>

        <form method="post" action="<?= e(url('admin/messages.php')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $message['id'] ?>">
            <input type="hidden" name="action" value="unread">
            <button type="submit" class="btn btn--outline btn--sm">Mark as unread</button>
        </form>

        <form method="post" action="<?= e(url('admin/messages.php')) ?>"
              onsubmit="return confirm('Delete this message permanently? This cannot be undone.');">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $message['id'] ?>">
            <input type="hidden" name="action" value="delete">
            <button type="submit" class="btn btn--outline btn--sm" style="color: var(--color-error); border-color: var(--color-error);">Delete</button>
        </form>
    </div>
</article>

<?php else: ?>

<!-- =====================================================
     INBOX
     ===================================================== -->
<div class="toolbar">
    <nav class="tabs" aria-label="Filter messages">
        <a class="tabs__link<?= $show === 'all' ? ' is-active' : '' ?>" href="<?= e($listUrl([])) ?>"<?= $show === 'all' ? ' aria-current="true"' : '' ?>>
            All <span class="tabs__count"><?= $countAll ?></span>
        </a>
        <a class="tabs__link<?= $show === 'unread' ? ' is-active' : '' ?>" href="<?= e($listUrl(['show' => 'unread'])) ?>"<?= $show === 'unread' ? ' aria-current="true"' : '' ?>>
            Unread <span class="tabs__count"><?= $countUnread ?></span>
        </a>
    </nav>
</div>

<section class="panel" aria-label="Messages">
<?php if ($rows): ?>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th scope="col">From</th>
                    <th scope="col">Message</th>
                    <th scope="col">Received</th>
                    <th scope="col"><span class="sr-only">Open</span></th>
                </tr>
            </thead>
            <tbody>
<?php foreach ($rows as $row): ?>
<?php
    $openUrl = url('admin/messages.php?id=' . (int) $row['id']);
    $preview = mb_strimwidth((string) preg_replace('/\s+/u', ' ', $row['message']), 0, 90, '…');
?>
                <tr<?= $row['is_read'] ? '' : ' class="row-unread"' ?>>
                    <td>
                        <?= e($row['name']) ?>
                        <span class="cell-sub" style="font-weight: 400;"><?= e($row['email']) ?></span>
                    </td>
                    <td class="cell-wrap" style="max-width: 420px;">
                        <a href="<?= e($openUrl) ?>"><?= e($row['subject']) ?></a>
                        <span class="cell-sub" style="font-weight: 400;"><?= e($preview) ?></span>
                    </td>
                    <td><?= e(date('M j, Y', strtotime($row['created_at']))) ?>
                        <span class="cell-sub" style="font-weight: 400;"><?= e(date('H:i', strtotime($row['created_at']))) ?></span></td>
                    <td><a class="row-btn" href="<?= e($openUrl) ?>">Open</a></td>
                </tr>
<?php endforeach; ?>
            </tbody>
        </table>
    </div>

<?php if ($pages > 1): ?>
    <div class="pagination">
        <span>Page <?= $page ?> of <?= $pages ?> &middot; <?= $total ?> messages</span>
        <span class="pagination__links">
            <a class="row-btn<?= $page <= 1 ? ' is-disabled' : '' ?>"
               href="<?= e($listUrl(array_filter(['show' => $show === 'unread' ? 'unread' : '', 'page' => $page - 1 > 1 ? $page - 1 : '']))) ?>">&larr; Previous</a>
            <a class="row-btn<?= $page >= $pages ? ' is-disabled' : '' ?>"
               href="<?= e($listUrl(array_filter(['show' => $show === 'unread' ? 'unread' : '', 'page' => $page + 1]))) ?>">Next &rarr;</a>
        </span>
    </div>
<?php endif; ?>

<?php else: ?>
    <p class="empty"><?= $show === 'unread' ? 'No unread messages. 🎉' : 'No messages yet.' ?></p>
<?php endif; ?>
</section>

<?php endif; ?>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>