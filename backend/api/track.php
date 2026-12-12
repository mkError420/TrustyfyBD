<?php
require_once dirname(__DIR__) . '/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_response(['error' => 'Method not allowed.'], 405);
}
$code = trim((string)($_GET['code'] ?? ''));
$phone = preg_replace('/[\s-]/', '', (string)($_GET['phone'] ?? ''));
if ($code === '' || !valid_phone($phone)) {
    json_response(['error' => 'Enter your order code and valid mobile number.'], 422);
}
try {
    $query = db()->prepare('SELECT order_code, status, created_at, total FROM orders WHERE order_code=? AND phone=? LIMIT 1');
    $query->execute([$code, $phone]);
    $order = $query->fetch();
    json_response($order ? ['order' => $order] : ['error' => 'We could not find an order matching those details.'], $order ? 200 : 404);
} catch (Throwable $exception) {
    error_log($exception->getMessage());
    json_response(['error' => 'Order tracking is temporarily unavailable.'], 500);
}
