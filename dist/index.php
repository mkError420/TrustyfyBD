<?php
$page = __DIR__ . '/frontend/pages/index.php';
if (!is_file($page)) $page = __DIR__ . '/pages/index.php';
require $page;
