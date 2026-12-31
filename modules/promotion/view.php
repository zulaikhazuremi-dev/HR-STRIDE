<?php

// Authentication
require_once __DIR__ . '/../../auth/auth_check.php';

// Database connection
require_once __DIR__ . '/../../config/database.php';

require_once __DIR__ . '/../../includes/functions.php';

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


// Get HR action history
$actionSql = "
    SELECT
        pah.action_id,
        pah.old_status,
        pah.new_status,
        pah.catatan,
        pah.created_at,
        u.username
    FROM promotion_action_history pah
    LEFT JOIN users u
        ON pah.updated_by = u.user_id
    WHERE pah.promotion_id = :promotion_id
    ORDER BY pah.created_at DESC, pah.action_id DESC
";

$actionStmt = $pdo->prepare($actionSql);

$actionStmt->execute([
    ':promotion_id' => $promotion_id
]);

$actionHistory = $actionStmt->fetchAll(PDO::FETCH_ASSOC);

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










            
            <!-- HR Action Management -->
            <div class="card border-0 shadow-sm mb-4">

                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0">
                        <i class="bi bi-clipboard-check me-2"></i>
                        Pengurusan Tindakan HR
                    </h6>
                </div>

                <div class="card-body">

                    <?php if (isset($_GET['status_updated'])): ?>
                        <div class="alert alert-success alert-dismissible fade show">
                            Status berjaya dikemaskini.
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($_GET['status_error'])): ?>
                        <div class="alert alert-danger alert-dismissible fade show">
                            Status gagal dikemaskini. Sila cuba lagi.
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <!-- Current Status -->
                    <div class="mb-4">
                        <label class="text-muted small">Status Semasa</label>
                        <div class="mt-1">
                            <span class="badge bg-primary fs-6">
                                <?= stride_promotion_status_badge(
                                    $promotion['proses_status'] ?? 'Belum Diambil Tindakan'
                                ) ?>
                            </span>
                        </div>
                    </div>

                    <hr>

                    <!-- Update Status Form -->
                    <h6 class="fw-bold mb-3">Kemaskini Status</h6>

                    <form action="process/update_status.php" method="POST">

                        <input type="hidden" name="csrf_token"
                            value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                        <input type="hidden" name="promotion_id"
                            value="<?= (int) $promotion_id ?>">

                        <div class="row g-3">

                            <div class="col-md-5">
                                <label class="form-label fw-semibold">
                                    Status Baharu <span class="text-danger">*</span>
                                </label>

                                <select name="new_status" class="form-select" required>

                                    <?php
                                    $statusOptions = [
                                        'Belum Diambil Tindakan',
                                        'Dalam Tindakan',
                                        'Menunggu Tindakan Pihak Berkaitan',
                                        'Selesai Diuruskan',
                                        'Tidak Diteruskan'
                                    ];
                                    ?>

                                    <?php foreach ($statusOptions as $status): ?>
                                        <option
                                            value="<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>"
                                            <?= ($promotion['proses_status'] ?? '') === $status ? 'selected' : '' ?>
                                        >
                                            <?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>
                                        </option>
                                    <?php endforeach; ?>

                                </select>
                            </div>

                            <div class="col-md-7">
                                <label class="form-label fw-semibold">
                                    Catatan Tindakan
                                </label>

                                <textarea
                                    name="catatan"
                                    class="form-control"
                                    rows="2"
                                    placeholder="Masukkan catatan atau perkembangan tindakan HR..."
                                ></textarea>
                            </div>

                            <div class="col-12 text-end">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-save me-1"></i>
                                    Simpan Kemaskini
                                </button>
                            </div>

                        </div>

                    </form>

                    <hr class="my-4">

                    <!-- Action History -->
                    <h6 class="fw-bold mb-3">
                        <i class="bi bi-clock-history me-2"></i>
                        Sejarah Tindakan HR
                    </h6>

                    <?php if (!empty($actionHistory)): ?>

                        <div class="table-responsive">

                            <table class="table table-hover align-middle">

                                <thead class="table-light">
                                    <tr>
                                        <th>Tarikh</th>
                                        <th>Status Sebelum</th>
                                        <th>Status Selepas</th>
                                        <th>Catatan</th>
                                        <th>Dikemaskini Oleh</th>
                                    </tr>
                                </thead>

                                <tbody>

                                    <?php foreach ($actionHistory as $action): ?>

                                        <tr>
                                            <td>
                                                <?= date('d/m/Y H:i', strtotime($action['created_at'])) ?>
                                            </td>

                                            <td>
                                                <?= !empty($action['old_status'])
                                                    ? stride_promotion_status_badge($action['old_status'])
                                                    : '-' ?>
                                            </td>

                                            <td>
                                                
                                                    <?= stride_promotion_status_badge($action['new_status']) ?>
                                                
                                            </td>

                                            <td>
                                                <?= nl2br(htmlspecialchars($action['catatan'] ?? '-', ENT_QUOTES, 'UTF-8')) ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($action['username'] ?? '-', ENT_QUOTES, 'UTF-8') ?>
                                            </td>
                                        </tr>

                                    <?php endforeach; ?>

                                </tbody>

                            </table>

                        </div>

                    <?php else: ?>

                        <div class="text-center text-muted py-4">
                            <i class="bi bi-clock-history fs-2"></i>
                            <p class="mb-0 mt-2">
                                Tiada sejarah tindakan HR direkodkan.
                            </p>
                        </div>

                    <?php endif; ?>

                </div>
            </div>








        </main>

    </div>

</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>