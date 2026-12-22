
<?php

$currentPage = $currentPage ?? 'dashboard';

// Pages that should keep their submenu expanded
$staffPages = ['staff', 'staff-profile', 'staff-create'];
$promotionPages = ['promotion'];
$retirementPages = ['retirement', 'retirement-calendar'];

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

        <!-- Maklumat Pegawai -->
        <li class="has-submenu">
            <div class="sidebar-menu-parent">
                <a href="<?= $baseUrl ?>/modules/staff/index.php"
                   class="<?= in_array($currentPage, $staffPages, true) ? 'active' : '' ?>">
                    <i class="bi bi-people"></i>
                    <span>Maklumat Pegawai</span>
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
                        Senarai Pegawai
                    </a>
                </li>
                <li>
                    <a href="<?= $baseUrl ?>/modules/staff/profile.php"
                       class="<?= $currentPage === 'staff-profile' ? 'active' : '' ?>">
                        Profil Pegawai
                    </a>
                </li>
                <li>
                    <a href="<?= $baseUrl ?>/modules/staff/create.php"
                       class="<?= $currentPage === 'staff-create' ? 'active' : '' ?>">
                        Tambah Pegawai
                    </a>
                </li>
            </ul>
        </li>

        <!-- Kenaikan Pangkat -->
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
                       class="<?= $currentPage === 'promotion' ? 'active' : '' ?>">
                        Senarai Kenaikan Pangkat
                    </a>
                </li>
            </ul>
        </li>

        <!-- Pegawai Bersara -->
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
                       class="<?= $currentPage === 'retirement' ? 'active' : '' ?>">
                        Senarai Pegawai Bersara
                    </a>
                </li>
                <li>
                    <a href="<?= $baseUrl ?>/modules/retirement/calendar.php"
                       class="<?= $currentPage === 'retirement-calendar' ? 'active' : '' ?>">
                        Kalendar Persaraan
                    </a>
                </li>
            </ul>
        </li>

        <li>
            <a href="<?= $baseUrl ?>/modules/service_changes/index.php"
               class="<?= $currentPage === 'service_changes' ? 'active' : '' ?>">
                <i class="bi bi-arrow-left-right"></i>
                <span>Perubahan Perkhidmatan</span>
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
        <?php $settingsPages = ['settings', 'settings-users', 'settings-roles', 'audit']; ?>
        <li class="has-submenu">
            <div class="sidebar-menu-parent">
                <a href="<?= $baseUrl ?>/modules/settings/index.php"
                   class="<?= in_array($currentPage, $settingsPages, true) ? 'active' : '' ?>">
                    <i class="bi bi-gear"></i>
                    <span>Tetapan</span>
                </a>

                <button
                    class="submenu-toggle"
                    type="button"
                    data-bs-toggle="collapse"
                    data-bs-target="#settingsSubmenu"
                    aria-expanded="<?= in_array($currentPage, $settingsPages, true) ? 'true' : 'false' ?>"
                    aria-controls="settingsSubmenu">
                    <i class="bi bi-chevron-down"></i>
                </button>
            </div>

            <ul class="sidebar-submenu collapse <?= in_array($currentPage, $settingsPages, true) ? 'show' : '' ?>"
                id="settingsSubmenu">
                <li>
                    <a href="<?= $baseUrl ?>/modules/settings/index.php"
                       class="<?= $currentPage === 'settings' ? 'active' : '' ?>">
                        Tetapan Sistem
                    </a>
                </li>

                <?php if ((int) ($_SESSION['role_id'] ?? 0) === 1): ?>
                <li>
                    <a href="<?= $baseUrl ?>/modules/settings/users.php"
                       class="<?= $currentPage === 'settings-users' ? 'active' : '' ?>">
                        Pengurusan Pengguna
                    </a>
                </li>
                <li>
                    <a href="<?= $baseUrl ?>/modules/settings/roles.php"
                       class="<?= $currentPage === 'settings-roles' ? 'active' : '' ?>">
                        Pengurusan Peranan
                    </a>
                </li>
                <li>
                    <a href="<?= $baseUrl ?>/modules/audit/index.php"
                       class="<?= $currentPage === 'audit' ? 'active' : '' ?>">
                        Sejarah Audit Trail
                    </a>
                </li>
                <?php endif; ?>
            </ul>
        </li>

    </ul>

</aside>
