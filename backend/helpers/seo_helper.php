<?php
declare(strict_types=1);

function json_ld(array $data): string
{
    return '<script type="application/ld+json">' . json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . '</script>';
}

function site_origin(): string
{
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    return $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
}

function render_sitemap(): never
{
    header('Content-Type: application/xml; charset=utf-8');
    $urls = ['/', '/shop.php', '/about.php', '/contact.php'];
    try {
        foreach (db()->query("SELECT slug FROM products WHERE is_active = 1")->fetchAll() as $product) {
            $urls[] = '/product.php?slug=' . rawurlencode($product['slug']);
        }
    } catch (Throwable $exception) {
        error_log($exception->getMessage());
    }
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">";
    foreach ($urls as $url) {
        echo '<url><loc>' . e(site_origin() . $url) . '</loc></url>';
    }
    echo '</urlset>';
    exit;
}
