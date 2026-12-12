<?php
require_once __DIR__ . '/_init.php';
$pageTitle = site_settings()['brand_name'];
$pageDescription = site_settings()['seo_description'];
$categories = find_categories();
$featured = find_products(['limit' => 8, 'sort' => 'newest', 'featured' => true]);
if (!$featured) {
    $featured = find_products(['limit' => 8, 'sort' => 'newest']);
}
require dirname(__DIR__) . '/components/header.php';
?>
<section class="hero">
  <div class="container hero-inner">
    <div class="hero-copy">
      <span class="eyebrow light-eyebrow">Curated Dark &amp; Gold Collection</span>
      <h1>Elevated finds.<br><em>Built for everyday.</em></h1>
      <p>Discover smart gadgets, refined accessories, and daily essentials handpicked for quality, value, and reliable delivery across Bangladesh.</p>
      <div class="hero-actions">
        <a class="button button-gold" href="<?= e(app_url('shop.php')) ?>">Explore the shop <span>→</span></a>
        <a class="button button-ghost" href="<?= e(app_url('track-order.php')) ?>">Track order</a>
      </div>
      <div class="hero-meta">
        <span><b>✓</b> Cash on delivery</span>
        <span><b>✦</b> Quality verified</span>
        <span><b>↗</b> Nationwide shipping</span>
      </div>
    </div>
    <div class="hero-art" aria-hidden="true">
      <div class="hero-orbit"></div>
      <div class="hero-card">
        <span>THE TRUSTIFYBD EDIT</span>
        <strong>Smart picks.<br>Honest prices.</strong>
        <i>CURATED FOR BANGLADESH · COD READY</i>
      </div>
      <div class="hero-sticker">Picked<br>with care</div>
    </div>
  </div>
</section>

<section class="trust-strip">
  <div class="container trust-items">
    <div>
      <span>✓</span>
      <strong>Cash on delivery</strong>
      <small>Pay safely when your parcel arrives</small>
    </div>
    <div>
      <span>◇</span>
      <strong>Quality checked</strong>
      <small>Every item inspected before dispatch</small>
    </div>
    <div>
      <span>↗</span>
      <strong>Nationwide delivery</strong>
      <small>Inside Dhaka &amp; all districts</small>
    </div>
  </div>
</section>

<section class="section container">
  <div class="section-heading">
    <div>
      <span class="eyebrow">Browse by collection</span>
      <h2>Explore collections</h2>
    </div>
    <a class="text-link" href="<?= e(app_url('shop.php')) ?>">Shop everything →</a>
  </div>
  <div class="category-grid">
    <?php foreach ($categories as $index => $category): ?>
      <a class="category-card category-tone-<?= $index % 4 ?>" href="<?= e(app_url('shop.php?category=' . rawurlencode($category['slug']))) ?>">
        <span class="category-icon"><?= ['✦', '◈', '↗', '☾'][$index % 4] ?></span>
        <h3><?= e($category['name']) ?></h3>
        <span><?= (int)$category['product_count'] ?> finds <b>→</b></span>
      </a>
    <?php endforeach; ?>
  </div>
</section>

<section class="section section-soft">
  <div class="container">
    <div class="section-heading">
      <div>
        <span class="eyebrow">Handpicked for you</span>
        <h2>Trending finds</h2>
      </div>
      <a class="text-link" href="<?= e(app_url('shop.php')) ?>">View all products →</a>
    </div>
    <div class="product-grid">
      <?php foreach ($featured as $cardProduct) { require dirname(__DIR__) . '/components/product-card.php'; } ?>
    </div>
  </div>
</section>

<section class="container combo-banner">
  <div>
    <span class="eyebrow light-eyebrow">Smart value</span>
    <h2>Bundle your favorites.<br>Save on delivery.</h2>
    <p>Add multiple essentials in one order and pay a single flat delivery fee anywhere in Bangladesh.</p>
    <a class="button button-gold" href="<?= e(app_url('shop.php')) ?>">Browse all finds →</a>
  </div>
  <div class="combo-art" aria-hidden="true">
    <span>CURATED<br>FINDS</span>
    <b>+</b>
    <span>SMART<br>PRICES</span>
  </div>
</section>

<section class="container newsletter">
  <div>
    <span class="eyebrow">Need assistance?</span>
    <h2>Questions before you order?</h2>
    <p>Reach out to our support team anytime or track an existing parcel online.</p>
  </div>
  <a class="button button-primary" href="<?= e(app_url('contact.php')) ?>">Contact support →</a>
</section>
<?php require dirname(__DIR__) . '/components/footer.php'; ?>
