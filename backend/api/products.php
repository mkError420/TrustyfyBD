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
        $statement = db()->prepare("SELECT id, name, slug, price, stock, image_url FROM products WHERE is_active=1 AND id IN ($placeholders)");
        $statement->execute($ids);
        $products = $statement->fetchAll();
        foreach ($products as &$product) {
            $product['image_url'] = public_image_url($product['image_url']);
        }
        unset($product);
        json_response(['products' => $products]);
    }
    $products = find_products($filters);
    json_response(['products' => $products, 'total' => product_count($filters)]);
} catch (Throwable $exception) {
    error_log($exception->getMessage());
    json_response(['error' => 'Products are temporarily unavailable.'], 500);
}
