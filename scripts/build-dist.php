<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$dist = $root . DIRECTORY_SEPARATOR . 'dist';

function remove_tree(string $path): void
{
    if (is_dir($path) && !is_link($path)) {
        foreach (new DirectoryIterator($path) as $entry) {
            if ($entry->isDot()) continue;
            $child = $entry->getPathname();
            if ($entry->isDir() && !$entry->isLink()) remove_tree($child);
            else if (!unlink($child)) throw new RuntimeException('Unable to remove ' . $child);
        }
        if (!rmdir($path)) throw new RuntimeException('Unable to remove ' . $path);
    } elseif (file_exists($path) || is_link($path)) {
        if (!unlink($path)) throw new RuntimeException('Unable to remove ' . $path);
    }
}

function copy_tree(string $source, string $destination): void
{
    if (!is_dir($source)) throw new RuntimeException('Required source directory is missing: ' . $source);
    if (!is_dir($destination) && !mkdir($destination, 0755, true) && !is_dir($destination)) {
        throw new RuntimeException('Unable to create deployment directory: ' . $destination);
    }
    foreach (new DirectoryIterator($source) as $entry) {
        if ($entry->isDot()) continue;
        if ($entry->getFilename() === 'local.php') continue;
        $from = $entry->getPathname();
        $to = $destination . DIRECTORY_SEPARATOR . $entry->getFilename();
        if ($entry->isDir() && !$entry->isLink()) copy_tree($from, $to);
        elseif ($entry->isFile() && !copy($from, $to)) throw new RuntimeException('Unable to copy ' . $from);
    }
}

if (realpath($dist) === realpath($root) || $dist === DIRECTORY_SEPARATOR || dirname($dist) !== $root) {
    throw new RuntimeException('Refusing to build to an unsafe output path.');
}
if (file_exists($dist)) remove_tree($dist);
if (!mkdir($dist, 0755, true) && !is_dir($dist)) throw new RuntimeException('Unable to create dist output.');

copy_tree($root . '/frontend/pages', $dist . '/pages');
copy_tree($root . '/frontend/components', $dist . '/components');
copy_tree($root . '/frontend/assets', $dist . '/assets');
copy_tree($root . '/frontend/admin', $dist . '/admin');
copy_tree($root . '/backend', $dist . '/backend');
if (!mkdir($dist . '/database', 0755, true) && !is_dir($dist . '/database')) throw new RuntimeException('Unable to create dist database directory.');
if (!copy($root . '/database/schema.sql', $dist . '/database/schema.sql')) throw new RuntimeException('Unable to copy database schema.');
if (!copy($root . '/database/migrate-product-variants.sql', $dist . '/database/migrate-product-variants.sql')) throw new RuntimeException('Unable to copy database migration.');
if (!mkdir($dist . '/scripts', 0755, true) && !is_dir($dist . '/scripts')) throw new RuntimeException('Unable to create dist scripts directory.');
if (!copy($root . '/scripts/create-admin.php', $dist . '/scripts/create-admin.php')) throw new RuntimeException('Unable to copy administrator setup command.');

$rootFiles = ['index.php', 'shop.php', 'product.php', 'cart.php', 'checkout.php', 'account.php', 'track-order.php', 'about.php', 'contact.php', 'sitemap.php', 'robots.txt', '.htaccess'];
foreach ($rootFiles as $file) {
    if (is_file($root . '/' . $file) && !copy($root . '/' . $file, $dist . '/' . $file)) {
        throw new RuntimeException('Unable to copy deployment file: ' . $file);
    }
}

fwrite(STDOUT, "Deployment package built: {$dist}\n");
