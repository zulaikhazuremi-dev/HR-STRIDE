
<?php

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../../auth/auth_check.php';
require_once __DIR__ . '/../../../includes/functions.php';
require_once __DIR__ . '/../../../config/database.php';

// ========================================
// 1. SEMAK REQUEST
// ========================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);

    echo json_encode([
        'success' => false,
        'message' => 'Kaedah permintaan tidak dibenarkan.'
    ]);

    exit;
}

// ========================================
// 2. SEMAK CSRF
// ========================================

$csrfToken = $_POST['csrf_token'] ?? '';

if (!hash_equals(stride_csrf_token(), $csrfToken)) {
    http_response_code(403);

    echo json_encode([
        'success' => false,
        'message' => 'CSRF token tidak sah.'
    ]);

    exit;
}

// ========================================
// 3. DAPATKAN STAFF ID DAN MODE
// ========================================

$staffId = (int) ($_POST['staff_id'] ?? 0);

if ($staffId <= 0) {
    http_response_code(422);

    echo json_encode([
        'success' => false,
        'message' => 'Staff ID tidak sah. Sila simpan Stepper 1 dahulu.'
    ]);

    exit;
}

$formMode = $_POST['form_mode'] ?? 'draft';

if (!in_array($formMode, ['draft', 'edit'], true)) {
    http_response_code(422);

    echo json_encode([
        'success' => false,
        'message' => 'Mod borang tidak sah.'
    ]);

    exit;
}

$expectedStatus = ($formMode === 'edit') ? 'completed' : 'draft';

// ========================================
// 4. DAPATKAN INPUT
// ========================================

$statusKesihatan = trim($_POST['status_kesihatan'] ?? '');
$smokingStatus = trim($_POST['smoking_status'] ?? '');
$statusOku = $_POST['status_oku'] ?? '';

$allowedYesNo = ['Ya', 'Tidak'];

if (
    !in_array($statusKesihatan, $allowedYesNo, true) ||
    !in_array($smokingStatus, $allowedYesNo, true) ||
    !in_array((string) $statusOku, ['0', '1'], true)
) {

    http_response_code(422);

    echo json_encode([
        'success' => false,
        'message' => 'Sila lengkapkan semua maklumat kesihatan.'
    ]);

    exit;
}

// ========================================
// 5. SENARAI PENYAKIT PEKERJA
// ========================================

$penyakitList = $_POST['penyakit'] ?? [];

if (!is_array($penyakitList)) {
    $penyakitList = [];
}

$penyakitList = array_values(array_filter(
    array_map('trim', $penyakitList),
    fn($value) => $value !== ''
));

if ($statusKesihatan === 'Tidak') {
    $penyakitList = [];
}

// ========================================
// 6. MAKLUMAT AHLI KELUARGA
// ========================================

$familyHealth = $_POST['family_health'] ?? [];

if (!is_array($familyHealth)) {
    $familyHealth = [];
}

$allowedRelationships = [
    'Suami',
    'Isteri',
    'Anak',
    'Bapa',
    'Ibu',
    'Abang',
    'Kakak',
    'Adik',
    'Datuk',
    'Nenek',
    'Lain-lain'
];

$familyRecords = [];

foreach ($familyHealth as $record) {

    if (!is_array($record)) {
        continue;
    }

    $hubungan = trim($record['hubungan'] ?? '');
    $namaPesakit = trim($record['nama_pesakit'] ?? '');
    $penyakit = trim($record['penyakit'] ?? '');

    if ($hubungan === '' && $namaPesakit === '' && $penyakit === '') {
        continue;
    }

    if ($hubungan === '' || $namaPesakit === '' || $penyakit === '') {

        http_response_code(422);

        echo json_encode([
            'success' => false,
            'message' => 'Sila lengkapkan semua maklumat ahli keluarga yang sakit/OKU.'
        ]);

        exit;
    }

    if (!in_array($hubungan, $allowedRelationships, true)) {

        http_response_code(422);

        echo json_encode([
            'success' => false,
            'message' => 'Hubungan ahli keluarga tidak sah.'
        ]);

        exit;
    }

    $familyRecords[] = [
        'hubungan' => $hubungan,
        'nama_pesakit' => $namaPesakit,
        'penyakit' => $penyakit
    ];
}

// ========================================
// 7. SIMPAN KE DATABASE
// ========================================

try {

    $pdo->beginTransaction();

    // Pastikan status pekerja sepadan dengan mode borang
    $check = $pdo->prepare("
        SELECT staff_id
        FROM staff
        WHERE staff_id = :staff_id
          AND record_status = :record_status
        LIMIT 1
        FOR UPDATE
    ");

    $check->execute([
        ':staff_id' => $staffId,
        ':record_status' => $expectedStatus
    ]);

    if (!$check->fetch(PDO::FETCH_ASSOC)) {
        throw new RuntimeException(
            'Rekod pekerja tidak dijumpai atau status rekod tidak membenarkan kemas kini.'
        );
    }

    // ========================================
    // A. UPDATE TABLE STAFF
    // ========================================

    $stmt = $pdo->prepare("
        UPDATE staff
        SET
            smoking_status = :smoking_status,
            status_oku = :status_oku
        WHERE staff_id = :staff_id
          AND record_status = :record_status
    ");

    $stmt->execute([
        ':smoking_status' => $smokingStatus,
        ':status_oku' => (int) $statusOku,
        ':staff_id' => $staffId,
        ':record_status' => $expectedStatus
    ]);

    // ========================================
    // B. UPDATE / INSERT STAFF HEALTH
    // ========================================

    $checkHealth = $pdo->prepare("
        SELECT health_id
        FROM staff_health
        WHERE staff_id = :staff_id
        LIMIT 1
    ");

    $checkHealth->execute([
        ':staff_id' => $staffId
    ]);

    $existingHealth = $checkHealth->fetch(PDO::FETCH_ASSOC);

    if ($existingHealth) {

        $stmt = $pdo->prepare("
            UPDATE staff_health
            SET status_kesihatan = :status_kesihatan,
                updated_at = NOW()
            WHERE staff_id = :staff_id
        ");

    } else {

        $stmt = $pdo->prepare("
            INSERT INTO staff_health (
                staff_id,
                status_kesihatan,
                created_at,
                updated_at
            ) VALUES (
                :staff_id,
                :status_kesihatan,
                NOW(),
                NOW()
            )
        ");

    }

    $stmt->execute([
        ':staff_id' => $staffId,
        ':status_kesihatan' => $statusKesihatan
    ]);

    // ========================================
    // C. SIMPAN PENYAKIT PEKERJA
    // ========================================

    $deleteDisease = $pdo->prepare("
        DELETE FROM staff_health_condition
        WHERE staff_id = :staff_id
    ");

    $deleteDisease->execute([
        ':staff_id' => $staffId
    ]);

    $insertDisease = $pdo->prepare("
        INSERT INTO staff_health_condition (
            staff_id,
            penyakit,
            created_at,
            updated_at
        ) VALUES (
            :staff_id,
            :penyakit,
            NOW(),
            NOW()
        )
    ");

    foreach ($penyakitList as $penyakit) {

        $insertDisease->execute([
            ':staff_id' => $staffId,
            ':penyakit' => $penyakit
        ]);

    }

    // ========================================
    // D. SIMPAN PENYAKIT AHLI KELUARGA
    // ========================================

    $deleteFamily = $pdo->prepare("
        DELETE FROM staff_family_health
        WHERE staff_id = :staff_id
    ");

    $deleteFamily->execute([
        ':staff_id' => $staffId
    ]);

    $insertFamily = $pdo->prepare("
        INSERT INTO staff_family_health (
            staff_id,
            hubungan,
            nama_pesakit,
            penyakit,
            created_at,
            updated_at
        ) VALUES (
            :staff_id,
            :hubungan,
            :nama_pesakit,
            :penyakit,
            NOW(),
            NOW()
        )
    ");

    foreach ($familyRecords as $record) {

        $insertFamily->execute([
            ':staff_id' => $staffId,
            ':hubungan' => $record['hubungan'],
            ':nama_pesakit' => $record['nama_pesakit'],
            ':penyakit' => $record['penyakit']
        ]);

    }

    // ========================================
    // 8. COMMIT
    // ========================================

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'staff_id' => $staffId,
        'message' => ($formMode === 'edit')
            ? 'Maklumat kesihatan berjaya dikemaskini.'
            : 'Maklumat kesihatan berjaya disimpan.',
        'total_diseases' => count($penyakitList),
        'total_family' => count($familyRecords)
    ]);

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Health Process Error: ' . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => $e instanceof RuntimeException
            ? $e->getMessage()
            : 'Tidak berjaya menyimpan maklumat kesihatan. Sila cuba lagi.'
    ]);

}
