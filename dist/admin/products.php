<?php
require_once __DIR__ . '/_init.php';
require_admin();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        csrf_check($_POST['_token'] ?? null);
        $action = $_POST['action'] ?? '';
        if ($action === 'delete') {
            $delete = db()->prepare('DELETE FROM products WHERE id=?');
            $delete->execute([(int)($_POST['id'] ?? 0)]);
            $_SESSION['admin_notice'] = 'Product deleted.';
        } elseif ($action === 'save') {
            $id = (int)($_POST['id'] ?? 0);
            $name = required_string($_POST, 'name', 180);
            $submittedSlug = trim((string)($_POST['slug'] ?? ''));
            $slug = product_slug($submittedSlug !== '' ? $submittedSlug : $name);
            $categoryId = (int)($_POST['category_id'] ?? 0) ?: null;
            $price = filter_var($_POST['price'] ?? null, FILTER_VALIDATE_FLOAT);
            $stock = filter_var($_POST['stock'] ?? null, FILTER_VALIDATE_INT);
            if ($price === false || $price < 0 || $stock === false || $stock < 0) throw new InvalidArgumentException('Price and stock must be valid non-negative numbers.');
            $compareRaw = trim((string)($_POST['compare_at_price'] ?? ''));
            $costRaw = trim((string)($_POST['cost_price'] ?? ''));
            $comparePrice = $compareRaw === '' ? null : filter_var($compareRaw, FILTER_VALIDATE_FLOAT);
            $costPrice = $costRaw === '' ? null : filter_var($costRaw, FILTER_VALIDATE_FLOAT);
            if (($comparePrice !== null && ($comparePrice === false || $comparePrice < 0)) || ($costPrice !== null && ($costPrice === false || $costPrice < 0))) {
                throw new InvalidArgumentException('Compare-at and cost prices must be non-negative numbers.');
            }
            $image = save_product_image($_FILES['image'] ?? []);
            if ($id) {
                $sql = 'UPDATE products SET category_id=?, name=?, slug=?, price=?, compare_at_price=?, cost_price=?, stock=?, short_description=?, description=?, is_featured=?, is_active=?' . ($image ? ', image_url=?' : '') . ' WHERE id=?';
                $params = [$categoryId, $name, $slug, $price, $comparePrice, $costPrice, $stock, trim((string)($_POST['short_description'] ?? '')), trim((string)($_POST['description'] ?? '')), isset($_POST['is_featured']) ? 1 : 0, isset($_POST['is_active']) ? 1 : 0];
                if ($image) $params[] = $image;
                $params[] = $id;
                db()->prepare($sql)->execute($params);
            } else {
                db()->prepare('INSERT INTO products (category_id,name,slug,price,compare_at_price,cost_price,stock,short_description,description,image_url,is_featured,is_active) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)')->execute([$categoryId, $name, $slug, $price, $comparePrice, $costPrice, $stock, trim((string)($_POST['short_description'] ?? '')), trim((string)($_POST['description'] ?? '')), $image, isset($_POST['is_featured']) ? 1 : 0, isset($_POST['is_active']) ? 1 : 0]);
            }
            $_SESSION['admin_notice'] = $id ? 'Product updated.' : 'Product created.';
        }
        admin_redirect('products.php');
    } catch (Throwable $exception) {
        $error = $exception->getMessage();
    }
}
$categories = find_categories();
$edit = null;
if (isset($_GET['edit'])) {
    $query = db()->prepare('SELECT * FROM products WHERE id=?');
    $query->execute([(int)$_GET['edit']]);
    $edit = $query->fetch() ?: null;
}
$products = db()->query('SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON c.id=p.category_id ORDER BY p.created_at DESC')->fetchAll();
admin_header('Products');
?>
<div class="admin-heading"><div><span class="admin-kicker">Catalog</span><h1>Products</h1><p>Add, update and organize your store’s finds.</p></div></div>
<?php if ($error): ?><div class="admin-error"><?= e($error) ?></div><?php endif; ?>
<section class="admin-panel"><h2><?= $edit ? 'Edit product' : 'Add a product' ?></h2><form class="admin-form product-admin-form" method="post" enctype="multipart/form-data"><input type="hidden" name="_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
<label>Product name<input name="name" required maxlength="180" value="<?= e($edit['name'] ?? '') ?>"></label><label>Slug (optional)<input name="slug" value="<?= e($edit['slug'] ?? '') ?>"></label><label>Collection<select name="category_id"><option value="">Uncategorized</option><?php foreach ($categories as $category): ?><option value="<?= (int)$category['id'] ?>" <?= (int)($edit['category_id'] ?? 0) === (int)$category['id'] ? 'selected' : '' ?>><?= e($category['name']) ?></option><?php endforeach; ?></select></label><label>Retail price (৳)<input name="price" type="number" min="0" step="0.01" required value="<?= e((string)($edit['price'] ?? '')) ?>"></label><label>Compare-at price<input name="compare_at_price" type="number" min="0" step="0.01" value="<?= e((string)($edit['compare_at_price'] ?? '')) ?>"></label><label>Cost price (internal)<input name="cost_price" type="number" min="0" step="0.01" value="<?= e((string)($edit['cost_price'] ?? '')) ?>"></label><label>Stock<input name="stock" type="number" min="0" required value="<?= e((string)($edit['stock'] ?? 0)) ?>"></label><label>Product image (JPG, PNG, WebP; up to 5 MB)<input name="image" type="file" accept="image/jpeg,image/png,image/webp"></label><label class="wide">Short description<input name="short_description" maxlength="500" value="<?= e($edit['short_description'] ?? '') ?>"></label><label class="wide">Full description<textarea name="description" rows="4"><?= e($edit['description'] ?? '') ?></textarea></label><label class="check"><input type="checkbox" name="is_featured" <?= !empty($edit['is_featured']) ? 'checked' : '' ?>> Featured</label><label class="check"><input type="checkbox" name="is_active" <?= !$edit || !empty($edit['is_active']) ? 'checked' : '' ?>> Published</label><div class="admin-form-actions"><button class="admin-button" type="submit"><?= $edit ? 'Save changes' : 'Create product' ?></button><?php if ($edit): ?><a href="<?= e(app_url('admin/products.php')) ?>">Cancel</a><?php endif; ?></div></form></section>
<section class="admin-panel"><div class="panel-heading"><h2>All products (<?= count($products) ?>)</h2></div><div class="table-wrap"><table><thead><tr><th>Product</th><th>Collection</th><th>Price</th><th>Stock</th><th>State</th><th>Actions</th></tr></thead><tbody><?php foreach ($products as $product): ?><tr><td><?= e($product['name']) ?></td><td><?= e($product['category_name'] ?? '—') ?></td><td>৳<?= number_format((float)$product['price']) ?></td><td><?= (int)$product['stock'] ?></td><td><?= $product['is_active'] ? 'Published' : 'Draft' ?></td><td class="table-actions"><a href="<?= e(app_url('admin/products.php?edit=' . $product['id'])) ?>">Edit</a><form method="post" onsubmit="return confirm('Delete this product?')"><input type="hidden" name="_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$product['id'] ?>"><button type="submit">Delete</button></form></td></tr><?php endforeach; ?></tbody></table></div></section>
<?php admin_footer(); ?>
