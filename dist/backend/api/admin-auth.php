<?php
require_once dirname(__DIR__) . '/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['error' => 'Method not allowed.'], 405);
}
try {
    $payload = request_json();
    csrf_check($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
    $query = db()->prepare('SELECT id, email, password_hash FROM admins WHERE email=? LIMIT 1');
    $query->execute([strtolower(trim((string)($payload['email'] ?? '')))]);
    $admin = $query->fetch();
    if (!$admin || !password_verify((string)($payload['password'] ?? ''), $admin['password_hash'])) {
        json_response(['error' => 'Email or password is incorrect.'], 401);
    }
    session_regenerate_id(true);
    $_SESSION['admin_id'] = (int)$admin['id'];
    $_SESSION['admin_email'] = $admin['email'];
    json_response(['success' => true]);
} catch (Throwable $exception) {
    error_log($exception->getMessage());
    json_response(['error' => 'Unable to sign in right now.'], 500);
}
