<?php
require_once __DIR__ . '/_init.php';
require_admin();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        csrf_check($_POST['_token'] ?? null);
        $action = $_POST['action'] ?? '';
        if ($action === 'delete') {
            db()->prepare('DELETE FROM categories WHERE id=?')->execute([(int)($_POST['id'] ?? 0)]);
            $_SESSION['admin_notice'] = 'Collection deleted. Products were left uncategorized.';
        } elseif ($action === 'save') {
            $name = required_string($_POST, 'name', 120);
            $submittedSlug = trim((string)($_POST['slug'] ?? ''));
            $slug = product_slug($submittedSlug !== '' ? $submittedSlug : $name);
            if (!empty($_POST['id'])) {
                db()->prepare('UPDATE categories SET name=?, slug=?, description=? WHERE id=?')->execute([$name, $slug, trim((string)($_POST['description'] ?? '')), (int)$_POST['id']]);
            } else {
                db()->prepare('INSERT INTO categories (name,slug,description) VALUES (?,?,?)')->execute([$name, $slug, trim((string)($_POST['description'] ?? ''))]);
            }
            $_SESSION['admin_notice'] = 'Collection saved.';
        } else {
            throw new InvalidArgumentException('Choose a valid collection action.');
        }
        admin_redirect('categories.php');
    } catch (Throwable $exception) {
        $error = $exception->getMessage();
    }
}
$edit = null;
if (isset($_GET['edit'])) {
    $query = db()->prepare('SELECT * FROM categories WHERE id=?');
    $query->execute([(int)$_GET['edit']]);
    $edit = $query->fetch() ?: null;
}
$categories = find_categories();
admin_header('Collections');
?>
<div class="admin-heading"><div><span class="admin-kicker">Catalog</span><h1>Collections</h1><p>Keep related products easy to discover.</p></div></div>
<?php if ($error): ?><div class="admin-error"><?= e($error) ?></div><?php endif; ?>
<section class="admin-panel"><h2><?= $edit ? 'Edit collection' : 'Add a collection' ?></h2><form class="admin-form" method="post"><input type="hidden" name="_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>"><label>Name<input name="name" required maxlength="120" value="<?= e($edit['name'] ?? '') ?>"></label><label>Slug<input name="slug" value="<?= e($edit['slug'] ?? '') ?>"></label><label class="wide">Description<input name="description" maxlength="500" value="<?= e($edit['description'] ?? '') ?>"></label><div class="admin-form-actions"><button class="admin-button">Save collection</button><?php if ($edit): ?><a href="<?= e(app_url('admin/categories.php')) ?>">Cancel</a><?php endif; ?></div></form></section>
<section class="admin-panel"><div class="table-wrap"><table><thead><tr><th>Collection</th><th>Products</th><th>Actions</th></tr></thead><tbody><?php foreach ($categories as $category): ?><tr><td><strong><?= e($category['name']) ?></strong><small class="table-sub"><?= e($category['slug']) ?></small></td><td><?= (int)$category['product_count'] ?></td><td class="table-actions"><a href="<?= e(app_url('admin/categories.php?edit=' . $category['id'])) ?>">Edit</a><form method="post" onsubmit="return confirm('Delete this collection?')"><input type="hidden" name="_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$category['id'] ?>"><button>Delete</button></form></td></tr><?php endforeach; ?></tbody></table></div></section>
<?php admin_footer(); ?>
