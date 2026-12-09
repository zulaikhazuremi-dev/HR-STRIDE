<?php

// ========================================
// MODUL LAPORAN (BUTIRAN REKOD)
// ========================================

session_start();

require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/config/database.php';

// ========================================
// 1. TETAPAN & PENGESAHAN PARAMETER
// ========================================
$type = (string) ($_GET['type'] ?? '');
$group = trim((string) ($_GET['group'] ?? ''));
$today = new DateTimeImmutable('today');
$from = (string) ($_GET['from'] ?? $today->format('Y-01-01'));
$to = (string) ($_GET['to'] ?? $today->format('Y-12-31'));
$positionFilter = trim((string) ($_GET['position'] ?? ''));

$allowedTypes = ['staff', 'retirement', 'vacancy'];
$isValidType = in_array($type, $allowedTypes, true);

if (!stride_is_valid_date($from)) {
    $from = $today->format('Y-01-01');
}
if (!stride_is_valid_date($to)) {
    $to = $today->format('Y-12-31');
}
if ($from > $to) {
    $from = $to;
}

// ========================================
// 2. AMBIL SENARAI REKOD TERPERINCI
// ========================================
$rows = [];
$parameters = [];
$reportTitle = '';
$queryError = false;

if (!$isValidType) {
    http_response_code(404);
} else {
    try {
        if ($type === 'staff') {
            $reportTitle = 'Pekerja Mengikut Jawatan';
            $sql = "SELECT staff.staff_code, staff.no_jabatan, staff.full_name,
                           staff.jawatan, grade.gred_code
                    FROM staff
                    LEFT JOIN gred AS grade ON grade.gred_id = staff.gred_id
                    WHERE staff.is_active = 1
                      AND COALESCE(NULLIF(staff.jawatan, ''), 'Tidak dinyatakan') = :report_group";
            $parameters['report_group'] = $group !== '' ? $group : 'Tidak dinyatakan';

            if ($positionFilter !== '') {
                $sql .= ' AND staff.jawatan = :position';
                $parameters['position'] = $positionFilter;
            }
            $sql .= ' ORDER BY staff.full_name';

            $statement = $pdo->prepare($sql);
            $statement->execute($parameters);
            $rows = $statement->fetchAll(PDO::FETCH_ASSOC);
        } elseif ($type === 'retirement') {
            $reportTitle = 'Persaraan Mengikut Status';
            $retirementDateSql = "COALESCE(
                retirement.tarikh_bersara_kontrak,
                CASE WHEN staff.tarikh_lahir IS NOT NULL AND retirement.umur_bersara IS NOT NULL
                     THEN DATE_ADD(staff.tarikh_lahir, INTERVAL retirement.umur_bersara YEAR)
                     ELSE NULL END
            )";
            $sql = "SELECT staff.full_name, staff.no_jabatan, staff.jawatan,
                           retirement.status_pemantauan, $retirementDateSql AS retirement_date
                    FROM staff_retirement AS retirement
                    INNER JOIN staff ON staff.staff_id = retirement.staff_id
                    WHERE $retirementDateSql BETWEEN :date_from AND :date_to
                      AND retirement.status_pemantauan = :report_group";
            $parameters = [
                'date_from' => $from,
                'date_to' => $to,
                'report_group' => $group
            ];

            if ($positionFilter !== '') {
                $sql .= ' AND staff.jawatan = :position';
                $parameters['position'] = $positionFilter;
            }
            $sql .= ' ORDER BY retirement_date, staff.full_name';

            $statement = $pdo->prepare($sql);
            $statement->execute($parameters);
            $rows = $statement->fetchAll(PDO::FETCH_ASSOC);
        } else {
            $reportTitle = 'Kekosongan Mengikut Jawatan';
            $sql = "SELECT position.position_name, establishment.approved_count,
                           establishment.filled_count,
                           GREATEST(establishment.approved_count - establishment.filled_count, 0) AS vacant_count,
                           establishment.effective_date
                    FROM position_establishments AS establishment
                    INNER JOIN positions AS position ON position.position_id = establishment.position_id
                    WHERE position.status_aktif = 1
                      AND establishment.status = 'Aktif'
                      AND position.position_name = :report_group";
            $parameters = ['report_group' => $group];

            if ($positionFilter !== '') {
                $sql .= ' AND position.position_name = :position';
                $parameters['position'] = $positionFilter;
            }
            $sql .= ' ORDER BY establishment.effective_date DESC, establishment.establishment_id DESC';

            $statement = $pdo->prepare($sql);
            $statement->execute($parameters);
            $rows = $statement->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (PDOException $exception) {
        $queryError = true;
        error_log('Report detail error: ' . $exception->getMessage());
    }
}

$count = count($rows);
$backUrl = 'index.php?' . http_build_query([
    'type' => $isValidType ? $type : 'all',
    'from' => $from,
    'to' => $to,
    'position' => $positionFilter
]);
$pageTitle = 'Butiran Laporan';
$currentPage = 'reports';
$breadcrumbs = [
    ['label' => 'Laporan', 'url' => 'index.php'],
    ['label' => 'Butiran Laporan']
];
$pageCSS = ['reports.css'];
$pageJS = [];

require_once dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="app-container reports-page">
    <?php require dirname(__DIR__, 2) . '/includes/sidebar.php'; ?>
    <div class="main-area">
        <?php require dirname(__DIR__, 2) . '/includes/navbar.php'; ?>
        <main class="page-content stride-module-content reports-content">
            <?php require dirname(__DIR__, 2) . '/includes/breadcrumbs.php'; ?>

            <header class="reports-detail-heading">
                <div>
                    <h1>BUTIRAN LAPORAN</h1>
                    <?php if ($isValidType): ?>
                        <p><?= stride_escape($reportTitle) ?><?= $group !== '' ? ' · ' . stride_escape($group) : '' ?></p>
                    <?php else: ?>
                        <p>Jenis laporan tidak sah</p>
                    <?php endif; ?>
                </div>
                <a class="btn btn-stride-outline" href="<?= stride_escape($backUrl) ?>"><i class="bi bi-arrow-left"></i> Kembali</a>
            </header>

            <?php if (!$isValidType): ?>
                <section class="stride-card reports-table-card">
                    <div class="reports-empty"><i class="bi bi-exclamation-circle"></i><span>Laporan yang diminta tidak ditemui. Sila kembali ke halaman laporan.</span></div>
                </section>
            <?php elseif ($queryError): ?>
                <section class="stride-card reports-table-card">
                    <div class="reports-empty"><i class="bi bi-exclamation-triangle"></i><span>Data laporan tidak dapat dimuatkan. Pastikan jadual pangkalan data telah disediakan.</span></div>
                </section>
            <?php else: ?>
            <section class="stride-stat-grid reports-detail-summary" aria-label="Ringkasan butiran laporan">
                <article class="stride-stat-card">
                    <span class="stride-stat-icon stride-stat-icon-blue"><i class="bi bi-file-earmark-text"></i></span>
                    <div class="stride-stat-copy"><span>Jenis Laporan</span><strong><?= stride_escape($reportTitle) ?></strong></div>
                </article>
                <article class="stride-stat-card">
                    <span class="stride-stat-icon stride-stat-icon-green"><i class="bi bi-list-ol"></i></span>
                    <div class="stride-stat-copy"><span>Jumlah Rekod</span><strong><?= number_format($count) ?></strong></div>
                </article>
                <article class="stride-stat-card reports-detail-period">
                    <span class="stride-stat-icon stride-stat-icon-yellow"><i class="bi bi-calendar3"></i></span>
                    <div class="stride-stat-copy"><span>Tempoh Laporan</span><strong><?= stride_escape(stride_format_date($from)) ?> – <?= stride_escape(stride_format_date($to)) ?></strong></div>
                </article>
            </section>

            <section class="stride-card reports-table-card" aria-label="Rekod laporan">
                <div class="reports-table-heading">
                    <h2 class="reports-section-title"><i class="bi bi-file-earmark-text"></i> <?= stride_escape($reportTitle) ?></h2>
                </div>
                <div class="stride-table-container stride-table-wrap-flush">
                    <table class="stride-table stride-table-compact reports-detail-table">
                        <?php if ($type === 'staff'): ?>
                            <thead><tr><th>Bil.</th><th>No. Pekerja</th><th>Nama</th><th>Jawatan</th><th>Gred</th></tr></thead>
                        <?php elseif ($type === 'retirement'): ?>
                            <thead><tr><th>Bil.</th><th>No. Jabatan</th><th>Nama</th><th>Jawatan</th><th>Tarikh Bersara</th><th>Status</th></tr></thead>
                        <?php else: ?>
                            <thead><tr><th>Bil.</th><th>Jawatan</th><th>Tarikh Kuat Kuasa</th><th>Perjawatan</th><th>Isi</th><th>Kosong</th></tr></thead>
                        <?php endif; ?>
                        <tbody>
                            <?php if (!$rows): ?>
                                <tr><td class="reports-empty-cell" colspan="<?= $type === 'retirement' || $type === 'vacancy' ? '6' : '5' ?>">Tiada rekod untuk laporan ini.</td></tr>
                            <?php else: ?>
                                <?php foreach ($rows as $index => $row): ?>
                                    <?php if ($type === 'staff'): ?>
                                        <tr>
                                            <td><?= $index + 1 ?></td>
                                            <td><?= stride_escape($row['staff_code'] ?: $row['no_jabatan'] ?: '—') ?></td>
                                            <td><?= stride_escape($row['full_name']) ?></td>
                                            <td><?= stride_escape($row['jawatan'] ?: 'Tidak dinyatakan') ?></td>
                                            <td><?= stride_escape($row['gred_code'] ?: '—') ?></td>
                                        </tr>
                                    <?php elseif ($type === 'retirement'): ?>
                                        <tr>
                                            <td><?= $index + 1 ?></td>
                                            <td><?= stride_escape($row['no_jabatan'] ?: '—') ?></td>
                                            <td><?= stride_escape($row['full_name']) ?></td>
                                            <td><?= stride_escape($row['jawatan'] ?: '—') ?></td>
                                            <td><?= stride_escape(stride_format_date($row['retirement_date'])) ?></td>
                                            <td><?= stride_escape($row['status_pemantauan']) ?></td>
                                        </tr>
                                    <?php else: ?>
                                        <tr>
                                            <td><?= $index + 1 ?></td>
                                            <td><?= stride_escape($row['position_name']) ?></td>
                                            <td><?= stride_escape(stride_format_date($row['effective_date'])) ?></td>
                                            <td><?= number_format((int) $row['approved_count']) ?></td>
                                            <td><?= number_format((int) $row['filled_count']) ?></td>
                                            <td><?= number_format((int) $row['vacant_count']) ?></td>
                                        </tr>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <footer class="reports-table-footer">Menunjukkan <?= number_format($count) ?> rekod</footer>
            </section>
            <?php endif; ?>
        </main>
    </div>
</div>
<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>
