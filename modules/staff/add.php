
<?php

// Authentication
require_once __DIR__ . '/../../auth/auth_check.php';

// Helper functions
require_once __DIR__ . '/../../includes/functions.php';

// Database connection
require_once __DIR__ . '/../../config/database.php';


// =====================================
// MODE & STAFF ID
// =====================================

$staffId = isset($_GET['staff_id'])
    ? (int) $_GET['staff_id']
    : 0;

$isEditMode = (
    isset($_GET['mode']) &&
    $_GET['mode'] === 'edit'
);


// =====================================
// INITIALIZE DATA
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


// =====================================
// LOAD STAFF DATA
// =====================================

if ($staffId > 0) {

    // Edit mode: completed
    // Resume mode: draft

    $allowedStatus = $isEditMode
        ? 'completed'
        : 'draft';

    $stmt = $pdo->prepare("
        SELECT *
        FROM staff
        WHERE staff_id = :staff_id
          AND record_status = :record_status
        LIMIT 1
    ");

    $stmt->execute([
        ':staff_id' => $staffId,
        ':record_status' => $allowedStatus
    ]);

    $staff = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$staff) {
        header('Location: index.php');
        exit;
    }


    // =====================================
    // 1. GELARAN
    // =====================================

    $stmt = $pdo->prepare("
        SELECT gelaran_id
        FROM staff_gelaran
        WHERE staff_id = :staff_id
    ");

    $stmt->execute([':staff_id' => $staffId]);

    $selectedGelaranIds = $stmt->fetchAll(PDO::FETCH_COLUMN);


    // =====================================
    // 2. MAKLUMAT PERKHIDMATAN
    // =====================================

    $stmt = $pdo->prepare("
        SELECT *
        FROM staff_service
        WHERE staff_id = :staff_id
          AND end_date IS NULL
        ORDER BY service_id DESC
        LIMIT 1
    ");

    $stmt->execute([':staff_id' => $staffId]);

    $staffService = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];


    // =====================================
    // 3. MAKLUMAT PENEMPATAN
    // =====================================

    $stmt = $pdo->prepare("
        SELECT *
        FROM staff_placement
        WHERE staff_id = :staff_id
          AND end_date IS NULL
        ORDER BY placement_id DESC
        LIMIT 1
    ");

    $stmt->execute([':staff_id' => $staffId]);

    $staffPlacement = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];


    // =====================================
    // 4. MAKLUMAT PERSARAAN
    // =====================================

    $stmt = $pdo->prepare("
        SELECT *
        FROM staff_retirement
        WHERE staff_id = :staff_id
        ORDER BY retirement_id DESC
        LIMIT 1
    ");

    $stmt->execute([':staff_id' => $staffId]);

    $staffRetirement = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];


    // =====================================
    // 5. MAKLUMAT AKADEMIK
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

    $stmt->execute([':staff_id' => $staffId]);

    $staffEducation = $stmt->fetchAll(PDO::FETCH_ASSOC);


    // =====================================
    // 6. MAKLUMAT KESIHATAN
    // =====================================

    $stmt = $pdo->prepare("
        SELECT *
        FROM staff_health
        WHERE staff_id = :staff_id
        LIMIT 1
    ");

    $stmt->execute([':staff_id' => $staffId]);

    $staffHealth = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];


    // =====================================
    // 7. SENARAI PENYAKIT PEGAWAI
    // =====================================

    $stmt = $pdo->prepare("
        SELECT *
        FROM staff_health_condition
        WHERE staff_id = :staff_id
        ORDER BY condition_id ASC
    ");

    $stmt->execute([':staff_id' => $staffId]);

    $staffHealthConditions = $stmt->fetchAll(PDO::FETCH_ASSOC);


    // =====================================
    // 8. MAKLUMAT KESIHATAN KELUARGA
    // =====================================

    $stmt = $pdo->prepare("
        SELECT *
        FROM staff_family_health
        WHERE staff_id = :staff_id
        ORDER BY id ASC
    ");

    $stmt->execute([':staff_id' => $staffId]);

    $staffFamilyHealth = $stmt->fetchAll(PDO::FETCH_ASSOC);


    // =====================================
    // 9. MAKLUMAT KELUARGA / PASANGAN
    // =====================================

    $stmt = $pdo->prepare("
        SELECT *
        FROM staff_family
        WHERE staff_id = :staff_id
        LIMIT 1
    ");

    $stmt->execute([':staff_id' => $staffId]);

    $staffFamily = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];


    // =====================================
    // 10. MAKLUMAT ANUGERAH
    // =====================================

    $stmt = $pdo->prepare("
        SELECT *
        FROM staff_awards
        WHERE staff_id = :staff_id
        ORDER BY award_id ASC
    ");

    $stmt->execute([':staff_id' => $staffId]);

    $staffAwards = $stmt->fetchAll(PDO::FETCH_ASSOC);


    // =====================================
    // 11. MAKLUMAT TANGGUNGAN
    // =====================================

    $stmt = $pdo->prepare("
        SELECT *
        FROM staff_dependents
        WHERE staff_id = :staff_id
        ORDER BY dependent_id ASC
    ");

    $stmt->execute([':staff_id' => $staffId]);

    $staffDependents = $stmt->fetchAll(PDO::FETCH_ASSOC);

}


// =====================================
// PAGE CONFIGURATION
// =====================================

if ($isEditMode) {
    $pageTitle = 'Edit Maklumat Pegawai';
    $headingTitle = 'Edit Maklumat Pegawai';
    $headingSubtitle = 'Kemaskini maklumat pegawai sedia ada.';
} elseif ($staffId > 0) {
    $pageTitle = 'Sambung Draft Pekerja';
    $headingTitle = 'Sambung Draft Pekerja';
    $headingSubtitle = 'Teruskan melengkapkan maklumat pegawai.';
} else {
    $pageTitle = 'Tambah Pekerja';
    $headingTitle = 'Tambah Pekerja';
    $headingSubtitle = 'Rekod Pegawai Baharu';
}

$currentPage = 'staff';

$breadcrumbs = [
    ['label' => 'Dashboard', 'url' => '../../modules/dashboard/index.php'],
    ['label' => 'Maklumat Pekerja', 'url' => 'index.php'],
    ['label' => $pageTitle]
];

$pageCSS = [
    'modules/staff/assets/staff.css'
];

$pageJS = [
    'modules/staff/assets/staff.js'
];

require_once __DIR__ . '/../../includes/header.php';

?>

<div class="app-container">

    <?php require_once __DIR__ . '/../../includes/sidebar.php'; ?>

    <div class="main-area">

        <?php require_once __DIR__ . '/../../includes/navbar.php'; ?>

        <main class="page-content">

            <?php require_once __DIR__ . '/../../includes/breadcrumbs.php'; ?>

            <div class="page-header d-flex justify-content-between align-items-center mb-4">

                <div>
                    <h1 class="page-title">
                        <?= stride_escape($headingTitle) ?>
                    </h1>

                    <p class="page-subtitle">
                        <?= stride_escape($headingSubtitle) ?>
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
                            <span>Persaraan</span>
                        </div>

                        <div class="staff-step" data-step="6">
                            <span class="step-number">6</span>
                            <span>Lain-lain</span>
                        </div>

                        <div class="staff-step" data-step="7">
                            <span class="step-number">7</span>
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

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
