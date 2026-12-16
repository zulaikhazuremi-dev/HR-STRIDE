<?php

require_once dirname(__DIR__, 2) . '/auth/auth_check.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/config/database.php';

$pageTitle = 'Kenaikan Pangkat';
$currentPage = 'promotion';
$breadcrumbs = [['label' => 'Kenaikan Pangkat']];
$pageCSS = [];
$pageJS = [];

require_once dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="app-container">
    <?php require dirname(__DIR__, 2) . '/includes/sidebar.php'; ?>
    <div class="main-area">
        <?php require dirname(__DIR__, 2) . '/includes/navbar.php'; ?>
        <main class="page-content stride-module-content">
            <?php require dirname(__DIR__, 2) . '/includes/breadcrumbs.php'; ?>

            <header class="page-header stride-module-heading">
                <div>
                    <h1>KENAIKAN PANGKAT</h1>
                    <p>Pemantauan rekod dan permohonan kenaikan pangkat pekerja</p>
                </div>
            </header>

            <section class="stride-stat-grid stride-stat-grid-four" aria-label="Ringkasan kenaikan pangkat">
                <article class="stride-stat-card">
                    <span class="stride-stat-icon stride-stat-icon-blue"><i class="bi bi-file-earmark-text"></i></span>
                    <div class="stride-stat-copy"><span>Jumlah Rekod</span><strong>—</strong></div>
                </article>
                <article class="stride-stat-card">
                    <span class="stride-stat-icon stride-stat-icon-yellow"><i class="bi bi-hourglass-split"></i></span>
                    <div class="stride-stat-copy"><span>Dalam Proses</span><strong>—</strong></div>
                </article>
                <article class="stride-stat-card">
                    <span class="stride-stat-icon stride-stat-icon-green"><i class="bi bi-check-circle"></i></span>
                    <div class="stride-stat-copy"><span>Diluluskan</span><strong>—</strong></div>
                </article>
                <article class="stride-stat-card">
                    <span class="stride-stat-icon stride-stat-icon-pink"><i class="bi bi-calendar3"></i></span>
                    <div class="stride-stat-copy"><span>Tahun Ini</span><strong>—</strong></div>
                </article>
            </section>

            <section class="stride-panel stride-module-placeholder">
                <div class="stride-module-placeholder-icon"><i class="bi bi-graph-up-arrow"></i></div>
                <div>
                    <h2>Rekod kenaikan pangkat belum tersedia</h2>
                    <p>Pangkalan data semasa belum mempunyai jadual untuk menyimpan permohonan atau keputusan kenaikan pangkat. Statistik dan senarai rekod akan dipaparkan selepas struktur data modul ini ditetapkan.</p>
                    <a class="btn btn-stride-outline" href="../staff/index.php"><i class="bi bi-people"></i> Lihat Maklumat Pekerja</a>
                </div>
            </section>
        </main>
    </div>
</div>
<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>
