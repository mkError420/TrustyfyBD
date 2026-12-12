<?php
$page = __DIR__ . '/frontend/pages/track-order.php';
if (!is_file($page)) $page = __DIR__ . '/pages/track-order.php';
require $page;
