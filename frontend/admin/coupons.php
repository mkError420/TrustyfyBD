<?php
require_once __DIR__ . '/_init.php';
require_admin();

$pdo = db();
ensure_coupon_schema($pdo);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        csrf_check($_POST['_token'] ?? null);
        $action = (string)($_POST['action'] ?? '');

        if ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            $pdo->prepare('DELETE FROM coupons WHERE id = ?')->execute([$id]);
            $_SESSION['admin_notice'] = 'Coupon deleted.';
            admin_redirect('coupons.php');
        } elseif ($action === 'save') {
            $id = (int)($_POST['id'] ?? 0);
            $code = normalize_coupon_code(required_string($_POST, 'code', 40));
            if (!preg_match('/^[A-Z0-9_-]{2,40}$/', $code)) {
                throw new InvalidArgumentException('Coupon code may contain only letters, numbers, hyphens, and underscores (2–40 characters).');
            }

            $discountType = (string)($_POST['discount_type'] ?? 'percent');
            if (!in_array($discountType, ['percent', 'fixed'], true)) {
                throw new InvalidArgumentException('Choose a valid discount type.');
            }
            $discountValue = filter_var($_POST['discount_value'] ?? null, FILTER_VALIDATE_FLOAT);
            if ($discountValue === false || $discountValue <= 0) {
                throw new InvalidArgumentException('Discount value must be greater than zero.');
            }
            if ($discountType === 'percent' && $discountValue > 100) {
                throw new InvalidArgumentException('Percentage discount cannot exceed 100%.');
            }

            $minRaw = trim((string)($_POST['min_order_amount'] ?? '0'));
            $minOrder = $minRaw === '' ? 0.0 : filter_var($minRaw, FILTER_VALIDATE_FLOAT);
            if ($minOrder === false || $minOrder < 0) {
                throw new InvalidArgumentException('Minimum order amount must be non-negative.');
            }

            $maxRaw = trim((string)($_POST['max_discount'] ?? ''));
            $maxDiscount = $maxRaw === '' ? null : filter_var($maxRaw, FILTER_VALIDATE_FLOAT);
            if ($maxDiscount !== null && ($maxDiscount === false || $maxDiscount <= 0)) {
                throw new InvalidArgumentException('Maximum discount cap must be greater than zero.');
            }

            $limitRaw = trim((string)($_POST['usage_limit'] ?? ''));
            $usageLimit = $limitRaw === '' ? null : filter_var($limitRaw, FILTER_VALIDATE_INT);
            if ($usageLimit !== null && ($usageLimit === false || $usageLimit < 1)) {
                throw new InvalidArgumentException('Usage limit must be at least 1.');
            }

            $expiresRaw = trim((string)($_POST['expires_at'] ?? ''));
            $expiresAt = null;
            if ($expiresRaw !== '') {
                $ts = strtotime($expiresRaw);
                if ($ts === false) {
                    throw new InvalidArgumentException('Enter a valid expiration date and time.');
                }
                $expiresAt = date('Y-m-d H:i:s', $ts);
            }

            $appliesToAll = isset($_POST['applies_to_all']) ? 1 : 0;
            $isActive = isset($_POST['is_active']) ? 1 : 0;
            $productIds = $_POST['product_ids'] ?? [];
            if (!is_array($productIds)) {
                throw new InvalidArgumentException('Product selection is invalid.');
            }
            $productIds = array_values(array_unique(array_filter(array_map('intval', $productIds), static fn($pid) => $pid > 0)));
            if (!$appliesToAll && !$productIds) {
                throw new InvalidArgumentException('Select at least one product for this coupon, or enable "Apply to all products".');
            }

            $pdo->beginTransaction();
            try {
                if ($id > 0) {
                    $pdo->prepare(
                        'UPDATE coupons SET code = ?, discount_type = ?, discount_value = ?, min_order_amount = ?, max_discount = ?, usage_limit = ?, expires_at = ?, applies_to_all = ?, is_active = ? WHERE id = ?'
                    )->execute([$code, $discountType, $discountValue, $minOrder, $maxDiscount, $usageLimit, $expiresAt, $appliesToAll, $isActive, $id]);
                } else {
                    $pdo->prepare(
                        'INSERT INTO coupons (code, discount_type, discount_value, min_order_amount, max_discount, usage_limit, expires_at, applies_to_all, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
                    )->execute([$code, $discountType, $discountValue, $minOrder, $maxDiscount, $usageLimit, $expiresAt, $appliesToAll, $isActive]);
                    $id = (int)$pdo->lastInsertId();
                }

                $pdo->prepare('DELETE FROM coupon_products WHERE coupon_id = ?')->execute([$id]);
                if (!$appliesToAll && $productIds) {
                    $insertLink = $pdo->prepare('INSERT IGNORE INTO coupon_products (coupon_id, product_id) VALUES (?, ?)');
                    foreach ($productIds as $productId) {
                        $insertLink->execute([$id, $productId]);
                    }
                }
                $pdo->commit();
            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $exception;
            }

            $_SESSION['admin_notice'] = 'Coupon saved.';
            admin_redirect('coupons.php');
        } else {
            throw new InvalidArgumentException('Choose a valid coupon action.');
        }
    } catch (Throwable $exception) {
        $error = $exception->getMessage();
    }
}

$edit = null;
$editProductIds = [];
if (isset($_GET['edit'])) {
    $query = $pdo->prepare('SELECT * FROM coupons WHERE id = ?');
    $query->execute([(int)$_GET['edit']]);
    $edit = $query->fetch() ?: null;
    if ($edit) {
        $prodQuery = $pdo->prepare('SELECT product_id FROM coupon_products WHERE coupon_id = ?');
        $prodQuery->execute([(int)$edit['id']]);
        $editProductIds = array_map('intval', array_column($prodQuery->fetchAll(), 'product_id'));
    }
}

$products = $pdo->query('SELECT id, name, price, is_active FROM products ORDER BY is_active DESC, name ASC')->fetchAll();
$coupons = $pdo->query(
    'SELECT c.*, (SELECT COUNT(*) FROM coupon_products cp WHERE cp.coupon_id = c.id) AS product_count, (SELECT GROUP_CONCAT(p.name ORDER BY p.name SEPARATOR ", ") FROM coupon_products cp INNER JOIN products p ON p.id = cp.product_id WHERE cp.coupon_id = c.id) AS product_names FROM coupons c ORDER BY c.created_at DESC, c.id DESC'
)->fetchAll();

$expiresInputValue = '';
if (!empty($edit['expires_at'])) {
    $expiresInputValue = date('Y-m-d\TH:i', strtotime((string)$edit['expires_at']));
}

admin_header('Coupons');
?>
<div class="admin-heading">
  <div>
    <span class="admin-kicker">Promotions</span>
    <h1>Coupons</h1>
    <p>Create product-wise or store-wide discount coupons for checkout.</p>
  </div>
</div>

<?php if ($error): ?><div class="admin-error"><?= e($error) ?></div><?php endif; ?>

<section class="admin-panel">
  <h2><?= $edit ? 'Edit coupon · ' . e($edit['code']) : 'Create a coupon' ?></h2>
  <form class="admin-form" method="post">
    <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">

    <label>Coupon code<input name="code" required maxlength="40" placeholder="e.g. SAVE20" style="text-transform:uppercase" value="<?= e($edit['code'] ?? '') ?>"></label>
    <label>Discount type
      <select name="discount_type">
        <option value="percent" <?= ($edit['discount_type'] ?? 'percent') === 'percent' ? 'selected' : '' ?>>Percentage (%)</option>
        <option value="fixed" <?= ($edit['discount_type'] ?? '') === 'fixed' ? 'selected' : '' ?>>Fixed amount (৳)</option>
      </select>
    </label>
    <label>Discount value<input name="discount_value" type="number" min="0.01" step="0.01" required value="<?= e((string)($edit['discount_value'] ?? '')) ?>"></label>
    <label>Minimum order (৳, optional)<input name="min_order_amount" type="number" min="0" step="0.01" value="<?= e((string)($edit['min_order_amount'] ?? '0')) ?>"></label>
    <label>Max discount cap (৳, optional)<input name="max_discount" type="number" min="1" step="0.01" placeholder="For % coupons" value="<?= e((string)($edit['max_discount'] ?? '')) ?>"></label>
    <label>Usage limit (optional)<input name="usage_limit" type="number" min="1" placeholder="Unlimited" value="<?= e((string)($edit['usage_limit'] ?? '')) ?>"></label>
    <label>Expires at (optional)<input name="expires_at" type="datetime-local" value="<?= e($expiresInputValue) ?>"></label>
    <label class="check"><input type="checkbox" name="is_active" <?= !$edit || !empty($edit['is_active']) ? 'checked' : '' ?>> Active coupon</label>

    <label class="check wide"><input type="checkbox" name="applies_to_all" id="coupon-all-products" <?= !empty($edit['applies_to_all']) ? 'checked' : '' ?>> Apply to all products (uncheck to select specific products)</label>

    <div class="wide variant-admin-section" id="coupon-products-box">
      <div class="panel-heading">
        <div>
          <h3>Eligible products (Product-wise)</h3>
          <p>Only checked products in a customer's cart will receive this coupon discount.</p>
        </div>
        <input type="search" id="coupon-product-filter" placeholder="Filter products..." style="max-width:220px;min-height:36px;padding:6px 10px;border:1px solid var(--border-strong);border-radius:8px;background:#0b101b;color:var(--text-strong);font-size:12px;">
      </div>
      <div class="coupon-product-picker" id="coupon-product-list">
        <?php foreach ($products as $product): ?>
          <label class="check coupon-product-item" data-name="<?= e(strtolower($product['name'])) ?>">
            <input type="checkbox" name="product_ids[]" value="<?= (int)$product['id'] ?>" <?= in_array((int)$product['id'], $editProductIds, true) ? 'checked' : '' ?>>
            <span><?= e($product['name']) ?> (৳<?= number_format((float)$product['price']) ?>)<?= !(int)$product['is_active'] ? ' [Draft]' : '' ?></span>
          </label>
        <?php endforeach; ?>
        <?php if (!$products): ?>
          <p class="table-sub">No products found in the catalog yet.</p>
        <?php endif; ?>
      </div>
    </div>

    <div class="admin-form-actions">
      <button class="admin-button" type="submit"><?= $edit ? 'Save coupon' : 'Create coupon' ?></button>
      <?php if ($edit): ?><a href="<?= e(app_url('admin/coupons.php')) ?>">Cancel</a><?php endif; ?>
    </div>
  </form>
</section>

<section class="admin-panel">
  <div class="panel-heading"><h2>All coupons (<?= count($coupons) ?>)</h2></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Code</th><th>Discount</th><th>Products</th><th>Usage</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach ($coupons as $coupon): ?>
          <?php
          $isExpired = !empty($coupon['expires_at']) && strtotime((string)$coupon['expires_at']) < time();
          $statusText = !(int)$coupon['is_active'] ? 'Inactive' : ($isExpired ? 'Expired' : 'Active');
          $statusClass = $statusText === 'Active' ? 'status-delivered' : 'status-cancelled';
          $discountText = $coupon['discount_type'] === 'percent'
              ? rtrim(rtrim(number_format((float)$coupon['discount_value'], 2), '0'), '.') . '%'
              : '৳' . number_format((float)$coupon['discount_value']);
          ?>
          <tr>
            <td><strong><?= e($coupon['code']) ?></strong><?php if ((float)$coupon['min_order_amount'] > 0): ?><small class="table-sub">Min ৳<?= number_format((float)$coupon['min_order_amount']) ?></small><?php endif; ?></td>
            <td><?= e($discountText) ?><?php if ($coupon['max_discount'] !== null): ?><small class="table-sub">Max ৳<?= number_format((float)$coupon['max_discount']) ?></small><?php endif; ?></td>
            <td>
              <?php if ((int)$coupon['applies_to_all']): ?>
                All products
              <?php else: ?>
                <strong><?= (int)$coupon['product_count'] ?> product(s)</strong>
                <?php if (!empty($coupon['product_names'])): ?><small class="table-sub"><?= e($coupon['product_names']) ?></small><?php endif; ?>
              <?php endif; ?>
            </td>
            <td><?= (int)$coupon['used_count'] ?><?= $coupon['usage_limit'] !== null ? ' / ' . (int)$coupon['usage_limit'] : ' / ∞' ?></td>
            <td><span class="status <?= $statusClass ?>"><?= e($statusText) ?></span><?php if (!empty($coupon['expires_at'])): ?><small class="table-sub"><?= e($coupon['expires_at']) ?></small><?php endif; ?></td>
            <td class="table-actions">
              <a href="<?= e(app_url('admin/coupons.php?edit=' . (int)$coupon['id'])) ?>">Edit</a>
              <form method="post" onsubmit="return confirm('Delete this coupon?')">
                <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int)$coupon['id'] ?>">
                <button type="submit">Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$coupons): ?>
          <tr><td colspan="6">No coupons created yet.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<script>
(function () {
  var allToggle = document.getElementById('coupon-all-products');
  var box = document.getElementById('coupon-products-box');
  var filterInput = document.getElementById('coupon-product-filter');

  function syncBox() {
    if (!allToggle || !box) return;
    box.style.display = allToggle.checked ? 'none' : '';
  }

  if (allToggle) {
    allToggle.addEventListener('change', syncBox);
    syncBox();
  }

  if (filterInput) {
    filterInput.addEventListener('input', function () {
      var q = filterInput.value.trim().toLowerCase();
      document.querySelectorAll('#coupon-product-list .coupon-product-item').forEach(function (item) {
        item.style.display = !q || (item.dataset.name || '').indexOf(q) !== -1 ? '' : 'none';
      });
    });
  }
})();
</script>
<?php admin_footer(); ?>
