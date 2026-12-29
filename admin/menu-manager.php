<?php
/**
 * Bella Tavola - Admin: menu list
 * File: admin/menu-manager.php
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/uploads.php';

require_admin();

$pdo = db();

$categories  = $pdo->query('SELECT id, name_en FROM categories ORDER BY sort_order, id')->fetchAll();
$categoryIds = array_map('intval', array_column($categories, 'id'));

/** Returns a valid category id from a request value, or 0 (= all categories). */
$categoryFrom = static function ($value) use ($categoryIds): int {
    return (is_string($value) && ctype_digit($value) && in_array((int) $value, $categoryIds, true))
        ? (int) $value
        : 0;
};

/* =====================================================
 * ACTIONS (POST): show/hide, feature, delete
 * ===================================================== */
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {

    $cat  = $categoryFrom($_POST['cat'] ?? null);
    $back = 'admin/menu-manager.php' . ($cat > 0 ? '?cat=' . $cat : '');

    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        set_flash('error', 'Your session expired. Please try again.');
        redirect($back);
    }

    $id     = (isset($_POST['id']) && is_string($_POST['id']) && ctype_digit($_POST['id'])) ? (int) $_POST['id'] : 0;
    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';

    $stmt = $pdo->prepare('SELECT id, name_en, image, is_available, is_featured FROM menu_items WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();

    if ($row === false) {
        set_flash('error', 'That dish no longer exists.');
    } elseif ($action === 'toggle_available') {
        $pdo->prepare('UPDATE menu_items SET is_available = 1 - is_available WHERE id = ?')->execute([$id]);
        set_flash('success', $row['name_en'] . ($row['is_available'] ? ' is now hidden from the menu.' : ' is now visible on the menu.'));
    } elseif ($action === 'toggle_featured') {
        $pdo->prepare('UPDATE menu_items SET is_featured = 1 - is_featured WHERE id = ?')->execute([$id]);
        set_flash('success', $row['name_en'] . ($row['is_featured'] ? ' removed from the home page.' : ' added to the home page.'));
    } elseif ($action === 'delete') {
        $pdo->prepare('DELETE FROM menu_items WHERE id = ?')->execute([$id]);
        delete_uploaded_dish_image($row['image']);
        set_flash('success', $row['name_en'] . ' was deleted.');
    } else {
        set_flash('error', 'Unknown action.');
    }

    redirect($back);
}

/* =====================================================
 * LIST (GET)
 * ===================================================== */
$cat = $categoryFrom($_GET['cat'] ?? null);

$counts = [];
foreach ($pdo->query('SELECT category_id, COUNT(*) AS n FROM menu_items GROUP BY category_id')->fetchAll() as $r) {
    $counts[(int) $r['category_id']] = (int) $r['n'];
}
$countAll = array_sum($counts);

$sql = 'SELECT m.*, c.name_en AS category_name
          FROM menu_items m
          JOIN categories c ON c.id = m.category_id'
     . ($cat > 0 ? ' WHERE m.category_id = ?' : '')
     . ' ORDER BY c.sort_order, m.sort_order, m.id';

$stmt = $pdo->prepare($sql);
$stmt->execute($cat > 0 ? [$cat] : []);
$dishes = $stmt->fetchAll();

$featuredCount = (int) $pdo->query(
    'SELECT COUNT(*) FROM menu_items WHERE is_featured = 1 AND is_available = 1'
)->fetchColumn();

/* Small form builder for the action buttons */
$actionForm = static function (int $id, string $action, string $label, string $class, string $confirm = '', string $title = '') use ($cat): void {
    $onsubmit = $confirm !== '' ? ' onsubmit="return confirm(\'' . e($confirm) . '\');"' : '';
    $titleAttr = $title !== '' ? ' title="' . e($title) . '"' : '';

    echo '<form method="post" action="' . e(url('admin/menu-manager.php')) . '"' . $onsubmit . '>'
       . csrf_field()
       . '<input type="hidden" name="id" value="' . $id . '">'
       . '<input type="hidden" name="action" value="' . e($action) . '">'
       . '<input type="hidden" name="cat" value="' . $cat . '">'
       . '<button type="submit" class="row-btn ' . e($class) . '"' . $titleAttr . '>' . e($label) . '</button>'
       . '</form>';
};

$adminTitle = 'Menu';
$adminPage  = 'menu';

require_once __DIR__ . '/includes/admin-header.php';
?>

<div class="toolbar">
    <nav class="tabs" aria-label="Filter by category">
        <a class="tabs__link<?= $cat === 0 ? ' is-active' : '' ?>" href="<?= e(url('admin/menu-manager.php')) ?>"<?= $cat === 0 ? ' aria-current="true"' : '' ?>>
            All <span class="tabs__count"><?= $countAll ?></span>
        </a>
<?php foreach ($categories as $c): ?>
        <a class="tabs__link<?= $cat === (int) $c['id'] ? ' is-active' : '' ?>"
           href="<?= e(url('admin/menu-manager.php?cat=' . (int) $c['id'])) ?>"<?= $cat === (int) $c['id'] ? ' aria-current="true"' : '' ?>>
            <?= e($c['name_en']) ?> <span class="tabs__count"><?= $counts[(int) $c['id']] ?? 0 ?></span>
        </a>
<?php endforeach; ?>
    </nav>

    <a class="btn btn--primary btn--sm" href="<?= e(url('admin/menu-edit.php' . ($cat > 0 ? '?cat=' . $cat : ''))) ?>">+ Add dish</a>
</div>

<p class="hint-box">
    The home page shows up to <strong>4</strong> featured dishes.
    Currently featured and visible: <strong><?= $featuredCount ?></strong>.
</p>

<section class="panel" aria-label="Dishes">
<?php if ($dishes): ?>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th scope="col">Photo</th>
                    <th scope="col">Dish</th>
                    <th scope="col">Category</th>
                    <th scope="col">Price</th>
                    <th scope="col">Tags</th>
                    <th scope="col">On home page</th>
                    <th scope="col">Visible</th>
                    <th scope="col">Actions</th>
                </tr>
            </thead>
            <tbody>
<?php foreach ($dishes as $d): ?>
<?php
    $id       = (int) $d['id'];
    $hasPhoto = !empty($d['image']);
?>
                <tr>
                    <td>
<?php if ($hasPhoto): ?>
                        <img class="thumb" src="<?= e(menu_image_url($d['image'])) ?>" alt="" width="64" height="48" loading="lazy">
<?php else: ?>
                        <span class="thumb--none">None</span>
<?php endif; ?>
                    </td>
                    <td>
                        <strong><?= e($d['name_en']) ?></strong>
                        <span class="cell-sub"><?= e($d['name_it']) ?></span>
                    </td>
                    <td><?= e($d['category_name']) ?></td>
                    <td class="price-cell"><?= e(CURRENCY_SYMBOL . number_format((float) $d['price'], 2)) ?></td>
                    <td>
                        <div class="mini-tags">
<?php if ($d['is_vegetarian']): ?><span class="tag tag--veg">Veg</span><?php endif; ?>
<?php if ($d['is_spicy']): ?><span class="tag tag--spicy">Spicy</span><?php endif; ?>
<?php if ($d['is_gluten_free']): ?><span class="tag tag--gf">GF</span><?php endif; ?>
<?php if (!$d['is_vegetarian'] && !$d['is_spicy'] && !$d['is_gluten_free']): ?><span class="text-muted">—</span><?php endif; ?>
                        </div>
                    </td>
                    <td>
<?php $actionForm($id, 'toggle_featured', $d['is_featured'] ? 'Yes' : 'No', $d['is_featured'] ? 'is-on' : 'is-off', '', 'Click to change'); ?>
                    </td>
                    <td>
<?php $actionForm($id, 'toggle_available', $d['is_available'] ? 'Visible' : 'Hidden', $d['is_available'] ? 'is-on' : 'is-off', '', 'Click to change'); ?>
                    </td>
                    <td>
                        <div class="row-actions">
                            <a class="row-btn" href="<?= e(url('admin/menu-edit.php?id=' . $id)) ?>">Edit</a>
<?php $actionForm($id, 'delete', 'Delete', 'row-btn--danger', 'Delete this dish permanently? This cannot be undone.'); ?>
                        </div>
                    </td>
                </tr>
<?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php else: ?>
    <p class="empty">No dishes in this category yet.</p>
<?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>