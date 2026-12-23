<?php

// ========================================
// MODUL TETAPAN - PENGURUSAN DATA INDUK
// ========================================

require_once dirname(__DIR__, 2) . '/auth/auth_check.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/config/database.php';
require_once dirname(__DIR__, 2) . '/includes/audit.php';

// Hanya Admin dibenarkan mengurus data induk sistem
if ((int) ($_SESSION['role_id'] ?? 0) !== 1) {
    http_response_code(403);
    exit('Akses ditolak. Halaman ini hanya untuk Admin.');
}

$pageTitle = 'Pengurusan Data Induk';
$currentPage = 'settings-master';
$breadcrumbs = [
    ['label' => 'Tetapan', 'url' => 'index.php'],
    ['label' => 'Pengurusan Data Induk']
];
$pageCSS = ['settings.css'];
$pageJS = ['settings.js'];

$masterTables = require __DIR__ . '/includes/master_tables.php';

$selectedTable = (string) ($_GET['table'] ?? 'bahagian');
if (!isset($masterTables[$selectedTable])) {
    $selectedTable = 'bahagian';
}
$activeMeta = $masterTables[$selectedTable];
$search = trim((string) ($_GET['search'] ?? ''));

$flash = $_SESSION['settings_master_flash'] ?? '';
$flashType = $_SESSION['settings_master_flash_type'] ?? 'success';
unset($_SESSION['settings_master_flash'], $_SESSION['settings_master_flash_type']);

$flashClasses = [
    'success' => 'stride-alert-success',
    'error' => 'stride-alert-danger',
    'info' => 'stride-alert-info'
];
$flashClass = $flashClasses[$flashType] ?? $flashClasses['info'];

// ========================================
// 1. PROSES BORANG (TAMBAH / SUNTING / PADAM)
// ========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $redirectQuery = ['table' => $selectedTable];
    if ($search !== '') {
        $redirectQuery['search'] = $search;
    }
    $redirect = 'master_data.php?' . http_build_query($redirectQuery);

    if (!stride_verify_csrf($_POST['csrf_token'] ?? null)) {
        $_SESSION['settings_master_flash'] = 'Sesi borang tidak sah. Sila muat semula halaman dan cuba lagi.';
        $_SESSION['settings_master_flash_type'] = 'error';
        header('Location: ' . $redirect);
        exit;
    }

    $action = (string) ($_POST['action'] ?? '');
    $pkCol = $activeMeta['pk'];
    $nameCol = $activeMeta['name_col'];

    try {
        if ($action === 'delete') {
            $recordId = filter_var($_POST['record_id'] ?? null, FILTER_VALIDATE_INT);
            if (!$recordId || $recordId < 1) {
                throw new RuntimeException('Rekod data induk tidak sah.');
            }

            $oldStmt = $pdo->prepare("SELECT * FROM `$selectedTable` WHERE `$pkCol` = :id LIMIT 1");
            $oldStmt->execute(['id' => $recordId]);
            $oldRow = $oldStmt->fetch(PDO::FETCH_ASSOC) ?: null;

            $delete = $pdo->prepare("DELETE FROM `$selectedTable` WHERE `$pkCol` = :id");
            $delete->execute(['id' => $recordId]);
            $wasDeleted = $delete->rowCount() > 0;

            if ($wasDeleted && $oldRow) {
                stride_try_audit_log($pdo, 'DELETE', $selectedTable, $recordId, $oldRow, null);
            }

            $_SESSION['settings_master_flash'] = $wasDeleted
                ? 'Rekod data induk berjaya dipadam.'
                : 'Rekod data induk tidak ditemui.';
            $_SESSION['settings_master_flash_type'] = $wasDeleted ? 'success' : 'error';
        } elseif ($action === 'create' || $action === 'update') {
            $nameValue = trim((string) ($_POST['name_value'] ?? ''));
            if ($nameValue === '' || stride_text_length($nameValue) > 200) {
                throw new RuntimeException($activeMeta['name_label'] . ' wajib diisi dan tidak melebihi 200 aksara.');
            }

            $fields = [$nameCol => $nameValue];
            foreach ($activeMeta['extra_cols'] as $colName => $colMeta) {
                $rawVal = trim((string) ($_POST['extra_' . $colName] ?? ''));
                if (!empty($colMeta['required']) && $rawVal === '') {
                    throw new RuntimeException($colMeta['label'] . ' wajib diisi.');
                }
                if (($colMeta['type'] ?? 'text') === 'number') {
                    $fields[$colName] = $rawVal !== '' ? (int) $rawVal : 0;
                } else {
                    $maxLen = (int) ($colMeta['maxlength'] ?? 255);
                    if (stride_text_length($rawVal) > $maxLen) {
                        throw new RuntimeException($colMeta['label'] . " tidak boleh melebihi $maxLen aksara.");
                    }
                    $fields[$colName] = $rawVal !== '' ? $rawVal : null;
                }
            }

            if ($activeMeta['has_status']) {
                $fields['status_aktif'] = isset($_POST['status_aktif']) && (string) $_POST['status_aktif'] === '0' ? 0 : 1;
            }

            if ($action === 'create') {
                $colNamesSql = implode(', ', array_map(static function ($c) {
                    return "`$c`";
                }, array_keys($fields)));
                $placeholdersSql = implode(', ', array_map(static function ($c) {
                    return ':' . $c;
                }, array_keys($fields)));

                $insert = $pdo->prepare("INSERT INTO `$selectedTable` ($colNamesSql) VALUES ($placeholdersSql)");
                $insert->execute($fields);
                $newId = (int) $pdo->lastInsertId();

                stride_try_audit_log($pdo, 'CREATE', $selectedTable, $newId, null, $fields);

                $_SESSION['settings_master_flash'] = 'Rekod ' . $activeMeta['label'] . ' berjaya ditambah.';
                $_SESSION['settings_master_flash_type'] = 'success';
            } else {
                $recordId = filter_var($_POST['record_id'] ?? null, FILTER_VALIDATE_INT);
                if (!$recordId || $recordId < 1) {
                    throw new RuntimeException('Rekod data induk tidak sah.');
                }

                $oldStmt = $pdo->prepare("SELECT * FROM `$selectedTable` WHERE `$pkCol` = :id LIMIT 1");
                $oldStmt->execute(['id' => $recordId]);
                $oldRow = $oldStmt->fetch(PDO::FETCH_ASSOC) ?: null;

                $setSql = implode(', ', array_map(static function ($c) {
                    return "`$c` = :$c";
                }, array_keys($fields)));
                $newAuditFields = $fields;
                $fields['record_id'] = $recordId;

                $update = $pdo->prepare("UPDATE `$selectedTable` SET $setSql WHERE `$pkCol` = :record_id");
                $update->execute($fields);

                stride_try_audit_log($pdo, 'UPDATE', $selectedTable, $recordId, $oldRow, $newAuditFields);

                $_SESSION['settings_master_flash'] = 'Rekod ' . $activeMeta['label'] . ' berjaya dikemaskini.';
                $_SESSION['settings_master_flash_type'] = 'success';
            }
        } else {
            throw new RuntimeException('Tindakan tidak sah.');
        }
    } catch (RuntimeException $exception) {
        $_SESSION['settings_master_flash'] = $exception->getMessage();
        $_SESSION['settings_master_flash_type'] = 'error';
    } catch (PDOException $exception) {
        error_log('Master data error: ' . $exception->getMessage());
        if ($exception->getCode() === '23000') {
            $_SESSION['settings_master_flash'] = $action === 'delete'
                ? 'Rekod ini sedang digunakan oleh modul lain dan tidak boleh dipadam.'
                : 'Nilai rekod ini sudah wujud dalam pangkalan data.';
        } else {
            $_SESSION['settings_master_flash'] = 'Operasi data induk gagal. Sila cuba lagi.';
        }
        $_SESSION['settings_master_flash_type'] = 'error';
    }

    header('Location: ' . $redirect);
    exit;
}

// ========================================
// 2. AMBIL DATA JADUAL YANG DIPILIH
// ========================================
$schemaReady = true;
$rows = [];
$totalInTable = 0;
$activeCount = 0;
$inactiveCount = 0;

$pkCol = $activeMeta['pk'];
$nameCol = $activeMeta['name_col'];

try {
    $totalInTable = (int) $pdo->query("SELECT COUNT(*) FROM `$selectedTable`")->fetchColumn();
    if ($activeMeta['has_status']) {
        $activeCount = (int) $pdo->query("SELECT COUNT(*) FROM `$selectedTable` WHERE status_aktif = 1")->fetchColumn();
        $inactiveCount = max(0, $totalInTable - $activeCount);
    } else {
        $activeCount = $totalInTable;
    }

    $selectCols = ["`$pkCol` AS record_id", "`$nameCol` AS name_value"];
    foreach (array_keys($activeMeta['extra_cols']) as $extraCol) {
        $selectCols[] = "`$extraCol`";
    }
    if ($activeMeta['has_status']) {
        $selectCols[] = '`status_aktif`';
    }

    $whereSql = '';
    $params = [];
    if ($search !== '') {
        $searchConds = ["`$nameCol` LIKE :search_name"];
        $params['search_name'] = '%' . $search . '%';
        foreach (array_keys($activeMeta['extra_cols']) as $extraCol) {
            $searchConds[] = "`$extraCol` LIKE :search_$extraCol";
            $params['search_' . $extraCol] = '%' . $search . '%';
        }
        $whereSql = ' WHERE (' . implode(' OR ', $searchConds) . ')';
    }

    $orderCol = isset($activeMeta['extra_cols']['sort_order']) ? '`sort_order` ASC, `' . $nameCol . '` ASC' : "`$nameCol` ASC";
    $stmt = $pdo->prepare('SELECT ' . implode(', ', $selectCols) . " FROM `$selectedTable`$whereSql ORDER BY $orderCol");
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $exception) {
    $schemaReady = false;
    error_log('Master data load error: ' . $exception->getMessage());
}

// Susun pilihan jadual mengikut kumpulan untuk dropdown
$tableGroups = [];
foreach ($masterTables as $tableKey => $meta) {
    $tableGroups[$meta['group']][$tableKey] = $meta['label'];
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
                    <h1>PENGURUSAN DATA INDUK</h1>
                    <p>Urus senarai rujukan utama sistem untuk kegunaan semua modul HR STRIDE</p>
                </div>
            </header>

            <?php require __DIR__ . '/includes/tabs.php'; ?>

            <?php if ($flash !== ''): ?>
                <div class="stride-alert <?= $flashClass ?>" role="status"><?= stride_escape($flash) ?></div>
            <?php endif; ?>

            <section class="stride-stat-grid stride-stat-grid-four" aria-label="Ringkasan data induk">
                <article class="stride-stat-card">
                    <span class="stride-stat-icon stride-stat-icon-blue"><i class="bi bi-database"></i></span>
                    <div class="stride-stat-copy"><span>Kategori Data</span><strong><?= number_format(count($masterTables)) ?></strong></div>
                </article>
                <article class="stride-stat-card">
                    <span class="stride-stat-icon stride-stat-icon-yellow"><i class="bi bi-list-ul"></i></span>
                    <div class="stride-stat-copy"><span>Rekod <?= stride_escape($activeMeta['label']) ?></span><strong><?= number_format($totalInTable) ?></strong></div>
                </article>
                <article class="stride-stat-card">
                    <span class="stride-stat-icon stride-stat-icon-green"><i class="bi bi-check2-circle"></i></span>
                    <div class="stride-stat-copy"><span>Rekod Aktif</span><strong><?= number_format($activeCount) ?></strong></div>
                </article>
                <article class="stride-stat-card">
                    <span class="stride-stat-icon stride-stat-icon-pink"><i class="bi bi-slash-circle"></i></span>
                    <div class="stride-stat-copy"><span>Tidak Aktif</span><strong><?= number_format($inactiveCount) ?></strong></div>
                </article>
            </section>

            <section class="stride-card stride-panel" aria-label="Senarai data induk">
                <div class="settings-master-pills" aria-label="Kategori pantas data induk">
                    <?php foreach ($masterTables as $tableKey => $meta): ?>
                        <a class="settings-master-pill <?= $selectedTable === $tableKey ? 'is-active' : '' ?>" href="master_data.php?table=<?= stride_escape(rawurlencode($tableKey)) ?>">
                            <?= stride_escape($meta['label']) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
                <div class="settings-toolbar">
                    <form method="get" class="settings-filters">
                        <select class="form-select stride-form-control settings-select" name="table" aria-label="Pilih jadual data induk">
                            <?php foreach ($tableGroups as $groupName => $items): ?>
                                <optgroup label="<?= stride_escape($groupName) ?>">
                                    <?php foreach ($items as $tableKey => $tableLabel): ?>
                                        <option value="<?= stride_escape($tableKey) ?>" <?= $selectedTable === $tableKey ? 'selected' : '' ?>><?= stride_escape($tableLabel) ?></option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endforeach; ?>
                        </select>

                        <label class="stride-search-box settings-search">
                            <span class="visually-hidden">Cari rekod</span>
                            <i class="bi bi-search" aria-hidden="true"></i>
                            <input type="search" name="search" value="<?= stride_escape($search) ?>" placeholder="Cari dalam <?= stride_escape($activeMeta['label']) ?>...">
                        </label>

                        <?php if ($search !== ''): ?>
                            <a class="settings-reset" href="master_data.php?table=<?= stride_escape(rawurlencode($selectedTable)) ?>">Set semula</a>
                        <?php endif; ?>
                    </form>
                    <?php if ($schemaReady): ?>
                        <button class="btn btn-stride settings-add-button" type="button" data-bs-toggle="modal" data-bs-target="#masterDataModal" data-new-master>
                            <i class="bi bi-plus-lg"></i> Tambah <?= stride_escape($activeMeta['label']) ?>
                        </button>
                    <?php endif; ?>
                </div>

                <?php if (!$schemaReady): ?>
                    <div class="stride-alert stride-alert-warning m-3" role="alert">
                        Jadual <code><?= stride_escape($selectedTable) ?></code> belum tersedia dalam pangkalan data.
                    </div>
                <?php else: ?>
                    <div class="stride-table-container stride-table-wrap-flush">
                        <table class="stride-table stride-table-compact settings-master-table">
                            <thead>
                                <tr>
                                    <th>Bil.</th>
                                    <th><?= stride_escape($activeMeta['name_label']) ?></th>
                                    <?php foreach ($activeMeta['extra_cols'] as $colMeta): ?>
                                        <th><?= stride_escape($colMeta['label']) ?></th>
                                    <?php endforeach; ?>
                                    <?php if ($activeMeta['has_status']): ?>
                                        <th>Status</th>
                                    <?php endif; ?>
                                    <th>Tindakan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($rows): ?>
                                    <?php foreach ($rows as $index => $row): ?>
                                        <?php
                                        $extraData = [];
                                        foreach (array_keys($activeMeta['extra_cols']) as $colKey) {
                                            $extraData[$colKey] = (string) ($row[$colKey] ?? '');
                                        }
                                        $statusVal = $activeMeta['has_status'] ? (int) ($row['status_aktif'] ?? 1) : 1;
                                        ?>
                                        <tr>
                                            <td><?= $index + 1 ?></td>
                                            <td><strong><?= stride_escape($row['name_value']) ?></strong></td>
                                            <?php foreach (array_keys($activeMeta['extra_cols']) as $colKey): ?>
                                                <td><?= stride_escape($row[$colKey] !== null && $row[$colKey] !== '' ? (string) $row[$colKey] : '—') ?></td>
                                            <?php endforeach; ?>
                                            <?php if ($activeMeta['has_status']): ?>
                                                <td>
                                                    <span class="stride-badge stride-badge-<?= $statusVal === 1 ? 'success' : 'secondary' ?>">
                                                        <?= $statusVal === 1 ? 'Aktif' : 'Tidak Aktif' ?>
                                                    </span>
                                                </td>
                                            <?php endif; ?>
                                            <td>
                                                <div class="stride-table-actions">
                                                    <button
                                                        class="stride-table-action stride-table-action-edit"
                                                        type="button"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#masterDataModal"
                                                        data-edit-master
                                                        data-record-id="<?= (int) $row['record_id'] ?>"
                                                        data-name-value="<?= stride_escape($row['name_value']) ?>"
                                                        data-status="<?= $statusVal ?>"
                                                        data-extra="<?= stride_escape(json_encode($extraData)) ?>"
                                                        aria-label="Sunting <?= stride_escape($row['name_value']) ?>"
                                                    >
                                                        <i class="bi bi-pencil"></i>
                                                    </button>
                                                    <form class="stride-table-delete-form" method="post" action="?table=<?= stride_escape(rawurlencode($selectedTable)) ?><?= $search !== '' ? '&search=' . stride_escape(rawurlencode($search)) : '' ?>">
                                                        <input type="hidden" name="csrf_token" value="<?= stride_escape(stride_csrf_token()) ?>">
                                                        <input type="hidden" name="action" value="delete">
                                                        <input type="hidden" name="record_id" value="<?= (int) $row['record_id'] ?>">
                                                        <button
                                                            class="stride-table-action stride-table-action-delete"
                                                            type="submit"
                                                            data-delete-trigger
                                                            data-primary="<?= stride_escape($row['name_value']) ?>"
                                                            data-secondary="<?= stride_escape($activeMeta['label']) ?>"
                                                            aria-label="Padam <?= stride_escape($row['name_value']) ?>"
                                                        >
                                                            <i class="bi bi-trash"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="<?= 3 + count($activeMeta['extra_cols']) + ($activeMeta['has_status'] ? 1 : 0) ?>" class="stride-empty-cell">
                                            Tiada rekod <?= stride_escape(strtolower($activeMeta['label'])) ?> ditemui.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <footer class="stride-table-footer">
                        <span>Menunjukkan <?= number_format(count($rows)) ?> daripada <?= number_format($totalInTable) ?> rekod</span>
                    </footer>
                <?php endif; ?>
            </section>

            <div class="stride-form-actions settings-page-actions">
                <a class="btn btn-stride-outline" href="index.php">
                    <i class="bi bi-arrow-left"></i> Kembali
                </a>
            </div>
        </main>
    </div>
</div>

<?php if ($schemaReady): ?>
<div class="modal fade settings-modal" id="masterDataModal" tabindex="-1" aria-labelledby="masterDataModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="post" id="masterDataForm" action="?table=<?= stride_escape(rawurlencode($selectedTable)) ?><?= $search !== '' ? '&search=' . stride_escape(rawurlencode($search)) : '' ?>">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="masterDataModalTitle" data-label="<?= stride_escape($activeMeta['label']) ?>">Tambah <?= stride_escape($activeMeta['label']) ?></h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= stride_escape(stride_csrf_token()) ?>">
                    <input type="hidden" name="action" id="masterAction" value="create">
                    <input type="hidden" name="record_id" id="masterRecordId" value="">

                    <div class="mb-3">
                        <label class="form-label" for="masterNameValue"><?= stride_escape($activeMeta['name_label']) ?> <span class="text-danger">*</span></label>
                        <input class="form-control stride-form-control" type="text" name="name_value" id="masterNameValue" maxlength="200" required>
                    </div>

                    <?php foreach ($activeMeta['extra_cols'] as $colKey => $colMeta): ?>
                        <div class="mb-3">
                            <label class="form-label" for="masterExtra_<?= stride_escape($colKey) ?>">
                                <?= stride_escape($colMeta['label']) ?>
                                <?php if (!empty($colMeta['required'])): ?><span class="text-danger">*</span><?php endif; ?>
                            </label>
                            <input
                                class="form-control stride-form-control"
                                type="<?= stride_escape($colMeta['type'] ?? 'text') ?>"
                                name="extra_<?= stride_escape($colKey) ?>"
                                id="masterExtra_<?= stride_escape($colKey) ?>"
                                data-extra-field="<?= stride_escape($colKey) ?>"
                                <?= !empty($colMeta['maxlength']) ? 'maxlength="' . (int) $colMeta['maxlength'] . '"' : '' ?>
                                <?= !empty($colMeta['required']) ? 'required' : '' ?>
                            >
                        </div>
                    <?php endforeach; ?>

                    <?php if ($activeMeta['has_status']): ?>
                        <div>
                            <label class="form-label" for="masterStatusAktif">Status</label>
                            <select class="form-select stride-form-control" name="status_aktif" id="masterStatusAktif">
                                <option value="1">Aktif</option>
                                <option value="0">Tidak Aktif</option>
                            </select>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-stride-outline" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-stride"><i class="bi bi-floppy"></i> Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<dialog class="stride-notice-dialog stride-notice-confirm" id="settingsDeleteDialog" aria-labelledby="settingsDeleteTitle" aria-describedby="settingsDeleteDescription">
    <form method="dialog" class="stride-notice-close-form">
        <button class="stride-notice-close" type="submit" aria-label="Tutup dialog"><i class="bi bi-x-lg"></i></button>
    </form>
    <span class="stride-notice-icon stride-notice-icon-danger"><i class="bi bi-trash3"></i></span>
    <h2 id="settingsDeleteTitle">Sahkan Padam Rekod</h2>
    <p id="settingsDeleteDescription">Adakah anda pasti ingin memadam rekod data induk ini?</p>
    <dl class="stride-notice-record">
        <div><dt>Nilai</dt><dd data-delete-detail="primary"></dd></div>
        <div><dt>Kategori</dt><dd data-delete-detail="secondary"></dd></div>
    </dl>
    <div class="stride-notice-actions">
        <button class="btn btn-stride-outline" type="button" data-delete-cancel><i class="bi bi-x-lg"></i> Batal</button>
        <button class="btn btn-stride-danger" id="confirmSettingsDelete" type="button"><i class="bi bi-trash3"></i> Padam</button>
    </div>
</dialog>
<?php endif; ?>

<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>
