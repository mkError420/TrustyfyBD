<?php
require_once __DIR__ . '/_init.php';
require_admin();
ensure_product_videos_schema(db());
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
            $isNewProduct = !$id;
            $name = required_string($_POST, 'name', 180);
            $submittedSlug = trim((string)($_POST['slug'] ?? ''));
            $slug = product_slug($submittedSlug !== '' ? $submittedSlug : $name);
            $categoryId = (int)($_POST['category_id'] ?? 0) ?: null;
            $price = filter_var($_POST['price'] ?? null, FILTER_VALIDATE_FLOAT);
            $stock = filter_var($_POST['stock'] ?? null, FILTER_VALIDATE_INT);
            if ($price === false || $price < 0 || $stock === false || $stock < 0) {
                throw new InvalidArgumentException('Price and stock must be valid non-negative numbers.');
            }
            $compareRaw = trim((string)($_POST['compare_at_price'] ?? ''));
            $costRaw = trim((string)($_POST['cost_price'] ?? ''));
            $comparePrice = $compareRaw === '' ? null : filter_var($compareRaw, FILTER_VALIDATE_FLOAT);
            $costPrice = $costRaw === '' ? null : filter_var($costRaw, FILTER_VALIDATE_FLOAT);
            if (($comparePrice !== null && ($comparePrice === false || $comparePrice < 0)) || ($costPrice !== null && ($costPrice === false || $costPrice < 0))) {
                throw new InvalidArgumentException('Compare-at and cost prices must be non-negative numbers.');
            }

            $variantNames = $_POST['variant_name'] ?? [];
            $variantPrices = $_POST['variant_price'] ?? [];
            $variantStocks = $_POST['variant_stock'] ?? [];
            $variantIds = $_POST['variant_id'] ?? [];
            if (!is_array($variantNames) || !is_array($variantPrices) || !is_array($variantStocks) || !is_array($variantIds)) {
                throw new InvalidArgumentException('Product options are invalid.');
            }
            if (count($variantNames) > 30) {
                throw new InvalidArgumentException('A product can have up to 30 options.');
            }
            $variants = [];
            $uniqueNames = [];
            foreach ($variantNames as $index => $variantName) {
                $variantName = trim((string)$variantName);
                if ($variantName === '') {
                    continue;
                }
                $variantNameLength = preg_match_all('/./us', $variantName, $variantNameCharacters);
                if ($variantNameLength === false || $variantNameLength > 120) {
                    throw new InvalidArgumentException('Option names must be 120 characters or fewer.');
                }
                $uniqueName = strtolower($variantName);
                if (isset($uniqueNames[$uniqueName])) {
                    throw new InvalidArgumentException('Each product option must have a unique name.');
                }
                $uniqueNames[$uniqueName] = true;
                $variantPriceRaw = trim((string)($variantPrices[$index] ?? ''));
                $variantPrice = $variantPriceRaw === '' ? $price : filter_var($variantPriceRaw, FILTER_VALIDATE_FLOAT);
                $variantStock = filter_var($variantStocks[$index] ?? null, FILTER_VALIDATE_INT);
                if ($variantPrice === false || $variantPrice < 0 || $variantStock === false || $variantStock < 0) {
                    throw new InvalidArgumentException('Every option needs a valid price and non-negative stock.');
                }
                $variantId = filter_var($variantIds[$index] ?? 0, FILTER_VALIDATE_INT);
                if ($variantId === false || $variantId < 0) {
                    throw new InvalidArgumentException('Product option identifiers are invalid.');
                }
                $variants[] = ['id' => $variantId, 'name' => $variantName, 'price' => $variantPrice, 'stock' => $variantStock];
            }

            $removeImageIds = $_POST['remove_gallery'] ?? [];
            if (!is_array($removeImageIds)) {
                throw new InvalidArgumentException('Gallery updates are invalid.');
            }
            $removeImageIds = array_values(array_unique(array_filter(array_map('intval', $removeImageIds), static fn($imageId) => $imageId > 0)));
            $currentImageCount = 0;
            if ($id) {
                $query = db()->prepare('SELECT id FROM product_images WHERE product_id=?');
                $query->execute([$id]);
                $existingImageIds = array_map('intval', array_column($query->fetchAll(), 'id'));
                $removeImageIds = array_values(array_intersect($removeImageIds, $existingImageIds));
                $currentImageCount = count($existingImageIds) - count($removeImageIds);
            } else {
                $removeImageIds = [];
            }
            $newGalleryImages = save_product_gallery($_FILES['gallery'] ?? []);
            if ($currentImageCount + count($newGalleryImages) > 12) {
                throw new InvalidArgumentException('A product gallery can contain up to 12 images.');
            }

            $removeVideoIds = $_POST['remove_videos'] ?? [];
            if (!is_array($removeVideoIds)) {
                throw new InvalidArgumentException('Video updates are invalid.');
            }
            $removeVideoIds = array_values(array_unique(array_filter(array_map('intval', $removeVideoIds), static fn($videoId) => $videoId > 0)));
            $currentVideoCount = 0;
            if ($id) {
                $videoIdQuery = db()->prepare('SELECT id FROM product_videos WHERE product_id=?');
                $videoIdQuery->execute([$id]);
                $existingVideoIds = array_map('intval', array_column($videoIdQuery->fetchAll(), 'id'));
                $removeVideoIds = array_values(array_intersect($removeVideoIds, $existingVideoIds));
                $currentVideoCount = count($existingVideoIds) - count($removeVideoIds);
            } else {
                $removeVideoIds = [];
            }
            $newProductVideos = save_product_videos($_FILES['videos'] ?? []);
            if ($currentVideoCount + count($newProductVideos) > 6) {
                throw new InvalidArgumentException('A product can have up to 6 videos.');
            }

            $image = save_product_image($_FILES['image'] ?? []);
            $pdo = db();
            $pdo->beginTransaction();
            try {
                if ($id) {
                    $sql = 'UPDATE products SET category_id=?, name=?, slug=?, price=?, compare_at_price=?, cost_price=?, stock=?, short_description=?, description=?, is_featured=?, is_active=?' . ($image ? ', image_url=?' : '') . ' WHERE id=?';
                    $params = [$categoryId, $name, $slug, $price, $comparePrice, $costPrice, $stock, trim((string)($_POST['short_description'] ?? '')), trim((string)($_POST['description'] ?? '')), isset($_POST['is_featured']) ? 1 : 0, isset($_POST['is_active']) ? 1 : 0];
                    if ($image) {
                        $params[] = $image;
                    }
                    $params[] = $id;
                    $pdo->prepare($sql)->execute($params);
                } else {
                    $pdo->prepare('INSERT INTO products (category_id,name,slug,price,compare_at_price,cost_price,stock,short_description,description,image_url,is_featured,is_active) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)')->execute([$categoryId, $name, $slug, $price, $comparePrice, $costPrice, $stock, trim((string)($_POST['short_description'] ?? '')), trim((string)($_POST['description'] ?? '')), $image, isset($_POST['is_featured']) ? 1 : 0, isset($_POST['is_active']) ? 1 : 0]);
                    $id = (int)$pdo->lastInsertId();
                }

                if ($removeImageIds) {
                    $placeholders = implode(',', array_fill(0, count($removeImageIds), '?'));
                    $pdo->prepare("DELETE FROM product_images WHERE product_id=? AND id IN ($placeholders)")->execute(array_merge([$id], $removeImageIds));
                }
                $existingVariantQuery = $pdo->prepare('SELECT id FROM product_variants WHERE product_id=?');
                $existingVariantQuery->execute([$id]);
                $existingVariantIds = array_map('intval', array_column($existingVariantQuery->fetchAll(), 'id'));
                $saveVariant = $pdo->prepare('INSERT INTO product_variants (product_id,name,price,stock,sort_order) VALUES (?,?,?,?,?)');
                $updateVariant = $pdo->prepare('UPDATE product_variants SET name=?, price=?, stock=?, sort_order=? WHERE id=? AND product_id=?');
                $retainedVariantIds = [];
                foreach ($variants as $index => $variant) {
                    if ($variant['id'] && in_array($variant['id'], $existingVariantIds, true)) {
                        $updateVariant->execute([$variant['name'], $variant['price'], $variant['stock'], $index, $variant['id'], $id]);
                        $retainedVariantIds[] = $variant['id'];
                    } else {
                        $saveVariant->execute([$id, $variant['name'], $variant['price'], $variant['stock'], $index]);
                    }
                }
                $deleteVariantIds = array_values(array_diff($existingVariantIds, $retainedVariantIds));
                if ($deleteVariantIds) {
                    $placeholders = implode(',', array_fill(0, count($deleteVariantIds), '?'));
                    $pdo->prepare("DELETE FROM product_variants WHERE product_id=? AND id IN ($placeholders)")->execute(array_merge([$id], $deleteVariantIds));
                }
                $saveGalleryImage = $pdo->prepare('INSERT INTO product_images (product_id,image_url,sort_order) VALUES (?,?,?)');
                foreach ($newGalleryImages as $index => $galleryImage) {
                    $saveGalleryImage->execute([$id, $galleryImage, $currentImageCount + $index]);
                }
                if ($removeVideoIds) {
                    $placeholders = implode(',', array_fill(0, count($removeVideoIds), '?'));
                    $pdo->prepare("DELETE FROM product_videos WHERE product_id=? AND id IN ($placeholders)")->execute(array_merge([$id], $removeVideoIds));
                }
                $saveProductVideo = $pdo->prepare('INSERT INTO product_videos (product_id,video_url,sort_order) VALUES (?,?,?)');
                foreach ($newProductVideos as $index => $videoPath) {
                    $saveProductVideo->execute([$id, $videoPath, $currentVideoCount + $index]);
                }
                $pdo->commit();
            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $exception;
            }
            $_SESSION['admin_notice'] = $isNewProduct ? 'Product created.' : 'Product saved.';
        }
        admin_redirect('products.php');
    } catch (Throwable $exception) {
        $error = $exception->getMessage();
    }
}

$categories = find_categories();
$edit = null;
$editVariants = [];
$editImages = [];
$editVideos = [];
if (isset($_GET['edit'])) {
    $query = db()->prepare('SELECT * FROM products WHERE id=?');
    $query->execute([(int)$_GET['edit']]);
    $edit = $query->fetch() ?: null;
    if ($edit) {
        $query = db()->prepare('SELECT id, name, price, stock FROM product_variants WHERE product_id=? ORDER BY sort_order, id');
        $query->execute([$edit['id']]);
        $editVariants = $query->fetchAll();
        $query = db()->prepare('SELECT id, image_url FROM product_images WHERE product_id=? ORDER BY sort_order, id');
        $query->execute([$edit['id']]);
        $editImages = $query->fetchAll();
        $query = db()->prepare('SELECT id, video_url FROM product_videos WHERE product_id=? ORDER BY sort_order, id');
        $query->execute([$edit['id']]);
        $editVideos = $query->fetchAll();
    }
}
$products = db()->query('SELECT p.*, COALESCE((SELECT MIN(v.price) FROM product_variants v WHERE v.product_id=p.id), p.price) AS display_price, CASE WHEN EXISTS (SELECT 1 FROM product_variants v WHERE v.product_id=p.id) THEN (SELECT COALESCE(SUM(v.stock),0) FROM product_variants v WHERE v.product_id=p.id) ELSE p.stock END AS display_stock, c.name AS category_name FROM products p LEFT JOIN categories c ON c.id=p.category_id ORDER BY p.created_at DESC')->fetchAll();
admin_header('Products');
?>
<div class="admin-heading"><div><span class="admin-kicker">Catalog</span><h1>Products</h1><p>Add, update and organize your store’s finds.</p></div></div>
<?php if ($error): ?><div class="admin-error"><?= e($error) ?></div><?php endif; ?>
<section class="admin-panel">
  <h2><?= $edit ? 'Edit product' : 'Add a product' ?></h2>
  <form class="admin-form product-admin-form" method="post" enctype="multipart/form-data">
    <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
    <label>Product name<input name="name" required maxlength="180" value="<?= e($edit['name'] ?? '') ?>"></label>
    <label>Slug (optional)<input name="slug" value="<?= e($edit['slug'] ?? '') ?>"></label>
    <label>Collection<select name="category_id"><option value="">Uncategorized</option><?php foreach ($categories as $category): ?><option value="<?= (int)$category['id'] ?>" <?= (int)($edit['category_id'] ?? 0) === (int)$category['id'] ? 'selected' : '' ?>><?= e($category['name']) ?></option><?php endforeach; ?></select></label>
    <label>Base price (৳)<input name="price" type="number" min="0" step="0.01" required value="<?= e((string)($edit['price'] ?? '')) ?>"><small>Used when an option price is left blank.</small></label>
    <label>Compare-at price<input name="compare_at_price" type="number" min="0" step="0.01" value="<?= e((string)($edit['compare_at_price'] ?? '')) ?>"></label>
    <label>Cost price (internal)<input name="cost_price" type="number" min="0" step="0.01" value="<?= e((string)($edit['cost_price'] ?? '')) ?>"></label>
    <label>Base stock<input name="stock" type="number" min="0" required value="<?= e((string)($edit['stock'] ?? 0)) ?>"><small>Used only when this product has no options.</small></label>
    <label>Main product image (JPG, PNG, WebP; up to 5 MB)<input name="image" type="file" accept="image/jpeg,image/png,image/webp"><?php if (!empty($edit['image_url'])): ?><img class="admin-image-preview" src="<?= e(public_image_url($edit['image_url'])) ?>" alt="Current main product image"><?php endif; ?></label>
    <label class="wide">Additional gallery images (up to 12, 5 MB each)<input name="gallery[]" type="file" accept="image/jpeg,image/png,image/webp" multiple></label>
    <?php if ($editImages): ?><div class="wide gallery-admin-list"><strong>Current gallery</strong><div><?php foreach ($editImages as $galleryImage): ?><label class="gallery-admin-item"><img src="<?= e(public_image_url($galleryImage['image_url'])) ?>" alt=""><span><input type="checkbox" name="remove_gallery[]" value="<?= (int)$galleryImage['id'] ?>"> Remove</span></label><?php endforeach; ?></div></div><?php endif; ?>
    <label class="wide">Product videos (MP4, WebM, MOV; up to 6, 50 MB each)<input name="videos[]" type="file" accept="video/mp4,video/webm,video/quicktime,video/ogg" multiple></label>
    <?php if ($editVideos): ?><div class="wide gallery-admin-list"><strong>Current videos</strong><div><?php foreach ($editVideos as $productVideo): ?><label class="gallery-admin-item gallery-video-admin-item"><video src="<?= e(public_image_url($productVideo['video_url'])) ?>" muted controls playsinline preload="metadata"></video><span><input type="checkbox" name="remove_videos[]" value="<?= (int)$productVideo['id'] ?>"> Remove</span></label><?php endforeach; ?></div></div><?php endif; ?>
    <div class="wide variant-admin-section">
      <div class="panel-heading"><div><h3>Product options</h3><p>Set a separate price and stock for sizes, colours, or other choices.</p></div><button class="admin-button" type="button" id="add-variant">Add option</button></div>
      <div id="variant-rows">
        <?php foreach ($editVariants as $variant): ?>
          <div class="variant-admin-row"><input type="hidden" name="variant_id[]" value="<?= (int)$variant['id'] ?>"><label>Option name<input name="variant_name[]" maxlength="120" value="<?= e($variant['name']) ?>" placeholder="e.g. Black / Large"></label><label>Price (৳)<input name="variant_price[]" type="number" min="0" step="0.01" value="<?= e((string)$variant['price']) ?>"></label><label>Stock<input name="variant_stock[]" type="number" min="0" value="<?= (int)$variant['stock'] ?>"></label><button class="variant-remove" type="button" aria-label="Remove option">Remove</button></div>
        <?php endforeach; ?>
      </div>
      <small>Leave the option list empty for a product without variations.</small>
    </div>
    <label class="wide">Short description<input name="short_description" maxlength="500" value="<?= e($edit['short_description'] ?? '') ?>"></label>
    <label class="wide">Full description<textarea name="description" rows="4"><?= e($edit['description'] ?? '') ?></textarea></label>
    <label class="check"><input type="checkbox" name="is_featured" <?= !empty($edit['is_featured']) ? 'checked' : '' ?>> Featured</label>
    <label class="check"><input type="checkbox" name="is_active" <?= !$edit || !empty($edit['is_active']) ? 'checked' : '' ?>> Published</label>
    <div class="admin-form-actions"><button class="admin-button" type="submit"><?= $edit ? 'Save changes' : 'Create product' ?></button><?php if ($edit): ?><a href="<?= e(app_url('admin/products.php')) ?>">Cancel</a><?php endif; ?></div>
  </form>
</section>
<template id="variant-template"><div class="variant-admin-row"><input type="hidden" name="variant_id[]" value="0"><label>Option name<input name="variant_name[]" maxlength="120" placeholder="e.g. Black / Large"></label><label>Price (৳)<input name="variant_price[]" type="number" min="0" step="0.01"></label><label>Stock<input name="variant_stock[]" type="number" min="0" value="0"></label><button class="variant-remove" type="button" aria-label="Remove option">Remove</button></div></template>
<section class="admin-panel"><div class="panel-heading"><h2>All products (<?= count($products) ?>)</h2></div><div class="table-wrap"><table><thead><tr><th>Product</th><th>Collection</th><th>Price</th><th>Stock</th><th>State</th><th>Actions</th></tr></thead><tbody><?php foreach ($products as $product): ?><tr><td><?= e($product['name']) ?></td><td><?= e($product['category_name'] ?? '—') ?></td><td>৳<?= number_format((float)$product['display_price']) ?></td><td><?= (int)$product['display_stock'] ?></td><td><?= $product['is_active'] ? 'Published' : 'Draft' ?></td><td class="table-actions"><a href="<?= e(app_url('admin/products.php?edit=' . $product['id'])) ?>">Edit</a><form method="post" onsubmit="return confirm('Delete this product?')"><input type="hidden" name="_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$product['id'] ?>"><button type="submit">Delete</button></form></td></tr><?php endforeach; ?></tbody></table></div></section>
<script>
document.addEventListener('click', function (event) {
  if (event.target.id === 'add-variant') {
    document.getElementById('variant-rows').appendChild(document.getElementById('variant-template').content.cloneNode(true));
  }
  if (event.target.classList.contains('variant-remove')) {
    event.target.closest('.variant-admin-row').remove();
  }
});
</script>
<?php admin_footer(); ?>
