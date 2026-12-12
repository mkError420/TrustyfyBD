<?php
declare(strict_types=1);

function place_order(array $data): array
{
    $name = required_string($data, 'customer_name', 120);
    $phone = preg_replace('/[\s-]/', '', required_string($data, 'phone', 24));
    if (!valid_phone($phone)) {
        throw new InvalidArgumentException('Enter a valid Bangladesh mobile number.');
    }
    $address = required_string($data, 'address', 500);
    $zone = (string)($data['delivery_zone'] ?? '');
    if (!in_array($zone, ['inside_dhaka', 'outside_dhaka'], true)) {
        throw new InvalidArgumentException('Choose a valid delivery area.');
    }
    $items = $data['items'] ?? [];
    if (!is_array($items) || !$items || count($items) > 30) {
        throw new InvalidArgumentException('Your cart is empty or contains too many products.');
    }

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $quantities = [];
        foreach ($items as $item) {
            if (!is_array($item)) {
                throw new InvalidArgumentException('One or more cart items are invalid.');
            }
            $id = filter_var($item['id'] ?? null, FILTER_VALIDATE_INT);
            $quantity = filter_var($item['quantity'] ?? null, FILTER_VALIDATE_INT);
            if (!$id || !$quantity || $quantity < 1 || $quantity > 20) {
                throw new InvalidArgumentException('One or more cart quantities are invalid.');
            }
            $quantities[$id] = ($quantities[$id] ?? 0) + $quantity;
            if ($quantities[$id] > 20) {
                throw new InvalidArgumentException('A product quantity cannot exceed 20.');
            }
        }

        $normalized = [];
        $subtotal = 0.0;
        $productQuery = $pdo->prepare('SELECT id, name, price, stock FROM products WHERE id=? AND is_active=1 FOR UPDATE');
        foreach ($quantities as $id => $quantity) {
            $productQuery->execute([$id]);
            $product = $productQuery->fetch();
            if (!$product || (int)$product['stock'] < $quantity) {
                throw new InvalidArgumentException('A product is unavailable or no longer has enough stock.');
            }
            $subtotal += (float)$product['price'] * $quantity;
            $normalized[] = [$product, $quantity];
        }
        $settings = site_settings();
        $delivery = (float)($zone === 'inside_dhaka' ? $settings['delivery_dhaka'] : $settings['delivery_outside']);
        $code = 'TB' . date('ymd') . strtoupper(bin2hex(random_bytes(3)));
        $insert = $pdo->prepare('INSERT INTO orders (order_code, customer_name, phone, address, delivery_zone, subtotal, delivery_fee, total, payment_method) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $insert->execute([$code, $name, $phone, $address, $zone, $subtotal, $delivery, $subtotal + $delivery, 'COD']);
        $orderId = (int)$pdo->lastInsertId();
        $line = $pdo->prepare('INSERT INTO order_items (order_id, product_id, product_name, unit_price, quantity) VALUES (?, ?, ?, ?, ?)');
        $stock = $pdo->prepare('UPDATE products SET stock=stock-? WHERE id=?');
        foreach ($normalized as [$product, $quantity]) {
            $line->execute([$orderId, $product['id'], $product['name'], $product['price'], $quantity]);
            $stock->execute([$quantity, $product['id']]);
        }
        $pdo->commit();
        return ['order_code' => $code, 'total' => $subtotal + $delivery, 'delivery_fee' => $delivery];
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}
