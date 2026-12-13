<?php
require_once __DIR__ . '/_init.php';
$pageTitle = site_settings()['brand_name'];
$pageDescription = site_settings()['seo_description'];
$categories = find_categories();
$featured = find_products(['limit' => 1, 'sort' => 'newest', 'featured' => true]);
if (!$featured) {
    $featured = find_products(['limit' => 1, 'sort' => 'newest']);
}
$heroProduct = $featured[0] ?? null;
$totalProducts = product_count();
$productPages = (int)ceil($totalProducts / 48);
$productsByCategory = [];
for ($page = 1; $page <= $productPages; $page++) {
    foreach (find_products(['limit' => 48, 'page' => $page, 'sort' => 'newest']) as $homeProduct) {
        $categorySlug = (string)($homeProduct['category_slug'] ?? '');
        $productsByCategory[$categorySlug][] = $homeProduct;
    }
}
$uncategorizedProducts = $productsByCategory[''] ?? [];
require dirname(__DIR__) . '/components/header.php';
?>
<section class="hero">
  <div class="container hero-inner">
    <div class="hero-copy">
      <span class="eyebrow light-eyebrow">A little more thought in the everyday</span>
      <h1>Good things,<br><em>chosen well.</em></h1>
      <p>Useful pieces for home, travel and all the in-between. We look for the things you’ll reach for again and again — at prices that feel right.</p>
      <div class="hero-actions">
        <a class="button button-gold" href="<?= e(app_url('shop.php')) ?>">Find your next favourite <span>→</span></a>
        <a class="hero-secondary-link" href="<?= e(app_url('about.php')) ?>">A note about us</a>
      </div>
      <div class="hero-meta">
        <span><b>01</b> Chosen with care</span>
        <span><b>02</b> Delivered nationwide</span>
      </div>
    </div>
    <?php if ($heroProduct): ?>
      <a class="hero-art" href="<?= e(app_url('product.php?slug=' . rawurlencode($heroProduct['slug']))) ?>" aria-label="Discover <?= e($heroProduct['name']) ?>">
        <img src="<?= e(public_image_url($heroProduct['image_url'])) ?>" alt="<?= e($heroProduct['name']) ?>" width="900" height="1000">
        <span class="hero-art-note"><small>ON OUR SHELF</small><strong><?= e($heroProduct['name']) ?></strong><span>Take a closer look ↗</span></span>
        <span class="hero-image-index">A find worth keeping · No. 01</span>
      </a>
    <?php else: ?>
      <div class="hero-art hero-art-empty"><span>Everyday things,<br>chosen well.</span></div>
    <?php endif; ?>
  </div>
</section>

<?php $collectionIndex = 0; ?>
<?php foreach ($categories as $category): ?>
  <?php $categoryProducts = $productsByCategory[(string)$category['slug']] ?? []; ?>
  <?php if ($categoryProducts): ?>
    <?php $collectionIndex++; ?>
    <section class="section category-products-section<?= $collectionIndex % 2 ? '' : ' section-soft' ?>">
      <div class="container">
        <div class="section-heading">
          <div>
            <span class="eyebrow">COLLECTION <?= str_pad((string)$collectionIndex, 2, '0', STR_PAD_LEFT) ?></span>
            <h2><?= e($category['name']) ?></h2>
          </div>
          <a class="text-link" href="<?= e(app_url('shop.php?category=' . rawurlencode($category['slug']))) ?>">Shop this collection →</a>
        </div>
        <div class="product-grid">
          <?php foreach ($categoryProducts as $cardProduct) { require dirname(__DIR__) . '/components/product-card.php'; } ?>
        </div>
      </div>
    </section>
  <?php endif; ?>
<?php endforeach; ?>

<?php if ($uncategorizedProducts): ?>
  <section class="section category-products-section section-soft">
    <div class="container">
      <div class="section-heading">
        <div><span class="eyebrow">MORE TO DISCOVER</span><h2>Other finds</h2></div>
        <a class="text-link" href="<?= e(app_url('shop.php')) ?>">Shop everything →</a>
      </div>
      <div class="product-grid">
        <?php foreach ($uncategorizedProducts as $cardProduct) { require dirname(__DIR__) . '/components/product-card.php'; } ?>
      </div>
    </div>
  </section>
<?php endif; ?>

<section class="container maker-note">
  <div class="maker-note-number">A small<br>promise.</div>
  <div>
    <span class="eyebrow">The way we see it</span>
    <h2>Fewer things. Better picked.</h2>
    <p>We’re not here to fill a warehouse. We’re here to find practical, well-priced pieces that make an ordinary day a little easier — and send them to your door.</p>
  </div>
  <a class="text-link" href="<?= e(app_url('about.php')) ?>">More about TrustifyBD ↗</a>
</section>
<?php require dirname(__DIR__) . '/components/footer.php'; ?>
