<?php
require_once dirname(__DIR__) . '/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['error' => 'Method not allowed.'], 405);
}
$customerId = current_customer_id();
if (!$customerId) {
    json_response(['error' => 'Sign in to your customer account before placing an order.'], 401);
}
try {
    $payload = request_json();
    csrf_check($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($payload['_token'] ?? null));
    json_response(['success' => true] + place_order($payload, $customerId), 201);
} catch (InvalidArgumentException | RuntimeException $exception) {
    json_response(['error' => $exception->getMessage()], http_response_code() === 419 ? 419 : 422);
} catch (Throwable $exception) {
    error_log($exception->getMessage());
    json_response(['error' => 'Unable to place your order right now. Please try again.'], 500);
}
