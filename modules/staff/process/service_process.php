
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

// CSRF
$csrfToken = $_POST['csrf_token'] ?? '';

if (!hash_equals(stride_csrf_token(), $csrfToken)) {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'message' => 'CSRF token tidak sah.'
    ]);
    exit;
}

$staffId = (int) ($_POST['staff_id'] ?? 0);
$formMode = $_POST['form_mode'] ?? 'draft';

if ($staffId <= 0) {
    http_response_code(422);
    echo json_encode([
        'success' => false,
        'message' => 'Staff ID tidak sah. Sila simpan Stepper 1 dahulu.'
    ]);
    exit;
}

if (!in_array($formMode, ['draft', 'edit'], true)) {
    http_response_code(422);
    echo json_encode([
        'success' => false,
        'message' => 'Mod borang tidak sah.'
    ]);
    exit;
}

$expectedStatus = ($formMode === 'edit') ? 'completed' : 'draft';

// Helper untuk nilai integer nullable
function nullableInt($value)
{
    return ($value === '' || $value === null)
        ? null
        : (int) $value;
}

// Helper untuk nilai tarikh nullable
function nullableDate($value)
{
    return ($value === '' || $value === null)
        ? null
        : $value;
}

try {

    $pdo->beginTransaction();

    // Pastikan rekod mempunyai status yang betul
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

    if (!$check->fetch()) {
        throw new RuntimeException(
            'Rekod pegawai tidak dijumpai atau tidak boleh dikemas kini.'
        );
    }

    // ========================================
    // 1. KEMAS KINI JADUAL STAFF
    // ========================================

    $jawatanSspaId = nullableInt($_POST['jawatan_sspa_id'] ?? null);
    $kategoriPegawaiId = nullableInt($_POST['kategori_pegawai_id'] ?? null);
    $statusLantikanId = nullableInt($_POST['status_lantikan_id'] ?? null);
    $kategoriPerjawatanId = nullableInt($_POST['kategori_perjawatan_id'] ?? null);
    $kategoriKumpulanId = nullableInt($_POST['kategori_kumpulan_id'] ?? null);

    $jawatan = trim($_POST['jawatan'] ?? '');

    $bidangList = $_POST['bidang_kepakaran'] ?? [];

    if (!is_array($bidangList)) {
        $bidangList = [];
    }

    $bidangList = array_filter(
        array_map('trim', $bidangList),
        fn($value) => $value !== ''
    );

    $bidangKepakaran = implode(', ', $bidangList);

    $stmt = $pdo->prepare("
        UPDATE staff SET
            jawatan_sspa_id = :jawatan_sspa_id,
            kategori_pegawai_id = :kategori_pegawai_id,
            status_lantikan_id = :status_lantikan_id,
            kategori_perjawatan_id = :kategori_perjawatan_id,
            kategori_kumpulan_id = :kategori_kumpulan_id,
            jawatan = :jawatan,
            bidang_kepakaran = :bidang_kepakaran
        WHERE staff_id = :staff_id
    ");

    $stmt->execute([
        ':jawatan_sspa_id' => $jawatanSspaId,
        ':kategori_pegawai_id' => $kategoriPegawaiId,
        ':status_lantikan_id' => $statusLantikanId,
        ':kategori_perjawatan_id' => $kategoriPerjawatanId,
        ':kategori_kumpulan_id' => $kategoriKumpulanId,
        ':jawatan' => $jawatan !== '' ? $jawatan : null,
        ':bidang_kepakaran' => $bidangKepakaran !== '' ? $bidangKepakaran : null,
        ':staff_id' => $staffId
    ]);

    // ========================================
    // 2. SIMPAN STAFF SERVICE
    // ========================================

    $statusGredId = nullableInt($_POST['status_gred_id'] ?? null);
    $gredHakikiId = nullableInt($_POST['gred_hakiki_id'] ?? null);
    $gredPemangkuId = nullableInt($_POST['gred_pemangku_id'] ?? null);

    $stmt = $pdo->prepare("
        SELECT service_id
        FROM staff_service
        WHERE staff_id = :staff_id
          AND end_date IS NULL
        ORDER BY service_id DESC
        LIMIT 1
    ");

    $stmt->execute([':staff_id' => $staffId]);
    $existingService = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($existingService) {

        $stmt = $pdo->prepare("
            UPDATE staff_service SET
                status_gred_id = :status_gred_id,
                gred_hakiki_id = :gred_hakiki_id,
                gred_pemangku_id = :gred_pemangku_id
            WHERE service_id = :service_id
        ");

        $stmt->execute([
            ':status_gred_id' => $statusGredId,
            ':gred_hakiki_id' => $gredHakikiId,
            ':gred_pemangku_id' => $gredPemangkuId,
            ':service_id' => $existingService['service_id']
        ]);

    } else {

        $stmt = $pdo->prepare("
            INSERT INTO staff_service (
                staff_id,
                status_gred_id,
                gred_hakiki_id,
                gred_pemangku_id,
                start_date,
                end_date
            ) VALUES (
                :staff_id,
                :status_gred_id,
                :gred_hakiki_id,
                :gred_pemangku_id,
                :start_date,
                NULL
            )
        ");

        $stmt->execute([
            ':staff_id' => $staffId,
            ':status_gred_id' => $statusGredId,
            ':gred_hakiki_id' => $gredHakikiId,
            ':gred_pemangku_id' => $gredPemangkuId,
            ':start_date' => date('Y-m-d')
        ]);
    }

    // ========================================
    // 3. SIMPAN STAFF PLACEMENT
    // ========================================

    $cawanganId = nullableInt($_POST['cawangan_id'] ?? null);
    $bahagianId = nullableInt($_POST['bahagian_id'] ?? null);
    $unitId = nullableInt($_POST['unit_id'] ?? null);
    $lokasiId = nullableInt($_POST['lokasi_penempatan_id'] ?? null);

    $stmt = $pdo->prepare("
        SELECT placement_id
        FROM staff_placement
        WHERE staff_id = :staff_id
          AND end_date IS NULL
        ORDER BY placement_id DESC
        LIMIT 1
    ");

    $stmt->execute([':staff_id' => $staffId]);
    $existingPlacement = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($existingPlacement) {

        $stmt = $pdo->prepare("
            UPDATE staff_placement SET
                cawangan_id = :cawangan_id,
                bahagian_id = :bahagian_id,
                unit_id = :unit_id,
                lokasi_penempatan_id = :lokasi_id
            WHERE placement_id = :placement_id
        ");

        $stmt->execute([
            ':cawangan_id' => $cawanganId,
            ':bahagian_id' => $bahagianId,
            ':unit_id' => $unitId,
            ':lokasi_id' => $lokasiId,
            ':placement_id' => $existingPlacement['placement_id']
        ]);

    } else {

        $stmt = $pdo->prepare("
            INSERT INTO staff_placement (
                staff_id,
                cawangan_id,
                bahagian_id,
                unit_id,
                lokasi_penempatan_id,
                start_date,
                end_date
            ) VALUES (
                :staff_id,
                :cawangan_id,
                :bahagian_id,
                :unit_id,
                :lokasi_id,
                :start_date,
                NULL
            )
        ");

        $stmt->execute([
            ':staff_id' => $staffId,
            ':cawangan_id' => $cawanganId,
            ':bahagian_id' => $bahagianId,
            ':unit_id' => $unitId,
            ':lokasi_id' => $lokasiId,
            ':start_date' => date('Y-m-d')
        ]);
    }

    

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'message' => $formMode === 'edit'
            ? 'Maklumat Perkhidmatan berjaya dikemaskini.'
            : 'Maklumat Perkhidmatan berjaya disimpan.',
        'staff_id' => $staffId,
        'next_step' => 3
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
            : 'Ralat berlaku semasa menyimpan maklumat perkhidmatan.'
    ]);
}
