<?php
$page = dirname(__DIR__) . '/frontend/admin/reviews.php';
if (!is_file($page)) $page = dirname(__DIR__) . '/admin/reviews.php';
require $page;
