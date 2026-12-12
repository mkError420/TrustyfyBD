<?php
declare(strict_types=1);

function find_categories(): array
{
    return db()->query('SELECT c.*, COUNT(p.id) AS product_count FROM categories c LEFT JOIN products p ON p.category_id=c.id AND p.is_active=1 GROUP BY c.id ORDER BY c.name')->fetchAll();
}
