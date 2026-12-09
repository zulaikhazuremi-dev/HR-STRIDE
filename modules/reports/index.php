<?php

// ========================================
// MODUL LAPORAN & STATISTIK
// ========================================

session_start();

require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/config/database.php';

$pageTitle = 'Laporan';
$currentPage = 'reports';
$breadcrumbs = [['label' => 'Laporan']];
$pageCSS = ['reports.css'];
$pageJS = [];

// ========================================
// 1. TETAPAN & PENGESAHAN PENAPIS
// ========================================
$today = new DateTimeImmutable('today');
$filters = [
    'type' => (string) ($_GET['type'] ?? 'all'),
    'from' => (string) ($_GET['from'] ?? $today->format('Y-01-01')),
    'to' => (string) ($_GET['to'] ?? $today->format('Y-12-31')),
    'position' => trim((string) ($_GET['position'] ?? ''))
];

$reportTypes = ['all', 'staff', 'retirement', 'vacancy', 'promotion'];
if (!in_array($filters['type'], $reportTypes, true)) {
    $filters['type'] = 'all';
}

// Pastikan tarikh mula dan tarikh akhir mengikut format YYYY-MM-DD yang sah
if (!stride_is_valid_date($filters['from'])) {
    $filters['from'] = $today->format('Y-01-01');
}
if (!stride_is_valid_date($filters['to'])) {
    $filters['to'] = $today->format('Y-12-31');
}
if ($filters['from'] > $filters['to']) {
    $filters['from'] = $filters['to'];
}

$positionOptions = [];
$filteredStaffTotal = 0;
$vacantTotal = 0;
$retirementInPeriod = 0;
$reportRows = [];
$reportLabel = '';
$tableReady = true;

try {
    // Ambil senarai jawatan daripada jadual staff dan positions untuk dropdown penapis
    $positionOptions = $pdo->query(
        "SELECT DISTINCT position_name FROM (
            SELECT jawatan AS position_name FROM staff WHERE jawatan IS NOT NULL AND jawatan <> ''
            UNION
            SELECT position_name FROM positions WHERE status_aktif = 1
        ) AS report_positions ORDER BY position_name"
    )->fetchAll(PDO::FETCH_COLUMN);

    if ($filters['position'] !== '' && !in_array($filters['position'], $positionOptions, true)) {
        $filters['position'] = '';
    }

    $positionFilter = $filters['position'];

    // ========================================
    // 2. KIRAAN KAD RINGKASAN
    // ========================================
    $staffParameters = [];
    $staffPositionSql = '';
    if ($positionFilter !== '') {
        $staffPositionSql = ' AND jawatan = :staff_position';
        $staffParameters['staff_position'] = $positionFilter;
    }

    $staffCountStatement = $pdo->prepare('SELECT COUNT(*) FROM staff WHERE is_active = 1' . $staffPositionSql);
    $staffCountStatement->execute($staffParameters);
    $filteredStaffTotal = (int) $staffCountStatement->fetchColumn();

    $vacancySql = "SELECT COALESCE(SUM(GREATEST(establishment.approved_count - establishment.filled_count, 0)), 0)
        FROM position_establishments AS establishment
        INNER JOIN positions AS position ON position.position_id = establishment.position_id
        WHERE position.status_aktif = 1 AND establishment.status = 'Aktif'";
    $vacancyParameters = [];
    if ($positionFilter !== '') {
        $vacancySql .= ' AND position.position_name = :vacancy_position';
        $vacancyParameters['vacancy_position'] = $positionFilter;
    }
    $vacantTotalStatement = $pdo->prepare($vacancySql);
    $vacantTotalStatement->execute($vacancyParameters);
    $vacantTotal = (int) $vacantTotalStatement->fetchColumn();

    // Tarikh bersara menggunakan tarikh kontrak jika ada; jika tidak, tarikh lahir + umur bersara
    $retirementDateSql = "COALESCE(
        retirement.tarikh_bersara_kontrak,
        CASE WHEN staff.tarikh_lahir IS NOT NULL AND retirement.umur_bersara IS NOT NULL
             THEN DATE_ADD(staff.tarikh_lahir, INTERVAL retirement.umur_bersara YEAR)
             ELSE NULL END
    )";
    $retirementWhere = " WHERE $retirementDateSql BETWEEN :retirement_from AND :retirement_to";
    $retirementParameters = [
        'retirement_from' => $filters['from'],
        'retirement_to' => $filters['to']
    ];
    if ($positionFilter !== '') {
        $retirementWhere .= ' AND staff.jawatan = :retirement_position';
        $retirementParameters['retirement_position'] = $positionFilter;
    }
    $retirementCountStatement = $pdo->prepare(
        "SELECT COUNT(*) FROM staff_retirement AS retirement
         INNER JOIN staff ON staff.staff_id = retirement.staff_id" . $retirementWhere
    );
    $retirementCountStatement->execute($retirementParameters);
    $retirementInPeriod = (int) $retirementCountStatement->fetchColumn();

    // ========================================
    // 3. DATA JADUAL MENGIKUT JENIS LAPORAN
    // ========================================
    if ($filters['type'] === 'all' || $filters['type'] === 'staff') {
        $reportLabel = 'Pekerja Mengikut Jawatan';
        $statement = $pdo->prepare(
            'SELECT COALESCE(NULLIF(jawatan, \'\'), \'Tidak dinyatakan\') AS report_name,
                    COUNT(*) AS jumlah
             FROM staff
             WHERE is_active = 1' . $staffPositionSql . '
             GROUP BY report_name
             ORDER BY report_name'
        );
        $statement->execute($staffParameters);
        $reportRows = $statement->fetchAll(PDO::FETCH_ASSOC);
    } elseif ($filters['type'] === 'retirement') {
        $reportLabel = 'Persaraan Dalam Tempoh Dipilih';
        $statement = $pdo->prepare(
            "SELECT COALESCE(NULLIF(retirement.status_pemantauan, ''), 'Tidak dinyatakan') AS report_name,
                    COUNT(*) AS jumlah
             FROM staff_retirement AS retirement
             INNER JOIN staff ON staff.staff_id = retirement.staff_id" . $retirementWhere . '
             GROUP BY report_name
             ORDER BY report_name'
        );
        $statement->execute($retirementParameters);
        $reportRows = $statement->fetchAll(PDO::FETCH_ASSOC);
    } elseif ($filters['type'] === 'vacancy') {
        $reportLabel = 'Kekosongan Mengikut Jawatan';
        $where = " WHERE position.status_aktif = 1 AND establishment.status = 'Aktif'";
        $parameters = [];
        if ($positionFilter !== '') {
            $where .= ' AND position.position_name = :position_name';
            $parameters['position_name'] = $positionFilter;
        }
        $statement = $pdo->prepare(
            'SELECT position.position_name AS report_name,
                    SUM(GREATEST(establishment.approved_count - establishment.filled_count, 0)) AS jumlah
             FROM positions AS position
             INNER JOIN position_establishments AS establishment
                ON establishment.position_id = position.position_id' . $where . '
             GROUP BY position.position_id, position.position_name
             ORDER BY position.position_name'
        );
        $statement->execute($parameters);
        $reportRows = $statement->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $reportLabel = 'Kenaikan Pangkat';
    }
} catch (PDOException $exception) {
    $tableReady = false;
    error_log('Reports module error: ' . $exception->getMessage());
}

// Kira jumlah keseluruhan dan peratusan bagi setiap baris laporan
$totalReportRows = 0;
foreach ($reportRows as $reportRow) {
    $totalReportRows += (int) $reportRow['jumlah'];
}

foreach ($reportRows as $index => $reportRow) {
    $reportRows[$index]['peratus'] = $totalReportRows > 0
        ? ((int) $reportRow['jumlah'] / $totalReportRows) * 100
        : 0;
}

// ========================================
// 4. EKSPORT CSV (JIKA DIMINTA)
// ========================================
if (isset($_GET['export']) && $_GET['export'] === 'csv' && $filters['type'] !== 'promotion') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="laporan-hr-stride.csv"');
    $output = fopen('php://output', 'w');
    // Tambah BOM UTF-8 supaya Excel memaparkan aksara dengan betul
    fwrite($output, "\xEF\xBB\xBF");
    fputcsv($output, ['Bil.', 'Nama Laporan', 'Jumlah', 'Peratus (%)']);
    foreach ($reportRows as $index => $row) {
        fputcsv($output, [$index + 1, $row['report_name'], (int) $row['jumlah'], number_format($row['peratus'], 1)]);
    }
    fclose($output);
    exit;
}

$queryFilters = $filters;
$queryFilters['export'] = 'csv';
$exportUrl = '?' . http_build_query($queryFilters);

require_once dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="app-container reports-page">
    <?php require dirname(__DIR__, 2) . '/includes/sidebar.php'; ?>
    <div class="main-area">
        <?php require dirname(__DIR__, 2) . '/includes/navbar.php'; ?>
        <main class="page-content stride-module-content reports-content">
            <?php require dirname(__DIR__, 2) . '/includes/breadcrumbs.php'; ?>

            <header class="page-header stride-module-heading">
                <div>
                    <h1>LAPORAN</h1>
                    <p>Lihat statistik dan muat turun laporan sistem</p>
                </div>
            </header>

            <section class="stride-stat-grid stride-stat-grid-four reports-stat-grid" aria-label="Ringkasan laporan">
                <article class="stride-stat-card">
                    <span class="stride-stat-icon stride-stat-icon-blue"><i class="bi bi-people"></i></span>
                    <div class="stride-stat-copy"><span>Jumlah Pekerja</span><strong><?= number_format($filteredStaffTotal) ?></strong></div>
                </article>
                <article class="stride-stat-card">
                    <span class="stride-stat-icon stride-stat-icon-green"><i class="bi bi-graph-up-arrow"></i></span>
                    <div class="stride-stat-copy"><span>Kenaikan Pangkat</span><strong title="Tiada jadual kenaikan pangkat dalam pangkalan data">—</strong></div>
                </article>
                <article class="stride-stat-card">
                    <span class="stride-stat-icon stride-stat-icon-pink"><i class="bi bi-briefcase"></i></span>
                    <div class="stride-stat-copy"><span>Jawatan Kosong</span><strong><?= number_format($vacantTotal) ?></strong></div>
                </article>
                <article class="stride-stat-card">
                    <span class="stride-stat-icon stride-stat-icon-yellow"><i class="bi bi-calendar3"></i></span>
                    <div class="stride-stat-copy"><span>Persaraan Dalam Tempoh</span><strong><?= number_format($retirementInPeriod) ?></strong></div>
                </article>
            </section>

            <section class="stride-card reports-filter-card" aria-label="Penapis laporan">
                <h2 class="reports-section-title"><i class="bi bi-funnel-fill"></i> Penapis Laporan</h2>
                <form method="get" class="reports-filters">
                    <div class="reports-filter-field">
                        <label for="reportType">Jenis Laporan</label>
                        <select class="form-select stride-form-control" id="reportType" name="type">
                            <option value="all" <?= $filters['type'] === 'all' ? 'selected' : '' ?>>Semua</option>
                            <option value="staff" <?= $filters['type'] === 'staff' ? 'selected' : '' ?>>Pekerja</option>
                            <option value="promotion" <?= $filters['type'] === 'promotion' ? 'selected' : '' ?>>Kenaikan Pangkat</option>
                            <option value="retirement" <?= $filters['type'] === 'retirement' ? 'selected' : '' ?>>Persaraan</option>
                            <option value="vacancy" <?= $filters['type'] === 'vacancy' ? 'selected' : '' ?>>Jawatan Kosong</option>
                        </select>
                    </div>
                    <div class="reports-filter-field reports-date-range">
                        <label for="reportFrom">Tempoh</label>
                        <div>
                            <input class="form-control stride-form-control" type="date" id="reportFrom" name="from" value="<?= stride_escape($filters['from']) ?>">
                            <span aria-hidden="true">–</span>
                            <input class="form-control stride-form-control" type="date" id="reportTo" name="to" value="<?= stride_escape($filters['to']) ?>">
                        </div>
                    </div>
                    <div class="reports-filter-field">
                        <label for="reportPosition">Jawatan</label>
                        <select class="form-select stride-form-control" id="reportPosition" name="position">
                            <option value="">Semua Jawatan</option>
                            <?php foreach ($positionOptions as $position): ?>
                                <option value="<?= stride_escape($position) ?>" <?= $filters['position'] === $position ? 'selected' : '' ?>><?= stride_escape($position) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="reports-filter-actions">
                        <button class="btn btn-stride" type="submit"><i class="bi bi-search"></i> Cari</button>
                        <a class="btn btn-stride-outline" href="index.php"><i class="bi bi-arrow-counterclockwise"></i> Set Semula</a>
                    </div>
                </form>
            </section>

            <section class="stride-card reports-table-card" aria-label="Senarai laporan">
                <div class="reports-table-heading">
                    <h2 class="reports-section-title"><i class="bi bi-file-earmark-bar-graph-fill"></i> <?= stride_escape($filters['type'] === 'all' ? 'Laporan Pekerja' : 'Laporan ' . $reportLabel) ?></h2>
                    <?php if ($filters['type'] !== 'promotion' && $tableReady): ?>
                        <a class="btn btn-stride-outline reports-export" href="<?= stride_escape($exportUrl) ?>"><i class="bi bi-download"></i> Muat Turun CSV</a>
                    <?php endif; ?>
                </div>
                <?php if (!$tableReady): ?>
                    <div class="reports-empty"><i class="bi bi-exclamation-triangle"></i><span>Jadual pangkalan data laporan belum tersedia sepenuhnya. Pastikan semua migrasi SQL telah dijalankan.</span></div>
                <?php elseif ($filters['type'] === 'promotion'): ?>
                    <div class="reports-empty"><i class="bi bi-info-circle"></i><span>Data kenaikan pangkat belum boleh dilaporkan kerana pangkalan data belum mempunyai jadual rekod kenaikan pangkat.</span></div>
                <?php else: ?>
                    <div class="stride-table-container stride-table-wrap-flush">
                        <table class="stride-table stride-table-compact reports-table">
                            <thead><tr><th>Bil.</th><th>Nama Laporan</th><th>Jumlah</th><th>Peratus (%)</th><th>Tindakan</th></tr></thead>
                            <tbody>
                                <?php if ($reportRows): ?>
                                    <?php foreach ($reportRows as $index => $row): ?>
                                        <?php
                                        $detailType = $filters['type'] === 'all' ? 'staff' : $filters['type'];
                                        $detailUrl = 'view.php?' . http_build_query([
                                            'type' => $detailType,
                                            'group' => $row['report_name'],
                                            'from' => $filters['from'],
                                            'to' => $filters['to'],
                                            'position' => $filters['position']
                                        ]);
                                        ?>
                                        <tr>
                                            <td><?= $index + 1 ?></td>
                                            <td><?= stride_escape($row['report_name']) ?></td>
                                            <td><?= number_format((int) $row['jumlah']) ?></td>
                                            <td><?= number_format((float) $row['peratus'], 1) ?>%</td>
                                            <td>
                                                <div class="stride-table-actions reports-row-actions">
                                                    <a
                                                        class="stride-table-action stride-table-action-view"
                                                        href="<?= stride_escape($detailUrl) ?>"
                                                        title="Lihat laporan"
                                                        aria-label="Lihat laporan <?= stride_escape($row['report_name']) ?>">
                                                        <i class="bi bi-eye"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td class="reports-empty-cell" colspan="5">Tiada rekod untuk penapis yang dipilih.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
                <footer class="reports-table-footer">Menunjukkan <?= count($reportRows) ?> daripada <?= number_format(count($reportRows)) ?> rekod</footer>
            </section>
        </main>
    </div>
</div>
<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>
