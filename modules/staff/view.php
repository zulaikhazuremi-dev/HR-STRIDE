
<?php

require_once __DIR__ . '/../../auth/auth_check.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../config/database.php';

/* =====================================
   HELPER
===================================== */

function viewValue($value)
{
    if ($value === null || $value === '') {
        return '-';
    }

    return stride_escape((string) $value);
}

function viewDate($value)
{
    if (empty($value) || $value === '0000-00-00') {
        return '-';
    }

    return date('d/m/Y', strtotime($value));
}

function calculateAge($birthDate)
{
    if (empty($birthDate) || $birthDate === '0000-00-00') {
        return '-';
    }

    $birth = new DateTime($birthDate);
    $today = new DateTime();

    return $birth->diff($today)->y . ' tahun';
}

function viewField($label, $value)
{
    echo '
        <div class="col-md-4 col-sm-6">
            <div class="mb-3">
                <small class="text-muted d-block mb-1">'
                    . stride_escape($label) .
                '</small>
                <div class="fw-semibold">'
                    . viewValue($value) .
                '</div>
            </div>
        </div>
    ';
}

function viewSection($title)
{
    echo '
        <h5 class="fw-bold mb-3 mt-3">'
            . stride_escape($title) .
        '</h5>
        <hr class="mt-0 mb-4">
    ';
}

function viewEmpty($message = 'Tiada rekod dijumpai.')
{
    echo '
        <div class="text-center text-muted py-4">
            <i class="bi bi-inbox fs-2 d-block mb-2"></i>
            ' . stride_escape($message) . '
        </div>
    ';
}


/* =====================================
   STAFF ID
===================================== */

$staffId = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($staffId <= 0) {
    header('Location: index.php');
    exit;
}


/* =====================================
   LOAD STAFF DATA
===================================== */

$stmt = $pdo->prepare("
    SELECT
        s.*,
        j.nama_jantina,
        b.nama_bangsa,
        a.nama_agama,
        sp.nama_status AS nama_status_perkahwinan
    FROM staff s
    LEFT JOIN jantina j
        ON s.jantina_id = j.id
    LEFT JOIN bangsa b
        ON s.bangsa_id = b.bangsa_id
    LEFT JOIN agama a
        ON s.agama_id = a.id
    LEFT JOIN status_perkahwinan sp
        ON s.marital_status_id = sp.status_perkahwinan_id
    WHERE s.staff_id = :staff_id
      AND s.record_status = 'completed'
    LIMIT 1
");


$stmt->execute([':staff_id' => $staffId]);

$staff = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$staff) {
    header('Location: index.php');
    exit;
}

// Semak kategori lantikan semasa
$isProgramStaff = in_array(
    (int) ($staff['status_lantikan_id'] ?? 0),
    [2, 3, 7],
    true
);


/* =====================================
   LOAD PROFILE DATA
===================================== */

// Gelaran
$stmt = $pdo->prepare("
    SELECT g.nama_gelaran
    FROM staff_gelaran sg
    LEFT JOIN gelaran g
        ON sg.gelaran_id = g.gelaran_id
    WHERE sg.staff_id = :staff_id
    ORDER BY sg.susunan ASC
");

$stmt->execute([':staff_id' => $staffId]);
$staffTitles = $stmt->fetchAll(PDO::FETCH_COLUMN);


// Maklumat perkhidmatan
$stmt = $pdo->prepare("
    SELECT
        ss.*,
        g.gred_code AS gred_hakiki,
        gp.gred_code AS gred_pemangku,
        sg.nama_status AS status_gred,
        b.nama_bulan
    FROM staff_service ss
    LEFT JOIN gred g
        ON ss.gred_hakiki_id = g.gred_id
    LEFT JOIN gred gp
        ON ss.gred_pemangku_id = gp.gred_id
    LEFT JOIN status_gred sg
        ON ss.status_gred_id = sg.status_gred_id
    LEFT JOIN bulan b
        ON ss.bulan_pergerakan_gaji_id = b.id
    WHERE ss.staff_id = :staff_id
      AND ss.end_date IS NULL
    ORDER BY ss.service_id DESC
    LIMIT 1
");

$stmt->execute([':staff_id' => $staffId]);
$staffService = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];


// Penempatan semasa
$stmt = $pdo->prepare("
    SELECT
        sp.*,
        c.nama_cawangan,
        b.nama_bahagian,
        u.nama_unit,
        lp.nama_lokasi
    FROM staff_placement sp
    LEFT JOIN cawangan c
        ON sp.cawangan_id = c.cawangan_id
    LEFT JOIN bahagian b
        ON sp.bahagian_id = b.bahagian_id
    LEFT JOIN unit u
        ON sp.unit_id = u.unit_id
    LEFT JOIN lokasi_penempatan lp
        ON sp.lokasi_penempatan_id = lp.lokasi_penempatan_id
    WHERE sp.staff_id = :staff_id
      AND sp.end_date IS NULL
    ORDER BY sp.placement_id DESC
    LIMIT 1
");

$stmt->execute([':staff_id' => $staffId]);
$staffPlacement = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];


// Sejarah kontrak
$stmt = $pdo->prepare("
    SELECT *
    FROM staff_contract
    WHERE staff_id = :staff_id
    ORDER BY contract_id DESC
");

$stmt->execute([':staff_id' => $staffId]);
$staffContracts = $stmt->fetchAll(PDO::FETCH_ASSOC);


// Sejarah lantikan
$stmt = $pdo->prepare("
    SELECT *
    FROM staff_appointment
    WHERE staff_id = :staff_id
    ORDER BY appointment_id DESC
");

$stmt->execute([':staff_id' => $staffId]);
$staffAppointments = $stmt->fetchAll(PDO::FETCH_ASSOC);


// Maklumat persaraan
$stmt = $pdo->prepare("
    SELECT *
    FROM staff_retirement
    WHERE staff_id = :staff_id
    ORDER BY retirement_id DESC
    LIMIT 1
");

$stmt->execute([':staff_id' => $staffId]);
$staffRetirement = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];


/* =====================================
   LOAD PROMOTION DATA
===================================== */

$stmt = $pdo->prepare("
    SELECT
        ph.*,
        pg.gred_code AS previous_grade,
        ng.gred_code AS new_grade
    FROM staff_promotion_history ph
    LEFT JOIN gred pg
        ON ph.previous_grade_id = pg.gred_id
    LEFT JOIN gred ng
        ON ph.new_grade_id = ng.gred_id
    WHERE ph.staff_id = :staff_id
      AND ph.is_archived = 0
    ORDER BY ph.effective_date DESC, ph.promotion_id DESC
");

$stmt->execute([':staff_id' => $staffId]);
$staffPromotions = $stmt->fetchAll(PDO::FETCH_ASSOC);


/* =====================================
   LOAD PERFORMANCE DATA
===================================== */

$stmt = $pdo->prepare("
    SELECT *
    FROM staff_performance
    WHERE staff_id = :staff_id
    ORDER BY year DESC
");

$stmt->execute([':staff_id' => $staffId]);
$staffPerformance = $stmt->fetchAll(PDO::FETCH_ASSOC);


/* =====================================
   LOAD ACADEMIC DATA
===================================== */

$stmt = $pdo->prepare("
    SELECT
        se.*,
        ta.nama_tahap,
        ba.nama_bidang,
        lp.nama_lokasi
    FROM staff_education se
    LEFT JOIN tahap_akademik ta
        ON se.tahap_akademik_id = ta.tahap_akademik_id
    LEFT JOIN bidang_akademik ba
        ON se.bidang_id = ba.bidang_id
    LEFT JOIN lokasi_pengajian lp
        ON se.lokasi_pengajian_id = lp.id
    WHERE se.staff_id = :staff_id
    ORDER BY se.tahun_dianugerahkan DESC, se.education_id DESC
");

$stmt->execute([':staff_id' => $staffId]);
$staffEducation = $stmt->fetchAll(PDO::FETCH_ASSOC);


// Kursus
$stmt = $pdo->prepare("
    SELECT *
    FROM staff_kursus
    WHERE staff_id = :staff_id
    ORDER BY tarikh_mula DESC, kursus_id DESC
");

$stmt->execute([':staff_id' => $staffId]);
$staffCourses = $stmt->fetchAll(PDO::FETCH_ASSOC);


// Anugerah
$stmt = $pdo->prepare("
    SELECT *
    FROM staff_awards
    WHERE staff_id = :staff_id
    ORDER BY year DESC, award_id DESC
");

$stmt->execute([':staff_id' => $staffId]);
$staffAwards = $stmt->fetchAll(PDO::FETCH_ASSOC);


/* =====================================
   LOAD FAMILY DATA
===================================== */

// Maklumat pasangan
$stmt = $pdo->prepare("
    SELECT *
    FROM staff_family
    WHERE staff_id = :staff_id
    LIMIT 1
");

$stmt->execute([':staff_id' => $staffId]);
$staffFamily = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];


// Tanggungan
$stmt = $pdo->prepare("
    SELECT *
    FROM staff_dependents
    WHERE staff_id = :staff_id
    ORDER BY dependent_id ASC
");

$stmt->execute([':staff_id' => $staffId]);
$staffDependents = $stmt->fetchAll(PDO::FETCH_ASSOC);


// Kesihatan keluarga
$stmt = $pdo->prepare("
    SELECT *
    FROM staff_family_health
    WHERE staff_id = :staff_id
    ORDER BY id ASC
");

$stmt->execute([':staff_id' => $staffId]);
$staffFamilyHealth = $stmt->fetchAll(PDO::FETCH_ASSOC);


/* =====================================
   LOAD HEALTH & LEAVE DATA
===================================== */

// Kesihatan pegawai
$stmt = $pdo->prepare("
    SELECT *
    FROM staff_health
    WHERE staff_id = :staff_id
    LIMIT 1
");

$stmt->execute([':staff_id' => $staffId]);
$staffHealth = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];


// Penyakit pegawai
$stmt = $pdo->prepare("
    SELECT *
    FROM staff_health_condition
    WHERE staff_id = :staff_id
    ORDER BY condition_id ASC
");

$stmt->execute([':staff_id' => $staffId]);
$staffHealthConditions = $stmt->fetchAll(PDO::FETCH_ASSOC);


// Rekod cuti
$stmt = $pdo->prepare("
    SELECT
        sl.*,
        jc.nama_cuti
    FROM staff_leave sl
    LEFT JOIN jenis_cuti jc
        ON sl.jenis_cuti_id = jc.id
    WHERE sl.staff_id = :staff_id
    ORDER BY sl.start_date DESC
");

$stmt->execute([':staff_id' => $staffId]);
$staffLeaves = $stmt->fetchAll(PDO::FETCH_ASSOC);


/* =====================================
   PAGE CONFIGURATION
===================================== */

$pageTitle = 'Profil Pegawai';
$headingTitle = 'Profil Pegawai';
$headingSubtitle = 'Maklumat terperinci berkenaan individu';

$from = $_GET['from'] ?? 'staff';

if ($from === 'program') {

    $currentPage = 'staff-programs';

    $breadcrumbs = [
        ['label' => 'Dashboard', 'url' => '../../modules/dashboard/index.php'],
        ['label' => 'MySTEP / Protégé / Intern', 'url' => 'program_list.php'],
        ['label' => 'Profil Pegawai']
    ];

} else {

    $currentPage = 'staff';

    $breadcrumbs = [
        ['label' => 'Dashboard', 'url' => '../../modules/dashboard/index.php'],
        ['label' => 'Maklumat Pekerja', 'url' => 'index.php'],
        ['label' => 'Profil Pegawai']
    ];

}

$pageCSS = [
    'modules/staff/assets/staff.css'
];

$pageJS = [];

require_once __DIR__ . '/../../includes/header.php';

?>

<div class="app-container">

    <?php require_once __DIR__ . '/../../includes/sidebar.php'; ?>

    <div class="main-area">

        <?php require_once __DIR__ . '/../../includes/navbar.php'; ?>

        <main class="page-content">

            <?php require_once __DIR__ . '/../../includes/breadcrumbs.php'; ?>


            <!-- PAGE HEADER -->

            <div class="page-header d-flex justify-content-between align-items-center mb-4">

                <div>
                    <h1 class="page-title">
                        <?= viewValue($headingTitle) ?>
                    </h1>

                    <p class="page-subtitle">
                        <?= viewValue($headingSubtitle) ?>
                    </p>
                </div>

                <div class="d-flex gap-2">

                    <a href="add.php?staff_id=<?= $staffId ?>&mode=edit"
                       class="btn btn-outline-primary">

                        <i class="bi bi-pencil me-1"></i>
                        Edit

                    </a>

                    <a href="<?= $from === 'program' ? 'program_list.php' : 'index.php' ?>"
   class="btn btn-outline-secondary">

                        <i class="bi bi-arrow-left me-1"></i>
                        Kembali

                    </a>

                </div>

            </div>


            <!-- STAFF PROFILE HEADER -->

            <div class="card shadow-sm mb-4">

                <div class="card-body">

                    <div class="d-flex align-items-center gap-3">

                        <div class="rounded-circle bg-light d-flex align-items-center justify-content-center"
                             style="width:75px;height:75px;">

                            <i class="bi bi-person-fill text-secondary"
                               style="font-size:40px;"></i>

                        </div>

                        <div class="flex-grow-1">

                            <h4 class="fw-bold mb-1">

                                <?= viewValue($staff['full_name'] ?? '-') ?>

                            </h4>

                            <div class="text-muted small">

                                <?= viewValue($staff['no_jabatan'] ?? '-') ?>

                                <span class="mx-2">|</span>

                                <?= viewValue($staff['ic_number'] ?? '-') ?>

                            </div>

                        </div>

                        <div>

                            <?php if ((int) ($staff['is_active'] ?? 0) === 1): ?>

                                <span class="badge bg-success">Aktif</span>

                            <?php else: ?>

                                <span class="badge bg-secondary">Tidak Aktif</span>

                            <?php endif; ?>

                        </div>

                    </div>

                </div>

            </div>


            <!-- PROFILE TABS -->

            <div class="card shadow-sm">

                <div class="card-body">

                    <ul class="nav nav-tabs mb-4" id="staffProfileTabs">

                        <li class="nav-item">
                            <button class="nav-link active" data-profile-tab="profile">
                                <i class="bi bi-person me-1"></i> Profil
                            </button>
                        </li>

                        <li class="nav-item">
                            <button class="nav-link" data-profile-tab="service">
                                <i class="bi bi-briefcase me-1"></i> Perkhidmatan
                            </button>
                        </li>

                        <?php if (!$isProgramStaff): ?>
                        <li class="nav-item">
                            <button class="nav-link" data-profile-tab="promotion">
                                <i class="bi bi-graph-up-arrow me-1"></i> Kenaikan Pangkat
                            </button>
                        </li>
                        <?php endif; ?>

                        <?php if (!$isProgramStaff): ?>
                        <li class="nav-item">
                            <button class="nav-link" data-profile-tab="performance">
                                <i class="bi bi-trophy me-1"></i> Prestasi
                            </button>
                        </li>
                    <?php endif; ?>

                        <li class="nav-item">
                            <button class="nav-link" data-profile-tab="academic">
                                <i class="bi bi-mortarboard me-1"></i> Akademik
                            </button>
                        </li>

                        <li class="nav-item">
                            <button class="nav-link" data-profile-tab="family">
                                <i class="bi bi-people me-1"></i> Keluarga
                            </button>
                        </li>

                        <li class="nav-item">
                            <button class="nav-link" data-profile-tab="health">
                                <i class="bi bi-heart-pulse me-1"></i> Cuti & Kesihatan
                            </button>
                        </li>

                    </ul>


                    <div id="staffProfileContent">


                        <!-- =================================
                             TAB 1: PROFILE
                        ================================== -->

                        <div class="profile-tab-content"
                             data-profile-content="profile">

                            <?php viewSection('Maklumat Peribadi'); ?>

                            <div class="row">

                                <?php
                                viewField('Nama Penuh', $staff['full_name'] ?? null);
                                viewField('Gelaran', implode(', ', $staffTitles));
                                viewField('No. Kad Pengenalan', $staff['ic_number'] ?? null);
                                viewField('No. Jabatan', $staff['no_jabatan'] ?? null);
                                viewField('Tarikh Lahir', viewDate($staff['tarikh_lahir'] ?? null));
                                viewField('Umur', calculateAge($staff['tarikh_lahir'] ?? null));
                                viewField('Jantina', $staff['nama_jantina'] ?? null);
                                viewField('Bangsa', $staff['nama_bangsa'] ?? null);
                                viewField('Agama', $staff['nama_agama'] ?? null);
                                viewField('Status Perkahwinan', $staff['nama_status_perkahwinan'] ?? null);
                                ?>

                            </div>

                            <?php viewSection('Maklumat Perhubungan'); ?>

                            <div class="row">

                                <?php
                                viewField('No. Telefon', $staff['phone_number'] ?? null);
                                viewField('Emel', $staff['email'] ?? null);
                                viewField('Alamat', $staff['address'] ?? null);
                                viewField('Poskod', $staff['postcode'] ?? null);
                                viewField('Bandar', $staff['city'] ?? null);
                                viewField('Negeri', $staff['state'] ?? null);
                                ?>

                            </div>

                        </div>


                        <!-- =================================
                             TAB 2: SERVICE
                        ================================== -->

                        <div class="profile-tab-content d-none"
                             data-profile-content="service">

                            <?php viewSection('Maklumat Perkhidmatan'); ?>

                            <?php if ($staffService): ?>

                                <div class="row">

                                    <?php
                                    viewField('Gred Hakiki', $staffService['gred_hakiki'] ?? null);
                                    viewField('Status Gred', $staffService['status_gred'] ?? null);
                                    viewField('Gred Pemangku', $staffService['gred_pemangku'] ?? null);
                                    viewField('No. Gaji', $staffService['no_gaji'] ?? null);
                                    viewField('Tarikh Lantikan', viewDate($staffService['tarikh_lantikan'] ?? null));
                                    viewField('Tarikh Pengesahan Perkhidmatan', viewDate($staffService['tarikh_pengesahan_perkhidmatan'] ?? null));
                                    viewField('Tarikh Disahkan Dalam Perkhidmatan', viewDate($staffService['tarikh_disahkan_dalam_perkhidmatan'] ?? null));
                                    viewField('Tarikh Tukar Lantik Skim', viewDate($staffService['tarikh_tukar_lantik_skim'] ?? null));
                                    viewField('Tarikh Masuk STRIDE', viewDate($staffService['tarikh_masuk_stride'] ?? null));
                                    viewField('Bulan Pergerakan Gaji', $staffService['nama_bulan'] ?? null);
                                    ?>

                                </div>

                            <?php else: ?>

                                <?php viewEmpty('Tiada maklumat perkhidmatan.'); ?>

                            <?php endif; ?>


                            <?php viewSection('Maklumat Penempatan Semasa'); ?>

                            <?php if ($staffPlacement): ?>

                                <div class="row">

                                    <?php
                                    viewField('Cawangan', $staffPlacement['nama_cawangan'] ?? null);
                                    viewField('Bahagian', $staffPlacement['nama_bahagian'] ?? null);
                                    viewField('Unit', $staffPlacement['nama_unit'] ?? null);
                                    viewField('Lokasi Penempatan', $staffPlacement['nama_lokasi'] ?? null);
                                    viewField('Tarikh Mula', viewDate($staffPlacement['start_date'] ?? null));
                                    ?>

                                </div>

                            <?php else: ?>

                                <?php viewEmpty('Tiada maklumat penempatan.'); ?>

                            <?php endif; ?>


                            <?php viewSection('Sejarah Kontrak'); ?>

                            <?php if ($staffContracts): ?>

                                <div class="table-responsive">

                                    <table class="table table-bordered table-hover align-middle">

                                        <thead class="table-light">
                                            <tr>
                                                <th>Bil.</th>
                                                <th>Tarikh Mula</th>
                                                <th>Tarikh Tamat</th>
                                                <th>Status</th>
                                                <th>Catatan</th>
                                            </tr>
                                        </thead>

                                        <tbody>

                                            <?php foreach ($staffContracts as $i => $contract): ?>

                                                <tr>
                                                    <td><?= $i + 1 ?></td>
                                                    <td><?= viewDate($contract['tarikh_mula']) ?></td>
                                                    <td><?= viewDate($contract['tarikh_tamat']) ?></td>
                                                    <td><?= viewValue($contract['status_kontrak']) ?></td>
                                                    <td><?= viewValue($contract['catatan']) ?></td>
                                                </tr>

                                            <?php endforeach; ?>

                                        </tbody>

                                    </table>

                                </div>

                            <?php else: ?>

                                <?php viewEmpty('Tiada rekod kontrak.'); ?>

                            <?php endif; ?>


                            <?php viewSection('Sejarah Lantikan'); ?>

                            <?php if ($staffAppointments): ?>

                                <div class="table-responsive">

                                    <table class="table table-bordered table-hover align-middle">

                                        <thead class="table-light">
                                            <tr>
                                                <th>Bil.</th>
                                                <th>Program</th>
                                                <th>Jawatan</th>
                                                <th>Tarikh Mula</th>
                                                <th>Tarikh Tamat</th>
                                                <th>Elaun (RM)</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>

                                        <tbody>

                                            <?php foreach ($staffAppointments as $i => $appointment): ?>

                                                <tr>
                                                    <td><?= $i + 1 ?></td>
                                                    <td><?= viewValue($appointment['nama_program']) ?></td>
                                                    <td><?= viewValue($appointment['jawatan']) ?></td>
                                                    <td><?= viewDate($appointment['tarikh_mula']) ?></td>
                                                    <td><?= viewDate($appointment['tarikh_tamat']) ?></td>
                                                    <td><?= $appointment['elaun'] !== null ? number_format((float) $appointment['elaun'], 2) : '-' ?></td>
                                                    <td><?= viewValue($appointment['status_lantikan']) ?></td>
                                                </tr>

                                            <?php endforeach; ?>

                                        </tbody>

                                    </table>

                                </div>

                            <?php else: ?>

                                <?php viewEmpty('Tiada rekod lantikan.'); ?>

                            <?php endif; ?>


                            <?php viewSection('Maklumat Persaraan'); ?>

                            <?php if ($staffRetirement): ?>

                                <div class="row">

                                    <?php
                                    viewField('Umur Bersara', $staffRetirement['umur_bersara'] ?? null);
                                    viewField('Tarikh Bersara', viewDate($staffRetirement['tarikh_bersara'] ?? null));
                                    viewField('Tarikh Bersara Kontrak', viewDate($staffRetirement['tarikh_bersara_kontrak'] ?? null));
                                    viewField('Jenis Bersara', $staffRetirement['jenis_bersara'] ?? null);
                                    viewField('Status Pemantauan', $staffRetirement['status_pemantauan'] ?? null);
                                    viewField('Catatan', $staffRetirement['catatan'] ?? null);
                                    ?>

                                </div>

                            <?php else: ?>

                                <?php viewEmpty('Tiada maklumat persaraan.'); ?>

                            <?php endif; ?>

                        </div>


                        <!-- =================================
                             TAB 3: PROMOTION
                        ================================== -->
                        <?php if (!$isProgramStaff): ?>
                        <div class="profile-tab-content d-none"
                             data-profile-content="promotion">

                            <?php viewSection('Rekod Kenaikan Pangkat'); ?>

                            <?php if ($staffPromotions): ?>

                                <div class="table-responsive">

                                    <table class="table table-bordered table-hover align-middle">

                                        <thead class="table-light">
                                            <tr>
                                                <th>Bil.</th>
                                                <th>Jenis</th>
                                                <th>Gred Asal</th>
                                                <th>Gred Baharu</th>
                                                <th>Skim</th>
                                                <th>Tarikh Kuat Kuasa</th>
                                                <th>No. Rujukan</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>

                                        <tbody>

                                            <?php foreach ($staffPromotions as $i => $promotion): ?>

                                                <tr>
                                                    <td><?= $i + 1 ?></td>
                                                    <td><?= viewValue($promotion['promotion_type']) ?></td>
                                                    <td><?= viewValue($promotion['previous_grade']) ?></td>
                                                    <td><?= viewValue($promotion['new_grade']) ?></td>
                                                    <td><?= viewValue($promotion['promotion_scheme']) ?></td>
                                                    <td><?= viewDate($promotion['effective_date']) ?></td>
                                                    <td><?= viewValue($promotion['reference_number']) ?></td>
                                                    <td><?= viewValue($promotion['proses_status']) ?></td>
                                                </tr>

                                            <?php endforeach; ?>

                                        </tbody>

                                    </table>

                                </div>

                            <?php else: ?>

                                <?php viewEmpty('Tiada rekod kenaikan pangkat.'); ?>

                            <?php endif; ?>

                        </div>
                        <?php endif; ?>


                        <!-- =================================
                             TAB 4: PERFORMANCE
                        ================================== -->

                        <?php if (!$isProgramStaff): ?>
                        
                        <div class="profile-tab-content d-none"
                             data-profile-content="performance">

                            <?php viewSection('Rekod Prestasi Tahunan'); ?>

                            <?php if ($staffPerformance): ?>

                                <div class="table-responsive">

                                    <table class="table table-bordered table-hover align-middle">

                                        <thead class="table-light">
                                            <tr>
                                                <th>Bil.</th>
                                                <th>Tahun</th>
                                                <th>Markah LNPT</th>
                                                <th>Markah MyPerformance</th>
                                                <th>Catatan</th>
                                            </tr>
                                        </thead>

                                        <tbody>

                                            <?php foreach ($staffPerformance as $i => $performance): ?>

                                                <tr>
                                                    <td><?= $i + 1 ?></td>
                                                    <td><?= viewValue($performance['year']) ?></td>
                                                    <td><?= viewValue($performance['lnpt_score']) ?></td>
                                                    <td><?= viewValue($performance['my_performance_score']) ?></td>
                                                    <td><?= viewValue($performance['catatan']) ?></td>
                                                </tr>

                                            <?php endforeach; ?>

                                        </tbody>

                                    </table>

                                </div>

                            <?php else: ?>

                                <?php viewEmpty('Tiada rekod prestasi.'); ?>

                            <?php endif; ?>

                        </div>

                          <?php endif; ?>


                        <!-- =================================
                             TAB 5: ACADEMIC
                        ================================== -->

                        <div class="profile-tab-content d-none"
                             data-profile-content="academic">

                            <?php viewSection('Maklumat Akademik'); ?>

                            <?php if ($staffEducation): ?>

                                <?php foreach ($staffEducation as $i => $education): ?>

                                    <div class="border rounded p-3 mb-3">

                                        <div class="d-flex justify-content-between">

                                            <h6 class="fw-bold">
                                                <?= $i + 1 ?>. <?= viewValue($education['nama_ijazah']) ?>
                                            </h6>

                                            <span class="badge bg-light text-dark">
                                                <?= viewValue($education['tahun_dianugerahkan']) ?>
                                            </span>

                                        </div>

                                        <div class="row mt-3">

                                            <?php
                                            viewField('Institusi', $education['institusi'] ?? null);
                                            viewField('Tahap Akademik', $education['nama_tahap'] ?? null);
                                            viewField('Bidang Akademik', $education['nama_bidang'] ?? null);
                                            viewField('Lokasi Pengajian', $education['nama_lokasi'] ?? null);
                                            ?>

                                        </div>

                                    </div>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <?php viewEmpty('Tiada maklumat akademik.'); ?>

                            <?php endif; ?>


                            <?php viewSection('Kursus dan Latihan'); ?>

                            <?php if ($staffCourses): ?>

                                <div class="table-responsive">

                                    <table class="table table-bordered table-hover">

                                        <thead class="table-light">
                                            <tr>
                                                <th>Bil.</th>
                                                <th>Nama Kursus</th>
                                                <th>Tarikh Mula</th>
                                                <th>Tarikh Akhir</th>
                                                <th>Catatan</th>
                                            </tr>
                                        </thead>

                                        <tbody>

                                            <?php foreach ($staffCourses as $i => $course): ?>

                                                <tr>
                                                    <td><?= $i + 1 ?></td>
                                                    <td><?= viewValue($course['nama_kursus']) ?></td>
                                                    <td><?= viewDate($course['tarikh_mula']) ?></td>
                                                    <td><?= viewDate($course['tarikh_akhir']) ?></td>
                                                    <td><?= viewValue($course['catatan']) ?></td>
                                                </tr>

                                            <?php endforeach; ?>

                                        </tbody>

                                    </table>

                                </div>

                            <?php else: ?>

                                <?php viewEmpty('Tiada rekod kursus.'); ?>

                            <?php endif; ?>


                            <?php viewSection('Anugerah'); ?>

                            <?php if ($staffAwards): ?>

                                <div class="table-responsive">

                                    <table class="table table-bordered table-hover">

                                        <thead class="table-light">
                                            <tr>
                                                <th>Bil.</th>
                                                <th>Jenis Anugerah</th>
                                                <th>Nama Anugerah</th>
                                                <th>Tahun</th>
                                                <th>Tarikh</th>
                                                <th>Catatan</th>
                                            </tr>
                                        </thead>

                                        <tbody>

                                            <?php foreach ($staffAwards as $i => $award): ?>

                                                <tr>
                                                    <td><?= $i + 1 ?></td>
                                                    <td><?= viewValue($award['jenis_anugerah']) ?></td>
                                                    <td><?= viewValue($award['nama_anugerah']) ?></td>
                                                    <td><?= viewValue($award['year']) ?></td>
                                                    <td><?= viewDate($award['tarikh_anugerah']) ?></td>
                                                    <td><?= viewValue($award['catatan']) ?></td>
                                                </tr>

                                            <?php endforeach; ?>

                                        </tbody>

                                    </table>

                                </div>

                            <?php else: ?>

                                <?php viewEmpty('Tiada rekod anugerah.'); ?>

                            <?php endif; ?>

                        </div>


                        <!-- =================================
                             TAB 6: FAMILY
                        ================================== -->

                        <div class="profile-tab-content d-none"
                             data-profile-content="family">

                            <?php viewSection('Maklumat Pasangan'); ?>

                            <?php if ($staffFamily): ?>

                                <div class="row">

                                    <?php
                                    viewField('Nama Pasangan / Waris', $staffFamily['nama_pasangan_waris'] ?? null);
                                    viewField('No. Telefon', $staffFamily['telefon_pasangan_waris'] ?? null);
                                    viewField('Pekerjaan Pasangan', $staffFamily['pekerjaan_pasangan'] ?? null);
                                    viewField('Majikan Pasangan', $staffFamily['majikan_pasangan'] ?? null);
                                    viewField('Bilangan Anak', $staffFamily['bilangan_anak'] ?? null);
                                    ?>

                                </div>

                            <?php else: ?>

                                <?php viewEmpty('Tiada maklumat pasangan.'); ?>

                            <?php endif; ?>


                            <?php viewSection('Maklumat Tanggungan'); ?>

                            <?php if ($staffDependents): ?>

                                <div class="table-responsive">

                                    <table class="table table-bordered table-hover">

                                        <thead class="table-light">
                                            <tr>
                                                <th>Bil.</th>
                                                <th>Nama</th>
                                                <th>Hubungan</th>
                                                <th>No. Kad Pengenalan</th>
                                                <th>Tarikh Lahir</th>
                                                <th>Status Tanggungan</th>
                                            </tr>
                                        </thead>

                                        <tbody>

                                            <?php foreach ($staffDependents as $i => $dependent): ?>

                                                <tr>
                                                    <td><?= $i + 1 ?></td>
                                                    <td><?= viewValue($dependent['nama']) ?></td>
                                                    <td><?= viewValue($dependent['hubungan']) ?></td>
                                                    <td><?= viewValue($dependent['no_kp']) ?></td>
                                                    <td><?= viewDate($dependent['tarikh_lahir']) ?></td>
                                                    <td><?= viewValue($dependent['status_tanggungan']) ?></td>
                                                </tr>

                                            <?php endforeach; ?>

                                        </tbody>

                                    </table>

                                </div>

                            <?php else: ?>

                                <?php viewEmpty('Tiada rekod tanggungan.'); ?>

                            <?php endif; ?>


                            <?php viewSection('Rekod Kesihatan Ahli Keluarga'); ?>

                            <?php if ($staffFamilyHealth): ?>

                                <div class="table-responsive">

                                    <table class="table table-bordered table-hover">

                                        <thead class="table-light">
                                            <tr>
                                                <th>Bil.</th>
                                                <th>Hubungan</th>
                                                <th>Nama Pesakit</th>
                                                <th>Penyakit</th>
                                            </tr>
                                        </thead>

                                        <tbody>

                                            <?php foreach ($staffFamilyHealth as $i => $familyHealth): ?>

                                                <tr>
                                                    <td><?= $i + 1 ?></td>
                                                    <td><?= viewValue($familyHealth['hubungan']) ?></td>
                                                    <td><?= viewValue($familyHealth['nama_pesakit']) ?></td>
                                                    <td><?= viewValue($familyHealth['penyakit']) ?></td>
                                                </tr>

                                            <?php endforeach; ?>

                                        </tbody>

                                    </table>

                                </div>

                            <?php else: ?>

                                <?php viewEmpty('Tiada rekod kesihatan ahli keluarga.'); ?>

                            <?php endif; ?>

                        </div>


                        <!-- =================================
                             TAB 7: HEALTH & LEAVE
                        ================================== -->

                        <div class="profile-tab-content d-none"
                             data-profile-content="health">

                            <?php viewSection('Maklumat Kesihatan Pegawai'); ?>

                            <?php if ($staffHealth): ?>

                                <div class="row">

                                    <?php
                                    viewField('Status Tanggung Kerja', $staffHealth['status_tanggung_kerja'] ?? null);
                                    viewField('Status Kesihatan', $staffHealth['status_kesihatan'] ?? null);
                                    viewField('Penyakit', $staffHealth['penyakit'] ?? null);
                                    viewField('Ahli Keluarga Sakit', $staffHealth['ahli_keluarga_sakit'] ?? null);
                                    viewField('Catatan', $staffHealth['remarks'] ?? null);
                                    ?>

                                </div>

                            <?php else: ?>

                                <?php viewEmpty('Tiada maklumat kesihatan.'); ?>

                            <?php endif; ?>


                            <?php viewSection('Senarai Penyakit Pegawai'); ?>

                            <?php if ($staffHealthConditions): ?>

                                <ul class="list-group mb-4">

                                    <?php foreach ($staffHealthConditions as $condition): ?>

                                        <li class="list-group-item">
                                            <i class="bi bi-heart-pulse text-danger me-2"></i>
                                            <?= viewValue($condition['penyakit']) ?>
                                        </li>

                                    <?php endforeach; ?>

                                </ul>

                            <?php else: ?>

                                <?php viewEmpty('Tiada rekod penyakit.'); ?>

                            <?php endif; ?>


                            <?php viewSection('Rekod Cuti'); ?>

                            <?php if ($staffLeaves): ?>

                                <div class="table-responsive">

                                    <table class="table table-bordered table-hover">

                                        <thead class="table-light">
                                            <tr>
                                                <th>Bil.</th>
                                                <th>Jenis Cuti</th>
                                                <th>Tarikh Mula</th>
                                                <th>Tarikh Akhir</th>
                                                <th>Catatan</th>
                                            </tr>
                                        </thead>

                                        <tbody>

                                            <?php foreach ($staffLeaves as $i => $leave): ?>

                                                <tr>
                                                    <td><?= $i + 1 ?></td>
                                                    <td><?= viewValue($leave['nama_cuti'] ?? null) ?></td>
                                                    <td><?= viewDate($leave['start_date']) ?></td>
                                                    <td><?= viewDate($leave['end_date']) ?></td>
                                                    <td><?= viewValue($leave['remarks']) ?></td>
                                                </tr>

                                            <?php endforeach; ?>

                                        </tbody>

                                    </table>

                                </div>

                            <?php else: ?>

                                <?php viewEmpty('Tiada rekod cuti.'); ?>

                            <?php endif; ?>

                        </div>

                    </div>

                </div>

            </div>

        </main>

    </div>

</div>


<!-- TAB JAVASCRIPT -->

<script>

document.addEventListener('DOMContentLoaded', function () {

    const tabs = document.querySelectorAll('[data-profile-tab]');
    const contents = document.querySelectorAll('[data-profile-content]');

    tabs.forEach(function (tab) {

        tab.addEventListener('click', function () {

            const target = this.dataset.profileTab;

            tabs.forEach(function (item) {
                item.classList.remove('active');
            });

            contents.forEach(function (content) {
                content.classList.add('d-none');
            });

            this.classList.add('active');

            const selectedContent = document.querySelector(
                '[data-profile-content="' + target + '"]'
            );

            if (selectedContent) {
                selectedContent.classList.remove('d-none');
            }

        });

    });

});

</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
