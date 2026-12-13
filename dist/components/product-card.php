<?php
$cardProduct = $cardProduct ?? [];
$productHref = app_url('product.php?slug=' . rawurlencode((string)$cardProduct['slug']));
$price = (float)($cardProduct['price'] ?? 0);
$compareAt = !empty($cardProduct['compare_at_price']) ? (float)$cardProduct['compare_at_price'] : 0;
$discountPercent = ($compareAt > $price && $compareAt > 0) ? (int)round((($compareAt - $price) / $compareAt) * 100) : 0;
$stock = (int)($cardProduct['stock'] ?? 0);
$hasVariants = !empty($cardProduct['has_variants']);
$cardCoupons = !empty($cardProduct['id']) ? active_coupons_for_product((int)$cardProduct['id']) : [];
$cardCoupon = $cardCoupons[0] ?? null;
?>
<article class="product-card">
  <a class="product-image" href="<?= e($productHref) ?>">
    <div class="card-badges">
      <?php if ($discountPercent > 0): ?>
        <span class="sale-tag">-<?= $discountPercent ?>%</span>
      <?php else: ?>
        <span></span>
      <?php endif; ?>
      <?php if ($stock <= 0): ?>
        <span class="stock-pill out-stock">Sold out</span>
      <?php elseif ($stock <= 5): ?>
        <span class="stock-pill low-stock">Only <?= $stock ?> left</span>
      <?php else: ?>
        <span class="stock-pill in-stock">In stock</span>
      <?php endif; ?>
    </div>
    <img src="<?= e(public_image_url($cardProduct['image_url'] ?? null)) ?>" alt="<?= e($cardProduct['name'] ?? 'Product') ?>" loading="lazy" width="600" height="600">
  </a>
  <div class="product-card-body">
    <span class="eyebrow"><?= e($cardProduct['category_name'] ?? 'TrustifyBD pick') ?></span>
    <h3><a href="<?= e($productHref) ?>"><?= e($cardProduct['name'] ?? '') ?></a></h3>
    <div class="price-row">
      <strong>৳<?= number_format($price) ?></strong>
      <?php if ($compareAt > $price): ?>
        <del>৳<?= number_format($compareAt) ?></del>
      <?php endif; ?>
    </div>
    <?php if ($cardCoupon): ?>
      <div class="product-card-coupon">
        <span>🎟 <?= e($cardCoupon['code']) ?> · <?= e(format_coupon_badge_label($cardCoupon)) ?></span>
        <?php if ($cardCoupon['expires_at']): ?>
          <small><?= e(format_coupon_expiry($cardCoupon['expires_at'])) ?></small>
        <?php endif; ?>
      </div>
    <?php endif; ?>
    <?php if ($hasVariants): ?>
      <a class="button button-outline" href="<?= e($productHref) ?>">Choose options</a>
    <?php else: ?>
    <button
      class="button button-outline add-to-cart"
      type="button"
      <?= $stock <= 0 ? 'disabled' : '' ?>
      data-id="<?= (int)$cardProduct['id'] ?>"
      data-name="<?= e($cardProduct['name'] ?? '') ?>"
      data-price="<?= e((string)$cardProduct['price']) ?>"
      data-image="<?= e(public_image_url($cardProduct['image_url'] ?? null)) ?>"
      data-stock="<?= $stock ?>"
    ><?= $stock > 0 ? 'Add to bag' : 'Out of stock' ?></button>
    <?php endif; ?>
  </div>
</article>
