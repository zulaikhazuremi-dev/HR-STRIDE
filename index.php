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

require_once __DIR__ . '/config/database.php';

echo 'STRIDE Database Connected Successfully!';
