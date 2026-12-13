<?php
require_once __DIR__ . '/_init.php';
require_admin();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        csrf_check($_POST['_token'] ?? null);
        $status = (string)($_POST['status'] ?? '');
        $allowed = ['Pending', 'Confirmed', 'Shipped', 'Delivered', 'Cancelled'];
        if (!in_array($status, $allowed, true)) throw new InvalidArgumentException('Choose a valid order status.');
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $orderQuery = $pdo->prepare('SELECT status, stock_returned FROM orders WHERE id=? FOR UPDATE');
            $orderQuery->execute([(int)($_POST['id'] ?? 0)]);
            $order = $orderQuery->fetch();
            if (!$order) throw new InvalidArgumentException('Order not found.');

            if (
                $status === 'Cancelled'
                && in_array($order['status'], ['Pending', 'Confirmed'], true)
                && !(int)$order['stock_returned']
            ) {
                $itemsQuery = $pdo->prepare('SELECT product_id, variant_id, quantity FROM order_items WHERE order_id=? AND product_id IS NOT NULL');
                $itemsQuery->execute([(int)($_POST['id'] ?? 0)]);
                $restoreStock = $pdo->prepare('UPDATE products SET stock=stock+? WHERE id=?');
                $restoreVariantStock = $pdo->prepare('UPDATE product_variants SET stock=stock+? WHERE id=? AND product_id=?');
                foreach ($itemsQuery->fetchAll() as $item) {
                    if ($item['variant_id'] !== null) {
                        $restoreVariantStock->execute([(int)$item['quantity'], (int)$item['variant_id'], (int)$item['product_id']]);
                        if ($restoreVariantStock->rowCount() > 0) continue;
                    }
                    $restoreStock->execute([(int)$item['quantity'], (int)$item['product_id']]);
                }
                $update = $pdo->prepare('UPDATE orders SET status=?, stock_returned=1 WHERE id=?');
                $update->execute([$status, (int)($_POST['id'] ?? 0)]);
            } elseif ($order['status'] === 'Cancelled' && $status !== 'Cancelled' && (int)$order['stock_returned']) {
                $itemsQuery = $pdo->prepare('SELECT product_id, variant_id, quantity FROM order_items WHERE order_id=?');
                $itemsQuery->execute([(int)($_POST['id'] ?? 0)]);
                $items = $itemsQuery->fetchAll();
                if (array_filter($items, static fn($item) => $item['product_id'] === null)) {
                    throw new InvalidArgumentException('This order contains a removed product and cannot be reopened.');
                }
                $productQuery = $pdo->prepare('SELECT stock FROM products WHERE id=? FOR UPDATE');
                $decreaseStock = $pdo->prepare('UPDATE products SET stock=stock-? WHERE id=?');
                $variantQuery = $pdo->prepare('SELECT stock FROM product_variants WHERE id=? AND product_id=? FOR UPDATE');
                $decreaseVariantStock = $pdo->prepare('UPDATE product_variants SET stock=stock-? WHERE id=? AND product_id=?');
                foreach ($items as $item) {
                    if ($item['variant_id'] !== null) {
                        $variantQuery->execute([(int)$item['variant_id'], (int)$item['product_id']]);
                        $variant = $variantQuery->fetch();
                        if (!$variant || (int)$variant['stock'] < (int)$item['quantity']) {
                            throw new InvalidArgumentException('There is not enough stock to reopen this order.');
                        }
                        $decreaseVariantStock->execute([(int)$item['quantity'], (int)$item['variant_id'], (int)$item['product_id']]);
                        continue;
                    }
                    $productQuery->execute([(int)$item['product_id']]);
                    $product = $productQuery->fetch();
                    if (!$product || (int)$product['stock'] < (int)$item['quantity']) {
                        throw new InvalidArgumentException('There is not enough stock to reopen this order.');
                    }
                    $decreaseStock->execute([(int)$item['quantity'], (int)$item['product_id']]);
                }
                $update = $pdo->prepare('UPDATE orders SET status=?, stock_returned=0 WHERE id=?');
                $update->execute([$status, (int)($_POST['id'] ?? 0)]);
            } else {
                $pdo->prepare('UPDATE orders SET status=? WHERE id=?')->execute([$status, (int)($_POST['id'] ?? 0)]);
            }
            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
        $_SESSION['admin_notice'] = 'Order status updated.';
        admin_redirect('orders.php');
    } catch (Throwable $exception) { $error = $exception->getMessage(); }
}
$search = trim((string)($_GET['search'] ?? ''));
$query = db()->prepare('SELECT * FROM orders WHERE (:search_empty = 1 OR order_code LIKE :code_like OR customer_name LIKE :name_like OR phone LIKE :phone_like) ORDER BY created_at DESC LIMIT 100');
$like = '%' . $search . '%';
$query->execute(['search_empty' => $search === '' ? 1 : 0, 'code_like' => $like, 'name_like' => $like, 'phone_like' => $like]);
$orders = $query->fetchAll();
$selected = null;
$items = [];
if (isset($_GET['view'])) {
    $query = db()->prepare('SELECT * FROM orders WHERE id=?');
    $query->execute([(int)$_GET['view']]);
    $selected = $query->fetch() ?: null;
    if ($selected) {
        $query = db()->prepare('SELECT product_name, unit_price, quantity FROM order_items WHERE order_id=?');
        $query->execute([$selected['id']]);
        $items = $query->fetchAll();
    }
}
admin_header('Orders');
?>
<div class="admin-heading"><div><span class="admin-kicker">Fulfillment</span><h1>Orders</h1><p>Review customer details and keep each order moving.</p></div></div>
<?php if ($error): ?><div class="admin-error"><?= e($error) ?></div><?php endif; ?>
<?php if ($selected): ?><section class="admin-panel order-detail-admin"><div class="panel-heading"><h2><?= e($selected['order_code']) ?> · <?= e($selected['customer_name']) ?></h2><div class="table-actions"><a href="<?= e(app_url('admin/invoice.php?id=' . (int)$selected['id'])) ?>">Invoice ↗</a><a href="<?= e(app_url('admin/orders.php')) ?>">Close details ×</a></div></div><div class="order-customer"><span><strong>Phone</strong><?= e($selected['phone']) ?></span><span><strong>Ship to</strong><?= e($selected['address']) ?></span><span><strong>Area</strong><?= $selected['delivery_zone'] === 'inside_dhaka' ? 'Inside Dhaka' : 'Outside Dhaka' ?></span></div><div class="table-wrap"><table><thead><tr><th>Item</th><th>Unit price</th><th>Qty</th></tr></thead><tbody><?php foreach ($items as $item): ?><tr><td><?= e($item['product_name']) ?></td><td>৳<?= number_format((float)$item['unit_price']) ?></td><td><?= (int)$item['quantity'] ?></td></tr><?php endforeach; ?></tbody></table></div><div class="summary-row"><span>Subtotal + delivery</span><strong>৳<?= number_format((float)$selected['subtotal']) ?> + ৳<?= number_format((float)$selected['delivery_fee']) ?> = ৳<?= number_format((float)$selected['total']) ?></strong></div><form class="status-form" method="post"><input type="hidden" name="_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)$selected['id'] ?>"><label>Update status<select name="status"><?php foreach (['Pending','Confirmed','Shipped','Delivered','Cancelled'] as $status): ?><option <?= $status === $selected['status'] ? 'selected' : '' ?>><?= $status ?></option><?php endforeach; ?></select></label><button class="admin-button">Save status</button></form></section><?php endif; ?>
<section class="admin-panel"><form class="admin-search" method="get"><input name="search" value="<?= e($search) ?>" placeholder="Search code, customer or phone"><button class="admin-button">Search orders</button></form><div class="table-wrap"><table><thead><tr><th>Order</th><th>Customer</th><th>Phone</th><th>Total</th><th>Status</th><th>Placed</th><th>Actions</th></tr></thead><tbody><?php foreach ($orders as $order): ?><tr><td><strong><?= e($order['order_code']) ?></strong></td><td><?= e($order['customer_name']) ?></td><td><?= e($order['phone']) ?></td><td>৳<?= number_format((float)$order['total']) ?></td><td><span class="status status-<?= strtolower($order['status']) ?>"><?= e($order['status']) ?></span></td><td><?= e($order['created_at']) ?></td><td><div class="table-actions"><a href="<?= e(app_url('admin/orders.php?view=' . $order['id'] . ($search ? '&search=' . rawurlencode($search) : ''))) ?>">Inspect</a><a href="<?= e(app_url('admin/invoice.php?id=' . (int)$order['id'])) ?>">Invoice ↗</a></div></td></tr><?php endforeach; ?><?php if (!$orders): ?><tr><td colspan="7">No matching orders.</td></tr><?php endif; ?></tbody></table></div></section>
<?php admin_footer(); ?>
