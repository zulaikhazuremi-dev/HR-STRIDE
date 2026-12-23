
<?php

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../../auth/auth_check.php';
require_once __DIR__ . '/../../../includes/functions.php';
require_once __DIR__ . '/../../../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);

    echo json_encode([
        'success' => false,
        'message' => 'Kaedah permintaan tidak dibenarkan.'
    ]);

    exit;
}


// =====================================
// CSRF VALIDATION
// =====================================

$csrfToken = $_POST['csrf_token'] ?? '';

if (!hash_equals(stride_csrf_token(), $csrfToken)) {
    http_response_code(403);

    echo json_encode([
        'success' => false,
        'message' => 'CSRF token tidak sah.'
    ]);

    exit;
}


// =====================================
// GET FORM DATA
// =====================================

$staffId = (int) ($_POST['staff_id'] ?? 0);
$formMode = $_POST['form_mode'] ?? 'create';

if ($staffId <= 0) {
    http_response_code(422);

    echo json_encode([
        'success' => false,
        'message' => 'Staff ID tidak sah.'
    ]);

    exit;
}

if (!in_array($formMode, ['create', 'draft', 'edit'], true)) {
    http_response_code(422);

    echo json_encode([
        'success' => false,
        'message' => 'Mod penyimpanan tidak sah.'
    ]);

    exit;
}


try {

    $pdo->beginTransaction();


    // =====================================
    // EDIT COMPLETED STAFF
    // =====================================

    if ($formMode === 'edit') {

        $stmt = $pdo->prepare("
            SELECT staff_id
            FROM staff
            WHERE staff_id = :staff_id
              AND record_status = 'completed'
            LIMIT 1
            FOR UPDATE
        ");

        $stmt->execute([
            ':staff_id' => $staffId
        ]);

        if (!$stmt->fetch()) {
            throw new RuntimeException(
                'Rekod pegawai tidak dijumpai atau bukan rekod completed.'
            );
        }

        // Kekalkan status completed.
        // Tidak perlu INSERT rekod baharu atau tukar status.

        $pdo->commit();

        echo json_encode([
            'success' => true,
            'message' => 'Maklumat pegawai berjaya dikemaskini.',
            'staff_id' => $staffId,
            'record_status' => 'completed'
        ]);

        exit;
    }


    // =====================================
    // CREATE / RESUME DRAFT
    // =====================================

    $stmt = $pdo->prepare("
        SELECT staff_id
        FROM staff
        WHERE staff_id = :staff_id
          AND record_status = 'draft'
        LIMIT 1
        FOR UPDATE
    ");

    $stmt->execute([
        ':staff_id' => $staffId
    ]);

    if (!$stmt->fetch()) {
        throw new RuntimeException(
            'Rekod Draft tidak dijumpai atau telah diproses.'
        );
    }


    // =====================================
    // ACTIVATE STAFF
    // =====================================

    $stmt = $pdo->prepare("
        UPDATE staff
        SET
            record_status = 'completed',
            is_active = 1
        WHERE staff_id = :staff_id
          AND record_status = 'draft'
    ");

    $stmt->execute([
        ':staff_id' => $staffId
    ]);

    if ($stmt->rowCount() !== 1) {
        throw new RuntimeException(
            'Rekod pegawai gagal diaktifkan.'
        );
    }


    $pdo->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Maklumat pegawai berjaya disimpan dan diaktifkan.',
        'staff_id' => $staffId,
        'record_status' => 'completed'
    ]);


} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => $e instanceof RuntimeException
            ? $e->getMessage()
            : 'Ralat berlaku semasa menyimpan rekod pegawai.'
    ]);
}
