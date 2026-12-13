<?php
$page = dirname(__DIR__) . '/frontend/admin/coupons.php';
if (!is_file($page)) $page = dirname(__DIR__) . '/admin/coupons.php';
require $page;
