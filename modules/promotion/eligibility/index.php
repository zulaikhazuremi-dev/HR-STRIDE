
<?php

require_once __DIR__ . '/../../../auth/auth_check.php';
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../includes/functions.php';

// Pastikan pengguna mempunyai akses HR.
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../../login.php');
    exit;
}

// Filter
$search = trim($_GET['search'] ?? '');
$category = $_GET['category'] ?? '';
$group = $_GET['group'] ?? '';
$status = $_GET['status'] ?? '';

$where = [
    'pet.is_active = 1'
];

$params = [];

// Search nama pegawai
if ($search !== '') {
    $where[] = 's.full_name LIKE :search';
    $params[':search'] = "%{$search}%";
}

// Filter kategori
if (in_array($category, ['2', '3'], true)) {
    $where[] = 's.kategori_pegawai_id = :category';
    $params[':category'] = (int) $category;
}

// Filter Q / XQ
if ($group === 'Q') {
    $where[] = 's.kategori_perjawatan_id = 8';
} elseif ($group === 'XQ') {
    $where[] = 's.kategori_perjawatan_id <> 8';
}

// Filter status
$allowedStatuses = [
    'Belum Layak',
    'Layak Disemak',
    'Perlu Semakan HR'
];

if (in_array($status, $allowedStatuses, true)) {
    $where[] = 'pet.tracking_status = :status';
    $params[':status'] = $status;
}

$whereSQL = implode(' AND ', $where);

// Statistik
$statsSQL = "
    SELECT
        COUNT(DISTINCT pet.staff_id) AS total_staff,

        COUNT(DISTINCT CASE
            WHEN pet.tracking_status = 'Layak Disemak'
            THEN pet.staff_id
        END) AS eligible_staff,

        COUNT(DISTINCT CASE
            WHEN pet.tracking_status = 'Belum Layak'
            THEN pet.staff_id
        END) AS not_eligible_staff,

        COUNT(DISTINCT CASE
            WHEN pet.tracking_status = 'Perlu Semakan HR'
            THEN pet.staff_id
        END) AS review_staff

    FROM promotion_eligibility_tracking pet
    INNER JOIN staff s
        ON pet.staff_id = s.staff_id

    WHERE {$whereSQL}
";

$statsStmt = $pdo->prepare($statsSQL);
$statsStmt->execute($params);
$stats = $statsStmt->fetch(PDO::FETCH_ASSOC);

// Senarai tracking
$listSQL = "
    SELECT
        pet.tracking_id,
        pet.staff_id,
        s.full_name,
        s.no_jabatan,
        s.kategori_pegawai_id,
        s.kategori_perjawatan_id,

        g.gred_code,

        pet.tracking_code,
        pet.promotion_route,
        pet.reference_date,
        pet.required_months,
        pet.eligible_date,
        pet.tracking_status

    FROM promotion_eligibility_tracking pet

    INNER JOIN staff s
        ON pet.staff_id = s.staff_id

    LEFT JOIN gred g
        ON pet.current_grade_id = g.gred_id

    WHERE {$whereSQL}

    ORDER BY
        CASE pet.tracking_status
            WHEN 'Layak Disemak' THEN 1
            WHEN 'Perlu Semakan HR' THEN 2
            ELSE 3
        END,
        pet.eligible_date ASC,
        s.full_name ASC
";

$listStmt = $pdo->prepare($listSQL);
$listStmt->execute($params);
$trackingRecords = $listStmt->fetchAll(PDO::FETCH_ASSOC);

?>

<?php

$pageTitle = 'Pemantauan Kelayakan Kenaikan Pangkat';
$currentPage = 'promotion-eligibility';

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

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1">
                Pemantauan Kelayakan Kenaikan Pangkat
            </h4>

            <p class="text-muted mb-0">
                Pemantauan tempoh dan kelayakan pegawai.
            </p>
        </div>
    </div>

    <!-- Statistik -->
    <div class="row g-3 mb-4">

        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">
                        Jumlah Pegawai
                    </div>

                    <h3 class="fw-bold mb-0">
                        <?= (int) $stats['total_staff'] ?>
                    </h3>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">
                        Layak Disemak
                    </div>

                    <h3 class="fw-bold text-success mb-0">
                        <?= (int) $stats['eligible_staff'] ?>
                    </h3>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">
                        Belum Layak
                    </div>

                    <h3 class="fw-bold text-primary mb-0">
                        <?= (int) $stats['not_eligible_staff'] ?>
                    </h3>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">
                        Perlu Semakan HR
                    </div>

                    <h3 class="fw-bold text-warning mb-0">
                        <?= (int) $stats['review_staff'] ?>
                    </h3>
                </div>
            </div>
        </div>

    </div>

    <!-- Filter -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">

            <form method="GET" class="row g-3" id="eligibilityFilterForm">

                <div class="col-md-4">
                    <label class="form-label">
                        Cari Pegawai
                    </label>

                    <input
                        type="text"
                        id="searchInput"
                        name="search"
                        class="form-control"
                        placeholder="Nama pegawai..."
                        value="<?= stride_escape($search) ?>"
                    >
                </div>

                <div class="col-md-2">
                    <label class="form-label">
                        Kategori
                    </label>

                    <select name="category" class="form-select" onchange="this.form.submit()">
                        <option value="">Semua</option>

                        <option value="2"
                            <?= $category === '2' ? 'selected' : '' ?>>
                            P&P
                        </option>

                        <option value="3"
                            <?= $category === '3' ? 'selected' : '' ?>>
                            Pelaksana
                        </option>
                    </select>
                </div>

                <div class="col-md-2">
                    <label class="form-label">
                        Kumpulan
                    </label>

                    <select name="group" class="form-select" onchange="this.form.submit()">
                        <option value="">Semua</option>

                        <option value="Q"
                            <?= $group === 'Q' ? 'selected' : '' ?>>
                            Q
                        </option>

                        <option value="XQ"
                            <?= $group === 'XQ' ? 'selected' : '' ?>>
                            XQ
                        </option>
                    </select>
                </div>

                <div class="col-md-2">
                    <label class="form-label">
                        Status
                    </label>

                    <select name="status" class="form-select" onchange="this.form.submit()">
                        <option value="">Semua</option>

                        <?php foreach ($allowedStatuses as $item): ?>
                            <option value="<?= stride_escape($item) ?>"
                                <?= $status === $item ? 'selected' : '' ?>>
                                <?= stride_escape($item) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="col-md-2 d-flex align-items-end">

                    <a href="index.php"
                    class="btn btn-outline-secondary w-100">
                        <i class="bi bi-arrow-counterclockwise me-1"></i>
                        Reset
                    </a>

                </div>

            </form>

        </div>
    </div>

    <!-- Jadual -->
    <div class="card border-0 shadow-sm">

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-hover align-middle">

                    <thead>
                        <tr>
                            <th>Bil.</th>
                            <th>Nama Pegawai</th>
                            <th>Kategori</th>
                            <th>Gred</th>
                            <th>Laluan</th>
                            <th>Tarikh Rujukan</th>
                            <th>Tempoh</th>
                            <th>Tarikh Layak</th>
                            <th>Status</th>
                            <th>Tindakan</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (empty($trackingRecords)): ?>

                        <tr>
                            <td colspan="10"
                                class="text-center text-muted py-4">
                                Tiada rekod pemantauan ditemui.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($trackingRecords as $index => $record): ?>

                            <tr>
                                <td><?= $index + 1 ?></td>

                                <td>
                                    <div class="fw-semibold">
                                        <?= stride_escape($record['full_name']) ?>
                                    </div>

                                    <small class="text-muted">
                                        <?= stride_escape($record['no_jabatan'] ?? '-') ?>
                                    </small>
                                </td>

                                <td>
                                    <?= (int) $record['kategori_pegawai_id'] === 2
                                        ? 'P&P'
                                        : 'Pelaksana' ?>
                                </td>

                                <td>
                                    <?= stride_escape($record['gred_code'] ?? '-') ?>
                                </td>

                                <td>
                                    <?= stride_escape($record['promotion_route']) ?>
                                </td>

                                <td>
                                    <?= !empty($record['reference_date'])
                                        ? date('d/m/Y', strtotime($record['reference_date']))
                                        : '-' ?>
                                </td>

                                <td>
                                    <?= (int) $record['required_months'] ?> bulan
                                </td>

                                <td>
                                    <?= !empty($record['eligible_date'])
                                        ? date('d/m/Y', strtotime($record['eligible_date']))
                                        : '-' ?>
                                </td>

                                <td>
                                    <?= stride_eligibility_status_badge($record['tracking_status']) ?>
                                </td>

                                <td>
                                    <a href="view.php?id=<?= (int) $record['tracking_id'] ?>"
                                    class="btn btn-sm btn-outline-primary"
                                    title="Lihat Maklumat">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>
    </div>

            </div>

        </main>

    </div>

</div>


<script>
document.addEventListener('DOMContentLoaded', function () {

    const searchInput = document.getElementById('searchInput');
    const filterForm = document.getElementById('eligibilityFilterForm');

    let searchTimer;

    searchInput.addEventListener('input', function () {

        clearTimeout(searchTimer);

        searchTimer = setTimeout(function () {
            filterForm.submit();
        }, 1000);

    });

});
</script>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>