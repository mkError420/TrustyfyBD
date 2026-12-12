<?php
require_once __DIR__ . '/_init.php';
$pageTitle = 'Your cart';
require dirname(__DIR__) . '/components/header.php';
?>
<section class="page-hero">
  <div class="container">
    <div class="breadcrumbs"><a href="<?= e(app_url('index.php')) ?>">Home</a> / <span>Cart</span></div>
    <span class="eyebrow">Almost there</span>
    <h1>Your cart</h1>
    <p>Review your selected items before proceeding to Cash on Delivery checkout.</p>
  </div>
</section>
<section class="section container cart-layout">
  <div id="cart-items" class="cart-items" aria-live="polite">
    <p class="muted">Loading your cart…</p>
  </div>
  <aside class="cart-summary">
    <h2>Order summary</h2>
    <div class="summary-row">
      <span>Subtotal</span>
      <strong id="cart-subtotal">৳0</strong>
    </div>
    <p class="summary-note">Delivery fee is calculated at checkout based on your delivery zone.</p>
    <a id="cart-checkout" class="button button-primary button-wide" href="<?= e(app_url('checkout.php')) ?>">Continue to checkout →</a>
    <a class="text-link back-shop" href="<?= e(app_url('shop.php')) ?>">← Keep exploring</a>
  </aside>
</section>
<?php require dirname(__DIR__) . '/components/footer.php'; ?>
