<?php
declare(strict_types=1);

function ensure_coupon_schema(PDO $pdo): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    $pdo->exec("CREATE TABLE IF NOT EXISTS coupons (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        code VARCHAR(40) NOT NULL UNIQUE,
        discount_type ENUM('percent','fixed') NOT NULL DEFAULT 'percent',
        discount_value DECIMAL(10,2) NOT NULL,
        min_order_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
        max_discount DECIMAL(10,2) NULL,
        usage_limit INT UNSIGNED NULL,
        used_count INT UNSIGNED NOT NULL DEFAULT 0,
        expires_at DATETIME NULL,
        applies_to_all TINYINT(1) NOT NULL DEFAULT 0,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $pdo->exec("CREATE TABLE IF NOT EXISTS coupon_products (
        coupon_id INT UNSIGNED NOT NULL,
        product_id INT UNSIGNED NOT NULL,
        PRIMARY KEY (coupon_id, product_id),
        CONSTRAINT fk_coupon_products_coupon FOREIGN KEY (coupon_id) REFERENCES coupons(id) ON DELETE CASCADE,
        CONSTRAINT fk_coupon_products_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $columns = array_column($pdo->query('SHOW COLUMNS FROM orders')->fetchAll(), 'Field');
    if (!in_array('coupon_code', $columns, true)) {
        $pdo->exec('ALTER TABLE orders ADD COLUMN coupon_code VARCHAR(40) NULL AFTER total');
    }
    if (!in_array('discount_amount', $columns, true)) {
        $pdo->exec('ALTER TABLE orders ADD COLUMN discount_amount DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER subtotal');
    }
}

function normalize_coupon_code(string $code): string
{
    return strtoupper(trim($code));
}

function evaluate_coupon_for_items(PDO $pdo, string $rawCode, array $items, bool $lockForOrder = false): array
{
    $code = normalize_coupon_code($rawCode);
    if ($code === '' || strlen($code) > 40) {
        throw new InvalidArgumentException('Enter a valid coupon code.');
    }

    $sql = 'SELECT * FROM coupons WHERE code = ? LIMIT 1' . ($lockForOrder ? ' FOR UPDATE' : '');
    $query = $pdo->prepare($sql);
    $query->execute([$code]);
    $coupon = $query->fetch();

    if (!$coupon || !(int)$coupon['is_active']) {
        throw new InvalidArgumentException('This coupon code is invalid or inactive.');
    }
    if (!empty($coupon['expires_at']) && strtotime((string)$coupon['expires_at']) < time()) {
        throw new InvalidArgumentException('This coupon code has expired.');
    }
    if ($coupon['usage_limit'] !== null && (int)$coupon['used_count'] >= (int)$coupon['usage_limit']) {
        throw new InvalidArgumentException('This coupon has reached its usage limit.');
    }

    $cartSubtotal = 0.0;
    foreach ($items as $item) {
        $cartSubtotal += (float)$item['line_total'];
    }
    if ($cartSubtotal <= 0) {
        throw new InvalidArgumentException('Your cart is empty.');
    }

    if ((int)$coupon['applies_to_all']) {
        $eligibleSubtotal = $cartSubtotal;
    } else {
        $prodQuery = $pdo->prepare('SELECT product_id FROM coupon_products WHERE coupon_id = ?');
        $prodQuery->execute([(int)$coupon['id']]);
        $allowedProductIds = array_map('intval', array_column($prodQuery->fetchAll(), 'product_id'));
        $eligibleSubtotal = 0.0;
        foreach ($items as $item) {
            if (in_array((int)$item['product_id'], $allowedProductIds, true)) {
                $eligibleSubtotal += (float)$item['line_total'];
            }
        }
        if ($eligibleSubtotal <= 0) {
            throw new InvalidArgumentException('This coupon does not apply to the products in your cart.');
        }
    }

    $minOrder = (float)$coupon['min_order_amount'];
    if ($minOrder > 0 && $cartSubtotal < $minOrder) {
        throw new InvalidArgumentException('Minimum order of ৳' . number_format($minOrder) . ' is required for this coupon.');
    }

    $discountValue = (float)$coupon['discount_value'];
    if ($coupon['discount_type'] === 'percent') {
        $discount = round($eligibleSubtotal * ($discountValue / 100), 2);
        if ($coupon['max_discount'] !== null) {
            $discount = min($discount, (float)$coupon['max_discount']);
        }
    } else {
        $discount = min($eligibleSubtotal, $discountValue);
    }

    $discount = max(0.0, min($eligibleSubtotal, round($discount, 2)));
    if ($discount <= 0) {
        throw new InvalidArgumentException('This coupon provides no discount for the selected items.');
    }

    return [
        'coupon' => $coupon,
        'code' => (string)$coupon['code'],
        'discount' => $discount,
        'eligible_subtotal' => $eligibleSubtotal,
    ];
}

function active_coupons_for_product(int $productId): array
{
    static $cache = null;
    if ($cache === null) {
        $pdo = db();
        ensure_coupon_schema($pdo);
        $rows = $pdo->query(
            'SELECT c.id, c.code, c.discount_type, c.discount_value, c.min_order_amount, c.max_discount, c.expires_at, c.applies_to_all, cp.product_id
             FROM coupons c
             LEFT JOIN coupon_products cp ON cp.coupon_id = c.id
             WHERE c.is_active = 1
               AND (c.expires_at IS NULL OR c.expires_at >= NOW())
               AND (c.usage_limit IS NULL OR c.used_count < c.usage_limit)
             ORDER BY c.discount_value DESC, c.id DESC'
        )->fetchAll();

        $global = [];
        $byProduct = [];
        foreach ($rows as $row) {
            $coupon = [
                'id' => (int)$row['id'],
                'code' => (string)$row['code'],
                'discount_type' => (string)$row['discount_type'],
                'discount_value' => (float)$row['discount_value'],
                'min_order_amount' => (float)$row['min_order_amount'],
                'max_discount' => $row['max_discount'] !== null ? (float)$row['max_discount'] : null,
                'expires_at' => $row['expires_at'] !== null ? (string)$row['expires_at'] : null,
            ];
            if ((int)$row['applies_to_all']) {
                $global[$coupon['id']] = $coupon;
            } elseif ($row['product_id'] !== null) {
                $byProduct[(int)$row['product_id']][$coupon['id']] = $coupon;
            }
        }
        $cache = ['global' => $global, 'by_product' => $byProduct];
    }

    $merged = $cache['global'] + ($cache['by_product'][$productId] ?? []);
    return array_values($merged);
}

function format_coupon_badge_label(array $coupon): string
{
    if ($coupon['discount_type'] === 'percent') {
        return rtrim(rtrim(number_format((float)$coupon['discount_value'], 2), '0'), '.') . '% OFF';
    }
    return '৳' . number_format((float)$coupon['discount_value']) . ' OFF';
}

function format_coupon_expiry(?string $expiresAt): string
{
    if ($expiresAt === null || $expiresAt === '') {
        return 'Limited time offer';
    }
    $ts = strtotime($expiresAt);
    return $ts ? 'Expires ' . date('M j, Y', $ts) : 'Limited time offer';
}
