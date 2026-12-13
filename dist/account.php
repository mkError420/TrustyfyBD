<?php
$page = __DIR__ . '/frontend/pages/account.php';
if (!is_file($page)) $page = __DIR__ . '/pages/account.php';
require $page;
