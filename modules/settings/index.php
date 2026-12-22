<?php

require_once dirname(__DIR__, 2) . '/auth/auth_check.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/config/database.php';

$pageTitle = 'Tetapan';
$currentPage = 'settings';
$breadcrumbs = [['label' => 'Tetapan']];
$pageCSS = ['settings.css'];
$pageJS = [];
$schemaReady = true;
$accountCount = 0;
$activeAccountCount = 0;
$roleCount = 0;
$permissionCount = 0;
$accounts = [];
$roles = [];

try {
    $accountCount = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    $roleCount = (int) $pdo->query('SELECT COUNT(*) FROM roles')->fetchColumn();
    $permissionCount = (int) $pdo->query('SELECT COUNT(*) FROM permissions')->fetchColumn();
    $activeAccountCount = (int) $pdo->query(
        "SELECT COUNT(*) FROM users WHERE LOWER(account_status) = 'active'"
    )->fetchColumn();

    $accounts = $pdo->query(
        'SELECT users.username, users.account_status, users.last_login,
                roles.role_name, staff.full_name
         FROM users
         LEFT JOIN roles ON roles.role_id = users.role_id
         LEFT JOIN staff ON staff.staff_id = users.staff_id
         ORDER BY users.username'
    )->fetchAll(PDO::FETCH_ASSOC);

    $roles = $pdo->query(
        'SELECT roles.role_name, roles.description,
                COUNT(DISTINCT users.user_id) AS account_count,
                COUNT(DISTINCT role_permissions.permission_id) AS permission_count
         FROM roles
         LEFT JOIN users ON users.role_id = roles.role_id
         LEFT JOIN role_permissions ON role_permissions.role_id = roles.role_id
         GROUP BY roles.role_id, roles.role_name, roles.description
         ORDER BY roles.role_name'
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $exception) {
    $schemaReady = false;
    error_log('Settings module error: ' . $exception->getMessage());
}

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
                    <h1>TETAPAN</h1>
                    <p>Pengurusan akaun pengguna dan peranan sistem</p>
                </div>
            </header>

            <?php if (!$schemaReady): ?>
                <div class="stride-alert stride-alert-warning" role="alert">Jadual pengguna atau kawalan akses belum tersedia dalam pangkalan data.</div>
            <?php endif; ?>

            <section class="stride-stat-grid stride-stat-grid-four" aria-label="Ringkasan tetapan sistem">
                <article class="stride-stat-card">
                    <span class="stride-stat-icon stride-stat-icon-blue"><i class="bi bi-person-badge"></i></span>
                    <div class="stride-stat-copy"><span>Akaun Pengguna</span><strong><?= number_format($accountCount) ?></strong></div>
                </article>
                <article class="stride-stat-card">
                    <span class="stride-stat-icon stride-stat-icon-green"><i class="bi bi-person-check"></i></span>
                    <div class="stride-stat-copy"><span>Akaun Aktif</span><strong><?= number_format($activeAccountCount) ?></strong></div>
                </article>
                <article class="stride-stat-card">
                    <span class="stride-stat-icon stride-stat-icon-yellow"><i class="bi bi-people"></i></span>
                    <div class="stride-stat-copy"><span>Peranan</span><strong><?= number_format($roleCount) ?></strong></div>
                </article>
                <article class="stride-stat-card">
                    <span class="stride-stat-icon stride-stat-icon-pink"><i class="bi bi-shield-lock"></i></span>
                    <div class="stride-stat-copy"><span>Kebenaran</span><strong><?= number_format($permissionCount) ?></strong></div>
                </article>
            </section>

            <section class="stride-panel stride-settings-panel">
                <header class="stride-settings-heading">
                    <div>
                        <h2><i class="bi bi-person-lock"></i> Akaun Pengguna Sistem</h2>
                        <p>Maklumat akaun dan peranan yang disimpan dalam pangkalan data.</p>
                    </div>
                    <?php if ((int) ($_SESSION['role_id'] ?? 0) === 1): ?>
                        <div class="settings-heading-actions">
                            <a class="btn btn-stride" href="users.php"><i class="bi bi-people"></i> Urus Pengguna</a>
                        </div>
                    <?php endif; ?>
                </header>
                <div class="stride-table-container">
                    <table class="stride-table stride-table-compact">
                        <thead><tr><th>Bil.</th><th>Nama Pengguna</th><th>Nama Pekerja</th><th>Peranan</th><th>Status Akaun</th><th>Log Masuk Terakhir</th></tr></thead>
                        <tbody>
                            <?php if ($accounts): ?>
                                <?php foreach ($accounts as $index => $account): ?>
                                    <?php $isActive = strtolower((string) $account['account_status']) === 'active'; ?>
                                    <tr>
                                        <td><?= $index + 1 ?></td>
                                        <td><?= stride_escape($account['username']) ?></td>
                                        <td><?= stride_escape($account['full_name'] ?: '—') ?></td>
                                        <td><?= stride_escape($account['role_name'] ?: '—') ?></td>
                                        <td><span class="stride-badge stride-badge-<?= $isActive ? 'success' : 'secondary' ?>"><?= stride_escape($account['account_status'] ?: 'Tidak dinyatakan') ?></span></td>
                                        <td><?= stride_escape(stride_format_date($account['last_login'], 'd/m/Y H:i')) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td class="stride-empty-cell" colspan="6">Tiada akaun pengguna ditemui.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="stride-panel stride-settings-panel">
                <header class="stride-settings-heading">
                    <div>
                        <h2><i class="bi bi-shield-check"></i> Peranan dan Kebenaran</h2>
                        <p>Ringkasan bilangan akaun dan kebenaran bagi setiap peranan.</p>
                    </div>
                    <?php if ((int) ($_SESSION['role_id'] ?? 0) === 1): ?>
                        <div class="settings-heading-actions">
                            <a class="btn btn-stride" href="roles.php"><i class="bi bi-shield-lock"></i> Urus Peranan</a>
                        </div>
                    <?php endif; ?>
                </header>
                <div class="stride-table-container">
                    <table class="stride-table stride-table-compact">
                        <thead><tr><th>Peranan</th><th>Penerangan</th><th>Bilangan Akaun</th><th>Bilangan Kebenaran</th></tr></thead>
                        <tbody>
                            <?php if ($roles): ?>
                                <?php foreach ($roles as $role): ?>
                                    <tr>
                                        <td><?= stride_escape($role['role_name']) ?></td>
                                        <td><?= stride_escape($role['description'] ?: '—') ?></td>
                                        <td><?= number_format((int) $role['account_count']) ?></td>
                                        <td><?= number_format((int) $role['permission_count']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td class="stride-empty-cell" colspan="4">Tiada peranan ditemui.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>
</div>
<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>
