<?php
require_once __DIR__ . '/_init.php';
$product = find_product(trim((string)($_GET['slug'] ?? '')));
if (!$product) {
    http_response_code(404);
    $pageTitle = 'Product not found';
    require dirname(__DIR__) . '/components/header.php';
    echo '<section class="container section"><div class="empty-state"><span>◇</span><h1>We could not find that product.</h1><p>It may have been removed or the link is outdated.</p><a class="button button-primary" href="' . e(app_url('shop.php')) . '">Back to the shop</a></div></section>';
    require dirname(__DIR__) . '/components/footer.php';
    exit;
}
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');
$pageTitle = $product['name'];
$pageDescription = $product['short_description'];
$customer = current_customer();
$reviewNotice = $_SESSION['product_review_notice'] ?? '';
unset($_SESSION['product_review_notice']);
$reviewError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        csrf_check($_POST['_token'] ?? null);
        if (($_POST['action'] ?? '') !== 'submit_review') {
            throw new InvalidArgumentException('Choose a valid review action.');
        }
        if (!$customer) {
            throw new InvalidArgumentException('Sign in or create a customer account to leave a review.');
        }
        $reviewerName = trim((string)$customer['name']);
        if ($reviewerName === '') {
            throw new InvalidArgumentException('Add your name to your customer account before leaving a review.');
        }
        $rating = filter_var($_POST['rating'] ?? null, FILTER_VALIDATE_INT);
        if ($rating === false || $rating === null || $rating < 1 || $rating > 5) {
            throw new InvalidArgumentException('Choose a rating from 1 to 5 stars.');
        }
        $reviewText = required_string($_POST, 'review_text', 2000);
        db()->prepare('INSERT INTO product_reviews (product_id, reviewer_name, rating, review_text, status) VALUES (?, ?, ?, ?, ?)')->execute([
            (int)$product['id'],
            $reviewerName,
            $rating,
            $reviewText,
            'approved',
        ]);
        $_SESSION['product_review_notice'] = 'Thank you! Your review is now published.';
        header('Location: ' . app_url('product.php?slug=' . rawurlencode($product['slug']) . '#product-reviews'));
        exit;
    } catch (InvalidArgumentException $exception) {
        $reviewError = $exception->getMessage();
    } catch (PDOException $exception) {
        error_log($exception->getMessage());
        $reviewError = 'We could not submit your review right now. Please try again later.';
    } catch (RuntimeException $exception) {
        $reviewError = $exception->getMessage();
    }
}

$reviewSummary = db()->prepare("SELECT COUNT(*) AS review_count, COALESCE(AVG(rating), 0) AS rating_average FROM product_reviews WHERE product_id=? AND status='approved'");
$reviewSummary->execute([$product['id']]);
$reviewSummary = $reviewSummary->fetch();
$reviewCount = (int)$reviewSummary['review_count'];
$reviewAverage = (float)$reviewSummary['rating_average'];
$reviewQuery = db()->prepare("SELECT reviewer_name, rating, review_text, created_at FROM product_reviews WHERE product_id=? AND status='approved' ORDER BY created_at DESC LIMIT 20");
$reviewQuery->execute([$product['id']]);
$reviews = $reviewQuery->fetchAll();

$related = find_products(['category' => $product['category_slug'], 'limit' => 12]);
$related = array_slice(array_values(array_filter($related, static fn($item) => (int)$item['id'] !== (int)$product['id'])), 0, 4);
if (count($related) < 4) {
    $relatedIds = array_map('intval', array_column($related, 'id'));
    $relatedIds[] = (int)$product['id'];
    foreach (find_products(['limit' => 16]) as $candidate) {
        if (!in_array((int)$candidate['id'], $relatedIds, true)) {
            $related[] = $candidate;
            $relatedIds[] = (int)$candidate['id'];
        }
        if (count($related) >= 4) {
            break;
        }
    }
}
$variants = $product['variants'] ?? [];
$selectedVariant = null;
foreach ($variants as $variant) {
    if ((int)$variant['stock'] > 0) {
        $selectedVariant = $variant;
        break;
    }
}
$selectedVariant = $selectedVariant ?? ($variants[0] ?? null);
$price = $selectedVariant ? (float)$selectedVariant['price'] : (float)$product['price'];
$stock = $selectedVariant ? (int)$selectedVariant['stock'] : (int)$product['stock'];
$compareAt = !empty($product['compare_at_price']) ? (float)$product['compare_at_price'] : 0;
$savings = ($compareAt > $price) ? $compareAt - $price : 0;
require dirname(__DIR__) . '/components/header.php';
$origin = site_origin();
$canonical = $origin . app_url('product.php?slug=' . rawurlencode($product['slug']));
$productStructuredData = ['@context' => 'https://schema.org', '@type' => 'Product', 'name' => $product['name'], 'image' => array_map('public_image_url', $product['gallery_images']), 'description' => $product['short_description'], 'sku' => (string)$product['id'], 'offers' => ['@type' => 'Offer', 'priceCurrency' => 'BDT', 'price' => number_format((float)$product['price'], 2, '.', ''), 'availability' => (int)$product['stock'] > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock', 'url' => $canonical]];
if ($reviewCount > 0) {
    $productStructuredData['aggregateRating'] = ['@type' => 'AggregateRating', 'ratingValue' => number_format($reviewAverage, 1, '.', ''), 'reviewCount' => $reviewCount];
}
echo json_ld($productStructuredData);
echo json_ld(['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $origin . app_url('index.php')],
    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Shop', 'item' => $origin . app_url('shop.php')],
    ['@type' => 'ListItem', 'position' => 3, 'name' => $product['name'], 'item' => $canonical],
]]);
?>
<section class="container product-detail section">
  <div class="product-gallery">
    <div class="product-main-image">
      <?php if ($savings > 0): ?>
        <div class="card-badges"><span class="sale-tag">Save ৳<?= number_format($savings) ?></span></div>
      <?php endif; ?>
      <button class="product-image-zoom" id="product-image-zoom" type="button" aria-label="Zoom <?= e($product['name']) ?> image" aria-pressed="false" title="Hover to zoom; click to pin zoom">
        <img id="product-gallery-main" src="<?= e(public_image_url($product['image_url'])) ?>" alt="<?= e($product['name']) ?>" width="900" height="900">
      </button>
      <video id="product-gallery-video" class="product-main-video" controls playsinline preload="metadata" hidden></video>
    </div>
    <?php $galleryVideos = $product['gallery_videos'] ?? []; ?>
    <?php if (count($product['gallery_images']) + count($galleryVideos) > 1): ?>
      <div class="product-thumbnails" aria-label="Product media">
        <?php foreach ($product['gallery_images'] as $imageIndex => $galleryImage): ?>
          <button type="button" class="product-thumbnail<?= $imageIndex === 0 ? ' is-selected' : '' ?>" data-gallery-image="<?= e(public_image_url($galleryImage)) ?>" aria-label="Show product photo <?= $imageIndex + 1 ?>" aria-pressed="<?= $imageIndex === 0 ? 'true' : 'false' ?>">
            <img src="<?= e(public_image_url($galleryImage)) ?>" alt="" loading="lazy">
          </button>
        <?php endforeach; ?>
        <?php foreach ($galleryVideos as $videoIndex => $galleryVideo): ?>
          <button type="button" class="product-thumbnail product-thumbnail-video" data-gallery-video="<?= e(public_image_url($galleryVideo)) ?>" aria-label="Play product video <?= $videoIndex + 1 ?>" aria-pressed="false">
            <video src="<?= e(public_image_url($galleryVideo)) ?>" muted playsinline preload="metadata"></video>
            <span class="video-thumb-play" aria-hidden="true">▶</span>
          </button>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
  <div class="product-info">
    <div class="breadcrumbs">
      <a href="<?= e(app_url('index.php')) ?>">Home</a> /
      <a href="<?= e(app_url('shop.php?category=' . rawurlencode($product['category_slug'] ?? ''))) ?>"><?= e($product['category_name'] ?? 'Shop') ?></a> /
      <span><?= e($product['name']) ?></span>
    </div>
    <span class="eyebrow"><?= e($product['category_name'] ?? 'TrustifyBD find') ?></span>
    <h1><?= e($product['name']) ?></h1>
    <p class="detail-short"><?= e($product['short_description']) ?></p>
    <div class="detail-price">
      <strong id="product-price" data-price="<?= e((string)$price) ?>" data-compare-at="<?= e((string)$compareAt) ?>">৳<?= number_format($price) ?></strong>
      <?php if ($compareAt > $price): ?>
        <del>৳<?= number_format($compareAt) ?></del>
        <span class="save-badge">Save ৳<?= number_format($savings) ?></span>
      <?php endif; ?>
    </div>
    <?php $productCoupons = active_coupons_for_product((int)$product['id']); ?>
    <?php if ($productCoupons): ?>
      <div class="product-coupons-box" aria-label="Available coupons">
        <span class="product-coupons-heading">Available coupon<?= count($productCoupons) > 1 ? 's' : '' ?></span>
        <?php foreach ($productCoupons as $coupon): ?>
          <div class="product-coupon-pill">
            <div class="product-coupon-info">
              <strong><?= e($coupon['code']) ?></strong>
              <span><?= e(format_coupon_badge_label($coupon)) ?></span>
              <small>
                <?= e(format_coupon_expiry($coupon['expires_at'])) ?>
                <?php if ((float)$coupon['min_order_amount'] > 0): ?> · Min ৳<?= number_format((float)$coupon['min_order_amount']) ?><?php endif; ?>
              </small>
            </div>
            <button type="button" class="button button-outline product-coupon-copy" data-copy-coupon="<?= e($coupon['code']) ?>">Copy code</button>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
    <?php if ($variants): ?>
      <fieldset class="variant-picker">
        <legend>Choose an option</legend>
        <div class="variant-options">
          <?php foreach ($variants as $variant): ?>
            <?php $variantInputId = 'product-variant-' . (int)$variant['id']; ?>
            <input
              class="variant-radio"
              id="<?= e($variantInputId) ?>"
              name="product_variant"
              type="radio"
              value="<?= (int)$variant['id'] ?>"
              data-price="<?= e((string)$variant['price']) ?>"
              data-stock="<?= (int)$variant['stock'] ?>"
              data-name="<?= e($variant['name']) ?>"
              <?= (int)$variant['id'] === (int)$selectedVariant['id'] ? 'checked' : '' ?>
              <?= (int)$variant['stock'] < 1 ? 'disabled' : '' ?>
            >
            <label class="variant-option<?= (int)$variant['stock'] < 1 ? ' is-sold-out' : '' ?>" for="<?= e($variantInputId) ?>">
              <span><?= e($variant['name']) ?></span>
              <strong>৳<?= number_format((float)$variant['price']) ?></strong>
              <?php if ((int)$variant['stock'] < 1): ?><small>Sold out</small><?php endif; ?>
            </label>
          <?php endforeach; ?>
        </div>
      </fieldset>
    <?php endif; ?>
    <p id="product-stock" class="<?= $stock > 0 ? 'stock-available' : 'stock-empty' ?>">
      <?= $stock > 0 ? '✓ In stock (' . $stock . ' available) — ready to ship' : 'Currently out of stock' ?>
    </p>
    <?php if ($stock > 0 || $variants): ?>
      <div class="buy-row">
        <label for="product-quantity">Quantity</label>
        <input id="product-quantity" type="number" min="1" max="<?= max(1, min(20, $stock)) ?>" value="1">
        <button
          class="button button-primary add-to-cart"
          type="button"
          <?= $stock < 1 ? 'disabled' : '' ?>
          data-id="<?= (int)$product['id'] ?>"
          data-name="<?= e($product['name']) ?>"
          data-variant-id="<?= $selectedVariant ? (int)$selectedVariant['id'] : '' ?>"
          data-variant-name="<?= e($selectedVariant['name'] ?? '') ?>"
          data-price="<?= e((string)$price) ?>"
          data-image="<?= e(public_image_url($product['image_url'])) ?>"
          data-stock="<?= $stock ?>"
        ><?= $stock > 0 ? 'Add to bag' : 'Sold out' ?></button>
      </div>
    <?php endif; ?>
    <div class="product-description">
      <h2>Product details</h2>
      <p><?= nl2br(e($product['description'] ?: $product['short_description'])) ?></p>
    </div>
    <div class="delivery-note">
      <strong>Nationwide Cash on Delivery</strong>
      <span>Pay in cash when your parcel arrives. Delivery across Dhaka &amp; all Bangladesh districts.</span>
    </div>
  </div>
</section>
<section class="section section-soft product-reviews-section" id="product-reviews">
  <div class="container">
    <div class="section-heading">
      <div>
        <span class="eyebrow">Customer notes</span>
        <h2>Reviews &amp; ratings</h2>
      </div>
      <div class="review-summary">
        <strong><?= $reviewCount ? number_format($reviewAverage, 1) : '—' ?></strong>
        <span class="review-stars" aria-label="<?= $reviewCount ? e(number_format($reviewAverage, 1) . ' out of 5 stars') : 'No ratings yet' ?>"><?= $reviewCount ? str_repeat('★', (int)round($reviewAverage)) . str_repeat('☆', 5 - (int)round($reviewAverage)) : '☆☆☆☆☆' ?></span>
        <small><?= $reviewCount ?> <?= $reviewCount === 1 ? 'review' : 'reviews' ?></small>
      </div>
    </div>
    <div class="product-reviews-layout">
      <div class="review-list">
        <?php if ($reviews): ?>
          <?php foreach ($reviews as $review): ?>
            <article class="review-card">
              <div class="review-card-heading">
                <strong><?= e($review['reviewer_name']) ?></strong>
                <time datetime="<?= e(date('c', strtotime($review['created_at']))) ?>"><?= e(date('M j, Y', strtotime($review['created_at']))) ?></time>
              </div>
              <span class="review-stars" aria-label="<?= (int)$review['rating'] ?> out of 5 stars"><?= str_repeat('★', (int)$review['rating']) . str_repeat('☆', 5 - (int)$review['rating']) ?></span>
              <p><?= nl2br(e($review['review_text'])) ?></p>
            </article>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="review-empty"><h3>No reviews yet</h3><p>Be the first to share what you think about this find.</p></div>
        <?php endif; ?>
      </div>
      <?php if ($customer): ?>
        <form class="review-form" method="post" action="<?= e(app_url('product.php?slug=' . rawurlencode($product['slug']) . '#product-reviews')) ?>">
          <span class="eyebrow">Tried it yourself?</span>
          <h3>Leave a review</h3>
          <p>Reviewing as <?= e($customer['name']) ?>. Your review will appear as soon as you submit it.</p>
          <?php if ($reviewNotice): ?><div class="review-feedback review-feedback-success" role="status"><?= e($reviewNotice) ?></div><?php endif; ?>
          <?php if ($reviewError): ?><div class="review-feedback review-feedback-error" role="alert"><?= e($reviewError) ?></div><?php endif; ?>
          <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="submit_review">
          <label class="review-form-field">Rating
            <select name="rating" required>
              <option value="">Choose a rating</option>
              <option value="5">★★★★★ — Excellent</option>
              <option value="4">★★★★☆ — Very good</option>
              <option value="3">★★★☆☆ — Good</option>
              <option value="2">★★☆☆☆ — Fair</option>
              <option value="1">★☆☆☆☆ — Poor</option>
            </select>
          </label>
          <label class="review-form-field">Your review<textarea name="review_text" required maxlength="2000" rows="4" placeholder="What did you think?"></textarea></label>
          <button class="button button-primary" type="submit">Publish review</button>
        </form>
      <?php else: ?>
        <div class="review-form">
          <span class="eyebrow">Customer account required</span>
          <h3>Sign in to leave a review</h3>
          <p>Create a customer account or sign in to share your experience. Reviews are published immediately.</p>
          <a class="button button-primary" href="<?= e(app_url('account.php?next=review&slug=' . rawurlencode($product['slug']))) ?>">Sign in or create account</a>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php if ($related): ?>
  <section class="section section-soft">
    <div class="container">
      <div class="section-heading">
        <div>
          <span class="eyebrow">A few more to explore</span>
          <h2>Similar products</h2>
        </div>
        <a class="text-link" href="<?= e(app_url('shop.php')) ?>">View all →</a>
      </div>
      <div class="product-grid">
        <?php foreach ($related as $cardProduct) { require dirname(__DIR__) . '/components/product-card.php'; } ?>
      </div>
    </div>
  </section>
<?php endif; ?>
<?php require dirname(__DIR__) . '/components/footer.php'; ?>
