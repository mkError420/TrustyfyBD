<?php
require_once dirname(__DIR__) . '/bootstrap.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        json_response(['error' => 'Method not allowed.'], 405);
    }
    $filters = [
        'q' => trim((string)($_GET['q'] ?? '')),
        'category' => trim((string)($_GET['category'] ?? '')),
        'sort' => (string)($_GET['sort'] ?? 'newest'),
        'min' => $_GET['min'] ?? '',
        'max' => $_GET['max'] ?? '',
        'page' => $_GET['page'] ?? 1,
        'limit' => $_GET['limit'] ?? 12,
    ];
    if (!empty($_GET['ids'])) {
        $ids = array_values(array_unique(array_filter(array_map('intval', explode(',', (string)$_GET['ids'])), static fn($id) => $id > 0)));
        if (!$ids || count($ids) > 30) {
            json_response(['products' => []]);
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $statement = db()->prepare("SELECT p.id, p.name, p.slug, p.image_url,
            COALESCE((SELECT MIN(v.price) FROM product_variants v WHERE v.product_id=p.id), p.price) AS price,
            CASE WHEN EXISTS (SELECT 1 FROM product_variants v WHERE v.product_id=p.id)
                THEN (SELECT COALESCE(SUM(v.stock),0) FROM product_variants v WHERE v.product_id=p.id)
                ELSE p.stock END AS stock
            FROM products p WHERE p.is_active=1 AND p.id IN ($placeholders)");
        $statement->execute($ids);
        $products = $statement->fetchAll();
        $variants = db()->prepare('SELECT id, name, price, stock FROM product_variants WHERE product_id=? ORDER BY sort_order, id');
        foreach ($products as &$product) {
            $product['image_url'] = public_image_url($product['image_url']);
            $variants->execute([$product['id']]);
            $product['variants'] = $variants->fetchAll();
        }
        unset($product);
        json_response(['products' => $products]);
    }
    $products = find_products($filters);
    foreach ($products as &$product) {
        $product['image_url'] = public_image_url((string)$product['image_url']);
        $product['url'] = app_url('product.php?slug=' . rawurlencode((string)$product['slug']));
    }
    unset($product);
    json_response(['products' => $products, 'total' => product_count($filters)]);
} catch (Throwable $exception) {
    error_log($exception->getMessage());
    json_response(['error' => 'Products are temporarily unavailable.'], 500);
}
