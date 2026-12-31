
<?php

error_reporting(E_ALL);
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');

// ========================================
// 1. AUTHENTICATION & DATABASE
// ========================================

require_once __DIR__ . '/../../auth/auth_check.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

// ========================================
// 2. CSRF TOKEN
// ========================================

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// ========================================
// 3. GET ACTIVE STAFF
// ========================================

$staffSql = "
    SELECT
        staff_id,
        full_name,
        no_jabatan,
        jawatan
    FROM staff
    WHERE is_active = 1
    ORDER BY full_name ASC
";

$staffStmt = $pdo->query($staffSql);
$staffList = $staffStmt->fetchAll(PDO::FETCH_ASSOC);

// ========================================
// 4. GET ACTIVE GRADES
// ========================================

$gradeSql = "
    SELECT
        gred_id,
        gred_code,
        gred_name
    FROM gred
    WHERE status_aktif = 1
    ORDER BY gred_id ASC
";

$gradeStmt = $pdo->query($gradeSql);
$gradeList = $gradeStmt->fetchAll(PDO::FETCH_ASSOC);

// ========================================
// 5. PAGE CONFIGURATION
// ========================================

$pageTitle = 'Tambah Rekod Kenaikan Pangkat';
$currentPage = 'promotion';

// ========================================
// 6. HEADER
// ========================================

require_once __DIR__ . '/../../includes/header.php';

?>

<!-- ========================================
     7. APPLICATION LAYOUT
========================================= -->

<div class="app-container">

    <!-- Sidebar -->
    <?php require_once __DIR__ . '/../../includes/sidebar.php'; ?>

    <!-- Main Area -->
    <div class="main-area">

    <?php require_once __DIR__ . '/../../includes/navbar.php'; ?>
    

<!-- Temporary Navbar Test -->
<!-- <div class="top-navbar p-3">
    Tambah Rekod Kenaikan Pangkat
</div> -->

        <!-- Main Content -->
        <main class="page-content">

            <!-- Page Header -->
            <div class="page-header d-flex justify-content-between align-items-center mb-4">

                <div>
                    <h1>Tambah Rekod Kenaikan Pangkat</h1>
                    <p>Daftar maklumat kenaikan pangkat pegawai STRIDE</p>
                </div>

                <a href="index.php" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left me-1"></i>
                    Kembali
                </a>

            </div>

            <!-- Promotion Form -->
            <?php require_once __DIR__ . '/includes/promotion_form.php'; ?>

        </main>

    </div>

</div>

<!-- Footer -->
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
