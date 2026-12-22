<?php

// ========================================
// MODUL LAPORAN & STATISTIK
// ========================================

require_once dirname(__DIR__, 2) . '/auth/auth_check.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/config/database.php';

$pageTitle = 'Laporan';
$currentPage = 'reports';
$breadcrumbs = [['label' => 'Laporan']];
$pageCSS = ['reports.css'];
$pageJS = ['reports.js'];

// ========================================
// 1. TETAPAN & PENGESAHAN PENAPIS
// ========================================
$today = new DateTimeImmutable('today');
$defaultFrom = $today->format('Y-01-01');
$defaultTo = $today->format('Y-12-31');
$filters = [
    'search' => trim((string) ($_GET['search'] ?? '')),
    'type' => (string) ($_GET['type'] ?? 'all'),
    'from' => (string) ($_GET['from'] ?? $defaultFrom),
    'to' => (string) ($_GET['to'] ?? $defaultTo)
];

// Pastikan tarikh mula dan tarikh akhir mengikut format YYYY-MM-DD yang sah
if (!stride_is_valid_date($filters['from'])) {
    $filters['from'] = $defaultFrom;
}
if (!stride_is_valid_date($filters['to'])) {
    $filters['to'] = $defaultTo;
}
if ($filters['from'] > $filters['to']) {
    $filters['from'] = $filters['to'];
}

$filteredStaffTotal = 0;
$vacantTotal = 0;
$filledTotal = 0;
$approvedTotal = 0;
$retirementInPeriod = 0;
$promotionInPeriod = 0;
$promotionAvailable = false;
$reportRows = [];
$reportLabel = '';
$reportLabels = [];
$reportTypeOptions = [];
$reportTypeGroups = [];
$reportLabelsByAnalysis = [];
$tableReady = true;

try {
    $reportTypeOptions = $pdo->query(
        'SELECT filter_key, filter_label, option_group, analysis_key
         FROM report_filter_options
         WHERE status_aktif = 1
         ORDER BY sort_order, filter_label'
    )->fetchAll(PDO::FETCH_ASSOC);
    $validReportFilters = array_column($reportTypeOptions, 'filter_key');
    if (!in_array($filters['type'], $validReportFilters, true)) {
        $filters['type'] = 'all';
    }

    $reportLabels = [];
    foreach ($reportTypeOptions as $option) {
        $reportLabels[$option['filter_key']] = $option['filter_label'];
        if (!empty($option['analysis_key'])) {
            $reportLabelsByAnalysis[$option['analysis_key']] = $option['filter_label'];
        }
    }
    $reportTypeGroups = [];
    foreach ($reportTypeOptions as $option) {
        if ($option['filter_key'] === 'all' || empty($option['analysis_key'])) {
            continue;
        }
        $groupLabel = $option['option_group'] ?? '';
        $reportTypeGroups[$groupLabel][] = $option;
    }

    // ========================================
    // 2. KIRAAN KAD RINGKASAN
    // ========================================
    $filteredStaffTotal = (int) $pdo->query('SELECT COUNT(*) FROM staff WHERE is_active = 1')->fetchColumn();

    $vacancySummary = $pdo->query(
        "SELECT
            COALESCE(SUM(establishment.approved_count), 0) AS approved_total,
            COALESCE(SUM(establishment.filled_count), 0) AS filled_total,
            COALESCE(SUM(GREATEST(establishment.approved_count - establishment.filled_count, 0)), 0) AS vacant_total
         FROM position_establishments AS establishment
         INNER JOIN positions AS position ON position.position_id = establishment.position_id
         WHERE position.status_aktif = 1 AND establishment.status = 'Aktif'"
    )->fetch(PDO::FETCH_ASSOC);
    $approvedTotal = (int) ($vacancySummary['approved_total'] ?? 0);
    $filledTotal = (int) ($vacancySummary['filled_total'] ?? 0);
    $vacantTotal = (int) ($vacancySummary['vacant_total'] ?? 0);

    // Keutamaan kepada tarikh bersara, dengan data kontrak dan umur sebagai sandaran lama.
    $retirementDateSql = "COALESCE(
        retirement.tarikh_bersara,
        retirement.tarikh_bersara_kontrak,
        CASE WHEN staff.tarikh_lahir IS NOT NULL AND retirement.umur_bersara IS NOT NULL
             THEN DATE_ADD(staff.tarikh_lahir, INTERVAL retirement.umur_bersara YEAR)
             ELSE NULL END
    )";
    $retirementCountStatement = $pdo->prepare(
        "SELECT COUNT(*) FROM staff_retirement AS retirement
         INNER JOIN staff ON staff.staff_id = retirement.staff_id
         WHERE $retirementDateSql BETWEEN :retirement_from AND :retirement_to"
    );
    $retirementCountStatement->execute([
        'retirement_from' => $filters['from'],
        'retirement_to' => $filters['to']
    ]);
    $retirementInPeriod = (int) $retirementCountStatement->fetchColumn();

    $promotionDateSql = "COALESCE(
        promotion.effective_date,
        promotion.approval_date,
        promotion.review_date,
        DATE(promotion.created_at)
    )";
    try {
        $promotionCountStatement = $pdo->prepare(
            "SELECT COUNT(*) FROM staff_promotion_history AS promotion
             INNER JOIN staff ON staff.staff_id = promotion.staff_id
             WHERE promotion.is_archived = 0
               AND $promotionDateSql BETWEEN :promotion_from AND :promotion_to"
        );
        $promotionCountStatement->execute([
            'promotion_from' => $filters['from'],
            'promotion_to' => $filters['to']
        ]);
        $promotionInPeriod = (int) $promotionCountStatement->fetchColumn();
        $promotionAvailable = true;
    } catch (PDOException $promotionException) {
        $promotionAvailable = false;
    }

    // ========================================
    // 3. RINGKASAN SETIAP ANALISIS
    // ========================================
    $reportCatalog = [
        ['analysis' => 'staff_job', 'type' => 'staff', 'jumlah' => $filteredStaffTotal, 'denominator' => $filteredStaffTotal, 'available' => true],
        ['analysis' => 'staff_department', 'type' => 'staff', 'jumlah' => $filteredStaffTotal, 'denominator' => $filteredStaffTotal, 'available' => true],
        ['analysis' => 'staff_grade', 'type' => 'staff', 'jumlah' => $filteredStaffTotal, 'denominator' => $filteredStaffTotal, 'available' => true],
        ['analysis' => 'retirement_year', 'type' => 'retirement', 'jumlah' => $retirementInPeriod, 'denominator' => $filteredStaffTotal, 'available' => true],
        ['analysis' => 'staff_location', 'type' => 'staff', 'jumlah' => $filteredStaffTotal, 'denominator' => $filteredStaffTotal, 'available' => true],
        ['analysis' => 'vacancy_filling', 'type' => 'vacancy', 'jumlah' => $filledTotal, 'denominator' => $approvedTotal, 'available' => true],
        ['analysis' => 'vacancy_grade', 'type' => 'vacancy', 'jumlah' => $vacantTotal, 'denominator' => $approvedTotal, 'available' => true],
        ['analysis' => 'vacancy_department', 'type' => 'vacancy', 'jumlah' => $vacantTotal, 'denominator' => $approvedTotal, 'available' => true],
        ['analysis' => 'employment_category', 'type' => 'staff', 'jumlah' => $filteredStaffTotal, 'denominator' => $filteredStaffTotal, 'available' => true],
        ['analysis' => 'promotion', 'type' => 'promotion', 'jumlah' => $promotionAvailable ? $promotionInPeriod : null, 'denominator' => $promotionAvailable ? $filteredStaffTotal : null, 'available' => $promotionAvailable]
    ];

    foreach ($reportCatalog as &$report) {
        $report['report_name'] = $reportLabelsByAnalysis[$report['analysis']] ?? $report['analysis'];
    }
    unset($report);
    $reportLabel = $reportLabels[$filters['type']] ?? $filters['type'];

    foreach ($reportCatalog as $report) {
        if (
            $filters['type'] === 'all'
            || $report['type'] === $filters['type']
            || $report['analysis'] === $filters['type']
        ) {
            if (
                $filters['search'] !== ''
                && stripos($report['report_name'], $filters['search']) === false
            ) {
                continue;
            }
            $report['peratus'] = $report['available'] && (int) $report['denominator'] > 0
                ? ((int) $report['jumlah'] / (int) $report['denominator']) * 100
                : ($report['available'] ? 0 : null);
            $reportRows[] = $report;
        }
    }
} catch (PDOException $exception) {
    $tableReady = false;
    error_log('Reports module error: ' . $exception->getMessage());
}

$hasActiveFilters = $filters['search'] !== ''
    || $filters['type'] !== 'all'
    || $filters['from'] !== $defaultFrom
    || $filters['to'] !== $defaultTo;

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
                    <div class="stride-stat-copy"><span>Kenaikan Pangkat</span><strong><?= $promotionAvailable ? number_format($promotionInPeriod) : '—' ?></strong></div>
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

            <section class="stride-card stride-panel reports-panel" aria-label="Senarai laporan">
                <div class="reports-toolbar">
                    <form method="get" class="reports-filters">
                        <label class="stride-search-box reports-search">
                            <span class="visually-hidden">Cari laporan</span>
                            <i class="bi bi-search" aria-hidden="true"></i>
                            <input type="search" name="search" value="<?= stride_escape($filters['search']) ?>" placeholder="Cari nama laporan...">
                        </label>

                        <select class="form-select stride-form-control reports-filter-select reports-filter-control" id="reportType" name="type" aria-label="Jenis laporan">
                            <option value="all" <?= $filters['type'] === 'all' ? 'selected' : '' ?>><?= stride_escape($reportLabels['all'] ?? 'Semua Analisis') ?></option>
                            <?php foreach ($reportTypeGroups as $groupLabel => $options): ?>
                                <?php if ($groupLabel !== ''): ?>
                                    <optgroup label="<?= stride_escape($groupLabel) ?>">
                                <?php endif; ?>
                                <?php foreach ($options as $option): ?>
                                    <option value="<?= stride_escape($option['filter_key']) ?>" <?= $filters['type'] === $option['filter_key'] ? 'selected' : '' ?>><?= stride_escape($option['filter_label']) ?></option>
                                <?php endforeach; ?>
                                <?php if ($groupLabel !== ''): ?>
                                    </optgroup>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>

                        <div class="reports-date-range" aria-label="Tempoh laporan">
                            <input class="form-control stride-form-control reports-filter-control" type="date" id="reportFrom" name="from" value="<?= stride_escape($filters['from']) ?>" aria-label="Tarikh mula">
                            <span aria-hidden="true">–</span>
                            <input class="form-control stride-form-control reports-filter-control" type="date" id="reportTo" name="to" value="<?= stride_escape($filters['to']) ?>" aria-label="Tarikh akhir">
                        </div>

                        <?php if ($hasActiveFilters): ?>
                            <a class="reports-reset" href="index.php">Set semula</a>
                        <?php endif; ?>
                    </form>
                </div>
                <?php if (!$tableReady): ?>
                    <div class="reports-empty"><i class="bi bi-exclamation-triangle"></i><span>Jadual pangkalan data laporan belum tersedia sepenuhnya. Pastikan semua migrasi SQL telah dijalankan.</span></div>
                <?php else: ?>
                    <div class="stride-table-container stride-table-wrap-flush">
                        <table class="stride-table stride-table-compact reports-table">
                            <thead><tr><th>Bil.</th><th>Nama Laporan</th><th>Jumlah</th><th>Peratus (%)</th><th>Tindakan</th></tr></thead>
                            <tbody>
                                <?php if ($reportRows): ?>
                                    <?php foreach ($reportRows as $index => $row): ?>
                                        <?php
                                        $detailType = $row['type'];
                                        $detailUrl = 'view.php?' . http_build_query([
                                            'type' => $detailType,
                                            'analysis' => $row['analysis'],
                                            'group' => $row['report_name'],
                                            'return_type' => $filters['type'],
                                            'from' => $filters['from'],
                                            'to' => $filters['to']
                                        ]);
                                        ?>
                                        <tr>
                                            <td><?= $index + 1 ?></td>
                                            <td><?= stride_escape($row['report_name']) ?></td>
                                            <td><?= $row['available'] ? number_format((int) $row['jumlah']) : '—' ?></td>
                                            <td><?= $row['available'] ? number_format((float) $row['peratus'], 1) . '%' : '—' ?></td>
                                            <td>
                                                <?php if ($row['available']): ?>
                                                    <div class="stride-table-actions reports-row-actions">
                                                        <a
                                                            class="stride-table-action stride-table-action-view"
                                                            href="<?= stride_escape($detailUrl) ?>"
                                                            title="Lihat laporan"
                                                            aria-label="Lihat laporan <?= stride_escape($row['report_name']) ?>">
                                                            <i class="bi bi-eye"></i>
                                                        </a>
                                                    </div>
                                                <?php else: ?>
                                                    <span class="reports-unavailable-label">Data belum tersedia</span>
                                                <?php endif; ?>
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
