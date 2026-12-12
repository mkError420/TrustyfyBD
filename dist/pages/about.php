<?php
require_once __DIR__ . '/_init.php';
$pageTitle = 'About TrustifyBD';
require dirname(__DIR__) . '/components/header.php';
?>
<section class="page-hero">
  <div class="container">
    <div class="breadcrumbs"><a href="<?= e(app_url('index.php')) ?>">Home</a> / <span>About</span></div>
    <span class="eyebrow">A little about us</span>
    <h1>Useful things.<br>Thoughtfully found.</h1>
    <p>We believe the best finds are the ones that make everyday life feel sharper, simpler, and more reliable.</p>
  </div>
</section>
<section class="section container about-grid">
  <div class="about-mark">T<span>✦</span></div>
  <div>
    <span class="eyebrow">Our promise</span>
    <h2>Good value should feel effortless.</h2>
    <p>TrustifyBD brings together clever gadgets, everyday accessories, and lifestyle essentials chosen with care. We keep the experience simple: clear prices, responsive service, and Cash on Delivery for customers across Bangladesh.</p>
    <p>Every order is handled by real people who inspect and pack your items before dispatch. We’re growing one thoughtful pick and one happy customer at a time.</p>
    <a class="button button-primary" href="<?= e(app_url('shop.php')) ?>">Explore our finds →</a>
  </div>
</section>
<section class="section section-soft">
  <div class="container three-points">
    <article><span>01</span><h3>Considered picks</h3><p>Useful, versatile finds curated for everyday durability and value.</p></article>
    <article><span>02</span><h3>Clear and simple</h3><p>Upfront pricing, transparent delivery fees, and straightforward COD checkout.</p></article>
    <article><span>03</span><h3>Here to help</h3><p>Friendly local support from order placement to doorstep delivery.</p></article>
  </div>
</section>
<?php require dirname(__DIR__) . '/components/footer.php'; ?>
