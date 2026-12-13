<?php $footerSettings = site_settings(); ?>
</main>
<footer class="site-footer">
  <div class="container footer-grid">
    <div>
      <a class="brand footer-brand" href="<?= e(app_url('index.php')) ?>">
        <?php if ($footerSettings['site_logo_url'] !== ''): ?>
          <img class="brand-logo-full" src="<?= e(public_image_url($footerSettings['site_logo_url'])) ?>" alt="<?= e($footerSettings['brand_name']) ?>">
        <?php else: ?>
          <span class="brand-mark"><?= e(strtoupper(substr(trim((string)$footerSettings['brand_name']), 0, 1) ?: 'T')) ?></span>
          <span><?= e($footerSettings['brand_name']) ?><small><?= e($footerSettings['tagline']) ?></small></span>
        <?php endif; ?>
      </a>
      <p>Curated everyday essentials, smart gadgets, and thoughtful gifts delivered across Bangladesh with Cash on Delivery.</p>
      <?php if ($footerSettings['social_facebook'] !== '' || $footerSettings['social_instagram'] !== '' || $footerSettings['social_youtube'] !== ''): ?>
        <div class="footer-social" aria-label="Social media">
          <?php if ($footerSettings['social_facebook'] !== ''): ?>
            <a href="<?= e($footerSettings['social_facebook']) ?>" target="_blank" rel="noopener noreferrer" aria-label="Facebook">
              <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true"><path d="M13.5 22v-8h2.7l.4-3h-3.1V9.1c0-.9.3-1.5 1.6-1.5h1.6V4.9c-.3 0-1.3-.1-2.4-.1-2.4 0-4 1.4-4 4.1V11H7.7v3h2.6v8h3.2Z"/></svg>
            </a>
          <?php endif; ?>
          <?php if ($footerSettings['social_instagram'] !== ''): ?>
            <a href="<?= e($footerSettings['social_instagram']) ?>" target="_blank" rel="noopener noreferrer" aria-label="Instagram">
              <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/></svg>
            </a>
          <?php endif; ?>
          <?php if ($footerSettings['social_youtube'] !== ''): ?>
            <a href="<?= e($footerSettings['social_youtube']) ?>" target="_blank" rel="noopener noreferrer" aria-label="YouTube">
              <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true"><path d="M21.6 7.2a2.8 2.8 0 0 0-2-2C17.8 4.7 12 4.7 12 4.7s-5.8 0-7.6.5a2.8 2.8 0 0 0-2 2C2 9 2 12 2 12s0 3 .4 4.8a2.8 2.8 0 0 0 2 2c1.8.5 7.6.5 7.6.5s5.8 0 7.6-.5a2.8 2.8 0 0 0 2-2c.4-1.8.4-4.8.4-4.8s0-3-.4-4.8ZM10 15.2V8.8l5.5 3.2-5.5 3.2Z"/></svg>
            </a>
          <?php endif; ?>
        </div>
      <?php endif; ?>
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
<?php
$whatsappRaw = trim((string)($footerSettings['contact_whatsapp'] ?? ''));
$messengerRaw = trim((string)($footerSettings['contact_messenger'] ?? ''));
$emailRaw = trim((string)($footerSettings['contact_email'] ?? ''));
$whatsappHref = '';
if ($whatsappRaw !== '') {
    if (preg_match('#^https?://#i', $whatsappRaw)) {
        $whatsappHref = $whatsappRaw;
    } else {
        $digits = preg_replace('/\D+/', '', $whatsappRaw);
        if ($digits !== '') {
            if (strlen($digits) === 11 && str_starts_with($digits, '01')) {
                $digits = '88' . $digits;
            }
            $whatsappHref = 'https://wa.me/' . $digits;
        }
    }
}
$messengerHref = '';
if ($messengerRaw !== '') {
    $messengerHref = preg_match('#^https?://#i', $messengerRaw)
        ? $messengerRaw
        : 'https://m.me/' . ltrim($messengerRaw, '@/');
}
$mailHref = $emailRaw !== '' ? 'mailto:' . $emailRaw : '';
?>
<?php if ($whatsappHref !== '' || $messengerHref !== '' || $mailHref !== ''): ?>
  <aside class="floating-contact-dock" aria-label="Quick contact">
    <?php if ($whatsappHref !== ''): ?>
      <a class="dock-btn dock-whatsapp" href="<?= e($whatsappHref) ?>" target="_blank" rel="noopener noreferrer" aria-label="Chat on WhatsApp" title="WhatsApp">
        <svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm5.8 14.2c-.2.7-1.4 1.3-2 1.4-.5.1-1.2.1-1.9-.1-.4-.1-1-.3-1.8-.7-3.2-1.4-5.2-4.6-5.4-4.8-.2-.2-1.3-1.7-1.3-3.3 0-1.6.8-2.3 1.1-2.7.3-.3.6-.4.9-.4h.6c.2 0 .5 0 .7.6.3.6.9 2.2 1 2.4.1.2.1.4 0 .6-.1.2-.2.4-.4.6-.2.2-.4.4-.5.6-.2.2-.4.4-.2.7.2.3.9 1.5 2 2.4 1.4 1.2 2.5 1.6 2.9 1.8.3.2.5.1.7-.1.2-.2.9-1.1 1.2-1.4.2-.3.5-.3.8-.2.3.1 2.1 1 2.5 1.2.3.2.6.3.7.4.1.2.1.8-.1 1.5Z"/></svg>
      </a>
    <?php endif; ?>
    <?php if ($messengerHref !== ''): ?>
      <a class="dock-btn dock-messenger" href="<?= e($messengerHref) ?>" target="_blank" rel="noopener noreferrer" aria-label="Chat on Messenger" title="Messenger">
        <svg viewBox="0 0 24 24" width="21" height="21" fill="currentColor" aria-hidden="true"><path d="M12 2C6.5 2 2 6.1 2 11.2c0 2.9 1.4 5.5 3.7 7.2V22l3.4-1.9c.9.3 1.9.4 2.9.4 5.5 0 10-4.1 10-9.2C22 6.1 17.5 2 12 2Zm1 12.4-2.5-2.7-5 2.7 5.5-5.8 2.5 2.7 5-2.7-5.5 5.8Z"/></svg>
      </a>
    <?php endif; ?>
    <?php if ($mailHref !== ''): ?>
      <a class="dock-btn dock-mail" href="<?= e($mailHref) ?>" aria-label="Send email" title="Email us">
        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
      </a>
    <?php endif; ?>
  </aside>
<?php endif; ?>
<script>window.TRUSTIFY = { productsApi: <?= json_encode(app_url('backend/api/products.php')) ?>, ordersApi: <?= json_encode(app_url('backend/api/orders.php')) ?>, couponsApi: <?= json_encode(app_url('backend/api/coupons.php')) ?>, contactApi: <?= json_encode(app_url('backend/api/contact.php')) ?>, trackApi: <?= json_encode(app_url('backend/api/track.php')) ?>, csrf: <?= json_encode(csrf_token()) ?>, delivery: { inside_dhaka: <?= (int)$settings['delivery_dhaka'] ?>, outside_dhaka: <?= (int)$settings['delivery_outside'] ?> } };</script>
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
