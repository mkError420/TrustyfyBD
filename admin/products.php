<?php
$page = dirname(__DIR__) . '/frontend/admin/products.php';
if (!is_file($page)) $page = dirname(__DIR__) . '/admin/products.php';
require $page;
