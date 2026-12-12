<?php
declare(strict_types=1);

function product_filter_sql(array $filters): array
{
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
        $where[] = 'p.stock > 0';
    }
    if (!empty($filters['on_sale'])) {
        $where[] = 'p.compare_at_price IS NOT NULL AND p.compare_at_price > p.price';
    }
    if (isset($filters['min']) && $filters['min'] !== '') {
        $where[] = 'p.price >= :min';
        $params['min'] = max(0, (float)$filters['min']);
    }
    if (isset($filters['max']) && $filters['max'] !== '') {
        $where[] = 'p.price <= :max';
        $params['max'] = max(0, (float)$filters['max']);
    }
    return [implode(' AND ', $where), $params];
}

function find_products(array $filters = []): array
{
    [$whereSql, $params] = product_filter_sql($filters);
    $sorts = ['newest' => 'p.created_at DESC', 'price_asc' => 'p.price ASC', 'price_desc' => 'p.price DESC'];
    $sort = $sorts[$filters['sort'] ?? 'newest'] ?? $sorts['newest'];
    $limit = min(48, max(1, (int)($filters['limit'] ?? 12)));
    $page = max(1, (int)($filters['page'] ?? 1));
    $offset = ($page - 1) * $limit;
    $sql = 'SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE ' . $whereSql . " ORDER BY $sort LIMIT $limit OFFSET $offset";
    $statement = db()->prepare($sql);
    $statement->execute($params);
    return $statement->fetchAll();
}

function find_product(string $slug): ?array
{
    $statement = db()->prepare('SELECT p.*, c.name AS category_name, c.slug AS category_slug FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE p.slug = ? AND p.is_active = 1 LIMIT 1');
    $statement->execute([$slug]);
    $product = $statement->fetch();
    return $product ?: null;
}

function product_count(array $filters = []): int
{
    [$whereSql, $params] = product_filter_sql($filters);
    $statement = db()->prepare('SELECT COUNT(*) FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE ' . $whereSql);
    $statement->execute($params);
    return (int)$statement->fetchColumn();
}
