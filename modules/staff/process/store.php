
<?php

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../../auth/auth_check.php';
require_once __DIR__ . '/../../../includes/functions.php';
require_once __DIR__ . '/../../../config/database.php';


// =====================================
// REQUEST METHOD
// =====================================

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

$fullName = trim($_POST['full_name'] ?? '');
$icNumber = trim($_POST['ic_number'] ?? '');
$noJabatan = trim($_POST['no_jabatan'] ?? '');

$jantinaId = (int) ($_POST['jantina_id'] ?? 0);
$bangsaId = (int) ($_POST['bangsa_id'] ?? 0);
$agamaId = (int) ($_POST['agama_id'] ?? 0);

$tarikhLahir = $_POST['tarikh_lahir'] ?? '';
$maritalStatusId = $_POST['marital_status_id'] ?? null;

$phoneNumber = trim($_POST['phone_number'] ?? '');
$email = trim($_POST['email'] ?? '');
$address = trim($_POST['address'] ?? '');
$postcode = trim($_POST['postcode'] ?? '');
$city = trim($_POST['city'] ?? '');
$state = trim($_POST['state'] ?? '');

$gelaranIds = $_POST['gelaran_ids'] ?? [];


// =====================================
// VALIDATE FORM MODE
// =====================================

if (!in_array($formMode, ['create', 'draft', 'edit'], true)) {
    http_response_code(422);

    echo json_encode([
        'success' => false,
        'message' => 'Mod penyimpanan tidak sah.'
    ]);

    exit;
}

if ($formMode === 'create' && $staffId > 0) {
    http_response_code(422);

    echo json_encode([
        'success' => false,
        'message' => 'Mod tambah rekod tidak sah.'
    ]);

    exit;
}

if (in_array($formMode, ['draft', 'edit'], true) && $staffId <= 0) {
    http_response_code(422);

    echo json_encode([
        'success' => false,
        'message' => 'Staff ID tidak sah.'
    ]);

    exit;
}


// =====================================
// VALIDATE REQUIRED FIELDS
// =====================================

$requiredFields = [
    'full_name' => $fullName,
    'ic_number' => $icNumber,
    'no_jabatan' => $noJabatan,
    'jantina_id' => $jantinaId,
    'bangsa_id' => $bangsaId,
    'agama_id' => $agamaId,
    'tarikh_lahir' => $tarikhLahir,
    'phone_number' => $phoneNumber,
    'email' => $email,
    'address' => $address,
    'postcode' => $postcode,
    'city' => $city,
    'state' => $state
];

$missingFields = [];

foreach ($requiredFields as $field => $value) {
    if ($value === '' || $value === 0 || $value === null) {
        $missingFields[] = $field;
    }
}

if (!empty($missingFields)) {
    http_response_code(422);

    echo json_encode([
        'success' => false,
        'message' => 'Medan berikut belum diterima oleh sistem: '
            . implode(', ', $missingFields)
    ]);

    exit;
}


// =====================================
// EMAIL VALIDATION
// =====================================

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(422);

    echo json_encode([
        'success' => false,
        'message' => 'Format e-mel tidak sah.'
    ]);

    exit;
}


// =====================================
// DATE VALIDATION
// =====================================

$date = DateTime::createFromFormat('Y-m-d', $tarikhLahir);

if (
    !$date ||
    $date->format('Y-m-d') !== $tarikhLahir ||
    $tarikhLahir > date('Y-m-d')
) {
    http_response_code(422);

    echo json_encode([
        'success' => false,
        'message' => 'Tarikh lahir tidak sah.'
    ]);

    exit;
}


// =====================================
// GELARAN VALIDATION
// =====================================

if (!is_array($gelaranIds)) {
    http_response_code(422);

    echo json_encode([
        'success' => false,
        'message' => 'Pilihan gelaran tidak sah.'
    ]);

    exit;
}

foreach ($gelaranIds as $id) {
    if (
        filter_var($id, FILTER_VALIDATE_INT) === false ||
        (int) $id <= 0
    ) {
        http_response_code(422);

        echo json_encode([
            'success' => false,
            'message' => 'Pilihan gelaran tidak sah.'
        ]);

        exit;
    }
}

$gelaranIds = array_values(
    array_unique(array_map('intval', $gelaranIds))
);

$maritalStatusId = ($maritalStatusId !== '' && $maritalStatusId !== null)
    ? (int) $maritalStatusId
    : null;


// =====================================
// SAVE DATA
// =====================================

try {

    $pdo->beginTransaction();


    // =====================================
    // CHECK EXISTING STAFF
    // =====================================

    if ($staffId > 0) {

        $expectedStatus = $formMode === 'edit'
            ? 'completed'
            : 'draft';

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
                'Rekod pegawai tidak dijumpai atau status rekod tidak sepadan.'
            );
        }
    }


    // =====================================
    // CHECK DUPLICATE IC / NO JABATAN
    // =====================================

    $check = $pdo->prepare("
        SELECT staff_id
        FROM staff
        WHERE (ic_number = :ic OR no_jabatan = :no_jabatan)
          AND staff_id != :staff_id
        LIMIT 1
    ");

    $check->execute([
        ':ic' => $icNumber,
        ':no_jabatan' => $noJabatan,
        ':staff_id' => $staffId
    ]);

    if ($check->fetch()) {
        throw new RuntimeException(
            'No. K/P atau No. Jabatan telah digunakan.'
        );
    }


    // =====================================
    // UPDATE EXISTING STAFF
    // =====================================

    if ($staffId > 0) {

        $stmt = $pdo->prepare("
            UPDATE staff SET
                full_name = :full_name,
                ic_number = :ic_number,
                no_jabatan = :no_jabatan,
                jantina_id = :jantina_id,
                bangsa_id = :bangsa_id,
                agama_id = :agama_id,
                marital_status_id = :marital_status_id,
                tarikh_lahir = :tarikh_lahir,
                phone_number = :phone_number,
                email = :email,
                address = :address,
                postcode = :postcode,
                city = :city,
                state = :state
            WHERE staff_id = :staff_id
              AND record_status = :record_status
        ");

        $stmt->execute([
            ':full_name' => $fullName,
            ':ic_number' => $icNumber,
            ':no_jabatan' => $noJabatan,
            ':jantina_id' => $jantinaId,
            ':bangsa_id' => $bangsaId,
            ':agama_id' => $agamaId,
            ':marital_status_id' => $maritalStatusId,
            ':tarikh_lahir' => $tarikhLahir,
            ':phone_number' => $phoneNumber,
            ':email' => $email,
            ':address' => $address,
            ':postcode' => $postcode,
            ':city' => $city,
            ':state' => $state,
            ':staff_id' => $staffId,
            ':record_status' => $expectedStatus
        ]);

    } else {

        // =====================================
        // INSERT NEW STAFF AS DRAFT
        // =====================================

        $stmt = $pdo->prepare("
            INSERT INTO staff (
                full_name,
                ic_number,
                no_jabatan,
                jantina_id,
                bangsa_id,
                agama_id,
                marital_status_id,
                tarikh_lahir,
                phone_number,
                email,
                address,
                postcode,
                city,
                state,
                record_status,
                is_active
            ) VALUES (
                :full_name,
                :ic_number,
                :no_jabatan,
                :jantina_id,
                :bangsa_id,
                :agama_id,
                :marital_status_id,
                :tarikh_lahir,
                :phone_number,
                :email,
                :address,
                :postcode,
                :city,
                :state,
                'draft',
                1
            )
        ");

        $stmt->execute([
            ':full_name' => $fullName,
            ':ic_number' => $icNumber,
            ':no_jabatan' => $noJabatan,
            ':jantina_id' => $jantinaId,
            ':bangsa_id' => $bangsaId,
            ':agama_id' => $agamaId,
            ':marital_status_id' => $maritalStatusId,
            ':tarikh_lahir' => $tarikhLahir,
            ':phone_number' => $phoneNumber,
            ':email' => $email,
            ':address' => $address,
            ':postcode' => $postcode,
            ':city' => $city,
            ':state' => $state
        ]);

        $staffId = (int) $pdo->lastInsertId();
    }


    // =====================================
    // UPDATE GELARAN
    // =====================================

    $deleteGelaran = $pdo->prepare("
        DELETE FROM staff_gelaran
        WHERE staff_id = :staff_id
    ");

    $deleteGelaran->execute([
        ':staff_id' => $staffId
    ]);

    if (!empty($gelaranIds)) {

        $insertGelaran = $pdo->prepare("
            INSERT INTO staff_gelaran (
                staff_id,
                gelaran_id,
                susunan
            ) VALUES (
                :staff_id,
                :gelaran_id,
                :susunan
            )
        ");

        $susunan = 1;

        foreach ($gelaranIds as $gelaranId) {

            $insertGelaran->execute([
                ':staff_id' => $staffId,
                ':gelaran_id' => $gelaranId,
                ':susunan' => $susunan++
            ]);
        }
    }


    $pdo->commit();


    echo json_encode([
        'success' => true,
        'message' => $formMode === 'edit'
            ? 'Maklumat asas pegawai berjaya dikemaskini.'
            : 'Rekod Draft berjaya disimpan.',
        'staff_id' => $staffId,
        'next_step' => 2,
        'form_mode' => $formMode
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
            : 'Ralat berlaku semasa menyimpan rekod.'
    ]);
}
