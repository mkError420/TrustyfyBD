<?php
require_once __DIR__ . '/_init.php';
$customer = current_customer();
if (!$customer) {
    header('Location: ' . app_url('account.php?next=checkout'));
    exit;
}
if (!customer_profile_complete($customer)) {
    header('Location: ' . app_url('account.php?next=checkout&complete=1'));
    exit;
}
$pageTitle = 'Secure checkout';
require dirname(__DIR__) . '/components/header.php';
?>
<section class="page-hero">
  <div class="container">
    <div class="breadcrumbs"><a href="<?= e(app_url('cart.php')) ?>">Cart</a> / <span>Checkout</span></div>
    <span class="eyebrow">Cash on delivery</span>
    <h1>Let’s get it to you.</h1>
    <p>Share your delivery details and pay in cash when your parcel arrives.</p>
  </div>
</section>
<section class="section container checkout-layout">
  <form id="checkout-form" class="form-card">
    <h2>Delivery details</h2>
    <div class="checkout-customer">
      <strong><?= e($customer['name']) ?></strong>
      <span><?= e($customer['phone']) ?></span>
      <span><?= e($customer['address']) ?></span>
      <a class="text-link" href="<?= e(app_url('account.php?next=checkout')) ?>">Update account details</a>
    </div>
    <div class="form-grid">
      <label class="form-field">Delivery area<select name="delivery_zone" id="delivery-zone"><option value="inside_dhaka">Inside Dhaka</option><option value="outside_dhaka">Outside Dhaka</option></select></label>
      <div class="form-field coupon-field">
        <label for="coupon-code">Coupon code (optional)</label>
        <div class="coupon-row">
          <input id="coupon-code" name="coupon_code" type="text" maxlength="40" placeholder="Enter coupon code" autocomplete="off">
          <button class="button button-outline" type="button" id="apply-coupon-btn">Apply</button>
          <button class="button button-ghost" type="button" id="remove-coupon-btn" hidden>Remove</button>
        </div>
        <small id="coupon-message" class="coupon-message" role="status"></small>
      </div>
    </div>
    <div class="payment-choice">
      <span class="payment-icon">৳</span>
      <span><strong>Cash on delivery</strong><small>Pay in cash when your order arrives at your doorstep.</small></span>
      <b>✓</b>
    </div>
    <div id="checkout-message" class="form-message" role="status"></div>
    <button class="button button-primary button-wide" type="submit">Place my order <span>→</span></button>
  </form>
  <aside class="cart-summary">
    <h2>Your order</h2>
    <div id="checkout-items" class="checkout-items">Loading cart…</div>
    <div class="summary-row"><span>Subtotal</span><strong id="checkout-subtotal">৳0</strong></div>
    <div class="summary-row coupon-discount-row" id="checkout-discount-row" hidden><span>Discount (<span id="checkout-coupon-label"></span>)</span><strong id="checkout-discount">-৳0</strong></div>
    <div class="summary-row"><span>Delivery</span><strong id="checkout-delivery">৳70</strong></div>
    <div class="summary-row summary-total"><span>Total</span><strong id="checkout-total">৳70</strong></div>
    <p class="summary-note">Final availability and pricing are verified securely when you place your order.</p>
  </aside>
</section>
<div id="order-success" class="success-overlay" hidden>
  <div class="success-card">
    <span class="success-icon">✓</span>
    <span class="eyebrow">Thank you for choosing us</span>
    <h2>Order placed successfully!</h2>
    <p>Your order code is <strong id="success-code"></strong>. Keep it handy to track your parcel.</p>
    <div class="success-actions">
      <a class="button button-outline" href="<?= e(app_url('shop.php')) ?>">Shop</a>
      <a class="button button-primary" href="<?= e(app_url('account.php')) ?>">View order</a>
    </div>
  </div>
</div>
<?php require dirname(__DIR__) . '/components/footer.php'; ?>
