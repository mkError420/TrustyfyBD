<?php
declare(strict_types=1);

$bootstrap = dirname(__DIR__) . '/backend/bootstrap.php';
if (!is_file($bootstrap)) {
    $bootstrap = dirname(__DIR__, 2) . '/backend/bootstrap.php';
}
require_once $bootstrap;

function admin_header(string $title): void
{
    header('Content-Type: text/html; charset=UTF-8');
    $isLoggedIn = !empty($_SESSION['admin_id']);
    $currentScript = basename((string)($_SERVER['SCRIPT_NAME'] ?? 'index.php'));
    ?><!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?> | TrustifyBD Admin</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Atma:wght@400;600;700&family=Galada:wght@400&family=Hind+Siliguri:wght@400;500;600;700&family=Mina:wght@400;700&family=Noto+Sans+Bengali:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(asset_url('css/variables.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset_url('css/reset.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset_url('css/admin.css')) ?>">
</head>
<body class="admin-body">
<?php if ($isLoggedIn): ?>
  <div class="admin-mobile-bar">
    <a href="<?= e(app_url('admin/index.php')) ?>" class="admin-brand" style="padding:0;margin:0;border:0">
      <span class="brand-mark">T</span>
      <span>TrustifyBD <small>ADMIN</small></span>
    </a>
    <button type="button" class="admin-menu-btn" aria-label="Toggle navigation" onclick="document.getElementById('admin-sidebar').classList.toggle('is-open')">☰</button>
  </div>
  <div class="admin-shell">
    <aside id="admin-sidebar" class="admin-sidebar">
      <a href="<?= e(app_url('admin/index.php')) ?>" class="admin-brand">
        <span class="brand-mark">T</span>
        <span>TrustifyBD <small>ADMIN PANEL</small></span>
      </a>
      <nav class="admin-nav" aria-label="Admin navigation">
        <a class="<?= $currentScript === 'index.php' ? 'is-active' : '' ?>" href="<?= e(app_url('admin/index.php')) ?>">◈ Overview</a>
        <a class="<?= $currentScript === 'products.php' ? 'is-active' : '' ?>" href="<?= e(app_url('admin/products.php')) ?>">✦ Products</a>
        <a class="<?= $currentScript === 'categories.php' ? 'is-active' : '' ?>" href="<?= e(app_url('admin/categories.php')) ?>">▤ Collections</a>
        <a class="<?= $currentScript === 'reviews.php' ? 'is-active' : '' ?>" href="<?= e(app_url('admin/reviews.php')) ?>">★ Reviews</a>
        <a class="<?= $currentScript === 'orders.php' ? 'is-active' : '' ?>" href="<?= e(app_url('admin/orders.php')) ?>">↗ Orders</a>
        <a class="<?= $currentScript === 'settings.php' ? 'is-active' : '' ?>" href="<?= e(app_url('admin/settings.php')) ?>">⚙ Settings</a>
      </nav>
      <div class="admin-sidebar-foot">
        <a class="admin-store-link" href="<?= e(app_url('index.php')) ?>" target="_blank" rel="noopener">View storefront <span>↗</span></a>
        <form method="post" action="<?= e(app_url('admin/logout.php')) ?>">
          <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
          <button class="admin-logout" type="submit">Sign out →</button>
        </form>
      </div>
    </aside>
    <main class="admin-main">
      <?php if (!empty($_SESSION['admin_notice'])): ?>
        <div class="admin-notice"><?= e($_SESSION['admin_notice']) ?></div>
        <?php unset($_SESSION['admin_notice']); ?>
      <?php endif; ?>
<?php else: ?>
  <main class="admin-login-wrap">
<?php endif;
}

function admin_footer(): void
{
    $isLoggedIn = !empty($_SESSION['admin_id']);
    if ($isLoggedIn): ?>
    </main>
  </div>
<?php else: ?>
  </main>
<?php endif; ?>
</body>
</html><?php
}

function admin_redirect(string $target): never
{
    header('Location: ' . app_url('admin/' . $target));
    exit;
}
