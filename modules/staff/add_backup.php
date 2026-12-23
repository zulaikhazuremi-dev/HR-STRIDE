

<?php

// Authentication
require_once __DIR__ . '/../../auth/auth_check.php';

// Helper functions
require_once __DIR__ . '/../../includes/functions.php';

// Database connection
require_once __DIR__ . '/../../config/database.php';


// =====================================
// LOAD DRAFT STAFF (JIKA ADA)
// =====================================

$staff = [];
$selectedGelaranIds = [];

$staffService = [];
$staffPlacement = [];
$staffRetirement = [];
$staffEducation = [];

$staffHealth = [];
$staffHealthConditions = [];
$staffFamilyHealth = [];

$staffFamily = [];
$staffAwards = [];
$staffDependents = [];

// Dapatkan staff_id daripada URL dahulu
$staffId = isset($_GET['staff_id'])
    ? (int) $_GET['staff_id']
    : 0;


if ($staffId > 0) {

    // =====================================
    // 1. MAKLUMAT ASAS PEKERJA
    // =====================================

    $stmt = $pdo->prepare("
        SELECT *
        FROM staff
        WHERE staff_id = :staff_id
        AND record_status = 'draft'
        LIMIT 1
    ");

    $stmt->execute([
        ':staff_id' => $staffId
    ]);

    $staff = $stmt->fetch(PDO::FETCH_ASSOC);

    // Jika draft tidak dijumpai
    if (!$staff) {
        header('Location: index.php');
        exit;
    }


    // =====================================
    // 2. GELARAN
    // =====================================

    $stmt = $pdo->prepare("
        SELECT gelaran_id
        FROM staff_gelaran
        WHERE staff_id = :staff_id
    ");

    $stmt->execute([
        ':staff_id' => $staffId
    ]);

    $selectedGelaranIds = $stmt->fetchAll(PDO::FETCH_COLUMN);


    // =====================================
    // 3. MAKLUMAT PERKHIDMATAN
    // =====================================

    $stmt = $pdo->prepare("
        SELECT *
        FROM staff_service
        WHERE staff_id = :staff_id
        AND end_date IS NULL
        ORDER BY service_id DESC
        LIMIT 1
    ");

    $stmt->execute([
        ':staff_id' => $staffId
    ]);

    $staffService = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];


    // =====================================
    // 4. MAKLUMAT PENEMPATAN
    // =====================================

    $stmt = $pdo->prepare("
        SELECT *
        FROM staff_placement
        WHERE staff_id = :staff_id
        AND end_date IS NULL
        ORDER BY placement_id DESC
        LIMIT 1
    ");

    $stmt->execute([
        ':staff_id' => $staffId
    ]);

    $staffPlacement = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];


    // =====================================
    // 5. MAKLUMAT PERSARAAN
    // =====================================

    $stmt = $pdo->prepare("
        SELECT *
        FROM staff_retirement
        WHERE staff_id = :staff_id
        ORDER BY retirement_id DESC
        LIMIT 1
    ");

    $stmt->execute([
        ':staff_id' => $staffId
    ]);

    $staffRetirement = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];



    // =====================================
    // 6. MAKLUMAT AKADEMIK
    // =====================================

    $stmt = $pdo->prepare("
        SELECT
            education_id,
            tahap_akademik_id,
            nama_ijazah,
            institusi,
            bidang_id,
            tahun_dianugerahkan,
            lokasi_pengajian_id
        FROM staff_education
        WHERE staff_id = :staff_id
        ORDER BY education_id ASC
    ");

    $stmt->execute([
        ':staff_id' => $staffId
    ]);

    $staffEducation = $stmt->fetchAll(PDO::FETCH_ASSOC);


    // =====================================
    // 7. MAKLUMAT KESIHATAN
    // =====================================

    $stmt = $pdo->prepare("
        SELECT *
        FROM staff_health
        WHERE staff_id = :staff_id
        LIMIT 1
    ");

    $stmt->execute([
        ':staff_id' => $staffId
    ]);

    $staffHealth = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];


    // =====================================
    // 8. SENARAI PENYAKIT PEKERJA
    // =====================================

    $stmt = $pdo->prepare("
        SELECT *
        FROM staff_health_condition
        WHERE staff_id = :staff_id
        ORDER BY condition_id ASC
    ");

    $stmt->execute([
        ':staff_id' => $staffId
    ]);

    $staffHealthConditions = $stmt->fetchAll(PDO::FETCH_ASSOC);


    // =====================================
    // 9. MAKLUMAT AHLI KELUARGA SAKIT / OKU
    // =====================================

    $stmt = $pdo->prepare("
        SELECT *
        FROM staff_family_health
        WHERE staff_id = :staff_id
        ORDER BY id ASC
    ");

    $stmt->execute([
        ':staff_id' => $staffId
    ]);

    $staffFamilyHealth = $stmt->fetchAll(PDO::FETCH_ASSOC);



    // =====================================
            // 10. MAKLUMAT KELUARGA / PASANGAN
            // =====================================

            $stmt = $pdo->prepare("
                SELECT *
                FROM staff_family
                WHERE staff_id = :staff_id
                LIMIT 1
            ");

            $stmt->execute([
                ':staff_id' => $staffId
            ]);

            $staffFamily = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];


            // =====================================
            // 11. MAKLUMAT ANUGERAH
            // =====================================

            $stmt = $pdo->prepare("
                SELECT *
                FROM staff_awards
                WHERE staff_id = :staff_id
                ORDER BY award_id ASC
            ");

            $stmt->execute([
                ':staff_id' => $staffId
            ]);

            $staffAwards = $stmt->fetchAll(PDO::FETCH_ASSOC);


            // =====================================
            // 12. MAKLUMAT TANGGUNGAN
            // =====================================

            $stmt = $pdo->prepare("
                SELECT *
                FROM staff_dependents
                WHERE staff_id = :staff_id
                ORDER BY dependent_id ASC
            ");

            $stmt->execute([
                ':staff_id' => $staffId
            ]);

            $staffDependents = $stmt->fetchAll(PDO::FETCH_ASSOC);






    }


// =====================================
// PAGE CONFIGURATION
// =====================================

$pageTitle = $staffId > 0
    ? 'Sambung Draft Pekerja'
    : 'Tambah Pekerja';

$currentPage = 'staff';

$breadcrumbs = [
    ['label' => 'Dashboard', 'url' => '../../modules/dashboard/index.php'],
    ['label' => 'Maklumat Pekerja', 'url' => 'index.php'],
    ['label' => 'Tambah Pekerja']
];

$pageCSS = [
    'modules/staff/assets/staff.css'
];

$pageJS = [
    'modules/staff/assets/staff.js'
];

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

            <!-- Page Heading -->
            <div class="page-header d-flex justify-content-between align-items-center mb-4">

                <div>
                    <h1 class="page-title">
                        <?= $staffId > 0 ? 'Sambung Draft Pekerja' : 'Tambah Pekerja' ?>
                    </h1>
                    <p class="page-subtitle">
                        Rekod Pegawai Baharu
                    </p>
                </div>

                <a href="index.php" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left"></i>
                    Kembali
                </a>

            </div>

            <!-- Step Navigation -->
            <div class="card shadow-sm mb-4">
                <div class="card-body">

                    <div class="staff-stepper">

                        <div class="staff-step active" data-step="1">
                            <span class="step-number">1</span>
                            <span>Maklumat Asas</span>
                        </div>

                        <div class="staff-step" data-step="2">
                            <span class="step-number">2</span>
                            <span>Perkhidmatan</span>
                        </div>

                        <div class="staff-step" data-step="3">
                            <span class="step-number">3</span>
                            <span>Akademik</span>
                        </div>

                        <div class="staff-step" data-step="4">
                            <span class="step-number">4</span>
                            <span>Kesihatan</span>
                        </div>

                        <div class="staff-step" data-step="5">
                            <span class="step-number">5</span>
                            <span>Lain-lain</span>
                        </div>

                        <div class="staff-step" data-step="6">
                            <span class="step-number">6</span>
                            <span>Semakan</span>
                        </div>

                    </div>

                </div>
            </div>

            <!-- Staff Form -->
            <?php require_once __DIR__ . '/includes/staff_form.php'; ?>

        </main>

    </div>

</div>

<?php

// Footer
require_once __DIR__ . '/../../includes/footer.php';

?>
