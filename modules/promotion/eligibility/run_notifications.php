
<?php

// Benarkan CLI sahaja (Windows Task Scheduler / Cron Job)
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Access denied.');
}

require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/notification_functions.php';



try {

    $result = stride_generate_promotion_notifications($pdo);

    echo json_encode([
        'status' => 'success',
        'message' => 'Proses jana notifikasi selesai.',
        'notifications_created' => $result['notifications_created']
    ], JSON_PRETTY_PRINT);

} catch (Throwable $e) {

    error_log('Promotion notification error: ' . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        'status' => 'error',
        'message' => 'Proses jana notifikasi gagal.'
    ], JSON_PRETTY_PRINT);
}
