
<?php
require_once __DIR__ . '/../../auth/auth_check.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

// Generate CSRF Token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Get archived promotion records
$sql = "
    SELECT
        sph.*,
        s.full_name,
        s.no_jabatan,
        pg.gred_code AS previous_grade,
        ng.gred_code AS new_grade
    FROM staff_promotion_history sph
    LEFT JOIN staff s
        ON sph.staff_id = s.staff_id
    LEFT JOIN gred pg
        ON sph.previous_grade_id = pg.gred_id
    LEFT JOIN gred ng
        ON sph.new_grade_id = ng.gred_id
    WHERE sph.is_archived = 1
    ORDER BY sph.archived_at DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute();

$archivedRecords = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalRecords = count($archivedRecords);

// Page configuration
$pageTitle = 'Rekod Kenaikan Pangkat Diarkibkan';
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

            <!-- Notifications -->
            <?php if (isset($_GET['restored'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle me-2"></i>
                    Rekod kenaikan pangkat berjaya dipulihkan.
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['restore_error'])): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-circle me-2"></i>
                    Rekod gagal dipulihkan. Sila cuba lagi.
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Page Header -->
            <div class="page-header d-flex justify-content-between align-items-center">

                <div>
                    <h1>Rekod Kenaikan Pangkat Diarkibkan</h1>
                    <p>Senarai rekod kenaikan pangkat yang telah diarkibkan.</p>
                </div>

                <a href="index.php" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left me-1"></i>
                    Kembali
                </a>

            </div>

            <!-- Archived Records Table -->
            <div class="card border-0 shadow-sm">

                <div class="card-body">

                    <div class="d-flex justify-content-between align-items-center mb-3">

                        <h5 class="fw-bold mb-0">
                            Senarai Rekod Diarkibkan
                        </h5>

                        <span class="text-muted small">
                            Jumlah rekod: <?= $totalRecords ?>
                        </span>

                    </div>

                    <div class="table-responsive">

                        <table class="table table-hover align-middle">

                            <thead class="table-light">
                                <tr>
                                    <th>Bil.</th>
                                    <th>Nama Pegawai</th>
                                    <th>No. Jabatan</th>
                                    <th>Gred Asal</th>
                                    <th>Gred Baharu</th>
                                    <th>Tarikh Kuat Kuasa</th>
                                    <th>Tarikh Arkib</th>
                                    <th>Tindakan</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php if (!empty($archivedRecords)): ?>

                                    <?php foreach ($archivedRecords as $i => $record): ?>

                                        <tr>

                                            <td><?= $i + 1 ?></td>

                                            <td>
                                                <?= htmlspecialchars($record['full_name'] ?? '-', ENT_QUOTES, 'UTF-8') ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($record['no_jabatan'] ?? '-', ENT_QUOTES, 'UTF-8') ?>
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
                                                <?= !empty($record['archived_at'])
                                                    ? date('d/m/Y H:i', strtotime($record['archived_at']))
                                                    : '-' ?>
                                            </td>

                                            <td>

                                                <form action="restore.php" method="POST" class="d-inline"
                                                    onsubmit="return confirm('Adakah anda pasti mahu memulihkan rekod ini?');">

                                                    <input type="hidden" name="csrf_token"
                                                        value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                                                    <input type="hidden" name="promotion_id"
                                                        value="<?= (int) $record['promotion_id'] ?>">

                                                    <button type="submit"
                                                        class="btn btn-sm btn-outline-success"
                                                        title="Restore">

                                                        <i class="bi bi-arrow-counterclockwise"></i>
                                                        Restore

                                                    </button>

                                                </form>

                                            </td>

                                        </tr>

                                    <?php endforeach; ?>

                                <?php else: ?>

                                    <tr>
                                        <td colspan="8" class="text-center py-4 text-muted">
                                            <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                                            Tiada rekod diarkibkan.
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
