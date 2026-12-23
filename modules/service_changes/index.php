<?php

// ========================================
// SEJARAH PERUBAHAN PERKHIDMATAN PEKERJA
// ========================================

require_once dirname(__DIR__, 2) . '/auth/auth_check.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/config/database.php';
require_once dirname(__DIR__, 2) . '/includes/audit.php';

$pageTitle = 'Perubahan Perkhidmatan';
$currentPage = 'service_changes';
$breadcrumbs = [['label' => 'Perubahan Perkhidmatan']];
$pageCSS = ['service-changes.css'];
$pageJS = ['service-changes.js'];

$search = trim((string) ($_GET['search'] ?? ''));
$selectedType = trim((string) ($_GET['jenis'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 15;
$flash = $_SESSION['service_change_flash'] ?? '';
$flashType = $_SESSION['service_change_flash_type'] ?? 'success';
unset($_SESSION['service_change_flash'], $_SESSION['service_change_flash_type']);

$changeTypes = [];
$staffOptions = [];
$changes = [];
$totalRecords = 0;
$currentYearRecords = 0;
$transferRecords = 0;
$totalPages = 1;
$schemaReady = true;

try {
    $changeTypes = $pdo->query(
        'SELECT change_type_id, change_type_code, change_type_name
         FROM ref_staff_change_types
         WHERE status_aktif = 1
         ORDER BY sort_order, change_type_name'
    )->fetchAll(PDO::FETCH_ASSOC);
    $validTypeIds = array_map('strval', array_column($changeTypes, 'change_type_id'));
    if ($selectedType !== '' && !in_array($selectedType, $validTypeIds, true)) {
        $selectedType = '';
    }

    $staffOptions = $pdo->query(
        'SELECT staff_id, full_name, staff_code, is_active
         FROM staff
         ORDER BY full_name, staff_code'
    )->fetchAll(PDO::FETCH_ASSOC);

    $totalRecords = (int) $pdo->query('SELECT COUNT(*) FROM staff_service_changes')->fetchColumn();
    $currentYearRecords = (int) $pdo->query(
        'SELECT COUNT(*) FROM staff_service_changes
         WHERE YEAR(effective_date) = YEAR(CURRENT_DATE)'
    )->fetchColumn();
    $transferRecords = (int) $pdo->query(
        "SELECT COUNT(*)
         FROM staff_service_changes AS change_record
         INNER JOIN ref_staff_change_types AS change_type
            ON change_type.change_type_id = change_record.change_type_id
         WHERE change_type.change_type_code = 'TRANSFER'"
    )->fetchColumn();
} catch (PDOException $exception) {
    $schemaReady = false;
    error_log('Service changes setup error: ' . $exception->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $schemaReady) {
    $returnQuery = [];
    if ($search !== '') {
        $returnQuery['search'] = $search;
    }
    if ($selectedType !== '') {
        $returnQuery['jenis'] = $selectedType;
    }
    $returnUrl = 'index.php' . ($returnQuery ? '?' . http_build_query($returnQuery) : '');

    if (!stride_verify_csrf($_POST['csrf_token'] ?? null)) {
        $_SESSION['service_change_flash'] = 'Sesi borang tidak sah. Sila muat semula halaman dan cuba lagi.';
        $_SESSION['service_change_flash_type'] = 'error';
        header('Location: ' . $returnUrl);
        exit;
    }

    $action = (string) ($_POST['action'] ?? '');
    try {
        $changeId = filter_var($_POST['change_id'] ?? null, FILTER_VALIDATE_INT);

        if ($action === 'delete') {
            if (!$changeId || $changeId < 1) {
                throw new RuntimeException('Rekod perubahan perkhidmatan tidak sah.');
            }
            $oldStmt = $pdo->prepare(
                'SELECT change_id, staff_id, change_type_id, effective_date, destination, description
                 FROM staff_service_changes
                 WHERE change_id = :change_id
                 LIMIT 1'
            );
            $oldStmt->execute(['change_id' => $changeId]);
            $oldRow = $oldStmt->fetch(PDO::FETCH_ASSOC) ?: null;

            $delete = $pdo->prepare('DELETE FROM staff_service_changes WHERE change_id = :change_id');
            $delete->execute(['change_id' => $changeId]);
            $wasDeleted = $delete->rowCount() > 0;

            if ($wasDeleted && $oldRow) {
                stride_try_audit_log(
                    $pdo,
                    'DELETE',
                    'staff_service_changes',
                    $changeId,
                    $oldRow,
                    null,
                    (int) $oldRow['staff_id']
                );
            }

            $_SESSION['service_change_flash'] = $wasDeleted
                ? 'Rekod perubahan perkhidmatan berjaya dipadam.'
                : 'Rekod perubahan perkhidmatan tidak ditemui.';
            $_SESSION['service_change_flash_type'] = $wasDeleted ? 'success' : 'error';
        } elseif ($action === 'create' || $action === 'update') {
            $staffId = filter_var($_POST['staff_id'] ?? null, FILTER_VALIDATE_INT);
            $changeTypeId = filter_var($_POST['change_type_id'] ?? null, FILTER_VALIDATE_INT);
            $effectiveDate = trim((string) ($_POST['effective_date'] ?? ''));
            $destination = trim((string) ($_POST['destination'] ?? ''));
            $description = trim((string) ($_POST['description'] ?? ''));

            if (!$staffId || $staffId < 1) {
                throw new RuntimeException('Sila pilih pekerja.');
            }
            if (!$changeTypeId || !in_array((string) $changeTypeId, $validTypeIds, true)) {
                throw new RuntimeException('Sila pilih jenis perubahan yang sah.');
            }
            if ($effectiveDate !== '' && !stride_is_valid_date($effectiveDate)) {
                throw new RuntimeException('Sila masukkan tarikh berkuat kuasa yang sah.');
            }
            if (stride_text_length($destination) > 255 || $description === '' || stride_text_length($description) > 5000) {
                throw new RuntimeException('Destinasi tidak boleh melebihi 255 aksara dan catatan mesti diisi (maksimum 5000 aksara).');
            }

            $staffCheck = $pdo->prepare('SELECT COUNT(*) FROM staff WHERE staff_id = :staff_id');
            $staffCheck->execute(['staff_id' => $staffId]);
            if ((int) $staffCheck->fetchColumn() === 0) {
                throw new RuntimeException('Pekerja yang dipilih tidak ditemui.');
            }

            $recordValues = [
                'staff_id' => $staffId,
                'change_type_id' => $changeTypeId,
                'effective_date' => $effectiveDate !== '' ? $effectiveDate : null,
                'destination' => $destination !== '' ? $destination : null,
                'description' => $description
            ];

            if ($action === 'create') {
                $save = $pdo->prepare(
                    'INSERT INTO staff_service_changes
                        (staff_id, change_type_id, effective_date, destination, description)
                     VALUES
                        (:staff_id, :change_type_id, :effective_date, :destination, :description)'
                );
                $save->execute($recordValues);
                $newChangeId = (int) $pdo->lastInsertId();
                stride_try_audit_log($pdo, 'CREATE', 'staff_service_changes', $newChangeId, null, $recordValues, $staffId);
                $_SESSION['service_change_flash'] = 'Rekod perubahan perkhidmatan berjaya ditambah.';
            } else {
                if (!$changeId || $changeId < 1) {
                    throw new RuntimeException('Rekod perubahan perkhidmatan tidak sah.');
                }
                $oldStmt = $pdo->prepare(
                    'SELECT staff_id, change_type_id, effective_date, destination, description
                     FROM staff_service_changes
                     WHERE change_id = :change_id
                     LIMIT 1'
                );
                $oldStmt->execute(['change_id' => $changeId]);
                $oldRow = $oldStmt->fetch(PDO::FETCH_ASSOC) ?: null;

                $save = $pdo->prepare(
                    'UPDATE staff_service_changes
                     SET staff_id = :staff_id,
                         change_type_id = :change_type_id,
                         effective_date = :effective_date,
                         destination = :destination,
                         description = :description
                     WHERE change_id = :change_id'
                );
                $save->execute($recordValues + ['change_id' => $changeId]);
                stride_try_audit_log($pdo, 'UPDATE', 'staff_service_changes', $changeId, $oldRow, $recordValues, $staffId);
                $_SESSION['service_change_flash'] = 'Rekod perubahan perkhidmatan berjaya dikemaskini.';
            }
            $_SESSION['service_change_flash_type'] = 'success';
        } else {
            throw new RuntimeException('Tindakan tidak sah.');
        }
    } catch (RuntimeException $exception) {
        $_SESSION['service_change_flash'] = $exception->getMessage();
        $_SESSION['service_change_flash_type'] = 'error';
    } catch (PDOException $exception) {
        error_log('Service changes save error: ' . $exception->getMessage());
        $_SESSION['service_change_flash'] = 'Rekod tidak dapat disimpan. Sila cuba lagi.';
        $_SESSION['service_change_flash_type'] = 'error';
    }

    header('Location: ' . $returnUrl);
    exit;
}

if ($schemaReady) {
    $where = [];
    $parameters = [];
    if ($search !== '') {
        $where[] = '(staff.full_name LIKE :search_name
                     OR staff.staff_code LIKE :search_code
                     OR change_record.destination LIKE :search_destination
                     OR change_record.description LIKE :search_description)';
        $searchValue = '%' . $search . '%';
        $parameters['search_name'] = $searchValue;
        $parameters['search_code'] = $searchValue;
        $parameters['search_destination'] = $searchValue;
        $parameters['search_description'] = $searchValue;
    }
    if ($selectedType !== '') {
        $where[] = 'change_record.change_type_id = :change_type_id';
        $parameters['change_type_id'] = (int) $selectedType;
    }
    $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

    try {
        $count = $pdo->prepare(
            'SELECT COUNT(*)
             FROM staff_service_changes AS change_record
             INNER JOIN staff ON staff.staff_id = change_record.staff_id
             INNER JOIN ref_staff_change_types AS change_type
                ON change_type.change_type_id = change_record.change_type_id' . $whereSql
        );
        $count->execute($parameters);
        $filteredCount = (int) $count->fetchColumn();
        $totalPages = max(1, (int) ceil($filteredCount / $perPage));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $perPage;

        $list = $pdo->prepare(
            'SELECT change_record.change_id, change_record.staff_id,
                    change_record.change_type_id, change_record.effective_date,
                    change_record.destination, change_record.description,
                    staff.full_name, staff.staff_code,
                    change_type.change_type_code, change_type.change_type_name
             FROM staff_service_changes AS change_record
             INNER JOIN staff ON staff.staff_id = change_record.staff_id
             INNER JOIN ref_staff_change_types AS change_type
                ON change_type.change_type_id = change_record.change_type_id' . $whereSql . '
             ORDER BY change_record.effective_date DESC, change_record.change_id DESC
             LIMIT :limit OFFSET :offset'
        );
        foreach ($parameters as $name => $value) {
            $list->bindValue(':' . $name, $value);
        }
        $list->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $list->bindValue(':offset', $offset, PDO::PARAM_INT);
        $list->execute();
        $changes = $list->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $exception) {
        $schemaReady = false;
        error_log('Service changes list error: ' . $exception->getMessage());
    }
}

$firstRecord = !empty($filteredCount) ? (($page - 1) * $perPage) + 1 : 0;
$lastRecord = min($page * $perPage, $filteredCount ?? 0);
$flashClass = ($flashType === 'error') ? 'stride-alert-danger' : 'stride-alert-success';

// Pemetaan warna badge mengikut kod jenis perubahan
$typeBadgeClasses = [
    'TRANSFER' => 'info',
    'PROMOTION' => 'success',
    'RESIGNATION' => 'warning',
    'TRANSFER_CANCELLED' => 'warning',
    'DISCIPLINARY' => 'danger',
    'DEATH' => 'secondary'
];

// Bina parameter URL asas untuk pautan paginasi tanpa kehilangan penapis
$baseQuery = [];
if ($search !== '') {
    $baseQuery['search'] = $search;
}
if ($selectedType !== '') {
    $baseQuery['jenis'] = $selectedType;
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
                    <h1>PERUBAHAN PERKHIDMATAN</h1>
                    <p>Sejarah pertukaran, kenaikan pangkat dan perubahan status pekerja</p>
                </div>
            </header>

            <?php if ($flash !== ''): ?>
                <div class="stride-alert <?= $flashClass ?>" role="status"><?= stride_escape($flash) ?></div>
            <?php endif; ?>

            <?php if (!$schemaReady): ?>
                <div class="stride-alert stride-alert-warning" role="alert">
                    Jadual sejarah perubahan perkhidmatan belum tersedia. Jalankan migrasi
                    <code>database/migrations/010_create_staff_service_changes.sql</code> pada pangkalan data <code>hr_stride</code>.
                </div>
            <?php else: ?>
                <section class="stride-stat-grid stride-stat-grid-four" aria-label="Ringkasan perubahan perkhidmatan">
                    <article class="stride-stat-card">
                        <span class="stride-stat-icon stride-stat-icon-blue"><i class="bi bi-journal-text"></i></span>
                        <div class="stride-stat-copy"><span>Jumlah Rekod</span><strong><?= number_format($totalRecords) ?></strong></div>
                    </article>
                    <article class="stride-stat-card">
                        <span class="stride-stat-icon stride-stat-icon-green"><i class="bi bi-calendar3"></i></span>
                        <div class="stride-stat-copy"><span>Perubahan Tahun Ini</span><strong><?= number_format($currentYearRecords) ?></strong></div>
                    </article>
                    <article class="stride-stat-card">
                        <span class="stride-stat-icon stride-stat-icon-yellow"><i class="bi bi-arrow-left-right"></i></span>
                        <div class="stride-stat-copy"><span>Pertukaran / Penempatan</span><strong><?= number_format($transferRecords) ?></strong></div>
                    </article>
                    <article class="stride-stat-card">
                        <span class="stride-stat-icon stride-stat-icon-pink"><i class="bi bi-graph-up-arrow"></i></span>
                        <div class="stride-stat-copy"><span>Jenis Perubahan</span><strong><?= number_format(count($changeTypes)) ?></strong></div>
                    </article>
                </section>

                <section class="stride-card stride-panel" aria-label="Senarai perubahan perkhidmatan">
                    <div class="service-changes-toolbar">
                        <form method="get" class="service-changes-filters">
                            <label class="stride-search-box service-changes-search">
                                <span class="visually-hidden">Cari rekod perubahan</span>
                                <i class="bi bi-search" aria-hidden="true"></i>
                                <input type="search" id="serviceChangeRecordSearch" name="search" value="<?= stride_escape($search) ?>" placeholder="Cari nama, destinasi atau catatan...">
                            </label>
                            <select class="form-select stride-form-control service-changes-select" id="serviceChangeTypeFilter" name="jenis" aria-label="Tapis jenis perubahan">
                                <option value="">Semua Jenis Perubahan</option>
                                <?php foreach ($changeTypes as $typeOption): ?>
                                    <option value="<?= (int) $typeOption['change_type_id'] ?>" <?= $selectedType === (string) $typeOption['change_type_id'] ? 'selected' : '' ?>><?= stride_escape($typeOption['change_type_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php if ($search !== '' || $selectedType !== ''): ?>
                                <a class="service-changes-reset" href="index.php">Set semula</a>
                            <?php endif; ?>
                        </form>
                        <button class="btn btn-stride service-changes-add-button" type="button" data-bs-toggle="modal" data-bs-target="#serviceChangeModal" data-new-change>
                            <i class="bi bi-plus-lg"></i> Tambah Rekod
                        </button>
                    </div>

                    <div class="stride-table-container stride-table-wrap-flush">
                        <table class="stride-table stride-table-compact service-changes-table">
                            <thead>
                                <tr>
                                    <th>Bil.</th>
                                    <th>Nama</th>
                                    <th>Jenis Perubahan</th>
                                    <th>Tarikh Berkuat Kuasa</th>
                                    <th>Destinasi</th>
                                    <th>Catatan</th>
                                    <th>Tindakan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($changes): ?>
                                    <?php foreach ($changes as $index => $change): ?>
                                        <?php
                                        $badgeClass = $typeBadgeClasses[$change['change_type_code']] ?? 'secondary';
                                        $formattedDate = $change['effective_date'] ? stride_format_date($change['effective_date']) : '—';
                                        ?>
                                        <tr>
                                            <td><?= $firstRecord + $index ?></td>
                                            <td class="service-changes-name-cell">
                                                <strong><?= stride_escape($change['full_name'] ?: 'Nama belum direkodkan') ?></strong>
                                                <?php if (!empty($change['staff_code'])): ?><small><?= stride_escape($change['staff_code']) ?></small><?php endif; ?>
                                            </td>
                                            <td><span class="stride-badge stride-badge-<?= stride_escape($badgeClass) ?>"><?= stride_escape($change['change_type_name']) ?></span></td>
                                            <td><?= stride_escape($formattedDate) ?></td>
                                            <td><?= stride_escape($change['destination'] ?: '—') ?></td>
                                            <td class="service-changes-note-cell"><?= stride_escape($change['description']) ?></td>
                                            <td>
                                                <div class="stride-table-actions">
                                                    <button class="stride-table-action stride-table-action-edit" type="button"
                                                        data-bs-toggle="modal" data-bs-target="#serviceChangeModal" data-edit-change
                                                        data-id="<?= (int) $change['change_id'] ?>"
                                                        data-staff-id="<?= (int) $change['staff_id'] ?>"
                                                        data-type-id="<?= (int) $change['change_type_id'] ?>"
                                                        data-date="<?= stride_escape($change['effective_date'] ?? '') ?>"
                                                        data-destination="<?= stride_escape($change['destination'] ?? '') ?>"
                                                        data-description="<?= stride_escape($change['description']) ?>"
                                                        aria-label="Sunting rekod <?= stride_escape($change['full_name']) ?>">
                                                        <i class="bi bi-pencil"></i>
                                                    </button>
                                                    <form class="stride-table-delete-form" method="post" data-delete-change>
                                                        <input type="hidden" name="csrf_token" value="<?= stride_escape(stride_csrf_token()) ?>">
                                                        <input type="hidden" name="action" value="delete">
                                                        <input type="hidden" name="change_id" value="<?= (int) $change['change_id'] ?>">
                                                        <button
                                                            class="stride-table-action stride-table-action-delete"
                                                            type="submit"
                                                            data-delete-trigger
                                                            data-name="<?= stride_escape($change['full_name'] ?: 'Nama belum direkodkan') ?>"
                                                            data-type="<?= stride_escape($change['change_type_name']) ?>"
                                                            data-date="<?= stride_escape($formattedDate) ?>"
                                                            aria-label="Padam rekod <?= stride_escape($change['full_name']) ?>">
                                                            <i class="bi bi-trash"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="7" class="stride-empty-cell">Tiada rekod perubahan perkhidmatan ditemui.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <footer class="stride-table-footer">
                        <span>Menunjukkan <?= $firstRecord ?> - <?= $lastRecord ?> daripada <?= number_format($filteredCount ?? 0) ?> rekod</span>
                        <?php if ($totalPages > 1): ?>
                            <nav class="stride-pagination" aria-label="Halaman perubahan perkhidmatan">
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
        </main>
    </div>
</div>

<?php if ($schemaReady): ?>
<div class="modal fade service-changes-modal" id="serviceChangeModal" tabindex="-1" aria-labelledby="serviceChangeModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form method="post" id="serviceChangeForm">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="serviceChangeModalTitle">Tambah Perubahan Perkhidmatan</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= stride_escape(stride_csrf_token()) ?>">
                    <input type="hidden" name="action" id="serviceChangeAction" value="create">
                    <input type="hidden" name="change_id" id="serviceChangeId" value="">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="serviceChangeStaffSearch">Pekerja <span class="text-danger">*</span></label>
                            <div class="service-changes-staff-picker">
                                <input class="form-control stride-form-control service-changes-staff-search" type="search" id="serviceChangeStaffSearch" placeholder="Cari nama atau nombor pekerja" autocomplete="off" role="combobox" aria-autocomplete="list" aria-haspopup="listbox" aria-expanded="false" aria-controls="serviceChangeStaffOptions" required>
                                <input type="hidden" name="staff_id" id="serviceChangeStaff">
                                <ul class="service-changes-staff-options" id="serviceChangeStaffOptions" role="listbox" hidden>
                                    <?php foreach ($staffOptions as $staffOption): ?>
                                        <?php
                                        $staffLabel = ($staffOption['full_name'] ?: 'Nama belum direkodkan')
                                            . ($staffOption['staff_code'] ? ' (' . $staffOption['staff_code'] . ')' : '')
                                            . (!(int) $staffOption['is_active'] ? ' — Tidak Aktif' : '');
                                        ?>
                                        <li id="serviceChangeStaffOption-<?= (int) $staffOption['staff_id'] ?>" role="option" aria-selected="false" data-staff-id="<?= (int) $staffOption['staff_id'] ?>" data-staff-label="<?= stride_escape($staffLabel) ?>"><?= stride_escape($staffLabel) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="serviceChangeType">Jenis Perubahan <span class="text-danger">*</span></label>
                            <select class="form-select stride-form-control" name="change_type_id" id="serviceChangeType" required>
                                <option value="">Pilih jenis perubahan</option>
                                <?php foreach ($changeTypes as $typeOption): ?>
                                    <option value="<?= (int) $typeOption['change_type_id'] ?>"><?= stride_escape($typeOption['change_type_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="serviceChangeDate">Tarikh Berkuat Kuasa</label>
                            <input class="form-control stride-form-control" type="date" name="effective_date" id="serviceChangeDate">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="serviceChangeDestination">Destinasi / Penempatan</label>
                            <input class="form-control stride-form-control" type="text" name="destination" id="serviceChangeDestination" maxlength="255" placeholder="Contoh: Kolej Komuniti">
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="serviceChangeDescription">Catatan asal / butiran <span class="text-danger">*</span></label>
                            <textarea class="form-control stride-form-control" name="description" id="serviceChangeDescription" rows="3" maxlength="5000" required placeholder="Masukkan butiran perubahan seperti dalam rekod sumber."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-stride-outline" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-stride"><i class="bi bi-floppy"></i> Simpan Rekod</button>
                </div>
            </form>
        </div>
    </div>
</div>

<dialog class="stride-notice-dialog stride-notice-confirm" id="serviceChangeDeleteDialog" aria-labelledby="serviceChangeDeleteTitle" aria-describedby="serviceChangeDeleteDescription">
    <form method="dialog" class="stride-notice-close-form">
        <button class="stride-notice-close" type="submit" aria-label="Tutup dialog"><i class="bi bi-x-lg"></i></button>
    </form>
    <span class="stride-notice-icon stride-notice-icon-danger"><i class="bi bi-trash3"></i></span>
    <h2 id="serviceChangeDeleteTitle">Sahkan Padam Rekod</h2>
    <p id="serviceChangeDeleteDescription">Adakah anda pasti ingin memadam rekod perubahan perkhidmatan berikut?</p>
    <dl class="stride-notice-record">
        <div><dt>Nama</dt><dd data-delete-detail="name"></dd></div>
        <div><dt>Jenis Perubahan</dt><dd data-delete-detail="type"></dd></div>
        <div><dt>Tarikh Berkuat Kuasa</dt><dd data-delete-detail="date"></dd></div>
    </dl>
    <div class="stride-notice-actions">
        <button class="btn btn-stride-outline" type="button" data-delete-cancel><i class="bi bi-x-lg"></i> Batal</button>
        <button class="btn btn-stride-danger" id="confirmServiceChangeDelete" type="button"><i class="bi bi-trash3"></i> Padam Rekod</button>
    </div>
</dialog>
<?php endif; ?>

<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>
