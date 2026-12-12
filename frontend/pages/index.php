<?php
require_once __DIR__ . '/_init.php';
$pageTitle = site_settings()['brand_name'];
$pageDescription = site_settings()['seo_description'];
$categories = find_categories();
$featured = find_products(['limit' => 4, 'sort' => 'newest', 'featured' => true]);
if (!$featured) {
    $featured = find_products(['limit' => 4, 'sort' => 'newest']);
}
require dirname(__DIR__) . '/components/header.php';
?>
<section class="hero">
  <div class="container hero-inner">
    <div class="hero-copy"><span class="eyebrow light-eyebrow">A little more thoughtful</span><h1>Good finds.<br><em>Better everyday.</em></h1>
      <p>Discover clever gadgets and everyday essentials picked to make life a little easier.</p>
      <div class="hero-actions"><a class="button button-gold" href="<?= e(app_url('shop.php')) ?>">Explore the shop <span>→</span></a><span class="hero-note">Cash on delivery, nationwide</span></div>
    </div>
    <div class="hero-art" aria-hidden="true"><div class="hero-orbit"></div><div class="hero-card"><span>THE GOOD-FIND EDIT</span><strong>Small joys.<br>Smart prices.</strong><i>TRUSTIFYBD · EST. FOR EVERYDAY</i></div><div class="hero-sticker">Picked<br>with care</div></div>
  </div>
</section>
<section class="trust-strip"><div class="container trust-items"><div><span>✓</span><strong>Cash on delivery</strong><small>Pay when it arrives</small></div><div><span>◇</span><strong>Quality checked</strong><small>Thoughtful picks only</small></div><div><span>↗</span><strong>Nationwide delivery</strong><small>Across Bangladesh</small></div></div></section>
<section class="section container">
  <div class="section-heading"><div><span class="eyebrow">Find your kind of useful</span><h2>Explore collections</h2></div><a class="text-link" href="<?= e(app_url('shop.php')) ?>">Shop everything →</a></div>
  <div class="category-grid">
  <?php foreach ($categories as $index => $category): ?><a class="category-card category-tone-<?= $index % 4 ?>" href="<?= e(app_url('shop.php?category=' . rawurlencode($category['slug']))) ?>"><span class="category-icon"><?= ['✦', '◈', '↗', '☾'][$index % 4] ?></span><h3><?= e($category['name']) ?></h3><span><?= (int)$category['product_count'] ?> finds <b>→</b></span></a><?php endforeach; ?>
  </div>
</section>
<section class="section section-soft"><div class="container">
  <div class="section-heading"><div><span class="eyebrow">Handpicked for you</span><h2>Trending little finds</h2></div><a class="text-link" href="<?= e(app_url('shop.php')) ?>">View all products →</a></div>
  <div class="product-grid"><?php foreach ($featured as $cardProduct) { require dirname(__DIR__) . '/components/product-card.php'; } ?></div>
</div></section>
<section class="container combo-banner"><div><span class="eyebrow light-eyebrow">A little extra value</span><h2>Make your everyday<br>feel more sorted.</h2><p>Bundle a few thoughtful finds and make delivery count.</p><a class="button button-light" href="<?= e(app_url('shop.php')) ?>">Find your favorites →</a></div><div class="combo-art" aria-hidden="true"><span>GOOD<br>THINGS</span><b>+</b><span>SMART<br>PRICES</span></div></section>
<section class="newsletter section container"><div><span class="eyebrow">Stay in the know</span><h2>Good finds, occasionally.</h2><p>Have a question or want to hear from us? We’re always happy to help.</p></div><a class="button button-primary" href="<?= e(app_url('contact.php')) ?>">Say hello →</a></section>
<?php require dirname(__DIR__) . '/components/footer.php'; ?>
