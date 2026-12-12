<?php
$settings = site_settings();
$pageTitle = $pageTitle ?? $settings['brand_name'];
$pageDescription = $pageDescription ?? $settings['seo_description'];
$fullTitle = $pageTitle === $settings['brand_name'] ? $pageTitle . ' — ' . $settings['tagline'] : $pageTitle . ' | ' . $settings['brand_name'];
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="<?= e($pageDescription) ?>">
  <meta name="theme-color" content="#0f172a">
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="<?= e($settings['brand_name']) ?>">
  <meta property="og:title" content="<?= e($fullTitle) ?>">
  <meta property="og:description" content="<?= e($pageDescription) ?>">
  <meta property="og:url" content="<?= e(site_origin() . ($_SERVER['REQUEST_URI'] ?? '/')) ?>">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <title><?= e($fullTitle) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(asset_url('css/variables.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset_url('css/reset.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset_url('css/layout.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset_url('css/components.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset_url('css/responsive.css')) ?>">
</head>
<body>
<div class="announcement"><?= e($settings['announcement']) ?></div>
<header class="site-header">
  <div class="container header-row">
    <a class="brand" href="<?= e(app_url('index.php')) ?>" aria-label="<?= e($settings['brand_name']) ?> home">
      <span class="brand-mark">T</span><span><?= e($settings['brand_name']) ?><small><?= e($settings['tagline']) ?></small></span>
    </a>
    <form class="header-search" action="<?= e(app_url('shop.php')) ?>" method="get" role="search">
      <label class="sr-only" for="site-search">Search products</label>
      <input id="site-search" name="q" type="search" placeholder="Search useful finds..." value="<?= e((string)($_GET['q'] ?? '')) ?>">
      <button aria-label="Search">⌕</button>
    </form>
    <div class="header-actions">
      <a href="<?= e(app_url('track-order.php')) ?>">Track order</a>
      <a class="cart-link" href="<?= e(app_url('cart.php')) ?>">Cart <span class="cart-count" data-cart-count>0</span></a>
      <button class="menu-toggle" type="button" aria-label="Open menu" aria-expanded="false">☰</button>
    </div>
  </div>
  <nav class="main-nav" aria-label="Main navigation">
    <div class="container nav-row">
      <a href="<?= e(app_url('index.php')) ?>">Home</a><a href="<?= e(app_url('shop.php')) ?>">Shop all</a>
      <a href="<?= e(app_url('shop.php?category=smart-gadgets')) ?>">Smart Gadgets</a>
      <a href="<?= e(app_url('shop.php?category=fashion-accessories')) ?>">Fashion</a>
      <a href="<?= e(app_url('shop.php?category=travel-beauty')) ?>">Travel &amp; Beauty</a>
      <a href="<?= e(app_url('shop.php?category=islamic-lifestyle')) ?>">Islamic Lifestyle</a>
    </div>
  </nav>
</header>
<main>
