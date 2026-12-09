
<?php

// Authentication
require_once __DIR__ . '/../../../auth/auth_check.php';

// Helper functions
require_once __DIR__ . '/../../../includes/functions.php';

// Database connection
require_once __DIR__ . '/../../../config/database.php';

// Hanya benarkan POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php');
    exit;
}

// Semak CSRF
if (!stride_verify_csrf($_POST['csrf_token'] ?? null)) {
    header('Location: ../index.php?status=inactive&error=activation_failed');
    exit;
}

// Ambil data
$staffId = filter_input(INPUT_POST, 'staff_id', FILTER_VALIDATE_INT);

if (!$staffId) {
    header('Location: ../index.php?status=inactive&error=activation_failed');
    exit;
}

try {

    // Aktifkan semula pekerja
    $sql = "
        UPDATE staff
        SET
            is_active = 1,
            deactivated_at = NULL,
            deactivated_by = NULL,
            deactivation_reason = NULL
        WHERE
            staff_id = :staff_id
            AND is_active = 0
    ";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        'staff_id' => $staffId
    ]);

    if ($stmt->rowCount() > 0) {
        header('Location: ../index.php?status=active&success=activated');
        exit;
    }

    header('Location: ../index.php?status=inactive&error=activation_failed');
    exit;

} catch (PDOException $e) {

    error_log('Staff activation error: ' . $e->getMessage());

    header('Location: ../index.php?status=inactive&error=activation_failed');
    exit;

}
