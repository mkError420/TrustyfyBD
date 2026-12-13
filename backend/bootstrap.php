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
require_once __DIR__ . '/controllers/CouponController.php';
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
        'site_logo_url' => '',
        'social_facebook' => '',
        'social_instagram' => '',
        'social_youtube' => '',
        'contact_whatsapp' => '',
        'contact_messenger' => '',
        'contact_email' => '',
    ];
    $rows = db()->query('SELECT setting_key, setting_value FROM settings')->fetchAll();
    foreach ($rows as $row) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
    return $settings;
}

function about_page_defaults(): array
{
    return [
        'about_eyebrow' => 'A little about us',
        'about_hero_title' => "Useful things.\nThoughtfully found.",
        'about_hero_subtitle' => 'We believe the best finds are the ones that make everyday life feel sharper, simpler, and more reliable.',
        'about_story_eyebrow' => 'Our promise',
        'about_story_title' => 'Good value should feel effortless.',
        'about_story_body' => "TrustifyBD brings together clever gadgets, everyday accessories, and lifestyle essentials chosen with care. We keep the experience simple: clear prices, responsive service, and Cash on Delivery for customers across Bangladesh.\n\nEvery order is handled by real people who inspect and pack your items before dispatch. We’re growing one thoughtful pick and one happy customer at a time.",
        'about_cta_label' => 'Explore our finds →',
        'about_cta_url' => 'shop.php',
        'about_image_url' => '',
        'about_show_stats' => '1',
        'about_pillar_1_title' => 'Considered picks',
        'about_pillar_1_text' => 'Useful, versatile finds curated for everyday durability and value.',
        'about_pillar_2_title' => 'Clear and simple',
        'about_pillar_2_text' => 'Upfront pricing, transparent delivery fees, and straightforward COD checkout.',
        'about_pillar_3_title' => 'Here to help',
        'about_pillar_3_text' => 'Friendly local support from order placement to doorstep delivery.',
        'about_faqs' => json_encode([
            ['q' => 'How does Cash on Delivery work?', 'a' => 'Place your order online in seconds and pay in cash when your parcel arrives at your doorstep anywhere in Bangladesh.'],
            ['q' => 'How long does delivery take?', 'a' => 'Orders inside Dhaka typically arrive within 1–2 business days, and outside Dhaka within 2–4 business days.'],
            ['q' => 'Can I track my order after placing it?', 'a' => 'Yes. Use the Track Order page with your order code and phone number to check live fulfillment status anytime.'],
        ], JSON_UNESCAPED_UNICODE),
        'about_support_title' => 'Need help or want to check an order?',
        'about_support_text' => 'Browse our latest arrivals, track an active shipment, or reach out to our team directly.',
    ];
}

function about_page_data(): array
{
    $defaults = about_page_defaults();
    $settings = site_settings();
    $data = [];
    foreach ($defaults as $key => $fallback) {
        $data[$key] = isset($settings[$key]) && $settings[$key] !== '' ? (string)$settings[$key] : (string)$fallback;
    }
    $decodedFaqs = json_decode($data['about_faqs'], true);
    $data['faqs'] = is_array($decodedFaqs) ? array_values(array_filter($decodedFaqs, static fn($row) => is_array($row) && trim((string)($row['q'] ?? '')) !== '' && trim((string)($row['a'] ?? '')) !== '')) : [];
    return $data;
}

function hero_section_defaults(): array
{
    return [
        'hero_eyebrow' => 'A little more thought in the everyday',
        'hero_title' => "Good things,\nchosen well.",
        'hero_subtitle' => 'Useful pieces for home, travel and all the in-between. We look for the things you’ll reach for again and again — at prices that feel right.',
        'hero_cta_label' => 'Find your next favourite',
        'hero_cta_url' => 'shop.php',
        'hero_secondary_label' => 'A note about us',
        'hero_secondary_url' => 'about.php',
        'hero_meta_1_num' => '01',
        'hero_meta_1_text' => 'Chosen with care',
        'hero_meta_2_num' => '02',
        'hero_meta_2_text' => 'Delivered nationwide',
        'hero_autoplay_ms' => '4500',
        'hero_slides' => '[]',
    ];
}

function hero_section_data(): array
{
    $defaults = hero_section_defaults();
    $settings = site_settings();
    $data = [];
    foreach ($defaults as $key => $fallback) {
        $data[$key] = isset($settings[$key]) && $settings[$key] !== '' ? (string)$settings[$key] : (string)$fallback;
    }
    $decodedSlides = json_decode($data['hero_slides'], true);
    $data['slides'] = is_array($decodedSlides)
        ? array_values(array_filter($decodedSlides, static fn($row) => is_array($row) && trim((string)($row['image_url'] ?? '')) !== ''))
        : [];
    return $data;
}
