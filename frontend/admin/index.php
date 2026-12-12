<?php
require_once __DIR__ . '/_init.php';
require_admin();
$stats = db()->query("SELECT (SELECT COUNT(*) FROM orders) AS total_orders, (SELECT COUNT(*) FROM orders WHERE status='Pending') AS pending_orders, (SELECT COUNT(*) FROM products) AS total_products, (SELECT COALESCE(SUM(total),0) FROM orders WHERE status<>'Cancelled') AS revenue")->fetch();
$recent = db()->query('SELECT order_code, customer_name, total, status, created_at FROM orders ORDER BY created_at DESC LIMIT 8')->fetchAll();
admin_header('Overview');
?>
<div class="admin-heading"><div><span class="admin-kicker">Store overview</span><h1>Good to see you.</h1><p>Here’s what’s happening with TrustifyBD today.</p></div><a class="admin-button" href="<?= e(app_url('admin/products.php')) ?>">Add a product +</a></div>
<div class="stat-grid"><article><span>Total orders</span><strong><?= (int)$stats['total_orders'] ?></strong></article><article><span>Pending orders</span><strong><?= (int)$stats['pending_orders'] ?></strong></article><article><span>Products</span><strong><?= (int)$stats['total_products'] ?></strong></article><article><span>Order revenue</span><strong>৳<?= number_format((float)$stats['revenue']) ?></strong></article></div>
<section class="admin-panel"><div class="panel-heading"><h2>Recent orders</h2><a href="<?= e(app_url('admin/orders.php')) ?>">Manage orders →</a></div><div class="table-wrap"><table><thead><tr><th>Order</th><th>Customer</th><th>Total</th><th>Status</th><th>Date</th></tr></thead><tbody><?php foreach ($recent as $order): ?><tr><td><a href="<?= e(app_url('admin/orders.php?search=' . rawurlencode($order['order_code']))) ?>"><?= e($order['order_code']) ?></a></td><td><?= e($order['customer_name']) ?></td><td>৳<?= number_format((float)$order['total']) ?></td><td><span class="status status-<?= strtolower($order['status']) ?>"><?= e($order['status']) ?></span></td><td><?= e($order['created_at']) ?></td></tr><?php endforeach; ?><?php if (!$recent): ?><tr><td colspan="5">No orders yet. New orders will appear here.</td></tr><?php endif; ?></tbody></table></div></section>
<?php admin_footer(); ?>
