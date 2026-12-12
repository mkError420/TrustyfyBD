<?php
$page = __DIR__ . '/frontend/pages/checkout.php';
if (!is_file($page)) $page = __DIR__ . '/pages/checkout.php';
require $page;
