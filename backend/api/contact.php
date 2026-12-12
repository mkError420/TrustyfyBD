<?php
require_once dirname(__DIR__) . '/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['error' => 'Method not allowed.'], 405);
}
try {
    $payload = request_json();
    csrf_check($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($payload['_token'] ?? null));
    $name = required_string($payload, 'name', 120);
    $email = filter_var($payload['email'] ?? '', FILTER_VALIDATE_EMAIL);
    $message = required_string($payload, 'message', 3000);
    if (!$email) {
        throw new InvalidArgumentException('Enter a valid email address.');
    }
    $statement = db()->prepare('INSERT INTO inquiries (name, email, message) VALUES (?, ?, ?)');
    $statement->execute([$name, $email, $message]);
    json_response(['success' => true, 'message' => 'Thanks! Your message has been received.'], 201);
} catch (InvalidArgumentException | RuntimeException $exception) {
    json_response(['error' => $exception->getMessage()], http_response_code() === 419 ? 419 : 422);
} catch (Throwable $exception) {
    error_log($exception->getMessage());
    json_response(['error' => 'Unable to send your message right now.'], 500);
}
