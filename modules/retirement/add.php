<?php

// ========================================
// MODUL PEGAWAI BERSARA (TAMBAH REKOD)
// ========================================

require_once dirname(__DIR__, 2) . '/auth/auth_check.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/config/database.php';
require_once dirname(__DIR__, 2) . '/includes/audit.php';

$pageTitle = 'Tambah Rekod Pegawai Bersara';
$currentPage = 'retirement';
$pageCSS = ['retirement.css'];
$pageJS = [];
$breadcrumbs = [
    ['label' => 'Pegawai Bersara', 'url' => 'index.php'],
    ['label' => 'Tambah Rekod']
];

$allowedStatuses = ['Akan Bersara', 'Perancangan', 'Bersara'];
$values = [
    'staff_id' => trim((string) ($_POST['staff_id'] ?? '')),
    'tarikh_bersara' => trim((string) ($_POST['tarikh_bersara'] ?? '')),
    'jenis_rekod_id' => trim((string) ($_POST['jenis_rekod_id'] ?? '')),
    'status_pemantauan' => trim((string) ($_POST['status_pemantauan'] ?? 'Perancangan'))
];
$staffOptions = [];
$recordTypes = [];
$errors = [];
$loadError = false;

try {
    // Ambil semua pegawai aktif dan tandakan yang sudah mempunyai rekod persaraan
    $staffOptions = $pdo->query(
        "SELECT staff.staff_id, staff.full_name, staff.jawatan, staff.no_jabatan,
                COALESCE(NULLIF(grade.gred_code, ''), CAST(staff.gred_id AS CHAR)) AS gred,
                EXISTS (
                    SELECT 1
                    FROM staff_retirement AS retirement
                    WHERE retirement.staff_id = staff.staff_id
                ) AS has_retirement_record
         FROM staff
         LEFT JOIN gred AS grade ON grade.gred_id = staff.gred_id
         WHERE staff.is_active = 1
         ORDER BY staff.full_name"
    )->fetchAll(PDO::FETCH_ASSOC);
    $recordTypes = $pdo->query(
        'SELECT jenis_rekod_id, nama_jenis_rekod
         FROM ref_jenis_rekod_persaraan
         WHERE status_aktif = 1
         ORDER BY nama_jenis_rekod'
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $exception) {
    $loadError = true;
    error_log('Retirement add options error: ' . $exception->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$loadError) {
    if (!stride_verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Sesi borang tidak sah. Muat semula halaman dan cuba lagi.';
    }

    $staffId = null;
    if ($values['staff_id'] === '' || !ctype_digit($values['staff_id'])) {
        $errors[] = 'Sila pilih pegawai yang sah.';
    } else {
        try {
            $staffCheck = $pdo->prepare(
                'SELECT staff.staff_id
                 FROM staff
                 WHERE staff.staff_id = :staff_id
                   AND staff.is_active = 1
                   AND NOT EXISTS (
                       SELECT 1
                       FROM staff_retirement AS retirement
                       WHERE retirement.staff_id = staff.staff_id
                   )'
            );
            $staffCheck->execute(['staff_id' => (int) $values['staff_id']]);
            $staffId = $staffCheck->fetchColumn();
            if ($staffId === false) {
                $errors[] = 'Pegawai tidak tersedia atau sudah mempunyai rekod persaraan.';
            } else {
                $staffId = (int) $staffId;
            }
        } catch (PDOException $exception) {
            error_log('Retirement add staff validation error: ' . $exception->getMessage());
            $errors[] = 'Maklumat pegawai tidak dapat disahkan. Sila cuba lagi.';
        }
    }

    $recordTypeId = null;
    $recordTypeName = null;
    if ($values['jenis_rekod_id'] === '' || !ctype_digit($values['jenis_rekod_id'])) {
        $errors[] = 'Sila pilih jenis rekod persaraan.';
    } else {
        try {
            $typeCheck = $pdo->prepare(
                'SELECT nama_jenis_rekod
                 FROM ref_jenis_rekod_persaraan
                 WHERE jenis_rekod_id = :jenis_rekod_id
                   AND status_aktif = 1'
            );
            $typeCheck->execute(['jenis_rekod_id' => (int) $values['jenis_rekod_id']]);
            $recordTypeName = $typeCheck->fetchColumn();
            if ($recordTypeName === false) {
                $errors[] = 'Jenis rekod yang dipilih tidak aktif.';
            } else {
                $recordTypeId = (int) $values['jenis_rekod_id'];
            }
        } catch (PDOException $exception) {
            error_log('Retirement add type validation error: ' . $exception->getMessage());
            $errors[] = 'Jenis rekod persaraan tidak dapat disahkan. Sila cuba lagi.';
        }
    }

    $retirementDate = null;
    if ($values['tarikh_bersara'] === '' || !stride_is_valid_date($values['tarikh_bersara'])) {
        $errors[] = 'Sila masukkan tarikh bersara yang sah.';
    } else {
        $retirementDate = $values['tarikh_bersara'];
    }

    if (!in_array($values['status_pemantauan'], $allowedStatuses, true)) {
        $errors[] = 'Sila pilih status pemantauan yang sah.';
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            $staffLock = $pdo->prepare(
                'SELECT staff_id
                 FROM staff
                 WHERE staff_id = :staff_id AND is_active = 1
                 FOR UPDATE'
            );
            $staffLock->execute(['staff_id' => $staffId]);
            if ($staffLock->fetchColumn() === false) {
                throw new RuntimeException('Pegawai tidak aktif atau tidak ditemui.');
            }

            $existingRecord = $pdo->prepare(
                'SELECT retirement_id
                 FROM staff_retirement
                 WHERE staff_id = :staff_id
                 LIMIT 1'
            );
            $existingRecord->execute(['staff_id' => $staffId]);
            if ($existingRecord->fetchColumn() !== false) {
                throw new RuntimeException('Pegawai ini sudah mempunyai rekod persaraan.');
            }

            $insertData = [
                'staff_id' => $staffId,
                'jenis_rekod_id' => $recordTypeId,
                'tarikh_bersara' => $retirementDate,
                'jenis_bersara' => $recordTypeName,
                'status_pemantauan' => $values['status_pemantauan']
            ];
            $insert = $pdo->prepare(
                'INSERT INTO staff_retirement
                    (staff_id, jenis_rekod_id, tarikh_bersara,
                     jenis_bersara, status_pemantauan)
                 VALUES
                    (:staff_id, :jenis_rekod_id, :tarikh_bersara,
                     :jenis_bersara, :status_pemantauan)'
            );
            $insert->execute($insertData);
            $newRetirementId = (int) $pdo->lastInsertId();

            stride_try_audit_log($pdo, 'CREATE', 'staff_retirement', $newRetirementId, null, $insertData, $staffId);

            $pdo->commit();
            $_SESSION['retirement_flash'] = 'Rekod persaraan berjaya ditambah.';
            $_SESSION['retirement_flash_type'] = 'success';
            header('Location: index.php');
            exit;
        } catch (RuntimeException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = $exception->getMessage();
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Retirement add save error: ' . $exception->getMessage());
            $errors[] = 'Rekod persaraan tidak dapat disimpan. Sila cuba lagi.';
        }
    }
}

require_once dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="app-container retirement-page">
    <?php require dirname(__DIR__, 2) . '/includes/sidebar.php'; ?>

    <div class="main-area">
        <?php require dirname(__DIR__, 2) . '/includes/navbar.php'; ?>

        <main class="page-content stride-module-content">
            <?php require dirname(__DIR__, 2) . '/includes/breadcrumbs.php'; ?>

            <header class="page-header stride-module-heading">
                <div>
                    <h1>TAMBAH REKOD PEGAWAI BERSARA</h1>
                    <p>Daftarkan pegawai untuk pemantauan persaraan.</p>
                </div>
            </header>

            <?php if ($loadError): ?>
                <div class="stride-alert stride-alert-danger" role="alert">
                    Maklumat borang tidak dapat dimuatkan. Pastikan jadual persaraan telah disediakan.
                </div>
            <?php else: ?>
                <?php if ($errors): ?>
                    <div class="stride-alert stride-alert-danger retirement-edit-error" role="alert">
                        <?php foreach ($errors as $error): ?>
                            <div><?= stride_escape($error) ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php
                $hasAvailableStaff = false;
                foreach ($staffOptions as $staffOption) {
                    if (empty($staffOption['has_retirement_record'])) {
                        $hasAvailableStaff = true;
                        break;
                    }
                }
                ?>

                <?php if (!$staffOptions): ?>
                    <div class="stride-alert stride-alert-info" role="status">
                        Tiada pegawai aktif ditemui dalam sistem.
                    </div>
                <?php elseif (!$recordTypes): ?>
                    <div class="stride-alert stride-alert-info" role="status">
                        Jenis rekod persaraan belum disediakan. Sediakan pilihan jenis rekod sebelum menambah rekod.
                    </div>
                <?php else: ?>
                    <?php if (!$hasAvailableStaff): ?>
                        <div class="stride-alert stride-alert-info" role="status">
                            Semua pegawai aktif sudah mempunyai rekod persaraan.
                        </div>
                    <?php endif; ?>

                    <form class="retirement-edit-form" method="post" action="">
                        <input type="hidden" name="csrf_token" value="<?= stride_escape(stride_csrf_token()) ?>">

                        <div class="retirement-edit-layout">
                            <section class="stride-card retirement-info-card retirement-edit-panel">
                                <div class="stride-card-header"><h2 class="stride-card-title">Maklumat Staf</h2></div>
                                <div class="retirement-edit-fields">
                                    <div class="retirement-edit-row retirement-edit-row-stacked">
                                        <label for="staff_id">Nama Staf</label><span>:</span>
                                        <select class="form-select stride-form-control retirement-edit-input" id="staff_id" name="staff_id" required>
                                            <option value="">Pilih nama staf</option>
                                            <?php foreach ($staffOptions as $staff): ?>
                                                <?php
                                                $alreadyRecorded = !empty($staff['has_retirement_record']);
                                                $staffLabel = $staff['full_name'];
                                                if (!empty($staff['no_jabatan'])) {
                                                    $staffLabel .= ' (' . $staff['no_jabatan'] . ')';
                                                }
                                                if (!empty($staff['jawatan'])) {
                                                    $staffLabel .= ' - ' . $staff['jawatan'];
                                                }
                                                if (!empty($staff['gred'])) {
                                                    $staffLabel .= ' - ' . $staff['gred'];
                                                }
                                                if ($alreadyRecorded) {
                                                    $staffLabel .= ' (Sudah direkodkan)';
                                                }
                                                ?>
                                                <option
                                                    value="<?= (int) $staff['staff_id'] ?>"
                                                    <?= (!$alreadyRecorded && $values['staff_id'] === (string) $staff['staff_id']) ? 'selected' : '' ?>
                                                    <?= $alreadyRecorded ? 'disabled' : '' ?>
                                                ><?= stride_escape($staffLabel) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <p class="form-text">Jawatan dan gred diambil daripada maklumat pegawai yang dipilih.</p>
                                </div>
                            </section>

                            <section class="stride-card retirement-info-card retirement-edit-panel">
                                <div class="stride-card-header"><h2 class="stride-card-title">Maklumat Persaraan</h2></div>
                                <div class="retirement-edit-fields">
                                    <div class="retirement-edit-row">
                                        <label for="tarikh_bersara">Tarikh Bersara</label><span>:</span>
                                        <input class="stride-form-control retirement-edit-input" id="tarikh_bersara" name="tarikh_bersara" type="date" value="<?= stride_escape($values['tarikh_bersara']) ?>" required>
                                    </div>
                                    <div class="retirement-edit-row retirement-edit-row-stacked">
                                        <label for="jenis_rekod_id">Jenis Rekod</label><span>:</span>
                                        <select class="form-select stride-form-control retirement-edit-input" id="jenis_rekod_id" name="jenis_rekod_id" required>
                                            <option value="">Pilih jenis rekod</option>
                                            <?php foreach ($recordTypes as $recordType): ?>
                                                <option value="<?= (int) $recordType['jenis_rekod_id'] ?>" <?= $values['jenis_rekod_id'] === (string) $recordType['jenis_rekod_id'] ? 'selected' : '' ?>><?= stride_escape($recordType['nama_jenis_rekod']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="retirement-edit-row">
                                        <label for="status_pemantauan">Status</label><span>:</span>
                                        <select class="form-select stride-form-control retirement-edit-input" id="status_pemantauan" name="status_pemantauan" required>
                                            <?php foreach ($allowedStatuses as $status): ?>
                                                <option value="<?= stride_escape($status) ?>" <?= $values['status_pemantauan'] === $status ? 'selected' : '' ?>><?= stride_escape($status) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                            </section>
                        </div>

                        <p class="form-text mt-2">
                            Nama, jawatan, gred, tarikh bersara, jenis rekod dan status akan dipaparkan dalam jadual Pegawai Bersara.
                        </p>

                        <div class="stride-form-actions retirement-edit-actions">
                            <a class="btn btn-stride-outline" href="index.php"><i class="bi bi-x-lg"></i> Batal</a>
                            <button class="btn btn-stride" type="submit"><i class="bi bi-floppy"></i> Simpan Rekod</button>
                        </div>
                    </form>
                <?php endif; ?>
            <?php endif; ?>
        </main>
    </div>
</div>

<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>
