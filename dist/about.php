<?php
$page = __DIR__ . '/frontend/pages/about.php';
if (!is_file($page)) $page = __DIR__ . '/pages/about.php';
require $page;
