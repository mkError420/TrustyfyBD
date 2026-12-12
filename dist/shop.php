<?php
$page = __DIR__ . '/frontend/pages/shop.php';
if (!is_file($page)) $page = __DIR__ . '/pages/shop.php';
require $page;
