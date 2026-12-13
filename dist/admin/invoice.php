<?php
require_once __DIR__ . '/_init.php';
require_admin();

$orderIdInput = $_GET['id'] ?? null;
$orderId = is_string($orderIdInput) ? filter_var($orderIdInput, FILTER_VALIDATE_INT) : false;
$order = null;
if ($orderId !== false && $orderId !== null && $orderId > 0) {
    $query = db()->prepare('SELECT o.*, c.email AS customer_email FROM orders o LEFT JOIN customers c ON c.id=o.customer_id WHERE o.id=? LIMIT 1');
    $query->execute([$orderId]);
    $order = $query->fetch() ?: null;
}

if (!$order) {
    http_response_code(404);
    admin_header('Invoice not found');
    ?>
    <div class="admin-heading">
      <div><span class="admin-kicker">Orders</span><h1>Invoice not found</h1><p>This order may no longer be available.</p></div>
      <a class="admin-button" href="<?= e(app_url('admin/orders.php')) ?>">Back to orders</a>
    </div>
    <?php
    admin_footer();
    exit;
}

$query = db()->prepare('SELECT product_name, unit_price, quantity FROM order_items WHERE order_id=? ORDER BY id');
$query->execute([$order['id']]);
$items = $query->fetchAll();
$settings = site_settings();
$invoiceNumber = 'INV-' . $order['order_code'];
$createdAt = new DateTimeImmutable((string)$order['created_at']);
$deliveryZone = $order['delivery_zone'] === 'inside_dhaka' ? 'Inside Dhaka' : 'Outside Dhaka';
$paymentMethod = $order['payment_method'] === 'COD' ? 'Cash on delivery' : (string)$order['payment_method'];
admin_header('Invoice ' . $order['order_code']);
?>
<div class="invoice-actions">
  <a class="admin-button button-secondary" href="<?= e(app_url('admin/orders.php?view=' . (int)$order['id'])) ?>">Back to order</a>
  <button class="admin-button" type="button" onclick="window.print()">Print / Save as PDF</button>
</div>
<article class="invoice-sheet">
  <header class="invoice-header">
    <div>
      <span class="invoice-kicker">INVOICE</span>
      <h1><?= e($settings['brand_name']) ?></h1>
      <p><?= e($settings['tagline']) ?></p>
    </div>
    <div class="invoice-number">
      <span>Invoice number</span>
      <strong><?= e($invoiceNumber) ?></strong>
      <span>Issued <?= e($createdAt->format('F j, Y')) ?></span>
    </div>
  </header>

  <section class="invoice-parties">
    <div>
      <h2>Bill to</h2>
      <strong><?= e($order['customer_name']) ?></strong>
      <span><?= e($order['phone']) ?></span>
      <?php if (!empty($order['customer_email'])): ?><span><?= e($order['customer_email']) ?></span><?php endif; ?>
      <span class="invoice-address"><?= nl2br(e($order['address'])) ?></span>
    </div>
    <div>
      <h2>Order details</h2>
      <span><strong>Order:</strong> <?= e($order['order_code']) ?></span>
      <span><strong>Date:</strong> <?= e($createdAt->format('F j, Y, g:i A')) ?></span>
      <span><strong>Status:</strong> <?= e($order['status']) ?></span>
      <span><strong>Payment:</strong> <?= e($paymentMethod) ?></span>
      <span><strong>Delivery area:</strong> <?= e($deliveryZone) ?></span>
    </div>
  </section>

  <div class="invoice-table-wrap">
    <table class="invoice-table">
      <thead>
        <tr><th>Description</th><th>Unit price</th><th>Qty</th><th>Amount</th></tr>
      </thead>
      <tbody>
        <?php foreach ($items as $item): ?>
          <tr>
            <td><?= e($item['product_name']) ?></td>
            <td>৳<?= number_format((float)$item['unit_price'], 2) ?></td>
            <td><?= (int)$item['quantity'] ?></td>
            <td>৳<?= number_format((float)$item['unit_price'] * (int)$item['quantity'], 2) ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$items): ?>
          <tr><td colspan="4">No order items are available.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <section class="invoice-totals" aria-label="Invoice totals">
    <div><span>Subtotal</span><strong>৳<?= number_format((float)$order['subtotal'], 2) ?></strong></div>
    <?php if (!empty($order['discount_amount']) && (float)$order['discount_amount'] > 0): ?>
      <div><span>Discount<?= !empty($order['coupon_code']) ? ' (' . e($order['coupon_code']) . ')' : '' ?></span><strong>-৳<?= number_format((float)$order['discount_amount'], 2) ?></strong></div>
    <?php endif; ?>
    <div><span>Delivery</span><strong>৳<?= number_format((float)$order['delivery_fee'], 2) ?></strong></div>
    <div class="invoice-grand-total"><span>Total</span><strong>৳<?= number_format((float)$order['total'], 2) ?></strong></div>
  </section>

  <footer class="invoice-footer">
    <strong>Thank you for shopping with <?= e($settings['brand_name']) ?>.</strong>
    <span>This is a computer-generated invoice.</span>
  </footer>
</article>
<?php admin_footer(); ?>
