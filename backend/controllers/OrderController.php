<?php
declare(strict_types=1);

function place_order(array $data, int $customerId): array
{
    $zone = (string)($data['delivery_zone'] ?? '');
    if (!in_array($zone, ['inside_dhaka', 'outside_dhaka'], true)) {
        throw new InvalidArgumentException('Choose a valid delivery area.');
    }
    $items = $data['items'] ?? [];
    if (!is_array($items) || !$items || count($items) > 30) {
        throw new InvalidArgumentException('Your cart is empty or contains too many products.');
    }

    $pdo = db();
    ensure_coupon_schema($pdo);
    $pdo->beginTransaction();
    try {
        $customerQuery = $pdo->prepare('SELECT id, name, phone, address FROM customers WHERE id=? FOR UPDATE');
        $customerQuery->execute([$customerId]);
        $customer = $customerQuery->fetch();
        if (!$customer || !customer_profile_complete($customer)) {
            throw new InvalidArgumentException('Complete your account name, phone number, and delivery address before ordering.');
        }
        $name = (string)$customer['name'];
        $phone = preg_replace('/[\s-]/', '', (string)$customer['phone']);
        $address = (string)$customer['address'];
        if (!valid_phone($phone)) {
            throw new InvalidArgumentException('Update your account with a valid Bangladesh mobile number before ordering.');
        }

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
            $variantRaw = $item['variant_id'] ?? null;
            $variantId = $variantRaw === null || $variantRaw === '' ? null : filter_var($variantRaw, FILTER_VALIDATE_INT);
            if ($variantId === false || ($variantId !== null && $variantId < 1)) {
                throw new InvalidArgumentException('One or more product options are invalid.');
            }
            $key = $id . ':' . ($variantId ?: 0);
            $quantities[$key] = [
                'id' => $id,
                'variant_id' => $variantId ?: null,
                'quantity' => ($quantities[$key]['quantity'] ?? 0) + $quantity,
            ];
            if ($quantities[$key]['quantity'] > 20) {
                throw new InvalidArgumentException('A product quantity cannot exceed 20.');
            }
        }

        $normalized = [];
        $subtotal = 0.0;
        $productQuery = $pdo->prepare('SELECT id, name, price, stock FROM products WHERE id=? AND is_active=1 FOR UPDATE');
        $variantQuery = $pdo->prepare('SELECT id, name, price, stock FROM product_variants WHERE id=? AND product_id=? FOR UPDATE');
        $hasVariants = $pdo->prepare('SELECT id FROM product_variants WHERE product_id=? LIMIT 1');
        foreach ($quantities as $entry) {
            $productQuery->execute([$entry['id']]);
            $product = $productQuery->fetch();
            if (!$product) {
                throw new InvalidArgumentException('A product is unavailable or no longer has enough stock.');
            }
            $variant = null;
            if ($entry['variant_id']) {
                $variantQuery->execute([$entry['variant_id'], $product['id']]);
                $variant = $variantQuery->fetch();
                if (!$variant || (int)$variant['stock'] < $entry['quantity']) {
                    throw new InvalidArgumentException('The selected product option is unavailable or out of stock.');
                }
            } else {
                $hasVariants->execute([$product['id']]);
                if ($hasVariants->fetch()) {
                    throw new InvalidArgumentException('Choose an option for each product before ordering.');
                }
                if ((int)$product['stock'] < $entry['quantity']) {
                    throw new InvalidArgumentException('A product is unavailable or no longer has enough stock.');
                }
            }
            $itemPrice = $variant ? (float)$variant['price'] : (float)$product['price'];
            $subtotal += $itemPrice * $entry['quantity'];
            $normalized[] = [$product, $variant, $itemPrice, $entry['quantity']];
        }
        $settings = site_settings();
        $delivery = (float)($zone === 'inside_dhaka' ? $settings['delivery_dhaka'] : $settings['delivery_outside']);

        $couponCode = null;
        $discountAmount = 0.0;
        $rawCoupon = trim((string)($data['coupon_code'] ?? ''));
        if ($rawCoupon !== '') {
            $couponItems = array_map(
                static fn($entry) => [
                    'product_id' => (int)$entry[0]['id'],
                    'line_total' => (float)$entry[2] * (int)$entry[3],
                ],
                $normalized
            );
            $evaluated = evaluate_coupon_for_items($pdo, $rawCoupon, $couponItems, true);
            $couponCode = $evaluated['code'];
            $discountAmount = $evaluated['discount'];
            $pdo->prepare('UPDATE coupons SET used_count = used_count + 1 WHERE id = ?')->execute([(int)$evaluated['coupon']['id']]);
        }

        $total = max(0.0, $subtotal - $discountAmount) + $delivery;
        $code = 'TB' . date('ymd') . strtoupper(bin2hex(random_bytes(3)));
        $insert = $pdo->prepare('INSERT INTO orders (order_code, customer_id, customer_name, phone, address, delivery_zone, subtotal, discount_amount, delivery_fee, total, coupon_code, payment_method) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $insert->execute([$code, $customerId, $name, $phone, $address, $zone, $subtotal, $discountAmount, $delivery, $total, $couponCode, 'COD']);
        $orderId = (int)$pdo->lastInsertId();
        $line = $pdo->prepare('INSERT INTO order_items (order_id, product_id, variant_id, product_name, unit_price, quantity) VALUES (?, ?, ?, ?, ?, ?)');
        $stock = $pdo->prepare('UPDATE products SET stock=stock-? WHERE id=?');
        $variantStock = $pdo->prepare('UPDATE product_variants SET stock=stock-? WHERE id=? AND product_id=?');
        foreach ($normalized as [$product, $variant, $itemPrice, $quantity]) {
            $itemName = $product['name'] . ($variant ? ' — ' . $variant['name'] : '');
            $line->execute([$orderId, $product['id'], $variant['id'] ?? null, $itemName, $itemPrice, $quantity]);
            if ($variant) {
                $variantStock->execute([$quantity, $variant['id'], $product['id']]);
            } else {
                $stock->execute([$quantity, $product['id']]);
            }
        }
        $pdo->commit();
        return ['order_code' => $code, 'total' => $total, 'delivery_fee' => $delivery, 'discount' => $discountAmount, 'coupon_code' => $couponCode];
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}
