<?php
$page = dirname(__DIR__) . '/frontend/admin/index.php';
if (!is_file($page)) $page = dirname(__DIR__) . '/admin/index.php';
require $page;
