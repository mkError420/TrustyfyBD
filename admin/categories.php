<?php
$page = dirname(__DIR__) . '/frontend/admin/categories.php';
if (!is_file($page)) $page = dirname(__DIR__) . '/admin/categories.php';
require $page;
