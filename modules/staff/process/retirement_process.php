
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

$staffId = (int)($_POST['staff_id'] ?? 0);
$formMode = $_POST['form_mode'] ?? 'draft';

if ($staffId <= 0) {
    http_response_code(422);
    echo json_encode([
        'success' => false,
        'message' => 'Staff ID tidak sah.'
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

function retirementNullableInt($value)
{
    return ($value === '' || $value === null)
        ? null
        : (int)$value;
}

function retirementNullableDate($value)
{
    return ($value === '' || $value === null)
        ? null
        : $value;
}

try {

    $pdo->beginTransaction();

    // Semak rekod pegawai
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

    // Ambil data persaraan
    $jenisRekodId = retirementNullableInt(
        $_POST['jenis_rekod_id'] ?? null
    );

    $umurBersara = retirementNullableInt(
        $_POST['umur_bersara'] ?? null
    );

    $tarikhBersara = retirementNullableDate(
        $_POST['tarikh_bersara'] ?? null
    );

    $tarikhBersaraKontrak = retirementNullableDate(
        $_POST['tarikh_bersara_kontrak'] ?? null
    );

    $jenisBersara = trim($_POST['jenis_bersara'] ?? '');
    $statusPemantauan = trim($_POST['status_pemantauan'] ?? '');
    $catatan = trim($_POST['catatan'] ?? '');

    // Semak rekod persaraan sedia ada
    $stmt = $pdo->prepare("
        SELECT retirement_id
        FROM staff_retirement
        WHERE staff_id = :staff_id
        ORDER BY retirement_id DESC
        LIMIT 1
    ");

    $stmt->execute([':staff_id' => $staffId]);

    $existingRetirement = $stmt->fetch(PDO::FETCH_ASSOC);

    $hasRetirementData =
        $jenisRekodId !== null ||
        $umurBersara !== null ||
        $tarikhBersara !== null ||
        $tarikhBersaraKontrak !== null ||
        $jenisBersara !== '' ||
        $statusPemantauan !== '' ||
        $catatan !== '';

    if ($hasRetirementData) {

        if ($existingRetirement) {

            $stmt = $pdo->prepare("
                UPDATE staff_retirement SET
                    jenis_rekod_id = :jenis_rekod_id,
                    umur_bersara = :umur_bersara,
                    tarikh_bersara = :tarikh_bersara,
                    tarikh_bersara_kontrak = :tarikh_bersara_kontrak,
                    jenis_bersara = :jenis_bersara,
                    status_pemantauan = :status_pemantauan,
                    catatan = :catatan
                WHERE retirement_id = :retirement_id
            ");

            $params = [
                ':jenis_rekod_id' => $jenisRekodId,
                ':umur_bersara' => $umurBersara,
                ':tarikh_bersara' => $tarikhBersara,
                ':tarikh_bersara_kontrak' => $tarikhBersaraKontrak,
                ':jenis_bersara' => $jenisBersara !== '' ? $jenisBersara : null,
                ':status_pemantauan' => $statusPemantauan !== '' ? $statusPemantauan : null,
                ':catatan' => $catatan !== '' ? $catatan : null,
                ':retirement_id' => $existingRetirement['retirement_id']
            ];

            $stmt->execute($params);

        } else {

            $stmt = $pdo->prepare("
                INSERT INTO staff_retirement (
                    staff_id,
                    jenis_rekod_id,
                    umur_bersara,
                    tarikh_bersara,
                    tarikh_bersara_kontrak,
                    jenis_bersara,
                    status_pemantauan,
                    catatan
                ) VALUES (
                    :staff_id,
                    :jenis_rekod_id,
                    :umur_bersara,
                    :tarikh_bersara,
                    :tarikh_bersara_kontrak,
                    :jenis_bersara,
                    :status_pemantauan,
                    :catatan
                )
            ");

            $stmt->execute([
                ':staff_id' => $staffId,
                ':jenis_rekod_id' => $jenisRekodId,
                ':umur_bersara' => $umurBersara,
                ':tarikh_bersara' => $tarikhBersara,
                ':tarikh_bersara_kontrak' => $tarikhBersaraKontrak,
                ':jenis_bersara' => $jenisBersara !== '' ? $jenisBersara : null,
                ':status_pemantauan' => $statusPemantauan !== '' ? $statusPemantauan : null,
                ':catatan' => $catatan !== '' ? $catatan : null
            ]);
        }
    }

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Maklumat Persaraan berjaya disimpan.',
        'staff_id' => $staffId,
        'next_step' => 6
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
            : 'Ralat berlaku semasa menyimpan maklumat persaraan.'
    ]);
}
