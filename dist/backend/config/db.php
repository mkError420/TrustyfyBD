<?php
declare(strict_types=1);

function db(): PDO
{
    static $pdo;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $localFile = __DIR__ . '/local.php';
    $local = is_file($localFile) ? require $localFile : [];
    if (!is_array($local)) {
        throw new RuntimeException('backend/config/local.php must return a database configuration array.');
    }
    $host = getenv('DB_HOST') ?: ($local['host'] ?? '127.0.0.1');
    $name = getenv('DB_NAME') ?: ($local['name'] ?? '');
    $user = getenv('DB_USER') ?: ($local['user'] ?? '');
    $password = getenv('DB_PASS') ?: ($local['password'] ?? '');
    if ($name === '' || $user === '') {
        throw new RuntimeException('Database is not configured. Set DB_HOST, DB_NAME, DB_USER and DB_PASS in backend/config/local.php or the hosting environment.');
    }

    $pdo = new PDO(
        'mysql:host=' . $host . ';dbname=' . $name . ';charset=utf8mb4',
        $user,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
    $pdo->exec('SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci');
    $pdo->exec("SET SESSION time_zone = '+06:00'");
    return $pdo;
}
