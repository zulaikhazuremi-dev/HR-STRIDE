<?php

// Authentication
require_once __DIR__ . '/../../auth/auth_check.php';

// Database connection
require_once __DIR__ . '/../../config/database.php';

// Get promotion ID
$promotion_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// Validate promotion ID
if ($promotion_id <= 0) {
    header('Location: index.php');
    exit;
}




$sql = "
    SELECT
        sph.*,
        s.full_name,
        s.no_jabatan,
        s.jawatan,
        sg.gred_code AS current_grade,
        pg.gred_code AS previous_grade,
        ng.gred_code AS new_grade
    FROM staff_promotion_history sph
    LEFT JOIN staff s
        ON sph.staff_id = s.staff_id
    LEFT JOIN gred sg
        ON s.gred_id = sg.gred_id
    LEFT JOIN gred pg
        ON sph.previous_grade_id = pg.gred_id
    LEFT JOIN gred ng
        ON sph.new_grade_id = ng.gred_id
    WHERE sph.promotion_id = :promotion_id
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

// Get promotion history for this staff
$historySql = "
    SELECT
        sph.promotion_id,
        sph.effective_date,
        sph.previous_grade_id,
        sph.new_grade_id,
        pg.gred_code AS previous_grade,
        ng.gred_code AS new_grade
    FROM staff_promotion_history sph
    LEFT JOIN gred pg
        ON sph.previous_grade_id = pg.gred_id
    LEFT JOIN gred ng
        ON sph.new_grade_id = ng.gred_id
    WHERE sph.staff_id = :staff_id
      AND sph.effective_date IS NOT NULL
    ORDER BY sph.effective_date ASC
";

$historyStmt = $pdo->prepare($historySql);

$historyStmt->execute([
    ':staff_id' => $promotion['staff_id']
]);

$promotionHistory = $historyStmt->fetchAll(PDO::FETCH_ASSOC);

// Page configuration
$pageTitle = 'Butiran Kenaikan Pangkat';
$currentPage = 'promotion';

?>

<?php require_once __DIR__ . '/../../includes/header.php'; ?>

<div class="app-container">

    <?php require_once __DIR__ . '/../../includes/sidebar.php'; ?>

    <div class="main-area">

        <?php require_once __DIR__ . '/../../includes/navbar.php'; ?>

        <main class="page-content">

            <!-- Page Header -->
            <div class="d-flex justify-content-between align-items-center mb-4">

                <div>
                    <h4 class="fw-bold mb-1">
                        Butiran Kenaikan Pangkat
                    </h4>

                    <p class="text-muted mb-0">
                        Maklumat lengkap rekod kenaikan pangkat pegawai.
                    </p>
                </div>

                <div class="d-flex gap-2">

                    <a href="edit.php?id=<?= $promotion_id ?>&return=view"
                    class="btn btn-primary">
                        <i class="bi bi-pencil-square me-1"></i>
                        Edit
                    </a>

                    <a href="index.php" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left me-1"></i>
                        Kembali
                    </a>

                </div>

            </div>


            <!-- Staff Profile -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body">
                    <div class="d-flex align-items-center gap-3">

                        <div class="rounded-circle bg-light d-flex align-items-center justify-content-center"
                            style="width: 65px; height: 65px;">

                            <i class="bi bi-person-circle fs-1 text-secondary"></i>

                        </div>

                        <div>
                            <h5 class="fw-bold mb-1">
                                <?= htmlspecialchars($promotion['full_name'] ?? '-') ?>
                            </h5>

                            <div class="text-muted">
                                <?= htmlspecialchars($promotion['jawatan'] ?? '-') ?>
                                |
                                Gred Semasa:
                                <?= htmlspecialchars($promotion['current_grade'] ?? '-') ?>
                            </div>

                            <small class="text-muted">
                                No. Jabatan:
                                <?= htmlspecialchars($promotion['no_jabatan'] ?? '-') ?>
                            </small>
                        </div>

                    </div>
                </div>
            </div>



            <!-- Promotion Information -->

    <div class="row g-4 mb-4 align-items-stretch">
        <div class="col-lg-6 d-flex">
            <div class="card border-0 shadow-sm mb-4 w-100 h-100">

                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0">
                        <i class="bi bi-award me-2"></i>
                        Maklumat Kenaikan Pangkat
                    </h6>
                </div>

                <div class="card-body">

                    <div class="row g-3">

                        <div class="col-md-6">
                            <label class="text-muted small">Jenis Kenaikan Pangkat</label>
                            <div class="fw-semibold">
                                <?= htmlspecialchars($promotion['promotion_type'] ?? '-') ?>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="text-muted small">Skim Kenaikan Pangkat</label>
                            <div class="fw-semibold">
                                <?= htmlspecialchars($promotion['promotion_scheme'] ?? '-') ?>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="text-muted small">Gred Semasa</label>
                            <div class="fw-semibold">
                                <?= htmlspecialchars($promotion['previous_grade'] ?? '-') ?>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="text-muted small">Gred Baharu</label>
                            <div class="fw-semibold">
                                <?= htmlspecialchars($promotion['new_grade'] ?? '-') ?>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="text-muted small">Tarikh Kuat Kuasa</label>
                            <div class="fw-semibold">
                                <?= !empty($promotion['effective_date'])
                                    ? date('d/m/Y', strtotime($promotion['effective_date']))
                                    : '-' ?>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="text-muted small">No. Rujukan</label>
                            <div class="fw-semibold">
                                <?= htmlspecialchars($promotion['reference_number'] ?? '-') ?>
                            </div>
                        </div>

                    </div>

                </div>
            </div>
        </div>
        
        <div class="col-lg-6 d-flex">



            <!-- Promotion History -->
            <div class="card border-0 shadow-sm mb-4 w-100 h-100 ">

                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0">
                        <i class="bi bi-clock-history me-2"></i>
                        Sejarah Kenaikan Pangkat
                    </h6>
                </div>

                <div class="card-body">

                    <?php if (!empty($promotionHistory)): ?>

                        <div class="promotion-timeline">

                            <?php foreach ($promotionHistory as $index => $history): ?>

                                <div class="d-flex position-relative mb-4">

                                    <!-- Timeline Marker -->
                                    <div class="me-3 text-primary">
                                        <i class="bi bi-circle-fill"></i>
                                    </div>

                                    <!-- Timeline Content -->
                                    <div>

                                        <div class="fw-bold">
                                            <?= htmlspecialchars($history['new_grade'] ?? '-') ?>

                                            <?php if ($index === count($promotionHistory) - 1): ?>
                                                <span class="badge bg-success ms-2">
                                                    Terkini
                                                </span>
                                            <?php endif; ?>
                                        </div>

                                        <small class="text-muted">
                                            <?= !empty($history['effective_date'])
                                                ? date('d M Y', strtotime($history['effective_date']))
                                                : '-' ?>
                                        </small>

                                        <?php if (!empty($history['previous_grade'])): ?>
                                            <div class="small text-muted">
                                                Daripada <?= htmlspecialchars($history['previous_grade']) ?>
                                            </div>
                                        <?php endif; ?>

                                    </div>

                                </div>

                            <?php endforeach; ?>

                        </div>

                    <?php else: ?>

                        <div class="text-center text-muted py-4">
                            <i class="bi bi-clock-history fs-2"></i>
                            <p class="mb-0 mt-2">
                                Tiada sejarah kenaikan pangkat.
                            </p>
                        </div>

                    <?php endif; ?>

                </div>
            </div>
        </div>
    </div>










            <!-- Status and Approval Information -->
            <div class="card border-0 shadow-sm mb-4">

                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0">
                        <i class="bi bi-clipboard-check me-2"></i>
                        Status dan Maklumat Kelulusan
                    </h6>
                </div>

                <div class="card-body">

                    <div class="row g-3">

                        <div class="col-md-6">
                            <label class="text-muted small">Status Proses</label>
                            <div class="fw-semibold">
                                <?= htmlspecialchars($promotion['proses_status'] ?? '-') ?>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="text-muted small">Tarikh Semakan</label>
                            <div class="fw-semibold">
                                <?= !empty($promotion['review_date'])
                                    ? date('d/m/Y', strtotime($promotion['review_date']))
                                    : '-' ?>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="text-muted small">Tarikh Kelulusan</label>
                            <div class="fw-semibold">
                                <?= !empty($promotion['approval_date'])
                                    ? date('d/m/Y', strtotime($promotion['approval_date']))
                                    : '-' ?>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="text-muted small">Pelulus</label>
                            <div class="fw-semibold">
                                <?= htmlspecialchars($promotion['approval_by'] ?? '-') ?>
                            </div>
                        </div>

                        <div class="col-12">
                            <label class="text-muted small">Catatan</label>
                            <div class="fw-semibold">
                                <?= nl2br(htmlspecialchars($promotion['catatan'] ?? '-')) ?>
                            </div>
                        </div>

                    </div>

                </div>
            </div>







        </main>

    </div>

</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>