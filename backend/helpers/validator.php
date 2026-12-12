<?php
declare(strict_types=1);

function required_string(array $data, string $key, int $max = 255): string
{
    $value = trim((string)($data[$key] ?? ''));
    $length = function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
    if ($value === '' || $length > $max) {
        throw new InvalidArgumentException(ucfirst(str_replace('_', ' ', $key)) . ' is required and must be under ' . $max . ' characters.');
    }
    return $value;
}

function valid_phone(string $phone): bool
{
    return (bool)preg_match('/^(?:\+?88)?01[3-9]\d{8}$/', preg_replace('/[\s-]/', '', $phone));
}

function product_slug(string $value): string
{
    $slug = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $value), '-'));
    return $slug !== '' ? $slug : bin2hex(random_bytes(5));
}
