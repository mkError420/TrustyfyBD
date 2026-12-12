<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/backend/bootstrap.php';
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
if ($argc < 3 || !filter_var($argv[1], FILTER_VALIDATE_EMAIL) || strlen($argv[2]) < 12) {
    fwrite(STDERR, "Usage: php scripts/create-admin.php admin@example.com 'long-unique-password'\nPassword must be at least 12 characters.\n");
    exit(1);
}
$email = strtolower($argv[1]);
$statement = db()->prepare('INSERT INTO admins (email,password_hash) VALUES (?,?)');
$statement->execute([$email, password_hash($argv[2], PASSWORD_DEFAULT)]);
fwrite(STDOUT, "Administrator created for {$email}.\n");
