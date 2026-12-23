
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

if ($staffId <= 0) {
    http_response_code(422);
    echo json_encode([
        'success' => false,
        'message' => 'Staff ID tidak sah. Sila simpan Stepper 1 dahulu.'
    ]);
    exit;
}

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

    // Pastikan pekerja masih berstatus Draft
    $check = $pdo->prepare("
        SELECT staff_id
        FROM staff
        WHERE staff_id = :staff_id
          AND record_status = 'draft'
        LIMIT 1
    ");

    $check->execute([':staff_id' => $staffId]);

    if (!$check->fetch()) {
        throw new RuntimeException(
            'Rekod Draft tidak dijumpai atau tidak boleh dikemas kini.'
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

    // Bidang kepakaran boleh mempunyai lebih daripada satu nilai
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
        // Kecuali MySTEP, Protégé dan Latihan Industri
        // ========================================

        if (!in_array($statusLantikanId, [2, 3, 7], true)) {

            $statusGredId = nullableInt($_POST['status_gred_id'] ?? null);
            $gredHakikiId = nullableInt($_POST['gred_hakiki_id'] ?? null);
            $gredPemangkuId = nullableInt($_POST['gred_pemangku_id'] ?? null);

            // Cari rekod perkhidmatan semasa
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
        }

    // ========================================
    // 3. SIMPAN STAFF PLACEMENT
    // ========================================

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
                bahagian_id = :bahagian_id,
                unit_id = :unit_id,
                lokasi_penempatan_id = :lokasi_id
            WHERE placement_id = :placement_id
        ");

        $stmt->execute([
            ':bahagian_id' => $bahagianId,
            ':unit_id' => $unitId,
            ':lokasi_id' => $lokasiId,
            ':placement_id' => $existingPlacement['placement_id']
        ]);

    } else {

        $stmt = $pdo->prepare("
            INSERT INTO staff_placement (
                staff_id,
                bahagian_id,
                unit_id,
                lokasi_penempatan_id,
                start_date,
                end_date
            ) VALUES (
                :staff_id,
                :bahagian_id,
                :unit_id,
                :lokasi_id,
                :start_date,
                NULL
            )
        ");

        $stmt->execute([
            ':staff_id' => $staffId,
            ':bahagian_id' => $bahagianId,
            ':unit_id' => $unitId,
            ':lokasi_id' => $lokasiId,
            ':start_date' => date('Y-m-d')
        ]);
    }


    // ========================================
        // 4. SIMPAN STAFF RETIREMENT
        // Maklumat persaraan asas sahaja
        // ========================================

       if (!in_array($statusLantikanId, [2, 3, 7], true)) {
        
        $jenisRekodId = nullableInt($_POST['jenis_rekod_id'] ?? null);

        $umurBersara = nullableInt($_POST['umur_bersara'] ?? null);

        $tarikhBersara = nullableDate(
            $_POST['tarikh_bersara'] ?? null
        );

        $tarikhBersaraKontrak = nullableDate(
            $_POST['tarikh_bersara_kontrak'] ?? null
        );

        // Cari rekod persaraan sedia ada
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
            $tarikhBersaraKontrak !== null;

        if ($hasRetirementData) {

            if ($existingRetirement) {

                $stmt = $pdo->prepare("
                    UPDATE staff_retirement SET
                        jenis_rekod_id = :jenis_rekod_id,
                        umur_bersara = :umur_bersara,
                        tarikh_bersara = :tarikh_bersara,
                        tarikh_bersara_kontrak = :tarikh_bersara_kontrak
                    WHERE retirement_id = :retirement_id
                ");

                $stmt->execute([
                    ':jenis_rekod_id' => $jenisRekodId,
                    ':umur_bersara' => $umurBersara,
                    ':tarikh_bersara' => $tarikhBersara,
                    ':tarikh_bersara_kontrak' => $tarikhBersaraKontrak,
                    ':retirement_id' => $existingRetirement['retirement_id']
                ]);

            } else {

                $stmt = $pdo->prepare("
                    INSERT INTO staff_retirement (
                        staff_id,
                        jenis_rekod_id,
                        umur_bersara,
                        tarikh_bersara,
                        tarikh_bersara_kontrak
                    ) VALUES (
                        :staff_id,
                        :jenis_rekod_id,
                        :umur_bersara,
                        :tarikh_bersara,
                        :tarikh_bersara_kontrak
                    )
                ");

                $stmt->execute([
                    ':staff_id' => $staffId,
                    ':jenis_rekod_id' => $jenisRekodId,
                    ':umur_bersara' => $umurBersara,
                    ':tarikh_bersara' => $tarikhBersara,
                    ':tarikh_bersara_kontrak' => $tarikhBersaraKontrak
                ]);
            }
        }

       }


    // ========================================
    // 5. SIMPAN MAKLUMAT KONTRAK
    // Pembaharuan disimpan sebagai rekod baharu
    // ========================================

    if ($statusLantikanId === 1) {
        $contractStartDate = nullableDate($_POST['contract_tarikh_mula'] ?? null);
        $contractEndDate = nullableDate($_POST['contract_tarikh_tamat'] ?? null);
        $contractNotes = trim($_POST['contract_catatan'] ?? '');
        $contractMode = $_POST['contract_mode'] ?? 'update';

       if ($contractEndDate === null) {
            throw new RuntimeException('Sila masukkan Tarikh Tamat Kontrak.');
        }

        if ($contractStartDate === null) {
            throw new RuntimeException('Sila masukkan Tarikh Mula Kontrak.');
        }

        if ($contractEndDate < $contractStartDate) {
            throw new RuntimeException(
                'Tarikh Tamat Kontrak tidak boleh lebih awal daripada Tarikh Mula Kontrak.'
            );
        }

        if (!in_array($contractMode, ['update', 'renew'], true)) {
            $contractMode = 'update';
        }

        $stmt = $pdo->prepare("
            SELECT contract_id, tarikh_mula, tarikh_tamat, status_kontrak
            FROM staff_contract
            WHERE staff_id = :staff_id
              AND status_kontrak = 'Aktif'
            ORDER BY contract_id DESC
            LIMIT 1
            FOR UPDATE
        ");
        $stmt->execute([':staff_id' => $staffId]);
        $existingContract = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($contractMode === 'renew') {
            // Pastikan tarikh mula kontrak baharu tidak lebih awal daripada rekod aktif terdahulu.
            if ($contractStartDate === null) {
                throw new RuntimeException('Sila masukkan Tarikh Mula Kontrak baharu.');
            }

            if ($existingContract) {
                $stmt = $pdo->prepare("
                    UPDATE staff_contract
                    SET status_kontrak = 'Diperbaharui'
                    WHERE contract_id = :contract_id
                ");
                $stmt->execute([':contract_id' => $existingContract['contract_id']]);
            }

            $stmt = $pdo->prepare("
                INSERT INTO staff_contract (
                    staff_id, tarikh_mula, tarikh_tamat, status_kontrak, catatan
                ) VALUES (
                    :staff_id, :tarikh_mula, :tarikh_tamat, 'Aktif', :catatan
                )
            ");
            $stmt->execute([
                ':staff_id' => $staffId,
                ':tarikh_mula' => $contractStartDate,
                ':tarikh_tamat' => $contractEndDate,
                ':catatan' => $contractNotes !== '' ? $contractNotes : null
            ]);

        } elseif ($existingContract) {
            // Kemas kini rekod semasa sahaja; sejarah terdahulu tidak disentuh.
            $stmt = $pdo->prepare("
                UPDATE staff_contract SET
                    tarikh_mula = :tarikh_mula,
                    tarikh_tamat = :tarikh_tamat,
                    catatan = :catatan
                WHERE contract_id = :contract_id
            ");
            $stmt->execute([
                ':tarikh_mula' => $contractStartDate,
                ':tarikh_tamat' => $contractEndDate,
                ':catatan' => $contractNotes !== '' ? $contractNotes : null,
                ':contract_id' => $existingContract['contract_id']
            ]);

        } else {
            // Kontrak pertama pegawai.
            $stmt = $pdo->prepare("
                INSERT INTO staff_contract (
                    staff_id, tarikh_mula, tarikh_tamat, status_kontrak, catatan
                ) VALUES (
                    :staff_id, :tarikh_mula, :tarikh_tamat, 'Aktif', :catatan
                )
            ");
            $stmt->execute([
                ':staff_id' => $staffId,
                ':tarikh_mula' => $contractStartDate,
                ':tarikh_tamat' => $contractEndDate,
                ':catatan' => $contractNotes !== '' ? $contractNotes : null
            ]);
        }
    }



    // ========================================
        // 6. SIMPAN MAKLUMAT LANTIKAN
        // MySTEP, Protégé, Latihan Industri
        // ========================================

        if (in_array($statusLantikanId, [2, 3, 7], true)) {

            $appointmentStart = nullableDate(
                $_POST['appointment_tarikh_mula'] ?? null
            );

            $appointmentEnd = nullableDate(
                $_POST['appointment_tarikh_tamat'] ?? null
            );

            $appointmentJawatan = trim(
                $_POST['appointment_jawatan'] ?? ''
            );

            $appointmentElaunRaw = trim(
                $_POST['appointment_elaun'] ?? ''
            );

            $appointmentNotes = trim(
                $_POST['appointment_catatan'] ?? ''
            );

            $appointmentMode = $_POST['appointment_mode'] ?? 'update';

            // Tarikh wajib diisi
            if ($appointmentStart === null) {
                throw new RuntimeException(
                    'Sila masukkan Tarikh Mula Lantikan.'
                );
            }

            if ($appointmentEnd === null) {
                throw new RuntimeException(
                    'Sila masukkan Tarikh Tamat Lantikan.'
                );
            }

            if ($appointmentEnd < $appointmentStart) {
                throw new RuntimeException(
                    'Tarikh Tamat Lantikan tidak boleh lebih awal daripada Tarikh Mula Lantikan.'
                );
            }

            // Validasi elaun
            $appointmentElaun = null;

            if ($appointmentElaunRaw !== '') {

                if (!is_numeric($appointmentElaunRaw) || (float)$appointmentElaunRaw < 0) {
                    throw new RuntimeException(
                        'Nilai elaun tidak sah.'
                    );
                }

                $appointmentElaun = (float)$appointmentElaunRaw;
            }

            if (!in_array($appointmentMode, ['update', 'renew'], true)) {
                $appointmentMode = 'update';
            }

            // Dapatkan nama Status Lantikan daripada master table
            $stmt = $pdo->prepare("
                SELECT nama_status
                FROM status_lantikan
                WHERE status_lantikan_id = :status_id
                LIMIT 1
            ");

            $stmt->execute([
                ':status_id' => $statusLantikanId
            ]);

            $namaProgram = $stmt->fetchColumn();

            if (!$namaProgram) {
                throw new RuntimeException(
                    'Status Lantikan tidak dijumpai.'
                );
            }

            // Cari rekod lantikan aktif
            $stmt = $pdo->prepare("
                SELECT appointment_id
                FROM staff_appointment
                WHERE staff_id = :staff_id
                AND status_lantikan = 'Aktif'
                ORDER BY appointment_id DESC
                LIMIT 1
                FOR UPDATE
            ");

            $stmt->execute([
                ':staff_id' => $staffId
            ]);

            $existingAppointment = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($appointmentMode === 'renew') {

                // Tandakan rekod lama sebagai disambung
                if ($existingAppointment) {

                    $stmt = $pdo->prepare("
                        UPDATE staff_appointment
                        SET status_lantikan = 'Disambung'
                        WHERE appointment_id = :appointment_id
                    ");

                    $stmt->execute([
                        ':appointment_id' => $existingAppointment['appointment_id']
                    ]);
                }

                // Masukkan rekod lantikan baharu
                $stmt = $pdo->prepare("
                    INSERT INTO staff_appointment (
                        staff_id,
                        nama_program,
                        jawatan,
                        tarikh_mula,
                        tarikh_tamat,
                        elaun,
                        status_lantikan,
                        catatan
                    ) VALUES (
                        :staff_id,
                        :nama_program,
                        :jawatan,
                        :tarikh_mula,
                        :tarikh_tamat,
                        :elaun,
                        'Aktif',
                        :catatan
                    )
                ");

                $stmt->execute([
                    ':staff_id' => $staffId,
                    ':nama_program' => $namaProgram,
                    ':jawatan' => $appointmentJawatan !== '' ? $appointmentJawatan : null,
                    ':tarikh_mula' => $appointmentStart,
                    ':tarikh_tamat' => $appointmentEnd,
                    ':elaun' => $appointmentElaun,
                    ':catatan' => $appointmentNotes !== '' ? $appointmentNotes : null
                ]);

            } elseif ($existingAppointment) {

                // Kemas kini rekod lantikan aktif
                $stmt = $pdo->prepare("
                    UPDATE staff_appointment SET
                        nama_program = :nama_program,
                        jawatan = :jawatan,
                        tarikh_mula = :tarikh_mula,
                        tarikh_tamat = :tarikh_tamat,
                        elaun = :elaun,
                        catatan = :catatan
                    WHERE appointment_id = :appointment_id
                ");

                $stmt->execute([
                    ':nama_program' => $namaProgram,
                    ':jawatan' => $appointmentJawatan !== '' ? $appointmentJawatan : null,
                    ':tarikh_mula' => $appointmentStart,
                    ':tarikh_tamat' => $appointmentEnd,
                    ':elaun' => $appointmentElaun,
                    ':catatan' => $appointmentNotes !== '' ? $appointmentNotes : null,
                    ':appointment_id' => $existingAppointment['appointment_id']
                ]);

            } else {

                // Rekod lantikan pertama
                $stmt = $pdo->prepare("
                    INSERT INTO staff_appointment (
                        staff_id,
                        nama_program,
                        jawatan,
                        tarikh_mula,
                        tarikh_tamat,
                        elaun,
                        status_lantikan,
                        catatan
                    ) VALUES (
                        :staff_id,
                        :nama_program,
                        :jawatan,
                        :tarikh_mula,
                        :tarikh_tamat,
                        :elaun,
                        'Aktif',
                        :catatan
                    )
                ");

                $stmt->execute([
                    ':staff_id' => $staffId,
                    ':nama_program' => $namaProgram,
                    ':jawatan' => $appointmentJawatan !== '' ? $appointmentJawatan : null,
                    ':tarikh_mula' => $appointmentStart,
                    ':tarikh_tamat' => $appointmentEnd,
                    ':elaun' => $appointmentElaun,
                    ':catatan' => $appointmentNotes !== '' ? $appointmentNotes : null
                ]);
            }
        }





    $pdo->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Maklumat Perkhidmatan berjaya disimpan.',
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
