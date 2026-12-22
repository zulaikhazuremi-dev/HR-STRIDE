<?php

// ========================================
// MODUL PEGAWAI BERSARA (KALENDAR PERSARAAN)
// ========================================

require_once dirname(__DIR__, 2) . '/auth/auth_check.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/config/database.php';

$pageTitle = 'Kalendar Persaraan';
$currentPage = 'retirement-calendar';
$pageCSS = ['retirement.css'];
$pageJS = ['retirement.js'];
$breadcrumbs = [
    ['label' => 'Pegawai Bersara', 'url' => 'index.php'],
    ['label' => 'Kalendar Persaraan']
];

// ========================================
// 1. TETAPAN BULAN, TAHUN & PENAPIS
// ========================================
$today = new DateTimeImmutable('today');
$selectedMonth = filter_input(INPUT_GET, 'month', FILTER_VALIDATE_INT);
$selectedYear = filter_input(INPUT_GET, 'year', FILTER_VALIDATE_INT);

if (!$selectedMonth || $selectedMonth < 1 || $selectedMonth > 12) {
    $selectedMonth = (int) $today->format('n');
}
if (!$selectedYear || $selectedYear < 1990 || $selectedYear > 2100) {
    $selectedYear = (int) $today->format('Y');
}

$statusFilter = trim((string) ($_GET['status'] ?? ''));
$recordTypeFilter = trim((string) ($_GET['jenis_rekod_id'] ?? ''));
$allowedStatuses = ['Akan Bersara', 'Perancangan', 'Bersara'];

if (!in_array($statusFilter, $allowedStatuses, true)) {
    $statusFilter = '';
}
if ($recordTypeFilter !== '' && !ctype_digit($recordTypeFilter)) {
    $recordTypeFilter = '';
}

$monthsMalay = stride_get_malay_months($pdo);
$selectedDate = DateTimeImmutable::createFromFormat('!Y-n-j', $selectedYear . '-' . $selectedMonth . '-1');
$prevDate = $selectedDate->modify('-1 month');
$nextDate = $selectedDate->modify('+1 month');

$daysInMonth = (int) $selectedDate->format('t');
$firstWeekday = (int) $selectedDate->format('N'); // 1 (Isnin) hingga 7 (Ahad)
$selectedMonthName = $monthsMalay[$selectedMonth] ?? $selectedDate->format('F');

// ========================================
// 2. AMBIL REKOD PERSARAAN BAGI BULAN & TAHUN DIPILIH
// ========================================
$retirementDateSql = "COALESCE(
    r.tarikh_bersara,
    r.tarikh_bersara_kontrak,
    CASE
        WHEN s.tarikh_lahir IS NOT NULL AND r.umur_bersara IS NOT NULL
        THEN DATE_ADD(s.tarikh_lahir, INTERVAL r.umur_bersara YEAR)
        ELSE NULL
    END
)";
$gradeSql = "COALESCE(NULLIF(grade.gred_code, ''), CAST(s.gred_id AS CHAR))";

$years = [(int) $today->format('Y') - 1, (int) $today->format('Y'), (int) $today->format('Y') + 1, $selectedYear];
$recordTypes = [];
$monthRecords = [];
$recordsByDay = [];
$yearTotal = 0;
$schemaReady = true;

try {
    // Senarai tahun dari rekod sedia ada
    $dbYears = $pdo->query(
        "SELECT DISTINCT YEAR($retirementDateSql) AS retirement_year
         FROM staff_retirement r
         INNER JOIN staff s ON s.staff_id = r.staff_id
         WHERE $retirementDateSql IS NOT NULL
         ORDER BY retirement_year ASC"
    )->fetchAll(PDO::FETCH_COLUMN);

    foreach ($dbYears as $dbYear) {
        $yearInt = (int) $dbYear;
        if ($yearInt > 0 && !in_array($yearInt, $years, true)) {
            $years[] = $yearInt;
        }
    }
    sort($years);

    $recordTypes = $pdo->query(
        'SELECT jenis_rekod_id, nama_jenis_rekod
         FROM ref_jenis_rekod_persaraan
         WHERE status_aktif = 1
         ORDER BY nama_jenis_rekod'
    )->fetchAll(PDO::FETCH_ASSOC);

    // Kira jumlah persaraan sepanjang tahun yang dipilih
    $yearStmt = $pdo->prepare(
        "SELECT COUNT(*)
         FROM staff_retirement r
         INNER JOIN staff s ON s.staff_id = r.staff_id
         WHERE YEAR($retirementDateSql) = :year"
    );
    $yearStmt->execute(['year' => $selectedYear]);
    $yearTotal = (int) $yearStmt->fetchColumn();

    // Ambil rekod persaraan dalam bulan & tahun dipilih
    $where = [
        "YEAR($retirementDateSql) = :selected_year",
        "MONTH($retirementDateSql) = :selected_month"
    ];
    $parameters = [
        'selected_year' => $selectedYear,
        'selected_month' => $selectedMonth
    ];

    if ($statusFilter !== '') {
        $where[] = 'r.status_pemantauan = :status';
        $parameters['status'] = $statusFilter;
    }
    if ($recordTypeFilter !== '') {
        $where[] = 'r.jenis_rekod_id = :jenis_rekod_id';
        $parameters['jenis_rekod_id'] = (int) $recordTypeFilter;
    }

    $sql = "SELECT r.retirement_id, r.status_pemantauan, jrp.nama_jenis_rekod,
                   s.full_name, s.jawatan, s.no_jabatan,
                   $gradeSql AS gred,
                   $retirementDateSql AS retirement_date
            FROM staff_retirement r
            INNER JOIN staff s ON s.staff_id = r.staff_id
            LEFT JOIN gred AS grade ON grade.gred_id = s.gred_id
            LEFT JOIN ref_jenis_rekod_persaraan jrp ON jrp.jenis_rekod_id = r.jenis_rekod_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY retirement_date ASC, s.full_name ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($parameters);
    $monthRecords = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Kumpulkan rekod mengikut nombor hari dalam bulan (1..31)
    foreach ($monthRecords as $record) {
        if (!empty($record['retirement_date'])) {
            $dayNumber = (int) (new DateTimeImmutable($record['retirement_date']))->format('j');
            $recordsByDay[$dayNumber][] = $record;
        }
    }
} catch (PDOException $exception) {
    $schemaReady = false;
    error_log('Retirement calendar error: ' . $exception->getMessage());
}

// Sediakan pautan navigasi bulan sebelum/seterusnya sambil kekalkan penapis aktif
$navParams = [];
if ($statusFilter !== '') {
    $navParams['status'] = $statusFilter;
}
if ($recordTypeFilter !== '') {
    $navParams['jenis_rekod_id'] = $recordTypeFilter;
}
$prevUrl = 'calendar.php?' . http_build_query(array_merge($navParams, [
    'month' => (int) $prevDate->format('n'),
    'year' => (int) $prevDate->format('Y')
]));
$nextUrl = 'calendar.php?' . http_build_query(array_merge($navParams, [
    'month' => (int) $nextDate->format('n'),
    'year' => (int) $nextDate->format('Y')
]));
$todayUrl = 'calendar.php?' . http_build_query(array_merge($navParams, [
    'month' => (int) $today->format('n'),
    'year' => (int) $today->format('Y')
]));

$statusBadgeMap = [
    'Akan Bersara' => 'warning',
    'Perancangan' => 'info',
    'Bersara' => 'secondary'
];
$weekdays = ['Isn', 'Sel', 'Rab', 'Kha', 'Jum', 'Sab', 'Aha'];
$todayString = $today->format('Y-m-d');

require_once dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="app-container retirement-page">
    <?php require dirname(__DIR__, 2) . '/includes/sidebar.php'; ?>

    <div class="main-area">
        <?php require dirname(__DIR__, 2) . '/includes/navbar.php'; ?>

        <main class="page-content stride-module-content">
            <?php require dirname(__DIR__, 2) . '/includes/breadcrumbs.php'; ?>

            <div class="page-header stride-module-heading retirement-calendar-page-header">
                <div>
                    <h1>KALENDAR PERSARAAN</h1>
                    <p>Paparan bulanan tarikh persaraan pegawai</p>
                </div>
                <a class="btn btn-stride-outline" href="index.php">
                    <i class="bi bi-list-ul"></i> Senarai Pegawai Bersara
                </a>
            </div>

            <?php if (!$schemaReady): ?>
                <div class="stride-alert stride-alert-warning" role="alert">
                    Jadual persaraan belum tersedia dalam pangkalan data <code>hr_stride</code>.
                </div>
            <?php endif; ?>

            <section class="stride-stat-grid" aria-label="Ringkasan kalendar persaraan">
                <article class="stride-stat-card">
                    <span class="stride-stat-icon stride-stat-icon-blue"><i class="bi bi-calendar-event"></i></span>
                    <div class="stride-stat-copy">
                        <span>Bulan Dipilih (<?= stride_escape($selectedMonthName . ' ' . $selectedYear) ?>)</span>
                        <strong><?= number_format(count($monthRecords)) ?></strong>
                    </div>
                </article>
                <article class="stride-stat-card">
                    <span class="stride-stat-icon stride-stat-icon-green"><i class="bi bi-calendar2-check"></i></span>
                    <div class="stride-stat-copy">
                        <span>Jumlah Bersara Tahun <?= (int) $selectedYear ?></span>
                        <strong><?= number_format($yearTotal) ?></strong>
                    </div>
                </article>
                <article class="stride-stat-card">
                    <span class="stride-stat-icon stride-stat-icon-yellow"><i class="bi bi-people"></i></span>
                    <div class="stride-stat-copy">
                        <span>Tarikh Aktif Bulan Ini</span>
                        <strong><?= number_format(count($recordsByDay)) ?></strong>
                    </div>
                </article>
            </section>

            <section class="stride-card stride-panel retirement-calendar-panel" aria-label="Kalendar persaraan bulanan">
                <div class="retirement-calendar-bar">
                    <div class="retirement-calendar-nav">
                        <a class="btn btn-stride-outline" href="<?= stride_escape($prevUrl) ?>" aria-label="Bulan sebelumnya">
                            <i class="bi bi-chevron-left"></i>
                        </a>
                        <h2><?= stride_escape($selectedMonthName . ' ' . $selectedYear) ?></h2>
                        <a class="btn btn-stride-outline" href="<?= stride_escape($nextUrl) ?>" aria-label="Bulan seterusnya">
                            <i class="bi bi-chevron-right"></i>
                        </a>
                        <a class="btn btn-stride-outline retirement-calendar-today" href="<?= stride_escape($todayUrl) ?>">Bulan Ini</a>
                    </div>

                    <form method="get" class="retirement-calendar-filters">
                        <select class="form-select stride-form-control retirement-filter-select" name="month" aria-label="Pilih bulan">
                            <?php for ($m = 1; $m <= 12; $m++): ?>
                                <option value="<?= $m ?>" <?= $selectedMonth === $m ? 'selected' : '' ?>>
                                    <?= stride_escape($monthsMalay[$m] ?? (string) $m) ?>
                                </option>
                            <?php endfor; ?>
                        </select>

                        <select class="form-select stride-form-control retirement-filter-select" name="year" aria-label="Pilih tahun">
                            <?php foreach ($years as $year): ?>
                                <option value="<?= (int) $year ?>" <?= $selectedYear === (int) $year ? 'selected' : '' ?>>
                                    <?= (int) $year ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <select class="form-select stride-form-control retirement-filter-select" name="jenis_rekod_id" aria-label="Tapis jenis rekod">
                            <option value="">Semua Jenis Rekod</option>
                            <?php foreach ($recordTypes as $recordType): ?>
                                <option value="<?= (int) $recordType['jenis_rekod_id'] ?>" <?= $recordTypeFilter === (string) $recordType['jenis_rekod_id'] ? 'selected' : '' ?>>
                                    <?= stride_escape($recordType['nama_jenis_rekod']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <select class="form-select stride-form-control retirement-filter-select" name="status" aria-label="Tapis status">
                            <option value="">Semua Status</option>
                            <?php foreach ($allowedStatuses as $statusOption): ?>
                                <option value="<?= stride_escape($statusOption) ?>" <?= $statusFilter === $statusOption ? 'selected' : '' ?>>
                                    <?= stride_escape($statusOption) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                </div>

                <div class="retirement-calendar-legend">
                    <span><i class="retirement-legend-dot is-warning"></i> Akan Bersara</span>
                    <span><i class="retirement-legend-dot is-info"></i> Perancangan</span>
                    <span><i class="retirement-legend-dot is-secondary"></i> Bersara</span>
                </div>

                <div class="retirement-calendar-scroll">
                    <div class="retirement-calendar-grid">
                        <?php foreach ($weekdays as $weekday): ?>
                            <div class="retirement-calendar-weekday"><?= stride_escape($weekday) ?></div>
                        <?php endforeach; ?>

                        <?php for ($empty = 1; $empty < $firstWeekday; $empty++): ?>
                            <div class="retirement-calendar-day is-empty"></div>
                        <?php endfor; ?>

                        <?php for ($day = 1; $day <= $daysInMonth; $day++): ?>
                            <?php
                            $cellDate = sprintf('%04d-%02d-%02d', $selectedYear, $selectedMonth, $day);
                            $isToday = ($cellDate === $todayString);
                            $dayRecords = $recordsByDay[$day] ?? [];
                            ?>
                            <div class="retirement-calendar-day <?= $isToday ? 'is-today' : '' ?> <?= $dayRecords ? 'has-events' : '' ?>">
                                <span class="retirement-calendar-day-num"><?= $day ?></span>
                                <?php if ($dayRecords): ?>
                                    <div class="retirement-calendar-events">
                                        <?php foreach ($dayRecords as $event): ?>
                                            <?php
                                            $statusClass = $statusBadgeMap[$event['status_pemantauan']] ?? 'secondary';
                                            $tooltip = $event['full_name']
                                                . (!empty($event['jawatan']) ? ' · ' . $event['jawatan'] : '')
                                                . (!empty($event['nama_jenis_rekod']) ? ' (' . $event['nama_jenis_rekod'] . ')' : '');
                                            ?>
                                            <a
                                                class="retirement-calendar-event is-<?= stride_escape($statusClass) ?>"
                                                href="view.php?id=<?= (int) $event['retirement_id'] ?>"
                                                title="<?= stride_escape($tooltip) ?>"
                                            >
                                                <?= stride_escape($event['full_name']) ?>
                                            </a>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endfor; ?>

                        <?php
                        $totalCells = ($firstWeekday - 1) + $daysInMonth;
                        $trailingEmpty = (7 - ($totalCells % 7)) % 7;
                        for ($i = 0; $i < $trailingEmpty; $i++):
                        ?>
                            <div class="retirement-calendar-day is-empty"></div>
                        <?php endfor; ?>
                    </div>
                </div>
            </section>

            <section class="stride-card stride-panel retirement-calendar-list-card" aria-label="Senarai pegawai bersara bulan dipilih">
                <div class="retirement-calendar-list-header">
                    <h2>Senarai Pegawai Bersara — <?= stride_escape($selectedMonthName . ' ' . $selectedYear) ?></h2>
                </div>
                <div class="stride-table-container stride-table-wrap-flush">
                    <table class="stride-table stride-table-compact retirement-table">
                        <thead>
                            <tr>
                                <th>Bil.</th>
                                <th>Tarikh Bersara</th>
                                <th>Nama</th>
                                <th>Jawatan</th>
                                <th>Gred</th>
                                <th>Jenis Rekod</th>
                                <th>Status</th>
                                <th>Tindakan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($monthRecords): ?>
                                <?php foreach ($monthRecords as $index => $record): ?>
                                    <?php $badgeClass = $statusBadgeMap[$record['status_pemantauan']] ?? 'secondary'; ?>
                                    <tr>
                                        <td><?= $index + 1 ?></td>
                                        <td><?= stride_escape(stride_format_date($record['retirement_date'])) ?></td>
                                        <td class="retirement-name-cell">
                                            <strong><?= stride_escape($record['full_name']) ?></strong>
                                            <?php if (!empty($record['no_jabatan'])): ?><small><?= stride_escape($record['no_jabatan']) ?></small><?php endif; ?>
                                        </td>
                                        <td><?= stride_escape($record['jawatan'] ?: '—') ?></td>
                                        <td><?= stride_escape($record['gred'] ?: '—') ?></td>
                                        <td><?= stride_escape($record['nama_jenis_rekod'] ?: '—') ?></td>
                                        <td><span class="stride-badge stride-badge-<?= stride_escape($badgeClass) ?>"><?= stride_escape($record['status_pemantauan']) ?></span></td>
                                        <td>
                                            <div class="stride-table-actions">
                                                <a class="stride-table-action stride-table-action-view" href="view.php?id=<?= (int) $record['retirement_id'] ?>" aria-label="Lihat butiran <?= stride_escape($record['full_name']) ?>">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                                <a class="stride-table-action stride-table-action-edit" href="edit.php?id=<?= (int) $record['retirement_id'] ?>" aria-label="Edit rekod <?= stride_escape($record['full_name']) ?>">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="stride-empty-cell">
                                        Tiada rekod persaraan pada bulan <?= stride_escape($selectedMonthName . ' ' . $selectedYear) ?>.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>
</div>

<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>
