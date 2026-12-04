
<?php

// Default page title
$pageTitle = $pageTitle ?? 'HR STRIDE';

// User information from session
$username = $_SESSION['username'] ?? 'Guest';
$roleName = $_SESSION['role_name'] ?? 'User';

?>

<!-- HR STRIDE TOP NAVBAR -->

<header class="top-navbar">

    <!-- Navbar Left -->
    <div class="navbar-left">

        <button
            type="button"
            class="sidebar-toggle"
            id="sidebarToggle"
            aria-label="Toggle sidebar"
            aria-expanded="false">

            <i class="bi bi-list"></i>

        </button>

        <span class="fw-semibold">
            <?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?>
        </span>

    </div>


    <!-- Navbar Right -->
    <div class="navbar-right">

        <!-- Notification -->
        <button
            type="button"
            class="btn btn-light position-relative"
            aria-label="Notifications">

            <i class="bi bi-bell navbar-icon"></i>

            <span class="position-absolute top-0 start-100 translate-middle
                         badge rounded-pill bg-danger">
                3
            </span>

        </button>


        <!-- User Profile -->
        <div class="navbar-user">

            <i class="bi bi-person-circle fs-4"></i>

            <div>

                <div>
                    <?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>
                </div>

                <small class="text-muted user-role">
                    <?= htmlspecialchars($roleName, ENT_QUOTES, 'UTF-8') ?>
                </small>

            </div>

        </div>

    </div>

</header>
