
<?php

// Laluan ringkas sandaran jika URL /vacancy atau /retirement dihantar ke index.php
$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

if (is_string($requestPath) && preg_match('~(?:^|/)vacancy/?$~', $requestPath)) {
    require __DIR__ . '/modules/vacancy/index.php';
    exit;
}

if (is_string($requestPath) && preg_match('~(?:^|/)retirement/?$~', $requestPath)) {
    require __DIR__ . '/modules/retirement/index.php';
    exit;
}

// Mulakan session
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Jika pengguna sudah login
if (isset($_SESSION['user_id'])) {
    header('Location: modules/dashboard/index.php');
    exit;
}

// Jika belum login
header('Location: login.php');
exit;
