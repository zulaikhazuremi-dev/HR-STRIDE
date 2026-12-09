
<?php

// Current active page
$currentPage = $currentPage ?? 'dashboard';

?>

<!-- HR STRIDE SIDEBAR -->

<aside class="sidebar" id="sidebar">

    <!-- Logo -->
    <div class="sidebar-brand">

        <img
            src="<?= $baseUrl ?>/assets/images/logo-stride.png"
            alt="STRIDE Logo"
        >

        <div>
            <div class="brand-name">HR STRIDE</div>
            <div class="brand-subtitle">
                Human Resource Management
            </div>
        </div>

    </div>


    <!-- Navigation Menu -->
    <ul class="sidebar-menu">

        <!-- Dashboard -->
        <li>
            <a href="<?= $baseUrl ?>/modules/dashboard/index.php"
               class="<?= $currentPage === 'dashboard' ? 'active' : '' ?>">

                <i class="bi bi-grid"></i>
                <span>Dashboard</span>

            </a>
        </li>


        <!-- Maklumat Pekerja -->
        <li>
            <a href="<?= $baseUrl ?>/modules/staff/index.php"
               class="<?= $currentPage === 'staff' ? 'active' : '' ?>">

                <i class="bi bi-people"></i>
                <span>Maklumat Pekerja</span>

            </a>
        </li>


        <!-- Kenaikan Pangkat -->
        <li>
            <a href="<?= $baseUrl ?>/modules/promotion/index.php"
               class="<?= $currentPage === 'promotion' ? 'active' : '' ?>">

                <i class="bi bi-graph-up"></i>
                <span>Kenaikan Pangkat</span>

            </a>
        </li>


        <!-- Pegawai Bersara -->
        <li>
            <a href="<?= $baseUrl ?>/modules/retirement/index.php"
               class="<?= $currentPage === 'retirement' ? 'active' : '' ?>">

                <i class="bi bi-calendar-event"></i>
                <span>Pegawai Bersara</span>

            </a>
        </li>


        <!-- Kekosongan Jawatan -->
        <li>
            <a href="<?= $baseUrl ?>/modules/vacancy/index.php"
               class="<?= $currentPage === 'vacancy' ? 'active' : '' ?>">

                <i class="bi bi-briefcase"></i>
                <span>Kekosongan Jawatan</span>

            </a>
        </li>


        <!-- Laporan -->
        <li>
            <a href="<?= $baseUrl ?>/modules/reports/index.php"
               class="<?= $currentPage === 'reports' ? 'active' : '' ?>">

                <i class="bi bi-file-earmark-text"></i>
                <span>Laporan</span>

            </a>
        </li>


        <!-- Tetapan -->
        <li>
            <a href="<?= $baseUrl ?>/modules/settings/index.php"
               class="<?= $currentPage === 'settings' ? 'active' : '' ?>">

                <i class="bi bi-gear"></i>
                <span>Tetapan</span>

            </a>
        </li>

    </ul>

</aside>
