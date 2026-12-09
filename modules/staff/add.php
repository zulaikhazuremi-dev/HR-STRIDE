
<?php

// Authentication
require_once __DIR__ . '/../../auth/auth_check.php';

// Helper functions
require_once __DIR__ . '/../../includes/functions.php';

// Database connection
require_once __DIR__ . '/../../config/database.php';

// Page configuration
$pageTitle = 'Tambah Pekerja';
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
                    <h1 class="page-title">Tambah Pekerja</h1>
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
                            <span>Peribadi & Kesihatan</span>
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
