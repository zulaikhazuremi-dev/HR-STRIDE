
<?php


// Authentication
require_once __DIR__ . '/../../auth/auth_check.php';

// Database connection
require_once __DIR__ . '/../../config/database.php';

// Generate CSRF Token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Get promotion records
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
        sph.proses_status

    FROM staff_promotion_history sph

    LEFT JOIN staff s
        ON sph.staff_id = s.staff_id

    LEFT JOIN gred pg
        ON sph.previous_grade_id = pg.gred_id

    LEFT JOIN gred ng
        ON sph.new_grade_id = ng.gred_id

    WHERE sph.is_archived = 0


    ORDER BY sph.created_at DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute();

$promotionRecords = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalRecords = count($promotionRecords);


// Page configuration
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

                    <div class="row g-3">

                        <div class="col-md-2">
                            <label class="form-label fw-semibold">Gred</label>
                            <select class="form-select" name="gred">
                                <option value="">Semua Gred</option>
                            </select>
                        </div>

                        <div class="col-md-2">
                            <label class="form-label fw-semibold">Bahagian</label>
                            <select class="form-select" name="bahagian">
                                <option value="">Semua Bahagian</option>
                            </select>
                        </div>

                        <div class="col-md-2">
                            <label class="form-label fw-semibold">Cawangan</label>
                            <select class="form-select" name="cawangan">
                                <option value="">Semua Cawangan</option>
                            </select>
                        </div>

                        <div class="col-md-2">
                            <label class="form-label fw-semibold">Tahun</label>
                            <select class="form-select" name="tahun">
                                <option value="">Semua Tahun</option>
                            </select>
                        </div>

                        <div class="col-md-2">
                            <label class="form-label fw-semibold">Status</label>
                            <select class="form-select" name="status">
                                <option value="">Semua Status</option>
                            </select>
                        </div>

                        <div class="col-md-2 d-flex align-items-end">
                            <button type="button" class="btn btn-primary w-100">
                                <i class="bi bi-search me-1"></i>
                                Cari
                            </button>
                        </div>

                    </div>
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
                                                <?= htmlspecialchars($record['proses_status'] ?? '-', ENT_QUOTES, 'UTF-8') ?>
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

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
