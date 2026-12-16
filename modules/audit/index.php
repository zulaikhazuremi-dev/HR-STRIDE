
<?php
require_once __DIR__ . '/../../auth/auth_check.php';
require_once __DIR__ . '/../../config/database.php';

// Admin Access Only
if ((int) ($_SESSION['role_id'] ?? 0) !== 1) {
    http_response_code(403);
    exit('Akses ditolak. Halaman ini hanya untuk Admin.');
}




$search = trim($_GET['search'] ?? '');
$action = $_GET['action'] ?? '';

$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';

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
    WHERE (
        u.username LIKE :search_user
        OR s.full_name LIKE :search_staff
    )
";

$params = [
    ':search_user' => '%' . $search . '%',
    ':search_staff' => '%' . $search . '%'
];

if (in_array($action, ['CREATE', 'UPDATE', 'ARCHIVE', 'RESTORE'], true)) {
    $sql .= " AND al.action = :action";
    $params[':action'] = $action;
}


if ($dateFrom !== '') {
    $sql .= " AND DATE(al.created_at) >= :date_from";
    $params[':date_from'] = $dateFrom;
}

if ($dateTo !== '') {
    $sql .= " AND DATE(al.created_at) <= :date_to";
    $params[':date_to'] = $dateTo;
}

$sql .= " ORDER BY al.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$auditLogs = $stmt->fetchAll(PDO::FETCH_ASSOC);




// Page configuration
$pageTitle = 'Sejarah Audit Trail';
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
            <div class="page-header mb-4">
                <div>
                    <h1>Sejarah Audit Trail</h1>
                    <p>Rekod aktiviti dan perubahan yang dilakukan dalam sistem HR STRIDE.</p>
                </div>
            </div>

            <!-- Audit Trail Table -->
            <div class="card border-0 shadow-sm">
                <div class="card-body">

                    
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold mb-0">Senarai Aktiviti Sistem</h5>

                        <span class="text-muted small">
                            Jumlah rekod: <?= count($auditLogs) ?>
                        </span>
                    </div>

                    <!-- Search Form -->
                    
                    <!-- Search Form -->
                    <form method="GET" action="" class="mb-4">

                        <div class="row g-3 align-items-end">

                            <!-- Search -->
                            <div class="col-md-4">
                                <label class="form-label">Carian</label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="bi bi-search"></i>
                                    </span>

                                    <input
                                        type="text"
                                        name="search"
                                        class="form-control"
                                        placeholder="Username atau nama pegawai..."
                                        value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
                                </div>
                            </div>

                            <!-- Action Filter -->
                            <div class="col-md-2">
                                <label class="form-label">Jenis Tindakan</label>
                                <select name="action" class="form-select">
                                    <option value="">Semua Tindakan</option>
                                    <option value="CREATE" <?= $action === 'CREATE' ? 'selected' : '' ?>>CREATE</option>
                                    <option value="UPDATE" <?= $action === 'UPDATE' ? 'selected' : '' ?>>UPDATE</option>
                                    <option value="ARCHIVE" <?= $action === 'ARCHIVE' ? 'selected' : '' ?>>ARCHIVE</option>
                                    <option value="RESTORE" <?= $action === 'RESTORE' ? 'selected' : '' ?>>RESTORE</option>
                                </select>
                            </div>

                            <!-- Date From -->
                            <div class="col-md-2">
                                <label class="form-label">Tarikh Mula</label>
                                <input
                                    type="date"
                                    name="date_from"
                                    class="form-control"
                                    value="<?= htmlspecialchars($dateFrom, ENT_QUOTES, 'UTF-8') ?>">
                            </div>

                            <!-- Date To -->
                            <div class="col-md-2">
                                <label class="form-label">Tarikh Akhir</label>
                                <input
                                    type="date"
                                    name="date_to"
                                    class="form-control"
                                    value="<?= htmlspecialchars($dateTo, ENT_QUOTES, 'UTF-8') ?>">
                            </div>

                            <!-- Buttons -->
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-search me-1"></i> Cari
                                </button>

                                <a href="index.php" class="btn btn-outline-secondary">
                                    Reset
                                </a>
                            </div>

                        </div>

                    </form>







                    <div class="table-responsive">
                        <table class="table table-hover align-middle">

                            <thead class="table-light">
                                <tr>
                                    <th>Bil.</th>
                                    <th>Tarikh & Masa</th>
                                    <th>Pengguna</th>
                                    <th>Tindakan</th>
                                    <th>Jadual</th>
                                    <th>ID Rekod</th>
                                    <th>Pegawai Terlibat</th>
                                    <th>Tindakan</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php if (!empty($auditLogs)): ?>

                                    <?php foreach ($auditLogs as $i => $log): ?>

                                        <tr>
                                            <td><?= $i + 1 ?></td>

                                            <td>
                                                <?= htmlspecialchars($log['created_at'] ?? '-', ENT_QUOTES, 'UTF-8') ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($log['username'] ?? 'Tidak diketahui', ENT_QUOTES, 'UTF-8') ?>
                                            </td>

                                            <td>
                                                <span class="badge bg-secondary">
                                                    <?= htmlspecialchars($log['action'] ?? '-', ENT_QUOTES, 'UTF-8') ?>
                                                </span>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($log['table_name'] ?? '-', ENT_QUOTES, 'UTF-8') ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars((string) ($log['record_id'] ?? '-'), ENT_QUOTES, 'UTF-8') ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($log['affected_staff_name'] ?? '-', ENT_QUOTES, 'UTF-8') ?>
                                            </td>
                                            <td>
                                                <a href="view.php?id=<?= (int) $log['log_id'] ?>"
                                                class="btn btn-sm btn-outline-primary"
                                                title="Lihat Butiran">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                            </td>
                                        </tr>

                                    <?php endforeach; ?>

                                <?php else: ?>

                                    <tr>
                                        <td colspan="8" class="text-center py-4 text-muted">
                                            <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                                            Tiada rekod audit ditemui.
                                        </td>
                                    </tr>

                                <?php endif; ?>

                            </tbody>

                        </table>
                    </div>

                </div>
            </div>

        </main>

    </div>

</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
