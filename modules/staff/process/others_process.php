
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
// 3. DAPATKAN STAFF ID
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


// ========================================
// MODE BORANG
// ========================================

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
// 4. DAPATKAN MAKLUMAT KELUARGA
// ========================================

$namaPasanganWaris = trim($_POST['nama_pasangan_waris'] ?? '');
$telefonPasanganWaris = trim($_POST['telefon_pasangan_waris'] ?? '');
$pekerjaanPasangan = trim($_POST['pekerjaan_pasangan'] ?? '');
$majikanPasangan = trim($_POST['majikan_pasangan'] ?? '');
$bilanganAnak = $_POST['bilangan_anak'] ?? '0';

if (
    !is_numeric($bilanganAnak) ||
    (int) $bilanganAnak < 0
) {

    http_response_code(422);

    echo json_encode([
        'success' => false,
        'message' => 'Bilangan anak tidak sah.'
    ]);

    exit;
}

$bilanganAnak = (int) $bilanganAnak;

// ========================================
// 5. DAPATKAN MAKLUMAT ANUGERAH
// ========================================

$namaAnugerahList = $_POST['nama_anugerah'] ?? [];
$peringkatAnugerahList = $_POST['peringkat_anugerah'] ?? [];
$tahunAnugerahList = $_POST['tahun_anugerah'] ?? [];
$catatanAnugerahList = $_POST['catatan_anugerah'] ?? [];

if (
    !is_array($namaAnugerahList) ||
    !is_array($peringkatAnugerahList) ||
    !is_array($tahunAnugerahList) ||
    !is_array($catatanAnugerahList)
) {

    http_response_code(422);

    echo json_encode([
        'success' => false,
        'message' => 'Format maklumat anugerah tidak sah.'
    ]);

    exit;
}

$awardRecords = [];

foreach ($namaAnugerahList as $index => $nama) {

    $nama = trim($nama ?? '');

    $peringkat = trim($peringkatAnugerahList[$index] ?? '');
    $tahun = trim($tahunAnugerahList[$index] ?? '');
    $catatan = trim($catatanAnugerahList[$index] ?? '');

    // Abaikan rekod kosong sepenuhnya
    if (
        $nama === '' &&
        $peringkat === '' &&
        $tahun === '' &&
        $catatan === ''
    ) {
        continue;
    }

    if ($nama === '') {

        http_response_code(422);

        echo json_encode([
            'success' => false,
            'message' => 'Sila masukkan nama bagi setiap rekod anugerah.'
        ]);

        exit;
    }

    if (
        $tahun !== '' &&
        (
            !ctype_digit($tahun) ||
            (int) $tahun < 1901 ||
            (int) $tahun > 2155
        )
    ) {

        http_response_code(422);

        echo json_encode([
            'success' => false,
            'message' => 'Tahun penerimaan anugerah tidak sah.'
        ]);

        exit;
    }

    $awardRecords[] = [
        'nama_anugerah' => $nama,
        'jenis_anugerah' => $peringkat,
        'year' => $tahun !== '' ? (int) $tahun : null,
        'catatan' => $catatan
    ];
}

// ========================================
// 6. DAPATKAN MAKLUMAT TANGGUNGAN
// ========================================

$namaTanggunganList = $_POST['nama_tanggungan'] ?? [];
$hubunganList = $_POST['hubungan_tanggungan'] ?? [];
$noKPList = $_POST['no_kp_tanggungan'] ?? [];
$tarikhLahirList = $_POST['tarikh_lahir_tanggungan'] ?? [];
$statusTanggunganList = $_POST['status_tanggungan'] ?? [];

if (
    !is_array($namaTanggunganList) ||
    !is_array($hubunganList) ||
    !is_array($noKPList) ||
    !is_array($tarikhLahirList) ||
    !is_array($statusTanggunganList)
) {

    http_response_code(422);

    echo json_encode([
        'success' => false,
        'message' => 'Format maklumat tanggungan tidak sah.'
    ]);

    exit;
}

$allowedRelationships = [
    'Anak',
    'Bapa',
    'Ibu',
    'Adik-beradik',
    'Lain-lain'
];

$allowedDependentStatus = [
    'Ditanggung',
    'Tidak Ditanggung'
];

$dependentRecords = [];

foreach ($namaTanggunganList as $index => $nama) {

    $nama = trim($nama ?? '');

    $hubungan = trim($hubunganList[$index] ?? '');
    $noKP = trim($noKPList[$index] ?? '');
    $tarikhLahir = trim($tarikhLahirList[$index] ?? '');
    $status = trim($statusTanggunganList[$index] ?? '');

    // Abaikan rekod kosong sepenuhnya
    if (
        $nama === '' &&
        $hubungan === '' &&
        $noKP === '' &&
        $tarikhLahir === '' &&
        $status === ''
    ) {
        continue;
    }

    if ($nama === '' || $hubungan === '') {

        http_response_code(422);

        echo json_encode([
            'success' => false,
            'message' => 'Sila lengkapkan nama dan hubungan setiap tanggungan.'
        ]);

        exit;
    }

    if (!in_array($hubungan, $allowedRelationships, true)) {

        http_response_code(422);

        echo json_encode([
            'success' => false,
            'message' => 'Hubungan tanggungan tidak sah.'
        ]);

        exit;
    }

    if (
        $status !== '' &&
        !in_array($status, $allowedDependentStatus, true)
    ) {

        http_response_code(422);

        echo json_encode([
            'success' => false,
            'message' => 'Status tanggungan tidak sah.'
        ]);

        exit;
    }

    // Semak format tarikh lahir
    if ($tarikhLahir !== '') {

        $date = DateTime::createFromFormat('!Y-m-d', $tarikhLahir);

        if (!$date || $date->format('Y-m-d') !== $tarikhLahir) {

            http_response_code(422);

            echo json_encode([
                'success' => false,
                'message' => 'Tarikh lahir tanggungan tidak sah.'
            ]);

            exit;
        }

        if ($date > new DateTime('today')) {

            http_response_code(422);

            echo json_encode([
                'success' => false,
                'message' => 'Tarikh lahir tidak boleh melebihi tarikh hari ini.'
            ]);

            exit;
        }
    }

    $dependentRecords[] = [
        'nama' => $nama,
        'hubungan' => $hubungan,
        'no_kp' => $noKP,
        'tarikh_lahir' => $tarikhLahir !== '' ? $tarikhLahir : null,
        'status_tanggungan' => $status !== '' ? $status : null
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
    // A. INSERT / UPDATE STAFF FAMILY
    // ========================================

    $stmt = $pdo->prepare("
        INSERT INTO staff_family (
            staff_id,
            nama_pasangan_waris,
            telefon_pasangan_waris,
            pekerjaan_pasangan,
            majikan_pasangan,
            bilangan_anak
        ) VALUES (
            :staff_id,
            :nama_pasangan_waris,
            :telefon_pasangan_waris,
            :pekerjaan_pasangan,
            :majikan_pasangan,
            :bilangan_anak
        )
        ON DUPLICATE KEY UPDATE
            nama_pasangan_waris = VALUES(nama_pasangan_waris),
            telefon_pasangan_waris = VALUES(telefon_pasangan_waris),
            pekerjaan_pasangan = VALUES(pekerjaan_pasangan),
            majikan_pasangan = VALUES(majikan_pasangan),
            bilangan_anak = VALUES(bilangan_anak)
    ");

    $stmt->execute([
        ':staff_id' => $staffId,
        ':nama_pasangan_waris' => $namaPasanganWaris,
        ':telefon_pasangan_waris' => $telefonPasanganWaris,
        ':pekerjaan_pasangan' => $pekerjaanPasangan,
        ':majikan_pasangan' => $majikanPasangan,
        ':bilangan_anak' => $bilanganAnak
    ]);

    // ========================================
    // B. SIMPAN STAFF AWARDS
    // ========================================

    $deleteAwards = $pdo->prepare("
        DELETE FROM staff_awards
        WHERE staff_id = :staff_id
    ");

    $deleteAwards->execute([
        ':staff_id' => $staffId
    ]);

    $insertAward = $pdo->prepare("
        INSERT INTO staff_awards (
            staff_id,
            jenis_anugerah,
            nama_anugerah,
            year,
            catatan
        ) VALUES (
            :staff_id,
            :jenis_anugerah,
            :nama_anugerah,
            :year,
            :catatan
        )
    ");

    foreach ($awardRecords as $record) {

        $insertAward->execute([
            ':staff_id' => $staffId,
            ':jenis_anugerah' => $record['jenis_anugerah'],
            ':nama_anugerah' => $record['nama_anugerah'],
            ':year' => $record['year'],
            ':catatan' => $record['catatan']
        ]);

    }

    // ========================================
    // C. SIMPAN STAFF DEPENDENTS
    // ========================================

    $deleteDependents = $pdo->prepare("
        DELETE FROM staff_dependents
        WHERE staff_id = :staff_id
    ");

    $deleteDependents->execute([
        ':staff_id' => $staffId
    ]);

    $insertDependent = $pdo->prepare("
        INSERT INTO staff_dependents (
            staff_id,
            nama,
            hubungan,
            no_kp,
            tarikh_lahir,
            status_tanggungan
        ) VALUES (
            :staff_id,
            :nama,
            :hubungan,
            :no_kp,
            :tarikh_lahir,
            :status_tanggungan
        )
    ");

    foreach ($dependentRecords as $record) {

        $insertDependent->execute([
            ':staff_id' => $staffId,
            ':nama' => $record['nama'],
            ':hubungan' => $record['hubungan'],
            ':no_kp' => $record['no_kp'],
            ':tarikh_lahir' => $record['tarikh_lahir'],
            ':status_tanggungan' => $record['status_tanggungan']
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
            ? 'Maklumat lain-lain berjaya dikemaskini.'
            : 'Maklumat lain-lain berjaya disimpan.',
        'total_awards' => count($awardRecords),
        'total_dependents' => count($dependentRecords)
    ]);

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Others Process Error: ' . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Tidak berjaya menyimpan maklumat lain-lain. Sila cuba lagi.'
    ]);

}
