
<?php

// Authentication
require_once __DIR__ . '/../../../auth/auth_check.php';

// Database
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../includes/functions.php';

// Validate tracking ID
$trackingId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$trackingId || $trackingId <= 0) {
    header('Location: index.php');
    exit;
}

// --------------------------------------------------
// 1. Dapatkan maklumat tracking dan pegawai
// --------------------------------------------------

$sql = "
    SELECT
        pet.*,

        s.full_name,
        s.no_jabatan,
        s.jawatan,
        s.kategori_pegawai_id,
        s.kategori_perjawatan_id,

        ss.tarikh_lantikan,
        ss.tarikh_mula_gred_hakiki,
        ss.tarikh_tukar_lantik_skim,

        g.gred_code,
        g.gred_name

    FROM promotion_eligibility_tracking pet

    INNER JOIN staff s
        ON pet.staff_id = s.staff_id

    LEFT JOIN staff_service ss
        ON pet.reference_service_id = ss.service_id

    LEFT JOIN gred g
        ON pet.current_grade_id = g.gred_id

    WHERE pet.tracking_id = :tracking_id
    LIMIT 1
";

$stmt = $pdo->prepare($sql);
$stmt->execute([
    ':tracking_id' => $trackingId
]);

$record = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$record) {
    header('Location: index.php?not_found=1');
    exit;
}

// --------------------------------------------------
// 2. Dapatkan sejarah kenaikan pangkat pegawai
// --------------------------------------------------

$historySql = "
    SELECT
        sph.promotion_id,
        sph.promotion_type,
        sph.promotion_scheme,
        sph.previous_grade_id,
        sph.new_grade_id,
        sph.effective_date,
        sph.reference_number,
        sph.catatan,

        pg.gred_code AS previous_grade,
        ng.gred_code AS new_grade

    FROM staff_promotion_history sph

    LEFT JOIN gred pg
        ON sph.previous_grade_id = pg.gred_id

    LEFT JOIN gred ng
        ON sph.new_grade_id = ng.gred_id

    WHERE sph.staff_id = :staff_id
      AND sph.is_archived = 0

    ORDER BY sph.effective_date DESC, sph.promotion_id DESC
";

$historyStmt = $pdo->prepare($historySql);
$historyStmt->execute([
    ':staff_id' => $record['staff_id']
]);

$promotionHistory = $historyStmt->fetchAll(PDO::FETCH_ASSOC);


// --------------------------------------------------
// 3. Dapatkan sejarah semakan HR
// --------------------------------------------------

$reviewSql = "
    SELECT
        per.review_id,
        per.review_status,
        per.catatan,
        per.reviewed_at,
        u.username AS reviewer_name

    FROM promotion_eligibility_reviews per

    LEFT JOIN users u
        ON per.reviewed_by = u.user_id

    WHERE per.tracking_id = :tracking_id

    ORDER BY per.reviewed_at DESC, per.review_id DESC
";

$reviewStmt = $pdo->prepare($reviewSql);
$reviewStmt->execute([
    ':tracking_id' => $trackingId
]);

$reviewHistory = $reviewStmt->fetchAll(PDO::FETCH_ASSOC);





// --------------------------------------------------
// 3. Page configuration
// --------------------------------------------------

$pageTitle = 'Maklumat Pemantauan Kelayakan';
$currentPage = 'promotion-eligibility-view';

require_once __DIR__ . '/../../../includes/header.php';

?>

<div class="app-container">

    <!-- Sidebar -->
    <?php require_once __DIR__ . '/../../../includes/sidebar.php'; ?>

    <div class="main-area">

        <!-- Navbar -->
        <?php require_once __DIR__ . '/../../../includes/navbar.php'; ?>

        <main class="page-content">

            <div class="container-fluid py-4">

                <!-- Page Header -->
                <div class="page-header d-flex justify-content-between align-items-center">

                    <div>
                        <h1>Maklumat Pemantauan Kelayakan</h1>
                        <p>Butiran kelayakan kenaikan pangkat pegawai.</p>
                    </div>

                    <a href="index.php"
                       class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left me-1"></i>
                        Kembali
                    </a>

                </div>

                <!-- Staff Information -->
                <div class="card border-0 shadow-sm mb-4">

                    <div class="card-body">

                        <h5 class="fw-bold mb-3">
                            <i class="bi bi-person-badge me-2"></i>
                            Maklumat Pegawai
                        </h5>

                        <div class="row g-3">

                            <div class="col-md-4">
                                <label class="text-muted small">
                                    Nama Pegawai
                                </label>

                                <div class="fw-semibold">
                                    <?= stride_escape($record['full_name']) ?>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <label class="text-muted small">
                                    No. Jabatan
                                </label>

                                <div class="fw-semibold">
                                    <?= stride_escape($record['no_jabatan'] ?? '-') ?>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <label class="text-muted small">
                                    Jawatan
                                </label>

                                <div class="fw-semibold">
                                    <?= stride_escape($record['jawatan'] ?? '-') ?>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <label class="text-muted small">
                                    Kategori Pegawai
                                </label>

                                <div class="fw-semibold">
                                    <?= (int) $record['kategori_pegawai_id'] === 2
                                        ? 'P&P'
                                        : 'Pelaksana' ?>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <label class="text-muted small">
                                    Kategori Perjawatan
                                </label>

                                <div class="fw-semibold">
                                    <?= (int) $record['kategori_perjawatan_id'] === 8
                                        ? 'Q'
                                        : 'XQ' ?>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <label class="text-muted small">
                                    Gred Hakiki
                                </label>

                                <div class="fw-semibold">
                                    <?= stride_escape($record['gred_code'] ?? '-') ?>
                                </div>
                            </div>

                        </div>

                    </div>
                </div>

                <!-- Eligibility Information -->
                <div class="card border-0 shadow-sm mb-4">

                    <div class="card-body">

                        <h5 class="fw-bold mb-3">
                            <i class="bi bi-calendar-check me-2"></i>
                            Maklumat Kelayakan
                        </h5>

                        <div class="row g-4">

                            <div class="col-md-6">
                                <label class="text-muted small">
                                    Laluan Kenaikan Pangkat
                                </label>

                                <div class="fw-semibold">
                                    <?= stride_escape($record['promotion_route']) ?>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label class="text-muted small">
                                    Kod Tracking
                                </label>

                                <div class="fw-semibold">
                                    <?= stride_escape($record['tracking_code']) ?>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <label class="text-muted small">
                                    Tarikh Rujukan
                                </label>

                                <div class="fw-semibold">
                                    <?= !empty($record['reference_date'])
                                        ? date('d/m/Y', strtotime($record['reference_date']))
                                        : 'Belum ditetapkan' ?>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <label class="text-muted small">
                                    Tempoh Diperlukan
                                </label>

                                <div class="fw-semibold">
                                    <?= (int) $record['required_months'] ?> bulan
                                </div>
                            </div>

                            <div class="col-md-4">
                                <label class="text-muted small">
                                    Tarikh Dijangka Layak
                                </label>

                                <div class="fw-semibold">
                                    <?= !empty($record['eligible_date'])
                                        ? date('d/m/Y', strtotime($record['eligible_date']))
                                        : 'Belum dapat dikira' ?>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label class="text-muted small">
                                    Status Pemantauan
                                </label>

                                <div>
                                    <?php
                                    $statusClass = [
                                        'Belum Layak' => 'primary',
                                        'Layak Disemak' => 'success',
                                        'Perlu Semakan HR' => 'warning'
                                    ];

                                    $badgeClass = $statusClass[
                                        $record['tracking_status']
                                    ] ?? 'secondary';
                                    ?>

                                    <span class="badge text-bg-<?= $badgeClass ?>">
                                        <?= stride_escape($record['tracking_status']) ?>
                                    </span>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label class="text-muted small">
                                    Status Tracking
                                </label>

                                <div>
                                    <?php if ((int) $record['is_active'] === 1): ?>
                                        <span class="badge text-bg-success">
                                            Aktif
                                        </span>
                                    <?php else: ?>
                                        <span class="badge text-bg-secondary">
                                            Tidak Aktif
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>

                        </div>

                    </div>
                </div>

                <!-- Service Information -->
                <div class="card border-0 shadow-sm mb-4">

                    <div class="card-body">

                        <h5 class="fw-bold mb-3">
                            <i class="bi bi-briefcase me-2"></i>
                            Maklumat Perkhidmatan
                        </h5>

                        <div class="row g-3">

                            <div class="col-md-4">
                                <label class="text-muted small">
                                    Tarikh Lantikan
                                </label>

                                <div class="fw-semibold">
                                    <?= !empty($record['tarikh_lantikan'])
                                        ? date('d/m/Y', strtotime($record['tarikh_lantikan']))
                                        : '-' ?>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <label class="text-muted small">
                                    Tarikh Mula Gred Hakiki
                                </label>

                                <div class="fw-semibold">
                                    <?= !empty($record['tarikh_mula_gred_hakiki'])
                                        ? date('d/m/Y', strtotime($record['tarikh_mula_gred_hakiki']))
                                        : '-' ?>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <label class="text-muted small">
                                    Tarikh Tukar Lantik Skim
                                </label>

                                <div class="fw-semibold">
                                    <?= !empty($record['tarikh_tukar_lantik_skim'])
                                        ? date('d/m/Y', strtotime($record['tarikh_tukar_lantik_skim']))
                                        : '-' ?>
                                </div>
                            </div>

                        </div>

                    </div>
                </div>

                <!-- HR Review Form -->
                <div class="card border-0 shadow-sm mb-4">

                    <div class="card-body">

                        <h5 class="fw-bold mb-3">
                            <i class="bi bi-clipboard-check me-2"></i>
                            Semakan HR
                        </h5>

                        <?php if (isset($_GET['review']) && $_GET['review'] === 'success'): ?>
                            <div class="alert alert-success">
                                Semakan HR berjaya disimpan.
                            </div>
                        <?php elseif (isset($_GET['review']) && $_GET['review'] === 'error'): ?>
                            <div class="alert alert-danger">
                                Semakan HR tidak berjaya disimpan. Sila cuba lagi.
                            </div>
                        <?php endif; ?>

                        <form action="process/save_review.php" method="POST">

                            <input type="hidden"
                                name="tracking_id"
                                value="<?= (int) $record['tracking_id'] ?>">

                            <input type="hidden"
                                name="csrf_token"
                                value="<?= stride_escape(stride_csrf_token()) ?>">

                            <div class="mb-3">

                                <label class="form-label">
                                    Status Semakan <span class="text-danger">*</span>
                                </label>

                                <select name="review_status"
                                        class="form-select"
                                        required>

                                    <option value="">-- Pilih Status --</option>

                                    <option value="Disahkan">Disahkan</option>

                                    <option value="Perlu Pembetulan">
                                        Perlu Pembetulan
                                    </option>

                                    <option value="Tidak Dapat Disahkan">
                                        Tidak Dapat Disahkan
                                    </option>

                                </select>

                            </div>

                            <div class="mb-3">

                                <label class="form-label">
                                    Catatan Semakan
                                </label>

                                <textarea name="catatan"
                                        class="form-control"
                                        rows="3"
                                        placeholder="Masukkan catatan atau maklumat tambahan..."></textarea>

                            </div>

                            <button type="submit" class="btn btn-primary">

                                <i class="bi bi-save me-1"></i>
                                Simpan Semakan

                            </button>

                        </form>

                    </div>

                </div>

                <!-- HR Review History -->
                <div class="card border-0 shadow-sm mb-4">

                    <div class="card-body">

                        <h5 class="fw-bold mb-3">
                            <i class="bi bi-clock-history me-2"></i>
                            Sejarah Semakan HR
                        </h5>

                        <div class="table-responsive">

                            <table class="table table-hover align-middle">

                                <thead class="table-light">
                                    <tr>
                                        <th>Bil.</th>
                                        <th>Status Semakan</th>
                                        <th>Catatan</th>
                                        <th>Disemak Oleh</th>
                                        <th>Tarikh Semakan</th>
                                    </tr>
                                </thead>

                                <tbody>

                                    <?php if (!empty($reviewHistory)): ?>

                                        <?php foreach ($reviewHistory as $index => $review): ?>

                                            <tr>

                                                <td><?= $index + 1 ?></td>

                                                <td>
                                                    <?php
                                                    $reviewBadge = [
                                                        'Disahkan' => 'success',
                                                        'Perlu Pembetulan' => 'warning',
                                                        'Tidak Dapat Disahkan' => 'secondary'
                                                    ];

                                                    $badge = $reviewBadge[
                                                        $review['review_status']
                                                    ] ?? 'secondary';
                                                    ?>

                                                    <span class="badge text-bg-<?= $badge ?>">
                                                        <?= stride_escape($review['review_status']) ?>
                                                    </span>
                                                </td>

                                                <td>
                                                    <?= nl2br(stride_escape($review['catatan'] ?? '-')) ?>
                                                </td>

                                                <td>
                                                    <?= stride_escape($review['reviewer_name'] ?? '-') ?>
                                                </td>

                                                <td>
                                                    <?= date(
                                                        'd/m/Y H:i',
                                                        strtotime($review['reviewed_at'])
                                                    ) ?>
                                                </td>

                                            </tr>

                                        <?php endforeach; ?>

                                    <?php else: ?>

                                        <tr>
                                            <td colspan="5" class="text-center text-muted py-4">
                                                Tiada rekod semakan HR setakat ini.
                                            </td>
                                        </tr>

                                    <?php endif; ?>

                                </tbody>

                            </table>

                        </div>

                    </div>

                </div>
                


                <!-- Promotion History -->
                <div class="card border-0 shadow-sm mb-4">

                    <div class="card-body">

                        <h5 class="fw-bold mb-3">
                            <i class="bi bi-clock-history me-2"></i>
                            Sejarah Kenaikan Pangkat
                        </h5>

                        <div class="table-responsive">

                            <table class="table table-hover align-middle">

                                <thead class="table-light">
                                    <tr>
                                        <th>Bil.</th>
                                        <th>Jenis</th>
                                        <th>Skim</th>
                                        <th>Gred Lama</th>
                                        <th>Gred Baharu</th>
                                        <th>Tarikh Kuat Kuasa</th>
                                        <th>No. Rujukan</th>
                                    </tr>
                                </thead>

                                <tbody>

                                    <?php if (!empty($promotionHistory)): ?>

                                        <?php foreach ($promotionHistory as $index => $history): ?>

                                            <tr>
                                                <td><?= $index + 1 ?></td>

                                                <td>
                                                    <?= stride_escape($history['promotion_type'] ?? '-') ?>
                                                </td>

                                                <td>
                                                    <?= stride_escape($history['promotion_scheme'] ?? '-') ?>
                                                </td>

                                                <td>
                                                    <?= stride_escape($history['previous_grade'] ?? '-') ?>
                                                </td>

                                                <td>
                                                    <?= stride_escape($history['new_grade'] ?? '-') ?>
                                                </td>

                                                <td>
                                                    <?= !empty($history['effective_date'])
                                                        ? date('d/m/Y', strtotime($history['effective_date']))
                                                        : '-' ?>
                                                </td>

                                                <td>
                                                    <?= stride_escape($history['reference_number'] ?? '-') ?>
                                                </td>
                                            </tr>

                                        <?php endforeach; ?>

                                    <?php else: ?>

                                        <tr>
                                            <td colspan="7"
                                                class="text-center text-muted py-4">
                                                Tiada sejarah kenaikan pangkat.
                                            </td>
                                        </tr>

                                    <?php endif; ?>

                                </tbody>

                            </table>

                        </div>

                    </div>
                </div>

                <!-- System Information -->
                <div class="card border-0 shadow-sm">

                    <div class="card-body">

                        <h5 class="fw-bold mb-3">
                            <i class="bi bi-info-circle me-2"></i>
                            Maklumat Pemantauan Sistem
                        </h5>

                        <div class="row g-3">

                            <div class="col-md-4">
                                <label class="text-muted small">
                                    Semakan Terakhir
                                </label>

                                <div class="fw-semibold">
                                    <?= !empty($record['last_checked_at'])
                                        ? date('d/m/Y H:i', strtotime($record['last_checked_at']))
                                        : '-' ?>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <label class="text-muted small">
                                    Rekod Dicipta
                                </label>

                                <div class="fw-semibold">
                                    <?= !empty($record['created_at'])
                                        ? date('d/m/Y H:i', strtotime($record['created_at']))
                                        : '-' ?>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <label class="text-muted small">
                                    Kemaskini Terakhir
                                </label>

                                <div class="fw-semibold">
                                    <?= !empty($record['updated_at'])
                                        ? date('d/m/Y H:i', strtotime($record['updated_at']))
                                        : '-' ?>
                                </div>
                            </div>

                        </div>

                    </div>
                </div>

            </div>

        </main>

    </div>

</div>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>
