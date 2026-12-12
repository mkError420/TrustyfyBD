<?php
$page = __DIR__ . '/frontend/pages/contact.php';
if (!is_file($page)) $page = __DIR__ . '/pages/contact.php';
require $page;
