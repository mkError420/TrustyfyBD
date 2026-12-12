<?php
$page = dirname(__DIR__) . '/frontend/admin/settings.php';
if (!is_file($page)) $page = dirname(__DIR__) . '/admin/settings.php';
require $page;
