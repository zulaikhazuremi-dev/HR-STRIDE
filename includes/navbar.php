
<?php

// Default page title
$pageTitle = $pageTitle ?? 'HR STRIDE';

// User information from session
$username = $_SESSION['username'] ?? 'Guest';
$roleName = $_SESSION['role_name'] ?? 'User';

// Notification information
$unreadNotificationCount = 0;
$recentNotifications = [];

if (isset($pdo) && isset($_SESSION['user_id'])) {

    $userId = (int) $_SESSION['user_id'];

    // Count unread notifications
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM notifications
        WHERE recipient_user_id = :user_id
          AND read_at IS NULL
    ");

    $stmt->execute([
        ':user_id' => $userId
    ]);

    $unreadNotificationCount = (int) $stmt->fetchColumn();

    // Get latest notifications
    $stmt = $pdo->prepare("
        SELECT
            notification_id,
            tracking_id,
            title,
            message,
            status,
            created_at
        FROM notifications
        WHERE recipient_user_id = :user_id
        ORDER BY created_at DESC, notification_id DESC
        LIMIT 5
    ");

    $stmt->execute([
        ':user_id' => $userId
    ]);

    $recentNotifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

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

        <!-- Notification Dropdown -->
        <div class="dropdown">

            <button
                type="button"
                class="btn btn-light position-relative"
                data-bs-toggle="dropdown"
                aria-expanded="false"
                aria-label="Notifications">

                <i class="bi bi-bell navbar-icon"></i>

                <?php if ($unreadNotificationCount > 0): ?>

                    <span class="position-absolute top-0 start-100 translate-middle
                                 badge rounded-pill bg-danger">

                        <?= $unreadNotificationCount > 99 ? '99+' : $unreadNotificationCount ?>

                    </span>

                <?php endif; ?>

            </button>

            <!-- Notification List -->
            <div
                class="dropdown-menu dropdown-menu-end p-0"
                style="width: 350px; max-width: 90vw;">

                <div class="px-3 py-2 border-bottom">

                    <strong>Notifikasi</strong>

                    <small class="text-muted">
                        (<?= $unreadNotificationCount ?> belum dibaca)
                    </small>

                </div>

                <?php if (empty($recentNotifications)): ?>

                    <div class="text-center text-muted py-4">

                        <i class="bi bi-bell-slash fs-3"></i>

                        <p class="mb-0 mt-2">
                            Tiada notifikasi.
                        </p>

                    </div>

                <?php else: ?>

                    <?php foreach ($recentNotifications as $notification): ?>

                        <div class="px-3 py-3 border-bottom">

                            <!-- Notification Details -->
                            <form
                                method="POST"
                                action="/hr_STRIDE/modules/promotion/eligibility/process/mark_read.php">

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= htmlspecialchars(stride_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">

                                <input
                                    type="hidden"
                                    name="notification_id"
                                    value="<?= (int) $notification['notification_id'] ?>">

                                <button
                                    type="submit"
                                    class="w-100 text-start border-0 bg-transparent p-0">

                                    <div class="fw-semibold small">

                                        <?= htmlspecialchars(
                                            $notification['title'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>

                                    </div>

                                    <div class="small text-muted mt-1">

                                        <?= htmlspecialchars(
                                            $notification['message'] ?? '',
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>

                                    </div>

                                    <small class="text-muted">

                                        <?= date(
                                            'd/m/Y H:i',
                                            strtotime($notification['created_at'])
                                        ) ?>

                                    </small>

                                </button>

                            </form>

                            <!-- Completion Status -->
                            <?php if ($notification['status'] === 'Completed'): ?>

                                <div class="mt-2">

                                    <span class="badge bg-success">

                                        <i class="bi bi-check-circle"></i>
                                        Selesai

                                    </span>

                                </div>

                            <?php else: ?>

                                <!-- Mark as Completed -->
                                <form
                                    method="POST"
                                    action="/hr_STRIDE/modules/promotion/eligibility/process/complete.php"
                                    class="mt-2">

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= htmlspecialchars(stride_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">

                                    <input
                                        type="hidden"
                                        name="notification_id"
                                        value="<?= (int) $notification['notification_id'] ?>">

                                    <button
                                        type="submit"
                                        class="btn btn-sm btn-outline-success">

                                        <i class="bi bi-check2-circle"></i>

                                        Tandakan Selesai

                                    </button>

                                </form>

                            <?php endif; ?>

                        </div>

                    <?php endforeach; ?>

                <?php endif; ?>

            </div>

        </div>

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
