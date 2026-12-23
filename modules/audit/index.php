<?php

// ========================================
// MODUL TETAPAN - SEJARAH AUDIT TRAIL
// ========================================

require_once dirname(__DIR__, 2) . '/auth/auth_check.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/config/database.php';
require_once dirname(__DIR__, 2) . '/includes/audit.php';

// Hanya Admin dibenarkan melihat rekod audit trail
if ((int) ($_SESSION['role_id'] ?? 0) !== 1) {
    http_response_code(403);
    exit('Akses ditolak. Halaman ini hanya untuk Admin.');
}

$pageTitle = 'Sejarah Audit Trail';
$currentPage = 'audit';
$breadcrumbs = [
    ['label' => 'Tetapan', 'url' => '../settings/index.php'],
    ['label' => 'Sejarah Audit']
];
$pageCSS = ['settings.css'];
$pageJS = ['settings.js'];

// ========================================
// 1. TETAPAN CARIAN, PENAPIS & PAGINASI
// ========================================
$search = trim((string) ($_GET['search'] ?? ''));
$action = trim((string) ($_GET['action'] ?? ''));
$dateFrom = trim((string) ($_GET['date_from'] ?? ''));
$dateTo = trim((string) ($_GET['date_to'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 15;

$allowedActions = ['CREATE', 'UPDATE', 'DELETE', 'ARCHIVE', 'RESTORE'];
if (!in_array($action, $allowedActions, true)) {
    $action = '';
}
if ($dateFrom !== '' && !stride_is_valid_date($dateFrom)) {
    $dateFrom = '';
}
if ($dateTo !== '' && !stride_is_valid_date($dateTo)) {
    $dateTo = '';
}
if ($dateFrom !== '' && $dateTo !== '' && $dateFrom > $dateTo) {
    $dateFrom = $dateTo;
}

// ========================================
// 2. STATISTIK & SENARAI LOG AUDIT
// ========================================
$schemaReady = true;
$totalLogs = 0;
$todayLogs = 0;
$createUpdateLogs = 0;
$activeAuditUsers = 0;
$filteredCount = 0;
$totalPages = 1;
$auditLogs = [];

try {
    $totalLogs = (int) $pdo->query('SELECT COUNT(*) FROM audit_logs')->fetchColumn();
    $todayLogs = (int) $pdo->query('SELECT COUNT(*) FROM audit_logs WHERE DATE(created_at) = CURRENT_DATE')->fetchColumn();
    $createUpdateLogs = (int) $pdo->query("SELECT COUNT(*) FROM audit_logs WHERE action IN ('CREATE', 'UPDATE')")->fetchColumn();
    $activeAuditUsers = (int) $pdo->query('SELECT COUNT(DISTINCT user_id) FROM audit_logs WHERE user_id IS NOT NULL')->fetchColumn();

    $where = [];
    $params = [];
    if ($search !== '') {
        $where[] = '(u.username LIKE :search_user OR s.full_name LIKE :search_staff OR al.table_name LIKE :search_table)';
        $term = '%' . $search . '%';
        $params['search_user'] = $term;
        $params['search_staff'] = $term;
        $params['search_table'] = $term;
    }
    if ($action !== '') {
        $where[] = 'al.action = :action';
        $params['action'] = $action;
    }
    if ($dateFrom !== '') {
        $where[] = 'DATE(al.created_at) >= :date_from';
        $params['date_from'] = $dateFrom;
    }
    if ($dateTo !== '') {
        $where[] = 'DATE(al.created_at) <= :date_to';
        $params['date_to'] = $dateTo;
    }

    $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

    $countStmt = $pdo->prepare(
        'SELECT COUNT(*)
         FROM audit_logs al
         LEFT JOIN users u ON al.user_id = u.user_id
         LEFT JOIN staff s ON al.affected_staff_id = s.staff_id' . $whereSql
    );
    $countStmt->execute($params);
    $filteredCount = (int) $countStmt->fetchColumn();
    $totalPages = max(1, (int) ceil($filteredCount / $perPage));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $perPage;

    $listStmt = $pdo->prepare(
        'SELECT al.log_id, al.action, al.table_name, al.record_id, al.created_at,
                u.username, s.full_name AS affected_staff_name
         FROM audit_logs al
         LEFT JOIN users u ON al.user_id = u.user_id
         LEFT JOIN staff s ON al.affected_staff_id = s.staff_id' .
        $whereSql . '
         ORDER BY al.created_at DESC, al.log_id DESC
         LIMIT :limit OFFSET :offset'
    );
    foreach ($params as $key => $val) {
        $listStmt->bindValue(':' . $key, $val);
    }
    $listStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $listStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $listStmt->execute();
    $auditLogs = $listStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $exception) {
    $schemaReady = false;
    error_log('Audit trail load error: ' . $exception->getMessage());
}

$firstRecord = $filteredCount > 0 ? (($page - 1) * $perPage) + 1 : 0;
$lastRecord = min($page * $perPage, $filteredCount);
$hasActiveFilters = ($search !== '' || $action !== '' || $dateFrom !== '' || $dateTo !== '');

$actionBadges = [
    'CREATE' => 'success',
    'UPDATE' => 'info',
    'DELETE' => 'danger',
    'ARCHIVE' => 'warning',
    'RESTORE' => 'primary'
];

$baseQuery = [];
if ($search !== '') {
    $baseQuery['search'] = $search;
}
if ($action !== '') {
    $baseQuery['action'] = $action;
}
if ($dateFrom !== '') {
    $baseQuery['date_from'] = $dateFrom;
}
if ($dateTo !== '') {
    $baseQuery['date_to'] = $dateTo;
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
                    <h1>SEJARAH AUDIT TRAIL</h1>
                    <p>Rekod aktiviti dan perubahan data yang dilakukan dalam sistem HR STRIDE</p>
                </div>
            </header>

            <?php require dirname(__DIR__) . '/settings/includes/tabs.php'; ?>

            <?php if (!$schemaReady): ?>
                <div class="stride-alert stride-alert-warning" role="alert">
                    Jadual <code>audit_logs</code> belum tersedia. Jalankan migrasi
                    <code>database/migrations/017_create_settings_and_audit_tables.sql</code> terlebih dahulu.
                </div>
            <?php else: ?>
                <section class="stride-stat-grid stride-stat-grid-four" aria-label="Ringkasan sejarah audit">
                    <article class="stride-stat-card">
                        <span class="stride-stat-icon stride-stat-icon-blue"><i class="bi bi-clock-history"></i></span>
                        <div class="stride-stat-copy"><span>Jumlah Log</span><strong><?= number_format($totalLogs) ?></strong></div>
                    </article>
                    <article class="stride-stat-card">
                        <span class="stride-stat-icon stride-stat-icon-green"><i class="bi bi-calendar-event"></i></span>
                        <div class="stride-stat-copy"><span>Aktiviti Hari Ini</span><strong><?= number_format($todayLogs) ?></strong></div>
                    </article>
                    <article class="stride-stat-card">
                        <span class="stride-stat-icon stride-stat-icon-yellow"><i class="bi bi-pencil-square"></i></span>
                        <div class="stride-stat-copy"><span>Tambah &amp; Kemaskini</span><strong><?= number_format($createUpdateLogs) ?></strong></div>
                    </article>
                    <article class="stride-stat-card">
                        <span class="stride-stat-icon stride-stat-icon-pink"><i class="bi bi-people"></i></span>
                        <div class="stride-stat-copy"><span>Pengguna Direkod</span><strong><?= number_format($activeAuditUsers) ?></strong></div>
                    </article>
                </section>

                <section class="stride-card stride-panel" aria-label="Senarai aktiviti sistem">
                    <div class="settings-toolbar">
                        <form method="get" class="settings-filters">
                            <label class="stride-search-box settings-search">
                                <span class="visually-hidden">Cari rekod audit</span>
                                <i class="bi bi-search" aria-hidden="true"></i>
                                <input type="search" name="search" value="<?= stride_escape($search) ?>" placeholder="Cari pengguna, pegawai atau jadual...">
                            </label>

                            <select class="form-select stride-form-control settings-select" name="action" aria-label="Jenis tindakan">
                                <option value="">Semua Tindakan</option>
                                <?php foreach ($allowedActions as $actOption): ?>
                                    <option value="<?= stride_escape($actOption) ?>" <?= $action === $actOption ? 'selected' : '' ?>><?= stride_escape($actOption) ?></option>
                                <?php endforeach; ?>
                            </select>

                            <div class="settings-date-range" aria-label="Tempoh tarikh audit">
                                <input class="form-control stride-form-control settings-select settings-date-input" type="date" name="date_from" value="<?= stride_escape($dateFrom) ?>" aria-label="Tarikh mula">
                                <span aria-hidden="true">–</span>
                                <input class="form-control stride-form-control settings-select settings-date-input" type="date" name="date_to" value="<?= stride_escape($dateTo) ?>" aria-label="Tarikh akhir">
                            </div>

                            <?php if ($hasActiveFilters): ?>
                                <a class="settings-reset" href="index.php">Set semula</a>
                            <?php endif; ?>
                        </form>
                    </div>

                    <div class="stride-table-container stride-table-wrap-flush">
                        <table class="stride-table stride-table-compact settings-audit-table">
                            <thead>
                                <tr>
                                    <th>Bil.</th>
                                    <th>Tarikh &amp; Masa</th>
                                    <th>Pengguna</th>
                                    <th>Tindakan</th>
                                    <th>Modul Terlibat</th>
                                    <th>ID Rekod</th>
                                    <th>Pegawai Terlibat</th>
                                    <th>Butiran</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($auditLogs): ?>
                                    <?php foreach ($auditLogs as $index => $log): ?>
                                        <?php
                                        $actionCode = strtoupper((string) ($log['action'] ?? '-'));
                                        $badgeClass = $actionBadges[$actionCode] ?? 'secondary';
                                        ?>
                                        <tr>
                                            <td><?= $firstRecord + $index ?></td>
                                            <td><?= stride_escape(stride_format_date($log['created_at'] ?? null, 'd/m/Y H:i')) ?></td>
                                            <td><strong><?= stride_escape($log['username'] ?? 'Tidak diketahui') ?></strong></td>
                                            <td><span class="stride-badge stride-badge-<?= stride_escape($badgeClass) ?>"><?= stride_escape($actionCode) ?></span></td>
                                            <td class="settings-name-cell">
                                                <strong><?= stride_escape(stride_get_audit_module_label($log['table_name'] ?? null)) ?></strong>
                                                <small><code><?= stride_escape($log['table_name'] ?? '-') ?></code></small>
                                            </td>
                                            <td><?= stride_escape((string) ($log['record_id'] ?? '—')) ?></td>
                                            <td><?= stride_escape($log['affected_staff_name'] ?? '—') ?></td>
                                            <td>
                                                <div class="stride-table-actions">
                                                    <a class="stride-table-action stride-table-action-view" href="view.php?id=<?= (int) $log['log_id'] ?>" title="Lihat butiran audit" aria-label="Lihat butiran log <?= (int) $log['log_id'] ?>">
                                                        <i class="bi bi-eye"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="8" class="stride-empty-cell">Tiada rekod audit ditemui.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <footer class="stride-table-footer">
                        <span>Menunjukkan <?= $firstRecord ?> - <?= $lastRecord ?> daripada <?= number_format($filteredCount) ?> rekod</span>
                        <?php if ($totalPages > 1): ?>
                            <nav class="stride-pagination" aria-label="Halaman sejarah audit">
                                <?php
                                $prevQuery = $baseQuery;
                                $prevQuery['page'] = max(1, $page - 1);
                                $nextQuery = $baseQuery;
                                $nextQuery['page'] = min($totalPages, $page + 1);
                                ?>
                                <a href="?<?= stride_escape(http_build_query($prevQuery)) ?>" aria-label="Halaman sebelumnya" class="<?= $page === 1 ? 'disabled' : '' ?>"><i class="bi bi-chevron-left"></i></a>
                                <?php for ($pageNumber = 1; $pageNumber <= $totalPages; $pageNumber++): ?>
                                    <?php
                                    $pageQuery = $baseQuery;
                                    $pageQuery['page'] = $pageNumber;
                                    ?>
                                    <a href="?<?= stride_escape(http_build_query($pageQuery)) ?>" class="<?= $pageNumber === $page ? 'active' : '' ?>" <?= $pageNumber === $page ? 'aria-current="page"' : '' ?>><?= $pageNumber ?></a>
                                <?php endfor; ?>
                                <a href="?<?= stride_escape(http_build_query($nextQuery)) ?>" aria-label="Halaman seterusnya" class="<?= $page === $totalPages ? 'disabled' : '' ?>"><i class="bi bi-chevron-right"></i></a>
                            </nav>
                        <?php endif; ?>
                    </footer>
                </section>
            <?php endif; ?>

            <div class="stride-form-actions settings-page-actions">
                <a class="btn btn-stride-outline" href="../settings/index.php">
                    <i class="bi bi-arrow-left"></i> Kembali
                </a>
            </div>
        </main>
    </div>
</div>
<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>
