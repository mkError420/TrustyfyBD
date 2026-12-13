<?php
declare(strict_types=1);

function current_customer_id(): ?int
{
    $customerId = filter_var($_SESSION['customer_id'] ?? null, FILTER_VALIDATE_INT);
    return $customerId && $customerId > 0 ? (int)$customerId : null;
}

function current_customer(): ?array
{
    $customerId = current_customer_id();
    if (!$customerId) {
        return null;
    }

    $query = db()->prepare('SELECT id, name, email, phone, address, google_id FROM customers WHERE id=? LIMIT 1');
    $query->execute([$customerId]);
    $customer = $query->fetch();
    if (!$customer) {
        unset($_SESSION['customer_id']);
        return null;
    }
    return $customer;
}

function customer_profile_complete(array $customer): bool
{
    return trim((string)($customer['name'] ?? '')) !== ''
        && trim((string)($customer['address'] ?? '')) !== ''
        && valid_phone((string)($customer['phone'] ?? ''));
}

function establish_customer_session(int $customerId): void
{
    session_regenerate_id(true);
    unset($_SESSION['csrf_token']);
    $_SESSION['customer_id'] = $customerId;
}

function clear_customer_session(): void
{
    unset($_SESSION['customer_id'], $_SESSION['csrf_token']);
    session_regenerate_id(true);
}
