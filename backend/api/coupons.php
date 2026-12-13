<?php
require_once dirname(__DIR__) . '/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['error' => 'Method not allowed.'], 405);
}

try {
    $payload = request_json();
    csrf_check($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($payload['_token'] ?? null));
    $code = trim((string)($payload['code'] ?? ''));
    $items = $payload['items'] ?? [];
    if (!is_array($items) || !$items) {
        throw new InvalidArgumentException('Add items to your cart before applying a coupon.');
    }

    $pdo = db();
    ensure_coupon_schema($pdo);

    $productQuery = $pdo->prepare('SELECT id, price FROM products WHERE id = ? AND is_active = 1 LIMIT 1');
    $variantQuery = $pdo->prepare('SELECT id, price FROM product_variants WHERE id = ? AND product_id = ? LIMIT 1');

    $normalized = [];
    foreach ($items as $item) {
        if (!is_array($item)) {
            continue;
        }
        $id = filter_var($item['id'] ?? null, FILTER_VALIDATE_INT);
        $qty = filter_var($item['quantity'] ?? null, FILTER_VALIDATE_INT);
        if (!$id || !$qty || $qty < 1) {
            continue;
        }
        $productQuery->execute([$id]);
        $product = $productQuery->fetch();
        if (!$product) {
            continue;
        }
        $unitPrice = (float)$product['price'];
        $variantId = filter_var($item['variant_id'] ?? null, FILTER_VALIDATE_INT);
        if ($variantId && $variantId > 0) {
            $variantQuery->execute([$variantId, $id]);
            $variant = $variantQuery->fetch();
            if ($variant) {
                $unitPrice = (float)$variant['price'];
            }
        }
        $normalized[] = [
            'product_id' => $id,
            'line_total' => $unitPrice * $qty,
        ];
    }

    $result = evaluate_coupon_for_items($pdo, $code, $normalized, false);
    json_response([
        'success' => true,
        'code' => $result['code'],
        'discount' => $result['discount'],
        'eligible_subtotal' => $result['eligible_subtotal'],
        'message' => 'Coupon ' . $result['code'] . ' applied (-৳' . number_format($result['discount']) . ').',
    ]);
} catch (InvalidArgumentException | RuntimeException $exception) {
    json_response(['error' => $exception->getMessage()], http_response_code() === 419 ? 419 : 422);
} catch (Throwable $exception) {
    error_log($exception->getMessage());
    json_response(['error' => 'Unable to apply this coupon right now.'], 500);
}
