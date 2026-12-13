<?php
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__, 2));
define('APP_NAME', 'TrustifyBD');
define('APP_TAGLINE', 'Unique Finds. Smart Prices.');
define('APP_CURRENCY', 'BDT');
define('APP_TIMEZONE', 'Asia/Dhaka');
define('APP_DEFAULT_DHAKA_DELIVERY', 70);
define('APP_DEFAULT_OUTSIDE_DELIVERY', 130);

date_default_timezone_set(APP_TIMEZONE);

function app_url(string $path = ''): string
{
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/');
    $base = str_replace('\\', '/', dirname($script));
    if ($base === '.' || $base === '/') {
        $base = '';
    } elseif (preg_match('~/(admin|pages)$~', $base)) {
        $base = str_replace('\\', '/', dirname($base));
        if ($base === '/') {
            $base = '';
        }
    } elseif (preg_match('~/backend/api$~', $base)) {
        $base = str_replace('\\', '/', dirname(dirname($base)));
        if ($base === '/') {
            $base = '';
        }
    }
    return $base . ($path !== '' ? '/' . ltrim($path, '/') : '');
}

function asset_url(string $path): string
{
    $assetRoot = is_dir(APP_ROOT . '/frontend/assets') ? 'frontend/assets' : 'assets';
    return app_url($assetRoot . '/' . ltrim($path, '/'));
}

function public_image_url(?string $path): string
{
    if (!$path) {
        return asset_url('images/placeholder.svg');
    }
    if (preg_match('~^https?://~i', $path)) {
        return $path;
    }
    if (str_starts_with($path, 'frontend/assets/')) {
        return asset_url(substr($path, strlen('frontend/assets/')));
    }
    return app_url($path);
}
