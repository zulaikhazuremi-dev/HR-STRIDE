<?php

// Default page title
$pageTitle = $pageTitle ?? 'HR STRIDE';

// User information from session
$username = $_SESSION['username'] ?? 'Guest';
$roleName = $_SESSION['role_name'] ?? 'User';
$navBaseUrl = function_exists('stride_base_url') ? stride_base_url() : '';

// ========================================
// NOTIFIKASI LANGSUNG HR STRIDE
// ========================================
$navNotifications = [];
if (isset($pdo) && $pdo instanceof PDO) {
    $sysSettings = function_exists('stride_get_system_settings') ? stride_get_system_settings($pdo) : [];
    $noticeMonths = max(1, min(36, (int) ($sysSettings['retirement_notice_months'] ?? 12)));

    // 1. Pegawai bakal bersara dalam tempoh notis
    try {
        $retDateExpr = "COALESCE(
            r.tarikh_bersara,
            r.tarikh_bersara_kontrak,
            CASE WHEN s.tarikh_lahir IS NOT NULL AND r.umur_bersara IS NOT NULL
                 THEN DATE_ADD(s.tarikh_lahir, INTERVAL r.umur_bersara YEAR)
                 ELSE NULL END
        )";
        $retStmt = $pdo->prepare(
            "SELECT r.retirement_id, s.full_name, $retDateExpr AS tarikh_persaraan
             FROM staff_retirement r
             INNER JOIN staff s ON s.staff_id = r.staff_id
             WHERE $retDateExpr BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL :notice_months MONTH)
               AND COALESCE(r.status_pemantauan, '') <> 'Bersara'
             ORDER BY tarikh_persaraan ASC
             LIMIT 3"
        );
        $retStmt->bindValue(':notice_months', $noticeMonths, PDO::PARAM_INT);
        $retStmt->execute();
        foreach ($retStmt->fetchAll(PDO::FETCH_ASSOC) as $retRow) {
            $dateText = !empty($retRow['tarikh_persaraan']) && function_exists('stride_format_date')
                ? stride_format_date($retRow['tarikh_persaraan'])
                : (string) ($retRow['tarikh_persaraan'] ?? '-');
            $navNotifications[] = [
                'icon' => 'bi-calendar-event',
                'tone' => 'warning',
                'title' => (string) ($retRow['full_name'] ?? 'Pegawai'),
                'subtitle' => 'Bakal bersara pada ' . $dateText,
                'url' => $navBaseUrl . '/modules/retirement/view.php?id=' . (int) $retRow['retirement_id']
            ];
        }
    } catch (Throwable $e) {
        // Abaikan jika jadual persaraan belum sedia
    }

    // 2. Kekosongan jawatan belum diisi
    try {
        $vacantCount = (int) $pdo->query(
            "SELECT COALESCE(SUM(GREATEST(pe.approved_count - pe.filled_count, 0)), 0)
             FROM position_establishments pe
             INNER JOIN positions p ON p.position_id = pe.position_id
             WHERE p.status_aktif = 1 AND pe.status = 'Aktif'"
        )->fetchColumn();
        if ($vacantCount > 0) {
            $navNotifications[] = [
                'icon' => 'bi-briefcase',
                'tone' => 'info',
                'title' => number_format($vacantCount) . ' Kekosongan Jawatan',
                'subtitle' => 'Perjawatan aktif belum diisi sepenuhnya',
                'url' => $navBaseUrl . '/modules/vacancy/index.php'
            ];
        }
    } catch (Throwable $e) {
        // Abaikan jika jadual kekosongan belum sedia
    }

    // 3. Rekod kenaikan pangkat masih dalam proses / draf
    try {
        $pendingPromotions = (int) $pdo->query(
            "SELECT COUNT(*)
             FROM staff_promotion_history
             WHERE is_archived = 0
               AND proses_status IN ('Draf', 'Dalam Proses')"
        )->fetchColumn();
        if ($pendingPromotions > 0) {
            $navNotifications[] = [
                'icon' => 'bi-graph-up-arrow',
                'tone' => 'success',
                'title' => number_format($pendingPromotions) . ' Kenaikan Pangkat',
                'subtitle' => 'Rekod masih berstatus Draf / Dalam Proses',
                'url' => $navBaseUrl . '/modules/promotion/index.php'
            ];
        }
    } catch (Throwable $e) {
        // Abaikan jika jadual kenaikan pangkat belum sedia
    }
}

$notifCount = count($navNotifications);
$notifSignature = md5(json_encode($navNotifications) ?: 'empty');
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
        <div class="dropdown navbar-notifications" data-notif-signature="<?= htmlspecialchars($notifSignature, ENT_QUOTES, 'UTF-8') ?>">
            <button
                type="button"
                class="btn btn-light position-relative navbar-notif-btn"
                id="navbarNotifButton"
                data-bs-toggle="dropdown"
                data-bs-auto-close="outside"
                aria-expanded="false"
                aria-label="Notifikasi">

                <i class="bi bi-bell navbar-icon"></i>

                <?php if ($notifCount > 0): ?>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" id="navbarNotifBadge">
                        <?= $notifCount ?>
                    </span>
                <?php endif; ?>

            </button>

            <div class="dropdown-menu dropdown-menu-end navbar-notif-menu" aria-labelledby="navbarNotifButton">
                <div class="navbar-notif-header">
                    <div>
                        <strong>Notifikasi</strong>
                        <small><?= $notifCount > 0 ? $notifCount . ' makluman aktif' : 'Tiada makluman baharu' ?></small>
                    </div>
                    <?php if ($notifCount > 0): ?>
                        <button type="button" class="navbar-notif-mark-read" id="markNotificationsRead">Tanda dibaca</button>
                    <?php endif; ?>
                </div>

                <?php if ($navNotifications): ?>
                    <div class="navbar-notif-list">
                        <?php foreach ($navNotifications as $item): ?>
                            <a class="navbar-notif-item" href="<?= htmlspecialchars($item['url'], ENT_QUOTES, 'UTF-8') ?>">
                                <span class="navbar-notif-icon tone-<?= htmlspecialchars($item['tone'], ENT_QUOTES, 'UTF-8') ?>">
                                    <i class="bi <?= htmlspecialchars($item['icon'], ENT_QUOTES, 'UTF-8') ?>"></i>
                                </span>
                                <span class="navbar-notif-copy">
                                    <strong><?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?></strong>
                                    <small><?= htmlspecialchars($item['subtitle'], ENT_QUOTES, 'UTF-8') ?></small>
                                </span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="navbar-notif-empty">
                        <i class="bi bi-check2-circle"></i>
                        <span>Semua rekod terkini. Tiada tindakan segera diperlukan.</span>
                    </div>
                <?php endif; ?>
            </div>
        </div>


        <!-- User Profile -->
        <a class="navbar-user text-decoration-none text-reset" href="<?= htmlspecialchars($navBaseUrl, ENT_QUOTES, 'UTF-8') ?>/modules/settings/system.php" title="Akaun Saya">

            <i class="bi bi-person-circle fs-4"></i>

            <div>

                <div>
                    <?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>
                </div>

                <small class="text-muted user-role">
                    <?= htmlspecialchars($roleName, ENT_QUOTES, 'UTF-8') ?>
                </small>

            </div>

        </a>

    </div>

</header>
