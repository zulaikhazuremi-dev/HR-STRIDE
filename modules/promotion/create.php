
<?php

// Authentication
require_once __DIR__ . '/../../auth/auth_check.php';

// Database connection
require_once __DIR__ . '/../../config/database.php';

require_once __DIR__ . '/../../includes/audit.php';

// Generate CSRF Token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}


// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Validate CSRF Token
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        die('Invalid CSRF Token.');
    }

    // Get form data
    $staff_id = (int) $_POST['staff_id'];

    $promotion_type = $_POST['promotion_type'] ?: null;
    $previous_grade_id = !empty($_POST['previous_grade_id'])
        ? (int) $_POST['previous_grade_id'] : null;
    $new_grade_id = !empty($_POST['new_grade_id'])
        ? (int) $_POST['new_grade_id'] : null;

    $promotion_scheme = $_POST['promotion_scheme'] ?: null;
    $effective_date = $_POST['effective_date'] ?: null;
    $reference_number = $_POST['reference_number'] ?: null;
    $proses_status = $_POST['proses_status'] ?: null;
    $review_date = $_POST['review_date'] ?: null;
    $approval_date = $_POST['approval_date'] ?: null;
    $catatan = $_POST['catatan'] ?: null;

    // Validate required field
    if ($staff_id <= 0) {
        die('Sila pilih pegawai.');
    }

    try {

        $sql = "INSERT INTO staff_promotion_history (
                    staff_id,
                    promotion_type,
                    previous_grade_id,
                    new_grade_id,
                    promotion_scheme,
                    effective_date,
                    reference_number,
                    proses_status,
                    review_date,
                    approval_date,
                    catatan
                ) VALUES (
                    :staff_id,
                    :promotion_type,
                    :previous_grade_id,
                    :new_grade_id,
                    :promotion_scheme,
                    :effective_date,
                    :reference_number,
                    :proses_status,
                    :review_date,
                    :approval_date,
                    :catatan
                )";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            ':staff_id' => $staff_id,
            ':promotion_type' => $promotion_type,
            ':previous_grade_id' => $previous_grade_id,
            ':new_grade_id' => $new_grade_id,
            ':promotion_scheme' => $promotion_scheme,
            ':effective_date' => $effective_date,
            ':reference_number' => $reference_number,
            ':proses_status' => $proses_status,
            ':review_date' => $review_date,
            ':approval_date' => $approval_date,
            ':catatan' => $catatan
        ]);

        // Record Audit Trail
        $promotionId = (int) $pdo->lastInsertId();

        stride_audit_log(
            $pdo,
            'CREATE',
            'staff_promotion_history',
            $promotionId,
            null,
            [
                'staff_id' => $staff_id,
                'promotion_type' => $promotion_type,
                'previous_grade_id' => $previous_grade_id,
                'new_grade_id' => $new_grade_id,
                'promotion_scheme' => $promotion_scheme,
                'effective_date' => $effective_date,
                'reference_number' => $reference_number,
                'proses_status' => $proses_status,
                'review_date' => $review_date,
                'approval_date' => $approval_date,
                'catatan' => $catatan
            ],
            $staff_id
        );

        // Redirect after successful save
        header('Location: index.php?success=1');
        exit;

    } catch (PDOException $e) {

        error_log($e->getMessage());
        $errorMessage = 'Rekod gagal disimpan. Sila cuba lagi.';
    }
}


// Get active staff list
$stmt = $pdo->query("
    SELECT
        staff_id,
        full_name,
        no_jabatan,
        jawatan
    FROM staff
    WHERE is_active = 1
    ORDER BY full_name ASC
");

$staffList = $stmt->fetchAll(PDO::FETCH_ASSOC);


// Get active grades
$stmt = $pdo->query("
    SELECT
        gred_id,
        gred_code,
        gred_name
    FROM gred
    WHERE status_aktif = 1
    ORDER BY gred_id ASC
");

$gradeList = $stmt->fetchAll(PDO::FETCH_ASSOC);



// Page configuration
$pageTitle = 'Tambah Rekod Kenaikan Pangkat';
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

            <?php if (!empty($errorMessage)): ?>
                <div class="alert alert-danger">
                    <?= htmlspecialchars($errorMessage) ?>
                </div>
            <?php endif; ?>

            <!-- Page Header -->
            <div class="page-header">
                <h1>Tambah Rekod Kenaikan Pangkat</h1>
                <p>Daftar maklumat kenaikan pangkat pegawai STRIDE</p>
            </div>

            
            <!-- Promotion Form -->
            <form method="POST" action="">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
                >

                <!-- Section 1: Maklumat Pegawai -->
                <div class="card border-0 shadow-sm mb-4">

                    <div class="card-body">

                        <h5 class="fw-bold mb-4">
                            <i class="bi bi-person-badge me-2"></i>
                            1. Maklumat Pegawai
                        </h5>

                        <div class="row g-3">

                            <!-- Pilih Pegawai -->
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">
                                    Nama Pegawai <span class="text-danger">*</span>
                                </label>

                                <select name="staff_id" class="form-select" required>

                                    <option value="">-- Pilih Pegawai --</option>

                                    <?php foreach ($staffList as $staff): ?>

                                        <option value="<?= (int) $staff['staff_id'] ?>">
                                            <?= htmlspecialchars($staff['full_name'], ENT_QUOTES, 'UTF-8') ?>
                                            (<?= htmlspecialchars($staff['no_jabatan'] ?? '-', ENT_QUOTES, 'UTF-8') ?>)
                                        </option>

                                    <?php endforeach; ?>

                                </select>
                            </div>

                        </div>

                    </div>
                </div>


                <!-- Section 2: Maklumat Kenaikan Pangkat -->
                <div class="card border-0 shadow-sm mb-4">

                    <div class="card-body">

                        <h5 class="fw-bold mb-4">
                            <i class="bi bi-graph-up-arrow me-2"></i>
                            2. Maklumat Kenaikan Pangkat
                        </h5>

                        <div class="row g-3">

                            <!-- Jenis Kenaikan Pangkat -->
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">
                                    Jenis Kenaikan Pangkat
                                </label>

                                <select name="promotion_type" class="form-select">
                                    <option value="">-- Pilih Jenis --</option>
                                    <option value="Hakiki">Hakiki</option>
                                    <option value="Pemangkuan">Pemangkuan</option>
                                    <option value="Time-Based">Time-Based</option>
                                </select>
                            </div>

                            <!-- Skim Kenaikan Pangkat -->
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">
                                    Skim Kenaikan Pangkat
                                </label>

                                <input
                                    type="text"
                                    name="promotion_scheme"
                                    class="form-control"
                                    placeholder="Contoh: Skim Perkhidmatan Bersepadu"
                                >
                            </div>

                            <!-- Gred Terdahulu -->
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">
                                    Gred Terdahulu
                                </label>

                                <select name="previous_grade_id" class="form-select">
                                    <option value="">-- Pilih Gred Terdahulu --</option>

                                    <?php foreach ($gradeList as $grade): ?>
                                        <option value="<?= (int) $grade['gred_id'] ?>">
                                            <?= htmlspecialchars($grade['gred_code'], ENT_QUOTES, 'UTF-8') ?>
                                        </option>
                                    <?php endforeach; ?>

                                </select>
                            </div>

                            <!-- Gred Baharu -->
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">
                                    Gred Baharu
                                </label>

                                <select name="new_grade_id" class="form-select">
                                    <option value="">-- Pilih Gred Baharu --</option>

                                    <?php foreach ($gradeList as $grade): ?>
                                        <option value="<?= (int) $grade['gred_id'] ?>">
                                            <?= htmlspecialchars($grade['gred_code'], ENT_QUOTES, 'UTF-8') ?>
                                        </option>
                                    <?php endforeach; ?>

                                </select>
                            </div>

                            <!-- Tarikh Kuat Kuasa -->
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">
                                    Tarikh Kuat Kuasa
                                </label>

                                <input
                                    type="date"
                                    name="effective_date"
                                    class="form-control"
                                >
                            </div>

                            <!-- Nombor Rujukan -->
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">
                                    Nombor Rujukan
                                </label>

                                <input
                                    type="text"
                                    name="reference_number"
                                    class="form-control"
                                    placeholder="Masukkan nombor rujukan"
                                >
                            </div>

                        </div>

                    </div>
                </div>



                <!-- Section 3: Status dan Catatan -->
                <div class="card border-0 shadow-sm mb-4">

                    <div class="card-body">

                        <h5 class="fw-bold mb-4">
                            <i class="bi bi-clipboard-check me-2"></i>
                            3. Status dan Catatan
                        </h5>

                        <div class="row g-3">

                            <!-- Status Proses -->
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">
                                    Status Proses
                                </label>

                                <select name="proses_status" class="form-select">
                                    <option value="">-- Pilih Status --</option>
                                    <option value="Draf">Draf</option>
                                    <option value="Dalam Proses">Dalam Proses</option>
                                    <option value="Diluluskan">Diluluskan</option>
                                    <option value="Ditolak">Ditolak</option>
                                </select>
                            </div>

                            <!-- Tarikh Semakan -->
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">
                                    Tarikh Semakan
                                </label>

                                <input
                                    type="date"
                                    name="review_date"
                                    class="form-control"
                                >
                            </div>

                            <!-- Tarikh Kelulusan -->
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">
                                    Tarikh Kelulusan
                                </label>

                                <input
                                    type="date"
                                    name="approval_date"
                                    class="form-control"
                                >
                            </div>

                            <!-- Catatan -->
                            <div class="col-md-12">
                                <label class="form-label fw-semibold">
                                    Catatan
                                </label>

                                <textarea
                                    name="catatan"
                                    class="form-control"
                                    rows="4"
                                    placeholder="Masukkan catatan jika ada..."
                                ></textarea>
                            </div>

                        </div>

                    </div>
                </div>

                <!-- Form Actions -->
                <div class="d-flex justify-content-end gap-2 mb-4">

                    <a href="index.php" class="btn btn-outline-secondary">
                        <i class="bi bi-x-lg me-1"></i>
                        Batal
                    </a>

                    <button type="submit" name="save_promotion" class="btn btn-primary">
                        <i class="bi bi-save me-1"></i>
                        Simpan Rekod
                    </button>

                </div>

            </form>

            
            




        </main>

    </div>

</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
