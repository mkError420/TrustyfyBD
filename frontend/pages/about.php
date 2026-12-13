<?php
require_once __DIR__ . '/_init.php';
$settings = site_settings();
$about = about_page_data();
$pageTitle = 'About ' . $settings['brand_name'];
$pageDescription = $about['about_hero_subtitle'];

$storeStats = null;
if ($about['about_show_stats'] === '1') {
    $storeStats = db()->query(
        "SELECT (SELECT COUNT(*) FROM products WHERE is_active = 1) AS active_products, (SELECT COUNT(*) FROM categories) AS total_collections, (SELECT COUNT(*) FROM orders WHERE status <> 'Cancelled') AS fulfilled_orders"
    )->fetch();
}

$storyParagraphs = preg_split('/\R{2,}/', trim($about['about_story_body'])) ?: [];
$ctaHref = preg_match('#^https?://#i', $about['about_cta_url'])
    ? $about['about_cta_url']
    : app_url(ltrim($about['about_cta_url'], '/'));
$brandInitial = strtoupper(substr(trim((string)$settings['brand_name']), 0, 1) ?: 'T');

require dirname(__DIR__) . '/components/header.php';
?>
<section class="page-hero">
  <div class="container">
    <div class="breadcrumbs"><a href="<?= e(app_url('index.php')) ?>">Home</a> / <span>About</span></div>
    <span class="eyebrow"><?= e($about['about_eyebrow']) ?></span>
    <h1><?= nl2br(e($about['about_hero_title'])) ?></h1>
    <p><?= e($about['about_hero_subtitle']) ?></p>
  </div>
</section>

<section class="section container about-grid">
  <?php if ($about['about_image_url'] !== ''): ?>
    <div class="about-media">
      <img src="<?= e(public_image_url($about['about_image_url'])) ?>" alt="<?= e($about['about_story_title']) ?>" loading="lazy">
    </div>
  <?php else: ?>
    <div class="about-mark"><?= e($brandInitial) ?><span>✦</span></div>
  <?php endif; ?>
  <div>
    <span class="eyebrow"><?= e($about['about_story_eyebrow']) ?></span>
    <h2><?= e($about['about_story_title']) ?></h2>
    <?php foreach ($storyParagraphs as $paragraph): ?>
      <p><?= nl2br(e(trim($paragraph))) ?></p>
    <?php endforeach; ?>
    <div class="about-actions">
      <a class="button button-primary" href="<?= e($ctaHref) ?>"><?= e($about['about_cta_label']) ?></a>
      <a class="button button-secondary" href="<?= e(app_url('track-order.php')) ?>">Track an order</a>
    </div>
  </div>
</section>

<?php if ($storeStats): ?>
  <section class="section container about-stats-wrap">
    <div class="about-stats">
      <article>
        <span>Curated finds</span>
        <strong><?= (int)$storeStats['active_products'] ?>+</strong>
      </article>
      <article>
        <span>Collections</span>
        <strong><?= (int)$storeStats['total_collections'] ?></strong>
      </article>
      <article>
        <span>Orders placed</span>
        <strong><?= (int)$storeStats['fulfilled_orders'] ?>+</strong>
      </article>
      <article>
        <span>Delivery across BD</span>
        <strong>৳<?= number_format((float)$settings['delivery_dhaka']) ?> / ৳<?= number_format((float)$settings['delivery_outside']) ?></strong>
      </article>
    </div>
  </section>
<?php endif; ?>

<section class="section section-soft">
  <div class="container three-points">
    <article><span>01</span><h3><?= e($about['about_pillar_1_title']) ?></h3><p><?= e($about['about_pillar_1_text']) ?></p></article>
    <article><span>02</span><h3><?= e($about['about_pillar_2_title']) ?></h3><p><?= e($about['about_pillar_2_text']) ?></p></article>
    <article><span>03</span><h3><?= e($about['about_pillar_3_title']) ?></h3><p><?= e($about['about_pillar_3_text']) ?></p></article>
  </div>
</section>

<?php if ($about['faqs']): ?>
  <section class="section container about-faq-section">
    <div class="about-faq-head">
      <span class="eyebrow">Questions &amp; answers</span>
      <h2>Everything you should know.</h2>
    </div>
    <div class="about-faq-list">
      <?php foreach ($about['faqs'] as $index => $faq): ?>
        <details class="about-faq-item" <?= $index === 0 ? 'open' : '' ?>>
          <summary><?= e($faq['q']) ?></summary>
          <p><?= nl2br(e($faq['a'])) ?></p>
        </details>
      <?php endforeach; ?>
    </div>
  </section>
<?php endif; ?>

<section class="section container">
  <div class="about-support-card">
    <div>
      <h2><?= e($about['about_support_title']) ?></h2>
      <p><?= e($about['about_support_text']) ?></p>
    </div>
    <div class="about-actions">
      <a class="button button-primary" href="<?= e(app_url('shop.php')) ?>">Browse shop</a>
      <a class="button button-secondary" href="<?= e(app_url('contact.php')) ?>">Contact support</a>
    </div>
  </div>
</section>
<?php require dirname(__DIR__) . '/components/footer.php'; ?>
