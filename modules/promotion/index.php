

<?php

// Authentication
require_once __DIR__ . '/../../auth/auth_check.php';

// Database connection
require_once __DIR__ . '/../../config/database.php';

require_once __DIR__ . '/../../includes/functions.php';

// Generate CSRF Token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// --------------------------------------------------
// 1. Dapatkan pilihan untuk dropdown filter
// --------------------------------------------------

// Senarai gred
$gradeSql = "
    SELECT gred_id, gred_code
    FROM gred
    ORDER BY gred_code ASC
";
$grades = $pdo->query($gradeSql)->fetchAll(PDO::FETCH_ASSOC);

// Senarai bahagian
$bahagianSql = "
    SELECT bahagian_id, nama_bahagian
    FROM bahagian
    ORDER BY nama_bahagian ASC
";
$bahagianList = $pdo->query($bahagianSql)->fetchAll(PDO::FETCH_ASSOC);

// Senarai lokasi penempatan aktif
$lokasiSql = "
    SELECT lokasi_penempatan_id, nama_lokasi
    FROM lokasi_penempatan
    WHERE status_aktif = 1
    ORDER BY nama_lokasi ASC
";
$lokasiList = $pdo->query($lokasiSql)->fetchAll(PDO::FETCH_ASSOC);

// Senarai status pengurusan kenaikan pangkat
$statusList = [
    'Belum Diambil Tindakan',
    'Dalam Tindakan',
    'Menunggu Tindakan Pihak Berkaitan',
    'Selesai Diuruskan',
    'Tidak Diteruskan'
];


// Senarai tahun berdasarkan tarikh kuat kuasa
$yearSql = "
    SELECT DISTINCT YEAR(effective_date) AS tahun
    FROM staff_promotion_history
    WHERE is_archived = 0
      AND effective_date IS NOT NULL
    ORDER BY tahun DESC
";
$yearList = $pdo->query($yearSql)->fetchAll(PDO::FETCH_COLUMN);


// --------------------------------------------------
// 2. Ambil nilai filter daripada URL
// --------------------------------------------------

$search = trim($_GET['search'] ?? '');
$filterGrade = $_GET['gred'] ?? '';
$filterBahagian = $_GET['bahagian'] ?? '';
$filterLokasi = $_GET['lokasi'] ?? '';
$filterTahun = $_GET['tahun'] ?? '';
$filterStatus = $_GET['status'] ?? '';


// --------------------------------------------------
// 3. Bina SQL secara dinamik
// --------------------------------------------------

$sql = "
    SELECT
        sph.promotion_id,
        sph.staff_id,
        s.full_name,
        s.no_jabatan,
        s.jawatan,
        pg.gred_code AS previous_grade,
        ng.gred_code AS new_grade,
        sph.effective_date,
        sph.proses_status,
        b.nama_bahagian,
        lp.nama_lokasi

    FROM staff_promotion_history sph

    LEFT JOIN staff s
        ON sph.staff_id = s.staff_id

    LEFT JOIN gred pg
        ON sph.previous_grade_id = pg.gred_id

    LEFT JOIN gred ng
        ON sph.new_grade_id = ng.gred_id

    LEFT JOIN staff_placement sp
        ON s.staff_id = sp.staff_id
        AND sp.end_date IS NULL

    LEFT JOIN bahagian b
        ON sp.bahagian_id = b.bahagian_id

    LEFT JOIN lokasi_penempatan lp
        ON sp.lokasi_penempatan_id = lp.lokasi_penempatan_id

    WHERE sph.is_archived = 0
";

$params = [];


// Search nama atau nombor jabatan
if ($search !== '') {
    $sql .= "
        AND (
            s.full_name LIKE :search_name
            OR s.no_jabatan LIKE :search_no
        )
    ";

    $params[':search_name'] = '%' . $search . '%';
    $params[':search_no'] = '%' . $search . '%';
}


// Filter gred semasa atau gred baharu
if ($filterGrade !== '' && ctype_digit((string) $filterGrade)) {
    $sql .= "
        AND (
            sph.previous_grade_id = :grade_previous
            OR sph.new_grade_id = :grade_new
        )
    ";

    $params[':grade_previous'] = (int) $filterGrade;
    $params[':grade_new'] = (int) $filterGrade;
}


// Filter bahagian
if ($filterBahagian !== '' && ctype_digit((string) $filterBahagian)) {
    $sql .= " AND sp.bahagian_id = :bahagian_id";
    $params[':bahagian_id'] = (int) $filterBahagian;
}


// Filter lokasi penempatan
if ($filterLokasi !== '' && ctype_digit((string) $filterLokasi)) {
    $sql .= " AND sp.lokasi_penempatan_id = :lokasi_id";
    $params[':lokasi_id'] = (int) $filterLokasi;
}


// Filter tahun
if ($filterTahun !== '' && ctype_digit((string) $filterTahun)) {
    $sql .= " AND YEAR(sph.effective_date) = :tahun";
    $params[':tahun'] = (int) $filterTahun;
}


// Filter status
if ($filterStatus !== '') {
    $sql .= " AND sph.proses_status = :status";
    $params[':status'] = $filterStatus;
}


// Susunan rekod terkini
$sql .= " ORDER BY sph.created_at DESC";


// Jalankan query
$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$promotionRecords = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalRecords = count($promotionRecords);


// --------------------------------------------------
// 4. Page configuration
// --------------------------------------------------

$pageTitle = 'Pengurusan Kenaikan Pangkat';
$currentPage = 'promotion';

// Header
require_once __DIR__ . '/../../includes/header.php';

?>

<div class="app-container">

    <!-- Sidebar -->
    <?php require_once __DIR__ . '/../../includes/sidebar.php'; ?>

    <div class="main-area">

        <!-- Navbar -->
        <?php require_once __DIR__ . '/../../includes/navbar.php'; ?>

        <main class="page-content">


            <?php if (isset($_GET['success']) && $_GET['success'] == 1): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle me-2"></i>
                    Rekod kenaikan pangkat berjaya ditambah.
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['updated']) && $_GET['updated'] == 1): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle me-2"></i>
                    Rekod kenaikan pangkat berjaya dikemaskini.
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['archived']) && $_GET['archived'] == 1): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle me-2"></i>
                    Rekod berjaya diarkibkan.
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['archive_error'])): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-circle me-2"></i>
                    Rekod gagal diarkibkan. Sila cuba lagi.
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Page Header -->
            <div class="page-header d-flex justify-content-between align-items-center">
                <div>
                    <h1>Pengurusan Kenaikan Pangkat</h1>
                    <p>Senarai rekod kenaikan pangkat pegawai STRIDE</p>
                </div>

                <div class="d-flex gap-2">

                    <a href="archived.php" class="btn btn-outline-secondary">
                        <i class="bi bi-archive me-1"></i>
                        Rekod Arkib
                    </a>

                    <a href="create.php" class="btn btn-primary">
                        <i class="bi bi-plus-lg me-1"></i>
                        Tambah Rekod
                    </a>

                </div>
            </div>

           
            <!-- Filter Section -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body">

                    <form method="GET" action="index.php" id="promotionFilterForm">

                        <!-- Search -->
                        <div class="row g-3 mb-3">
                            <div class="col-md-8">
                                <label class="form-label fw-semibold">
                                    Carian Pegawai
                                </label>

                                <input
                                    type="text"
                                    name="search"
                                    class="form-control"
                                    placeholder="Cari nama atau nombor jabatan..."
                                    value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
                                >
                            </div>

                            <div class="col-md-4 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="bi bi-search me-1"></i>
                                    Cari
                                </button>
                            </div>
                        </div>

                        <hr>

                        <!-- Filters -->
                        <div class="row g-3">

                            <!-- Gred -->
                            <div class="col-md-4 col-lg-2">
                                <label class="form-label fw-semibold">Gred</label>

                                <select name="gred" class="form-select"  onchange="this.form.submit()">
                                    <option value="">Semua Gred</option>

                                    <?php foreach ($grades as $grade): ?>
                                        <option
                                            value="<?= (int) $grade['gred_id'] ?>"
                                            <?= (string) $filterGrade === (string) $grade['gred_id'] ? 'selected' : '' ?>
                                        >
                                            <?= htmlspecialchars($grade['gred_code'], ENT_QUOTES, 'UTF-8') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Bahagian -->
                            <div class="col-md-4 col-lg-3">
                                <label class="form-label fw-semibold">Bahagian</label>

                                <select name="bahagian" class="form-select"  onchange="this.form.submit()">
                                    <option value="">Semua Bahagian</option>

                                    <?php foreach ($bahagianList as $bahagian): ?>
                                        <option
                                            value="<?= (int) $bahagian['bahagian_id'] ?>"
                                            <?= (string) $filterBahagian === (string) $bahagian['bahagian_id'] ? 'selected' : '' ?>
                                        >
                                            <?= htmlspecialchars($bahagian['nama_bahagian'], ENT_QUOTES, 'UTF-8') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Lokasi Penempatan -->
                            <div class="col-md-4 col-lg-3">
                                <label class="form-label fw-semibold">
                                    Lokasi Penempatan
                                </label>

                                <select name="lokasi" class="form-select"  onchange="this.form.submit()">
                                    <option value="">Semua Lokasi</option>

                                    <?php foreach ($lokasiList as $lokasi): ?>
                                        <option
                                            value="<?= (int) $lokasi['lokasi_penempatan_id'] ?>"
                                            <?= (string) $filterLokasi === (string) $lokasi['lokasi_penempatan_id'] ? 'selected' : '' ?>
                                        >
                                            <?= htmlspecialchars($lokasi['nama_lokasi'], ENT_QUOTES, 'UTF-8') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Tahun -->
                            <div class="col-md-4 col-lg-2">
                                <label class="form-label fw-semibold">Tahun</label>

                                <select name="tahun" class="form-select"  onchange="this.form.submit()">
                                    <option value="">Semua Tahun</option>

                                    <?php foreach ($yearList as $year): ?>
                                        <option
                                            value="<?= (int) $year ?>"
                                            <?= (string) $filterTahun === (string) $year ? 'selected' : '' ?>
                                        >
                                            <?= (int) $year ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Status -->
                            <div class="col-md-4 col-lg-2">
                                <label class="form-label fw-semibold">Status</label>

                                <select name="status" class="form-select"  onchange="this.form.submit()">
                                    <option value="">Semua Status</option>

                                    <?php foreach ($statusList as $status): ?>
                                        <option
                                            value="<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>"
                                            <?= $filterStatus === $status ? 'selected' : '' ?>
                                        >
                                            <?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                        </div>

                        <!-- Action Buttons -->
                        <div class="d-flex justify-content-end gap-2 mt-3">

                            <a href="index.php" class="btn btn-outline-secondary">
                                <i class="bi bi-arrow-counterclockwise me-1"></i>
                                Reset
                            </a>

                            

                        </div>

                    </form>

                </div>
            </div>



            <!-- Promotion List Table -->
            <div class="card border-0 shadow-sm">

                <div class="card-body">

                    <!-- Table Header -->
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold mb-0">Senarai Kenaikan Pangkat</h5>

                        <span class="text-muted small">
                            Jumlah rekod: <?= $totalRecords ?>
                        </span>
                    </div>

                    <!-- Table -->
                    <div class="table-responsive">

                        <table class="table table-hover align-middle">

                            <thead class="table-light">
                                <tr>
                                    <th>Bil.</th>
                                    <th>Nama Pegawai</th>
                                    <th>No. Jabatan</th>
                                    <th>Jawatan</th>
                                    <th>Gred Semasa</th>
                                    <th>Gred Baharu</th>
                                    <th>Tarikh Kuat Kuasa</th>
                                    <th>Status</th>
                                    <th>Tindakan</th>
                                </tr>
                            </thead>

                            
                            <tbody>

                                <?php if (!empty($promotionRecords)): ?>

                                    <?php foreach ($promotionRecords as $index => $record): ?>

                                        <tr>
                                            <td><?= $index + 1 ?></td>

                                            <td>
                                                <?= htmlspecialchars($record['full_name'] ?? '-', ENT_QUOTES, 'UTF-8') ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($record['no_jabatan'] ?? '-', ENT_QUOTES, 'UTF-8') ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($record['jawatan'] ?? '-', ENT_QUOTES, 'UTF-8') ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($record['previous_grade'] ?? '-', ENT_QUOTES, 'UTF-8') ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($record['new_grade'] ?? '-', ENT_QUOTES, 'UTF-8') ?>
                                            </td>

                                            <td>
                                                <?= !empty($record['effective_date'])
                                                    ? date('d/m/Y', strtotime($record['effective_date']))
                                                    : '-' ?>
                                            </td>

                                            <td>
                                                <?= stride_promotion_status_badge($record['proses_status'] ?? '') ?>
                                            </td>

                                            <td>
                                                <a href="view.php?id=<?= (int) $record['promotion_id'] ?>"
                                                class="btn btn-sm btn-outline-primary"
                                                title="Lihat">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                                <!-- <a href="edit.php?id=<?= $record['promotion_id'] ?>"
                                                    class="btn btn-sm btn-outline-warning"
                                                    title="Kemaskini">
                                                        <i class="bi bi-pencil-square"></i>
                                                </a> -->
                                                <a href="edit.php?id=<?= $record['promotion_id'] ?>&return=list"
                                                class="btn btn-sm btn-outline-warning"
                                                title="Kemaskini">
                                                    <i class="bi bi-pencil-square"></i>
                                                </a>

                                                <form action="archive.php" method="POST" class="d-inline"
                                                    onsubmit="return confirm('Adakah anda pasti mahu mengarkibkan rekod ini?');">

                                                    <input type="hidden" name="csrf_token"
                                                        value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                                                    <input type="hidden" name="promotion_id"
                                                        value="<?= (int) $record['promotion_id'] ?>">

                                                    <button type="submit"
                                                            class="btn btn-sm btn-outline-danger"
                                                            title="Arkibkan">
                                                        <i class="bi bi-archive"></i>
                                                    </button>

                                                </form>

                                            </td>
                                        </tr>

                                    <?php endforeach; ?>

                                <?php else: ?>

                                    <tr>
                                        <td colspan="9" class="text-center py-4 text-muted">
                                            <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                                            Tiada rekod kenaikan pangkat.
                                        </td>
                                    </tr>

                                <?php endif; ?>

                            </tbody>


                        </table>

                    </div>



                    <!-- Pagination -->
                    <div class="d-flex flex-wrap justify-content-between align-items-center mt-3">

                        <!-- Records Per Page -->
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <span class="text-muted small">Papar</span>

                            <select class="form-select form-select-sm" style="width: 75px;">
                                <option value="10">10</option>
                                <option value="25">25</option>
                                <option value="50">50</option>
                            </select>

                            <span class="text-muted small">rekod setiap halaman</span>
                        </div>

                        <!-- Page Information -->
                        <div class="text-muted small mb-2">
                            Memaparkan 1 hingga 3 daripada 3 rekod
                        </div>

                        <!-- Pagination Buttons -->
                        <nav aria-label="Promotion pagination">
                            <ul class="pagination pagination-sm mb-2">

                                <li class="page-item disabled">
                                    <a class="page-link" href="#">Previous</a>
                                </li>

                                <li class="page-item active">
                                    <a class="page-link" href="#">1</a>
                                </li>

                                <li class="page-item disabled">
                                    <a class="page-link" href="#">Next</a>
                                </li>

                            </ul>
                        </nav>

                    </div>


                </div>
            </div>




        </main>

    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const searchInput = document.querySelector('input[name="search"]');
    const filterForm = document.getElementById('promotionFilterForm');

    let searchTimeout;

    searchInput.addEventListener('input', function () {
        clearTimeout(searchTimeout);

        searchTimeout = setTimeout(function () {
            filterForm.submit();
        }, 600);
    });

});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
