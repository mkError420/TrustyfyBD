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
        customer_google_start((string)($_GET['next'] ?? ''), (string)($_GET['slug'] ?? ''));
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
    $reviewSlug = customer_review_return_slug((string)($_SESSION['customer_google_review_slug'] ?? $_GET['slug'] ?? ''));
    unset($_SESSION['customer_google_state'], $_SESSION['customer_google_verifier'], $_SESSION['customer_google_next'], $_SESSION['customer_google_review_slug']);
    $target = 'account.php';
    if ($next === 'checkout') {
        $target .= '?next=checkout';
    } elseif ($next === 'review' && $reviewSlug !== '') {
        $target .= '?next=review&slug=' . rawurlencode($reviewSlug);
    }
    header('Location: ' . app_url($target));
    exit;
}
