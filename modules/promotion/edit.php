<?php

// Authentication
require_once __DIR__ . '/../../auth/auth_check.php';

// Database connection
require_once __DIR__ . '/../../config/database.php';

require_once __DIR__ . '/../../includes/audit.php';
require_once __DIR__ . '/../../includes/functions.php';
// Get promotion ID
$promotion_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// Determine return page
$returnPage = $_GET['return'] ?? 'view';

if (!in_array($returnPage, ['list', 'view'], true)) {
    $returnPage = 'view';
}

$backUrl = ($returnPage === 'list')
    ? 'index.php'
    : 'view.php?id=' . $promotion_id;


// Validate promotion ID
if ($promotion_id <= 0) {
    header('Location: index.php');
    exit;
}

// Get existing promotion record
$sql = "
    SELECT *
    FROM staff_promotion_history
    WHERE promotion_id = :promotion_id
    LIMIT 1
";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    ':promotion_id' => $promotion_id
]);

$promotion = $stmt->fetch(PDO::FETCH_ASSOC);

// Redirect if record not found
if (!$promotion) {
    header('Location: index.php');
    exit;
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
    $promotion_scheme = $_POST['promotion_scheme'] ?: null;

    $previous_grade_id = !empty($_POST['previous_grade_id'])
        ? (int) $_POST['previous_grade_id'] : null;

    $new_grade_id = !empty($_POST['new_grade_id'])
        ? (int) $_POST['new_grade_id'] : null;

    $effective_date = $_POST['effective_date'] ?: null;
    $reference_number = $_POST['reference_number'] ?: null;
    $proses_status = $_POST['proses_status'] ?: null;
    $review_date = $_POST['review_date'] ?: null;
    $approval_date = $_POST['approval_date'] ?: null;
    $catatan = $_POST['catatan'] ?: null;


    // Data lama daripada database
    $oldValues = [
        'staff_id' => (int) $promotion['staff_id'],
        'promotion_type' => $promotion['promotion_type'],
        'promotion_scheme' => $promotion['promotion_scheme'],
        'previous_grade_id' => $promotion['previous_grade_id'] !== null
            ? (int) $promotion['previous_grade_id'] : null,
        'new_grade_id' => $promotion['new_grade_id'] !== null
            ? (int) $promotion['new_grade_id'] : null,
        'effective_date' => $promotion['effective_date'],
        'reference_number' => $promotion['reference_number'],
        'proses_status' => $promotion['proses_status'],
        'review_date' => $promotion['review_date'],
        'approval_date' => $promotion['approval_date'],
        'catatan' => $promotion['catatan']
    ];

    // Data baharu daripada borang
    $newValues = [
        'staff_id' => $staff_id,
        'promotion_type' => $promotion_type,
        'promotion_scheme' => $promotion_scheme,
        'previous_grade_id' => $previous_grade_id,
        'new_grade_id' => $new_grade_id,
        'effective_date' => $effective_date,
        'reference_number' => $reference_number,
        'proses_status' => $proses_status,
        'review_date' => $review_date,
        'approval_date' => $approval_date,
        'catatan' => $catatan
    ];

    // Semak sama ada terdapat perubahan
    if ($oldValues == $newValues) {

        if ($returnPage === 'list') {
            header('Location: index.php?nochange=1');
        } else {
            header('Location: view.php?id=' . $promotion_id . '&nochange=1');
        }

        exit;
    }


    try {

    // Mulakan database transaction
    $pdo->beginTransaction();

            $sql = "
                UPDATE staff_promotion_history
                SET
                staff_id = :staff_id,
                promotion_type = :promotion_type,
                promotion_scheme = :promotion_scheme,
                previous_grade_id = :previous_grade_id,
                new_grade_id = :new_grade_id,
                effective_date = :effective_date,
                reference_number = :reference_number,
                proses_status = :proses_status,
                review_date = :review_date,
                approval_date = :approval_date,
                catatan = :catatan
            WHERE promotion_id = :promotion_id
        ";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            ':staff_id' => $staff_id,
            ':promotion_type' => $promotion_type,
            ':promotion_scheme' => $promotion_scheme,
            ':previous_grade_id' => $previous_grade_id,
            ':new_grade_id' => $new_grade_id,
            ':effective_date' => $effective_date,
            ':reference_number' => $reference_number,
            ':proses_status' => $proses_status,
            ':review_date' => $review_date,
            ':approval_date' => $approval_date,
            ':catatan' => $catatan,
            ':promotion_id' => $promotion_id
        ]);

        // Rekod Audit Trail
        $newValues = [
            'staff_id' => $staff_id,
            'promotion_type' => $promotion_type,
            'promotion_scheme' => $promotion_scheme,
            'previous_grade_id' => $previous_grade_id,
            'new_grade_id' => $new_grade_id,
            'effective_date' => $effective_date,
            'reference_number' => $reference_number,
            'proses_status' => $proses_status,
            'review_date' => $review_date,
            'approval_date' => $approval_date,
            'catatan' => $catatan
        ];

        stride_audit_log(
            $pdo,
            'UPDATE',
            'staff_promotion_history',
            $promotion_id,
            $oldValues,
            $newValues,
            $staff_id
        );

        // Sahkan semua perubahan berjaya
        $pdo->commit();

        if ($returnPage === 'list') {
            header('Location: index.php?updated=1');
        } else {
            header('Location: view.php?id=' . $promotion_id . '&updated=1');
        }

        exit;

    
    
    
    
       } catch (Throwable $e) {

    // Batalkan semua perubahan jika berlaku ralat
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());

    $errorMessage = 'Rekod gagal dikemaskini. Sila cuba lagi.';
}
}

// Generate CSRF Token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}


// Get active staff list
$stmt = $pdo->query("
    SELECT staff_id, full_name, no_jabatan, jawatan
    FROM staff
    WHERE is_active = 1
    ORDER BY full_name ASC
");

$staffList = $stmt->fetchAll(PDO::FETCH_ASSOC);


// Get active grade list
$stmt = $pdo->query("
    SELECT gred_id, gred_code, gred_name
    FROM gred
    WHERE status_aktif = 1
    ORDER BY gred_id ASC
");

$gradeList = $stmt->fetchAll(PDO::FETCH_ASSOC);


// Page configuration
$pageTitle = 'Kemaskini Kenaikan Pangkat';
$currentPage = 'promotion';

?>

<?php require_once __DIR__ . '/../../includes/header.php'; ?>

<div class="app-container">

    <?php require_once __DIR__ . '/../../includes/sidebar.php'; ?>

    <div class="main-area">

        <?php require_once __DIR__ . '/../../includes/navbar.php'; ?>

        <main class="page-content">

            <?php if (!empty($errorMessage)): ?>
                <div class="alert alert-danger">
                    <?= htmlspecialchars($errorMessage) ?>
                </div>
            <?php endif; ?>

            <div class="d-flex justify-content-between align-items-center mb-4">

                <div>
                    <h4 class="fw-bold mb-1">
                        Kemaskini Kenaikan Pangkat
                    </h4>

                    <p class="text-muted mb-0">
                        Kemaskini maklumat rekod kenaikan pangkat pegawai.
                    </p>
                </div>

                <a href="<?= htmlspecialchars($backUrl, ENT_QUOTES, 'UTF-8') ?>"
                class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left"></i> Kembali
                </a>

            </div>

            <!-- Form will be added here -->

            <!-- Edit Promotion Form -->
            <form method="POST" action="">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
                >

                <!-- Section 1: Maklumat Pegawai -->
                <div class="card border-0 shadow-sm mb-4">

                    <div class="card-header bg-white py-3">
                        <h6 class="fw-bold mb-0">
                            <i class="bi bi-person-badge me-2"></i>
                            Maklumat Pegawai
                        </h6>
                    </div>

                    <div class="card-body">

                        <label class="form-label">Nama Pegawai</label>

                        <select name="staff_id" class="form-select" required>

                            <option value="">Pilih Pegawai</option>

                            <?php foreach ($staffList as $staff): ?>

                                <option
                                    value="<?= $staff['staff_id'] ?>"
                                    <?= $promotion['staff_id'] == $staff['staff_id'] ? 'selected' : '' ?>
                                >
                                    <?= htmlspecialchars($staff['full_name']) ?>
                                    (<?= htmlspecialchars($staff['no_jabatan'] ?? '-') ?>)
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>
                </div>


                <!-- Section 2: Maklumat Kenaikan Pangkat -->
                <div class="card border-0 shadow-sm mb-4">

                    <div class="card-header bg-white py-3">
                        <h6 class="fw-bold mb-0">
                            <i class="bi bi-award me-2"></i>
                            Maklumat Kenaikan Pangkat
                        </h6>
                    </div>

                    <div class="card-body">

                        <div class="row g-3">

                            <div class="col-md-6">
                                <label class="form-label">Jenis Kenaikan Pangkat</label>

                                <select name="promotion_type" class="form-select">

                                    <option value="">Pilih Jenis</option>

                                    <?php
                                    $types = ['Hakiki', 'Pemangkuan', 'Time-Based'];
                                    foreach ($types as $type):
                                    ?>

                                        <option
                                            value="<?= $type ?>"
                                            <?= ($promotion['promotion_type'] ?? '') === $type ? 'selected' : '' ?>
                                        >
                                            <?= $type ?>
                                        </option>

                                    <?php endforeach; ?>

                                </select>
                            </div>


                            <div class="col-md-6">
                                <label class="form-label">Skim Kenaikan Pangkat</label>

                                <input
                                    type="text"
                                    name="promotion_scheme"
                                    class="form-control"
                                    value="<?= htmlspecialchars($promotion['promotion_scheme'] ?? '') ?>"
                                >
                            </div>


                            <div class="col-md-6">
                                <label class="form-label">Gred Semasa</label>

                                <select name="previous_grade_id" class="form-select">

                                    <option value="">Pilih Gred</option>

                                    <?php foreach ($gradeList as $grade): ?>

                                        <option
                                            value="<?= $grade['gred_id'] ?>"
                                            <?= $promotion['previous_grade_id'] == $grade['gred_id'] ? 'selected' : '' ?>
                                        >
                                            <?= htmlspecialchars($grade['gred_code']) ?>
                                        </option>

                                    <?php endforeach; ?>

                                </select>
                            </div>


                            <div class="col-md-6">
                                <label class="form-label">Gred Baharu</label>

                                <select name="new_grade_id" class="form-select">

                                    <option value="">Pilih Gred</option>

                                    <?php foreach ($gradeList as $grade): ?>

                                        <option
                                            value="<?= $grade['gred_id'] ?>"
                                            <?= $promotion['new_grade_id'] == $grade['gred_id'] ? 'selected' : '' ?>
                                        >
                                            <?= htmlspecialchars($grade['gred_code']) ?>
                                        </option>

                                    <?php endforeach; ?>

                                </select>
                            </div>


                            <div class="col-md-6">
                                <label class="form-label">Tarikh Kuat Kuasa</label>

                                <input
                                    type="date"
                                    name="effective_date"
                                    class="form-control"
                                    value="<?= htmlspecialchars($promotion['effective_date'] ?? '') ?>"
                                >
                            </div>


                            <div class="col-md-6">
                                <label class="form-label">No. Rujukan</label>

                                <input
                                    type="text"
                                    name="reference_number"
                                    class="form-control"
                                    value="<?= htmlspecialchars($promotion['reference_number'] ?? '') ?>"
                                >
                            </div>

                        </div>

                    </div>
                </div>


                <!-- Section 3: Status dan Catatan -->
                <div class="card border-0 shadow-sm mb-4">

                    <div class="card-header bg-white py-3">
                        <h6 class="fw-bold mb-0">
                            <i class="bi bi-clipboard-check me-2"></i>
                            Status dan Catatan
                        </h6>
                    </div>

                    <div class="card-body">

                        <div class="row g-3">

                            <div class="col-md-6">
                                <label class="form-label">Status Proses</label>

                                <select name="proses_status" class="form-select">

                                    <?php
                                    $statuses = ['Draf', 'Dalam Proses', 'Diluluskan', 'Ditolak'];
                                    foreach ($statuses as $status):
                                    ?>

                                        <option
                                            value="<?= $status ?>"
                                            <?= ($promotion['proses_status'] ?? '') === $status ? 'selected' : '' ?>
                                        >
                                            <?= $status ?>
                                        </option>

                                    <?php endforeach; ?>

                                </select>
                            </div>


                            <div class="col-md-6">
                                <label class="form-label">Tarikh Semakan</label>

                                <input
                                    type="date"
                                    name="review_date"
                                    class="form-control"
                                    value="<?= htmlspecialchars($promotion['review_date'] ?? '') ?>"
                                >
                            </div>


                            <div class="col-md-6">
                                <label class="form-label">Tarikh Kelulusan</label>

                                <input
                                    type="date"
                                    name="approval_date"
                                    class="form-control"
                                    value="<?= htmlspecialchars($promotion['approval_date'] ?? '') ?>"
                                >
                            </div>


                            <div class="col-12">
                                <label class="form-label">Catatan</label>

                                <textarea
                                    name="catatan"
                                    class="form-control"
                                    rows="4"
                                ><?= htmlspecialchars($promotion['catatan'] ?? '') ?></textarea>
                            </div>

                        </div>

                    </div>
                </div>


                <!-- Form Actions -->
                <div class="d-flex justify-content-end gap-2 mb-4">

                    <a href="<?= htmlspecialchars($backUrl, ENT_QUOTES, 'UTF-8') ?>"
                    class="btn btn-outline-secondary">
                        Batal
                    </a>

                    <button type="submit" name="update_promotion" class="btn btn-primary">
                        <i class="bi bi-save me-1"></i>
                        Kemaskini
                    </button>

                </div>

            </form>









        </main>

    </div>

</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>