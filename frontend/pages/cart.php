<?php
require_once __DIR__ . '/_init.php';
$pageTitle = 'Your cart';
require dirname(__DIR__) . '/components/header.php';
?>
<section class="page-hero"><div class="container"><span class="eyebrow">Almost there</span><h1>Your cart</h1><p>Your good finds, all in one place.</p></div></section>
<section class="section container cart-layout">
  <div id="cart-items" class="cart-items" aria-live="polite"><p class="muted">Loading your cart…</p></div>
  <aside class="cart-summary"><h2>Order summary</h2><div class="summary-row"><span>Subtotal</span><strong id="cart-subtotal">৳0</strong></div><p class="summary-note">Delivery is calculated at checkout based on your location.</p><a id="cart-checkout" class="button button-primary button-wide" href="<?= e(app_url('checkout.php')) ?>">Continue to checkout</a><a class="text-link back-shop" href="<?= e(app_url('shop.php')) ?>">← Keep exploring</a></aside>
</section>
<?php require dirname(__DIR__) . '/components/footer.php'; ?>
