<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/csrf.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/customer_auth.php';
require_once __DIR__ . '/helpers/response.php';
require_once __DIR__ . '/helpers/validator.php';
require_once __DIR__ . '/helpers/seo_helper.php';
require_once __DIR__ . '/helpers/upload.php';
require_once __DIR__ . '/controllers/ProductController.php';
require_once __DIR__ . '/controllers/CategoryController.php';
require_once __DIR__ . '/controllers/OrderController.php';
require_once __DIR__ . '/controllers/CustomerController.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'httponly' => true,
        'secure' => $secure,
        'samesite' => 'Lax',
        'path' => '/',
    ]);
    session_start();
}

function site_settings(): array
{
    static $settings;
    if ($settings !== null) {
        return $settings;
    }
    $settings = [
        'brand_name' => APP_NAME,
        'tagline' => APP_TAGLINE,
        'announcement' => 'Thoughtful finds, delivered across Bangladesh.',
        'delivery_dhaka' => APP_DEFAULT_DHAKA_DELIVERY,
        'delivery_outside' => APP_DEFAULT_OUTSIDE_DELIVERY,
        'seo_description' => 'Discover useful gadgets, fashion, travel and lifestyle essentials at TrustifyBD.',
    ];
    $rows = db()->query('SELECT setting_key, setting_value FROM settings')->fetchAll();
    foreach ($rows as $row) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
    return $settings;
}
