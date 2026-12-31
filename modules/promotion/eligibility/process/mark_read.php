
<?php

require_once __DIR__ . '/../../../../auth/auth_check.php';
require_once __DIR__ . '/../../../../config/database.php';
require_once __DIR__ . '/../../../../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

// Validate CSRF token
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
    // Get notification belonging to the logged-in user
    $stmt = $pdo->prepare("
        SELECT tracking_id
        FROM notifications
        WHERE notification_id = :notification_id
          AND recipient_user_id = :user_id
        LIMIT 1
    ");

    $stmt->execute([
        ':notification_id' => $notificationId,
        ':user_id' => $userId
    ]);

    $notification = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$notification) {
        http_response_code(404);
        exit('Notification not found.');
    }

    // Mark notification as read
    $stmt = $pdo->prepare("
        UPDATE notifications
            SET
                read_at = COALESCE(read_at, NOW()),
                read_by = COALESCE(read_by, :read_by)
            WHERE notification_id = :notification_id
            AND recipient_user_id = :user_id
    ");

$stmt->execute([
    ':read_by' => $userId,
    ':notification_id' => $notificationId,
    ':user_id' => $userId
]);

    // Redirect to eligibility record
    $trackingId = (int) ($notification['tracking_id'] ?? 0);

    if ($trackingId > 0) {
        header(
            'Location: ../view.php?id=' . $trackingId
        );
        exit;
    }

    header('Location: ../../index.php');
    exit;

} catch (Throwable $e) {
    error_log('Mark notification as read error: ' . $e->getMessage());

    http_response_code(500);
    exit('Unable to process notification.');
}
