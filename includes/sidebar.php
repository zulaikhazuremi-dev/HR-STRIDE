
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


        <!-- Staff Management -->
        <li>
            <a href="<?= $baseUrl ?>/modules/staff/index.php"
               class="<?= $currentPage === 'staff' ? 'active' : '' ?>">

                <i class="bi bi-people"></i>
                <span>Staff Management</span>

            </a>
        </li>


        <!-- Promotion -->
        <li>
            <a href="<?= $baseUrl ?>/modules/promotion/index.php"
               class="<?= $currentPage === 'promotion' ? 'active' : '' ?>">

                <i class="bi bi-award"></i>
                <span>Promotion</span>

            </a>
        </li>


        <!-- Vacancy -->
        <li>
            <a href="<?= $baseUrl ?>/modules/vacancy/index.php"
               class="<?= $currentPage === 'vacancy' ? 'active' : '' ?>">

                <i class="bi bi-briefcase"></i>
                <span>Vacancy</span>

            </a>
        </li>


        <!-- Leave Management -->
        <li>
            <a href="<?= $baseUrl ?>/modules/leave/index.php"
               class="<?= $currentPage === 'leave' ? 'active' : '' ?>">

                <i class="bi bi-calendar-check"></i>
                <span>Leave Management</span>

            </a>
        </li>


        <!-- Retirement -->
        <li>
            <a href="<?= $baseUrl ?>/modules/retirement/index.php"
               class="<?= $currentPage === 'retirement' ? 'active' : '' ?>">

                <i class="bi bi-person-x"></i>
                <span>Retirement</span>

            </a>
        </li>


        <!-- Reports -->
        <li>
            <a href="<?= $baseUrl ?>/modules/reports/index.php"
               class="<?= $currentPage === 'reports' ? 'active' : '' ?>">

                <i class="bi bi-file-earmark-bar-graph"></i>
                <span>Reports</span>

            </a>
        </li>

    </ul>

</aside>
