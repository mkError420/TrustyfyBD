<?php
header('Content-Type: text/html; charset=UTF-8');
$settings = site_settings();
$pageTitle = $pageTitle ?? $settings['brand_name'];
$pageDescription = $pageDescription ?? $settings['seo_description'];
$fullTitle = $pageTitle === $settings['brand_name']
    ? $pageTitle . ' — ' . $settings['tagline']
    : $pageTitle . ' | ' . $settings['brand_name'];
$currentScript = basename((string)($_SERVER['SCRIPT_NAME'] ?? 'index.php'));
$currentCategory = trim((string)($_GET['category'] ?? ''));
$navCategories = array_slice(find_categories(), 0, 5);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="<?= e($pageDescription) ?>">
  <meta name="theme-color" content="#f7f5ef">
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="<?= e($settings['brand_name']) ?>">
  <meta property="og:title" content="<?= e($fullTitle) ?>">
  <meta property="og:description" content="<?= e($pageDescription) ?>">
  <meta property="og:url" content="<?= e(site_origin() . ($_SERVER['REQUEST_URI'] ?? '/')) ?>">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <title><?= e($fullTitle) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(asset_url('css/variables.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset_url('css/reset.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset_url('css/layout.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset_url('css/components.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset_url('css/responsive.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset_url('css/storefront.css')) ?>">
</head>
<body>
<div class="announcement">✦ <?= e($settings['announcement']) ?></div>
<header class="site-header">
  <div class="container header-row">
    <a class="brand" href="<?= e(app_url('index.php')) ?>" aria-label="<?= e($settings['brand_name']) ?> home">
      <?php if ($settings['site_logo_url'] !== ''): ?>
        <img class="brand-logo-full" src="<?= e(public_image_url($settings['site_logo_url'])) ?>" alt="<?= e($settings['brand_name']) ?>">
      <?php else: ?>
        <span class="brand-mark"><?= e(strtoupper(substr(trim((string)$settings['brand_name']), 0, 1) ?: 'T')) ?></span>
        <span><?= e($settings['brand_name']) ?><small><?= e($settings['tagline']) ?></small></span>
      <?php endif; ?>
    </a>
    <form class="header-search" action="<?= e(app_url('shop.php')) ?>" method="get" role="search" data-shop-url="<?= e(app_url('shop.php')) ?>">
      <label class="sr-only" for="site-search">Search products</label>
      <input id="site-search" name="q" type="search" autocomplete="off" placeholder="Search gadgets, accessories, gifts..." value="<?= e((string)($_GET['q'] ?? '')) ?>">
      <button type="submit" aria-label="Search">⌕</button>
      <div class="search-results-dropdown" data-search-results hidden role="listbox" aria-label="Matching products"></div>
    </form>
    <div class="header-actions">
      <a class="header-link-pill" href="<?= e(app_url('track-order.php')) ?>">Track order</a>
      <a class="header-link-pill" href="<?= e(app_url('account.php')) ?>"><?= empty($_SESSION['customer_id']) ? 'Sign in' : 'My account' ?></a>
      <a class="cart-link" href="<?= e(app_url('cart.php')) ?>">Cart <span class="cart-count" data-cart-count>0</span></a>
      <button class="menu-toggle" type="button" aria-label="Open menu" aria-expanded="false">☰</button>
    </div>
  </div>
  <nav class="main-nav" aria-label="Main navigation">
    <div class="nav-drawer-head">
      <span class="nav-drawer-title"><?= e($settings['brand_name']) ?></span>
      <button class="nav-drawer-close" type="button" aria-label="Close menu">×</button>
    </div>
    <div class="container nav-row">
      <a class="<?= $currentScript === 'index.php' ? 'is-active' : '' ?>" href="<?= e(app_url('index.php')) ?>">Home</a>
      <a class="<?= $currentScript === 'shop.php' && $currentCategory === '' ? 'is-active' : '' ?>" href="<?= e(app_url('shop.php')) ?>">Shop all</a>
      <?php foreach ($navCategories as $navCategory): ?>
        <a class="<?= $currentScript === 'shop.php' && $currentCategory === $navCategory['slug'] ? 'is-active' : '' ?>" href="<?= e(app_url('shop.php?category=' . rawurlencode($navCategory['slug']))) ?>"><?= e($navCategory['name']) ?></a>
      <?php endforeach; ?>
      <a class="<?= $currentScript === 'about.php' ? 'is-active' : '' ?>" href="<?= e(app_url('about.php')) ?>">About</a>
      <a class="<?= $currentScript === 'contact.php' ? 'is-active' : '' ?>" href="<?= e(app_url('contact.php')) ?>">Contact</a>
      <a class="nav-mobile-only" href="<?= e(app_url('track-order.php')) ?>">Track order</a>
      <a class="nav-mobile-only" href="<?= e(app_url('account.php')) ?>"><?= empty($_SESSION['customer_id']) ? 'Sign in' : 'My account' ?></a>
    </div>
  </nav>
  <div class="nav-backdrop" data-nav-backdrop hidden></div>
</header>
<main>
