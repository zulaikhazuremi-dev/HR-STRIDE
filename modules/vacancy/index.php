<?php

// ========================================
// MODUL KEKOSONGAN JAWATAN
// ========================================

session_start();

require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/config/database.php';
require_once dirname(__DIR__, 2) . '/includes/audit.php';

// Tetapan halaman
$pageTitle = 'Kekosongan Jawatan';
$currentPage = 'vacancy';
$breadcrumbs = [['label' => 'Kekosongan Jawatan']];
$pageCSS = ['vacancy.css'];
$pageJS = ['vacancy.js'];

$search = trim((string) ($_GET['search'] ?? ''));
$locationFilter = trim((string) ($_GET['location'] ?? ''));
if ($locationFilter !== 'unassigned' && $locationFilter !== '' && !ctype_digit($locationFilter)) {
    $locationFilter = '';
}
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;

// Pilihan tindakan yang dibenarkan dalam borang
$allowedActions = [
    'Permohonan Baharu',
    'Penambahan Perjawatan',
    'Pengisian Kekosongan',
    'Pindaan Maklumat'
];

// Ambil mesej notifikasi sementara (flash message) dari sesi
$flash = $_SESSION['vacancy_flash'] ?? '';
$flashType = $_SESSION['vacancy_flash_type'] ?? 'info';
unset($_SESSION['vacancy_flash'], $_SESSION['vacancy_flash_type']);

$locationOptions = $pdo->query(
    'SELECT lokasi_penempatan_id, nama_lokasi
     FROM lokasi_penempatan
     WHERE status_aktif = 1
     ORDER BY nama_lokasi'
)->fetchAll(PDO::FETCH_ASSOC);
$availableLocationIds = array_map('strval', array_column($locationOptions, 'lokasi_penempatan_id'));
if ($locationFilter !== '' && $locationFilter !== 'unassigned'
    && !in_array($locationFilter, $availableLocationIds, true)) {
    $locationFilter = '';
}

$flashClasses = [
    'success' => 'stride-alert-success',
    'error' => 'stride-alert-danger',
    'info' => 'stride-alert-info'
];
$flashClass = $flashClasses[$flashType] ?? $flashClasses['info'];

// ========================================
// 1. PROSES BORANG (TAMBAH / KEMASKINI / PADAM)
// ========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $redirectParameters = [];
    if ($search !== '') {
        $redirectParameters['search'] = $search;
    }
    if ($locationFilter !== '') {
        $redirectParameters['location'] = $locationFilter;
    }
    $redirect = 'index.php' . ($redirectParameters ? '?' . http_build_query($redirectParameters) : '');

    // Sahkan token CSRF terlebih dahulu
    if (!stride_verify_csrf($_POST['csrf_token'] ?? null)) {
        $_SESSION['vacancy_flash'] = 'Sesi borang tidak sah. Sila muat semula halaman dan cuba lagi.';
        $_SESSION['vacancy_flash_type'] = 'error';
        header('Location: ' . $redirect);
        exit;
    }

    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'delete') {
            $id = filter_var($_POST['establishment_id'] ?? null, FILTER_VALIDATE_INT);
            if (!$id || $id < 1) {
                throw new RuntimeException('Rekod perjawatan tidak sah.');
            }

            // Dapatkan butiran rekod sebelum dipadam untuk tujuan sejarah audit
            $findOld = $pdo->prepare(
                'SELECT pe.establishment_id, pe.position_id, p.position_name, pe.lokasi_penempatan_id,
                        pe.approved_count, pe.filled_count, pe.tindakan, pe.catatan
                 FROM position_establishments pe
                 LEFT JOIN positions p ON p.position_id = pe.position_id
                 WHERE pe.establishment_id = :id
                 LIMIT 1'
            );
            $findOld->execute(['id' => $id]);
            $oldRow = $findOld->fetch(PDO::FETCH_ASSOC) ?: null;
            $positionId = $oldRow['position_id'] ?? false;

            $statement = $pdo->prepare(
                'DELETE FROM position_establishments
                 WHERE establishment_id = :id'
            );
            $statement->execute(['id' => $id]);
            $wasDeleted = $statement->rowCount() > 0;

            // Padam rekod induk dalam `positions` jika tiada lagi rekod perjawatan menggunakannya
            if ($wasDeleted && $positionId) {
                $remainingRows = $pdo->prepare(
                    'SELECT COUNT(*)
                     FROM position_establishments
                     WHERE position_id = :position_id'
                );
                $remainingRows->execute(['position_id' => $positionId]);

                if ((int) $remainingRows->fetchColumn() === 0) {
                    $removePosition = $pdo->prepare(
                        'DELETE FROM positions
                         WHERE position_id = :position_id'
                    );
                    $removePosition->execute(['position_id' => $positionId]);
                }
            }

            if ($wasDeleted && $oldRow) {
                stride_try_audit_log($pdo, 'DELETE', 'position_establishments', $id, $oldRow, null);
            }

            $_SESSION['vacancy_flash'] = $wasDeleted
                ? 'Rekod perjawatan berjaya dipadam.'
                : 'Rekod perjawatan tidak ditemui.';
            $_SESSION['vacancy_flash_type'] = $wasDeleted ? 'success' : 'error';
        } elseif ($action === 'create' || $action === 'update') {
            // Ambil dan sahkan input borang
            $name = trim((string) ($_POST['nama_jawatan'] ?? ''));
            $total = filter_var($_POST['jumlah_perjawatan'] ?? null, FILTER_VALIDATE_INT);
            $filled = filter_var($_POST['jumlah_isi'] ?? null, FILTER_VALIDATE_INT);
            $actionType = trim((string) ($_POST['tindakan'] ?? ''));
            $note = trim((string) ($_POST['catatan'] ?? ''));
            $locationValue = trim((string) ($_POST['lokasi_penempatan_id'] ?? ''));
            $invalidLocation = !ctype_digit($locationValue)
                || !in_array($locationValue, $availableLocationIds, true);
            $locationId = $invalidLocation ? null : (int) $locationValue;

            $nameLength = stride_text_length($name);
            $noteLength = stride_text_length($note);

            $invalidName = ($name === '' || $nameLength > 150);
            $invalidNumbers = ($total === false || $filled === false || $total < 0 || $filled < 0 || $filled > $total);
            $invalidAction = !in_array($actionType, $allowedActions, true);
            $invalidNote = ($noteLength > 2000);
            if ($invalidName || $invalidNumbers || $invalidAction || $invalidNote || $invalidLocation) {
                throw new RuntimeException(
                    'Pastikan semua maklumat sah, jumlah isi tidak melebihi perjawatan, ' .
                    'nama dan catatan tidak melebihi had, serta pilih lokasi penempatan yang tersedia.'
                );
            }

            if ($action === 'create') {
                // Simpan ke dua jadual (`positions` dan `position_establishments`) secara transaksi
                $pdo->beginTransaction();

                $statement = $pdo->prepare(
                    'INSERT INTO positions (position_name, sspa_position__name)
                     VALUES (:name, :sspa_name)'
                );
                $statement->execute([
                    'name' => $name,
                    'sspa_name' => $name
                ]);
                $positionId = (int) $pdo->lastInsertId();

                $statement = $pdo->prepare(
                    'INSERT INTO position_establishments
                        (position_id, lokasi_penempatan_id, approved_count, filled_count, tindakan, catatan)
                     VALUES (:position_id, :location_id, :total, :filled, :action, :note)'
                );
                $statement->execute([
                    'position_id' => $positionId,
                    'location_id' => $locationId,
                    'total' => $total,
                    'filled' => $filled,
                    'action' => $actionType,
                    'note' => $note
                ]);
                $newEstId = (int) $pdo->lastInsertId();

                stride_try_audit_log($pdo, 'CREATE', 'position_establishments', $newEstId, null, [
                    'position_name' => $name,
                    'lokasi_penempatan_id' => $locationId,
                    'approved_count' => $total,
                    'filled_count' => $filled,
                    'tindakan' => $actionType,
                    'catatan' => $note
                ]);

                $pdo->commit();
                $_SESSION['vacancy_flash'] = 'Jawatan berjaya ditambah.';
                $_SESSION['vacancy_flash_type'] = 'success';
            } else {
                $id = filter_var($_POST['establishment_id'] ?? null, FILTER_VALIDATE_INT);
                if (!$id || $id < 1) {
                    throw new RuntimeException('Rekod perjawatan tidak sah.');
                }

                $findPosition = $pdo->prepare(
                    'SELECT pe.position_id, p.position_name, pe.lokasi_penempatan_id,
                            pe.approved_count, pe.filled_count, pe.tindakan, pe.catatan
                     FROM position_establishments pe
                     LEFT JOIN positions p ON p.position_id = pe.position_id
                     WHERE pe.establishment_id = :id
                     LIMIT 1'
                );
                $findPosition->execute(['id' => $id]);
                $oldRow = $findPosition->fetch(PDO::FETCH_ASSOC) ?: null;
                $positionId = $oldRow['position_id'] ?? false;
                if (!$positionId) {
                    throw new RuntimeException('Rekod perjawatan tidak ditemui.');
                }

                // Kemaskini nama jawatan dan maklumat perjawatan secara transaksi
                $pdo->beginTransaction();

                $updatePosition = $pdo->prepare(
                    'UPDATE positions
                     SET position_name = :name,
                         sspa_position__name = :sspa_name
                     WHERE position_id = :position_id'
                );
                $updatePosition->execute([
                    'name' => $name,
                    'sspa_name' => $name,
                    'position_id' => $positionId
                ]);

                $statement = $pdo->prepare(
                    'UPDATE position_establishments
                     SET lokasi_penempatan_id = :location_id,
                         approved_count = :total,
                         filled_count = :filled,
                         tindakan = :action,
                         catatan = :note
                     WHERE establishment_id = :id'
                );
                $statement->execute([
                    'location_id' => $locationId,
                    'total' => $total,
                    'filled' => $filled,
                    'action' => $actionType,
                    'note' => $note,
                    'id' => $id
                ]);

                stride_try_audit_log($pdo, 'UPDATE', 'position_establishments', $id, $oldRow, [
                    'position_name' => $name,
                    'lokasi_penempatan_id' => $locationId,
                    'approved_count' => $total,
                    'filled_count' => $filled,
                    'tindakan' => $actionType,
                    'catatan' => $note
                ]);

                $pdo->commit();
                $_SESSION['vacancy_flash'] = 'Rekod jawatan berjaya dikemaskini.';
                $_SESSION['vacancy_flash_type'] = 'success';
            }
        } else {
            throw new RuntimeException('Tindakan tidak sah.');
        }
    } catch (PDOException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Vacancy save error: ' . $exception->getMessage());
        $_SESSION['vacancy_flash'] = $exception->getCode() === '23000'
            ? 'Nama jawatan ini sudah wujud.'
            : 'Rekod tidak dapat disimpan. Pastikan migrasi jadual perjawatan telah dijalankan.';
        $_SESSION['vacancy_flash_type'] = 'error';
    } catch (RuntimeException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $_SESSION['vacancy_flash'] = $exception->getMessage();
        $_SESSION['vacancy_flash_type'] = 'error';
    }

    header('Location: ' . $redirect);
    exit;
}

// ========================================
// 2. AMBIL RINGKASAN & SENARAI JAWATAN
// ========================================
$positions = [];
$perjawatanTotal = 0;
$filledTotal = 0;
$vacantTotal = 0;
$filteredCount = 0;
$totalPages = 1;
$tableReady = true;
$locationWhere = '';
$locationParameters = [];
if ($locationFilter === 'unassigned') {
    $locationWhere = ' AND establishment.lokasi_penempatan_id IS NULL';
} elseif ($locationFilter !== '') {
    $locationWhere = ' AND establishment.lokasi_penempatan_id = :location_id';
    $locationParameters['location_id'] = (int) $locationFilter;
}

try {
    // Kira jumlah keseluruhan untuk kad ringkasan
    $summaryStatement = $pdo->prepare(
        'SELECT COALESCE(SUM(establishment.approved_count), 0) AS total_positions,
                COALESCE(SUM(establishment.filled_count), 0) AS total_filled
         FROM position_establishments AS establishment
         INNER JOIN positions AS position
            ON position.position_id = establishment.position_id
         WHERE position.status_aktif = 1
           AND establishment.status = \'Aktif\'' . $locationWhere
    );
    $summaryStatement->execute($locationParameters);
    $summary = $summaryStatement->fetch();

    $perjawatanTotal = (int) $summary['total_positions'];
    $filledTotal = (int) $summary['total_filled'];
    $vacantTotal = max(0, $perjawatanTotal - $filledTotal);

    // Kira jumlah rekod untuk paginasi
    $countQuery =
        'SELECT COUNT(*)
         FROM position_establishments AS establishment
         INNER JOIN positions AS position
            ON position.position_id = establishment.position_id
         WHERE position.status_aktif = 1
           AND establishment.status = \'Aktif\'' . $locationWhere;

    if ($search !== '') {
        $countQuery .= ' AND position.position_name LIKE :search';
    }

    $countStatement = $pdo->prepare($countQuery);
    $countParameters = $locationParameters;
    if ($search !== '') {
        $countParameters['search'] = '%' . $search . '%';
    }
    $countStatement->execute($countParameters);
    $filteredCount = (int) $countStatement->fetchColumn();

    $totalPages = max(1, (int) ceil($filteredCount / $perPage));
    $page = min($page, $totalPages);

    // Ambil senarai jawatan mengikut carian dan halaman semasa
    $listQuery =
        'SELECT establishment.establishment_id,
                position.position_name AS nama_jawatan,
                location.nama_lokasi,
                establishment.lokasi_penempatan_id,
                establishment.approved_count AS jumlah_perjawatan,
                establishment.filled_count AS jumlah_isi,
                establishment.tindakan,
                establishment.catatan
         FROM position_establishments AS establishment
         INNER JOIN positions AS position
            ON position.position_id = establishment.position_id
         LEFT JOIN lokasi_penempatan AS location
            ON location.lokasi_penempatan_id = establishment.lokasi_penempatan_id
         WHERE position.status_aktif = 1
           AND establishment.status = \'Aktif\'' . $locationWhere;

    if ($search !== '') {
        $listQuery .= ' AND position.position_name LIKE :search';
    }

    $listQuery .= ' ORDER BY position.position_name LIMIT :limit OFFSET :offset';
    $listStatement = $pdo->prepare($listQuery);

    if ($search !== '') {
        $listStatement->bindValue(':search', '%' . $search . '%');
    }
    if ($locationFilter !== '' && $locationFilter !== 'unassigned') {
        $listStatement->bindValue(':location_id', (int) $locationFilter, PDO::PARAM_INT);
    }
    $listStatement->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $listStatement->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
    $listStatement->execute();
    $positions = $listStatement->fetchAll();
} catch (PDOException $exception) {
    $tableReady = false;
    error_log('Vacancy module error: ' . $exception->getMessage());
}

$firstRecord = $filteredCount > 0 ? (($page - 1) * $perPage) + 1 : 0;
$lastRecord = min($page * $perPage, $filteredCount);

require_once dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="app-container vacancy-page">
    <?php require dirname(__DIR__, 2) . '/includes/sidebar.php'; ?>

    <div class="main-area">
        <?php require dirname(__DIR__, 2) . '/includes/navbar.php'; ?>

        <main class="page-content stride-module-content">
            <?php require dirname(__DIR__, 2) . '/includes/breadcrumbs.php'; ?>

            <header class="page-header stride-module-heading">
                <div>
                    <h1>KEKOSONGAN JAWATAN</h1>
                    <p>Status Perjawatan</p>
                </div>
            </header>

            <?php if ($flash !== ''): ?>
                <div class="stride-alert <?= $flashClass ?>" role="status">
                    <?= stride_escape($flash) ?>
                </div>
            <?php endif; ?>

            <?php if (!$tableReady): ?>
                <div class="stride-alert stride-alert-warning" role="alert">
                    Jadual kekosongan jawatan belum tersedia. Jalankan migrasi
                    <code>database/migrations/004_add_retirement_and_position_tables.sql</code>
                    pada pangkalan data <code>hr_stride</code>.
                </div>
            <?php endif; ?>

            <section class="stride-stat-grid stride-stat-grid-four" aria-label="Ringkasan perjawatan">
                <article class="stride-stat-card">
                    <span class="stride-stat-icon stride-stat-icon-blue"><i class="bi bi-people"></i></span>
                    <div class="stride-stat-copy">
                        <span>Perjawatan</span>
                        <strong><?= number_format($perjawatanTotal) ?></strong>
                    </div>
                </article>
                <article class="stride-stat-card">
                    <span class="stride-stat-icon stride-stat-icon-green"><i class="bi bi-graph-up-arrow"></i></span>
                    <div class="stride-stat-copy">
                        <span>Isi</span>
                        <strong><?= number_format($filledTotal) ?></strong>
                    </div>
                </article>
                <article class="stride-stat-card">
                    <span class="stride-stat-icon stride-stat-icon-pink"><i class="bi bi-person-dash"></i></span>
                    <div class="stride-stat-copy">
                        <span>Kosong</span>
                        <strong><?= number_format($vacantTotal) ?></strong>
                    </div>
                </article>
                <article class="stride-stat-card">
                    <span class="stride-stat-icon stride-stat-icon-yellow"><i class="bi bi-calendar3"></i></span>
                    <div class="stride-stat-copy">
                        <span>Kadar Pengisian</span>
                        <strong><?= $perjawatanTotal > 0 ? number_format(($filledTotal / $perjawatanTotal) * 100, 1) : '0.0' ?>%</strong>
                    </div>
                </article>
            </section>

            <section class="stride-card stride-panel vacancy-panel" aria-label="Senarai jawatan">
                <div class="vacancy-toolbar">
                    <form method="get" class="vacancy-filters">
                        <label class="stride-search-box vacancy-search">
                            <span class="visually-hidden">Cari jawatan</span>
                            <i class="bi bi-search" aria-hidden="true"></i>
                            <input
                                id="vacancySearch"
                                type="search"
                                name="search"
                                value="<?= stride_escape($search) ?>"
                                placeholder="Cari jawatan..."
                            >
                        </label>
                        <label class="visually-hidden" for="vacancyLocationFilter">Tapis mengikut lokasi</label>
                        <select class="form-select stride-form-control vacancy-location-filter" id="vacancyLocationFilter" name="location" aria-label="Tapis mengikut lokasi">
                            <option value="">Semua Lokasi</option>
                            <option value="unassigned" <?= $locationFilter === 'unassigned' ? 'selected' : '' ?>>Belum ditetapkan</option>
                            <?php foreach ($locationOptions as $locationOption): ?>
                                <option value="<?= (int) $locationOption['lokasi_penempatan_id'] ?>" <?= $locationFilter === (string) $locationOption['lokasi_penempatan_id'] ? 'selected' : '' ?>><?= stride_escape($locationOption['nama_lokasi']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                    <button class="btn btn-stride vacancy-add-button" type="button" data-open-vacancy-form>
                        <i class="bi bi-plus-lg"></i> Tambah Jawatan
                    </button>
                </div>
                <div class="stride-table-container stride-table-wrap-flush">
                    <table class="stride-table stride-table-compact vacancy-table">
                        <thead>
                            <tr>
                                <th>BIL</th>
                                <th>Jawatan</th>
                                <th>Lokasi</th>
                                <th>Perjawatan</th>
                                <th>Isi</th>
                                <th>Kosong</th>
                                <th>Tindakan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($positions): ?>
                                <?php foreach ($positions as $index => $position): ?>
                                    <?php
                                    $positionId = (int) $position['establishment_id'];
                                    $positionName = $position['nama_jawatan'];
                                    $positionTotal = (int) $position['jumlah_perjawatan'];
                                    $positionFilled = (int) $position['jumlah_isi'];
                                    $positionVacant = max(0, $positionTotal - $positionFilled);
                                    ?>
                                    <tr>
                                        <td><?= (($page - 1) * $perPage) + $index + 1 ?></td>
                                        <td><?= stride_escape($positionName) ?></td>
                                        <td><?= stride_escape($position['nama_lokasi'] ?: 'Belum ditetapkan') ?></td>
                                        <td><?= number_format($positionTotal) ?></td>
                                        <td><?= number_format($positionFilled) ?></td>
                                        <td><?= number_format($positionVacant) ?></td>
                                        <td>
                                            <div class="stride-table-actions">
                                                <button
                                                    class="stride-table-action stride-table-action-edit"
                                                    type="button"
                                                    data-edit-vacancy
                                                    data-id="<?= $positionId ?>"
                                                    data-name="<?= stride_escape($positionName) ?>"
                                                    data-location="<?= $position['lokasi_penempatan_id'] !== null ? (int) $position['lokasi_penempatan_id'] : '' ?>"
                                                    data-total="<?= $positionTotal ?>"
                                                    data-filled="<?= $positionFilled ?>"
                                                    data-action="<?= stride_escape($position['tindakan']) ?>"
                                                    data-note="<?= stride_escape($position['catatan'] ?? '') ?>"
                                                    aria-label="Edit <?= stride_escape($positionName) ?>"
                                                >
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <form class="stride-table-delete-form" method="post">
                                                    <input type="hidden" name="csrf_token" value="<?= stride_escape(stride_csrf_token()) ?>">
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="establishment_id" value="<?= $positionId ?>">
                                                    <button
                                                        class="stride-table-action stride-table-action-delete"
                                                        type="submit"
                                                        data-delete-vacancy="<?= stride_escape($positionName) ?>"
                                                        aria-label="Padam <?= stride_escape($positionName) ?>"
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
                                    <td colspan="7" class="vacancy-empty">
                                        <?= $tableReady ? 'Tiada jawatan ditemui.' : 'Senarai akan dipaparkan selepas jadual disediakan.' ?>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <footer class="stride-table-footer">
                    <span>
                        Menunjukkan <?= $firstRecord ?> - <?= $lastRecord ?>
                        daripada <?= number_format($filteredCount) ?> rekod
                    </span>
                    <?php if ($totalPages > 1): ?>
                        <nav class="stride-pagination" aria-label="Halaman jawatan">
                            <?php for ($pageNumber = 1; $pageNumber <= $totalPages; $pageNumber++): ?>
                                <?php
                                $query = ['page' => $pageNumber];
                                if ($search !== '') {
                                    $query['search'] = $search;
                                }
                                if ($locationFilter !== '') {
                                    $query['location'] = $locationFilter;
                                }
                                ?>
                                <a
                                    href="?<?= http_build_query($query) ?>"
                                    class="<?= $pageNumber === $page ? 'active' : '' ?>"
                                    <?= $pageNumber === $page ? 'aria-current="page"' : '' ?>
                                >
                                    <?= $pageNumber ?>
                                </a>
                            <?php endfor; ?>
                        </nav>
                    <?php endif; ?>
                </footer>
            </section>
        </main>
    </div>
</div>

<dialog class="vacancy-dialog" id="vacancyFormDialog" aria-labelledby="vacancyFormTitle">
    <form method="dialog" class="vacancy-dialog-close">
        <button type="submit" aria-label="Tutup"><i class="bi bi-x-lg"></i></button>
    </form>

    <header class="vacancy-dialog-heading">
        <span class="vacancy-dialog-icon"><i class="bi bi-briefcase"></i></span>
        <div>
            <h2 id="vacancyFormTitle">Tambah Jawatan</h2>
            <p>Sila lengkapkan maklumat jawatan dengan tepat.</p>
        </div>
    </header>

    <form method="post" id="vacancyForm">
        <input type="hidden" name="csrf_token" value="<?= stride_escape(stride_csrf_token()) ?>">
        <input type="hidden" name="action" id="vacancyAction" value="create">
        <input type="hidden" name="establishment_id" id="vacancyId" value="">

        <div class="vacancy-form-grid">
            <div class="vacancy-form-field">
                <label for="vacancyName">Jawatan <span>*</span></label>
                <input
                    class="form-control stride-form-control"
                    type="text"
                    id="vacancyName"
                    name="nama_jawatan"
                    maxlength="150"
                    placeholder="Contoh: Jurutera Perisian"
                    required
                >
            </div>
            <div class="vacancy-form-field">
                <label for="vacancyLocation">Lokasi Penempatan <span>*</span></label>
                <select class="form-select stride-form-control" id="vacancyLocation" name="lokasi_penempatan_id" required>
                    <option value="">Pilih lokasi penempatan</option>
                    <?php foreach ($locationOptions as $locationOption): ?>
                        <option value="<?= (int) $locationOption['lokasi_penempatan_id'] ?>"><?= stride_escape($locationOption['nama_lokasi']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="vacancy-form-field">
                <label for="vacancyTotal">Perjawatan <span>*</span></label>
                <input
                    class="form-control stride-form-control"
                    type="number"
                    id="vacancyTotal"
                    name="jumlah_perjawatan"
                    min="0"
                    placeholder="Masukkan jumlah perjawatan"
                    required
                >
            </div>
            <div class="vacancy-form-field">
                <label for="vacancyFilled">Isi <span>*</span></label>
                <input
                    class="form-control stride-form-control"
                    type="number"
                    id="vacancyFilled"
                    name="jumlah_isi"
                    min="0"
                    placeholder="Masukkan jumlah yang telah diisi"
                    required
                >
            </div>
            <div class="vacancy-form-field">
                <label for="vacancyEmpty">Kosong</label>
                <input
                    class="form-control stride-form-control vacancy-calculated"
                    type="number"
                    id="vacancyEmpty"
                    value="0"
                    readonly
                    aria-label="Jumlah kekosongan dikira secara automatik"
                >
            </div>
            <div class="vacancy-form-field">
                <label for="vacancyActionType">Tindakan <span>*</span></label>
                <select class="form-select stride-form-control" id="vacancyActionType" name="tindakan" required>
                    <option value="">Sila pilih tindakan</option>
                    <?php foreach ($allowedActions as $actionOption): ?>
                        <option value="<?= stride_escape($actionOption) ?>">
                            <?= stride_escape($actionOption) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="vacancy-note">
            <label for="vacancyNote"><i class="bi bi-info-circle-fill"></i> Catatan</label>
            <textarea
                class="form-control stride-form-control"
                id="vacancyNote"
                name="catatan"
                rows="2"
                maxlength="2000"
                placeholder="Masukkan catatan tambahan (jika ada)..."
            ></textarea>
        </div>

        <p class="vacancy-form-error" id="vacancyFormError" hidden>
            Jumlah isi tidak boleh melebihi jumlah perjawatan.
        </p>

        <div class="vacancy-dialog-actions">
            <button class="btn btn-stride-outline vacancy-reset" type="reset">
                <i class="bi bi-arrow-repeat"></i> Set Semula
            </button>
            <button class="btn btn-stride-outline" type="button" data-close-vacancy-form>
                <i class="bi bi-x-lg"></i> Batal
            </button>
            <button class="btn btn-stride" type="submit">
                <i class="bi bi-floppy"></i> Simpan
            </button>
        </div>
    </form>
</dialog>

<dialog class="stride-notice-dialog stride-notice-confirm" id="vacancyDeleteDialog" aria-labelledby="vacancyDeleteTitle">
    <span class="stride-notice-icon stride-notice-icon-danger"><i class="bi bi-trash3"></i></span>
    <h2 id="vacancyDeleteTitle">Sahkan Padam Jawatan</h2>
    <p>Adakah anda pasti ingin memadam jawatan ini?</p>
    <strong class="vacancy-delete-name" id="vacancyDeleteName"></strong>
    <div class="stride-notice-actions">
        <button class="btn btn-stride-outline" type="button" data-cancel-vacancy-delete>Batal</button>
        <button class="btn btn-stride-danger" type="button" id="confirmVacancyDelete">
            <i class="bi bi-trash3"></i> Padam
        </button>
    </div>
</dialog>
<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>
