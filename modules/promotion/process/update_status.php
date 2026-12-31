
<?php

require_once __DIR__ . '/../../../auth/auth_check.php';
require_once __DIR__ . '/../../../config/database.php';

// Only allow POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php');
    exit;
}

// Validate CSRF token
if (
    empty($_POST['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])
) {
    die('Invalid CSRF token.');
}

// Get submitted values
$promotion_id = (int) ($_POST['promotion_id'] ?? 0);
$new_status = trim($_POST['new_status'] ?? '');
$catatan = trim($_POST['catatan'] ?? '');
$user_id = (int) $_SESSION['user_id'];

// Allowed statuses
$allowedStatuses = [
    'Belum Diambil Tindakan',
    'Dalam Tindakan',
    'Menunggu Tindakan Pihak Berkaitan',
    'Selesai Diuruskan',
    'Tidak Diteruskan'
];

// Validate input
if (
    $promotion_id <= 0 ||
    !in_array($new_status, $allowedStatuses, true)
) {
    header('Location: ../index.php');
    exit;
}

try {

    $pdo->beginTransaction();

    // Get current status
    $currentSql = "
        SELECT proses_status
        FROM staff_promotion_history
        WHERE promotion_id = :promotion_id
          AND is_archived = 0
        FOR UPDATE
    ";

    $currentStmt = $pdo->prepare($currentSql);
    $currentStmt->execute([
        ':promotion_id' => $promotion_id
    ]);

    $record = $currentStmt->fetch(PDO::FETCH_ASSOC);

    if (!$record) {
        throw new Exception('Promotion record not found.');
    }

    $old_status = $record['proses_status'];

    // Update current status
    $updateSql = "
        UPDATE staff_promotion_history
        SET proses_status = :new_status
        WHERE promotion_id = :promotion_id
    ";

    $updateStmt = $pdo->prepare($updateSql);
    $updateStmt->execute([
        ':new_status' => $new_status,
        ':promotion_id' => $promotion_id
    ]);

    // Save action history only when status changes or note is provided
    if ($old_status !== $new_status || $catatan !== '') {

        $historySql = "
            INSERT INTO promotion_action_history (
                promotion_id,
                old_status,
                new_status,
                catatan,
                updated_by
            )
            VALUES (
                :promotion_id,
                :old_status,
                :new_status,
                :catatan,
                :updated_by
            )
        ";

        $historyStmt = $pdo->prepare($historySql);
        $historyStmt->execute([
            ':promotion_id' => $promotion_id,
            ':old_status' => $old_status,
            ':new_status' => $new_status,
            ':catatan' => $catatan !== '' ? $catatan : null,
            ':updated_by' => $user_id
        ]);
    }

    $pdo->commit();

    header('Location: ../view.php?id=' . $promotion_id . '&status_updated=1');
    exit;

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Promotion status update error: ' . $e->getMessage());

    header('Location: ../view.php?id=' . $promotion_id . '&status_error=1');
    exit;
}
