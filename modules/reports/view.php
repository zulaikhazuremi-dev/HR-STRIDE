<?php

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Chart\Chart;
use PhpOffice\PhpSpreadsheet\Chart\DataSeries;
use PhpOffice\PhpSpreadsheet\Chart\DataSeriesValues;
use PhpOffice\PhpSpreadsheet\Chart\Layout;
use PhpOffice\PhpSpreadsheet\Chart\Legend;
use PhpOffice\PhpSpreadsheet\Chart\PlotArea;
use PhpOffice\PhpSpreadsheet\Chart\Title;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

// ========================================
// MODUL LAPORAN (BUTIRAN REKOD)
// ========================================

require_once dirname(__DIR__, 2) . '/auth/auth_check.php';

if (($_GET['export'] ?? '') === 'xlsx') {
    ob_start();
}

require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/config/database.php';

// ========================================
// 1. TETAPAN & PENGESAHAN PARAMETER
// ========================================
$type = (string) ($_GET['type'] ?? '');
$analysis = (string) ($_GET['analysis'] ?? '');
$group = trim((string) ($_GET['group'] ?? ''));
$returnType = trim((string) ($_GET['return_type'] ?? ''));
$today = new DateTimeImmutable('today');
$from = (string) ($_GET['from'] ?? $today->format('Y-01-01'));
$to = (string) ($_GET['to'] ?? $today->format('Y-12-31'));
$positionFilter = trim((string) ($_GET['position'] ?? ''));

$allowedTypes = ['staff', 'retirement', 'vacancy', 'promotion'];
$isValidType = in_array($type, $allowedTypes, true);
$analysesByType = [
    'staff' => ['staff_job', 'staff_department', 'staff_grade', 'staff_location', 'employment_category'],
    'retirement' => ['retirement_year'],
    'vacancy' => ['vacancy_filling', 'vacancy_grade', 'vacancy_department'],
    'promotion' => ['promotion']
];
$defaultAnalysis = [
    'staff' => 'staff_department',
    'retirement' => 'retirement_year',
    'vacancy' => 'vacancy_filling',
    'promotion' => 'promotion'
];
if ($isValidType && $analysis === '') {
    $analysis = $defaultAnalysis[$type];
}
if (!$isValidType || !in_array($analysis, $analysesByType[$type] ?? [], true)) {
    $isValidType = false;
}
if ($returnType === '') {
    $returnType = $isValidType ? $type : 'all';
}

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
$staffSummary = ['total' => 0, 'gender_recorded' => 0, 'gender_missing' => 0];
$promotionSummary = ['total' => 0, 'approved' => 0, 'in_progress' => 0];
$departmentCount = 0;
$staffPopulationTotal = 0;

if (!$isValidType) {
    http_response_code(404);
} else {
    try {
        if ($type === 'staff') {
            $staffAnalysisOptions = [
                'staff_job' => [
                    'title' => 'Pekerja Mengikut Jawatan',
                    'label' => 'Jawatan',
                    'value' => "COALESCE(NULLIF(staff.jawatan, ''), 'Tidak Dinyatakan')",
                    'id' => 'NULL'
                ],
                'staff_department' => [
                    'title' => 'Pekerja Mengikut Jabatan',
                    'label' => 'Jabatan',
                    'value' => "COALESCE(NULLIF(department.nama_bahagian, ''), 'Belum Ditempatkan')",
                    'id' => 'department.bahagian_id'
                ],
                'staff_grade' => [
                    'title' => 'Pekerja Mengikut Gred',
                    'label' => 'Gred',
                    'value' => "COALESCE(NULLIF(grade.gred_code, ''), 'Tiada Gred')",
                    'id' => 'grade.gred_id'
                ],
                'staff_location' => [
                    'title' => 'Pekerja Mengikut Lokasi Penempatan',
                    'label' => 'Lokasi Penempatan',
                    'value' => "COALESCE(NULLIF(location.nama_lokasi, ''), 'Belum Ditempatkan')",
                    'id' => 'location.lokasi_penempatan_id'
                ],
                'employment_category' => [
                    'title' => 'Kategori Perjawatan',
                    'label' => 'Kategori Perjawatan',
                    'value' => "COALESCE(NULLIF(emp_cat.nama_kategori, ''), 'Belum Ditetapkan')",
                    'id' => 'emp_cat.kategori_perjawatan_id'
                ]
            ];
            $dimension = $staffAnalysisOptions[$analysis];
            $reportTitle = $dimension['title'];
            $breakdownLabel = $dimension['label'];
            $staffWhere = ' WHERE staff.is_active = 1';
            $staffParameters = [];
            if ($positionFilter !== '') {
                $staffWhere .= ' AND staff.jawatan = :position';
                $staffParameters['position'] = $positionFilter;
            }

            $summaryStatement = $pdo->prepare(
                'SELECT COUNT(*) AS total,
                        SUM(CASE WHEN staff.jantina_id IS NOT NULL THEN 1 ELSE 0 END) AS gender_recorded,
                        SUM(CASE WHEN staff.jantina_id IS NULL THEN 1 ELSE 0 END) AS gender_missing
                 FROM staff' . $staffWhere
            );
            $summaryStatement->execute($staffParameters);
            $staffSummary = $summaryStatement->fetch(PDO::FETCH_ASSOC) ?: $staffSummary;

            $categoryJoinSql = $analysis === 'employment_category'
                ? ' LEFT JOIN kategori_perjawatan AS emp_cat ON emp_cat.kategori_perjawatan_id = staff.kategori_perjawatan_id'
                : '';

            $sql = 'SELECT ' . $dimension['id'] . ' AS dimension_id,
                           ' . $dimension['value'] . ' AS report_name,
                           COUNT(DISTINCT staff.staff_id) AS jumlah
                    FROM staff
                    LEFT JOIN gred AS grade ON grade.gred_id = staff.gred_id
                    LEFT JOIN staff_placement AS placement
                        ON placement.placement_id = (
                            SELECT latest_placement.placement_id
                            FROM staff_placement AS latest_placement
                            WHERE latest_placement.staff_id = staff.staff_id
                              AND (latest_placement.start_date IS NULL OR latest_placement.start_date <= :period_to)
                              AND (latest_placement.end_date IS NULL OR latest_placement.end_date >= :period_from)
                            ORDER BY latest_placement.start_date DESC, latest_placement.placement_id DESC
                            LIMIT 1
                        )
                    LEFT JOIN bahagian AS department
                        ON department.bahagian_id = placement.bahagian_id
                    LEFT JOIN lokasi_penempatan AS location
                        ON location.lokasi_penempatan_id = placement.lokasi_penempatan_id' . $categoryJoinSql . $staffWhere . '
                    GROUP BY dimension_id, report_name
                    ORDER BY report_name';
            $parameters = [
                'period_to' => $to,
                'period_from' => $from
            ] + $staffParameters;

            $statement = $pdo->prepare($sql);
            $statement->execute($parameters);
            $rows = $statement->fetchAll(PDO::FETCH_ASSOC);
            $departmentCount = count(array_filter($rows, static function ($row) {
                return $row['dimension_id'] !== null;
            }));

            $totalEmployees = max(0, (int) $staffSummary['total']);
            foreach ($rows as &$departmentRow) {
                $departmentRow['peratus'] = $totalEmployees > 0
                    ? ((int) $departmentRow['jumlah'] / $totalEmployees) * 100
                    : 0;
            }
            unset($departmentRow);
        } elseif ($type === 'retirement') {
            $reportTitle = 'Persaraan Mengikut Tahun';
            $populationSql = 'SELECT COUNT(*) FROM staff WHERE is_active = 1';
            $populationParameters = [];
            if ($positionFilter !== '') {
                $populationSql .= ' AND jawatan = :position';
                $populationParameters['position'] = $positionFilter;
            }
            $populationStatement = $pdo->prepare($populationSql);
            $populationStatement->execute($populationParameters);
            $staffPopulationTotal = (int) $populationStatement->fetchColumn();

            $retirementDateSql = "COALESCE(
                retirement.tarikh_bersara,
                retirement.tarikh_bersara_kontrak,
                CASE WHEN staff.tarikh_lahir IS NOT NULL AND retirement.umur_bersara IS NOT NULL
                     THEN DATE_ADD(staff.tarikh_lahir, INTERVAL retirement.umur_bersara YEAR)
                     ELSE NULL END
            )";
            $sql = "SELECT YEAR($retirementDateSql) AS report_name, COUNT(*) AS jumlah
                    FROM staff_retirement AS retirement
                    INNER JOIN staff ON staff.staff_id = retirement.staff_id
                    WHERE $retirementDateSql BETWEEN :date_from AND :date_to";
            $parameters = [
                'date_from' => $from,
                'date_to' => $to
            ];

            if ($positionFilter !== '') {
                $sql .= ' AND staff.jawatan = :position';
                $parameters['position'] = $positionFilter;
            }
            $sql .= ' GROUP BY YEAR(' . $retirementDateSql . ') ORDER BY report_name';

            $statement = $pdo->prepare($sql);
            $statement->execute($parameters);
            $rows = $statement->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as &$yearRow) {
                $yearRow['peratus'] = $staffPopulationTotal > 0
                    ? ((int) $yearRow['jumlah'] / $staffPopulationTotal) * 100
                    : 0;
            }
            unset($yearRow);
        } elseif ($type === 'promotion') {
            $reportTitle = 'Kenaikan Pangkat Mengikut Jenis';
            $breakdownLabel = 'Jenis Kenaikan Pangkat';
            $promotionDateSql = "COALESCE(
                promotion.effective_date,
                promotion.approval_date,
                promotion.review_date,
                DATE(promotion.created_at)
            )";
            $promotionWhere = " WHERE promotion.is_archived = 0 AND $promotionDateSql BETWEEN :date_from AND :date_to";
            $parameters = [
                'date_from' => $from,
                'date_to' => $to
            ];
            if ($positionFilter !== '') {
                $promotionWhere .= ' AND staff.jawatan = :position';
                $parameters['position'] = $positionFilter;
            }

            $summaryStatement = $pdo->prepare(
                "SELECT COUNT(*) AS total,
                        SUM(CASE WHEN promotion.proses_status = 'Diluluskan' THEN 1 ELSE 0 END) AS approved,
                        SUM(CASE WHEN promotion.proses_status IN ('Draf', 'Dalam Proses') THEN 1 ELSE 0 END) AS in_progress
                 FROM staff_promotion_history AS promotion
                 INNER JOIN staff ON staff.staff_id = promotion.staff_id" . $promotionWhere
            );
            $summaryStatement->execute($parameters);
            $promotionSummary = $summaryStatement->fetch(PDO::FETCH_ASSOC) ?: $promotionSummary;
            $promotionTotal = max(0, (int) ($promotionSummary['total'] ?? 0));

            $sql = "SELECT COALESCE(NULLIF(promotion.promotion_type, ''), 'Tidak Dinyatakan') AS report_name,
                           COUNT(*) AS jumlah
                    FROM staff_promotion_history AS promotion
                    INNER JOIN staff ON staff.staff_id = promotion.staff_id" . $promotionWhere . "
                    GROUP BY report_name
                    ORDER BY report_name";
            $statement = $pdo->prepare($sql);
            $statement->execute($parameters);
            $rows = $statement->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as &$promotionRow) {
                $promotionRow['peratus'] = $promotionTotal > 0
                    ? ((int) $promotionRow['jumlah'] / $promotionTotal) * 100
                    : 0;
            }
            unset($promotionRow);
        } else {
            $vacancyDimensions = [
                'vacancy_filling' => [
                    'title' => 'Pengisian Perjawatan',
                    'label' => 'Jawatan',
                    'select' => 'position.position_name AS report_name',
                    'join' => '',
                    'id' => 'position.position_id',
                    'group' => 'position.position_id, position.position_name'
                ],
                'vacancy_grade' => [
                    'title' => 'Kekosongan Mengikut Gred',
                    'label' => 'Gred',
                    'select' => "COALESCE(NULLIF(grade.gred_code, ''), 'Tiada Gred') AS report_name",
                    'join' => ' LEFT JOIN gred AS grade ON grade.gred_id = establishment.grade_id',
                    'id' => 'establishment.grade_id',
                    'group' => 'establishment.grade_id, grade.gred_code'
                ],
                'vacancy_department' => [
                    'title' => 'Kekosongan Mengikut Bahagian',
                    'label' => 'Bahagian',
                    'select' => "COALESCE(NULLIF(department.nama_bahagian, ''), 'Tiada Bahagian') AS report_name",
                    'join' => ' LEFT JOIN bahagian AS department ON department.bahagian_id = establishment.department_id',
                    'id' => 'establishment.department_id',
                    'group' => 'establishment.department_id, department.nama_bahagian'
                ]
            ];
            $dimension = $vacancyDimensions[$analysis];
            $reportTitle = $dimension['title'];
            $breakdownLabel = $dimension['label'];
            $sql = 'SELECT ' . $dimension['id'] . ' AS dimension_id,
                           ' . $dimension['select'] . ',
                           SUM(establishment.approved_count) AS approved_count,
                           SUM(establishment.filled_count) AS filled_count,
                           SUM(GREATEST(establishment.approved_count - establishment.filled_count, 0)) AS vacant_count
                    FROM position_establishments AS establishment
                    INNER JOIN positions AS position ON position.position_id = establishment.position_id' . $dimension['join'] . '
                    WHERE position.status_aktif = 1
                      AND establishment.status = \'Aktif\'';
            $parameters = [];
            if ($positionFilter !== '') {
                $sql .= ' AND position.position_name = :position';
                $parameters['position'] = $positionFilter;
            }
            $sql .= ' GROUP BY ' . $dimension['group'] . ' ORDER BY report_name';

            $statement = $pdo->prepare($sql);
            $statement->execute($parameters);
            $rows = $statement->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as &$vacancyRow) {
                $approved = (int) $vacancyRow['approved_count'];
                $countedPositions = $analysis === 'vacancy_filling'
                    ? (int) $vacancyRow['filled_count']
                    : (int) $vacancyRow['vacant_count'];
                $vacancyRow['jumlah'] = $countedPositions;
                $vacancyRow['peratus'] = $approved > 0
                    ? ($countedPositions / $approved) * 100
                    : 0;
            }
            unset($vacancyRow);
        }
    } catch (PDOException $exception) {
        $queryError = true;
        error_log('Report detail error: ' . $exception->getMessage());
    }
}

$count = count($rows);
$totalEmployees = max(0, (int) ($staffSummary['total'] ?? 0));

$chartRows = $rows;
if ($analysis === 'retirement_year') {
    usort($chartRows, static function ($left, $right) {
        return (int) $left['report_name'] <=> (int) $right['report_name'];
    });
} else {
    usort($chartRows, static function ($left, $right) {
        return (int) $right['jumlah'] <=> (int) $left['jumlah'];
    });
}
$chartTotal = array_sum(array_map(static function ($row) {
    return (int) $row['jumlah'];
}, $chartRows));

if ($isValidType && !$queryError && ($_GET['export'] ?? '') === 'xlsx') {
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Laporan');

    $isVacancyReport = $type === 'vacancy';
    $lastColumn = $isVacancyReport ? 'F' : 'D';
    $sheet->mergeCells('A1:' . $lastColumn . '1');
    $sheet->setCellValueExplicit('A1', $reportTitle, DataType::TYPE_STRING);
    $sheet->mergeCells('A2:' . $lastColumn . '2');
    $periodLabel = 'Tempoh: ' . stride_format_date($from) . ' hingga ' . stride_format_date($to);
    if ($positionFilter !== '') {
        $periodLabel .= ' | Jawatan: ' . $positionFilter;
    }
    $sheet->setCellValueExplicit('A2', $periodLabel, DataType::TYPE_STRING);

    if ($type === 'staff') {
        $headers = ['Bil.', $breakdownLabel, 'Jumlah Pekerja', 'Peratus (%)'];
    } elseif ($type === 'retirement') {
        $headers = ['Bil.', 'Tahun Persaraan', 'Jumlah Persaraan', 'Peratus Pekerja (%)'];
    } elseif ($type === 'promotion') {
        $headers = ['Bil.', $breakdownLabel, 'Jumlah Kenaikan Pangkat', 'Peratus (%)'];
    } else {
        $headers = ['Bil.', $breakdownLabel, 'Perjawatan', 'Isi', 'Kosong', $analysis === 'vacancy_filling' ? 'Kadar Pengisian (%)' : 'Kadar Kekosongan (%)'];
    }

    $sheet->fromArray($headers, null, 'A5');
    $rowNumber = 6;
    foreach ($chartRows as $index => $row) {
        $sheet->setCellValue('A' . $rowNumber, $index + 1);
        $sheet->setCellValueExplicit('B' . $rowNumber, (string) $row['report_name'], DataType::TYPE_STRING);

        if ($isVacancyReport) {
            $sheet->setCellValue('C' . $rowNumber, (int) $row['approved_count']);
            $sheet->setCellValue('D' . $rowNumber, (int) $row['filled_count']);
            $sheet->setCellValue('E' . $rowNumber, (int) $row['vacant_count']);
            $sheet->setCellValue('F' . $rowNumber, (float) $row['peratus'] / 100);
        } else {
            $sheet->setCellValue('C' . $rowNumber, (int) $row['jumlah']);
            $sheet->setCellValue('D' . $rowNumber, (float) $row['peratus'] / 100);
        }
        $rowNumber++;
    }
    $lastDataRow = max(5, $rowNumber - 1);

    $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16)->getColor()->setRGB('173B64');
    $sheet->getStyle('A2')->getFont()->setItalic(true)->getColor()->setRGB('68778B');
    $sheet->getStyle('A5:' . $lastColumn . '5')->applyFromArray([
        'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '173B64']],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER]
    ]);
    $sheet->getRowDimension(5)->setRowHeight(24);
    $sheet->freezePane('A6');
    $sheet->setAutoFilter('A5:' . $lastColumn . $lastDataRow);

    foreach (range('A', $lastColumn) as $column) {
        $sheet->getColumnDimension($column)->setAutoSize(true);
    }
    if ($lastDataRow > 5) {
        $sheet->getStyle('A6:' . $lastColumn . $lastDataRow)
            ->getAlignment()
            ->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle('C6:C' . $lastDataRow)->getNumberFormat()->setFormatCode('#,##0');
        if ($isVacancyReport) {
            $sheet->getStyle('D6:E' . $lastDataRow)->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle('F6:F' . $lastDataRow)->getNumberFormat()->setFormatCode('0.0%');
        } else {
            $sheet->getStyle('D6:D' . $lastDataRow)->getNumberFormat()->setFormatCode('0.0%');
        }
    }

    if ($chartTotal > 0 && $lastDataRow > 5) {
        $chartValueColumn = $isVacancyReport
            ? ($analysis === 'vacancy_filling' ? 'D' : 'E')
            : 'C';
        $seriesLabels = [
            new DataSeriesValues(
                DataSeriesValues::DATASERIES_TYPE_STRING,
                "'Laporan'!$" . $chartValueColumn . '$5',
                null,
                1
            )
        ];
        $categories = [
            new DataSeriesValues(
                DataSeriesValues::DATASERIES_TYPE_STRING,
                '\'Laporan\'!$B$6:$B$' . $lastDataRow,
                null,
                $count
            )
        ];
        $values = [
            new DataSeriesValues(
                DataSeriesValues::DATASERIES_TYPE_NUMBER,
                "'Laporan'!$" . $chartValueColumn . '$6:$' . $chartValueColumn . '$' . $lastDataRow,
                null,
                $count
            )
        ];
        $palette = ['438EE8', '35AE86', 'F0A43A', 'A16BD0', 'E36D7D', '36AEB3'];
        $pointColors = [];
        foreach (array_keys($chartRows) as $index) {
            $pointColors[] = $palette[$index % count($palette)];
        }
        $values[0]->setFillColor($pointColors);
        $series = new DataSeries(DataSeries::TYPE_DOUGHNUTCHART, null, [0], $seriesLabels, $categories, $values);
        $layout = new Layout(['showVal' => true, 'showPercent' => true]);
        $chart = new Chart(
            'reportPieChart',
            new Title('Graf Pai ' . $breakdownLabel),
            new Legend(Legend::POSITION_RIGHT, null, false),
            new PlotArea($layout, [$series])
        );
        $chart->setTopLeftPosition('G4');
        $chart->setBottomRightPosition('O20');
        $sheet->addChart($chart);
    } else {
        $sheet->setCellValueExplicit('G4', 'Tiada data untuk dipaparkan dalam graf.', DataType::TYPE_STRING);
    }

    $sheet->getPageSetup()->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE);
    $sheet->getPageSetup()->setFitToWidth(1)->setFitToHeight(0);
    $sheet->getPageSetup()->setFitToPage(true);
    $spreadsheet->getProperties()
        ->setCreator('HR STRIDE')
        ->setTitle($reportTitle)
        ->setSubject('Laporan HR STRIDE');

    if (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="laporan-' . $analysis . '.xlsx"');
    header('Cache-Control: max-age=0');
    $writer = new Xlsx($spreadsheet);
    $writer->setIncludeCharts(true);
    $writer->save('php://output');
    exit;
}

if ($isValidType && !$queryError && ($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="laporan-' . $analysis . '.csv"');
    $output = fopen('php://output', 'w');
    fwrite($output, "\xEF\xBB\xBF");
    if ($type === 'staff') {
        fputcsv($output, ['Bil.', $breakdownLabel, 'Jumlah Pekerja', 'Peratus (%)']);
    } elseif ($type === 'retirement') {
        fputcsv($output, ['Bil.', 'Tahun Persaraan', 'Jumlah Persaraan', 'Peratus Pekerja (%)']);
    } elseif ($type === 'promotion') {
        fputcsv($output, ['Bil.', $breakdownLabel, 'Jumlah Kenaikan Pangkat', 'Peratus (%)']);
    } else {
        fputcsv($output, ['Bil.', $breakdownLabel, 'Perjawatan', 'Isi', 'Kosong', $analysis === 'vacancy_filling' ? 'Kadar Pengisian (%)' : 'Kadar Kekosongan (%)']);
    }

    foreach ($rows as $index => $row) {
        if ($type === 'vacancy') {
            fputcsv($output, [
                $index + 1,
                $row['report_name'],
                (int) $row['approved_count'],
                (int) $row['filled_count'],
                (int) $row['vacant_count'],
                number_format((float) $row['peratus'], 1, '.', '')
            ]);
        } else {
            fputcsv($output, [
                $index + 1,
                $row['report_name'],
                (int) $row['jumlah'],
                number_format((float) $row['peratus'], 1, '.', '')
            ]);
        }
    }
    fclose($output);
    exit;
}
$backUrl = 'index.php?' . http_build_query([
    'type' => $returnType,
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
                    <h1><?= $isValidType ? stride_escape(strtoupper($reportTitle)) : 'BUTIRAN LAPORAN' ?></h1>
                    <?php if ($isValidType): ?>
                        <p>Tempoh: <?= stride_escape(stride_format_date($from)) ?> hingga <?= stride_escape(stride_format_date($to)) ?><?= $positionFilter !== '' ? ' · ' . stride_escape($positionFilter) : '' ?><?= $type === 'staff' ? ' · Pekerja mengikut ' . stride_escape(strtolower($breakdownLabel)) : '' ?></p>
                    <?php else: ?>
                        <p>Jenis laporan tidak sah</p>
                    <?php endif; ?>
                </div>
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
                <section class="stride-stat-grid reports-detail-summary" aria-label="Ringkasan laporan">
                    <?php if ($type === 'staff'): ?>
                        <article class="stride-stat-card">
                            <span class="stride-stat-icon stride-stat-icon-blue"><i class="bi bi-people"></i></span>
                            <div class="stride-stat-copy"><span>Jumlah Pekerja</span><strong><?= number_format($totalEmployees) ?></strong></div>
                        </article>
                        <article class="stride-stat-card">
                            <span class="stride-stat-icon stride-stat-icon-green"><i class="bi bi-person-check"></i></span>
                            <div class="stride-stat-copy"><span>Jantina Direkod</span><strong><?= number_format((int) $staffSummary['gender_recorded']) ?></strong></div>
                        </article>
                        <article class="stride-stat-card">
                            <span class="stride-stat-icon stride-stat-icon-pink"><i class="bi bi-person"></i></span>
                            <div class="stride-stat-copy"><span>Jantina Belum Direkod</span><strong><?= number_format((int) $staffSummary['gender_missing']) ?></strong></div>
                        </article>
                        <article class="stride-stat-card">
                            <span class="stride-stat-icon stride-stat-icon-yellow"><i class="bi bi-diagram-3"></i></span>
                            <div class="stride-stat-copy"><span>Jumlah <?= stride_escape($breakdownLabel) ?></span><strong><?= number_format($analysis === 'staff_department' ? $departmentCount : count($rows)) ?></strong></div>
                        </article>
                    <?php elseif ($type === 'retirement'): ?>
                    <article class="stride-stat-card">
                        <span class="stride-stat-icon stride-stat-icon-blue"><i class="bi bi-calendar-event"></i></span>
                        <div class="stride-stat-copy"><span>Jumlah Persaraan</span><strong><?= number_format(array_sum(array_map(static function ($row) { return (int) $row['jumlah']; }, $rows))) ?></strong></div>
                    </article>
                    <article class="stride-stat-card">
                        <span class="stride-stat-icon stride-stat-icon-green"><i class="bi bi-list-ol"></i></span>
                        <div class="stride-stat-copy"><span>Tahun Direkod</span><strong><?= number_format(count($rows)) ?></strong></div>
                    </article>
                    <article class="stride-stat-card reports-detail-period">
                        <span class="stride-stat-icon stride-stat-icon-yellow"><i class="bi bi-calendar3"></i></span>
                        <div class="stride-stat-copy"><span>Tempoh Laporan</span><strong><?= stride_escape(stride_format_date($from)) ?> hingga <?= stride_escape(stride_format_date($to)) ?></strong></div>
                    </article>
                    <?php elseif ($type === 'promotion'): ?>
                        <article class="stride-stat-card">
                            <span class="stride-stat-icon stride-stat-icon-blue"><i class="bi bi-graph-up-arrow"></i></span>
                            <div class="stride-stat-copy"><span>Jumlah Kenaikan Pangkat</span><strong><?= number_format((int) $promotionSummary['total']) ?></strong></div>
                        </article>
                        <article class="stride-stat-card">
                            <span class="stride-stat-icon stride-stat-icon-green"><i class="bi bi-check2-circle"></i></span>
                            <div class="stride-stat-copy"><span>Diluluskan</span><strong><?= number_format((int) $promotionSummary['approved']) ?></strong></div>
                        </article>
                        <article class="stride-stat-card">
                            <span class="stride-stat-icon stride-stat-icon-pink"><i class="bi bi-hourglass-split"></i></span>
                            <div class="stride-stat-copy"><span>Dalam Proses / Draf</span><strong><?= number_format((int) $promotionSummary['in_progress']) ?></strong></div>
                        </article>
                        <article class="stride-stat-card reports-detail-period">
                            <span class="stride-stat-icon stride-stat-icon-yellow"><i class="bi bi-calendar3"></i></span>
                            <div class="stride-stat-copy"><span>Tempoh Laporan</span><strong><?= stride_escape(stride_format_date($from)) ?> – <?= stride_escape(stride_format_date($to)) ?></strong></div>
                        </article>
                    <?php else: ?>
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
                    <?php endif; ?>
                </section>

                <?php $chartColors = ['#438ee8', '#35ae86', '#f0a43a', '#a16bd0', '#e36d7d', '#36aeb3']; ?>
                <div class="reports-detail-grid">
                <section class="stride-card reports-chart-card" aria-label="Graf ringkasan laporan">
                    <div class="reports-table-heading">
                        <h2 class="reports-section-title">
                            <i class="bi bi-pie-chart-fill"></i>
                            Graf Pai <?= stride_escape($breakdownLabel ?? $reportTitle) ?>
                        </h2>
                    </div>
                    <?php if ($rows): ?>
                        <?php $pieCircumference = 2 * pi() * 76; ?>
                        <div class="reports-pie-layout">
                            <svg class="reports-pie-chart" viewBox="0 0 220 220" role="img" aria-labelledby="reportsChartTitle">
                                <title id="reportsChartTitle">Graf pai <?= stride_escape($reportTitle) ?></title>
                                <g transform="rotate(-90 110 110)">
                                    <circle class="reports-pie-track" cx="110" cy="110" r="76"></circle>
                                    <?php $pieOffset = 0; ?>
                                    <?php foreach ($chartRows as $index => $row): ?>
                                        <?php
                                        $pieValue = (int) $row['jumlah'];
                                        $piePercentage = $chartTotal > 0 ? $pieValue / $chartTotal : 0;
                                        $pieLength = $pieCircumference * $piePercentage;
                                        $pieGap = max(0, $pieCircumference - $pieLength);
                                        ?>
                                        <circle
                                            class="reports-pie-slice"
                                            cx="110"
                                            cy="110"
                                            r="76"
                                            stroke="<?= $chartColors[$index % count($chartColors)] ?>"
                                            stroke-dasharray="<?= number_format($pieLength, 3, '.', '') ?> <?= number_format($pieGap, 3, '.', '') ?>"
                                            stroke-dashoffset="-<?= number_format($pieOffset, 3, '.', '') ?>">
                                            <title><?= stride_escape($row['report_name']) ?>: <?= number_format($pieValue) ?> (<?= number_format($piePercentage * 100, 1) ?>%)</title>
                                        </circle>
                                        <?php $pieOffset += $pieLength; ?>
                                    <?php endforeach; ?>
                                </g>
                                <circle class="reports-pie-hole" cx="110" cy="110" r="48"></circle>
                                <text class="reports-pie-total" x="110" y="106" text-anchor="middle"><?= number_format($chartTotal) ?></text>
                                <text class="reports-pie-caption" x="110" y="126" text-anchor="middle">Jumlah</text>
                            </svg>
                            <ul class="reports-pie-legend">
                                <?php foreach ($chartRows as $index => $row): ?>
                                    <?php $piePercentage = $chartTotal > 0 ? ((int) $row['jumlah'] / $chartTotal) * 100 : 0; ?>
                                    <li>
                                        <span class="reports-pie-swatch" style="background-color: <?= $chartColors[$index % count($chartColors)] ?>"></span>
                                        <span class="reports-pie-label"><?= stride_escape($row['report_name']) ?></span>
                                        <strong><?= number_format((int) $row['jumlah']) ?> <small>(<?= number_format($piePercentage, 1) ?>%)</small></strong>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php else: ?>
                        <div class="reports-empty"><i class="bi bi-info-circle"></i><span>Tiada rekod untuk dipaparkan dalam graf.</span></div>
                    <?php endif; ?>
                </section>

                <section class="stride-card reports-table-card" aria-label="Rekod laporan">
                    <div class="reports-table-heading">
                        <h2 class="reports-section-title"><i class="bi bi-list-ul"></i> <?= $type === 'staff' ? 'Senarai ' . stride_escape($breakdownLabel) : stride_escape($reportTitle) ?></h2>
                    </div>
                    <div class="stride-table-container">
                        <table class="stride-table stride-table-compact reports-detail-table">
                            <?php if ($type === 'staff'): ?>
                                <thead><tr><th>Bil.</th><th><?= stride_escape($breakdownLabel) ?></th><th>Jumlah Pekerja</th><th>Peratus (%)</th></tr></thead>
                            <?php elseif ($type === 'retirement'): ?>
                                <thead><tr><th>Bil.</th><th>Tahun Persaraan</th><th>Jumlah Persaraan</th><th>Peratus Pekerja (%)</th></tr></thead>
                            <?php elseif ($type === 'promotion'): ?>
                                <thead><tr><th>Bil.</th><th><?= stride_escape($breakdownLabel) ?></th><th>Jumlah Kenaikan Pangkat</th><th>Peratus (%)</th></tr></thead>
                            <?php else: ?>
                                <thead><tr><th>Bil.</th><th><?= stride_escape($breakdownLabel) ?></th><th>Perjawatan</th><th>Isi</th><th>Kosong</th><th><?= $analysis === 'vacancy_filling' ? 'Kadar Pengisian (%)' : 'Kadar Kekosongan (%)' ?></th></tr></thead>
                            <?php endif; ?>
                            <tbody>
                                <?php if (!$rows): ?>
                                    <tr><td class="reports-empty-cell" colspan="<?= $type === 'vacancy' ? '6' : '4' ?>">Tiada rekod untuk laporan ini.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($rows as $index => $row): ?>
                                        <?php if ($type === 'vacancy'): ?>
                                            <tr>
                                                <td><?= $index + 1 ?></td>
                                                <td><?= stride_escape($row['report_name']) ?></td>
                                                <td><?= number_format((int) $row['approved_count']) ?></td>
                                                <td><?= number_format((int) $row['filled_count']) ?></td>
                                                <td><?= number_format((int) $row['vacant_count']) ?></td>
                                                <td><?= number_format((float) $row['peratus'], 1) ?>%</td>
                                            </tr>
                                        <?php else: ?>
                                            <tr>
                                                <td><?= $index + 1 ?></td>
                                                <td><?= stride_escape($row['report_name']) ?></td>
                                                <td><?= number_format((int) $row['jumlah']) ?></td>
                                                <td><?= number_format((float) $row['peratus'], 1) ?>%</td>
                                            </tr>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <footer class="reports-table-footer">Menunjukkan <?= number_format($count) ?> rekod</footer>
                </section>
                </div>

                <footer class="reports-detail-actions">
                    <a class="btn btn-stride-outline" href="<?= stride_escape($backUrl) ?>"><i class="bi bi-arrow-left"></i> Kembali</a>
                    <button class="btn btn-stride-outline" type="button" onclick="window.print()"><i class="bi bi-file-earmark-pdf"></i> Cetak / Simpan PDF</button>
                    <a class="btn btn-stride-outline" href="<?= stride_escape('view.php?' . http_build_query(['type' => $type, 'analysis' => $analysis, 'group' => $group, 'from' => $from, 'to' => $to, 'position' => $positionFilter, 'export' => 'csv'])) ?>"><i class="bi bi-download"></i> Muat Turun CSV</a>
                    <a class="btn btn-stride" href="<?= stride_escape('view.php?' . http_build_query(['type' => $type, 'analysis' => $analysis, 'group' => $group, 'from' => $from, 'to' => $to, 'position' => $positionFilter, 'export' => 'xlsx'])) ?>"><i class="bi bi-file-earmark-spreadsheet"></i> Eksport Excel (.xlsx)</a>
                </footer>
            <?php endif; ?>
        </main>
    </div>
</div>
<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>
