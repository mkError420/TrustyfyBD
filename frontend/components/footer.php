</main>
<footer class="site-footer">
  <div class="container footer-grid">
    <div>
      <a class="brand footer-brand" href="<?= e(app_url('index.php')) ?>">
        <span class="brand-mark">T</span>
        <span><?= e(site_settings()['brand_name']) ?><small><?= e(site_settings()['tagline']) ?></small></span>
      </a>
      <p>Curated everyday essentials, smart gadgets, and thoughtful gifts delivered across Bangladesh with Cash on Delivery.</p>
    </div>
    <div>
      <h3>Explore</h3>
      <a href="<?= e(app_url('shop.php')) ?>">Shop all products</a>
      <a href="<?= e(app_url('about.php')) ?>">About us</a>
      <a href="<?= e(app_url('contact.php')) ?>">Contact support</a>
    </div>
    <div>
      <h3>Customer care</h3>
      <a href="<?= e(app_url('track-order.php')) ?>">Track your order</a>
      <a href="<?= e(app_url('cart.php')) ?>">Your cart</a>
      <p>Nationwide Cash on Delivery</p>
    </div>
  </div>
  <div class="container copyright">
    <span>© <?= date('Y') ?> <?= e(site_settings()['brand_name']) ?>. All rights reserved.</span>
    <span>Cash on Delivery · Made for Bangladesh · <button class="footer-cookie-link" id="cookie-info-link" type="button">Cookie information</button></span>
  </div>
</footer>
<div class="cart-drawer-overlay" data-cart-drawer-overlay hidden></div>
<aside
  class="cart-drawer"
  id="cart-drawer"
  role="dialog"
  aria-modal="true"
  aria-labelledby="cart-drawer-title"
  aria-hidden="true"
  inert
>
  <header class="cart-drawer-header">
    <div>
      <span class="eyebrow">YOUR BAG</span>
      <h2 id="cart-drawer-title">Shopping cart <span data-cart-drawer-count>(0)</span></h2>
    </div>
    <button class="cart-drawer-close" type="button" data-cart-drawer-close aria-label="Close shopping cart">×</button>
  </header>
  <div class="cart-drawer-items" data-cart-drawer-items aria-live="polite">
    <p class="cart-drawer-loading">Your bag is empty.</p>
  </div>
  <footer class="cart-drawer-footer">
    <div class="cart-drawer-subtotal"><span>Subtotal</span><strong data-cart-drawer-subtotal>৳0</strong></div>
    <p>Delivery fee is calculated at checkout based on your delivery zone.</p>
    <a class="button button-primary button-wide is-disabled" data-cart-drawer-checkout aria-disabled="true" tabindex="-1" href="<?= e(app_url('checkout.php')) ?>">Continue to checkout →</a>
    <a class="button button-ghost button-wide" href="<?= e(app_url('cart.php')) ?>">View full cart</a>
  </footer>
</aside>
<aside class="cookie-notice" id="cookie-notice" role="region" aria-label="Cookie information" hidden>
  <div class="cookie-notice-copy">
    <span class="eyebrow">A note on cookies</span>
    <h2>Cookies, kept simple.</h2>
    <p>Essential cookies help secure your session and keep checkout working. Your basket stays in this browser. We don’t use advertising or analytics cookies.</p>
    <details>
      <summary>What does this site store?</summary>
      <p>A session cookie supports secure store and admin requests. A small preference cookie remembers your choice for up to 12 months.</p>
    </details>
    <p class="cookie-notice-error" id="cookie-notice-error" role="alert" hidden>Your browser couldn’t save this preference. Check your cookie settings and try again.</p>
  </div>
  <button class="button button-primary cookie-accept" id="cookie-accept" type="button">Accept cookies</button>
</aside>
<script>window.TRUSTIFY = { productsApi: <?= json_encode(app_url('backend/api/products.php')) ?>, ordersApi: <?= json_encode(app_url('backend/api/orders.php')) ?>, contactApi: <?= json_encode(app_url('backend/api/contact.php')) ?>, trackApi: <?= json_encode(app_url('backend/api/track.php')) ?>, csrf: <?= json_encode(csrf_token()) ?>, delivery: { inside_dhaka: <?= (int)$settings['delivery_dhaka'] ?>, outside_dhaka: <?= (int)$settings['delivery_outside'] ?> } };</script>
<script src="<?= e(asset_url('js/api.js')) ?>" defer></script>
<script src="<?= e(asset_url('js/cart.js')) ?>" defer></script>
<script src="<?= e(asset_url('js/app.js')) ?>" defer></script>
<script src="<?= e(asset_url('js/shop.js')) ?>" defer></script>
<script src="<?= e(asset_url('js/product.js')) ?>" defer></script>
<script src="<?= e(asset_url('js/checkout.js')) ?>" defer></script>
<script src="<?= e(asset_url('js/seo.js')) ?>" defer></script>
<script src="<?= e(asset_url('js/cookie-consent.js')) ?>" defer></script>
</body>
</html>
