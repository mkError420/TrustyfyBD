<?php
$page = dirname(__DIR__) . '/frontend/admin/hero.php';
if (!is_file($page)) $page = dirname(__DIR__) . '/admin/hero.php';
require $page;
