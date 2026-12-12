<?php
$page = __DIR__ . '/frontend/pages/cart.php';
if (!is_file($page)) $page = __DIR__ . '/pages/cart.php';
require $page;
