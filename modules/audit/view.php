
<?php
require_once __DIR__ . '/../../auth/auth_check.php';
require_once __DIR__ . '/../../config/database.php';

// Admin Access Only
if ((int) ($_SESSION['role_id'] ?? 0) !== 1) {
    http_response_code(403);
    exit('Akses ditolak. Halaman ini hanya untuk Admin.');
}

// Get audit ID
$logId = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($logId <= 0) {
    header('Location: index.php');
    exit;
}

// Get audit details
$sql = "
    SELECT
        al.*,
        u.username,
        s.full_name AS affected_staff_name
    FROM audit_logs al
    LEFT JOIN users u
        ON al.user_id = u.user_id
    LEFT JOIN staff s
        ON al.affected_staff_id = s.staff_id
    WHERE al.log_id = :log_id
    LIMIT 1
";

$stmt = $pdo->prepare($sql);
$stmt->execute([':log_id' => $logId]);

$audit = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$audit) {
    header('Location: index.php?not_found=1');
    exit;
}

// Convert JSON values into arrays
$oldValues = !empty($audit['old_values'])
    ? json_decode($audit['old_values'], true)
    : [];

$newValues = !empty($audit['new_values'])
    ? json_decode($audit['new_values'], true)
    : [];

// Page configuration
$pageTitle = 'Butiran Audit Trail';
$currentPage = 'audit';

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

            <!-- Page Header -->
            <div class="page-header d-flex justify-content-between align-items-center">

                <div>
                    <h1>Butiran Audit Trail</h1>
                    <p>Maklumat terperinci aktiviti sistem.</p>
                </div>

                <a href="index.php" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left me-1"></i>
                    Kembali
                </a>

            </div>

            <!-- Activity Information -->
            <div class="card border-0 shadow-sm mb-4">

                <div class="card-body">

                    <h5 class="fw-bold mb-3">Maklumat Aktiviti</h5>

                    <div class="row g-3">

                        <div class="col-md-4">
                            <label class="text-muted small">Pengguna</label>
                            <div class="fw-semibold">
                                <?= htmlspecialchars($audit['username'] ?? 'Tidak diketahui', ENT_QUOTES, 'UTF-8') ?>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <label class="text-muted small">Tindakan</label>
                            <div>
                                <span class="badge bg-secondary">
                                    <?= htmlspecialchars($audit['action'], ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <label class="text-muted small">Tarikh & Masa</label>
                            <div class="fw-semibold">
                                <?= htmlspecialchars($audit['created_at'], ENT_QUOTES, 'UTF-8') ?>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <label class="text-muted small">Jadual</label>
                            <div class="fw-semibold">
                                <?= htmlspecialchars($audit['table_name'], ENT_QUOTES, 'UTF-8') ?>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <label class="text-muted small">ID Rekod</label>
                            <div class="fw-semibold">
                                <?= htmlspecialchars((string) ($audit['record_id'] ?? '-'), ENT_QUOTES, 'UTF-8') ?>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <label class="text-muted small">Pegawai Terlibat</label>
                            <div class="fw-semibold">
                                <?= htmlspecialchars($audit['affected_staff_name'] ?? '-', ENT_QUOTES, 'UTF-8') ?>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <label class="text-muted small">Alamat IP</label>
                            <div class="fw-semibold">
                                <?= htmlspecialchars($audit['ip_address'] ?? '-', ENT_QUOTES, 'UTF-8') ?>
                            </div>
                        </div>

                    </div>

                </div>

            </div>

            <!-- Before and After -->
            <div class="row g-4">

                <!-- Old Values -->
                <div class="col-md-6">

                    <div class="card border-0 shadow-sm h-100">

                        <div class="card-header bg-light">
                            <h5 class="fw-bold mb-0">
                                <i class="bi bi-arrow-left-circle me-2"></i>
                                Data Sebelum
                            </h5>
                        </div>

                        <div class="card-body">

                            <?php if (!empty($oldValues)): ?>

                                <?php foreach ($oldValues as $key => $value): ?>

                                    <div class="mb-3">
                                        <label class="text-muted small">
                                            <?= htmlspecialchars(ucwords(str_replace('_', ' ', $key)), ENT_QUOTES, 'UTF-8') ?>
                                        </label>

                                        <div class="fw-semibold">
                                            <?= htmlspecialchars(
                                                is_array($value)
                                                    ? json_encode($value, JSON_UNESCAPED_UNICODE)
                                                    : (string) ($value ?? '-'),
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </div>
                                    </div>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <p class="text-muted mb-0">
                                    Tiada data sebelum perubahan.
                                </p>

                            <?php endif; ?>

                        </div>

                    </div>

                </div>

                <!-- New Values -->
                <div class="col-md-6">

                    <div class="card border-0 shadow-sm h-100">

                        <div class="card-header bg-light">
                            <h5 class="fw-bold mb-0">
                                <i class="bi bi-arrow-right-circle me-2"></i>
                                Data Selepas
                            </h5>
                        </div>

                        <div class="card-body">

                            <?php if (!empty($newValues)): ?>

                                <?php foreach ($newValues as $key => $value): ?>

                                    <div class="mb-3">
                                        <label class="text-muted small">
                                            <?= htmlspecialchars(ucwords(str_replace('_', ' ', $key)), ENT_QUOTES, 'UTF-8') ?>
                                        </label>

                                        <div class="fw-semibold">
                                            <?= htmlspecialchars(
                                                is_array($value)
                                                    ? json_encode($value, JSON_UNESCAPED_UNICODE)
                                                    : (string) ($value ?? '-'),
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </div>
                                    </div>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <p class="text-muted mb-0">
                                    Tiada data selepas perubahan.
                                </p>

                            <?php endif; ?>

                        </div>

                    </div>

                </div>

            </div>

        </main>

    </div>

</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
