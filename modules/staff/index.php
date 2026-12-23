
<?php

// Authentication
require_once __DIR__ . '/../../auth/auth_check.php';

// Helper functions
require_once __DIR__ . '/../../includes/functions.php';

// Database connection
require_once __DIR__ . '/../../config/database.php';


// ========================================
// PAGE CONFIGURATION
// ========================================

$pageTitle = 'Maklumat Pekerja';
$currentPage = 'staff';

$breadcrumbs = [
    ['label' => 'Maklumat Pekerja'],
    ['label' => 'Senarai Pekerja']
];

$pageCSS = [];
$pageJS = [];
$csrfToken = stride_csrf_token();


// ========================================
// SEARCH AND FILTER
// ========================================

$search = trim($_GET['search'] ?? '');

$cawanganId = $_GET['cawangan'] ?? '';
$bahagianId = $_GET['bahagian'] ?? '';
$gredId = $_GET['gred'] ?? '';
$kategoriId = $_GET['kategori'] ?? '';

$status = $_GET['status'] ?? 'active';


// Validate status
if (!in_array($status, ['active', 'inactive', 'all'], true)) {
    $status = 'active';
}


// ========================================
// PAGINATION
// ========================================

$perPage = 10;

$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);

$page = ($page && $page > 0) ? $page : 1;

$offset = ($page - 1) * $perPage;


// ========================================
// DROPDOWN DATA
// ========================================

// Cawangan
$stmt = $pdo->query("
    SELECT cawangan_id, nama_cawangan
    FROM cawangan
    ORDER BY nama_cawangan
");

$cawanganList = $stmt->fetchAll();


// Bahagian
$stmt = $pdo->query("
    SELECT bahagian_id, nama_bahagian
    FROM bahagian
    ORDER BY nama_bahagian
");

$bahagianList = $stmt->fetchAll();


// Gred
$stmt = $pdo->query("
    SELECT gred_id, gred_code, gred_name
    FROM gred
    WHERE status_aktif = 1
    ORDER BY gred_code
");

$gredList = $stmt->fetchAll();


// Kategori Pegawai
$stmt = $pdo->query("
    SELECT kategori_pegawai_id, nama_kategori
    FROM kategori_pegawai
    WHERE status_aktif = 1
    ORDER BY nama_kategori
");

$kategoriList = $stmt->fetchAll();


// ========================================
// BUILD QUERY CONDITIONS
// ========================================

$where = [];
$params = [];

// Kecualikan MySTEP, Protégé dan Latihan Industri
$where[] = "(
    s.status_lantikan_id IS NULL
    OR s.status_lantikan_id NOT IN (2, 3, 7)
)";


// Search
if ($search !== '') {

    $where[] = "(
        s.full_name LIKE :search_name
        OR s.ic_number LIKE :search_ic
        OR s.no_jabatan LIKE :search_jabatan
    )";

    $searchValue = "%{$search}%";

    $params['search_name'] = $searchValue;
    $params['search_ic'] = $searchValue;
    $params['search_jabatan'] = $searchValue;
}


// Filter status
if ($status === 'active') {

    $where[] = "s.is_active = 1";

} elseif ($status === 'inactive') {

    $where[] = "s.is_active = 0";

}


// Filter cawangan
if ($cawanganId !== '' && ctype_digit((string) $cawanganId)) {

    $where[] = "sp.cawangan_id = :cawangan";

    $params['cawangan'] = (int) $cawanganId;

}


// Filter bahagian
if ($bahagianId !== '' && ctype_digit((string) $bahagianId)) {

    $where[] = "sp.bahagian_id = :bahagian";

    $params['bahagian'] = (int) $bahagianId;

}


// Filter gred
if ($gredId !== '' && ctype_digit((string) $gredId)) {

    $where[] = "s.gred_id = :gred";

    $params['gred'] = (int) $gredId;

}


// Filter kategori
if ($kategoriId !== '' && ctype_digit((string) $kategoriId)) {

    $where[] = "s.kategori_pegawai_id = :kategori";

    $params['kategori'] = (int) $kategoriId;

}


$whereSQL = '';

if (!empty($where)) {
    $whereSQL = 'WHERE ' . implode(' AND ', $where);
}


// ========================================
// TOTAL RECORDS
// ========================================

$countSQL = "
    SELECT COUNT(DISTINCT s.staff_id)

    FROM staff s

    LEFT JOIN staff_placement sp
        ON sp.staff_id = s.staff_id
        AND sp.end_date IS NULL

    $whereSQL
";

$stmt = $pdo->prepare($countSQL);
$stmt->execute($params);

$totalRecords = (int) $stmt->fetchColumn();

$totalPages = max(1, (int) ceil($totalRecords / $perPage));


// Keep requested page within valid range
if ($page > $totalPages) {
    $page = $totalPages;
    $offset = ($page - 1) * $perPage;
}


// ========================================
// GET STAFF RECORDS
// ========================================

$sql = "
    SELECT DISTINCT

        s.staff_id,
        s.record_status,
        s.staff_code,
        s.full_name,
        s.no_jabatan,
        s.ic_number,
        s.jawatan,
        s.is_active,

        g.gred_code,
        g.gred_name,

        kp.nama_kategori,

        c.nama_cawangan,
        b.nama_bahagian

    FROM staff s

    LEFT JOIN gred g
        ON g.gred_id = s.gred_id

    LEFT JOIN kategori_pegawai kp
        ON kp.kategori_pegawai_id = s.kategori_pegawai_id

    LEFT JOIN staff_placement sp
        ON sp.staff_id = s.staff_id
        AND sp.end_date IS NULL

    LEFT JOIN cawangan c
        ON c.cawangan_id = sp.cawangan_id

    LEFT JOIN bahagian b
        ON b.bahagian_id = sp.bahagian_id

    $whereSQL

    ORDER BY s.full_name ASC

    LIMIT $perPage OFFSET $offset
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$staffList = $stmt->fetchAll();


// ========================================
// PAGINATION URL
// ========================================

function staffPageUrl($pageNumber)
{
    $query = $_GET;
    $query['page'] = $pageNumber;

    return '?' . http_build_query($query);
}


// ========================================
// HEADER
// ========================================

require_once __DIR__ . '/../../includes/header.php';

?>

<div class="app-container">

    <?php require_once __DIR__ . '/../../includes/sidebar.php'; ?>

    <div class="main-area">

        <?php require_once __DIR__ . '/../../includes/navbar.php'; ?>

        <main class="page-content">

            <?php require_once __DIR__ . '/../../includes/breadcrumbs.php'; ?>

            <?php if (($_GET['success'] ?? '') === 'deactivated'): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle me-2"></i>
                    Pekerja berjaya dinyahaktifkan.
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>

                <?php elseif (($_GET['success'] ?? '') === 'activated'): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle me-2"></i>
                    Pekerja berjaya diaktifkan semula.
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>

            <?php elseif (
                in_array($_GET['error'] ?? '', ['deactivation_failed', 'activation_failed'], true)
            ): ?>

                <div class="alert alert-danger alert-dismissible fade show" role="alert">

                    <?php if (($_GET['error'] ?? '') === 'activation_failed'): ?>

                        Pekerja tidak berjaya diaktifkan semula. Sila cuba lagi.

                    <?php else: ?>

                        Pekerja tidak berjaya dinyahaktifkan. Sila cuba lagi.

                    <?php endif; ?>

                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>

                </div>
            <?php endif; ?>


            <!-- PAGE HEADER -->

            <div class="page-header d-flex justify-content-between align-items-center flex-wrap gap-3">

                <div>
                    <h1 class="page-title">Maklumat Pekerja</h1>

                    <p class="page-subtitle">
                        Senarai Pegawai
                    </p>
                </div>

                <a href="<?= $baseUrl ?>/modules/staff/add.php"
                   class="btn btn-primary">

                    <i class="bi bi-plus-lg"></i>
                    Tambah Pekerja

                </a>

            </div>


            <!-- SEARCH AND FILTER -->

            <div class="stride-card mb-4">

                <div class="stride-card-body">

                    <form method="GET" action="index.php">

                        <!-- SEARCH -->

                        <div class="mb-3">

                            <div class="input-group">

                                <span class="input-group-text">
                                    <i class="bi bi-search"></i>
                                </span>

                                <input
                                    type="text"
                                    name="search"
                                    class="form-control"
                                    placeholder="Cari nama/No.K/P/ No. Jabatan..."
                                    value="<?= stride_escape($search) ?>"
                                >

                            </div>

                        </div>


                        <!-- FILTERS -->

                        <div class="row g-2">

                            <div class="col-md-3">

                                <select name="cawangan" class="form-select">

                                    <option value="">Semua Cawangan</option>

                                    <?php foreach ($cawanganList as $item): ?>

                                        <option
                                            value="<?= $item['cawangan_id'] ?>"
                                            <?= (string) $cawanganId === (string) $item['cawangan_id'] ? 'selected' : '' ?>
                                        >
                                            <?= stride_escape($item['nama_cawangan']) ?>
                                        </option>

                                    <?php endforeach; ?>

                                </select>

                            </div>


                            <div class="col-md-3">

                                <select name="bahagian" class="form-select">

                                    <option value="">Semua Bahagian</option>

                                    <?php foreach ($bahagianList as $item): ?>

                                        <option
                                            value="<?= $item['bahagian_id'] ?>"
                                            <?= (string) $bahagianId === (string) $item['bahagian_id'] ? 'selected' : '' ?>
                                        >
                                            <?= stride_escape($item['nama_bahagian']) ?>
                                        </option>

                                    <?php endforeach; ?>

                                </select>

                            </div>


                            <div class="col-md-2">

                                <select name="gred" class="form-select">

                                    <option value="">Semua Gred</option>

                                    <?php foreach ($gredList as $item): ?>

                                        <option
                                            value="<?= $item['gred_id'] ?>"
                                            <?= (string) $gredId === (string) $item['gred_id'] ? 'selected' : '' ?>
                                        >
                                            <?= stride_escape($item['gred_code']) ?>
                                        </option>

                                    <?php endforeach; ?>

                                </select>

                            </div>


                            <div class="col-md-2">

                                <select name="kategori" class="form-select">

                                    <option value="">Semua Kategori</option>

                                    <?php foreach ($kategoriList as $item): ?>

                                        <option
                                            value="<?= $item['kategori_pegawai_id'] ?>"
                                            <?= (string) $kategoriId === (string) $item['kategori_pegawai_id'] ? 'selected' : '' ?>
                                        >
                                            <?= stride_escape($item['nama_kategori']) ?>
                                        </option>

                                    <?php endforeach; ?>

                                </select>

                            </div>


                            <div class="col-md-2">

                                <select name="status" class="form-select">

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


                        <!-- FILTER BUTTONS -->

                        <div class="d-flex gap-2 mt-3">

                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-funnel"></i>
                                Tapis
                            </button>

                            <a href="index.php" class="btn btn-outline-secondary">
                                Reset
                            </a>

                        </div>

                    </form>

                </div>

            </div>


            <!-- STAFF TABLE -->

            <div class="stride-card">

                <div class="stride-card-body">

                    <div class="table-responsive">

                        <table class="table table-hover align-middle">

                            <thead class="table-light">

                                <tr>
                                    <th>Bil.</th>
                                    <th>Kod Staf</th>
                                    <th>Nama Mengikut Kad Pengenalan</th>
                                    <th>No. Jabatan</th>
                                    <th>No. K/P</th>
                                    <th>Jawatan</th>
                                    <th>Gred</th>
                                    <th>Status</th>
                                    <th class="text-center">Tindakan</th>
                                </tr>

                            </thead>

                            <tbody>

                                <?php if (empty($staffList)): ?>

                                    <tr>
                                        <td colspan="9" class="text-center py-4">
                                            Tiada rekod pekerja dijumpai.
                                        </td>
                                    </tr>

                                <?php else: ?>

                                    <?php foreach ($staffList as $index => $staff): ?>

                                        <tr>

                                            <td>
                                                <?= $offset + $index + 1 ?>
                                            </td>

                                            <td>
                                                <?= stride_escape($staff['staff_code'] ?? '-') ?>
                                            </td>

                                            <td>
                                                <?= stride_escape($staff['full_name'] ?? '-') ?>
                                            </td>

                                            <td>
                                                <?= stride_escape($staff['no_jabatan'] ?? '-') ?>
                                            </td>

                                            <td>
                                                <?= stride_escape($staff['ic_number'] ?? '-') ?>
                                            </td>

                                            <td>
                                                <?= stride_escape($staff['jawatan'] ?? '-') ?>
                                            </td>

                                            <td>
                                                <?= stride_escape($staff['gred_code'] ?? '-') ?>
                                            </td>

                                            <td>

                                                <?php if ((int) $staff['is_active'] === 1): ?>

                                                    <span class="badge bg-success">
                                                        Aktif
                                                    </span>

                                                <?php else: ?>

                                                    <span class="badge bg-secondary">
                                                        Tidak Aktif
                                                    </span>

                                                <?php endif; ?>

                                            </td>

                                            <td class="text-center">

                                                <div class="d-flex justify-content-center gap-2">

                                                            <?php if ($staff['record_status'] === 'draft'): ?>

                                                                <!-- Sambung Draft -->
                                                                <a
                                                                    href="<?= $baseUrl ?>/modules/staff/add.php?staff_id=<?= (int) $staff['staff_id'] ?>"
                                                                    class="btn btn-sm btn-warning"
                                                                    title="Sambung Rekod Draft"
                                                                >
                                                                    <i class="bi bi-pencil-square"></i>
                                                                    Sambung
                                                                </a>

                                                            <?php else: ?>

                                                                <!-- Lihat -->
                                                                <a
                                                                    href="<?= $baseUrl ?>/modules/staff/view.php?id=<?= (int) $staff['staff_id'] ?>"
                                                                    class="btn btn-sm btn-outline-primary"
                                                                    title="Lihat Maklumat"
                                                                >
                                                                    <i class="bi bi-eye"></i>
                                                                </a>

                                                                <!-- Sunting -->
                                                                <a
                                                                    href="<?= $baseUrl ?>/modules/staff/add.php?staff_id=<?= (int) $staff['staff_id'] ?>&mode=edit"
                                                                    class="btn btn-sm btn-outline-secondary"
                                                                    title="Sunting Maklumat"
                                                                >
                                                                    <i class="bi bi-pencil"></i>
                                                                </a>

                                                            <?php endif; ?>

                                                            <!-- Butang Nyahaktif / Aktifkan Semula -->
                                                            <?php if ($staff['record_status'] !== 'draft'): ?>

                                                                <?php if ((int) $staff['is_active'] === 1): ?>

                                                                    <button
                                                                        type="button"
                                                                        class="btn btn-sm btn-outline-danger"
                                                                        data-bs-toggle="modal"
                                                                        data-bs-target="#deactivateModal<?= (int) $staff['staff_id'] ?>"
                                                                        title="Nyahaktif Pekerja"
                                                                    >
                                                                        <i class="bi bi-person-x"></i>
                                                                    </button>

                                                                <?php else: ?>

                                                                    <button
                                                                        type="button"
                                                                        class="btn btn-sm btn-outline-success"
                                                                        data-bs-toggle="modal"
                                                                        data-bs-target="#activateModal<?= (int) $staff['staff_id'] ?>"
                                                                        title="Aktifkan Semula"
                                                                    >
                                                                        <i class="bi bi-person-check"></i>
                                                                    </button>

                                                                <?php endif; ?>

                                                            <?php endif; ?>

                                                        </div>

                                            </td>

                                        </tr>

                                        <?php if ((int) $staff['is_active'] === 1): ?>

                                    <div
                                        class="modal fade"
                                        id="deactivateModal<?= (int) $staff['staff_id'] ?>"
                                        tabindex="-1"
                                        aria-hidden="true"
                                    >
                                        <div class="modal-dialog modal-dialog-centered">

                                            <div class="modal-content">

                                                <form
                                                    method="POST"
                                                    action="<?= $baseUrl ?>/modules/staff/process/destroy.php"
                                                >

                                                    <div class="modal-header">
                                                        <h5 class="modal-title">
                                                            <i class="bi bi-person-x text-danger me-2"></i>
                                                            Nyahaktif Pekerja
                                                        </h5>

                                                        <button
                                                            type="button"
                                                            class="btn-close"
                                                            data-bs-dismiss="modal"
                                                        ></button>
                                                    </div>

                                                    <div class="modal-body">

                                                        <p>
                                                            Adakah anda pasti ingin menyahaktifkan pekerja ini?
                                                        </p>

                                                        <p class="fw-semibold">
                                                            <?= stride_escape($staff['full_name']) ?>
                                                        </p>

                                                        <input
                                                            type="hidden"
                                                            name="staff_id"
                                                            value="<?= (int) $staff['staff_id'] ?>"
                                                        >

                                                        <input
                                                            type="hidden"
                                                            name="csrf_token"
                                                            value="<?= stride_escape($csrfToken) ?>"
                                                        >

                                                        <div class="mb-3">

                                                            <label class="form-label">
                                                                Sebab Nyahaktif
                                                                <span class="text-danger">*</span>
                                                            </label>

                                                            <textarea
                                                                name="deactivation_reason"
                                                                class="form-control"
                                                                rows="3"
                                                                required
                                                                maxlength="2000"
                                                                placeholder="Masukkan sebab pekerja dinyahaktifkan..."
                                                            ></textarea>

                                                        </div>

                                                        <div class="alert alert-warning small mb-0">
                                                            <i class="bi bi-exclamation-triangle me-1"></i>
                                                            Rekod pekerja tidak akan dipadam daripada database.
                                                        </div>

                                                    </div>

                                                    <div class="modal-footer">

                                                        <button
                                                            type="button"
                                                            class="btn btn-outline-secondary"
                                                            data-bs-dismiss="modal"
                                                        >
                                                            Batal
                                                        </button>

                                                        <button type="submit" class="btn btn-danger">
                                                            <i class="bi bi-person-x me-1"></i>
                                                            Sahkan Nyahaktif
                                                        </button>

                                                    </div>

                                                </form>

                                            </div>

                                        </div>
                                    </div>

                                    <?php endif; ?>


                                        <?php if ((int) $staff['is_active'] === 0): ?>

                                        <div
                                            class="modal fade"
                                            id="activateModal<?= (int) $staff['staff_id'] ?>"
                                            tabindex="-1"
                                            aria-hidden="true"
                                        >
                                            <div class="modal-dialog modal-dialog-centered">
                                                <div class="modal-content">

                                                    <form
                                                        method="POST"
                                                        action="<?= $baseUrl ?>/modules/staff/process/activate.php"
                                                    >

                                                        <div class="modal-header">
                                                            <h5 class="modal-title">
                                                                <i class="bi bi-person-check text-success me-2"></i>
                                                                Aktifkan Semula Pekerja
                                                            </h5>

                                                            <button
                                                                type="button"
                                                                class="btn-close"
                                                                data-bs-dismiss="modal"
                                                            ></button>
                                                        </div>

                                                        <div class="modal-body">

                                                            <p>
                                                                Adakah anda pasti ingin mengaktifkan semula pekerja ini?
                                                            </p>

                                                            <p class="fw-semibold mb-0">
                                                                <?= stride_escape($staff['full_name']) ?>
                                                            </p>

                                                            <input
                                                                type="hidden"
                                                                name="staff_id"
                                                                value="<?= (int) $staff['staff_id'] ?>"
                                                            >

                                                            <input
                                                                type="hidden"
                                                                name="csrf_token"
                                                                value="<?= stride_escape($csrfToken) ?>"
                                                            >

                                                        </div>

                                                        <div class="modal-footer">

                                                            <button
                                                                type="button"
                                                                class="btn btn-outline-secondary"
                                                                data-bs-dismiss="modal"
                                                            >
                                                                Batal
                                                            </button>

                                                            <button type="submit" class="btn btn-success">
                                                                <i class="bi bi-check-circle me-1"></i>
                                                                Ya, Aktifkan
                                                            </button>

                                                        </div>

                                                    </form>

                                                </div>
                                            </div>
                                        </div>

                                        <?php endif; ?>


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
                                <?= $offset + 1 ?>
                                -
                                <?= min($offset + $perPage, $totalRecords) ?>

                                daripada
                                <?= number_format($totalRecords) ?>
                                rekod

                            <?php else: ?>

                                Tiada rekod

                            <?php endif; ?>

                        </div>


                        <!-- PAGINATION -->

                        <?php if ($totalPages > 1): ?>

                            <nav aria-label="Staff pagination">

                                <ul class="pagination pagination-sm mb-0">

                                    <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">

                                        <a class="page-link"
                                           href="<?= staffPageUrl(max(1, $page - 1)) ?>">
                                            &laquo;
                                        </a>

                                    </li>


                                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>

                                        <li class="page-item <?= $page === $i ? 'active' : '' ?>">

                                            <a class="page-link"
                                               href="<?= staffPageUrl($i) ?>">
                                                <?= $i ?>
                                            </a>

                                        </li>

                                    <?php endfor; ?>


                                    <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">

                                        <a class="page-link"
                                           href="<?= staffPageUrl(min($totalPages, $page + 1)) ?>">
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


<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
