<?php
require_once dirname(__DIR__) . '/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    exit('Method not allowed.');
}

$action = (string)($_GET['action'] ?? '');
try {
    if ($action === 'google-start') {
        customer_google_start((string)($_GET['next'] ?? ''));
    }
    if ($action === 'google-callback') {
        customer_google_callback();
    }
    http_response_code(404);
    exit('Not found.');
} catch (Throwable $exception) {
    error_log($exception->getMessage());
    customer_set_flash('Google sign-in could not be completed. Please try again or use email and password.');
    $next = (string)($_SESSION['customer_google_next'] ?? $_GET['next'] ?? '');
    unset($_SESSION['customer_google_state'], $_SESSION['customer_google_verifier'], $_SESSION['customer_google_next']);
    $target = 'account.php' . ($next === 'checkout' ? '?next=checkout' : '');
    header('Location: ' . app_url($target));
    exit;
}
