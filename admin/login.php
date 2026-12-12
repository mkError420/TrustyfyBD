<?php
$page = dirname(__DIR__) . '/frontend/admin/login.php';
if (!is_file($page)) $page = dirname(__DIR__) . '/admin/login.php';
require $page;
