<?php

// ========================================
// MODUL PEGAWAI BERSARA (BUTIRAN REKOD)
// ========================================

require_once dirname(__DIR__, 2) . '/auth/auth_check.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/config/database.php';

$recordId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$flashMessage = $_SESSION['retirement_flash'] ?? '';
unset($_SESSION['retirement_flash']);
$retirement = null;

// ========================================
// 1. AMBIL BUTIRAN PEGAWAI & PENEMPATAN TERKINI
// ========================================
if ($recordId && $recordId > 0) {
    try {
        // Subquery `latest_service` ambil rekod perkhidmatan terkini,
        // manakala `latest_placement` utamakan penempatan yang masih aktif (end_date NULL atau >= hari ini).
        $statement = $pdo->prepare(
            'SELECT r.retirement_id, r.staff_id, r.jenis_rekod_id, r.umur_bersara,
                    r.tarikh_bersara,
                    r.tarikh_bersara_kontrak, r.status_pemantauan,
                    r.catatan, jrp.nama_jenis_rekod, s.full_name, s.jawatan,
                    s.gred_id, grade.gred_code, s.no_jabatan, s.tarikh_lahir,
                    service.tarikh_lantikan, service.tarikh_masuk_stride,
                    branch.nama_cawangan, department.nama_bahagian,
                    department_unit.nama_unit, location.nama_lokasi
             FROM staff_retirement r
             INNER JOIN staff s ON s.staff_id = r.staff_id
             LEFT JOIN ref_jenis_rekod_persaraan jrp
                ON jrp.jenis_rekod_id = r.jenis_rekod_id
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
        error_log('Retirement view error: ' . $exception->getMessage());
        $retirement = null;
    }
}

if (!$retirement) {
    http_response_code(404);
}

$pageTitle = 'Butiran Pegawai Bersara';
$currentPage = 'retirement';
$pageCSS = ['retirement.css'];
$pageJS = [];

// ========================================
// 2. KIRA UMUR, TARIKH BERSARA & BAKI HARI
// ========================================
$today = new DateTimeImmutable('today');
$birthDate = !empty($retirement['tarikh_lahir'])
    ? new DateTimeImmutable($retirement['tarikh_lahir'])
    : null;
$contractDate = !empty($retirement['tarikh_bersara_kontrak'])
    ? new DateTimeImmutable($retirement['tarikh_bersara_kontrak'])
    : null;

// Guna tarikh tamat kontrak dahulu; jika tiada, kira berdasarkan tarikh lahir + umur bersara
$retirementDate = !empty($retirement['tarikh_bersara'])
    ? new DateTimeImmutable($retirement['tarikh_bersara'])
    : $contractDate;
if (!$retirementDate && $birthDate && !empty($retirement['umur_bersara'])) {
    $retirementDate = $birthDate->modify('+' . (int) $retirement['umur_bersara'] . ' years');
}

$monthsMalay = stride_get_malay_months($pdo);
$staffAge = $birthDate ? $birthDate->diff($today)->y : null;
$daysRemaining = $retirementDate ? (int) $today->diff($retirementDate)->format('%r%a') : null;

if ($daysRemaining === null) {
    $remainingLabel = 'Tarikh bersara belum ditetapkan';
} elseif ($daysRemaining >= 0) {
    $remainingLabel = number_format($daysRemaining) . ' hari lagi';
} else {
    $remainingLabel = 'Telah berlalu ' . number_format(abs($daysRemaining)) . ' hari';
}

$status = $retirement['status_pemantauan'] ?? '';
$statusClass = [
    'Akan Bersara' => 'warning',
    'Perancangan' => 'info',
    'Bersara' => 'secondary'
][$status] ?? 'planning';

require_once dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="app-container retirement-page">
    <?php require dirname(__DIR__, 2) . '/includes/sidebar.php'; ?>

    <div class="main-area">
        <?php require dirname(__DIR__, 2) . '/includes/navbar.php'; ?>

        <main class="page-content stride-module-content retirement-detail-content">
            <nav aria-label="Breadcrumb">
                <ol class="breadcrumb retirement-detail-breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php">Pegawai Bersara</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Butiran</li>
                </ol>
            </nav>

            <?php if ($flashMessage !== ''): ?>
                <div class="stride-alert stride-alert-success retirement-flash" role="status">
                    <?= stride_escape($flashMessage) ?>
                </div>
            <?php endif; ?>

            <?php if (!$retirement): ?>
                <section class="stride-card retirement-not-found">
                    <i class="bi bi-person-x"></i>
                    <h1>Rekod persaraan tidak ditemui</h1>
                    <p>Rekod mungkin telah dipadam atau pautan ini tidak sah.</p>
                    <a class="btn btn-stride" href="index.php">Kembali ke senarai</a>
                </section>
            <?php else: ?>
                <section class="stride-card retirement-employee-card">
                    <div class="retirement-employee-profile">
                        <span class="retirement-employee-avatar"><i class="bi bi-person-fill"></i></span>
                        <div class="retirement-employee-copy">
                            <h1><?= stride_escape($retirement['full_name'] ?: 'Nama belum direkodkan') ?></h1>
                            <p>
                                <?= stride_escape($retirement['jawatan'] ?: 'Jawatan belum direkodkan') ?>
                                <span aria-hidden="true">|</span>
                                Gred Semasa <?= stride_escape($retirement['gred_code'] ?: $retirement['gred_id'] ?: '—') ?>
                            </p>
                            <?php if (!empty($retirement['no_jabatan'])): ?>
                                <small>No. Jabatan: <?= stride_escape($retirement['no_jabatan']) ?></small>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="retirement-date-highlight">
                        <span>Tarikh Bersara</span>
                        <strong><?= stride_escape(stride_format_malay_date($retirementDate, $monthsMalay)) ?></strong>
                        <small><?= stride_escape($remainingLabel) ?></small>
                    </div>
                </section>

                <div class="retirement-detail-grid">
                    <section class="stride-card retirement-info-card">
                        <div class="stride-card-header"><h2 class="stride-card-title">Maklumat Persaraan</h2></div>
                        <dl>
                            <div><dt>Tarikh Lahir</dt><dd><?= stride_escape($birthDate ? stride_format_date($birthDate->format('Y-m-d')) : '—') ?></dd></div>
                            <div><dt>Umur</dt><dd><?= $staffAge !== null ? number_format($staffAge) . ' Tahun' : '—' ?></dd></div>
                            <div><dt>Umur Bersara</dt><dd><?= !empty($retirement['umur_bersara']) ? number_format((int) $retirement['umur_bersara']) . ' Tahun' : '—' ?></dd></div>
                            <div><dt>Tarikh Bersara</dt><dd><?= stride_escape($retirementDate ? $retirementDate->format('Y') : '—') ?></dd></div>
                            <div><dt>Tarikh Tamat Kontrak</dt><dd><?= stride_escape($contractDate ? stride_format_date($contractDate->format('Y-m-d')) : '—') ?></dd></div>
                            <div><dt>Tarikh Lantikan</dt><dd><?= stride_escape($retirement['tarikh_lantikan'] ? stride_format_date($retirement['tarikh_lantikan']) : '—') ?></dd></div>
                            <div><dt>Tarikh Perkhidmatan</dt><dd><?= stride_escape($retirement['tarikh_masuk_stride'] ? stride_format_date($retirement['tarikh_masuk_stride']) : '—') ?></dd></div>
                            <div><dt>Jenis Rekod</dt><dd><?= stride_escape($retirement['nama_jenis_rekod'] ?: '—') ?></dd></div>
                            <div><dt>Status Pemantauan</dt><dd><span class="stride-badge stride-badge-<?= stride_escape($statusClass) ?>"><?= stride_escape($status ?: '—') ?></span></dd></div>
                            <div><dt>Catatan</dt><dd><?= nl2br(stride_escape($retirement['catatan'] ?: '—')) ?></dd></div>
                        </dl>
                    </section>

                    <section class="stride-card retirement-info-card">
                        <div class="stride-card-header"><h2 class="stride-card-title">Maklumat Penempatan</h2></div>
                        <?php
                        $placementValues = [
                            'Cawangan' => $retirement['nama_cawangan'],
                            'Bahagian' => $retirement['nama_bahagian'],
                            'Unit' => $retirement['nama_unit'],
                            'Lokasi' => $retirement['nama_lokasi']
                        ];
                        $hasPlacement = count(array_filter($placementValues)) > 0;
                        ?>
                        <?php if ($hasPlacement): ?>
                            <dl>
                                <?php foreach ($placementValues as $label => $value): ?>
                                    <div>
                                        <dt><?= stride_escape($label) ?></dt>
                                        <dd><?= stride_escape($value ?: '—') ?></dd>
                                    </div>
                                <?php endforeach; ?>
                            </dl>
                        <?php else: ?>
                            <div class="retirement-placement-empty">
                                <i class="bi bi-geo-alt"></i>
                                <p>Maklumat penempatan belum direkodkan.</p>
                            </div>
                        <?php endif; ?>
                    </section>
                </div>

                <div class="stride-form-actions retirement-detail-actions">
                    <a class="btn btn-stride-outline" href="index.php"><i class="bi bi-arrow-left"></i> Kembali ke senarai</a>
                </div>
            <?php endif; ?>
        </main>
    </div>
</div>

<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>
