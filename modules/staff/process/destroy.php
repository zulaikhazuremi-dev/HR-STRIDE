
<?php

// Authentication
require_once __DIR__ . '/../../../auth/auth_check.php';

// Helper functions
require_once __DIR__ . '/../../../includes/functions.php';

// Database connection
require_once __DIR__ . '/../../../config/database.php';

// Pastikan hanya POST dibenarkan
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php');
    exit;
}

// Semak CSRF token
if (!stride_verify_csrf($_POST['csrf_token'] ?? null)) {
    header('Location: ../index.php?status=active&error=deactivation_failed');
    exit;
}

// Ambil dan sahkan data
$staffId = filter_input(INPUT_POST, 'staff_id', FILTER_VALIDATE_INT);
$reason = trim($_POST['deactivation_reason'] ?? '');
$userId = $_SESSION['user_id'] ?? null;

// Validasi
if (
    !$staffId ||
    $reason === '' ||
    strlen($reason) > 2000 ||
    !$userId
) {
    header('Location: ../index.php?status=active&error=deactivation_failed');
    exit;
}

try {

    // Kemas kini status pekerja
    $sql = "
        UPDATE staff
        SET
            is_active = 0,
            deactivated_at = NOW(),
            deactivated_by = :user_id,
            deactivation_reason = :reason
        WHERE
            staff_id = :staff_id
            AND is_active = 1
    ";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        'user_id' => $userId,
        'reason' => $reason,
        'staff_id' => $staffId
    ]);

    if ($stmt->rowCount() > 0) {

        // Berjaya
        header('Location: ../index.php?status=inactive&success=deactivated');
        exit;

    }

    // Rekod tidak dijumpai atau sudah tidak aktif
    header('Location: ../index.php?status=active&error=deactivation_failed');
    exit;

} catch (PDOException $e) {

    // Log ralat untuk semakan pentadbir
    error_log('Staff deactivation error: ' . $e->getMessage());

    header('Location: ../index.php?status=active&error=deactivation_failed');
    exit;

}
