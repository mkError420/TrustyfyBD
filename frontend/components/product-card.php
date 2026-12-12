<?php
$cardProduct = $cardProduct ?? [];
$productHref = app_url('product.php?slug=' . rawurlencode((string)$cardProduct['slug']));
?>
<article class="product-card">
  <a class="product-image" href="<?= e($productHref) ?>">
    <?php if (!empty($cardProduct['compare_at_price']) && $cardProduct['compare_at_price'] > $cardProduct['price']): ?><span class="sale-tag">On offer</span><?php endif; ?>
    <img src="<?= e(public_image_url($cardProduct['image_url'] ?? null)) ?>" alt="<?= e($cardProduct['name'] ?? 'Product') ?>" loading="lazy" width="600" height="600">
  </a>
  <div class="product-card-body">
    <span class="eyebrow"><?= e($cardProduct['category_name'] ?? 'TrustifyBD pick') ?></span>
    <h3><a href="<?= e($productHref) ?>"><?= e($cardProduct['name'] ?? '') ?></a></h3>
    <p class="product-short"><?= e($cardProduct['short_description'] ?? '') ?></p>
    <div class="price-row"><strong>৳<?= number_format((float)$cardProduct['price']) ?></strong>
      <?php if (!empty($cardProduct['compare_at_price'])): ?><del>৳<?= number_format((float)$cardProduct['compare_at_price']) ?></del><?php endif; ?>
    </div>
    <button class="button button-outline add-to-cart" type="button" data-id="<?= (int)$cardProduct['id'] ?>" data-name="<?= e($cardProduct['name'] ?? '') ?>" data-price="<?= e((string)$cardProduct['price']) ?>" data-image="<?= e(public_image_url($cardProduct['image_url'] ?? null)) ?>" data-stock="<?= (int)($cardProduct['stock'] ?? 0) ?>">Add to cart</button>
  </div>
</article>
