<?php

// ========================================
// MODUL PEGAWAI BERSARA (SENARAI)
// ========================================

require_once dirname(__DIR__, 2) . '/auth/auth_check.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/config/database.php';

// Tetapan halaman
$pageTitle = 'Pegawai Bersara';
$currentPage = 'retirement';
$pageCSS = ['retirement.css'];
$pageJS = ['retirement.js'];
$breadcrumbs = [
    ['label' => 'Pegawai Bersara']
];

// Ambil mesej notifikasi sementara (flash message) dari sesi
$flashMessage = $_SESSION['retirement_flash'] ?? '';
$flashType = $_SESSION['retirement_flash_type'] ?? 'error';
unset($_SESSION['retirement_flash'], $_SESSION['retirement_flash_type']);

// ========================================
// 1. TETAPAN PENAPIS & PAGINASI
// ========================================
$today = new DateTimeImmutable('today');
$currentYear = (int) $today->format('Y');

$filters = [
    'search' => trim((string) ($_GET['search'] ?? '')),
    'year' => trim((string) ($_GET['year'] ?? '')),
    'jenis_rekod_id' => trim((string) ($_GET['jenis_rekod_id'] ?? '')),
    'gred' => trim((string) ($_GET['gred'] ?? '')),
    'status' => trim((string) ($_GET['status'] ?? ''))
];

$allowedStatuses = ['Akan Bersara', 'Perancangan', 'Bersara'];
if (!in_array($filters['status'], $allowedStatuses, true)) {
    $filters['status'] = '';
}
if ($filters['year'] !== '' && !preg_match('/^\d{4}$/', $filters['year'])) {
    $filters['year'] = '';
}

$hasActiveFilters = false;
foreach ($filters as $filterValue) {
    if ($filterValue !== '') {
        $hasActiveFilters = true;
        break;
    }
}

$retirements = [];
$recordTypes = [];
$grades = [];
$years = [$currentYear, $currentYear + 1];
$allRecordsTotal = 0;
$totalRecords = 0;
$thisYearTotal = 0;
$nextYearTotal = 0;
$currentPageNumber = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 4;
$totalPages = 1;
$schemaReady = true;

// Tarikh bersara menggunakan tarikh kontrak jika ada; jika tiada, kira dari tarikh lahir + umur bersara
$retirementDateSql = "COALESCE(
    r.tarikh_bersara,
    r.tarikh_bersara_kontrak,
    CASE
        WHEN s.tarikh_lahir IS NOT NULL AND r.umur_bersara IS NOT NULL
        THEN DATE_ADD(s.tarikh_lahir, INTERVAL r.umur_bersara YEAR)
        ELSE NULL
    END
)";

// Papar kod gred (cth: N41) jika ada, atau fallback kepada gred_id
$gradeSql = "COALESCE(NULLIF(grade.gred_code, ''), CAST(s.gred_id AS CHAR))";

// ========================================
// 2. AMBIL RINGKASAN, PILIHAN PENAPIS & SENARAI REKOD
// ========================================
try {
    // Kad 3: Jumlah keseluruhan rekod persaraan
    $allRecordsTotal = (int) $pdo->query('SELECT COUNT(*) FROM staff_retirement')->fetchColumn();

    // Kad 1: Jumlah pegawai yang akan bersara tahun ini
    $thisYearStatement = $pdo->prepare(
        "SELECT COUNT(*)
         FROM staff_retirement r
         INNER JOIN staff s ON s.staff_id = r.staff_id
         WHERE YEAR($retirementDateSql) = :year AND r.status_pemantauan <> 'Bersara'"
    );
    $thisYearStatement->execute(['year' => $currentYear]);
    $thisYearTotal = (int) $thisYearStatement->fetchColumn();

    // Kad 2: Jumlah pegawai yang akan bersara tahun depan
    $nextYearStatement = $pdo->prepare(
        "SELECT COUNT(*)
         FROM staff_retirement r
         INNER JOIN staff s ON s.staff_id = r.staff_id
         WHERE YEAR($retirementDateSql) = :year AND r.status_pemantauan <> 'Bersara'"
    );
    $nextYearStatement->execute(['year' => $currentYear + 1]);
    $nextYearTotal = (int) $nextYearStatement->fetchColumn();

    // Pilihan dropdown Jenis Rekod
    $recordTypes = $pdo->query(
        "SELECT jenis_rekod_id, nama_jenis_rekod
         FROM ref_jenis_rekod_persaraan
         WHERE status_aktif = 1
         ORDER BY nama_jenis_rekod"
    )->fetchAll(PDO::FETCH_ASSOC);

    // Pilihan dropdown Gred
    $grades = $pdo->query(
        "SELECT DISTINCT $gradeSql AS gred
         FROM staff_retirement r
         INNER JOIN staff s ON s.staff_id = r.staff_id
         LEFT JOIN gred AS grade ON grade.gred_id = s.gred_id
         WHERE s.gred_id IS NOT NULL
         ORDER BY gred"
    )->fetchAll(PDO::FETCH_COLUMN);

    // Pilihan dropdown Tahun Bersara (gabung tahun semasa/depan dengan tahun dalam pangkalan data)
    $dbYears = $pdo->query(
        "SELECT DISTINCT YEAR($retirementDateSql) AS retirement_year
         FROM staff_retirement r
         INNER JOIN staff s ON s.staff_id = r.staff_id
         WHERE $retirementDateSql IS NOT NULL
         ORDER BY retirement_year DESC"
    )->fetchAll(PDO::FETCH_COLUMN);

    foreach ($dbYears as $dbYear) {
        $yearInt = (int) $dbYear;
        if ($yearInt > 0 && !in_array($yearInt, $years, true)) {
            $years[] = $yearInt;
        }
    }
    rsort($years);

    // Bina syarat carian dan penapis SQL secara dinamik
    $where = [];
    $parameters = [];

    if ($filters['search'] !== '') {
        $where[] = "(s.full_name LIKE :search_name OR s.jawatan LIKE :search_position OR s.no_jabatan LIKE :search_staff_no OR $gradeSql LIKE :search_grade)";
        $searchTerm = '%' . $filters['search'] . '%';
        $parameters['search_name'] = $searchTerm;
        $parameters['search_position'] = $searchTerm;
        $parameters['search_staff_no'] = $searchTerm;
        $parameters['search_grade'] = $searchTerm;
    }
    if ($filters['year'] !== '') {
        $where[] = "YEAR($retirementDateSql) = :filter_year";
        $parameters['filter_year'] = (int) $filters['year'];
    }
    if ($filters['jenis_rekod_id'] !== '' && ctype_digit($filters['jenis_rekod_id'])) {
        $where[] = 'r.jenis_rekod_id = :jenis_rekod_id';
        $parameters['jenis_rekod_id'] = (int) $filters['jenis_rekod_id'];
    }
    if ($filters['gred'] !== '') {
        $where[] = "$gradeSql = :gred";
        $parameters['gred'] = $filters['gred'];
    }
    if ($filters['status'] !== '') {
        $where[] = 'r.status_pemantauan = :status';
        $parameters['status'] = $filters['status'];
    }

    $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

    // Kira jumlah rekod yang sepadan untuk paginasi
    $countStatement = $pdo->prepare(
        'SELECT COUNT(*)
         FROM staff_retirement r
         INNER JOIN staff s ON s.staff_id = r.staff_id
         LEFT JOIN gred AS grade ON grade.gred_id = s.gred_id' . $whereSql
    );
    $countStatement->execute($parameters);
    $totalRecords = (int) $countStatement->fetchColumn();
    $totalPages = max(1, (int) ceil($totalRecords / $perPage));
    $currentPageNumber = min($currentPageNumber, $totalPages);
    $offset = ($currentPageNumber - 1) * $perPage;

    // Ambil senarai rekod untuk halaman semasa
    $listSql = "SELECT r.retirement_id, r.staff_id, r.jenis_rekod_id, r.umur_bersara,
                       r.tarikh_bersara_kontrak,
                       r.status_pemantauan, r.catatan, jrp.nama_jenis_rekod,
                       s.full_name, s.jawatan, s.no_jabatan, s.gred_id,
                       grade.gred_code,
                       $retirementDateSql AS retirement_date
                FROM staff_retirement r
                INNER JOIN staff s ON s.staff_id = r.staff_id
                LEFT JOIN gred AS grade ON grade.gred_id = s.gred_id
                LEFT JOIN ref_jenis_rekod_persaraan jrp ON jrp.jenis_rekod_id = r.jenis_rekod_id" .
        $whereSql . "
                ORDER BY retirement_date ASC, s.full_name ASC
                LIMIT :limit OFFSET :offset";

    $listStatement = $pdo->prepare($listSql);
    foreach ($parameters as $name => $value) {
        $listStatement->bindValue(':' . $name, $value);
    }
    $listStatement->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $listStatement->bindValue(':offset', $offset, PDO::PARAM_INT);
    $listStatement->execute();
    $retirements = $listStatement->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $exception) {
    $schemaReady = false;
    error_log('Retirement module error: ' . $exception->getMessage());
}

// Sediakan URL paginasi tanpa menghilangkan penapis sedia ada
$queryWithoutPage = $_GET;
unset($queryWithoutPage['page']);
$pageQuery = http_build_query($queryWithoutPage);
$pagePrefix = '?' . ($pageQuery !== '' ? $pageQuery . '&' : '') . 'page=';

require_once dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="app-container retirement-page">
    <?php require dirname(__DIR__, 2) . '/includes/sidebar.php'; ?>

    <div class="main-area">
        <?php require dirname(__DIR__, 2) . '/includes/navbar.php'; ?>

        <main class="page-content stride-module-content">
            <?php require dirname(__DIR__, 2) . '/includes/breadcrumbs.php'; ?>

            <header class="page-header stride-module-heading retirement-calendar-page-header">
                <div>
                    <h1>PEGAWAI BERSARA</h1>
                    <p>Pemantauan Persaraan Pegawai</p>
                </div>
                <a class="btn btn-stride-outline" href="<?= $baseUrl ?>/modules/retirement/calendar.php">
                    <i class="bi bi-calendar3"></i> Kalendar Persaraan
                </a>
            </header>

            <?php if ($flashMessage !== ''): ?>
                <div class="stride-alert <?= $flashType === 'success' ? 'stride-alert-success' : 'stride-alert-danger' ?> retirement-flash" id="retirementFlash" role="status"><?= stride_escape($flashMessage) ?></div>
            <?php endif; ?>

            <section class="stride-stat-grid" aria-label="Ringkasan persaraan">
                <article class="stride-stat-card">
                    <span class="stride-stat-icon stride-stat-icon-blue"><i class="bi bi-people"></i></span>
                    <div class="stride-stat-copy">
                        <span>Bersara Tahun Ini</span>
                        <strong><?= number_format($thisYearTotal) ?></strong>
                    </div>
                </article>
                <article class="stride-stat-card">
                    <span class="stride-stat-icon stride-stat-icon-green"><i class="bi bi-graph-up-arrow"></i></span>
                    <div class="stride-stat-copy">
                        <span>Bersara Tahun Depan</span>
                        <strong><?= number_format($nextYearTotal) ?></strong>
                    </div>
                </article>
                <article class="stride-stat-card">
                    <span class="stride-stat-icon stride-stat-icon-yellow"><i class="bi bi-calendar2-check"></i></span>
                    <div class="stride-stat-copy">
                        <span>Jumlah Keseluruhan Bersara</span>
                        <strong><?= number_format($allRecordsTotal) ?></strong>
                    </div>
                </article>
            </section>

            <section class="stride-card stride-panel" aria-label="Senarai pegawai bersara">
                <div class="retirement-toolbar">
                    <form class="retirement-filters" method="get" action="">
                        <label class="stride-search-box">
                            <i class="bi bi-search" aria-hidden="true"></i>
                            <span class="visually-hidden">Cari pegawai</span>
                            <input type="search" name="search" value="<?= stride_escape($filters['search']) ?>" placeholder="Cari nama/jawatan/gred...">
                        </label>

                        <select class="form-select stride-form-control retirement-filter-select" name="year" aria-label="Tahun bersara">
                            <option value="">Tahun Bersara</option>
                            <?php foreach ($years as $year): ?>
                                <option value="<?= (int) $year ?>" <?= $filters['year'] === (string) $year ? 'selected' : '' ?>><?= (int) $year ?></option>
                            <?php endforeach; ?>
                        </select>

                        <select class="form-select stride-form-control retirement-filter-select" name="jenis_rekod_id" aria-label="Jenis rekod">
                            <option value="">Jenis Rekod</option>
                            <?php foreach ($recordTypes as $recordType): ?>
                                <option value="<?= (int) $recordType['jenis_rekod_id'] ?>" <?= $filters['jenis_rekod_id'] === (string) $recordType['jenis_rekod_id'] ? 'selected' : '' ?>><?= stride_escape($recordType['nama_jenis_rekod']) ?></option>
                            <?php endforeach; ?>
                        </select>

                        <select class="form-select stride-form-control retirement-filter-select" name="gred" aria-label="Gred">
                            <option value="">Gred</option>
                            <?php foreach ($grades as $grade): ?>
                                <option value="<?= stride_escape($grade) ?>" <?= $filters['gred'] === (string) $grade ? 'selected' : '' ?>><?= stride_escape($grade) ?></option>
                            <?php endforeach; ?>
                        </select>

                        <select class="form-select stride-form-control retirement-filter-select" name="status" aria-label="Status">
                            <option value="">Status</option>
                            <?php foreach ($allowedStatuses as $status): ?>
                                <option value="<?= stride_escape($status) ?>" <?= $filters['status'] === $status ? 'selected' : '' ?>><?= stride_escape($status) ?></option>
                            <?php endforeach; ?>
                        </select>

                        <?php if ($hasActiveFilters): ?>
                            <a class="retirement-reset" href="<?= stride_escape(strtok($_SERVER['REQUEST_URI'], '?')) ?>">Set semula</a>
                        <?php endif; ?>
                    </form>
                    <?php if ($schemaReady): ?>
                        <a class="btn btn-stride retirement-add-button" href="<?= $baseUrl ?>/modules/retirement/add.php">
                            <i class="bi bi-plus-lg"></i> Tambah Rekod
                        </a>
                    <?php endif; ?>
                </div>

                <?php if (!$schemaReady): ?>
                    <div class="stride-alert stride-alert-info retirement-setup-notice" role="status">
                        <i class="bi bi-info-circle"></i>
                        <div>
                            <strong>Jadual persaraan belum disediakan.</strong>
                            <span>Import <code>database/migrations/001_create_staff_retirement.sql</code> dan <code>database/migrations/004_add_retirement_and_position_tables.sql</code> ke pangkalan data <code>hr_stride</code> untuk mula menggunakan modul ini.</span>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="stride-table-container stride-table-wrap-flush">
                    <table class="stride-table stride-table-compact retirement-table">
                        <thead>
                            <tr>
                                <th>Bil.</th>
                                <th>Nama</th>
                                <th>Jawatan</th>
                                <th>Gred</th>
                                <th>Tarikh Bersara</th>
                                <th>Jenis Rekod</th>
                                <th>Status</th>
                                <th>Tindakan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($retirements): ?>
                                <?php foreach ($retirements as $index => $retirement): ?>
                                    <?php
                                    $statusClass = [
                                        'Akan Bersara' => 'warning',
                                        'Perancangan' => 'info',
                                        'Bersara' => 'secondary'
                                    ][$retirement['status_pemantauan']] ?? 'planning';
                                    $grade = $retirement['gred_code'] ?: $retirement['gred_id'] ?: '—';
                                    $retirementDate = $retirement['retirement_date'];
                                    $recordTypeName = $retirement['nama_jenis_rekod'] ?: '—';
                                    ?>
                                    <tr>
                                        <td><?= ($currentPageNumber - 1) * $perPage + $index + 1 ?></td>
                                        <td class="retirement-name-cell">
                                            <strong><?= stride_escape($retirement['full_name']) ?></strong>
                                            <?php if (!empty($retirement['no_jabatan'])): ?><small><?= stride_escape($retirement['no_jabatan']) ?></small><?php endif; ?>
                                        </td>
                                        <td><?= stride_escape($retirement['jawatan'] ?: '—') ?></td>
                                        <td><?= stride_escape($grade) ?></td>
                                        <td><?= stride_escape(stride_format_date($retirementDate, 'd/m/Y')) ?></td>
                                        <td><?= stride_escape($recordTypeName) ?></td>
                                        <td><span class="stride-badge stride-badge-<?= stride_escape($statusClass) ?>"><?= stride_escape($retirement['status_pemantauan']) ?></span></td>
                                        <td>
                                            <div class="stride-table-actions">
                                            <a
                                                class="stride-table-action stride-table-action-view"
                                                href="<?= $baseUrl ?>/modules/retirement/view.php?id=<?= (int) $retirement['retirement_id'] ?>"
                                                aria-label="Lihat butiran <?= stride_escape($retirement['full_name']) ?>">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            <a
                                                class="stride-table-action stride-table-action-edit"
                                                href="<?= $baseUrl ?>/modules/retirement/edit.php?id=<?= (int) $retirement['retirement_id'] ?>"
                                                aria-label="Edit rekod <?= stride_escape($retirement['full_name']) ?>">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <form
                                                class="stride-table-delete-form"
                                                method="post"
                                                action="<?= $baseUrl ?>/modules/retirement/process/delete.php">
                                                <input type="hidden" name="csrf_token" value="<?= stride_escape(stride_csrf_token()) ?>">
                                                <input type="hidden" name="retirement_id" value="<?= (int) $retirement['retirement_id'] ?>">
                                                <button
                                                    class="stride-table-action stride-table-action-delete"
                                                    type="submit"
                                                    data-delete-trigger
                                                    data-name="<?= stride_escape($retirement['full_name']) ?>"
                                                    data-position="<?= stride_escape($retirement['jawatan'] ?: '—') ?>"
                                                    data-grade="<?= stride_escape($grade) ?>"
                                                    data-retirement-date="<?= stride_escape(stride_format_date($retirementDate, 'd/m/Y')) ?>"
                                                    aria-label="Padam rekod <?= stride_escape($retirement['full_name']) ?>">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="retirement-empty-cell">
                                        <span class="retirement-empty-icon"><i class="bi bi-calendar2-x"></i></span>
                                        <strong><?= $schemaReady ? 'Tiada rekod persaraan ditemui' : 'Rekod belum tersedia' ?></strong>
                                        <span><?= $schemaReady ? 'Rekod akan dipaparkan di sini selepas ditambah ke pangkalan data.' : 'Sediakan jadual persaraan untuk memaparkan rekod.' ?></span>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="stride-table-footer">
                    <span>
                        Menunjukkan
                        <?= $totalRecords ? (($currentPageNumber - 1) * $perPage + 1) : 0 ?> -
                        <?= min($currentPageNumber * $perPage, $totalRecords) ?>
                        daripada <?= number_format($totalRecords) ?> rekod
                    </span>
                    <?php if ($totalPages > 1): ?>
                        <nav class="stride-pagination" aria-label="Halaman rekod persaraan">
                            <a href="<?= stride_escape($pagePrefix . max(1, $currentPageNumber - 1)) ?>" aria-label="Halaman sebelumnya" class="<?= $currentPageNumber === 1 ? 'disabled' : '' ?>"><i class="bi bi-chevron-left"></i></a>
                            <?php for ($page = 1; $page <= $totalPages; $page++): ?>
                                <a href="<?= stride_escape($pagePrefix . $page) ?>" class="<?= $page === $currentPageNumber ? 'active' : '' ?>" <?= $page === $currentPageNumber ? 'aria-current="page"' : '' ?>><?= $page ?></a>
                            <?php endfor; ?>
                            <a href="<?= stride_escape($pagePrefix . min($totalPages, $currentPageNumber + 1)) ?>" aria-label="Halaman seterusnya" class="<?= $currentPageNumber === $totalPages ? 'disabled' : '' ?>"><i class="bi bi-chevron-right"></i></a>
                        </nav>
                    <?php endif; ?>
                </div>
            </section>
        </main>
    </div>
</div>

<dialog class="stride-notice-dialog stride-notice-confirm" id="retirementDeleteDialog" aria-labelledby="retirementDeleteTitle" aria-describedby="retirementDeleteDescription">
    <form method="dialog" class="stride-notice-close-form">
        <button class="stride-notice-close" type="submit" aria-label="Tutup dialog"><i class="bi bi-x-lg"></i></button>
    </form>
    <span class="stride-notice-icon stride-notice-icon-danger"><i class="bi bi-trash3"></i></span>
    <h2 id="retirementDeleteTitle">Sahkan Padam Rekod</h2>
    <p id="retirementDeleteDescription">Adakah anda pasti ingin memadam rekod pegawai bersara berikut?</p>
    <dl class="stride-notice-record">
        <div><dt>Nama</dt><dd data-delete-detail="name"></dd></div>
        <div><dt>Jawatan</dt><dd data-delete-detail="position"></dd></div>
        <div><dt>Gred</dt><dd data-delete-detail="grade"></dd></div>
        <div><dt>Tarikh Bersara</dt><dd data-delete-detail="retirementDate"></dd></div>
    </dl>
    <div class="stride-notice-actions">
        <button class="btn btn-stride-outline" type="button" data-delete-cancel><i class="bi bi-x-lg"></i> Batal</button>
        <button class="btn btn-stride-danger" id="confirmRetirementDelete" type="button"><i class="bi bi-trash3"></i> Padam Rekod</button>
    </div>
</dialog>

<?php if ($flashMessage !== '' && $flashType === 'success'): ?>
    <dialog class="stride-notice-dialog stride-notice-success" id="retirementSuccessDialog" aria-labelledby="retirementSuccessTitle" aria-describedby="retirementSuccessDescription">
        <span class="stride-notice-icon stride-notice-icon-success"><i class="bi bi-check-lg"></i></span>
        <h2 id="retirementSuccessTitle">Rekod Berjaya Dipadam</h2>
        <p id="retirementSuccessDescription">Rekod pegawai bersara telah dipadam daripada sistem.</p>
        <form method="dialog"><button class="btn btn-primary stride-notice-ok" type="submit">OK</button></form>
    </dialog>
<?php endif; ?>

<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>
