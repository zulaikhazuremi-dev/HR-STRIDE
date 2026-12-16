
<?php

// Authentication
require_once __DIR__ . '/../../auth/auth_check.php';

// Helper functions
require_once __DIR__ . '/../../includes/functions.php';

// Database connection
require_once __DIR__ . '/../../config/database.php';

// Get total active staff
$stmt = $pdo->query("
    SELECT COUNT(*) 
    FROM staff 
    WHERE is_active = 1
");

$totalStaff = (int) $stmt->fetchColumn();

// Get staff by category
$stmt = $pdo->query("
    SELECT 
        kp.nama_kategori,
        COUNT(s.staff_id) AS total
    FROM kategori_pegawai kp
    LEFT JOIN staff s
        ON s.kategori_pegawai_id = kp.kategori_pegawai_id
        AND s.is_active = 1
    WHERE kp.status_aktif = 1
    GROUP BY kp.kategori_pegawai_id, kp.nama_kategori
    ORDER BY kp.nama_kategori
");

$categoryData = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get staff by department
$stmt = $pdo->query("
    SELECT
        b.nama_bahagian,
        COUNT(DISTINCT s.staff_id) AS total
    FROM bahagian b
    LEFT JOIN staff_placement sp
        ON sp.bahagian_id = b.bahagian_id
        AND sp.end_date IS NULL
    LEFT JOIN staff s
        ON s.staff_id = sp.staff_id
        AND s.is_active = 1
    GROUP BY b.bahagian_id, b.nama_bahagian
    ORDER BY b.nama_bahagian
");

$departmentData = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Page configuration
$pageTitle = 'Dashboard';
$currentPage = 'dashboard';

$breadcrumbs = [
    ['label' => 'Dashboard']
];

$pageCSS = ['dashboard.css'];
$pageJS = ['dashboard.js'];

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

            <!-- Breadcrumb -->
            <?php require_once __DIR__ . '/../../includes/breadcrumbs.php'; ?>

            <!-- Dashboard Content -->
           
            <div class="page-header">
                <h1 class="page-title">Dashboard</h1>
                <p class="page-subtitle">
                    Welcome to STRIDE HR Management System
                </p>
            </div>

            <!-- Summary Cards -->
            
                <div class="dashboard-stats">

                    <div class="dashboard-stat-card">
                        <div class="stat-icon blue">
                            <i class="bi bi-people"></i>
                        </div>
                        <div class="stat-info">
                            <h6>Jumlah Pengisian</h6>
                            <h2><?= number_format($totalStaff) ?></h2>
                        </div>
                    </div>

                    <div class="dashboard-stat-card">
                        <div class="stat-icon green">
                            <i class="bi bi-graph-up-arrow"></i>
                        </div>
                        <div class="stat-info">
                            <h6>Kenaikan Pangkat</h6>
                            <h2>0</h2>
                        </div>
                    </div>

                    <div class="dashboard-stat-card">
                        <div class="stat-icon yellow">
                            <i class="bi bi-calendar-event"></i>
                        </div>
                        <div class="stat-info">
                            <h6>Bakal Bersara</h6>
                            <h2>0</h2>
                        </div>
                    </div>

                    <div class="dashboard-stat-card">
                        <div class="stat-icon pink">
                            <i class="bi bi-briefcase"></i>
                        </div>
                        <div class="stat-info">
                            <h6>Kekosongan Jawatan</h6>
                            <h2>0</h2>
                        </div>
                    </div>

                </div>

                <!-- Dashboard Charts -->
                <div class="dashboard-charts">

                    <div class="dashboard-chart-card">
                        <h5>Pengisian Perjawatan Mengikut Kategori</h5>
                        <div class="chart-container">
                            <canvas id="categoryChart"></canvas>
                        </div>
                    </div>

                    <div class="dashboard-chart-card">
                        <h5>Pengisian Perjawatan Mengikut Bahagian</h5>
                        <div class="chart-container">
                            <canvas id="departmentChart"></canvas>
                        </div>
                    </div>

                </div>


            
            <!-- Chart Data -->
            <script>
                window.dashboardData = {
                    totalStaff: <?= $totalStaff ?>,
                    categories: <?= json_encode($categoryData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>,
                    departments: <?= json_encode($departmentData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>
                };
            </script>

        </main>

    </div>

</div>

<?php

// Footer
require_once __DIR__ . '/../../includes/footer.php';

?>
