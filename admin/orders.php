<?php
$page = dirname(__DIR__) . '/frontend/admin/orders.php';
if (!is_file($page)) $page = dirname(__DIR__) . '/admin/orders.php';
require $page;
