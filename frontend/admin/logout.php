<?php
require_once __DIR__ . '/_init.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}
csrf_check($_POST['_token'] ?? null);
$_SESSION = [];
session_regenerate_id(true);
header('Location: ' . app_url('admin/login.php'));
exit;
