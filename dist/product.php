<?php
$page = __DIR__ . '/frontend/pages/product.php';
if (!is_file($page)) $page = __DIR__ . '/pages/product.php';
require $page;
