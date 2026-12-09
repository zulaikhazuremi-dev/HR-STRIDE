
<?php

$currentPage = $currentPage ?? 'dashboard';

// Pages that should keep their submenu expanded
$staffPages = ['staff', 'staff-profile', 'staff-create'];
$promotionPages = ['promotion'];
$retirementPages = ['retirement'];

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

        <!-- Staff Management -->
        <li class="has-submenu">

            <div class="sidebar-menu-parent">

                <a href="<?= $baseUrl ?>/modules/staff/index.php"
                   class="<?= in_array($currentPage, $staffPages, true) ? 'active' : '' ?>">
                    <i class="bi bi-people"></i>
                    <span>Maklumat Pekerja</span>
                </a>

                <button
                    class="submenu-toggle"
                    type="button"
                    data-bs-toggle="collapse"
                    data-bs-target="#staffSubmenu"
                    aria-expanded="<?= in_array($currentPage, $staffPages, true) ? 'true' : 'false' ?>"
                    aria-controls="staffSubmenu">
                    <i class="bi bi-chevron-down"></i>
                </button>

            </div>

            <ul class="sidebar-submenu collapse <?= in_array($currentPage, $staffPages, true) ? 'show' : '' ?>"
                id="staffSubmenu">

                <li>
                    <a href="<?= $baseUrl ?>/modules/staff/index.php"
                       class="<?= $currentPage === 'staff' ? 'active' : '' ?>">
                        Senarai Pekerja
                    </a>
                </li>

                <li>
                    <a href="<?= $baseUrl ?>/modules/staff/profile.php"
                       class="<?= $currentPage === 'staff-profile' ? 'active' : '' ?>">
                        Profil Pekerja
                    </a>
                </li>

                <li>
                    <a href="<?= $baseUrl ?>/modules/staff/create.php"
                       class="<?= $currentPage === 'staff-create' ? 'active' : '' ?>">
                        Tambah Pekerja
                    </a>
                </li>

            </ul>
        </li>

        <!-- Promotion -->
        <li class="has-submenu">

            <div class="sidebar-menu-parent">

                <a href="<?= $baseUrl ?>/modules/promotion/index.php"
                   class="<?= in_array($currentPage, $promotionPages, true) ? 'active' : '' ?>">
                    <i class="bi bi-graph-up-arrow"></i>
                    <span>Kenaikan Pangkat</span>
                </a>

                <button
                    class="submenu-toggle"
                    type="button"
                    data-bs-toggle="collapse"
                    data-bs-target="#promotionSubmenu"
                    aria-expanded="<?= in_array($currentPage, $promotionPages, true) ? 'true' : 'false' ?>"
                    aria-controls="promotionSubmenu">
                    <i class="bi bi-chevron-down"></i>
                </button>

            </div>

            <ul class="sidebar-submenu collapse <?= in_array($currentPage, $promotionPages, true) ? 'show' : '' ?>"
                id="promotionSubmenu">

                <li>
                    <a href="<?= $baseUrl ?>/modules/promotion/index.php"
                       class="active">
                        Senarai Kenaikan Pangkat
                    </a>
                </li>

            </ul>
        </li>

        <!-- Retirement -->
        <li class="has-submenu">

            <div class="sidebar-menu-parent">

                <a href="<?= $baseUrl ?>/modules/retirement/index.php"
                   class="<?= in_array($currentPage, $retirementPages, true) ? 'active' : '' ?>">
                    <i class="bi bi-calendar-event"></i>
                    <span>Pegawai Bersara</span>
                </a>

                <button
                    class="submenu-toggle"
                    type="button"
                    data-bs-toggle="collapse"
                    data-bs-target="#retirementSubmenu"
                    aria-expanded="<?= in_array($currentPage, $retirementPages, true) ? 'true' : 'false' ?>"
                    aria-controls="retirementSubmenu">
                    <i class="bi bi-chevron-down"></i>
                </button>

            </div>

            <ul class="sidebar-submenu collapse <?= in_array($currentPage, $retirementPages, true) ? 'show' : '' ?>"
                id="retirementSubmenu">

                <li>
                    <a href="<?= $baseUrl ?>/modules/retirement/index.php"
                       class="active">
                        Senarai Pegawai Bersara
                    </a>
                </li>

            </ul>
        </li>

        <!-- Vacancy -->
        <li>
            <a href="<?= $baseUrl ?>/modules/vacancy/index.php"
               class="<?= $currentPage === 'vacancy' ? 'active' : '' ?>">
                <i class="bi bi-briefcase"></i>
                <span>Kekosongan Jawatan</span>
            </a>
        </li>

        <!-- Reports -->
        <li>
            <a href="<?= $baseUrl ?>/modules/reports/index.php"
               class="<?= $currentPage === 'reports' ? 'active' : '' ?>">
                <i class="bi bi-file-earmark-bar-graph"></i>
                <span>Laporan</span>
            </a>
        </li>

        <!-- Settings -->
        <li>
            <a href="<?= $baseUrl ?>/modules/settings/index.php"
               class="<?= $currentPage === 'settings' ? 'active' : '' ?>">
                <i class="bi bi-gear"></i>
                <span>Tetapan</span>
            </a>
        </li>

    </ul>

</aside>
