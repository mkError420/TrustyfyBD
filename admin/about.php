<?php
$page = dirname(__DIR__) . '/frontend/admin/about.php';
if (!is_file($page)) $page = dirname(__DIR__) . '/admin/about.php';
require $page;
