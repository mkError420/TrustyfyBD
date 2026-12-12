<?php
require_once __DIR__ . '/_init.php';
$product = find_product(trim((string)($_GET['slug'] ?? '')));
if (!$product) {
    http_response_code(404);
    $pageTitle = 'Product not found';
    require dirname(__DIR__) . '/components/header.php';
    echo '<section class="container section empty-state"><h1>We could not find that product.</h1><a class="button button-primary" href="' . e(app_url('shop.php')) . '">Back to the shop</a></section>';
    require dirname(__DIR__) . '/components/footer.php';
    exit;
}
$pageTitle = $product['name'];
$pageDescription = $product['short_description'];
$related = find_products(['category' => $product['category_slug'], 'limit' => 4]);
$related = array_values(array_filter($related, static fn($item) => (int)$item['id'] !== (int)$product['id']));
require dirname(__DIR__) . '/components/header.php';
$origin = site_origin();
$canonical = $origin . app_url('product.php?slug=' . rawurlencode($product['slug']));
echo json_ld(['@context' => 'https://schema.org', '@type' => 'Product', 'name' => $product['name'], 'image' => [public_image_url($product['image_url'])], 'description' => $product['short_description'], 'sku' => (string)$product['id'], 'offers' => ['@type' => 'Offer', 'priceCurrency' => 'BDT', 'price' => number_format((float)$product['price'], 2, '.', ''), 'availability' => (int)$product['stock'] > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock', 'url' => $canonical]]);
echo json_ld(['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $origin . app_url('index.php')],
    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Shop', 'item' => $origin . app_url('shop.php')],
    ['@type' => 'ListItem', 'position' => 3, 'name' => $product['name'], 'item' => $canonical],
]]);
?>
<section class="container product-detail section">
  <div class="product-main-image"><img src="<?= e(public_image_url($product['image_url'])) ?>" alt="<?= e($product['name']) ?>" width="900" height="900"></div>
  <div class="product-info"><div class="breadcrumbs"><a href="<?= e(app_url('index.php')) ?>">Home</a> / <a href="<?= e(app_url('shop.php?category=' . rawurlencode($product['category_slug'] ?? ''))) ?>"><?= e($product['category_name'] ?? 'Shop') ?></a></div>
    <span class="eyebrow"><?= e($product['category_name'] ?? 'TrustifyBD find') ?></span><h1><?= e($product['name']) ?></h1><p class="detail-short"><?= e($product['short_description']) ?></p>
    <div class="detail-price"><strong>৳<?= number_format((float)$product['price']) ?></strong><?php if ($product['compare_at_price']): ?><del>৳<?= number_format((float)$product['compare_at_price']) ?></del><?php endif; ?></div>
    <p class="<?= (int)$product['stock'] > 0 ? 'stock-available' : 'stock-empty' ?>"><?= (int)$product['stock'] > 0 ? '✓ In stock — ready to make yours' : 'Currently out of stock' ?></p>
    <?php if ((int)$product['stock'] > 0): ?><div class="buy-row"><label for="product-quantity">Quantity</label><input id="product-quantity" type="number" min="1" max="<?= min(20, (int)$product['stock']) ?>" value="1"><button class="button button-primary add-to-cart" type="button" data-id="<?= (int)$product['id'] ?>" data-name="<?= e($product['name']) ?>" data-price="<?= e((string)$product['price']) ?>" data-image="<?= e(public_image_url($product['image_url'])) ?>" data-stock="<?= (int)$product['stock'] ?>">Add to cart</button></div><?php endif; ?>
    <div class="product-description"><h2>A little more about it</h2><p><?= nl2br(e($product['description'] ?: $product['short_description'])) ?></p></div>
    <div class="delivery-note"><strong>Easy, reliable delivery</strong><span>Cash on delivery available. Delivery across Bangladesh.</span></div>
  </div>
</section>
<?php if ($related): ?><section class="section section-soft"><div class="container"><div class="section-heading"><div><span class="eyebrow">More good finds</span><h2>You may also like</h2></div></div><div class="product-grid"><?php foreach ($related as $cardProduct) { require dirname(__DIR__) . '/components/product-card.php'; } ?></div></div></section><?php endif; ?>
<?php require dirname(__DIR__) . '/components/footer.php'; ?>
