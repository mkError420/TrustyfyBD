<?php
require_once __DIR__ . '/_init.php';
$product = find_product(trim((string)($_GET['slug'] ?? '')));
if (!$product) {
    http_response_code(404);
    $pageTitle = 'Product not found';
    require dirname(__DIR__) . '/components/header.php';
    echo '<section class="container section"><div class="empty-state"><span>◇</span><h1>We could not find that product.</h1><p>It may have been removed or the link is outdated.</p><a class="button button-primary" href="' . e(app_url('shop.php')) . '">Back to the shop</a></div></section>';
    require dirname(__DIR__) . '/components/footer.php';
    exit;
}
$pageTitle = $product['name'];
$pageDescription = $product['short_description'];
$related = find_products(['category' => $product['category_slug'], 'limit' => 4]);
$related = array_values(array_filter($related, static fn($item) => (int)$item['id'] !== (int)$product['id']));
$variants = $product['variants'] ?? [];
$selectedVariant = null;
foreach ($variants as $variant) {
    if ((int)$variant['stock'] > 0) {
        $selectedVariant = $variant;
        break;
    }
}
$selectedVariant = $selectedVariant ?? ($variants[0] ?? null);
$price = $selectedVariant ? (float)$selectedVariant['price'] : (float)$product['price'];
$stock = $selectedVariant ? (int)$selectedVariant['stock'] : (int)$product['stock'];
$compareAt = !empty($product['compare_at_price']) ? (float)$product['compare_at_price'] : 0;
$savings = ($compareAt > $price) ? $compareAt - $price : 0;
require dirname(__DIR__) . '/components/header.php';
$origin = site_origin();
$canonical = $origin . app_url('product.php?slug=' . rawurlencode($product['slug']));
echo json_ld(['@context' => 'https://schema.org', '@type' => 'Product', 'name' => $product['name'], 'image' => array_map('public_image_url', $product['gallery_images']), 'description' => $product['short_description'], 'sku' => (string)$product['id'], 'offers' => ['@type' => 'Offer', 'priceCurrency' => 'BDT', 'price' => number_format((float)$product['price'], 2, '.', ''), 'availability' => (int)$product['stock'] > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock', 'url' => $canonical]]);
echo json_ld(['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $origin . app_url('index.php')],
    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Shop', 'item' => $origin . app_url('shop.php')],
    ['@type' => 'ListItem', 'position' => 3, 'name' => $product['name'], 'item' => $canonical],
]]);
?>
<section class="container product-detail section">
  <div class="product-gallery">
    <div class="product-main-image">
      <?php if ($savings > 0): ?>
        <div class="card-badges"><span class="sale-tag">Save ৳<?= number_format($savings) ?></span></div>
      <?php endif; ?>
      <button class="product-image-zoom" id="product-image-zoom" type="button" aria-label="Zoom <?= e($product['name']) ?> image" aria-pressed="false" title="Hover to zoom; click to pin zoom">
        <img id="product-gallery-main" src="<?= e(public_image_url($product['image_url'])) ?>" alt="<?= e($product['name']) ?>" width="900" height="900">
      </button>
    </div>
    <?php if (count($product['gallery_images']) > 1): ?>
      <div class="product-thumbnails" aria-label="Product photos">
        <?php foreach ($product['gallery_images'] as $imageIndex => $galleryImage): ?>
          <button type="button" class="product-thumbnail<?= $imageIndex === 0 ? ' is-selected' : '' ?>" data-gallery-image="<?= e(public_image_url($galleryImage)) ?>" aria-label="Show product photo <?= $imageIndex + 1 ?>" aria-pressed="<?= $imageIndex === 0 ? 'true' : 'false' ?>">
            <img src="<?= e(public_image_url($galleryImage)) ?>" alt="" loading="lazy">
          </button>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
  <div class="product-info">
    <div class="breadcrumbs">
      <a href="<?= e(app_url('index.php')) ?>">Home</a> /
      <a href="<?= e(app_url('shop.php?category=' . rawurlencode($product['category_slug'] ?? ''))) ?>"><?= e($product['category_name'] ?? 'Shop') ?></a> /
      <span><?= e($product['name']) ?></span>
    </div>
    <span class="eyebrow"><?= e($product['category_name'] ?? 'TrustifyBD find') ?></span>
    <h1><?= e($product['name']) ?></h1>
    <p class="detail-short"><?= e($product['short_description']) ?></p>
    <div class="detail-price">
      <strong id="product-price" data-price="<?= e((string)$price) ?>" data-compare-at="<?= e((string)$compareAt) ?>">৳<?= number_format($price) ?></strong>
      <?php if ($compareAt > $price): ?>
        <del>৳<?= number_format($compareAt) ?></del>
        <span class="save-badge">Save ৳<?= number_format($savings) ?></span>
      <?php endif; ?>
    </div>
    <?php if ($variants): ?>
      <fieldset class="variant-picker">
        <legend>Choose an option</legend>
        <div class="variant-options">
          <?php foreach ($variants as $variant): ?>
            <?php $variantInputId = 'product-variant-' . (int)$variant['id']; ?>
            <input
              class="variant-radio"
              id="<?= e($variantInputId) ?>"
              name="product_variant"
              type="radio"
              value="<?= (int)$variant['id'] ?>"
              data-price="<?= e((string)$variant['price']) ?>"
              data-stock="<?= (int)$variant['stock'] ?>"
              data-name="<?= e($variant['name']) ?>"
              <?= (int)$variant['id'] === (int)$selectedVariant['id'] ? 'checked' : '' ?>
              <?= (int)$variant['stock'] < 1 ? 'disabled' : '' ?>
            >
            <label class="variant-option<?= (int)$variant['stock'] < 1 ? ' is-sold-out' : '' ?>" for="<?= e($variantInputId) ?>">
              <span><?= e($variant['name']) ?></span>
              <strong>৳<?= number_format((float)$variant['price']) ?></strong>
              <?php if ((int)$variant['stock'] < 1): ?><small>Sold out</small><?php endif; ?>
            </label>
          <?php endforeach; ?>
        </div>
      </fieldset>
    <?php endif; ?>
    <p id="product-stock" class="<?= $stock > 0 ? 'stock-available' : 'stock-empty' ?>">
      <?= $stock > 0 ? '✓ In stock (' . $stock . ' available) — ready to ship' : 'Currently out of stock' ?>
    </p>
    <?php if ($stock > 0 || $variants): ?>
      <div class="buy-row">
        <label for="product-quantity">Quantity</label>
        <input id="product-quantity" type="number" min="1" max="<?= max(1, min(20, $stock)) ?>" value="1">
        <button
          class="button button-primary add-to-cart"
          type="button"
          <?= $stock < 1 ? 'disabled' : '' ?>
          data-id="<?= (int)$product['id'] ?>"
          data-name="<?= e($product['name']) ?>"
          data-variant-id="<?= $selectedVariant ? (int)$selectedVariant['id'] : '' ?>"
          data-variant-name="<?= e($selectedVariant['name'] ?? '') ?>"
          data-price="<?= e((string)$price) ?>"
          data-image="<?= e(public_image_url($product['image_url'])) ?>"
          data-stock="<?= $stock ?>"
        ><?= $stock > 0 ? 'Add to bag' : 'Sold out' ?></button>
      </div>
    <?php endif; ?>
    <div class="product-description">
      <h2>Product details</h2>
      <p><?= nl2br(e($product['description'] ?: $product['short_description'])) ?></p>
    </div>
    <div class="delivery-note">
      <strong>Nationwide Cash on Delivery</strong>
      <span>Pay in cash when your parcel arrives. Delivery across Dhaka &amp; all Bangladesh districts.</span>
    </div>
  </div>
</section>
<?php if ($related): ?>
  <section class="section section-soft">
    <div class="container">
      <div class="section-heading">
        <div>
          <span class="eyebrow">More good finds</span>
          <h2>You may also like</h2>
        </div>
        <a class="text-link" href="<?= e(app_url('shop.php')) ?>">View all →</a>
      </div>
      <div class="product-grid">
        <?php foreach ($related as $cardProduct) { require dirname(__DIR__) . '/components/product-card.php'; } ?>
      </div>
    </div>
  </section>
<?php endif; ?>
<?php require dirname(__DIR__) . '/components/footer.php'; ?>
