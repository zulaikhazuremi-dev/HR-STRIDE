
<?php

// Authentication
require_once __DIR__ . '/../../auth/auth_check.php';

// Database connection
require_once __DIR__ . '/../../config/database.php';

// Audit Trail
require_once __DIR__ . '/../../includes/audit.php';

// Only accept POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// Validate CSRF token
if (
    empty($_SESSION['csrf_token']) ||
    !isset($_POST['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
) {
    die('Invalid CSRF Token.');
}

// Get promotion ID
$promotion_id = isset($_POST['promotion_id'])
    ? (int) $_POST['promotion_id']
    : 0;

if ($promotion_id <= 0) {
    header('Location: index.php');
    exit;
}

try {

    // Start transaction
    $pdo->beginTransaction();

    // Get existing promotion record
    $stmt = $pdo->prepare("
        SELECT *
        FROM staff_promotion_history
        WHERE promotion_id = :promotion_id
          AND is_archived = 0
        LIMIT 1
        FOR UPDATE
    ");

    $stmt->execute([
        ':promotion_id' => $promotion_id
    ]);

    $promotion = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$promotion) {
        throw new RuntimeException('Rekod tidak dijumpai atau telah diarkibkan.');
    }

    // Archive record
    $stmt = $pdo->prepare("
        UPDATE staff_promotion_history
        SET
            is_archived = 1,
            archived_at = NOW(),
            archived_by = :user_id
        WHERE promotion_id = :promotion_id
    ");

    $stmt->execute([
        ':user_id' => $_SESSION['user_id'],
        ':promotion_id' => $promotion_id
    ]);

    // Record Audit Trail
    stride_audit_log(
        $pdo,
        'ARCHIVE',
        'staff_promotion_history',
        $promotion_id,
        [
            'is_archived' => 0
        ],
        [
            'is_archived' => 1,
            'archived_by' => (int) $_SESSION['user_id']
        ],
        (int) $promotion['staff_id']
    );

    // Commit transaction
    $pdo->commit();

    header('Location: index.php?archived=1');
    exit;

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Promotion archive error: ' . $e->getMessage());

    header('Location: index.php?archive_error=1');
    exit;
}
