<?php

// ========================================
// MODUL TETAPAN - BUTIRAN AUDIT TRAIL
// ========================================

require_once dirname(__DIR__, 2) . '/auth/auth_check.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/config/database.php';
require_once dirname(__DIR__, 2) . '/includes/audit.php';

// Hanya Admin dibenarkan melihat butiran audit trail
if ((int) ($_SESSION['role_id'] ?? 0) !== 1) {
    http_response_code(403);
    exit('Akses ditolak. Halaman ini hanya untuk Admin.');
}

$logId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($logId <= 0) {
    header('Location: index.php');
    exit;
}

$audit = null;
try {
    $stmt = $pdo->prepare(
        'SELECT al.*, u.username, s.full_name AS affected_staff_name
         FROM audit_logs al
         LEFT JOIN users u ON al.user_id = u.user_id
         LEFT JOIN staff s ON al.affected_staff_id = s.staff_id
         WHERE al.log_id = :log_id
         LIMIT 1'
    );
    $stmt->execute(['log_id' => $logId]);
    $audit = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $exception) {
    error_log('Audit view error: ' . $exception->getMessage());
}

if (!$audit) {
    header('Location: index.php?not_found=1');
    exit;
}

$oldValues = !empty($audit['old_values']) ? json_decode($audit['old_values'], true) : [];
$newValues = !empty($audit['new_values']) ? json_decode($audit['new_values'], true) : [];
$oldDisplayRows = is_array($oldValues) ? stride_format_audit_values($pdo, $oldValues) : [];
$newDisplayRows = is_array($newValues) ? stride_format_audit_values($pdo, $newValues) : [];

$actionBadges = [
    'CREATE' => 'success',
    'UPDATE' => 'info',
    'DELETE' => 'danger',
    'ARCHIVE' => 'warning',
    'RESTORE' => 'primary'
];
$actionCode = strtoupper((string) ($audit['action'] ?? '-'));
$badgeClass = $actionBadges[$actionCode] ?? 'secondary';

$pageTitle = 'Butiran Audit Trail';
$currentPage = 'audit';
$breadcrumbs = [
    ['label' => 'Tetapan', 'url' => '../settings/index.php'],
    ['label' => 'Sejarah Audit', 'url' => 'index.php'],
    ['label' => 'Butiran Log #' . $logId]
];
$pageCSS = ['settings.css'];
$pageJS = [];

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
                    <h1>BUTIRAN AUDIT TRAIL</h1>
                    <p>Maklumat terperinci aktiviti dan perbandingan data sebelum serta selepas perubahan</p>
                </div>
            </header>

            <section class="stride-card stride-panel stride-settings-panel">
                <header class="stride-settings-heading">
                    <div>
                        <h2><i class="bi bi-info-circle"></i> Maklumat Aktiviti</h2>
                        <p>Rekod log #<?= (int) $audit['log_id'] ?></p>
                    </div>
                    <span class="stride-badge stride-badge-<?= stride_escape($badgeClass) ?>"><?= stride_escape($actionCode) ?></span>
                </header>
                <div class="settings-form-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <span class="settings-detail-label">Pengguna</span>
                            <strong class="settings-detail-value"><?= stride_escape($audit['username'] ?? 'Tidak diketahui') ?></strong>
                        </div>
                        <div class="col-md-4">
                            <span class="settings-detail-label">Tarikh &amp; Masa</span>
                            <strong class="settings-detail-value"><?= stride_escape(stride_format_date($audit['created_at'] ?? null, 'd/m/Y H:i:s')) ?></strong>
                        </div>
                        <div class="col-md-4">
                            <span class="settings-detail-label">Alamat IP</span>
                            <strong class="settings-detail-value"><?= stride_escape($audit['ip_address'] ?? '—') ?></strong>
                        </div>
                        <div class="col-md-4">
                            <span class="settings-detail-label">Modul Terlibat</span>
                            <strong class="settings-detail-value"><?= stride_escape(stride_get_audit_module_label($audit['table_name'] ?? null)) ?></strong>
                        </div>
                        <div class="col-md-4">
                            <span class="settings-detail-label">Jadual</span>
                            <strong class="settings-detail-value"><code><?= stride_escape($audit['table_name'] ?? '—') ?></code></strong>
                        </div>
                        <div class="col-md-4">
                            <span class="settings-detail-label">ID Rekod</span>
                            <strong class="settings-detail-value"><?= stride_escape((string) ($audit['record_id'] ?? '—')) ?></strong>
                        </div>
                        <div class="col-md-4">
                            <span class="settings-detail-label">Pegawai Terlibat</span>
                            <strong class="settings-detail-value"><?= stride_escape($audit['affected_staff_name'] ?? '—') ?></strong>
                        </div>
                    </div>
                </div>
            </section>

            <div class="settings-overview-grid audit-diff-grid">
                <section class="stride-card stride-panel stride-settings-panel">
                    <header class="stride-settings-heading">
                        <div>
                            <h2><i class="bi bi-arrow-left-circle"></i> Data Sebelum</h2>
                            <p>Nilai asal sebelum perubahan dilakukan.</p>
                        </div>
                    </header>
                    <?php if ($oldDisplayRows): ?>
                        <dl class="settings-summary-list">
                            <?php foreach ($oldDisplayRows as $item): ?>
                                <div>
                                    <dt><?= stride_escape($item['label']) ?></dt>
                                    <dd><?= stride_escape($item['value']) ?></dd>
                                </div>
                            <?php endforeach; ?>
                        </dl>
                    <?php else: ?>
                        <p class="settings-form-body settings-help-text mb-0">Tiada data sebelum perubahan.</p>
                    <?php endif; ?>
                </section>

                <section class="stride-card stride-panel stride-settings-panel">
                    <header class="stride-settings-heading">
                        <div>
                            <h2><i class="bi bi-arrow-right-circle"></i> Data Selepas</h2>
                            <p>Nilai baharu selepas perubahan disimpan.</p>
                        </div>
                    </header>
                    <?php if ($newDisplayRows): ?>
                        <dl class="settings-summary-list">
                            <?php foreach ($newDisplayRows as $item): ?>
                                <div>
                                    <dt><?= stride_escape($item['label']) ?></dt>
                                    <dd><?= stride_escape($item['value']) ?></dd>
                                </div>
                            <?php endforeach; ?>
                        </dl>
                    <?php else: ?>
                        <p class="settings-form-body settings-help-text mb-0">Tiada data selepas perubahan.</p>
                    <?php endif; ?>
                </section>
            </div>

            <div class="stride-form-actions settings-page-actions">
                <a class="btn btn-stride-outline" href="index.php">
                    <i class="bi bi-arrow-left"></i> Kembali
                </a>
            </div>
        </main>
    </div>
</div>
<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>
