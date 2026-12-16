<?php

$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

if (is_string($requestPath) && preg_match('~(?:^|/)vacancy/?$~', $requestPath)) {
    require __DIR__ . '/modules/vacancy/index.php';
    exit;
}

if (is_string($requestPath) && preg_match('~(?:^|/)retirement/?$~', $requestPath)) {
    require __DIR__ . '/modules/retirement/index.php';
    exit;
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (!empty($_SESSION['user_id'])) {
    header('Location: modules/dashboard/index.php');
    exit;
}

header('Location: login.php');
exit;
