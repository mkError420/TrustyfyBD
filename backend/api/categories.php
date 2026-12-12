<?php
require_once dirname(__DIR__) . '/bootstrap.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        json_response(['error' => 'Method not allowed.'], 405);
    }
    json_response(['categories' => find_categories()]);
} catch (Throwable $exception) {
    error_log($exception->getMessage());
    json_response(['error' => 'Categories are temporarily unavailable.'], 500);
}
