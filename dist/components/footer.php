</main>
<footer class="site-footer">
  <div class="container footer-grid">
    <div><a class="brand footer-brand" href="<?= e(app_url('index.php')) ?>"><span class="brand-mark">T</span><span><?= e(site_settings()['brand_name']) ?><small><?= e(site_settings()['tagline']) ?></small></span></a><p>Unique finds for everyday life, with thoughtful service across Bangladesh.</p></div>
    <div><h3>Explore</h3><a href="<?= e(app_url('shop.php')) ?>">Shop all</a><a href="<?= e(app_url('about.php')) ?>">About us</a><a href="<?= e(app_url('contact.php')) ?>">Contact</a></div>
    <div><h3>Need a hand?</h3><a href="<?= e(app_url('track-order.php')) ?>">Track your order</a><a href="<?= e(app_url('cart.php')) ?>">Your cart</a><p>Cash on delivery available nationwide.</p></div>
  </div>
  <div class="container copyright">© <?= date('Y') ?> <?= e(site_settings()['brand_name']) ?>. Made for Bangladesh.</div>
</footer>
<script>window.TRUSTIFY = { productsApi: <?= json_encode(app_url('backend/api/products.php')) ?>, ordersApi: <?= json_encode(app_url('backend/api/orders.php')) ?>, contactApi: <?= json_encode(app_url('backend/api/contact.php')) ?>, trackApi: <?= json_encode(app_url('backend/api/track.php')) ?>, csrf: <?= json_encode(csrf_token()) ?>, delivery: { inside_dhaka: <?= (int)$settings['delivery_dhaka'] ?>, outside_dhaka: <?= (int)$settings['delivery_outside'] ?> } };</script>
<script src="<?= e(asset_url('js/api.js')) ?>" defer></script>
<script src="<?= e(asset_url('js/cart.js')) ?>" defer></script>
<script src="<?= e(asset_url('js/app.js')) ?>" defer></script>
<script src="<?= e(asset_url('js/shop.js')) ?>" defer></script>
<script src="<?= e(asset_url('js/product.js')) ?>" defer></script>
<script src="<?= e(asset_url('js/checkout.js')) ?>" defer></script>
<script src="<?= e(asset_url('js/seo.js')) ?>" defer></script>
</body>
</html>
