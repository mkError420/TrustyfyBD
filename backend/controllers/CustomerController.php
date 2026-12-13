<?php
declare(strict_types=1);

function customer_text(array $data, string $key, int $maxLength): string
{
    $value = trim((string)($data[$key] ?? ''));
    $length = preg_match_all('/./us', $value);
    if ($value === '' || $length === false || $length > $maxLength) {
        throw new InvalidArgumentException(ucfirst(str_replace('_', ' ', $key)) . ' is required and must be under ' . $maxLength . ' characters.');
    }
    return $value;
}

function register_customer(array $data): int
{
    $name = customer_text($data, 'name', 120);
    $email = strtolower(trim((string)($data['email'] ?? '')));
    $phone = preg_replace('/[\s-]/', '', customer_text($data, 'phone', 24));
    $address = customer_text($data, 'address', 500);
    $password = (string)($data['password'] ?? '');
    $passwordConfirmation = (string)($data['password_confirmation'] ?? '');

    if (strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new InvalidArgumentException('Enter a valid email address.');
    }
    if (!valid_phone($phone)) {
        throw new InvalidArgumentException('Enter a valid Bangladesh mobile number.');
    }
    if (strlen($password) < 12 || strlen($password) > 72) {
        throw new InvalidArgumentException('Use a password between 12 and 72 characters.');
    }
    if (!hash_equals($password, $passwordConfirmation)) {
        throw new InvalidArgumentException('The password confirmation does not match.');
    }

    $pdo = db();
    $exists = $pdo->prepare('SELECT id FROM customers WHERE email=? LIMIT 1');
    $exists->execute([$email]);
    if ($exists->fetch()) {
        throw new InvalidArgumentException('An account with this email already exists. Sign in instead.');
    }
    $hash = password_hash($password, PASSWORD_DEFAULT);
    if ($hash === false) {
        throw new RuntimeException('Unable to secure the account password.');
    }
    try {
        $insert = $pdo->prepare('INSERT INTO customers (name, email, phone, address, password_hash) VALUES (?, ?, ?, ?, ?)');
        $insert->execute([$name, $email, $phone, $address, $hash]);
    } catch (PDOException $exception) {
        if ($exception->getCode() === '23000') {
            throw new InvalidArgumentException('An account with this email already exists. Sign in instead.');
        }
        throw $exception;
    }
    return (int)$pdo->lastInsertId();
}

function authenticate_customer(string $email, string $password): ?array
{
    $email = strtolower(trim($email));
    $query = db()->prepare('SELECT id, email, password_hash FROM customers WHERE email=? LIMIT 1');
    $query->execute([$email]);
    $customer = $query->fetch();
    if (!$customer || !$customer['password_hash'] || !password_verify($password, $customer['password_hash'])) {
        return null;
    }
    if (password_needs_rehash($customer['password_hash'], PASSWORD_DEFAULT)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $update = db()->prepare('UPDATE customers SET password_hash=? WHERE id=?');
        $update->execute([$hash, $customer['id']]);
    }
    return $customer;
}

function customer_review_return_slug(string $slug): string
{
    $slug = trim($slug);
    return preg_match('/^[a-zA-Z0-9_-]{1,200}$/D', $slug) ? $slug : '';
}

function customer_redirect_after_login(int $customerId, string $next, string $reviewSlug = ''): never
{
    establish_customer_session($customerId);
    $customer = current_customer();
    $reviewSlug = customer_review_return_slug($reviewSlug);
    if ($next === 'review' && $reviewSlug !== '') {
        header('Location: ' . app_url('product.php?slug=' . rawurlencode($reviewSlug) . '#product-reviews'));
        exit;
    }
    if ($next === 'checkout' && $customer && customer_profile_complete($customer)) {
        header('Location: ' . app_url('checkout.php'));
        exit;
    }
    header('Location: ' . app_url('account.php' . ($next === 'checkout' ? '?next=checkout&complete=1' : '')));
    exit;
}

function update_customer_profile(int $customerId, array $data): void
{
    $name = customer_text($data, 'name', 120);
    $phone = preg_replace('/[\s-]/', '', customer_text($data, 'phone', 24));
    $address = customer_text($data, 'address', 500);
    if (!valid_phone($phone)) {
        throw new InvalidArgumentException('Enter a valid Bangladesh mobile number.');
    }
    $update = db()->prepare('UPDATE customers SET name=?, phone=?, address=? WHERE id=?');
    $update->execute([$name, $phone, $address, $customerId]);
}

function customer_orders(int $customerId): array
{
    $query = db()->prepare('SELECT id, order_code, subtotal, delivery_fee, total, status, created_at FROM orders WHERE customer_id=? ORDER BY created_at DESC LIMIT 50');
    $query->execute([$customerId]);
    $orders = $query->fetchAll();
    if (!$orders) {
        return [];
    }

    $orderIds = array_map(static fn(array $order): int => (int)$order['id'], $orders);
    $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
    $itemsQuery = db()->prepare("SELECT order_id, product_name, quantity, unit_price FROM order_items WHERE order_id IN ($placeholders) ORDER BY id");
    $itemsQuery->execute($orderIds);
    $itemsByOrder = [];
    foreach ($itemsQuery->fetchAll() as $item) {
        $itemsByOrder[(int)$item['order_id']][] = $item;
    }
    foreach ($orders as &$order) {
        $order['items'] = $itemsByOrder[(int)$order['id']] ?? [];
    }
    unset($order);
    return $orders;
}

function customer_google_config(): array
{
    static $config;
    if ($config !== null) {
        return $config;
    }
    $localFile = __DIR__ . '/../config/local.php';
    $local = is_file($localFile) ? require $localFile : [];
    if (!is_array($local)) {
        throw new RuntimeException('backend/config/local.php must return a configuration array.');
    }
    $config = [];
    foreach ([
        'client_id' => 'google_client_id',
        'client_secret' => 'google_client_secret',
        'redirect_uri' => 'google_redirect_uri',
    ] as $key => $localKey) {
        $environment = getenv('GOOGLE_' . strtoupper($key));
        $config[$key] = $environment !== false && $environment !== ''
            ? $environment
            : trim((string)($local[$localKey] ?? ''));
    }
    return $config;
}

function customer_google_is_configured(): bool
{
    $config = customer_google_config();
    $redirectUri = $config['redirect_uri'];
    $secureRedirect = str_starts_with($redirectUri, 'https://');
    $localRedirect = (bool)preg_match('~^http://(localhost|127\.0\.0\.1)(:\d+)?/~i', $redirectUri);
    return $config['client_id'] !== ''
        && $config['client_secret'] !== ''
        && filter_var($redirectUri, FILTER_VALIDATE_URL) !== false
        && ($secureRedirect || $localRedirect);
}

function customer_google_http(string $url, ?array $postFields = null, ?string $accessToken = null): array
{
    if (!function_exists('curl_init')) {
        throw new RuntimeException('Google sign-in requires the PHP cURL extension.');
    }
    $curl = curl_init($url);
    $options = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_HTTPHEADER => ['Accept: application/json'],
    ];
    if ($postFields !== null) {
        $options[CURLOPT_POST] = true;
        $options[CURLOPT_POSTFIELDS] = http_build_query($postFields, '', '&', PHP_QUERY_RFC3986);
        $options[CURLOPT_HTTPHEADER][] = 'Content-Type: application/x-www-form-urlencoded';
    }
    if ($accessToken !== null) {
        $options[CURLOPT_HTTPHEADER][] = 'Authorization: Bearer ' . $accessToken;
    }
    curl_setopt_array($curl, $options);
    $body = curl_exec($curl);
    $status = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    $failed = $body === false;
    curl_close($curl);
    if ($failed || $status < 200 || $status >= 300) {
        throw new RuntimeException('Google sign-in could not be completed. Please try again.');
    }
    try {
        $result = json_decode((string)$body, true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $exception) {
        throw new RuntimeException('Google returned an invalid sign-in response.', 0, $exception);
    }
    if (!is_array($result)) {
        throw new RuntimeException('Google returned an invalid sign-in response.');
    }
    return $result;
}

function customer_google_start(string $next, string $reviewSlug = ''): never
{
    if (!customer_google_is_configured()) {
        throw new RuntimeException('Google sign-in is not configured. Please use email and password.');
    }
    $next = in_array($next, ['checkout', 'review'], true) ? $next : 'account';
    $reviewSlug = $next === 'review' ? customer_review_return_slug($reviewSlug) : '';
    if ($next === 'review' && $reviewSlug === '') {
        $next = 'account';
    }
    $config = customer_google_config();
    $state = bin2hex(random_bytes(32));
    $verifier = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
    $_SESSION['customer_google_state'] = $state;
    $_SESSION['customer_google_verifier'] = $verifier;
    $_SESSION['customer_google_next'] = $next;
    $_SESSION['customer_google_review_slug'] = $reviewSlug;

    $query = http_build_query([
        'client_id' => $config['client_id'],
        'redirect_uri' => $config['redirect_uri'],
        'response_type' => 'code',
        'scope' => 'openid email profile',
        'state' => $state,
        'code_challenge' => $challenge,
        'code_challenge_method' => 'S256',
        'prompt' => 'select_account',
    ], '', '&', PHP_QUERY_RFC3986);
    header('Location: https://accounts.google.com/o/oauth2/v2/auth?' . $query);
    exit;
}

function customer_google_callback(): never
{
    $expectedState = (string)($_SESSION['customer_google_state'] ?? '');
    $verifier = (string)($_SESSION['customer_google_verifier'] ?? '');
    $next = (string)($_SESSION['customer_google_next'] ?? 'account');
    $next = in_array($next, ['checkout', 'review'], true) ? $next : 'account';
    $reviewSlug = customer_review_return_slug((string)($_SESSION['customer_google_review_slug'] ?? ''));
    unset($_SESSION['customer_google_state'], $_SESSION['customer_google_verifier']);
    if ($expectedState === '' || $verifier === '' || !hash_equals($expectedState, (string)($_GET['state'] ?? ''))) {
        throw new RuntimeException('Google sign-in expired. Please try again.');
    }
    if (isset($_GET['error']) || empty($_GET['code'])) {
        throw new RuntimeException('Google sign-in was cancelled or could not be completed.');
    }
    $config = customer_google_config();
    if (!customer_google_is_configured()) {
        throw new RuntimeException('Google sign-in is not configured. Please use email and password.');
    }
    $token = customer_google_http('https://oauth2.googleapis.com/token', [
        'code' => (string)$_GET['code'],
        'client_id' => $config['client_id'],
        'client_secret' => $config['client_secret'],
        'redirect_uri' => $config['redirect_uri'],
        'grant_type' => 'authorization_code',
        'code_verifier' => $verifier,
    ]);
    $accessToken = (string)($token['access_token'] ?? '');
    if ($accessToken === '') {
        throw new RuntimeException('Google did not provide an access token.');
    }
    $profile = customer_google_http('https://www.googleapis.com/oauth2/v3/userinfo', null, $accessToken);
    if (($profile['email_verified'] ?? false) !== true || empty($profile['sub'])) {
        throw new RuntimeException('Use a Google account with a verified email address.');
    }
    $customerId = find_or_create_google_customer($profile);
    unset($_SESSION['customer_google_next'], $_SESSION['customer_google_review_slug']);
    customer_redirect_after_login($customerId, $next, $reviewSlug);
}

function find_or_create_google_customer(array $profile): int
{
    $googleId = trim((string)($profile['sub'] ?? ''));
    $email = strtolower(trim((string)($profile['email'] ?? '')));
    $name = trim((string)($profile['name'] ?? ''));
    $nameLength = preg_match_all('/./us', $name);
    if ($googleId === '' || strlen($googleId) > 255 || strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('Google did not return a valid verified email address.');
    }
    if ($name === '') {
        $name = strstr($email, '@', true) ?: $email;
        $nameLength = preg_match_all('/./us', $name);
    }
    if ($nameLength === false || $nameLength > 120) {
        throw new RuntimeException('The name associated with this Google account is too long.');
    }

    $pdo = db();
    $byGoogle = $pdo->prepare('SELECT id FROM customers WHERE google_id=? LIMIT 1');
    $byGoogle->execute([$googleId]);
    $customer = $byGoogle->fetch();
    if ($customer) {
        return (int)$customer['id'];
    }
    $byEmail = $pdo->prepare('SELECT id, google_id, password_hash FROM customers WHERE email=? LIMIT 1');
    $byEmail->execute([$email]);
    $customer = $byEmail->fetch();
    if ($customer) {
        if ($customer['google_id'] !== null && !hash_equals((string)$customer['google_id'], $googleId)) {
            throw new RuntimeException('This email is already linked to a different Google account.');
        }
        if ($customer['password_hash'] !== null) {
            throw new RuntimeException('An email-and-password account already uses this email. Sign in with its password first.');
        }
        $link = $pdo->prepare('UPDATE customers SET google_id=? WHERE id=?');
        $link->execute([$googleId, $customer['id']]);
        return (int)$customer['id'];
    }

    try {
        $insert = $pdo->prepare('INSERT INTO customers (name, email, google_id) VALUES (?, ?, ?)');
        $insert->execute([$name, $email, $googleId]);
    } catch (PDOException $exception) {
        if ($exception->getCode() !== '23000') {
            throw $exception;
        }
        $byGoogle->execute([$googleId]);
        $customer = $byGoogle->fetch();
        if ($customer) {
            return (int)$customer['id'];
        }
        throw new RuntimeException('This Google account could not be linked. Please try signing in again.');
    }
    return (int)$pdo->lastInsertId();
}

function customer_set_flash(string $message): void
{
    $_SESSION['customer_flash'] = $message;
}

function customer_take_flash(): string
{
    $message = (string)($_SESSION['customer_flash'] ?? '');
    unset($_SESSION['customer_flash']);
    return $message;
}
