<?php
$page = dirname(__DIR__) . '/frontend/admin/logout.php';
if (!is_file($page)) $page = dirname(__DIR__) . '/admin/logout.php';
require $page;
