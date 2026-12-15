
<?php
require_once __DIR__ . '/../../auth/auth_check.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/audit.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: archived.php');
    exit;
}

// Semak CSRF token
if (
    empty($_SESSION['csrf_token']) ||
    !isset($_POST['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
) {
    die('Invalid CSRF Token.');
}

$promotion_id = isset($_POST['promotion_id'])
    ? (int) $_POST['promotion_id']
    : 0;

if ($promotion_id <= 0) {
    header('Location: archived.php');
    exit;
}

try {
    $pdo->beginTransaction();

    // Dapatkan rekod yang telah diarkibkan
    $stmt = $pdo->prepare("
        SELECT *
        FROM staff_promotion_history
        WHERE promotion_id = :promotion_id
          AND is_archived = 1
        LIMIT 1
        FOR UPDATE
    ");

    $stmt->execute([
        ':promotion_id' => $promotion_id
    ]);

    $promotion = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$promotion) {
        throw new RuntimeException(
            'Rekod tidak dijumpai atau telah dipulihkan.'
        );
    }

    // Pulihkan rekod
    $stmt = $pdo->prepare("
        UPDATE staff_promotion_history
        SET
            is_archived = 0,
            archived_at = NULL,
            archived_by = NULL
        WHERE promotion_id = :promotion_id
    ");

    $stmt->execute([
        ':promotion_id' => $promotion_id
    ]);

    // Rekodkan tindakan dalam Audit Trail
    stride_audit_log(
        $pdo,
        'RESTORE',
        'staff_promotion_history',
        $promotion_id,
        [
            'is_archived' => 1,
            'archived_by' => $promotion['archived_by']
        ],
        [
            'is_archived' => 0,
            'archived_by' => null
        ],
        (int) $promotion['staff_id']
    );

    $pdo->commit();

    header('Location: archived.php?restored=1');
    exit;

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Promotion restore error: ' . $e->getMessage());

    header('Location: archived.php?restore_error=1');
    exit;
}
