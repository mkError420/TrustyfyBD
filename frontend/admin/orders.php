<?php
require_once __DIR__ . '/_init.php';
require_admin();

$allowedStatuses = ['Pending', 'Confirmed', 'Shipped', 'Delivered', 'Cancelled'];
$allowedZones = ['inside_dhaka', 'outside_dhaka'];
$paymentMethods = ['COD', 'bKash', 'Nagad', 'Card', 'Bank Transfer'];
$settings = site_settings();
$defaultDelivery = [
    'inside_dhaka' => (float)$settings['delivery_dhaka'],
    'outside_dhaka' => (float)$settings['delivery_outside'],
];

/**
 * Restore catalog stock for a list of order items.
 */
function order_restore_items_stock(PDO $pdo, array $items): void
{
    $restoreProduct = $pdo->prepare('UPDATE products SET stock = stock + ? WHERE id = ?');
    $restoreVariant = $pdo->prepare('UPDATE product_variants SET stock = stock + ? WHERE id = ? AND product_id = ?');
    foreach ($items as $item) {
        if ($item['product_id'] === null) {
            continue;
        }
        $qty = (int)$item['quantity'];
        $productId = (int)$item['product_id'];
        if ($item['variant_id'] !== null) {
            $restoreVariant->execute([$qty, (int)$item['variant_id'], $productId]);
            if ($restoreVariant->rowCount() > 0) {
                continue;
            }
        }
        $restoreProduct->execute([$qty, $productId]);
    }
}

/**
 * Lock, verify, and deduct catalog stock for a list of order items.
 */
function order_deduct_items_stock(PDO $pdo, array $items): void
{
    $productQuery = $pdo->prepare('SELECT stock, name FROM products WHERE id = ? FOR UPDATE');
    $decreaseProduct = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ?');
    $variantQuery = $pdo->prepare('SELECT stock, name FROM product_variants WHERE id = ? AND product_id = ? FOR UPDATE');
    $decreaseVariant = $pdo->prepare('UPDATE product_variants SET stock = stock - ? WHERE id = ? AND product_id = ?');

    foreach ($items as $item) {
        if ($item['product_id'] === null) {
            throw new InvalidArgumentException('This order contains a removed product and cannot have stock deducted.');
        }
        $qty = (int)$item['quantity'];
        $productId = (int)$item['product_id'];
        if ($item['variant_id'] !== null) {
            $variantId = (int)$item['variant_id'];
            $variantQuery->execute([$variantId, $productId]);
            $variant = $variantQuery->fetch();
            if (!$variant || (int)$variant['stock'] < $qty) {
                throw new InvalidArgumentException('Not enough stock for "' . $item['product_name'] . '".');
            }
            $decreaseVariant->execute([$qty, $variantId, $productId]);
            continue;
        }
        $productQuery->execute([$productId]);
        $product = $productQuery->fetch();
        if (!$product || (int)$product['stock'] < $qty) {
            throw new InvalidArgumentException('Not enough stock for "' . $item['product_name'] . '".');
        }
        $decreaseProduct->execute([$qty, $productId]);
    }
}

/**
 * Resolve an existing customer ID or create a customer record for admin-created orders.
 */
function order_resolve_customer_id(PDO $pdo, int $selectedCustomerId, string $name, string $phone, string $address, string $email): int
{
    if ($selectedCustomerId > 0) {
        $check = $pdo->prepare('SELECT id FROM customers WHERE id = ? LIMIT 1');
        $check->execute([$selectedCustomerId]);
        if ($check->fetch()) {
            return $selectedCustomerId;
        }
        throw new InvalidArgumentException('Selected customer account was not found.');
    }

    if ($email !== '') {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Enter a valid customer email address or leave it blank.');
        }
        $byEmail = $pdo->prepare('SELECT id FROM customers WHERE email = ? LIMIT 1');
        $byEmail->execute([$email]);
        $found = $byEmail->fetch();
        if ($found) {
            return (int)$found['id'];
        }
    }

    $byPhone = $pdo->prepare('SELECT id FROM customers WHERE phone = ? LIMIT 1');
    $byPhone->execute([$phone]);
    $foundByPhone = $byPhone->fetch();
    if ($foundByPhone) {
        return (int)$foundByPhone['id'];
    }

    $insertEmail = $email !== '' ? $email : ('walkin-' . bin2hex(random_bytes(5)) . '@trustifybd.local');
    $insert = $pdo->prepare('INSERT INTO customers (name, email, phone, address) VALUES (?, ?, ?, ?)');
    $insert->execute([$name, $insertEmail, $phone, $address]);
    return (int)$pdo->lastInsertId();
}

/**
 * Parse submitted order line items and resolve product/variant metadata.
 */
function order_parse_submitted_items(PDO $pdo, array $post, array $existingLegacyById = []): array
{
    $keys = $post['item_key'] ?? [];
    $prices = $post['item_price'] ?? [];
    $quantities = $post['item_qty'] ?? [];
    if (!is_array($keys) || !is_array($prices) || !is_array($quantities)) {
        throw new InvalidArgumentException('Order items payload is invalid.');
    }

    $productQuery = $pdo->prepare('SELECT id, name, price FROM products WHERE id = ? LIMIT 1');
    $variantQuery = $pdo->prepare('SELECT v.id, v.product_id, v.name AS variant_name, v.price, p.name AS product_name FROM product_variants v INNER JOIN products p ON p.id = v.product_id WHERE v.id = ? AND v.product_id = ? LIMIT 1');

    $parsed = [];
    foreach ($keys as $index => $rawKey) {
        $key = trim((string)$rawKey);
        if ($key === '') {
            continue;
        }
        $qty = filter_var($quantities[$index] ?? null, FILTER_VALIDATE_INT);
        if ($qty === false || $qty < 1 || $qty > 999) {
            throw new InvalidArgumentException('Each item quantity must be between 1 and 999.');
        }

        $priceRaw = trim((string)($prices[$index] ?? ''));
        $unitPrice = $priceRaw === '' ? null : filter_var($priceRaw, FILTER_VALIDATE_FLOAT);
        if ($unitPrice !== null && ($unitPrice === false || $unitPrice < 0)) {
            throw new InvalidArgumentException('Each item unit price must be a non-negative number.');
        }

        if (preg_match('/^p:(\d+)$/', $key, $matches)) {
            $productId = (int)$matches[1];
            $productQuery->execute([$productId]);
            $product = $productQuery->fetch();
            if (!$product) {
                throw new InvalidArgumentException('One of the selected products no longer exists.');
            }
            $parsed[] = [
                'product_id' => $productId,
                'variant_id' => null,
                'product_name' => (string)$product['name'],
                'unit_price' => $unitPrice !== null ? (float)$unitPrice : (float)$product['price'],
                'quantity' => $qty,
            ];
        } elseif (preg_match('/^v:(\d+):(\d+)$/', $key, $matches)) {
            $productId = (int)$matches[1];
            $variantId = (int)$matches[2];
            $variantQuery->execute([$variantId, $productId]);
            $variant = $variantQuery->fetch();
            if (!$variant) {
                throw new InvalidArgumentException('One of the selected product options no longer exists.');
            }
            $parsed[] = [
                'product_id' => $productId,
                'variant_id' => $variantId,
                'product_name' => (string)$variant['product_name'] . ' — ' . (string)$variant['variant_name'],
                'unit_price' => $unitPrice !== null ? (float)$unitPrice : (float)$variant['price'],
                'quantity' => $qty,
            ];
        } elseif (preg_match('/^legacy:(\d+)$/', $key, $matches)) {
            $legacyId = (int)$matches[1];
            if (!isset($existingLegacyById[$legacyId])) {
                throw new InvalidArgumentException('Referenced legacy order item was not found.');
            }
            $legacy = $existingLegacyById[$legacyId];
            $parsed[] = [
                'product_id' => null,
                'variant_id' => null,
                'product_name' => (string)$legacy['product_name'],
                'unit_price' => $unitPrice !== null ? (float)$unitPrice : (float)$legacy['unit_price'],
                'quantity' => $qty,
            ];
        } else {
            throw new InvalidArgumentException('One of the selected order items is invalid.');
        }
    }

    if (!$parsed) {
        throw new InvalidArgumentException('Add at least one item to the order.');
    }
    if (count($parsed) > 50) {
        throw new InvalidArgumentException('An order can contain up to 50 line items.');
    }
    return $parsed;
}

$error = '';
$formOpen = false;
$formOrder = null;
$formItems = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        csrf_check($_POST['_token'] ?? null);
        $action = (string)($_POST['action'] ?? 'update_status');
        $pdo = db();

        if ($action === 'delete') {
            $orderId = (int)($_POST['id'] ?? 0);
            $pdo->beginTransaction();
            try {
                $orderQuery = $pdo->prepare('SELECT id, status, stock_returned FROM orders WHERE id = ? FOR UPDATE');
                $orderQuery->execute([$orderId]);
                $order = $orderQuery->fetch();
                if (!$order) {
                    throw new InvalidArgumentException('Order not found.');
                }
                if (
                    in_array($order['status'], ['Pending', 'Confirmed'], true)
                    && !(int)$order['stock_returned']
                ) {
                    $itemsQuery = $pdo->prepare('SELECT product_id, variant_id, quantity FROM order_items WHERE order_id = ?');
                    $itemsQuery->execute([$orderId]);
                    order_restore_items_stock($pdo, $itemsQuery->fetchAll());
                }
                $pdo->prepare('DELETE FROM orders WHERE id = ?')->execute([$orderId]);
                $pdo->commit();
            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $exception;
            }
            $_SESSION['admin_notice'] = 'Order deleted.';
            admin_redirect('orders.php');
        } elseif ($action === 'save') {
            $orderId = (int)($_POST['id'] ?? 0);
            $isNew = $orderId <= 0;

            $customerIdInput = (int)($_POST['customer_id'] ?? 0);
            $customerName = required_string($_POST, 'customer_name', 120);
            $phoneRaw = trim((string)($_POST['phone'] ?? ''));
            $phone = preg_replace('/[\s-]/', '', $phoneRaw);
            if (!valid_phone($phone)) {
                throw new InvalidArgumentException('Enter a valid Bangladesh mobile number (e.g. 017XXXXXXXX).');
            }
            $address = required_string($_POST, 'address', 500);
            $customerEmail = trim((string)($_POST['customer_email'] ?? ''));

            $zone = (string)($_POST['delivery_zone'] ?? '');
            if (!in_array($zone, $allowedZones, true)) {
                throw new InvalidArgumentException('Choose a valid delivery area.');
            }
            $deliveryFeeRaw = trim((string)($_POST['delivery_fee'] ?? ''));
            $deliveryFee = $deliveryFeeRaw === ''
                ? $defaultDelivery[$zone]
                : filter_var($deliveryFeeRaw, FILTER_VALIDATE_FLOAT);
            if ($deliveryFee === false || $deliveryFee < 0) {
                throw new InvalidArgumentException('Delivery fee must be a valid non-negative number.');
            }

            $paymentMethod = required_string($_POST, 'payment_method', 24);
            $status = (string)($_POST['status'] ?? 'Pending');
            if (!in_array($status, $allowedStatuses, true)) {
                throw new InvalidArgumentException('Choose a valid order status.');
            }

            $pdo->beginTransaction();
            try {
                $existingOrder = null;
                $existingItems = [];
                $existingLegacyById = [];
                if (!$isNew) {
                    $orderQuery = $pdo->prepare('SELECT * FROM orders WHERE id = ? FOR UPDATE');
                    $orderQuery->execute([$orderId]);
                    $existingOrder = $orderQuery->fetch();
                    if (!$existingOrder) {
                        throw new InvalidArgumentException('Order not found.');
                    }
                    $itemsQuery = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
                    $itemsQuery->execute([$orderId]);
                    $existingItems = $itemsQuery->fetchAll();
                    foreach ($existingItems as $existingItem) {
                        if ($existingItem['product_id'] === null) {
                            $existingLegacyById[(int)$existingItem['id']] = $existingItem;
                        }
                    }
                }

                $newItems = order_parse_submitted_items($pdo, $_POST, $existingLegacyById);
                $subtotal = 0.0;
                foreach ($newItems as $item) {
                    $subtotal += $item['unit_price'] * $item['quantity'];
                }
                $total = $subtotal + (float)$deliveryFee;

                if (!$isNew && !(int)$existingOrder['stock_returned']) {
                    order_restore_items_stock($pdo, $existingItems);
                }

                $stockReturned = $status === 'Cancelled' ? 1 : 0;
                if ($status !== 'Cancelled') {
                    order_deduct_items_stock($pdo, $newItems);
                }

                $resolvedCustomerId = order_resolve_customer_id(
                    $pdo,
                    $customerIdInput > 0 ? $customerIdInput : (int)($existingOrder['customer_id'] ?? 0),
                    $customerName,
                    $phone,
                    $address,
                    $customerEmail
                );

                if ($isNew) {
                    $orderCode = 'TB' . date('ymd') . strtoupper(bin2hex(random_bytes(3)));
                    $insertOrder = $pdo->prepare(
                        'INSERT INTO orders (order_code, customer_id, customer_name, phone, address, delivery_zone, subtotal, delivery_fee, total, payment_method, status, stock_returned) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                    );
                    $insertOrder->execute([
                        $orderCode,
                        $resolvedCustomerId,
                        $customerName,
                        $phone,
                        $address,
                        $zone,
                        $subtotal,
                        (float)$deliveryFee,
                        $total,
                        $paymentMethod,
                        $status,
                        $stockReturned,
                    ]);
                    $orderId = (int)$pdo->lastInsertId();
                } else {
                    $updateOrder = $pdo->prepare(
                        'UPDATE orders SET customer_id = ?, customer_name = ?, phone = ?, address = ?, delivery_zone = ?, subtotal = ?, delivery_fee = ?, total = ?, payment_method = ?, status = ?, stock_returned = ? WHERE id = ?'
                    );
                    $updateOrder->execute([
                        $resolvedCustomerId,
                        $customerName,
                        $phone,
                        $address,
                        $zone,
                        $subtotal,
                        (float)$deliveryFee,
                        $total,
                        $paymentMethod,
                        $status,
                        $stockReturned,
                        $orderId,
                    ]);
                    $pdo->prepare('DELETE FROM order_items WHERE order_id = ?')->execute([$orderId]);
                }

                $insertLine = $pdo->prepare(
                    'INSERT INTO order_items (order_id, product_id, variant_id, product_name, unit_price, quantity) VALUES (?, ?, ?, ?, ?, ?)'
                );
                foreach ($newItems as $item) {
                    $insertLine->execute([
                        $orderId,
                        $item['product_id'],
                        $item['variant_id'],
                        $item['product_name'],
                        $item['unit_price'],
                        $item['quantity'],
                    ]);
                }

                $pdo->commit();
            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $exception;
            }

            $_SESSION['admin_notice'] = $isNew ? 'Order created.' : 'Order updated.';
            admin_redirect('orders.php?view=' . $orderId);
        } elseif ($action === 'update_status') {
            $orderId = (int)($_POST['id'] ?? 0);
            $status = (string)($_POST['status'] ?? '');
            if (!in_array($status, $allowedStatuses, true)) {
                throw new InvalidArgumentException('Choose a valid order status.');
            }
            $pdo->beginTransaction();
            try {
                $orderQuery = $pdo->prepare('SELECT status, stock_returned FROM orders WHERE id = ? FOR UPDATE');
                $orderQuery->execute([$orderId]);
                $order = $orderQuery->fetch();
                if (!$order) {
                    throw new InvalidArgumentException('Order not found.');
                }

                if (
                    $status === 'Cancelled'
                    && in_array($order['status'], ['Pending', 'Confirmed'], true)
                    && !(int)$order['stock_returned']
                ) {
                    $itemsQuery = $pdo->prepare('SELECT product_id, variant_id, quantity FROM order_items WHERE order_id = ?');
                    $itemsQuery->execute([$orderId]);
                    order_restore_items_stock($pdo, $itemsQuery->fetchAll());
                    $pdo->prepare('UPDATE orders SET status = ?, stock_returned = 1 WHERE id = ?')->execute([$status, $orderId]);
                } elseif ($order['status'] === 'Cancelled' && $status !== 'Cancelled' && (int)$order['stock_returned']) {
                    $itemsQuery = $pdo->prepare('SELECT product_id, variant_id, product_name, quantity FROM order_items WHERE order_id = ?');
                    $itemsQuery->execute([$orderId]);
                    $items = $itemsQuery->fetchAll();
                    if (array_filter($items, static fn($item) => $item['product_id'] === null)) {
                        throw new InvalidArgumentException('This order contains a removed product and cannot be reopened.');
                    }
                    order_deduct_items_stock($pdo, $items);
                    $pdo->prepare('UPDATE orders SET status = ?, stock_returned = 0 WHERE id = ?')->execute([$status, $orderId]);
                } else {
                    $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?')->execute([$status, $orderId]);
                }
                $pdo->commit();
            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $exception;
            }
            $_SESSION['admin_notice'] = 'Order status updated.';
            admin_redirect('orders.php?view=' . $orderId);
        } else {
            throw new InvalidArgumentException('Choose a valid order action.');
        }
    } catch (Throwable $exception) {
        $error = $exception->getMessage();
        if (($_POST['action'] ?? '') === 'save') {
            $formOpen = true;
            $formOrder = [
                'id' => (int)($_POST['id'] ?? 0),
                'order_code' => (string)($_POST['order_code'] ?? ''),
                'customer_id' => (int)($_POST['customer_id'] ?? 0),
                'customer_name' => (string)($_POST['customer_name'] ?? ''),
                'phone' => (string)($_POST['phone'] ?? ''),
                'address' => (string)($_POST['address'] ?? ''),
                'delivery_zone' => (string)($_POST['delivery_zone'] ?? 'inside_dhaka'),
                'delivery_fee' => (string)($_POST['delivery_fee'] ?? $defaultDelivery['inside_dhaka']),
                'payment_method' => (string)($_POST['payment_method'] ?? 'COD'),
                'status' => (string)($_POST['status'] ?? 'Pending'),
            ];
            $keys = is_array($_POST['item_key'] ?? null) ? $_POST['item_key'] : [];
            $prices = is_array($_POST['item_price'] ?? null) ? $_POST['item_price'] : [];
            $qtys = is_array($_POST['item_qty'] ?? null) ? $_POST['item_qty'] : [];
            foreach ($keys as $i => $key) {
                $formItems[] = [
                    'key' => (string)$key,
                    'unit_price' => (string)($prices[$i] ?? ''),
                    'quantity' => (string)($qtys[$i] ?? '1'),
                ];
            }
        }
    }
}

if (!$formOpen && isset($_GET['create'])) {
    $formOpen = true;
    $formOrder = [
        'id' => 0,
        'order_code' => '',
        'customer_id' => 0,
        'customer_name' => '',
        'phone' => '',
        'address' => '',
        'delivery_zone' => 'inside_dhaka',
        'delivery_fee' => (string)$defaultDelivery['inside_dhaka'],
        'payment_method' => 'COD',
        'status' => 'Pending',
    ];
    $formItems = [['key' => '', 'unit_price' => '', 'quantity' => '1']];
} elseif (!$formOpen && isset($_GET['edit'])) {
    $editQuery = db()->prepare('SELECT * FROM orders WHERE id = ?');
    $editQuery->execute([(int)$_GET['edit']]);
    $editRow = $editQuery->fetch();
    if ($editRow) {
        $formOpen = true;
        $formOrder = $editRow;
        $itemQuery = db()->prepare('SELECT * FROM order_items WHERE order_id = ? ORDER BY id');
        $itemQuery->execute([$editRow['id']]);
        foreach ($itemQuery->fetchAll() as $row) {
            if ($row['product_id'] === null) {
                $key = 'legacy:' . (int)$row['id'];
            } elseif ($row['variant_id'] !== null) {
                $key = 'v:' . (int)$row['product_id'] . ':' . (int)$row['variant_id'];
            } else {
                $key = 'p:' . (int)$row['product_id'];
            }
            $formItems[] = [
                'id' => (int)$row['id'],
                'key' => $key,
                'product_name' => (string)$row['product_name'],
                'unit_price' => (string)$row['unit_price'],
                'quantity' => (string)$row['quantity'],
            ];
        }
        if (!$formItems) {
            $formItems = [['key' => '', 'unit_price' => '', 'quantity' => '1']];
        }
    }
}

$customers = [];
$catalogOptions = [];
if ($formOpen) {
    $customers = db()->query('SELECT id, name, email, phone, address FROM customers ORDER BY name ASC, id DESC LIMIT 200')->fetchAll();
    $products = db()->query('SELECT id, name, price, stock, is_active FROM products ORDER BY is_active DESC, name ASC')->fetchAll();
    $variantsByProduct = [];
    foreach (db()->query('SELECT id, product_id, name, price, stock FROM product_variants ORDER BY sort_order ASC, id ASC')->fetchAll() as $variant) {
        $variantsByProduct[(int)$variant['product_id']][] = $variant;
    }
    foreach ($products as $product) {
        $pid = (int)$product['id'];
        $inactiveTag = !(int)$product['is_active'] ? ' [Draft]' : '';
        if (!empty($variantsByProduct[$pid])) {
            foreach ($variantsByProduct[$pid] as $variant) {
                $catalogOptions[] = [
                    'key' => 'v:' . $pid . ':' . (int)$variant['id'],
                    'label' => $product['name'] . ' — ' . $variant['name'] . $inactiveTag . ' (৳' . number_format((float)$variant['price']) . ' · Stock: ' . (int)$variant['stock'] . ')',
                    'price' => (float)$variant['price'],
                ];
            }
        } else {
            $catalogOptions[] = [
                'key' => 'p:' . $pid,
                'label' => $product['name'] . $inactiveTag . ' (৳' . number_format((float)$product['price']) . ' · Stock: ' . (int)$product['stock'] . ')',
                'price' => (float)$product['price'],
            ];
        }
    }
}

$search = trim((string)($_GET['search'] ?? ''));
$statusFilter = trim((string)($_GET['status'] ?? ''));
if ($statusFilter !== '' && !in_array($statusFilter, $allowedStatuses, true)) {
    $statusFilter = '';
}
$query = db()->prepare(
    'SELECT * FROM orders WHERE (:search_empty = 1 OR order_code LIKE :code_like OR customer_name LIKE :name_like OR phone LIKE :phone_like) AND (:status_empty = 1 OR status = :status_val) ORDER BY created_at DESC LIMIT 100'
);
$like = '%' . $search . '%';
$query->execute([
    'search_empty' => $search === '' ? 1 : 0,
    'code_like' => $like,
    'name_like' => $like,
    'phone_like' => $like,
    'status_empty' => $statusFilter === '' ? 1 : 0,
    'status_val' => $statusFilter,
]);
$orders = $query->fetchAll();

$selected = null;
$items = [];
if (!$formOpen && isset($_GET['view'])) {
    $query = db()->prepare('SELECT o.*, c.email AS customer_email FROM orders o LEFT JOIN customers c ON c.id = o.customer_id WHERE o.id = ?');
    $query->execute([(int)$_GET['view']]);
    $selected = $query->fetch() ?: null;
    if ($selected) {
        $query = db()->prepare('SELECT product_name, unit_price, quantity FROM order_items WHERE order_id = ? ORDER BY id');
        $query->execute([$selected['id']]);
        $items = $query->fetchAll();
    }
}

$filterQuery = '';
if ($search !== '') {
    $filterQuery .= '&search=' . rawurlencode($search);
}
if ($statusFilter !== '') {
    $filterQuery .= '&status=' . rawurlencode($statusFilter);
}

admin_header('Orders');
?>
<div class="admin-heading">
  <div>
    <span class="admin-kicker">Fulfillment</span>
    <h1>Orders</h1>
    <p>Create, inspect, edit, and manage customer orders.</p>
  </div>
  <?php if (!$formOpen): ?>
    <a class="admin-button" href="<?= e(app_url('admin/orders.php?create=1')) ?>">New order +</a>
  <?php else: ?>
    <a class="admin-button button-secondary" href="<?= e(app_url('admin/orders.php')) ?>">Back to orders</a>
  <?php endif; ?>
</div>

<?php if ($error): ?><div class="admin-error"><?= e($error) ?></div><?php endif; ?>

<?php if ($formOpen && $formOrder): ?>
  <?php $isEditing = !empty($formOrder['id']); ?>
  <section class="admin-panel">
    <div class="panel-heading">
      <h2><?= $isEditing ? 'Edit order · ' . e($formOrder['order_code']) : 'Create order' ?></h2>
      <?php if ($isEditing): ?>
        <div class="table-actions">
          <a href="<?= e(app_url('admin/orders.php?view=' . (int)$formOrder['id'])) ?>">Inspect</a>
          <a href="<?= e(app_url('admin/invoice.php?id=' . (int)$formOrder['id'])) ?>">Invoice ↗</a>
        </div>
      <?php endif; ?>
    </div>
    <form class="admin-form" method="post" id="order-crud-form">
      <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" value="<?= (int)$formOrder['id'] ?>">
      <input type="hidden" name="order_code" value="<?= e($formOrder['order_code'] ?? '') ?>">

      <label class="wide">Customer account (optional — auto-fills details or creates a walk-in record)
        <select name="customer_id" id="order-customer-select">
          <option value="0">New / match by phone or email</option>
          <?php foreach ($customers as $customer): ?>
            <option
              value="<?= (int)$customer['id'] ?>"
              data-name="<?= e($customer['name']) ?>"
              data-phone="<?= e($customer['phone'] ?? '') ?>"
              data-address="<?= e($customer['address'] ?? '') ?>"
              <?= (int)$formOrder['customer_id'] === (int)$customer['id'] ? 'selected' : '' ?>
            ><?= e($customer['name']) ?><?= !empty($customer['phone']) ? ' · ' . e($customer['phone']) : '' ?> (<?= e($customer['email']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </label>

      <label>Customer name<input name="customer_name" id="order-customer-name" required maxlength="120" value="<?= e($formOrder['customer_name']) ?>"></label>
      <label>Phone number<input name="phone" id="order-customer-phone" required maxlength="24" placeholder="017XXXXXXXX" value="<?= e($formOrder['phone']) ?>"></label>
      <?php if (!$isEditing): ?>
        <label>Customer email (optional)<input name="customer_email" type="email" maxlength="190" placeholder="Used only if creating a new customer" value="<?= e((string)($_POST['customer_email'] ?? '')) ?>"></label>
      <?php endif; ?>
      <label>Delivery area
        <select name="delivery_zone" id="order-delivery-zone">
          <option value="inside_dhaka" data-fee="<?= e((string)$defaultDelivery['inside_dhaka']) ?>" <?= $formOrder['delivery_zone'] === 'inside_dhaka' ? 'selected' : '' ?>>Inside Dhaka (৳<?= number_format($defaultDelivery['inside_dhaka']) ?>)</option>
          <option value="outside_dhaka" data-fee="<?= e((string)$defaultDelivery['outside_dhaka']) ?>" <?= $formOrder['delivery_zone'] === 'outside_dhaka' ? 'selected' : '' ?>>Outside Dhaka (৳<?= number_format($defaultDelivery['outside_dhaka']) ?>)</option>
        </select>
      </label>
      <label>Delivery fee (৳)<input name="delivery_fee" id="order-delivery-fee" type="number" min="0" step="0.01" required value="<?= e((string)$formOrder['delivery_fee']) ?>"></label>
      <label>Payment method
        <select name="payment_method">
          <?php foreach ($paymentMethods as $method): ?>
            <option value="<?= e($method) ?>" <?= ($formOrder['payment_method'] ?? 'COD') === $method ? 'selected' : '' ?>><?= e($method) ?></option>
          <?php endforeach; ?>
          <?php if (!in_array($formOrder['payment_method'] ?? 'COD', $paymentMethods, true)): ?>
            <option value="<?= e($formOrder['payment_method']) ?>" selected><?= e($formOrder['payment_method']) ?></option>
          <?php endif; ?>
        </select>
      </label>
      <label>Order status
        <select name="status">
          <?php foreach ($allowedStatuses as $status): ?>
            <option value="<?= e($status) ?>" <?= $formOrder['status'] === $status ? 'selected' : '' ?>><?= e($status) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="wide">Delivery address<textarea name="address" id="order-customer-address" rows="2" required maxlength="500"><?= e($formOrder['address']) ?></textarea></label>

      <div class="wide variant-admin-section">
        <div class="panel-heading">
          <div>
            <h3>Order items</h3>
            <p>Select products from the catalog. Stock is automatically adjusted on save.</p>
          </div>
          <button class="admin-button" type="button" id="add-order-item">Add item</button>
        </div>
        <div id="order-item-rows">
          <?php foreach ($formItems as $itemRow): ?>
            <div class="order-item-row">
              <label>Product
                <select name="item_key[]" class="order-item-select" required>
                  <option value="">Choose a product...</option>
                  <?php if (str_starts_with((string)$itemRow['key'], 'legacy:')): ?>
                    <option value="<?= e($itemRow['key']) ?>" data-price="<?= e($itemRow['unit_price']) ?>" selected><?= e($itemRow['product_name'] ?? 'Removed product') ?> (Removed from catalog)</option>
                  <?php endif; ?>
                  <?php foreach ($catalogOptions as $option): ?>
                    <option value="<?= e($option['key']) ?>" data-price="<?= e((string)$option['price']) ?>" <?= $itemRow['key'] === $option['key'] ? 'selected' : '' ?>><?= e($option['label']) ?></option>
                  <?php endforeach; ?>
                </select>
              </label>
              <label>Unit price (৳)<input name="item_price[]" class="order-item-price" type="number" min="0" step="0.01" required value="<?= e((string)$itemRow['unit_price']) ?>"></label>
              <label>Qty<input name="item_qty[]" class="order-item-qty" type="number" min="1" max="999" required value="<?= e((string)$itemRow['quantity']) ?>"></label>
              <button class="variant-remove order-item-remove" type="button">Remove</button>
            </div>
          <?php endforeach; ?>
        </div>
        <div class="summary-row" id="order-live-summary">
          <span>Estimated total (subtotal + delivery)</span>
          <strong id="order-live-total">৳0.00</strong>
        </div>
      </div>

      <div class="admin-form-actions">
        <button class="admin-button" type="submit"><?= $isEditing ? 'Save order changes' : 'Create order' ?></button>
        <a href="<?= e(app_url('admin/orders.php')) ?>">Cancel</a>
      </div>
    </form>
  </section>

  <template id="order-item-template">
    <div class="order-item-row">
      <label>Product
        <select name="item_key[]" class="order-item-select" required>
          <option value="">Choose a product...</option>
          <?php foreach ($catalogOptions as $option): ?>
            <option value="<?= e($option['key']) ?>" data-price="<?= e((string)$option['price']) ?>"><?= e($option['label']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>Unit price (৳)<input name="item_price[]" class="order-item-price" type="number" min="0" step="0.01" required value=""></label>
      <label>Qty<input name="item_qty[]" class="order-item-qty" type="number" min="1" max="999" required value="1"></label>
      <button class="variant-remove order-item-remove" type="button">Remove</button>
    </div>
  </template>
<?php endif; ?>

<?php if ($selected): ?>
  <section class="admin-panel order-detail-admin">
    <div class="panel-heading">
      <h2><?= e($selected['order_code']) ?> · <?= e($selected['customer_name']) ?></h2>
      <div class="table-actions">
        <a href="<?= e(app_url('admin/orders.php?edit=' . (int)$selected['id'])) ?>">Edit order</a>
        <a href="<?= e(app_url('admin/invoice.php?id=' . (int)$selected['id'])) ?>">Invoice ↗</a>
        <form method="post" onsubmit="return confirm('Delete this order? Stock for Pending/Confirmed orders will be restored.')">
          <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="id" value="<?= (int)$selected['id'] ?>">
          <button type="submit">Delete</button>
        </form>
        <a href="<?= e(app_url('admin/orders.php')) ?>">Close details ×</a>
      </div>
    </div>
    <div class="order-customer">
      <span><strong>Phone</strong><?= e($selected['phone']) ?><?php if (!empty($selected['customer_email'])): ?><br><?= e($selected['customer_email']) ?><?php endif; ?></span>
      <span><strong>Ship to</strong><?= e($selected['address']) ?></span>
      <span><strong>Area &amp; Payment</strong><?= $selected['delivery_zone'] === 'inside_dhaka' ? 'Inside Dhaka' : 'Outside Dhaka' ?> · <?= e($selected['payment_method']) ?></span>
    </div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Item</th><th>Unit price</th><th>Qty</th><th>Line total</th></tr></thead>
        <tbody>
          <?php foreach ($items as $item): ?>
            <tr>
              <td><?= e($item['product_name']) ?></td>
              <td>৳<?= number_format((float)$item['unit_price']) ?></td>
              <td><?= (int)$item['quantity'] ?></td>
              <td>৳<?= number_format((float)$item['unit_price'] * (int)$item['quantity']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="summary-row">
      <span>Subtotal<?= !empty($selected['discount_amount']) && (float)$selected['discount_amount'] > 0 ? ' − discount' . (!empty($selected['coupon_code']) ? ' (' . e($selected['coupon_code']) . ')' : '') : '' ?> + delivery</span>
      <strong>৳<?= number_format((float)$selected['subtotal']) ?><?php if (!empty($selected['discount_amount']) && (float)$selected['discount_amount'] > 0): ?> − ৳<?= number_format((float)$selected['discount_amount']) ?><?php endif; ?> + ৳<?= number_format((float)$selected['delivery_fee']) ?> = ৳<?= number_format((float)$selected['total']) ?></strong>
    </div>
    <form class="status-form" method="post">
      <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="update_status">
      <input type="hidden" name="id" value="<?= (int)$selected['id'] ?>">
      <label>Update status
        <select name="status">
          <?php foreach ($allowedStatuses as $status): ?>
            <option <?= $status === $selected['status'] ? 'selected' : '' ?>><?= $status ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <button class="admin-button">Save status</button>
    </form>
  </section>
<?php endif; ?>

<section class="admin-panel">
  <form class="admin-search" method="get">
    <input name="search" value="<?= e($search) ?>" placeholder="Search code, customer or phone">
    <select name="status" aria-label="Filter by status">
      <option value="">All statuses</option>
      <?php foreach ($allowedStatuses as $status): ?>
        <option value="<?= e($status) ?>" <?= $statusFilter === $status ? 'selected' : '' ?>><?= e($status) ?></option>
      <?php endforeach; ?>
    </select>
    <button class="admin-button">Filter orders</button>
  </form>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Order</th><th>Customer</th><th>Phone</th><th>Total</th><th>Status</th><th>Placed</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach ($orders as $order): ?>
          <tr>
            <td><strong><?= e($order['order_code']) ?></strong></td>
            <td><?= e($order['customer_name']) ?></td>
            <td><?= e($order['phone']) ?></td>
            <td>৳<?= number_format((float)$order['total']) ?></td>
            <td><span class="status status-<?= strtolower($order['status']) ?>"><?= e($order['status']) ?></span></td>
            <td><?= e($order['created_at']) ?></td>
            <td>
              <div class="table-actions">
                <a href="<?= e(app_url('admin/orders.php?view=' . (int)$order['id'] . $filterQuery)) ?>">Inspect</a>
                <a href="<?= e(app_url('admin/orders.php?edit=' . (int)$order['id'])) ?>">Edit</a>
                <a href="<?= e(app_url('admin/invoice.php?id=' . (int)$order['id'])) ?>">Invoice ↗</a>
                <form method="post" onsubmit="return confirm('Delete this order? Stock for Pending/Confirmed orders will be restored.')">
                  <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= (int)$order['id'] ?>">
                  <button type="submit">Delete</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$orders): ?>
          <tr><td colspan="7">No matching orders.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<?php if ($formOpen): ?>
<script>
(function () {
  var customerSelect = document.getElementById('order-customer-select');
  var nameInput = document.getElementById('order-customer-name');
  var phoneInput = document.getElementById('order-customer-phone');
  var addressInput = document.getElementById('order-customer-address');
  var zoneSelect = document.getElementById('order-delivery-zone');
  var feeInput = document.getElementById('order-delivery-fee');
  var rowsContainer = document.getElementById('order-item-rows');
  var itemTemplate = document.getElementById('order-item-template');
  var totalEl = document.getElementById('order-live-total');

  function updateSummary() {
    var subtotal = 0;
    rowsContainer.querySelectorAll('.order-item-row').forEach(function (row) {
      var price = parseFloat(row.querySelector('.order-item-price').value) || 0;
      var qty = parseInt(row.querySelector('.order-item-qty').value, 10) || 0;
      subtotal += price * qty;
    });
    var fee = parseFloat(feeInput.value) || 0;
    totalEl.textContent = '৳' + subtotal.toFixed(2) + ' + ৳' + fee.toFixed(2) + ' = ৳' + (subtotal + fee).toFixed(2);
  }

  if (customerSelect) {
    customerSelect.addEventListener('change', function () {
      var opt = customerSelect.options[customerSelect.selectedIndex];
      if (!opt || customerSelect.value === '0') return;
      if (opt.dataset.name) nameInput.value = opt.dataset.name;
      if (opt.dataset.phone) phoneInput.value = opt.dataset.phone;
      if (opt.dataset.address) addressInput.value = opt.dataset.address;
    });
  }

  if (zoneSelect) {
    zoneSelect.addEventListener('change', function () {
      var opt = zoneSelect.options[zoneSelect.selectedIndex];
      if (opt && opt.dataset.fee !== undefined) {
        feeInput.value = opt.dataset.fee;
        updateSummary();
      }
    });
  }

  document.addEventListener('click', function (event) {
    if (event.target.id === 'add-order-item') {
      rowsContainer.appendChild(itemTemplate.content.cloneNode(true));
      updateSummary();
    }
    if (event.target.classList.contains('order-item-remove')) {
      var rows = rowsContainer.querySelectorAll('.order-item-row');
      if (rows.length > 1) {
        event.target.closest('.order-item-row').remove();
        updateSummary();
      }
    }
  });

  rowsContainer.addEventListener('change', function (event) {
    if (event.target.classList.contains('order-item-select')) {
      var opt = event.target.options[event.target.selectedIndex];
      var priceInput = event.target.closest('.order-item-row').querySelector('.order-item-price');
      if (opt && opt.dataset.price !== undefined) {
        priceInput.value = opt.dataset.price;
      }
      updateSummary();
    }
  });

  rowsContainer.addEventListener('input', updateSummary);
  feeInput.addEventListener('input', updateSummary);
  updateSummary();
})();
</script>
<?php endif; ?>
<?php admin_footer(); ?>
