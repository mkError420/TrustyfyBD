<?php
require_once __DIR__ . '/_init.php';
$pageTitle = site_settings()['brand_name'];
$pageDescription = site_settings()['seo_description'];
$categories = find_categories();
$hero = hero_section_data();
$heroSlides = $hero['slides'];
if (!$heroSlides) {
    $featured = find_products(['limit' => 4, 'sort' => 'newest', 'featured' => true]);
    if (!$featured) {
        $featured = find_products(['limit' => 4, 'sort' => 'newest']);
    }
    foreach ($featured as $idx => $prod) {
        $heroSlides[] = [
            'image_url' => (string)$prod['image_url'],
            'badge' => 'A find worth keeping · No. ' . str_pad((string)($idx + 1), 2, '0', STR_PAD_LEFT),
            'kicker' => 'ON OUR SHELF',
            'title' => (string)$prod['name'],
            'link_label' => 'Take a closer look ↗',
            'link_url' => 'product.php?slug=' . rawurlencode((string)$prod['slug']),
        ];
    }
}
$heroTitleLines = preg_split('/\R/', trim($hero['hero_title'])) ?: ['Good things,', 'chosen well.'];
$heroCtaHref = preg_match('#^https?://#i', $hero['hero_cta_url']) ? $hero['hero_cta_url'] : app_url(ltrim($hero['hero_cta_url'], '/'));
$heroSecHref = preg_match('#^https?://#i', $hero['hero_secondary_url']) ? $hero['hero_secondary_url'] : app_url(ltrim($hero['hero_secondary_url'], '/'));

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
      <span class="eyebrow light-eyebrow"><?= e($hero['hero_eyebrow']) ?></span>
      <h1>
        <?php foreach ($heroTitleLines as $lineIdx => $line): ?>
          <?php if ($lineIdx > 0): ?><br><?php endif; ?>
          <?php if ($lineIdx === count($heroTitleLines) - 1 && count($heroTitleLines) > 1): ?>
            <em><?= e($line) ?></em>
          <?php else: ?>
            <?= e($line) ?>
          <?php endif; ?>
        <?php endforeach; ?>
      </h1>
      <p><?= e($hero['hero_subtitle']) ?></p>
      <div class="hero-actions">
        <a class="button button-gold" href="<?= e($heroCtaHref) ?>"><?= e($hero['hero_cta_label']) ?> <span>→</span></a>
        <a class="hero-secondary-link" href="<?= e($heroSecHref) ?>"><?= e($hero['hero_secondary_label']) ?></a>
      </div>
      <div class="hero-meta">
        <span><b><?= e($hero['hero_meta_1_num']) ?></b> <?= e($hero['hero_meta_1_text']) ?></span>
        <span><b><?= e($hero['hero_meta_2_num']) ?></b> <?= e($hero['hero_meta_2_text']) ?></span>
      </div>
    </div>
    <?php if ($heroSlides): ?>
      <div class="hero-art hero-art-carousel" data-hero-carousel data-autoplay="<?= (int)$hero['hero_autoplay_ms'] ?>">
        <div class="hero-carousel-viewport">
          <div class="hero-carousel-track">
            <?php foreach ($heroSlides as $slide): ?>
              <?php $slideHref = preg_match('#^https?://#i', (string)$slide['link_url']) ? (string)$slide['link_url'] : app_url(ltrim((string)$slide['link_url'], '/')); ?>
              <a class="hero-carousel-slide" href="<?= e($slideHref) ?>" aria-label="Discover <?= e((string)$slide['title']) ?>">
                <img src="<?= e(public_image_url((string)$slide['image_url'])) ?>" alt="<?= e((string)$slide['title']) ?>" width="900" height="1000">
                <?php if (!empty($slide['title']) || !empty($slide['link_label'])): ?>
                  <span class="hero-art-note">
                    <?php if (!empty($slide['kicker'])): ?><small><?= e((string)$slide['kicker']) ?></small><?php endif; ?>
                    <?php if (!empty($slide['title'])): ?><strong><?= e((string)$slide['title']) ?></strong><?php endif; ?>
                    <?php if (!empty($slide['link_label'])): ?><span><?= e((string)$slide['link_label']) ?></span><?php endif; ?>
                  </span>
                <?php endif; ?>
                <?php if (!empty($slide['badge'])): ?>
                  <span class="hero-image-index"><?= e((string)$slide['badge']) ?></span>
                <?php endif; ?>
              </a>
            <?php endforeach; ?>
          </div>
        </div>
        <?php if (count($heroSlides) > 1): ?>
          <button class="hero-carousel-btn prev" type="button" data-hero-prev aria-label="Previous slide">‹</button>
          <button class="hero-carousel-btn next" type="button" data-hero-next aria-label="Next slide">›</button>
          <div class="hero-carousel-dots" aria-label="Slide navigation">
            <?php foreach ($heroSlides as $dotIdx => $slide): ?>
              <button type="button" class="<?= $dotIdx === 0 ? 'is-active' : '' ?>" data-hero-dot="<?= $dotIdx ?>" aria-label="Go to slide <?= $dotIdx + 1 ?>"></button>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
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
