
<?php

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../../auth/auth_check.php';
require_once __DIR__ . '/../../../includes/functions.php';
require_once __DIR__ . '/../../../config/database.php';

// =====================================
// 1. VALIDASI REQUEST
// =====================================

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

// Staff ID
$staffId = (int) ($_POST['staff_id'] ?? 0);

if ($staffId <= 0) {
    http_response_code(422);
    echo json_encode([
        'success' => false,
        'message' => 'Staff ID tidak sah.'
    ]);
    exit;
}

// Mode borang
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

// Akademik tertinggi
$akademikTertinggi = (int) ($_POST['akademik_tertinggi'] ?? 0);

// Rekod akademik
$academicRecords = $_POST['academic'] ?? [];

if ($akademikTertinggi <= 0 || !is_array($academicRecords)) {
    http_response_code(422);
    echo json_encode([
        'success' => false,
        'message' => 'Maklumat akademik tidak lengkap.'
    ]);
    exit;
}


// =====================================
// 2. VALIDASI REKOD AKADEMIK
// =====================================

$validRecords = [];

foreach ($academicRecords as $index => $record) {

    if (!is_array($record)) {
        continue;
    }

    $tahapId = (int) ($record['tahap_akademik_id'] ?? 0);
    $institusi = trim($record['institusi'] ?? '');
    $namaIjazah = trim($record['nama_ijazah'] ?? '');
    $bidangId = (int) ($record['bidang_id'] ?? 0);
    $tahun = trim((string) ($record['tahun_dianugerahkan'] ?? ''));
    $lokasiId = (int) ($record['lokasi_pengajian_id'] ?? 0);

    // Abaikan rekod tambahan yang kosong sepenuhnya
    if (
        $tahapId === 0 &&
        $institusi === '' &&
        $namaIjazah === '' &&
        $bidangId === 0 &&
        $tahun === '' &&
        $lokasiId === 0
    ) {
        continue;
    }

    if ($tahapId <= 0 || $lokasiId <= 0) {
        http_response_code(422);
        echo json_encode([
            'success' => false,
            'message' => 'Tahap Akademik dan Dalam / Luar Negara wajib dipilih untuk setiap rekod.'
        ]);
        exit;
    }

    if ($tahun !== '') {
        if (
            !ctype_digit($tahun) ||
            (int) $tahun < 1950 ||
            (int) $tahun > (int) date('Y')
        ) {
            http_response_code(422);
            echo json_encode([
                'success' => false,
                'message' => 'Tahun dianugerahkan tidak sah.'
            ]);
            exit;
        }
    }

    $validRecords[] = [
        'tahap_akademik_id' => $tahapId,
        'institusi' => $institusi !== '' ? $institusi : null,
        'nama_ijazah' => $namaIjazah !== '' ? $namaIjazah : null,
        'bidang_id' => $bidangId > 0 ? $bidangId : null,
        'tahun_dianugerahkan' => $tahun !== '' ? (int) $tahun : null,
        'lokasi_pengajian_id' => $lokasiId
    ];
}

if (empty($validRecords)) {
    http_response_code(422);
    echo json_encode([
        'success' => false,
        'message' => 'Sekurang-kurangnya satu rekod akademik diperlukan.'
    ]);
    exit;
}


// =====================================
// 3. SIMPAN KE DATABASE
// =====================================

try {

    $pdo->beginTransaction();

    // Pastikan status staf sepadan dengan mode borang
    $checkStaff = $pdo->prepare("
        SELECT staff_id
        FROM staff
        WHERE staff_id = :staff_id
          AND record_status = :record_status
        LIMIT 1
        FOR UPDATE
    ");

    $checkStaff->execute([
        ':staff_id' => $staffId,
        ':record_status' => $expectedStatus
    ]);

    if (!$checkStaff->fetch()) {
        throw new RuntimeException(
            'Rekod pekerja tidak dijumpai atau status rekod tidak membenarkan kemas kini.'
        );
    }


    // Semak Akademik Tertinggi
    $checkTahap = $pdo->prepare("
        SELECT tahap_akademik_id
        FROM tahap_akademik
        WHERE tahap_akademik_id = :id
          AND status_aktif = 1
        LIMIT 1
    ");

    $checkTahap->execute([
        ':id' => $akademikTertinggi
    ]);

    if (!$checkTahap->fetch()) {
        throw new RuntimeException(
            'Pilihan Akademik Tertinggi tidak sah.'
        );
    }


    // Semak setiap rekod akademik
    $checkLokasi = $pdo->prepare("
        SELECT id
        FROM lokasi_pengajian
        WHERE id = :id
          AND status_aktif = 1
        LIMIT 1
    ");

    $checkBidang = $pdo->prepare("
        SELECT bidang_id
        FROM bidang_akademik
        WHERE bidang_id = :id
          AND status_aktif = 1
        LIMIT 1
    ");

    foreach ($validRecords as $record) {

        $checkTahap->execute([
            ':id' => $record['tahap_akademik_id']
        ]);

        if (!$checkTahap->fetch()) {
            throw new RuntimeException(
                'Tahap akademik dalam rekod tidak sah.'
            );
        }

        $checkLokasi->execute([
            ':id' => $record['lokasi_pengajian_id']
        ]);

        if (!$checkLokasi->fetch()) {
            throw new RuntimeException(
                'Lokasi pengajian tidak sah.'
            );
        }

        if ($record['bidang_id'] !== null) {

            $checkBidang->execute([
                ':id' => $record['bidang_id']
            ]);

            if (!$checkBidang->fetch()) {
                throw new RuntimeException(
                    'Pilihan bidang akademik tidak sah.'
                );
            }
        }
    }


    // =====================================
    // 4. UPDATE AKADEMIK TERTINGGI
    // =====================================

    $updateStaff = $pdo->prepare("
        UPDATE staff
        SET akademik_tertinggi = :akademik_tertinggi
        WHERE staff_id = :staff_id
          AND record_status = :record_status
    ");

    $updateStaff->execute([
        ':akademik_tertinggi' => $akademikTertinggi,
        ':staff_id' => $staffId,
        ':record_status' => $expectedStatus
    ]);


    // =====================================
    // 5. GANTIKAN SENARAI REKOD AKADEMIK
    // =====================================

    $deleteEducation = $pdo->prepare("
        DELETE FROM staff_education
        WHERE staff_id = :staff_id
    ");

    $deleteEducation->execute([
        ':staff_id' => $staffId
    ]);


    // Masukkan rekod akademik terkini
    $insertEducation = $pdo->prepare("
        INSERT INTO staff_education (
            staff_id,
            tahap_akademik_id,
            institusi,
            nama_ijazah,
            bidang_id,
            tahun_dianugerahkan,
            lokasi_pengajian_id
        ) VALUES (
            :staff_id,
            :tahap_akademik_id,
            :institusi,
            :nama_ijazah,
            :bidang_id,
            :tahun_dianugerahkan,
            :lokasi_pengajian_id
        )
    ");

    foreach ($validRecords as $record) {

        $insertEducation->execute([
            ':staff_id' => $staffId,
            ':tahap_akademik_id' => $record['tahap_akademik_id'],
            ':institusi' => $record['institusi'],
            ':nama_ijazah' => $record['nama_ijazah'],
            ':bidang_id' => $record['bidang_id'],
            ':tahun_dianugerahkan' => $record['tahun_dianugerahkan'],
            ':lokasi_pengajian_id' => $record['lokasi_pengajian_id']
        ]);
    }


    $pdo->commit();

    echo json_encode([
        'success' => true,
        'message' => ($formMode === 'edit')
            ? 'Maklumat akademik berjaya dikemaskini.'
            : 'Maklumat akademik berjaya disimpan.',
        'staff_id' => $staffId,
        'total_records' => count($validRecords),
        'next_step' => 4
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
            : 'Ralat berlaku semasa menyimpan maklumat akademik.'
    ]);
}
