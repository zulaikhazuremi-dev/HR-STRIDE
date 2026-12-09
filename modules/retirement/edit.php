<?php

// ========================================
// MODUL PEGAWAI BERSARA (SUNTING REKOD)
// ========================================

session_start();

require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/config/database.php';

$recordId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$retirement = null;

// ========================================
// 1. AMBIL REKOD PEGAWAI & PENEMPATAN TERKINI
// ========================================
if ($recordId && $recordId > 0) {
    try {
        $statement = $pdo->prepare(
            'SELECT r.*, s.full_name, s.jawatan, s.gred_id, grade.gred_code,
                    s.no_jabatan, s.tarikh_lahir,
                    service.tarikh_lantikan, service.tarikh_masuk_stride,
                    branch.nama_cawangan, department.nama_bahagian,
                    department_unit.nama_unit, location.nama_lokasi
             FROM staff_retirement r
             INNER JOIN staff s ON s.staff_id = r.staff_id
             LEFT JOIN gred AS grade ON grade.gred_id = s.gred_id
             LEFT JOIN staff_service AS service
                ON service.service_id = (
                    SELECT latest_service.service_id
                    FROM staff_service AS latest_service
                    WHERE latest_service.staff_id = s.staff_id
                    ORDER BY latest_service.service_id DESC
                    LIMIT 1
                )
             LEFT JOIN staff_placement AS placement
                ON placement.placement_id = (
                    SELECT latest_placement.placement_id
                    FROM staff_placement AS latest_placement
                    WHERE latest_placement.staff_id = s.staff_id
                    ORDER BY
                        CASE
                            WHEN latest_placement.end_date IS NULL
                              OR latest_placement.end_date >= CURRENT_DATE THEN 0
                            ELSE 1
                        END,
                        latest_placement.start_date DESC,
                        latest_placement.placement_id DESC
                    LIMIT 1
                )
             LEFT JOIN cawangan AS branch
                ON branch.cawangan_id = placement.cawangan_id
             LEFT JOIN bahagian AS department
                ON department.bahagian_id = placement.bahagian_id
             LEFT JOIN unit AS department_unit
                ON department_unit.unit_id = placement.unit_id
             LEFT JOIN lokasi_penempatan AS location
                ON location.lokasi_penempatan_id = placement.lokasi_penempatan_id
             WHERE r.retirement_id = :retirement_id
             LIMIT 1'
        );
        $statement->execute(['retirement_id' => $recordId]);
        $retirement = $statement->fetch(PDO::FETCH_ASSOC) ?: null;
    } catch (PDOException $exception) {
        error_log('Retirement edit load error: ' . $exception->getMessage());
        $retirement = null;
    }
}

$errors = [];
$allowedStatuses = ['Akan Bersara', 'Perancangan', 'Bersara'];
$values = [
    'jenis_rekod_id' => $retirement['jenis_rekod_id'] ?? '',
    'umur_bersara' => $retirement['umur_bersara'] ?? '',
    'tarikh_bersara_kontrak' => $retirement['tarikh_bersara_kontrak'] ?? '',
    'jenis_bersara' => $retirement['jenis_bersara'] ?? '',
    'status_pemantauan' => $retirement['status_pemantauan'] ?? 'Perancangan',
    'catatan' => $retirement['catatan'] ?? ''
];

// ========================================
// 2. PROSES BORANG KEMASKINI (POST)
// ========================================
if (!$retirement) {
    http_response_code(404);
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $values['jenis_rekod_id'] = trim((string) ($_POST['jenis_rekod_id'] ?? ''));
    $values['umur_bersara'] = trim((string) ($_POST['umur_bersara'] ?? ''));
    $values['tarikh_bersara_kontrak'] = trim((string) ($_POST['tarikh_bersara_kontrak'] ?? ''));
    $values['jenis_bersara'] = trim((string) ($_POST['jenis_bersara'] ?? ''));
    $values['status_pemantauan'] = trim((string) ($_POST['status_pemantauan'] ?? ''));
    $values['catatan'] = trim((string) ($_POST['catatan'] ?? ''));

    // Sahkan token CSRF
    if (!stride_verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Sesi borang tidak sah. Muat semula halaman dan cuba lagi.';
    }

    // Sahkan jenis rekod dari jadual rujukan
    $recordTypeId = null;
    if ($values['jenis_rekod_id'] !== '') {
        if (!ctype_digit($values['jenis_rekod_id'])) {
            $errors[] = 'Sila pilih jenis rekod yang sah.';
        } else {
            $typeCheck = $pdo->prepare(
                'SELECT COUNT(*) FROM ref_jenis_rekod_persaraan
                 WHERE jenis_rekod_id = :id AND status_aktif = 1'
            );
            $typeCheck->execute(['id' => (int) $values['jenis_rekod_id']]);

            if ((int) $typeCheck->fetchColumn() === 0) {
                $errors[] = 'Jenis rekod yang dipilih tidak aktif.';
            } else {
                $recordTypeId = (int) $values['jenis_rekod_id'];
            }
        }
    }

    // Sahkan umur bersara (antara 18 hingga 100 tahun)
    $retirementAge = null;
    if ($values['umur_bersara'] !== '') {
        $ageValue = filter_var($values['umur_bersara'], FILTER_VALIDATE_INT);
        if ($ageValue === false || $ageValue < 18 || $ageValue > 100) {
            $errors[] = 'Umur bersara mesti antara 18 hingga 100 tahun.';
        } else {
            $retirementAge = $ageValue;
        }
    }

    // Sahkan format tarikh tamat kontrak (YYYY-MM-DD)
    $contractDate = null;
    if ($values['tarikh_bersara_kontrak'] !== '') {
        if (!stride_is_valid_date($values['tarikh_bersara_kontrak'])) {
            $errors[] = 'Sila masukkan tarikh tamat kontrak yang sah.';
        } else {
            $contractDate = $values['tarikh_bersara_kontrak'];
        }
    }

    if (stride_text_length($values['jenis_bersara']) > 100) {
        $errors[] = 'Jenis bersara tidak boleh melebihi 100 aksara.';
    }
    if (!in_array($values['status_pemantauan'], $allowedStatuses, true)) {
        $errors[] = 'Sila pilih status pemantauan yang sah.';
    }

    // Simpan perubahan jika tiada ralat
    if (!$errors) {
        try {
            $update = $pdo->prepare(
                'UPDATE staff_retirement
                 SET jenis_rekod_id = :jenis_rekod_id,
                     umur_bersara = :umur_bersara,
                     tarikh_bersara_kontrak = :tarikh_bersara_kontrak,
                     jenis_bersara = :jenis_bersara,
                     status_pemantauan = :status_pemantauan,
                     catatan = :catatan
                 WHERE retirement_id = :retirement_id'
            );
            $update->execute([
                'jenis_rekod_id' => $recordTypeId,
                'umur_bersara' => $retirementAge,
                'tarikh_bersara_kontrak' => $contractDate,
                'jenis_bersara' => $values['jenis_bersara'] !== '' ? $values['jenis_bersara'] : null,
                'status_pemantauan' => $values['status_pemantauan'],
                'catatan' => $values['catatan'] !== '' ? $values['catatan'] : null,
                'retirement_id' => (int) $retirement['retirement_id']
            ]);

            $_SESSION['retirement_flash'] = 'Rekod persaraan berjaya dikemaskini.';
            header('Location: view.php?id=' . (int) $retirement['retirement_id']);
            exit;
        } catch (PDOException $exception) {
            error_log('Retirement edit save error: ' . $exception->getMessage());
            $errors[] = 'Rekod tidak dapat dikemaskini. Sila cuba lagi.';
        }
    }
}

// ========================================
// 3. SEDIAKAN DATA PAPARAN BORANG
// ========================================
$recordTypes = [];
try {
    $recordTypesStmt = $pdo->prepare(
        'SELECT jenis_rekod_id, nama_jenis_rekod
         FROM ref_jenis_rekod_persaraan
         WHERE status_aktif = 1 OR jenis_rekod_id = :current_id
         ORDER BY nama_jenis_rekod'
    );
    $recordTypesStmt->execute(['current_id' => (int) ($retirement['jenis_rekod_id'] ?? 0)]);
    $recordTypes = $recordTypesStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $exception) {
    error_log('Retirement record types error: ' . $exception->getMessage());
}

$today = new DateTimeImmutable('today');
$birthDate = !empty($retirement['tarikh_lahir'])
    ? new DateTimeImmutable($retirement['tarikh_lahir'])
    : null;
$staffAge = $birthDate ? $birthDate->diff($today)->y : null;

// Kira pratonton tarikh bersara berdasarkan nilai semasa borang
$previewDate = stride_is_valid_date($values['tarikh_bersara_kontrak'])
    ? new DateTimeImmutable($values['tarikh_bersara_kontrak'])
    : null;
if (!$previewDate && $birthDate && is_numeric($values['umur_bersara'])) {
    $previewDate = $birthDate->modify('+' . (int) $values['umur_bersara'] . ' years');
}

$monthsMalay = stride_get_malay_months($pdo);
$daysRemaining = $previewDate
    ? (int) $today->diff($previewDate)->format('%r%a')
    : null;

if ($daysRemaining === null) {
    $remainingLabel = 'Tarikh bersara belum ditetapkan';
} elseif ($daysRemaining >= 0) {
    $remainingLabel = number_format($daysRemaining) . ' hari lagi';
} else {
    $remainingLabel = 'Telah berlalu ' . number_format(abs($daysRemaining)) . ' hari';
}

$placementFields = [
    'Cawangan' => $retirement['nama_cawangan'] ?? null,
    'Bahagian' => $retirement['nama_bahagian'] ?? null,
    'Unit' => $retirement['nama_unit'] ?? null,
    'Lokasi' => $retirement['nama_lokasi'] ?? null
];

$pageTitle = 'Sunting Rekod Pegawai Bersara';
$currentPage = 'retirement';
$pageCSS = ['retirement.css'];
$pageJS = ['retirement.js'];
$breadcrumbs = [
    ['label' => 'Pegawai Bersara', 'url' => 'index.php'],
    ['label' => 'Edit Rekod']
];

require_once dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="app-container retirement-page">
    <?php require dirname(__DIR__, 2) . '/includes/sidebar.php'; ?>

    <div class="main-area">
        <?php require dirname(__DIR__, 2) . '/includes/navbar.php'; ?>

        <main class="page-content stride-module-content retirement-detail-content">
            <?php if (!$retirement): ?>
                <section class="stride-card retirement-not-found">
                    <i class="bi bi-person-x"></i>
                    <h1>Rekod persaraan tidak ditemui</h1>
                    <p>Rekod mungkin telah dipadam atau pautan ini tidak sah.</p>
                    <a class="btn btn-stride" href="index.php">Kembali ke senarai</a>
                </section>
            <?php else: ?>
                <div class="retirement-edit-heading">
                    <div>
                        <h1>Sunting Rekod Pegawai Bersara</h1>
                        <nav aria-label="Breadcrumb">
                            <ol class="breadcrumb retirement-detail-breadcrumb">
                                <li class="breadcrumb-item"><a href="<?= $baseUrl ?>/modules/retirement/index.php">Pegawai Bersara</a></li>
                                <li class="breadcrumb-item"><a href="<?= $baseUrl ?>/modules/retirement/view.php?id=<?= (int) $retirement['retirement_id'] ?>">Butiran</a></li>
                                <li class="breadcrumb-item active" aria-current="page">Sunting Rekod</li>
                            </ol>
                        </nav>
                    </div>
                    <a class="btn btn-stride-outline retirement-back-button" href="<?= $baseUrl ?>/modules/retirement/view.php?id=<?= (int) $retirement['retirement_id'] ?>">
                        <i class="bi bi-arrow-left"></i> Kembali
                    </a>
                </div>

                <section class="stride-card retirement-employee-card retirement-edit-employee-card">
                    <div class="retirement-employee-profile">
                        <span class="retirement-employee-avatar"><i class="bi bi-person-fill"></i></span>
                        <div class="retirement-employee-copy">
                            <h2><?= stride_escape($retirement['full_name'] ?: 'Nama belum direkodkan') ?></h2>
                            <p><?= stride_escape($retirement['jawatan'] ?: 'Jawatan belum direkodkan') ?> <span aria-hidden="true">|</span> Gred Semasa <?= stride_escape($retirement['gred_code'] ?: $retirement['gred_id'] ?: '—') ?></p>
                        </div>
                    </div>
                    <div class="retirement-date-highlight">
                        <span>Tarikh Bersara</span>
                        <strong id="retirementDateLabel" data-month-names="<?= stride_escape(json_encode(array_values($monthsMalay), JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP)) ?>"><?= stride_escape(stride_format_malay_date($previewDate, $monthsMalay)) ?></strong>
                        <small id="retirementCountdown"><?= stride_escape($remainingLabel) ?></small>
                    </div>
                </section>

                <form class="retirement-edit-form" method="post" action="">
                    <input type="hidden" name="csrf_token" value="<?= stride_escape(stride_csrf_token()) ?>">

                    <?php if ($errors): ?>
                        <div class="stride-alert stride-alert-danger retirement-edit-error" role="alert">
                            <?php foreach ($errors as $error): ?>
                                <div><?= stride_escape($error) ?></div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <div class="retirement-edit-layout">
                        <section class="stride-card retirement-info-card retirement-edit-panel">
                            <div class="stride-card-header"><h2 class="stride-card-title">Maklumat Persaraan</h2></div>
                            <div class="retirement-edit-fields">
                                <div class="retirement-edit-row">
                                    <label for="tarikh_lahir">Tarikh Lahir</label><span>:</span>
                                    <input class="stride-form-control retirement-edit-input" id="tarikh_lahir" type="date" value="<?= $birthDate ? stride_escape($birthDate->format('Y-m-d')) : '' ?>" disabled>
                                </div>
                                <div class="retirement-edit-row">
                                    <label for="umur_semasa">Umur</label><span>:</span>
                                    <input class="stride-form-control retirement-edit-input" id="umur_semasa" type="text" value="<?= $staffAge !== null ? stride_escape($staffAge . ' Tahun') : 'Belum direkodkan' ?>" disabled>
                                </div>
                                <div class="retirement-edit-row">
                                    <label for="umur_bersara">Umur Bersara</label><span>:</span>
                                    <input class="stride-form-control retirement-edit-input" id="umur_bersara" name="umur_bersara" type="number" min="18" max="100" value="<?= stride_escape($values['umur_bersara']) ?>">
                                </div>
                                <div class="retirement-edit-row">
                                    <label for="tarikh_bersara_preview">Tarikh Bersara</label><span>:</span>
                                    <input class="stride-form-control retirement-edit-input" id="tarikh_bersara_preview" type="date" value="<?= $previewDate ? stride_escape($previewDate->format('Y-m-d')) : '' ?>" disabled>
                                </div>
                                <div class="retirement-edit-row">
                                    <label for="tarikh_bersara_kontrak">Tarikh Tamat Kontrak</label><span>:</span>
                                    <input class="stride-form-control retirement-edit-input" id="tarikh_bersara_kontrak" name="tarikh_bersara_kontrak" type="date" value="<?= stride_escape($values['tarikh_bersara_kontrak']) ?>">
                                </div>
                                <div class="retirement-edit-row">
                                    <label for="tarikh_lantikan">Tarikh Lantikan</label><span>:</span>
                                    <input class="stride-form-control retirement-edit-input" id="tarikh_lantikan" type="text" value="<?= stride_escape(stride_format_date($retirement['tarikh_lantikan'])) ?>" disabled>
                                </div>
                                <div class="retirement-edit-row">
                                    <label for="tarikh_perkhidmatan">Tarikh Perkhidmatan</label><span>:</span>
                                    <input class="stride-form-control retirement-edit-input" id="tarikh_perkhidmatan" type="text" value="<?= stride_escape(stride_format_date($retirement['tarikh_masuk_stride'])) ?>" disabled>
                                </div>
                                <div class="retirement-edit-row retirement-edit-row-stacked">
                                    <label for="jenis_rekod_id">Jenis Rekod</label><span>:</span>
                                    <select class="form-select stride-form-control retirement-edit-input" id="jenis_rekod_id" name="jenis_rekod_id">
                                        <option value="">Pilih jenis rekod</option>
                                        <?php foreach ($recordTypes as $recordType): ?>
                                            <option value="<?= (int) $recordType['jenis_rekod_id'] ?>" <?= (string) $values['jenis_rekod_id'] === (string) $recordType['jenis_rekod_id'] ? 'selected' : '' ?>><?= stride_escape($recordType['nama_jenis_rekod']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="retirement-edit-row retirement-edit-row-stacked">
                                    <label for="jenis_bersara">Jenis Bersara</label><span>:</span>
                                    <input class="stride-form-control retirement-edit-input" id="jenis_bersara" name="jenis_bersara" type="text" maxlength="100" value="<?= stride_escape($values['jenis_bersara']) ?>">
                                </div>
                                <div class="retirement-edit-row retirement-edit-row-stacked">
                                    <label for="catatan">Catatan</label><span>:</span>
                                    <textarea class="stride-form-control retirement-edit-input" id="catatan" name="catatan" rows="2"><?= stride_escape($values['catatan']) ?></textarea>
                                </div>
                            </div>
                        </section>

                        <section class="stride-card retirement-info-card retirement-edit-panel">
                            <div class="stride-card-header"><h2 class="stride-card-title">Maklumat Penempatan</h2></div>
                            <div class="retirement-edit-fields">
                                <?php foreach ($placementFields as $placementLabel => $placementValue): ?>
                                    <div class="retirement-edit-row">
                                        <label><?= stride_escape($placementLabel) ?></label><span>:</span>
                                        <input class="stride-form-control retirement-edit-input" type="text" value="<?= stride_escape(!empty($placementValue) ? $placementValue : 'Tidak direkodkan') ?>" disabled>
                                    </div>
                                <?php endforeach; ?>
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

                    <div class="stride-form-actions retirement-edit-actions">
                        <a class="btn btn-stride-outline" href="<?= $baseUrl ?>/modules/retirement/index.php"><i class="bi bi-x-lg"></i> Batal</a>
                        <button class="btn btn-stride" type="submit"><i class="bi bi-floppy"></i> Simpan Perubahan</button>
                    </div>
                </form>
            <?php endif; ?>
        </main>
    </div>
</div>

<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>
