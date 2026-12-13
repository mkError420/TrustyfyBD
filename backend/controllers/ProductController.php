<?php
declare(strict_types=1);

function product_filter_sql(array $filters): array
{
    $price = '(SELECT MIN(pv.price) FROM product_variants pv WHERE pv.product_id=p.id)';
    $stock = '(SELECT COALESCE(SUM(pv.stock),0) FROM product_variants pv WHERE pv.product_id=p.id)';
    $where = ['p.is_active = 1'];
    $params = [];
    if (!empty($filters['q'])) {
        $where[] = '(p.name LIKE :name_q OR p.short_description LIKE :description_q)';
        $params['name_q'] = '%' . $filters['q'] . '%';
        $params['description_q'] = '%' . $filters['q'] . '%';
    }
    if (!empty($filters['category'])) {
        $where[] = 'c.slug = :category';
        $params['category'] = $filters['category'];
    }
    if (!empty($filters['featured'])) {
        $where[] = 'p.is_featured = 1';
    }
    if (!empty($filters['in_stock'])) {
        $where[] = '(CASE WHEN EXISTS (SELECT 1 FROM product_variants pv WHERE pv.product_id=p.id) THEN ' . $stock . ' ELSE p.stock END) > 0';
    }
    if (!empty($filters['on_sale'])) {
        $where[] = 'p.compare_at_price IS NOT NULL AND p.compare_at_price > COALESCE(' . $price . ', p.price)';
    }
    if (isset($filters['min']) && $filters['min'] !== '') {
        $where[] = 'COALESCE(' . $price . ', p.price) >= :min';
        $params['min'] = max(0, (float)$filters['min']);
    }
    if (isset($filters['max']) && $filters['max'] !== '') {
        $where[] = 'COALESCE(' . $price . ', p.price) <= :max';
        $params['max'] = max(0, (float)$filters['max']);
    }
    return [implode(' AND ', $where), $params];
}

function find_products(array $filters = []): array
{
    [$whereSql, $params] = product_filter_sql($filters);
    $price = 'COALESCE((SELECT MIN(pv.price) FROM product_variants pv WHERE pv.product_id=p.id), p.price)';
    $stock = 'CASE WHEN EXISTS (SELECT 1 FROM product_variants pv WHERE pv.product_id=p.id) THEN (SELECT COALESCE(SUM(pv.stock),0) FROM product_variants pv WHERE pv.product_id=p.id) ELSE p.stock END';
    $sorts = ['newest' => 'p.created_at DESC, p.id DESC', 'price_asc' => $price . ' ASC', 'price_desc' => $price . ' DESC'];
    $sort = $sorts[$filters['sort'] ?? 'newest'] ?? $sorts['newest'];
    $limit = min(48, max(1, (int)($filters['limit'] ?? 12)));
    $page = max(1, (int)($filters['page'] ?? 1));
    $offset = ($page - 1) * $limit;
    $sql = 'SELECT p.*, ' . $price . ' AS available_price, ' . $stock . ' AS available_stock, EXISTS (SELECT 1 FROM product_variants pv WHERE pv.product_id=p.id) AS has_variants, c.name AS category_name, c.slug AS category_slug FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE ' . $whereSql . " ORDER BY $sort LIMIT $limit OFFSET $offset";
    $statement = db()->prepare($sql);
    $statement->execute($params);
    $products = $statement->fetchAll();
    foreach ($products as &$product) {
        $product['price'] = $product['available_price'];
        $product['stock'] = $product['available_stock'];
        unset($product['available_price'], $product['available_stock']);
    }
    unset($product);
    return $products;
}

function ensure_product_videos_schema(PDO $pdo): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;
    $pdo->exec("CREATE TABLE IF NOT EXISTS product_videos (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        product_id INT UNSIGNED NOT NULL,
        video_url VARCHAR(500) NOT NULL,
        sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_product_videos_product_sort (product_id, sort_order),
        CONSTRAINT fk_product_videos_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}

function find_product(string $slug): ?array
{
    $pdo = db();
    ensure_product_videos_schema($pdo);
    $statement = $pdo->prepare('SELECT p.*, c.name AS category_name, c.slug AS category_slug FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE p.slug = ? AND p.is_active = 1 LIMIT 1');
    $statement->execute([$slug]);
    $product = $statement->fetch();
    if (!$product) {
        return null;
    }
    $variants = $pdo->prepare('SELECT id, name, price, stock FROM product_variants WHERE product_id=? ORDER BY sort_order, id');
    $variants->execute([$product['id']]);
    $product['variants'] = $variants->fetchAll();
    if ($product['variants']) {
        $product['price'] = min(array_map(static fn($variant) => (float)$variant['price'], $product['variants']));
        $product['stock'] = array_sum(array_map(static fn($variant) => (int)$variant['stock'], $product['variants']));
    }
    $images = $pdo->prepare('SELECT image_url FROM product_images WHERE product_id=? ORDER BY sort_order, id');
    $images->execute([$product['id']]);
    $product['gallery_images'] = array_merge(
        $product['image_url'] ? [$product['image_url']] : [],
        array_column($images->fetchAll(), 'image_url')
    );
    $videos = $pdo->prepare('SELECT video_url FROM product_videos WHERE product_id=? ORDER BY sort_order, id');
    $videos->execute([$product['id']]);
    $product['gallery_videos'] = array_column($videos->fetchAll(), 'video_url');
    return $product;
}

function product_count(array $filters = []): int
{
    [$whereSql, $params] = product_filter_sql($filters);
    $statement = db()->prepare('SELECT COUNT(*) FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE ' . $whereSql);
    $statement->execute($params);
    return (int)$statement->fetchColumn();
}
