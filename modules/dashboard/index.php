<?php

require_once __DIR__ . '/../../auth/auth_check.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../config/database.php';

$pageTitle = 'Dashboard';
$currentPage = 'dashboard';
$breadcrumbs = [['label' => 'Dashboard']];
$pageCSS = [];
$pageJS = [];
$activeStaff = 0;
$vacantPositions = 0;
$retirementsThisYear = 0;
$currentYear = (int) date('Y');

try {
    $activeStaff = (int) $pdo->query('SELECT COUNT(*) FROM staff WHERE is_active = 1')->fetchColumn();

    $vacantPositions = (int) $pdo->query(
        "SELECT COALESCE(SUM(GREATEST(establishment.approved_count - establishment.filled_count, 0)), 0)
         FROM position_establishments AS establishment
         INNER JOIN positions AS position ON position.position_id = establishment.position_id
         WHERE position.status_aktif = 1 AND establishment.status = 'Aktif'"
    )->fetchColumn();

    $retirementDateSql = "COALESCE(
        retirement.tarikh_bersara,
        retirement.tarikh_bersara_kontrak,
        CASE WHEN staff.tarikh_lahir IS NOT NULL AND retirement.umur_bersara IS NOT NULL
             THEN DATE_ADD(staff.tarikh_lahir, INTERVAL retirement.umur_bersara YEAR)
             ELSE NULL END
    )";
    $retirementStatement = $pdo->prepare(
        "SELECT COUNT(*) FROM staff_retirement AS retirement
         INNER JOIN staff ON staff.staff_id = retirement.staff_id
         WHERE YEAR($retirementDateSql) = :year"
    );
    $retirementStatement->execute(['year' => $currentYear]);
    $retirementsThisYear = (int) $retirementStatement->fetchColumn();
} catch (PDOException $exception) {
    error_log('Dashboard summary error: ' . $exception->getMessage());
}

$username = $_SESSION['username'] ?? 'Pengguna';

require_once __DIR__ . '/../../includes/header.php';
?>
<div class="app-container">
    <?php require __DIR__ . '/../../includes/sidebar.php'; ?>
    <div class="main-area">
        <?php require __DIR__ . '/../../includes/navbar.php'; ?>
        <main class="page-content stride-module-content">
            <?php require __DIR__ . '/../../includes/breadcrumbs.php'; ?>

            <header class="page-header stride-module-heading">
                <div>
                    <h1>DASHBOARD</h1>
                    <p>Ringkasan pengurusan sumber manusia STRIDE</p>
                </div>
            </header>

            <section class="stride-dashboard-welcome">
                <div>
                    <span>Selamat datang</span>
                    <h2><?= stride_escape($username) ?></h2>
                    <p>Semak maklumat pekerja dan status perjawatan organisasi.</p>
                </div>
                <i class="bi bi-grid-1x2-fill" aria-hidden="true"></i>
            </section>

            <section class="stride-stat-grid stride-stat-grid-four" aria-label="Ringkasan sistem">
                <article class="stride-stat-card">
                    <span class="stride-stat-icon stride-stat-icon-blue"><i class="bi bi-people"></i></span>
                    <div class="stride-stat-copy"><span>Pekerja Aktif</span><strong><?= number_format($activeStaff) ?></strong></div>
                </article>
                <article class="stride-stat-card">
                    <span class="stride-stat-icon stride-stat-icon-green"><i class="bi bi-briefcase"></i></span>
                    <div class="stride-stat-copy"><span>Jawatan Kosong</span><strong><?= number_format($vacantPositions) ?></strong></div>
                </article>
                <article class="stride-stat-card">
                    <span class="stride-stat-icon stride-stat-icon-yellow"><i class="bi bi-calendar-event"></i></span>
                    <div class="stride-stat-copy"><span>Persaraan Tahun Ini</span><strong><?= number_format($retirementsThisYear) ?></strong></div>
                </article>
                <article class="stride-stat-card">
                    <span class="stride-stat-icon stride-stat-icon-pink"><i class="bi bi-graph-up"></i></span>
                    <div class="stride-stat-copy"><span>Kenaikan Pangkat</span><strong title="Jadual rekod kenaikan pangkat belum tersedia">—</strong></div>
                </article>
            </section>

            <section class="stride-panel stride-dashboard-links" aria-label="Akses modul">
                <header class="stride-dashboard-section-heading">
                    <div>
                        <h2>Akses Modul</h2>
                        <p>Pilih modul untuk melihat maklumat lanjut.</p>
                    </div>
                </header>
                <div class="stride-dashboard-link-grid">
                    <a href="../staff/index.php"><i class="bi bi-people"></i><span>Maklumat Pekerja</span><i class="bi bi-arrow-up-right"></i></a>
                    <a href="../promotion/index.php"><i class="bi bi-graph-up"></i><span>Kenaikan Pangkat</span><i class="bi bi-arrow-up-right"></i></a>
                    <a href="../retirement/index.php"><i class="bi bi-calendar-event"></i><span>Pegawai Bersara</span><i class="bi bi-arrow-up-right"></i></a>
                    <a href="../vacancy/index.php"><i class="bi bi-briefcase"></i><span>Kekosongan Jawatan</span><i class="bi bi-arrow-up-right"></i></a>
                    <a href="../reports/index.php"><i class="bi bi-file-earmark-text"></i><span>Laporan</span><i class="bi bi-arrow-up-right"></i></a>
                    <a href="../settings/index.php"><i class="bi bi-gear"></i><span>Tetapan</span><i class="bi bi-arrow-up-right"></i></a>
                </div>
            </section>
        </main>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
