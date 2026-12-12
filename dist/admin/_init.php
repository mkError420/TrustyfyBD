<?php
declare(strict_types=1);

$bootstrap = dirname(__DIR__) . '/backend/bootstrap.php';
if (!is_file($bootstrap)) {
    $bootstrap = dirname(__DIR__, 2) . '/backend/bootstrap.php';
}
require_once $bootstrap;

function admin_header(string $title): void
{
    ?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= e($title) ?> | TrustifyBD Admin</title><link rel="stylesheet" href="<?= e(asset_url('css/variables.css')) ?>"><link rel="stylesheet" href="<?= e(asset_url('css/reset.css')) ?>"><link rel="stylesheet" href="<?= e(asset_url('css/admin.css')) ?>"></head><body class="admin-body"><header class="admin-top"><a href="<?= e(app_url('admin/index.php')) ?>" class="admin-brand"><span class="brand-mark">T</span> TrustifyBD <small>ADMIN</small></a><?php if (!empty($_SESSION['admin_id'])): ?><nav><a href="<?= e(app_url('admin/index.php')) ?>">Overview</a><a href="<?= e(app_url('admin/products.php')) ?>">Products</a><a href="<?= e(app_url('admin/categories.php')) ?>">Categories</a><a href="<?= e(app_url('admin/orders.php')) ?>">Orders</a><a href="<?= e(app_url('admin/settings.php')) ?>">Settings</a></nav><form method="post" action="<?= e(app_url('admin/logout.php')) ?>"><input type="hidden" name="_token" value="<?= e(csrf_token()) ?>"><button class="admin-logout">Sign out</button></form><?php endif; ?></header><main class="admin-main"><?php if (!empty($_SESSION['admin_notice'])): ?><div class="admin-notice"><?= e($_SESSION['admin_notice']) ?></div><?php unset($_SESSION['admin_notice']); endif; ?><?php
}

function admin_footer(): void
{
    ?></main></body></html><?php
}

function admin_redirect(string $target): never
{
    header('Location: ' . app_url('admin/' . $target));
    exit;
}
