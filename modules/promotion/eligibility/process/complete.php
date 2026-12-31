
<?php

require_once __DIR__ . '/../../../../auth/auth_check.php';
require_once __DIR__ . '/../../../../config/database.php';
require_once __DIR__ . '/../../../../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

$csrfToken = $_POST['csrf_token'] ?? '';

if (!hash_equals(stride_csrf_token(), $csrfToken)) {
    http_response_code(403);
    exit('Invalid CSRF token.');
}

$userId = (int) ($_SESSION['user_id'] ?? 0);
$notificationId = (int) ($_POST['notification_id'] ?? 0);

if ($notificationId <= 0 || $userId <= 0) {
    http_response_code(400);
    exit('Invalid notification.');
}

try {
    $stmt = $pdo->prepare("
        UPDATE notifications
        SET
            status = 'Completed',
            completed_at = NOW(),
            completed_by = :completed_by
        WHERE notification_id = :notification_id
          AND recipient_user_id = :user_id
          AND status <> 'Completed'
    ");

    $stmt->execute([
        ':completed_by' => $userId,
        ':notification_id' => $notificationId,
        ':user_id' => $userId
    ]);

    if ($stmt->rowCount() === 0) {
        $stmt = $pdo->prepare("
            SELECT notification_id
            FROM notifications
            WHERE notification_id = :notification_id
              AND recipient_user_id = :user_id
              AND status = 'Completed'
        ");

        $stmt->execute([
            ':notification_id' => $notificationId,
            ':user_id' => $userId
        ]);

        if (!$stmt->fetch()) {
            http_response_code(404);
            exit('Notification not found.');
        }
    }

    header('Location: ../../../dashboard/index.php?notification=completed');
    exit;

} catch (Throwable $e) {
    error_log('Complete notification error: ' . $e->getMessage());

    http_response_code(500);
    exit('Unable to complete notification.');
}
