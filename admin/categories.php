<?php
/**
 * Bella Tavola - Admin: categories
 * File: admin/categories.php
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

require_admin();

$pdo = db();

/* =====================================================
 * Helpers
 * ===================================================== */

/** "Main Dishes" becomes "main-dishes" (accents removed). Used in menu URLs. */
function make_slug(string $text): string
{
    $text = mb_strtolower($text, 'UTF-8');
    $text = strtr($text, [
        'à' => 'a', 'á' => 'a', 'â' => 'a', 'ä' => 'a',
        'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e',
        'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i',
        'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'ö' => 'o',
        'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u',
        'ç' => 'c', 'ñ' => 'n',
    ]);
    $text = trim((string) preg_replace('/[^a-z0-9]+/', '-', $text), '-');

    return $text !== '' ? substr($text, 0, 40) : 'category';
}

/** Makes sure the slug is not used yet (adds -2, -3 ... if it is). */
function unique_slug(PDO $pdo, string $base): string
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM categories WHERE slug = ?');
    $slug = $base;

    for ($n = 2; $n <= 1000; $n++) {
        $stmt->execute([$slug]);

        if ((int) $stmt->fetchColumn() === 0) {
            return $slug;
        }
        $slug = $base . '-' . $n;
    }
    return $base . '-' . bin2hex(random_bytes(3));
}

$idFrom = static fn($value): int =>
    (is_string($value) && ctype_digit($value)) ? (int) $value : 0;

$str = static fn(string $key): string =>
    (isset($_POST[$key]) && is_string($_POST[$key])) ? $_POST[$key] : '';

$values  = ['name_en' => '', 'name_it' => ''];
$errors  = [];
$editing = null;

/* =====================================================
 * ACTIONS (POST)
 * ===================================================== */
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {

    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        set_flash('error', 'Your session expired. Please try again.');
        redirect('admin/categories.php');
    }

    $action = $str('action');
    $id     = $idFrom($_POST['id'] ?? null);

    /* ---------- Add or edit ---------- */
    if ($action === 'add' || $action === 'edit') {

        $values = [
            'name_en' => clean_text($str('name_en')),
            'name_it' => clean_text($str('name_it')),
        ];

        if ($action === 'edit') {
            $stmt = $pdo->prepare('SELECT * FROM categories WHERE id = ?');
            $stmt->execute([$id]);
            $editing = $stmt->fetch();

            if ($editing === false) {
                set_flash('error', 'That category no longer exists.');
                redirect('admin/categories.php');
            }
        }

        foreach (['name_en' => 'English', 'name_it' => 'Italian'] as $field => $label) {
            $length = mb_strlen($values[$field]);

            if ($length < 2 || $length > 80) {
                $errors[$field] = 'The ' . $label . ' name must be between 2 and 80 characters.';
            }
        }

        if (!isset($errors['name_en'])) {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM categories WHERE LOWER(name_en) = LOWER(?) AND id <> ?');
            $stmt->execute([$values['name_en'], $action === 'edit' ? $id : 0]);

            if ((int) $stmt->fetchColumn() > 0) {
                $errors['name_en'] = 'A category with this English name already exists.';
            }
        }

        if (!$errors) {
            try {
                if ($action === 'add') {
                    $slug = unique_slug($pdo, make_slug($values['name_en']));
                    $sort = (int) $pdo->query('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM categories')->fetchColumn();

                    $pdo->prepare('INSERT INTO categories (slug, name_en, name_it, sort_order) VALUES (?, ?, ?, ?)')
                        ->execute([$slug, $values['name_en'], $values['name_it'], $sort]);

                    set_flash('success', 'Category "' . $values['name_en'] . '" was added. It appears on the public menu once it has at least one visible dish.');
                } else {
                    $pdo->prepare('UPDATE categories SET name_en = ?, name_it = ? WHERE id = ?')
                        ->execute([$values['name_en'], $values['name_it'], $id]);

                    set_flash('success', 'Category "' . $values['name_en'] . '" was updated.');
                }
                redirect('admin/categories.php');

            } catch (Throwable $e) {
                error_log('Category could not be saved: ' . $e->getMessage());
                $errors['form'] = 'The category could not be saved. Please try again.';
            }
        }

    /* ---------- Move up / down ---------- */
    } elseif ($action === 'up' || $action === 'down') {

        $ids = array_map(
            'intval',
            $pdo->query('SELECT id FROM categories ORDER BY sort_order, id')->fetchAll(PDO::FETCH_COLUMN)
        );

        $pos  = array_search($id, $ids, true);
        $swap = $pos === false ? -1 : ($action === 'up' ? $pos - 1 : $pos + 1);

        if ($pos !== false && $swap >= 0 && $swap < count($ids)) {
            [$ids[$pos], $ids[$swap]] = [$ids[$swap], $ids[$pos]];

            $pdo->beginTransaction();
            try {
                $update = $pdo->prepare('UPDATE categories SET sort_order = ? WHERE id = ?');

                foreach ($ids as $index => $categoryId) {
                    $update->execute([$index + 1, $categoryId]);
                }
                $pdo->commit();
            } catch (Throwable $e) {
                $pdo->rollBack();
                error_log('Category order could not be saved: ' . $e->getMessage());
                set_flash('error', 'The order could not be saved. Please try again.');
            }
        }
        redirect('admin/categories.php');

    /* ---------- Delete (only when empty) ---------- */
    } elseif ($action === 'delete') {

        $stmt = $pdo->prepare('SELECT name_en FROM categories WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        if ($row === false) {
            set_flash('error', 'That category no longer exists.');
        } else {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM menu_items WHERE category_id = ?');
            $stmt->execute([$id]);
            $dishCount = (int) $stmt->fetchColumn();

            if ($dishCount > 0) {
                set_flash('error', '"' . $row['name_en'] . '" still has ' . $dishCount . ' dish(es). Move or delete them first.');
            } else {
                try {
                    $pdo->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
                    set_flash('success', 'Category "' . $row['name_en'] . '" was deleted.');
                } catch (Throwable $e) {
                    error_log('Category could not be deleted: ' . $e->getMessage());
                    set_flash('error', 'The category could not be deleted.');
                }
            }
        }
        redirect('admin/categories.php');

    } else {
        set_flash('error', 'Unknown action.');
        redirect('admin/categories.php');
    }

/* =====================================================
 * EDIT MODE (GET ?edit=3)
 * ===================================================== */
} elseif (($editId = $idFrom($_GET['edit'] ?? null)) > 0) {

    $stmt = $pdo->prepare('SELECT * FROM categories WHERE id = ?');
    $stmt->execute([$editId]);
    $editing = $stmt->fetch();

    if ($editing === false) {
        set_flash('error', 'That category no longer exists.');
        redirect('admin/categories.php');
    }

    $values = ['name_en' => (string) $editing['name_en'], 'name_it' => (string) $editing['name_it']];
}

/* =====================================================
 * LIST
 * ===================================================== */
$categories = $pdo->query(
    'SELECT c.id, c.slug, c.name_en, c.name_it, c.sort_order, COUNT(m.id) AS dishes
       FROM categories c
       LEFT JOIN menu_items m ON m.category_id = c.id
      GROUP BY c.id, c.slug, c.name_en, c.name_it, c.sort_order
      ORDER BY c.sort_order, c.id'
)->fetchAll();

$total = count($categories);

/* Small form builder for the buttons */
$actionForm = static function (int $id, string $action, string $label, string $class, string $confirm = '', string $title = ''): void {
    $onsubmit  = $confirm !== '' ? ' onsubmit="return confirm(\'' . e($confirm) . '\');"' : '';
    $titleAttr = $title !== '' ? ' title="' . e($title) . '" aria-label="' . e($title) . '"' : '';

    echo '<form method="post" action="' . e(url('admin/categories.php')) . '"' . $onsubmit . '>'
       . csrf_field()
       . '<input type="hidden" name="id" value="' . $id . '">'
       . '<input type="hidden" name="action" value="' . e($action) . '">'
       . '<button type="submit" class="row-btn ' . e($class) . '"' . $titleAttr . '>' . $label . '</button>'
       . '</form>';
};

$invalid = static fn(string $key): string => isset($errors[$key]) ? ' is-invalid' : '';
$err     = static fn(string $key): string => isset($errors[$key])
    ? '<span class="form-error is-visible">' . e($errors[$key]) . '</span>'
    : '';

$adminTitle = 'Categories';
$adminPage  = 'categories';

require_once __DIR__ . '/includes/admin-header.php';
?>

<p class="hint-box">
    Categories become the filter tabs on the public menu. Their order here is the order visitors see.
    A category only shows on the website once it contains at least one visible dish.
</p>

<section class="panel" aria-label="Categories">
<?php if ($categories): ?>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th scope="col">Order</th>
                    <th scope="col">English</th>
                    <th scope="col">Italiano</th>
                    <th scope="col">Web name</th>
                    <th scope="col">Dishes</th>
                    <th scope="col">Actions</th>
                </tr>
            </thead>
            <tbody>
<?php foreach ($categories as $i => $c): ?>
<?php $id = (int) $c['id']; ?>
                <tr>
                    <td>
                        <div class="row-actions">
<?php if ($i > 0): ?>
<?php $actionForm($id, 'up', '&uarr;', '', '', 'Move up'); ?>
<?php endif; ?>
<?php if ($i < $total - 1): ?>
<?php $actionForm($id, 'down', '&darr;', '', '', 'Move down'); ?>
<?php endif; ?>
                        </div>
                    </td>
                    <td><strong><?= e($c['name_en']) ?></strong></td>
                    <td><?= e($c['name_it']) ?></td>
                    <td><code><?= e($c['slug']) ?></code></td>
                    <td>
<?php if ((int) $c['dishes'] > 0): ?>
                        <a href="<?= e(url('admin/menu-manager.php?cat=' . $id)) ?>"><?= (int) $c['dishes'] ?></a>
<?php else: ?>
                        <span class="text-muted">0</span>
<?php endif; ?>
                    </td>
                    <td>
                        <div class="row-actions">
                            <a class="row-btn" href="<?= e(url('admin/categories.php?edit=' . $id . '#category-form')) ?>">Edit</a>
<?php if ((int) $c['dishes'] > 0): ?>
                            <span class="text-muted" title="Move or delete its dishes first">In use</span>
<?php else: ?>
<?php $actionForm($id, 'delete', 'Delete', 'row-btn--danger', 'Delete this category permanently?'); ?>
<?php endif; ?>
                        </div>
                    </td>
                </tr>
<?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php else: ?>
    <p class="empty">No categories yet. Add the first one below.</p>
<?php endif; ?>
</section>

<section class="panel form-panel" id="category-form" style="margin-top: var(--space-5);">
    <div class="panel__head">
        <h2 class="panel__title"><?= $editing ? 'Edit category' : 'Add category' ?></h2>
<?php if ($editing): ?>
        <a class="panel__link" href="<?= e(url('admin/categories.php')) ?>">Cancel</a>
<?php endif; ?>
    </div>

    <div class="panel__body">

<?php if (!empty($errors['form'])): ?>
        <div class="alert alert--error" role="alert"><?= e($errors['form']) ?></div>
<?php elseif ($errors): ?>
        <div class="alert alert--error" role="alert">Please correct the errors below.</div>
<?php endif; ?>

        <form action="<?= e(url('admin/categories.php' . ($editing ? '?edit=' . (int) $editing['id'] : ''))) ?>#category-form" method="post" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="<?= $editing ? 'edit' : 'add' ?>">
<?php if ($editing): ?>
            <input type="hidden" name="id" value="<?= (int) $editing['id'] ?>">
<?php endif; ?>

            <div class="form-row form-row--2">
                <div class="form-group">
                    <label class="form-label" for="name_en">English name <span class="required" aria-hidden="true">*</span></label>
                    <input class="form-control<?= $invalid('name_en') ?>" type="text" id="name_en" name="name_en"
                           value="<?= e($values['name_en']) ?>" maxlength="80" required>
                    <?= $err('name_en') ?>
                </div>

                <div class="form-group">
                    <label class="form-label" for="name_it">Italian name <span class="required" aria-hidden="true">*</span></label>
                    <input class="form-control<?= $invalid('name_it') ?>" type="text" id="name_it" name="name_it"
                           value="<?= e($values['name_it']) ?>" maxlength="80" required>
                    <?= $err('name_it') ?>
                </div>
            </div>

<?php if ($editing): ?>
            <p class="form-hint">Web name: <code><?= e($editing['slug']) ?></code> (it stays the same so existing links keep working).</p>
<?php else: ?>
            <p class="form-hint">The web name is created from the English name. New categories are added at the end of the list.</p>
<?php endif; ?>

            <div class="form-actions">
                <button type="submit" class="btn btn--primary"><?= $editing ? 'Save changes' : 'Add category' ?></button>
<?php if ($editing): ?>
                <a class="btn btn--outline" href="<?= e(url('admin/categories.php')) ?>">Cancel</a>
<?php endif; ?>
            </div>
        </form>
    </div>
</section>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>