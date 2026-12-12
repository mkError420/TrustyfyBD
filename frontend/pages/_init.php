<?php
declare(strict_types=1);

$bootstrap = dirname(__DIR__) . '/backend/bootstrap.php';
if (!is_file($bootstrap)) {
    $bootstrap = dirname(__DIR__, 2) . '/backend/bootstrap.php';
}
require_once $bootstrap;

$pageTitle = $pageTitle ?? APP_NAME;
$pageDescription = $pageDescription ?? site_settings()['seo_description'];
