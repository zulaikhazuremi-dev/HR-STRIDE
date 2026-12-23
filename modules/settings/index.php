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
$assignmentCount = 0;
$auditCount = 0;
$masterTables = require __DIR__ . '/includes/master_tables.php';
$accounts = [];
$systemSummary = stride_get_system_settings($pdo);

try {
    $accountCount = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    $roleCount = (int) $pdo->query('SELECT COUNT(*) FROM roles')->fetchColumn();
    $permissionCount = (int) $pdo->query('SELECT COUNT(*) FROM permissions')->fetchColumn();
    $assignmentCount = (int) $pdo->query('SELECT COUNT(*) FROM role_permissions')->fetchColumn();
    $activeAccountCount = (int) $pdo->query(
        "SELECT COUNT(*) FROM users WHERE LOWER(account_status) = 'active'"
    )->fetchColumn();

    $accounts = $pdo->query(
        'SELECT users.username, users.account_status, users.last_login,
                roles.role_name, staff.full_name
         FROM users
         LEFT JOIN roles ON roles.role_id = users.role_id
         LEFT JOIN staff ON staff.staff_id = users.staff_id
         ORDER BY users.last_login DESC, users.username ASC
         LIMIT 6'
    )->fetchAll(PDO::FETCH_ASSOC);

    try {
        $auditCount = (int) $pdo->query('SELECT COUNT(*) FROM audit_logs')->fetchColumn();
    } catch (PDOException $e) {
        $auditCount = 0;
    }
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
                    <p>Pusat kawalan akaun pengguna, peranan, hak akses modul, data induk dan konfigurasi sistem</p>
                </div>
            </header>

            <?php require __DIR__ . '/includes/tabs.php'; ?>

            <?php if (!$schemaReady): ?>
                <div class="stride-alert stride-alert-warning" role="alert">Jadual pengguna atau kawalan akses belum tersedia dalam pangkalan data.</div>
            <?php endif; ?>

            <section class="stride-stat-grid stride-stat-grid-four" aria-label="Ringkasan tetapan sistem">
                <article class="stride-stat-card">
                    <span class="stride-stat-icon stride-stat-icon-blue"><i class="bi bi-person-check"></i></span>
                    <div class="stride-stat-copy"><span>Akaun Aktif</span><strong><?= number_format($activeAccountCount) ?> / <?= number_format($accountCount) ?></strong></div>
                </article>
                <article class="stride-stat-card">
                    <span class="stride-stat-icon stride-stat-icon-yellow"><i class="bi bi-shield-check"></i></span>
                    <div class="stride-stat-copy"><span>Peranan</span><strong><?= number_format($roleCount) ?></strong></div>
                </article>
                <article class="stride-stat-card">
                    <span class="stride-stat-icon stride-stat-icon-pink"><i class="bi bi-key"></i></span>
                    <div class="stride-stat-copy"><span>Kebenaran Modul</span><strong><?= number_format($permissionCount) ?></strong></div>
                </article>
                <article class="stride-stat-card">
                    <span class="stride-stat-icon stride-stat-icon-green"><i class="bi bi-clock-history"></i></span>
                    <div class="stride-stat-copy"><span>Rekod Audit</span><strong><?= number_format($auditCount) ?></strong></div>
                </article>
            </section>

            <?php if ((int) ($_SESSION['role_id'] ?? 0) === 1): ?>
                <section class="settings-quick-links" aria-label="Menu utama tetapan">
                    <a class="settings-quick-card" href="users.php">
                        <span class="stride-stat-icon stride-stat-icon-blue"><i class="bi bi-people"></i></span>
                        <div class="settings-quick-copy">
                            <strong>Pengurusan Pengguna</strong>
                            <small>Cipta akaun, tetapkan peranan dan status aktif</small>
                            <span class="settings-quick-meta"><?= number_format($accountCount) ?> akaun berdaftar <i class="bi bi-arrow-right"></i></span>
                        </div>
                    </a>
                    <a class="settings-quick-card" href="roles.php">
                        <span class="stride-stat-icon stride-stat-icon-yellow"><i class="bi bi-shield-check"></i></span>
                        <div class="settings-quick-copy">
                            <strong>Pengurusan Peranan &amp; Akses</strong>
                            <small>Urus peranan tugas serta kebenaran capaian modul</small>
                            <span class="settings-quick-meta"><?= number_format($roleCount) ?> peranan · <?= number_format($assignmentCount) ?> akses <i class="bi bi-arrow-right"></i></span>
                        </div>
                    </a>
                    <a class="settings-quick-card" href="master_data.php">
                        <span class="stride-stat-icon stride-stat-icon-green"><i class="bi bi-database"></i></span>
                        <div class="settings-quick-copy">
                            <strong>Pengurusan Data Induk</strong>
                            <small>Bahagian, gred, jawatan SSPA, lokasi &amp; rujukan</small>
                            <span class="settings-quick-meta"><?= number_format(count($masterTables)) ?> jadual rujukan <i class="bi bi-arrow-right"></i></span>
                        </div>
                    </a>
                    <a class="settings-quick-card" href="system.php">
                        <span class="stride-stat-icon stride-stat-icon-blue"><i class="bi bi-sliders"></i></span>
                        <div class="settings-quick-copy">
                            <strong>Tetapan Sistem</strong>
                            <small>Akaun log masuk, tukar kata laluan &amp; info sistem</small>
                            <span class="settings-quick-meta">Akaun: <?= stride_escape($_SESSION['username'] ?? 'Semasa') ?> <i class="bi bi-arrow-right"></i></span>
                        </div>
                    </a>
                    <a class="settings-quick-card" href="../audit/index.php">
                        <span class="stride-stat-icon stride-stat-icon-yellow"><i class="bi bi-clock-history"></i></span>
                        <div class="settings-quick-copy">
                            <strong>Sejarah Audit</strong>
                            <small>Jejak aktiviti tambah, sunting, arkib dan padam</small>
                            <span class="settings-quick-meta"><?= number_format($auditCount) ?> log direkodkan <i class="bi bi-arrow-right"></i></span>
                        </div>
                    </a>
                </section>
            <?php endif; ?>

            <div class="settings-overview-grid">
                <?php if ((int) ($_SESSION['role_id'] ?? 0) === 1): ?>
                    <section class="stride-card stride-panel stride-settings-panel">
                        <header class="stride-settings-heading">
                            <div>
                                <h2><i class="bi bi-person-lock"></i> Akaun Pengguna Terkini</h2>
                                <p>Ringkasan akaun terkini dan status log masuk.</p>
                            </div>
                            <div class="settings-heading-actions">
                                <a class="btn btn-stride-outline" href="users.php">Lihat Semua</a>
                            </div>
                        </header>
                        <div class="stride-table-container">
                            <table class="stride-table stride-table-compact">
                                <thead><tr><th>Nama Pengguna</th><th>Peranan</th><th>Status</th><th>Log Masuk</th></tr></thead>
                                <tbody>
                                    <?php if ($accounts): ?>
                                        <?php foreach ($accounts as $account): ?>
                                            <?php $isActive = strtolower((string) $account['account_status']) === 'active'; ?>
                                            <tr>
                                                <td class="settings-name-cell">
                                                    <strong><?= stride_escape($account['username']) ?></strong>
                                                    <small><?= stride_escape($account['full_name'] ?: '—') ?></small>
                                                </td>
                                                <td><?= stride_escape($account['role_name'] ?: '—') ?></td>
                                                <td><span class="stride-badge stride-badge-<?= $isActive ? 'success' : 'secondary' ?>"><?= $isActive ? 'Aktif' : 'Tidak Aktif' ?></span></td>
                                                <td><?= stride_escape(stride_format_date($account['last_login'], 'd/m/Y H:i')) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr><td class="stride-empty-cell" colspan="4">Tiada akaun pengguna ditemui.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </section>
                <?php else: ?>
                    <section class="stride-card stride-panel stride-settings-panel">
                        <header class="stride-settings-heading">
                            <div>
                                <h2><i class="bi bi-person-circle"></i> Akaun Log Masuk Anda</h2>
                                <p>Lihat butiran akaun anda atau kemaskini kata laluan.</p>
                            </div>
                            <div class="settings-heading-actions">
                                <a class="btn btn-stride" href="system.php"><i class="bi bi-sliders"></i> Akaun Saya</a>
                            </div>
                        </header>
                        <dl class="settings-summary-list">
                            <div><dt>Nama Pengguna</dt><dd><?= stride_escape($_SESSION['username'] ?? '—') ?></dd></div>
                            <div><dt>Peranan</dt><dd><?= stride_escape($_SESSION['role_name'] ?? '—') ?></dd></div>
                        </dl>
                    </section>
                <?php endif; ?>

                <section class="stride-card stride-panel stride-settings-panel">
                    <header class="stride-settings-heading">
                        <div>
                            <h2><i class="bi bi-sliders"></i> Ringkasan Konfigurasi</h2>
                            <p>Nilai operasi semasa HR STRIDE.</p>
                        </div>
                        <?php if ((int) ($_SESSION['role_id'] ?? 0) === 1): ?>
                            <div class="settings-heading-actions">
                                <a class="btn btn-stride-outline" href="system.php">Ubah</a>
                            </div>
                        <?php endif; ?>
                    </header>
                    <dl class="settings-summary-list">
                        <div><dt>Nama Sistem</dt><dd><?= stride_escape($systemSummary['system_name']) ?></dd></div>
                        <div><dt>Organisasi</dt><dd><?= stride_escape($systemSummary['organization_name'] ?: '—') ?></dd></div>
                        <div><dt>E-mel HR</dt><dd><?= stride_escape($systemSummary['contact_email'] ?: '—') ?></dd></div>
                        <div><dt>Umur Bersara Lalai</dt><dd><?= (int) $systemSummary['default_retirement_age'] ?> tahun</dd></div>
                        <div><dt>Notis Bakal Bersara</dt><dd><?= (int) $systemSummary['retirement_notice_months'] ?> bulan</dd></div>
                    </dl>
                </section>
            </div>
        </main>
    </div>
</div>
<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>
