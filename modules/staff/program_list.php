<?php

// Authentication
require_once __DIR__ . '/../../auth/auth_check.php';

// Helper functions
require_once __DIR__ . '/../../includes/functions.php';

// Database connection
require_once __DIR__ . '/../../config/database.php';

/* ========================================
   PAGE CONFIGURATION
======================================== */

$pageTitle = 'Senarai MySTEP / Protégé / Intern';
$currentPage = 'staff-programs';

$breadcrumbs = [
    ['label' => 'Maklumat Pekerja', 'url' => 'index.php'],
    ['label' => 'Senarai MySTEP / Protégé / Intern']
];

$pageCSS = [];
$pageJS = [];
$csrfToken = stride_csrf_token();

/* ========================================
   SEARCH AND FILTER
======================================== */

$search = trim($_GET['search'] ?? '');
$programId = $_GET['program'] ?? '';
$locationId = $_GET['location'] ?? '';
$status = $_GET['status'] ?? 'active';

if (!in_array($status, ['active', 'inactive', 'all'], true)) {
    $status = 'active';
}

/* ========================================
   PAGINATION
======================================== */

$perPage = 10;
$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
$page = ($page && $page > 0) ? $page : 1;
$offset = ($page - 1) * $perPage;

/* ========================================
   PROGRAM DROPDOWN
======================================== */

$stmt = $pdo->query("
    SELECT status_lantikan_id, nama_status
    FROM status_lantikan
    WHERE status_lantikan_id IN (2, 3, 7)
    ORDER BY nama_status
");
$programList = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Lokasi penempatan dropdown
$stmt = $pdo->query("
    SELECT lokasi_penempatan_id, nama_lokasi
    FROM lokasi_penempatan
    WHERE status_aktif = 1
    ORDER BY nama_lokasi ASC
");
$locationList = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* ========================================
   BUILD QUERY CONDITIONS
======================================== */

$where = [
    "s.record_status = 'completed'",
    "s.status_lantikan_id IN (2, 3, 7)",
    "sa.appointment_id IS NOT NULL"
];

$params = [];

if ($search !== '') {
    $where[] = "(
        s.full_name LIKE :search_name
        OR s.ic_number LIKE :search_ic
        OR s.no_jabatan LIKE :search_jabatan
        OR sa.nama_program LIKE :search_program
        OR sa.jawatan LIKE :search_jawatan
    )";

    $searchValue = "%{$search}%";
    $params['search_name'] = $searchValue;
    $params['search_ic'] = $searchValue;
    $params['search_jabatan'] = $searchValue;
    $params['search_program'] = $searchValue;
    $params['search_jawatan'] = $searchValue;
}

if ($programId !== '' && ctype_digit((string) $programId)) {
    $where[] = "s.status_lantikan_id = :program";
    $params['program'] = (int) $programId;
}

if ($locationId !== '' && ctype_digit((string) $locationId)) {
    $where[] = "sp.lokasi_penempatan_id = :location";
    $params['location'] = (int) $locationId;
}

if ($status === 'active') {
    $where[] = "s.is_active = 1";
} elseif ($status === 'inactive') {
    $where[] = "s.is_active = 0";
}

$whereSQL = 'WHERE ' . implode(' AND ', $where);

// Ambil penempatan terkini bagi setiap staf
$placementJoin = "
    LEFT JOIN (
        SELECT sp1.*
        FROM staff_placement sp1
        INNER JOIN (
            SELECT staff_id, MAX(placement_id) AS latest_placement_id
            FROM staff_placement
            GROUP BY staff_id
        ) latest_placement
            ON latest_placement.latest_placement_id = sp1.placement_id
    ) sp ON sp.staff_id = s.staff_id
";

/*
 * Ambil satu rekod lantikan aktif yang paling terkini bagi setiap staf.
 * Struktur medan berdasarkan proses simpan lantikan:
 * nama_program, jawatan, tarikh_mula, tarikh_tamat dan status_lantikan.
 */
$appointmentJoin = "
    LEFT JOIN (
        SELECT sa1.*
        FROM staff_appointment sa1
        INNER JOIN (
            SELECT staff_id, MAX(appointment_id) AS latest_appointment_id
            FROM staff_appointment
            WHERE status_lantikan = 'Aktif'
            GROUP BY staff_id
        ) latest
            ON latest.latest_appointment_id = sa1.appointment_id
    ) sa
        ON sa.staff_id = s.staff_id
";

/* ========================================
   TOTAL RECORDS
======================================== */

$countSQL = "
    SELECT COUNT(DISTINCT s.staff_id)
    FROM staff s
    $appointmentJoin
    $placementJoin
    $whereSQL
";

$stmt = $pdo->prepare($countSQL);
$stmt->execute($params);
$totalRecords = (int) $stmt->fetchColumn();

$totalPages = max(1, (int) ceil($totalRecords / $perPage));

if ($page > $totalPages) {
    $page = $totalPages;
    $offset = ($page - 1) * $perPage;
}

/* ========================================
   GET STAFF RECORDS
======================================== */

$sql = "
    SELECT
        s.staff_id,
        s.record_status,
        s.full_name,
        s.no_jabatan,
        s.ic_number,
        s.is_active,
        s.status_lantikan_id,
        sl.nama_status AS nama_program,
        sa.nama_program AS nama_program_rekod,
        sa.jawatan AS jawatan_program,
        sa.tarikh_mula,
        sa.tarikh_tamat,
        sa.status_lantikan AS status_rekod_lantikan,
        lp.nama_lokasi

    FROM staff s

        LEFT JOIN status_lantikan sl
            ON sl.status_lantikan_id = s.status_lantikan_id

        $appointmentJoin

        $placementJoin

        LEFT JOIN lokasi_penempatan lp
            ON lp.lokasi_penempatan_id = sp.lokasi_penempatan_id

        $whereSQL

        ORDER BY s.full_name ASC

    LIMIT $perPage OFFSET $offset
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$staffList = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* ========================================
   PAGINATION URL
======================================== */

function programPageUrl($pageNumber)
{
    $query = $_GET;
    $query['page'] = $pageNumber;

    return '?' . http_build_query($query);
}

/* ========================================
   HEADER
======================================== */

require_once __DIR__ . '/../../includes/header.php';

?>

<div class="app-container">

    <?php require_once __DIR__ . '/../../includes/sidebar.php'; ?>

    <div class="main-area">

        <?php require_once __DIR__ . '/../../includes/navbar.php'; ?>

        <main class="page-content">

            <?php require_once __DIR__ . '/../../includes/breadcrumbs.php'; ?>

            <!-- PAGE HEADER -->

            <div class="page-header d-flex justify-content-between align-items-center flex-wrap gap-3">

                <div>
                    <h1 class="page-title">Maklumat Pekerja</h1>
                    <p class="page-subtitle">Senarai MySTEP / Protégé / Intern</p>
                </div>

                <a href="<?= $baseUrl ?>/modules/staff/add.php" class="btn btn-primary">
                    <i class="bi bi-plus-lg"></i>
                    Tambah Pekerja
                </a>

            </div>

            <!-- SEARCH AND FILTER -->

            <div class="stride-card mb-4">

                <div class="stride-card-body">

                    <form method="GET" action="program_list.php">

                        <div class="mb-3">
                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="bi bi-search"></i>
                                </span>

                                <input
                                    type="text"
                                    name="search"
                                    class="form-control"
                                    placeholder="Cari nama/No. K/P/No. Jabatan..."
                                    value="<?= stride_escape($search) ?>"
                                >
                            </div>
                        </div>

                        <div class="row g-2">

                            <div class="col-md-4">
                                <select name="location" class="form-select auto-filter">
                                    <option value="">Semua Lokasi Penempatan</option>
                                    <?php foreach ($locationList as $item): ?>
                                        <option
                                            value="<?= (int) $item['lokasi_penempatan_id'] ?>"
                                            <?= (string) $locationId === (string) $item['lokasi_penempatan_id'] ? 'selected' : '' ?>
                                        >
                                            <?= stride_escape($item['nama_lokasi']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-md-4">
                                <select name="program" class="form-select auto-filter">
                                    <option value="">Semua Program</option>

                                    <?php foreach ($programList as $item): ?>
                                        <option
                                            value="<?= (int) $item['status_lantikan_id'] ?>"
                                            <?= (string) $programId === (string) $item['status_lantikan_id'] ? 'selected' : '' ?>
                                        >
                                            <?= stride_escape($item['nama_status']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-md-4">
                                <select name="status" class="form-select auto-filter">
                                    <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>
                                        Aktif
                                    </option>
                                    <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>
                                        Tidak Aktif
                                    </option>
                                    <option value="all" <?= $status === 'all' ? 'selected' : '' ?>>
                                        Semua Status
                                    </option>
                                </select>
                            </div>

                        </div>

                        <div class="mt-3">
                            <a href="program_list.php" class="btn btn-outline-secondary btn-sm">
                                Reset Filter
                            </a>
                        </div>

                    </form>

                </div>

            </div>

            <!-- PROGRAM STAFF TABLE -->

            <div class="stride-card">

                <div class="stride-card-body">

                    <div class="table-responsive">

                        <table class="table table-hover align-middle">

                            <thead class="table-light">
                                <tr>
                                    <th>Bil.</th>
                                    <th>Nama Mengikut Kad Pengenalan</th>
                                    <th>No. Jabatan</th>
                                    <th>Program</th>
                                    <th>Lokasi Penempatan</th>
                                    <th>Jawatan</th>
                                    <th>Tarikh Mula</th>
                                    <th>Tarikh Tamat</th>
                                    <th>Status</th>
                                    <th class="text-center">Tindakan</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php if (empty($staffList)): ?>

                                    <tr>
                                        <td colspan="10" class="text-center py-4">
                                            Tiada rekod MySTEP, Protégé atau Intern dijumpai.
                                        </td>
                                    </tr>

                                <?php else: ?>

                                    <?php foreach ($staffList as $index => $staff): ?>

                                        <tr>
                                            <td><?= $offset + $index + 1 ?></td>

                                            <td>
                                                <?= stride_escape($staff['full_name'] ?? '-') ?>
                                            </td>

                                            <td>
                                                <?= stride_escape($staff['no_jabatan'] ?? '-') ?>
                                            </td>

                                            <td>
                                                <?= stride_escape($staff['nama_program_rekod'] ?: ($staff['nama_program'] ?? '-')) ?>
                                            </td>

                                            <td>
                                                <?= stride_escape($staff['nama_lokasi'] ?? '-') ?>
                                            </td>

                                            <td>
                                                <?= stride_escape($staff['jawatan_program'] ?? '-') ?>
                                            </td>

                                            <td>
                                                <?= !empty($staff['tarikh_mula']) ? date('d/m/Y', strtotime($staff['tarikh_mula'])) : '-' ?>
                                            </td>

                                            <td>
                                                <?= !empty($staff['tarikh_tamat']) ? date('d/m/Y', strtotime($staff['tarikh_tamat'])) : '-' ?>
                                            </td>

                                            <td>
                                                <?php if ((int) $staff['is_active'] === 1): ?>
                                                    <span class="badge bg-success">Aktif</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">Tidak Aktif</span>
                                                <?php endif; ?>
                                            </td>

                                            <td class="text-center">
                                                <div class="d-flex justify-content-center gap-2">

                                                    <a
                                                        href="<?= $baseUrl ?>/modules/staff/view.php?id=<?= (int) $staff['staff_id'] ?>&from=program"
                                                        class="btn btn-sm btn-outline-primary"
                                                        title="Lihat Maklumat"
                                                    >
                                                        <i class="bi bi-eye"></i>
                                                    </a>

                                                    <a
                                                        href="<?= $baseUrl ?>/modules/staff/add.php?staff_id=<?= (int) $staff['staff_id'] ?>&mode=edit"
                                                        class="btn btn-sm btn-outline-secondary"
                                                        title="Sunting Maklumat"
                                                    >
                                                        <i class="bi bi-pencil"></i>
                                                    </a>

                                                </div>
                                            </td>
                                        </tr>

                                    <?php endforeach; ?>

                                <?php endif; ?>

                            </tbody>

                        </table>

                    </div>

                    <!-- TABLE FOOTER -->

                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mt-3">

                        <div class="text-muted small">

                            <?php if ($totalRecords > 0): ?>
                                Menunjukkan
                                <?= $offset + 1 ?> -
                                <?= min($offset + $perPage, $totalRecords) ?>
                                daripada
                                <?= number_format($totalRecords) ?>
                                rekod
                            <?php else: ?>
                                Tiada rekod
                            <?php endif; ?>

                        </div>

                        <?php if ($totalPages > 1): ?>

                            <nav aria-label="Program staff pagination">

                                <ul class="pagination pagination-sm mb-0">

                                    <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                                        <a class="page-link" href="<?= programPageUrl(max(1, $page - 1)) ?>">
                                            &laquo;
                                        </a>
                                    </li>

                                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                        <li class="page-item <?= $page === $i ? 'active' : '' ?>">
                                            <a class="page-link" href="<?= programPageUrl($i) ?>">
                                                <?= $i ?>
                                            </a>
                                        </li>
                                    <?php endfor; ?>

                                    <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                                        <a class="page-link" href="<?= programPageUrl(min($totalPages, $page + 1)) ?>">
                                            &raquo;
                                        </a>
                                    </li>

                                </ul>

                            </nav>

                        <?php endif; ?>

                    </div>

                </div>

            </div>

        </main>

    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.querySelector('form[action="program_list.php"]');
    if (!form) return;

    // Dropdown: submit automatically when selection changes.
    form.querySelectorAll('.auto-filter').forEach(function (select) {
        select.addEventListener('change', function () {
            const pageInput = form.querySelector('input[name="page"]');
            if (pageInput) pageInput.remove();
            form.submit();
        });
    });

    // Search: wait briefly after typing before submitting.
    const searchInput = form.querySelector('input[name="search"]');
    let searchTimer;

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(function () {
                const pageInput = form.querySelector('input[name="page"]');
                if (pageInput) pageInput.remove();
                form.submit();
            }, 500);
        });
    }
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
