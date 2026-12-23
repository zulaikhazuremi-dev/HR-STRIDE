<?php

// ========================================
// MODUL PEGAWAI BERSARA (SUNTING REKOD)
// ========================================

require_once dirname(__DIR__, 2) . '/auth/auth_check.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/config/database.php';
require_once dirname(__DIR__, 2) . '/includes/audit.php';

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
                    placement.placement_id, placement.cawangan_id, placement.bahagian_id,
                    placement.unit_id, placement.lokasi_penempatan_id,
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
$initialRetirementDate = $retirement['tarikh_bersara'] ?? '';
if ($initialRetirementDate === '' && !empty($retirement['tarikh_bersara_kontrak'])) {
    $initialRetirementDate = $retirement['tarikh_bersara_kontrak'];
} elseif (
    $initialRetirementDate === ''
    && !empty($retirement['tarikh_lahir'])
    && !empty($retirement['umur_bersara'])
) {
    $initialRetirementDate = (new DateTimeImmutable($retirement['tarikh_lahir']))
        ->modify('+' . (int) $retirement['umur_bersara'] . ' years')
        ->format('Y-m-d');
}
$values = [
    'jenis_rekod_id' => $retirement['jenis_rekod_id'] ?? '',
    'umur_bersara' => $retirement['umur_bersara'] ?? '',
    'tarikh_bersara' => $initialRetirementDate,
    'tarikh_bersara_kontrak' => $retirement['tarikh_bersara_kontrak'] ?? '',
    'status_pemantauan' => $retirement['status_pemantauan'] ?? 'Perancangan',
    'catatan' => $retirement['catatan'] ?? ''
];
$placementValues = [
    'cawangan_id' => (string) ($retirement['cawangan_id'] ?? ''),
    'bahagian_id' => (string) ($retirement['bahagian_id'] ?? ''),
    'unit_id' => (string) ($retirement['unit_id'] ?? ''),
    'lokasi_penempatan_id' => (string) ($retirement['lokasi_penempatan_id'] ?? '')
];
$placementOptions = [
    'cawangan' => [],
    'bahagian' => [],
    'unit' => [],
    'lokasi_penempatan' => []
];

try {
    $placementOptions['cawangan'] = $pdo->query(
        'SELECT cawangan_id AS id, nama_cawangan AS nama FROM cawangan ORDER BY nama_cawangan'
    )->fetchAll(PDO::FETCH_ASSOC);
    $placementOptions['bahagian'] = $pdo->query(
        'SELECT bahagian_id AS id, nama_bahagian AS nama FROM bahagian ORDER BY nama_bahagian'
    )->fetchAll(PDO::FETCH_ASSOC);
    $placementOptions['unit'] = $pdo->query(
        'SELECT unit_id AS id, nama_unit AS nama FROM unit ORDER BY nama_unit'
    )->fetchAll(PDO::FETCH_ASSOC);
    $placementOptions['lokasi_penempatan'] = $pdo->query(
        'SELECT lokasi_penempatan_id AS id, nama_lokasi AS nama FROM lokasi_penempatan ORDER BY nama_lokasi'
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $exception) {
    error_log('Retirement placement options error: ' . $exception->getMessage());
    $errors[] = 'Pilihan maklumat penempatan tidak dapat dimuatkan.';
}

// ========================================
// 2. PROSES BORANG KEMASKINI (POST)
// ========================================
if (!$retirement) {
    http_response_code(404);
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $values['jenis_rekod_id'] = trim((string) ($_POST['jenis_rekod_id'] ?? ''));
    $values['tarikh_bersara'] = trim((string) ($_POST['tarikh_bersara'] ?? ''));
    $values['status_pemantauan'] = trim((string) ($_POST['status_pemantauan'] ?? ''));
    $values['catatan'] = trim((string) ($_POST['catatan'] ?? ''));
    foreach (array_keys($placementValues) as $field) {
        $placementValues[$field] = trim((string) ($_POST[$field] ?? ''));
    }

    // Sahkan token CSRF
    if (!stride_verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Sesi borang tidak sah. Muat semula halaman dan cuba lagi.';
    }

    // Sahkan jenis rekod dari jadual rujukan
    $recordTypeId = null;
    $recordTypeName = null;
    if ($values['jenis_rekod_id'] !== '') {
        if (!ctype_digit($values['jenis_rekod_id'])) {
            $errors[] = 'Sila pilih jenis rekod yang sah.';
        } else {
            $typeCheck = $pdo->prepare(
                'SELECT nama_jenis_rekod FROM ref_jenis_rekod_persaraan
                 WHERE jenis_rekod_id = :id AND status_aktif = 1'
            );
            $typeCheck->execute(['id' => (int) $values['jenis_rekod_id']]);
            $recordTypeName = $typeCheck->fetchColumn();

            if ($recordTypeName === false) {
                $errors[] = 'Jenis rekod yang dipilih tidak aktif.';
            } else {
                $recordTypeId = (int) $values['jenis_rekod_id'];
            }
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

    $placementOptionMap = [
        'cawangan_id' => 'cawangan',
        'bahagian_id' => 'bahagian',
        'unit_id' => 'unit',
        'lokasi_penempatan_id' => 'lokasi_penempatan'
    ];
    $validatedPlacementValues = [];
    foreach ($placementOptionMap as $field => $optionKey) {
        $selectedId = $placementValues[$field];
        if ($selectedId === '') {
            $validatedPlacementValues[$field] = null;
            continue;
        }

        $availableIds = array_map('strval', array_column($placementOptions[$optionKey], 'id'));
        if (!ctype_digit($selectedId) || !in_array($selectedId, $availableIds, true)) {
            $errors[] = 'Sila pilih pilihan maklumat penempatan yang sah.';
            break;
        }
        $validatedPlacementValues[$field] = (int) $selectedId;
    }

    // Simpan perubahan jika tiada ralat
    if (!$errors) {
        try {
            $oldValues = [
                'jenis_rekod_id' => $retirement['jenis_rekod_id'] !== null ? (int) $retirement['jenis_rekod_id'] : null,
                'tarikh_bersara' => $retirement['tarikh_bersara'],
                'jenis_bersara' => $retirement['jenis_bersara'],
                'status_pemantauan' => $retirement['status_pemantauan'],
                'catatan' => $retirement['catatan'],
                'cawangan_id' => $retirement['cawangan_id'] !== null ? (int) $retirement['cawangan_id'] : null,
                'bahagian_id' => $retirement['bahagian_id'] !== null ? (int) $retirement['bahagian_id'] : null,
                'unit_id' => $retirement['unit_id'] !== null ? (int) $retirement['unit_id'] : null,
                'lokasi_penempatan_id' => $retirement['lokasi_penempatan_id'] !== null ? (int) $retirement['lokasi_penempatan_id'] : null
            ];
            $newRetirementValues = [
                'jenis_rekod_id' => $recordTypeId,
                'tarikh_bersara' => $retirementDate,
                'jenis_bersara' => $recordTypeName,
                'status_pemantauan' => $values['status_pemantauan'],
                'catatan' => $values['catatan'] !== '' ? $values['catatan'] : null
            ];

            $pdo->beginTransaction();
            $update = $pdo->prepare(
                'UPDATE staff_retirement
                 SET jenis_rekod_id = :jenis_rekod_id,
                     tarikh_bersara = :tarikh_bersara,
                     jenis_bersara = :jenis_bersara,
                     status_pemantauan = :status_pemantauan,
                     catatan = :catatan
                 WHERE retirement_id = :retirement_id'
            );
            $update->execute($newRetirementValues + [
                'retirement_id' => (int) $retirement['retirement_id']
            ]);

            $hasPlacementSelection = count(array_filter(
                $validatedPlacementValues,
                static function ($value) {
                    return $value !== null;
                }
            )) > 0;
            if (!empty($retirement['placement_id'])) {
                $placementUpdate = $pdo->prepare(
                    'UPDATE staff_placement
                     SET cawangan_id = :cawangan_id,
                         bahagian_id = :bahagian_id,
                         unit_id = :unit_id,
                         lokasi_penempatan_id = :lokasi_penempatan_id
                     WHERE placement_id = :placement_id'
                );
                $placementUpdate->execute($validatedPlacementValues + [
                    'placement_id' => (int) $retirement['placement_id']
                ]);
            } elseif ($hasPlacementSelection) {
                $placementInsert = $pdo->prepare(
                    'INSERT INTO staff_placement
                        (staff_id, cawangan_id, bahagian_id, unit_id, lokasi_penempatan_id, start_date)
                     VALUES (:staff_id, :cawangan_id, :bahagian_id, :unit_id, :lokasi_penempatan_id, CURRENT_DATE)'
                );
                $placementInsert->execute($validatedPlacementValues + [
                    'staff_id' => (int) $retirement['staff_id']
                ]);
            }

            stride_try_audit_log(
                $pdo,
                'UPDATE',
                'staff_retirement',
                (int) $retirement['retirement_id'],
                $oldValues,
                $newRetirementValues + $validatedPlacementValues,
                (int) $retirement['staff_id']
            );

            $pdo->commit();

            $_SESSION['retirement_flash'] = 'Rekod persaraan berjaya dikemaskini.';
            header('Location: view.php?id=' . (int) $retirement['retirement_id']);
            exit;
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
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
$previewDate = stride_is_valid_date($values['tarikh_bersara'])
    ? new DateTimeImmutable($values['tarikh_bersara'])
    : null;
if (!$previewDate && stride_is_valid_date($values['tarikh_bersara_kontrak'])) {
    $previewDate = new DateTimeImmutable($values['tarikh_bersara_kontrak']);
}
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
    'Cawangan' => ['field' => 'cawangan_id', 'options' => $placementOptions['cawangan']],
    'Bahagian' => ['field' => 'bahagian_id', 'options' => $placementOptions['bahagian']],
    'Unit' => ['field' => 'unit_id', 'options' => $placementOptions['unit']],
    'Lokasi' => ['field' => 'lokasi_penempatan_id', 'options' => $placementOptions['lokasi_penempatan']]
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
                                    <input class="stride-form-control retirement-edit-input" id="umur_bersara" type="text" value="<?= !empty($values['umur_bersara']) ? stride_escape($values['umur_bersara'] . ' Tahun') : '—' ?>" disabled>
                                </div>
                                <div class="retirement-edit-row">
                                    <label for="tarikh_bersara">Tarikh Bersara</label><span>:</span>
                                    <input class="stride-form-control retirement-edit-input" id="tarikh_bersara" name="tarikh_bersara" type="date" value="<?= stride_escape($values['tarikh_bersara']) ?>" required>
                                </div>
                                <div class="retirement-edit-row">
                                    <label for="tarikh_bersara_kontrak">Tarikh Tamat Kontrak</label><span>:</span>
                                    <input class="stride-form-control retirement-edit-input" id="tarikh_bersara_kontrak" type="date" value="<?= stride_escape($values['tarikh_bersara_kontrak']) ?>" disabled>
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
                                    <label for="catatan">Catatan</label><span>:</span>
                                    <textarea class="stride-form-control retirement-edit-input" id="catatan" name="catatan" rows="2"><?= stride_escape($values['catatan']) ?></textarea>
                                </div>
                            </div>
                        </section>

                        <section class="stride-card retirement-info-card retirement-edit-panel">
                            <div class="stride-card-header"><h2 class="stride-card-title">Maklumat Penempatan</h2></div>
                            <div class="retirement-edit-fields">
                                <?php foreach ($placementFields as $placementLabel => $placementField): ?>
                                    <div class="retirement-edit-row">
                                        <label><?= stride_escape($placementLabel) ?></label><span>:</span>
                                        <select class="form-select stride-form-control retirement-edit-input" name="<?= stride_escape($placementField['field']) ?>" aria-label="<?= stride_escape($placementLabel) ?>">
                                            <option value="">Tidak dipilih</option>
                                            <?php foreach ($placementField['options'] as $option): ?>
                                                <option value="<?= (int) $option['id'] ?>" <?= $placementValues[$placementField['field']] === (string) $option['id'] ? 'selected' : '' ?>><?= stride_escape($option['nama']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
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
