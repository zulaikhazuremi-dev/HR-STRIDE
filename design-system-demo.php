
<?php

// ========================================
// HR STRIDE - DESIGN SYSTEM DEMO
// ========================================

session_start();

require_once 'includes/functions.php';

// Demo user information
$_SESSION['username'] = $_SESSION['username'] ?? 'Administrator';
$_SESSION['role_name'] = $_SESSION['role_name'] ?? 'Admin';

// Page configuration
$pageTitle = 'Design System Demo';
$currentPage = 'dashboard';

$breadcrumbs = [
    [
        'label' => 'Design System Demo'
    ]
];

$pageCSS = [];
$pageJS = [];

// Load header
require_once 'includes/header.php';

?>

<div class="app-container">

    <!-- SIDEBAR -->
    <?php require_once 'includes/sidebar.php'; ?>

    <!-- MAIN AREA -->
    <div class="main-area">

        <!-- NAVBAR -->
        <?php require_once 'includes/navbar.php'; ?>

        <!-- PAGE CONTENT -->
        <main class="page-content">

            <!-- BREADCRUMBS -->
            <?php require_once 'includes/breadcrumbs.php'; ?>


            <!-- PAGE HEADER -->
            <div class="page-header">

                <h1>Design System Demo</h1>

                <p>
                    Contoh penggunaan komponen standard HR STRIDE.
                </p>

            </div>


            <!-- DASHBOARD CARDS -->
            <div class="row g-3 mb-4">

                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="stride-card">

                        <div class="text-muted small">
                            Jumlah Pekerja
                        </div>

                        <h3 class="fw-bold mt-2 mb-0">250</h3>

                        <small class="text-success">
                            <i class="bi bi-people"></i>
                            Contoh data
                        </small>

                    </div>
                </div>


                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="stride-card">

                        <div class="text-muted small">
                            Permohonan Cuti
                        </div>

                        <h3 class="fw-bold mt-2 mb-0">18</h3>

                        <small class="text-warning">
                            <i class="bi bi-clock"></i>
                            Menunggu tindakan
                        </small>

                    </div>
                </div>


                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="stride-card">

                        <div class="text-muted small">
                            Kenaikan Pangkat
                        </div>

                        <h3 class="fw-bold mt-2 mb-0">12</h3>

                        <small class="text-info">
                            <i class="bi bi-award"></i>
                            Contoh data
                        </small>

                    </div>
                </div>


                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="stride-card">

                        <div class="text-muted small">
                            Jawatan Kosong
                        </div>

                        <h3 class="fw-bold mt-2 mb-0">5</h3>

                        <small class="text-danger">
                            <i class="bi bi-briefcase"></i>
                            Contoh data
                        </small>

                    </div>
                </div>

            </div>


            <!-- BUTTON COMPONENTS -->
            <div class="stride-card">

                <div class="stride-card-header">
                    <h5 class="stride-card-title">
                        Button Components
                    </h5>
                </div>

                <div class="d-flex flex-wrap gap-2">

                    <button class="btn btn-stride">
                        <i class="bi bi-plus-circle"></i>
                        Tambah
                    </button>

                    <button class="btn btn-stride-outline">
                        <i class="bi bi-arrow-left"></i>
                        Kembali
                    </button>

                    <button class="btn btn-stride-success">
                        <i class="bi bi-check-circle"></i>
                        Simpan
                    </button>

                    <button class="btn btn-stride-danger">
                        <i class="bi bi-trash"></i>
                        Padam
                    </button>

                </div>

            </div>


            <!-- FORM COMPONENTS -->
            <div class="stride-card">

                <div class="stride-card-header">
                    <h5 class="stride-card-title">
                        Form Components
                    </h5>
                </div>

                <div class="row">

                    <div class="col-md-6">

                        <div class="stride-form-group">

                            <label class="stride-form-label">
                                Nama Penuh
                                <span class="stride-required">*</span>
                            </label>

                            <input
                                type="text"
                                class="form-control stride-form-control"
                                placeholder="Masukkan nama penuh"
                            >

                        </div>

                    </div>


                    <div class="col-md-6">

                        <div class="stride-form-group">

                            <label class="stride-form-label">
                                Nombor Jabatan
                            </label>

                            <input
                                type="text"
                                class="form-control stride-form-control"
                                placeholder="Contoh: 12345"
                            >

                        </div>

                    </div>


                    <div class="col-md-6">

                        <div class="stride-form-group">

                            <label class="stride-form-label">
                                Jawatan
                            </label>

                            <select class="form-select stride-form-control">

                                <option value="">Pilih jawatan</option>
                                <option>Pegawai Tadbir</option>
                                <option>Penolong Pegawai</option>

                            </select>

                        </div>

                    </div>


                    <div class="col-md-6">

                        <div class="stride-form-group">

                            <label class="stride-form-label">
                                Catatan
                            </label>

                            <textarea
                                class="form-control stride-form-control"
                                rows="2"
                                placeholder="Masukkan catatan"
                            ></textarea>

                        </div>

                    </div>

                </div>

            </div>


            <!-- TABLE COMPONENTS -->
            <div class="stride-card">

                <div class="stride-card-header">

                    <h5 class="stride-card-title">
                        Senarai Pekerja
                    </h5>

                    <button class="btn btn-stride">
                        <i class="bi bi-plus-circle"></i>
                        Tambah Pekerja
                    </button>

                </div>


                <div class="stride-table-container">

                    <table class="stride-table">

                        <thead>
                            <tr>
                                <th>Bil.</th>
                                <th>Nama</th>
                                <th>Jawatan</th>
                                <th>Status</th>
                                <th>Tindakan</th>
                            </tr>
                        </thead>

                        <tbody>

                            <tr>
                                <td>1</td>
                                <td>Ahmad bin Ali</td>
                                <td>Pegawai Tadbir</td>
                                <td>
                                    <?= stride_status_badge('active') ?>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                </td>
                            </tr>

                            <tr>
                                <td>2</td>
                                <td>Siti binti Abu</td>
                                <td>Penolong Pegawai</td>
                                <td>
                                    <?= stride_status_badge('pending') ?>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                </td>
                            </tr>

                            <tr>
                                <td>3</td>
                                <td>Ali bin Hassan</td>
                                <td>Pegawai Sumber Manusia</td>
                                <td>
                                    <?= stride_status_badge('inactive') ?>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                </td>
                            </tr>

                        </tbody>

                    </table>

                </div>

            </div>


            <!-- ALERT COMPONENTS -->
            <div class="stride-card">

                <div class="stride-card-header">
                    <h5 class="stride-card-title">
                        Alert Components
                    </h5>
                </div>

                <div class="stride-alert stride-alert-success">
                    <i class="bi bi-check-circle"></i>
                    Rekod berjaya disimpan.
                </div>

                <div class="stride-alert stride-alert-warning">
                    <i class="bi bi-exclamation-triangle"></i>
                    Sila semak maklumat sebelum meneruskan.
                </div>

                <div class="stride-alert stride-alert-danger">
                    <i class="bi bi-x-circle"></i>
                    Terdapat ralat semasa memproses permohonan.
                </div>

            </div>

        </main>

    </div>

</div>


<?php

// Load footer
require_once 'includes/footer.php';

?>
