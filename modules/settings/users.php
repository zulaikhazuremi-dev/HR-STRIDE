<?php

// ========================================
// MODUL TETAPAN - PENGURUSAN PENGGUNA
// ========================================

require_once dirname(__DIR__, 2) . '/auth/auth_check.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/config/database.php';
require_once dirname(__DIR__, 2) . '/includes/audit.php';

// Hanya Admin dibenarkan mengurus akaun pengguna
if ((int) ($_SESSION['role_id'] ?? 0) !== 1) {
    http_response_code(403);
    exit('Akses ditolak. Halaman ini hanya untuk Admin.');
}

$pageTitle = 'Pengurusan Pengguna';
$currentPage = 'settings-users';
$breadcrumbs = [
    ['label' => 'Tetapan', 'url' => 'index.php'],
    ['label' => 'Pengurusan Pengguna']
];
$pageCSS = ['settings.css'];
$pageJS = ['settings.js'];

// ========================================
// 1. TETAPAN PENAPIS & MESEJ SESI
// ========================================
$search = trim((string) ($_GET['search'] ?? ''));
$roleFilter = trim((string) ($_GET['role_id'] ?? ''));
$statusFilter = trim((string) ($_GET['status'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;
$allowedStatuses = ['Active', 'Inactive'];

if ($roleFilter !== '' && !ctype_digit($roleFilter)) {
    $roleFilter = '';
}
if (!in_array($statusFilter, $allowedStatuses, true)) {
    $statusFilter = '';
}

$flash = $_SESSION['settings_users_flash'] ?? '';
$flashType = $_SESSION['settings_users_flash_type'] ?? 'success';
unset($_SESSION['settings_users_flash'], $_SESSION['settings_users_flash_type']);

$flashClasses = [
    'success' => 'stride-alert-success',
    'error' => 'stride-alert-danger',
    'info' => 'stride-alert-info'
];
$flashClass = $flashClasses[$flashType] ?? $flashClasses['info'];

// ========================================
// 2. PROSES BORANG (TAMBAH / SUNTING / PADAM)
// ========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $redirectQuery = [];
    if ($search !== '') {
        $redirectQuery['search'] = $search;
    }
    if ($roleFilter !== '') {
        $redirectQuery['role_id'] = $roleFilter;
    }
    if ($statusFilter !== '') {
        $redirectQuery['status'] = $statusFilter;
    }
    $redirect = 'users.php' . ($redirectQuery ? '?' . http_build_query($redirectQuery) : '');

    if (!stride_verify_csrf($_POST['csrf_token'] ?? null)) {
        $_SESSION['settings_users_flash'] = 'Sesi borang tidak sah. Sila muat semula halaman dan cuba lagi.';
        $_SESSION['settings_users_flash_type'] = 'error';
        header('Location: ' . $redirect);
        exit;
    }

    $action = (string) ($_POST['action'] ?? '');
    $currentUserId = (int) ($_SESSION['user_id'] ?? 0);

    try {
        if ($action === 'delete') {
            $userId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
            if (!$userId || $userId < 1) {
                throw new RuntimeException('Akaun pengguna tidak sah.');
            }
            if ($userId === $currentUserId) {
                throw new RuntimeException('Anda tidak boleh memadam akaun anda sendiri yang sedang log masuk.');
            }
            if ($userId === 1) {
                throw new RuntimeException('Akaun pentadbir utama tidak boleh dipadam.');
            }

            $oldStmt = $pdo->prepare('SELECT user_id, staff_id, username, role_id, account_status FROM users WHERE user_id = :user_id LIMIT 1');
            $oldStmt->execute(['user_id' => $userId]);
            $oldUser = $oldStmt->fetch(PDO::FETCH_ASSOC) ?: null;

            $delete = $pdo->prepare('DELETE FROM users WHERE user_id = :user_id');
            $delete->execute(['user_id' => $userId]);
            $wasDeleted = $delete->rowCount() > 0;

            if ($wasDeleted && $oldUser) {
                stride_try_audit_log(
                    $pdo,
                    'DELETE',
                    'users',
                    $userId,
                    $oldUser,
                    null,
                    !empty($oldUser['staff_id']) ? (int) $oldUser['staff_id'] : null
                );
            }

            $_SESSION['settings_users_flash'] = $wasDeleted
                ? 'Akaun pengguna berjaya dipadam.'
                : 'Akaun pengguna tidak ditemui.';
            $_SESSION['settings_users_flash_type'] = $wasDeleted ? 'success' : 'error';
        } elseif ($action === 'create' || $action === 'update') {
            $username = trim((string) ($_POST['username'] ?? ''));
            $password = (string) ($_POST['password'] ?? '');
            $roleId = filter_var($_POST['role_id'] ?? null, FILTER_VALIDATE_INT);
            $accountStatus = trim((string) ($_POST['account_status'] ?? ''));

            if ($username === '' || stride_text_length($username) > 100) {
                throw new RuntimeException('Nama pengguna wajib diisi dan tidak melebihi 100 aksara.');
            }
            if (!$roleId || $roleId < 1) {
                throw new RuntimeException('Sila pilih peranan yang sah.');
            }
            if (!in_array($accountStatus, $allowedStatuses, true)) {
                throw new RuntimeException('Sila pilih status akaun yang sah.');
            }

            // Pastikan peranan wujud
            $roleCheck = $pdo->prepare('SELECT COUNT(*) FROM roles WHERE role_id = :role_id');
            $roleCheck->execute(['role_id' => $roleId]);
            if ((int) $roleCheck->fetchColumn() === 0) {
                throw new RuntimeException('Peranan yang dipilih tidak ditemui.');
            }

            if ($action === 'create') {
                $staffId = filter_var($_POST['staff_id'] ?? null, FILTER_VALIDATE_INT);
                if (!$staffId || $staffId < 1) {
                    throw new RuntimeException('Sila pilih pegawai untuk akaun baharu.');
                }
                if (stride_text_length($password) < 6) {
                    throw new RuntimeException('Kata laluan mestilah sekurang-kurangnya 6 aksara.');
                }

                // Pastikan staf aktif dan belum mempunyai akaun pengguna
                $staffCheck = $pdo->prepare(
                    'SELECT COUNT(*)
                     FROM staff
                     WHERE staff_id = :staff_id
                       AND is_active = 1
                       AND NOT EXISTS (
                           SELECT 1 FROM users WHERE users.staff_id = staff.staff_id
                       )'
                );
                $staffCheck->execute(['staff_id' => $staffId]);
                if ((int) $staffCheck->fetchColumn() === 0) {
                    throw new RuntimeException('Pegawai tidak aktif atau sudah mempunyai akaun pengguna.');
                }

                $newUserValues = [
                    'staff_id' => $staffId,
                    'username' => $username,
                    'role_id' => $roleId,
                    'account_status' => $accountStatus
                ];
                $insert = $pdo->prepare(
                    'INSERT INTO users (staff_id, username, password, role_id, account_status)
                     VALUES (:staff_id, :username, :password, :role_id, :account_status)'
                );
                $insert->execute($newUserValues + [
                    'password' => password_hash($password, PASSWORD_DEFAULT)
                ]);
                $newUserId = (int) $pdo->lastInsertId();

                stride_try_audit_log($pdo, 'CREATE', 'users', $newUserId, null, $newUserValues, $staffId);

                $_SESSION['settings_users_flash'] = 'Akaun pengguna berjaya dicipta.';
                $_SESSION['settings_users_flash_type'] = 'success';
            } else {
                $userId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
                if (!$userId || $userId < 1) {
                    throw new RuntimeException('Akaun pengguna tidak sah.');
                }

                // Elak pentadbir menyahaktifkan atau menurunkan peranan akaun sendiri
                if ($userId === $currentUserId && $accountStatus !== 'Active') {
                    throw new RuntimeException('Anda tidak boleh menyahaktifkan akaun anda sendiri.');
                }
                if ($userId === $currentUserId && $roleId !== 1) {
                    throw new RuntimeException('Anda tidak boleh menukar peranan Admin pada akaun anda sendiri.');
                }

                if ($password !== '' && stride_text_length($password) < 6) {
                    throw new RuntimeException('Kata laluan baharu mestilah sekurang-kurangnya 6 aksara.');
                }

                $oldStmt = $pdo->prepare('SELECT staff_id, username, role_id, account_status FROM users WHERE user_id = :user_id LIMIT 1');
                $oldStmt->execute(['user_id' => $userId]);
                $oldUser = $oldStmt->fetch(PDO::FETCH_ASSOC) ?: null;

                if ($password !== '') {
                    $update = $pdo->prepare(
                        'UPDATE users
                         SET username = :username,
                             password = :password,
                             role_id = :role_id,
                             account_status = :account_status
                         WHERE user_id = :user_id'
                    );
                    $update->execute([
                        'username' => $username,
                        'password' => password_hash($password, PASSWORD_DEFAULT),
                        'role_id' => $roleId,
                        'account_status' => $accountStatus,
                        'user_id' => $userId
                    ]);
                } else {
                    $update = $pdo->prepare(
                        'UPDATE users
                         SET username = :username,
                             role_id = :role_id,
                             account_status = :account_status
                         WHERE user_id = :user_id'
                    );
                    $update->execute([
                        'username' => $username,
                        'role_id' => $roleId,
                        'account_status' => $accountStatus,
                        'user_id' => $userId
                    ]);
                }

                $newUserAudit = [
                    'username' => $username,
                    'role_id' => $roleId,
                    'account_status' => $accountStatus
                ];
                if ($password !== '') {
                    $newUserAudit['password_reset'] = true;
                }
                stride_try_audit_log(
                    $pdo,
                    'UPDATE',
                    'users',
                    $userId,
                    $oldUser,
                    $newUserAudit,
                    !empty($oldUser['staff_id']) ? (int) $oldUser['staff_id'] : null
                );

                $_SESSION['settings_users_flash'] = 'Maklumat akaun pengguna berjaya dikemaskini.';
                $_SESSION['settings_users_flash_type'] = 'success';
            }
        } else {
            throw new RuntimeException('Tindakan tidak sah.');
        }
    } catch (PDOException $exception) {
        error_log('Settings users save error: ' . $exception->getMessage());
        $_SESSION['settings_users_flash'] = $exception->getCode() === '23000'
            ? 'Nama pengguna ini sudah digunakan oleh akaun lain.'
            : 'Rekod pengguna tidak dapat disimpan. Sila cuba lagi.';
        $_SESSION['settings_users_flash_type'] = 'error';
    } catch (RuntimeException $exception) {
        $_SESSION['settings_users_flash'] = $exception->getMessage();
        $_SESSION['settings_users_flash_type'] = 'error';
    }

    header('Location: ' . $redirect);
    exit;
}

// ========================================
// 3. AMBIL RINGKASAN, PILIHAN & SENARAI PENGGUNA
// ========================================
$totalAccounts = 0;
$activeAccounts = 0;
$inactiveAccounts = 0;
$availableStaffOptions = [];
$roleOptions = [];
$users = [];
$filteredCount = 0;
$totalPages = 1;
$schemaReady = true;

try {
    $totalAccounts = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    $activeAccounts = (int) $pdo->query(
        "SELECT COUNT(*) FROM users WHERE LOWER(account_status) = 'active'"
    )->fetchColumn();
    $inactiveAccounts = max(0, $totalAccounts - $activeAccounts);

    // Senarai staf aktif yang belum mempunyai akaun pengguna
    $availableStaffOptions = $pdo->query(
        'SELECT s.staff_id, s.full_name, s.no_jabatan, s.jawatan
         FROM staff AS s
         WHERE s.is_active = 1
           AND NOT EXISTS (
               SELECT 1 FROM users AS u WHERE u.staff_id = s.staff_id
           )
         ORDER BY s.full_name'
    )->fetchAll(PDO::FETCH_ASSOC);

    $roleOptions = $pdo->query(
        'SELECT role_id, role_name
         FROM roles
         ORDER BY role_name'
    )->fetchAll(PDO::FETCH_ASSOC);

    // Bina syarat penapis senarai pengguna
    $where = [];
    $parameters = [];

    if ($search !== '') {
        $where[] = '(u.username LIKE :search_username OR s.full_name LIKE :search_name OR s.no_jabatan LIKE :search_staff_no)';
        $term = '%' . $search . '%';
        $parameters['search_username'] = $term;
        $parameters['search_name'] = $term;
        $parameters['search_staff_no'] = $term;
    }
    if ($roleFilter !== '') {
        $where[] = 'u.role_id = :role_id';
        $parameters['role_id'] = (int) $roleFilter;
    }
    if ($statusFilter !== '') {
        $where[] = 'LOWER(u.account_status) = :account_status';
        $parameters['account_status'] = strtolower($statusFilter);
    }

    $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

    $countStmt = $pdo->prepare(
        'SELECT COUNT(*)
         FROM users AS u
         LEFT JOIN staff AS s ON s.staff_id = u.staff_id' . $whereSql
    );
    $countStmt->execute($parameters);
    $filteredCount = (int) $countStmt->fetchColumn();

    $totalPages = max(1, (int) ceil($filteredCount / $perPage));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $perPage;

    $listSql = 'SELECT u.user_id, u.staff_id, u.username, u.role_id,
                       u.account_status, u.last_login,
                       r.role_name, s.full_name, s.no_jabatan, s.jawatan
                FROM users AS u
                LEFT JOIN roles AS r ON r.role_id = u.role_id
                LEFT JOIN staff AS s ON s.staff_id = u.staff_id' .
        $whereSql . '
                ORDER BY u.username ASC
                LIMIT :limit OFFSET :offset';

    $listStmt = $pdo->prepare($listSql);
    foreach ($parameters as $key => $val) {
        $listStmt->bindValue(':' . $key, $val);
    }
    $listStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $listStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $listStmt->execute();
    $users = $listStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $exception) {
    $schemaReady = false;
    error_log('Settings users load error: ' . $exception->getMessage());
}

$firstRecord = $filteredCount > 0 ? (($page - 1) * $perPage) + 1 : 0;
$lastRecord = min($page * $perPage, $filteredCount);
$hasActiveFilters = ($search !== '' || $roleFilter !== '' || $statusFilter !== '');

$baseQuery = [];
if ($search !== '') {
    $baseQuery['search'] = $search;
}
if ($roleFilter !== '') {
    $baseQuery['role_id'] = $roleFilter;
}
if ($statusFilter !== '') {
    $baseQuery['status'] = $statusFilter;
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
                    <h1>PENGURUSAN PENGGUNA</h1>
                    <p>Cipta, kemaskini peranan dan kawal status akaun pengguna sistem</p>
                </div>
            </header>

            <?php require __DIR__ . '/includes/tabs.php'; ?>

            <?php if ($flash !== ''): ?>
                <div class="stride-alert <?= $flashClass ?>" role="status"><?= stride_escape($flash) ?></div>
            <?php endif; ?>

            <?php if (!$schemaReady): ?>
                <div class="stride-alert stride-alert-warning" role="alert">
                    Jadual pengguna atau peranan belum tersedia dalam pangkalan data.
                </div>
            <?php else: ?>
                <section class="stride-stat-grid stride-stat-grid-four" aria-label="Ringkasan akaun pengguna">
                    <article class="stride-stat-card">
                        <span class="stride-stat-icon stride-stat-icon-blue"><i class="bi bi-person-badge"></i></span>
                        <div class="stride-stat-copy"><span>Jumlah Akaun</span><strong><?= number_format($totalAccounts) ?></strong></div>
                    </article>
                    <article class="stride-stat-card">
                        <span class="stride-stat-icon stride-stat-icon-green"><i class="bi bi-person-check"></i></span>
                        <div class="stride-stat-copy"><span>Akaun Aktif</span><strong><?= number_format($activeAccounts) ?></strong></div>
                    </article>
                    <article class="stride-stat-card">
                        <span class="stride-stat-icon stride-stat-icon-pink"><i class="bi bi-person-dash"></i></span>
                        <div class="stride-stat-copy"><span>Tidak Aktif</span><strong><?= number_format($inactiveAccounts) ?></strong></div>
                    </article>
                    <article class="stride-stat-card">
                        <span class="stride-stat-icon stride-stat-icon-yellow"><i class="bi bi-person-plus"></i></span>
                        <div class="stride-stat-copy"><span>Staf Belum Ada Akaun</span><strong><?= number_format(count($availableStaffOptions)) ?></strong></div>
                    </article>
                </section>

                <section class="stride-card stride-panel" aria-label="Senarai akaun pengguna">
                    <div class="settings-toolbar">
                        <form method="get" class="settings-filters">
                            <label class="stride-search-box settings-search">
                                <span class="visually-hidden">Cari pengguna</span>
                                <i class="bi bi-search" aria-hidden="true"></i>
                                <input type="search" name="search" value="<?= stride_escape($search) ?>" placeholder="Cari nama pengguna, nama staf atau no. jabatan...">
                            </label>
                            <select class="form-select stride-form-control settings-select" name="role_id" aria-label="Tapis peranan">
                                <option value="">Semua Peranan</option>
                                <?php foreach ($roleOptions as $roleOption): ?>
                                    <option value="<?= (int) $roleOption['role_id'] ?>" <?= $roleFilter === (string) $roleOption['role_id'] ? 'selected' : '' ?>>
                                        <?= stride_escape($roleOption['role_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <select class="form-select stride-form-control settings-select" name="status" aria-label="Tapis status akaun">
                                <option value="">Semua Status</option>
                                <option value="Active" <?= $statusFilter === 'Active' ? 'selected' : '' ?>>Aktif</option>
                                <option value="Inactive" <?= $statusFilter === 'Inactive' ? 'selected' : '' ?>>Tidak Aktif</option>
                            </select>
                            <?php if ($hasActiveFilters): ?>
                                <a class="settings-reset" href="users.php">Set semula</a>
                            <?php endif; ?>
                        </form>
                        <button class="btn btn-stride settings-add-button" type="button" data-bs-toggle="modal" data-bs-target="#userAccountModal" data-new-user>
                            <i class="bi bi-plus-lg"></i> Tambah Pengguna
                        </button>
                    </div>

                    <div class="stride-table-container stride-table-wrap-flush">
                        <table class="stride-table stride-table-compact settings-users-table">
                            <thead>
                                <tr>
                                    <th>Bil.</th>
                                    <th>Nama Pengguna</th>
                                    <th>Nama Pegawai</th>
                                    <th>Peranan</th>
                                    <th>Status</th>
                                    <th>Log Masuk Terakhir</th>
                                    <th>Tindakan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($users): ?>
                                    <?php foreach ($users as $index => $userRow): ?>
                                        <?php
                                        $userId = (int) $userRow['user_id'];
                                        $isActive = strtolower((string) $userRow['account_status']) === 'active';
                                        $statusLabel = $isActive ? 'Aktif' : 'Tidak Aktif';
                                        $isProtected = ($userId === 1 || $userId === (int) ($_SESSION['user_id'] ?? 0));
                                        ?>
                                        <tr>
                                            <td><?= $firstRecord + $index ?></td>
                                            <td><strong><?= stride_escape($userRow['username']) ?></strong></td>
                                            <td class="settings-name-cell">
                                                <strong><?= stride_escape($userRow['full_name'] ?: '—') ?></strong>
                                                <?php if (!empty($userRow['no_jabatan'])): ?><small><?= stride_escape($userRow['no_jabatan']) ?></small><?php endif; ?>
                                            </td>
                                            <td><?= stride_escape($userRow['role_name'] ?: '—') ?></td>
                                            <td>
                                                <span class="stride-badge stride-badge-<?= $isActive ? 'success' : 'secondary' ?>">
                                                    <?= stride_escape($statusLabel) ?>
                                                </span>
                                            </td>
                                            <td><?= stride_escape($userRow['last_login'] ? stride_format_date($userRow['last_login'], 'd/m/Y H:i') : 'Belum pernah') ?></td>
                                            <td>
                                                <div class="stride-table-actions">
                                                    <button
                                                        class="stride-table-action stride-table-action-edit"
                                                        type="button"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#userAccountModal"
                                                        data-edit-user
                                                        data-user-id="<?= $userId ?>"
                                                        data-username="<?= stride_escape($userRow['username']) ?>"
                                                        data-staff-name="<?= stride_escape($userRow['full_name'] ?: '—') ?>"
                                                        data-role-id="<?= (int) $userRow['role_id'] ?>"
                                                        data-status="<?= $isActive ? 'Active' : 'Inactive' ?>"
                                                        aria-label="Sunting <?= stride_escape($userRow['username']) ?>"
                                                    >
                                                        <i class="bi bi-pencil"></i>
                                                    </button>
                                                    <?php if (!$isProtected): ?>
                                                        <form class="stride-table-delete-form" method="post">
                                                            <input type="hidden" name="csrf_token" value="<?= stride_escape(stride_csrf_token()) ?>">
                                                            <input type="hidden" name="action" value="delete">
                                                            <input type="hidden" name="user_id" value="<?= $userId ?>">
                                                            <button
                                                                class="stride-table-action stride-table-action-delete"
                                                                type="submit"
                                                                data-delete-trigger
                                                                data-primary="<?= stride_escape($userRow['username']) ?>"
                                                                data-secondary="<?= stride_escape($userRow['full_name'] ?: '—') ?>"
                                                                aria-label="Padam <?= stride_escape($userRow['username']) ?>"
                                                            >
                                                                <i class="bi bi-trash"></i>
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="7" class="stride-empty-cell">Tiada akaun pengguna ditemui.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <footer class="stride-table-footer">
                        <span>Menunjukkan <?= $firstRecord ?> - <?= $lastRecord ?> daripada <?= number_format($filteredCount) ?> rekod</span>
                        <?php if ($totalPages > 1): ?>
                            <nav class="stride-pagination" aria-label="Halaman pengguna">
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
                <a class="btn btn-stride-outline" href="index.php">
                    <i class="bi bi-arrow-left"></i> Kembali
                </a>
            </div>
        </main>
    </div>
</div>

<?php if ($schemaReady): ?>
<div class="modal fade settings-modal" id="userAccountModal" tabindex="-1" aria-labelledby="userAccountModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="post" id="userAccountForm">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="userAccountModalTitle">Tambah Pengguna Sistem</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= stride_escape(stride_csrf_token()) ?>">
                    <input type="hidden" name="action" id="userAccountAction" value="create">
                    <input type="hidden" name="user_id" id="userAccountId" value="">

                    <div class="mb-3">
                        <label class="form-label" for="userStaffId">Pegawai <span class="text-danger">*</span></label>
                        <div id="userStaffSelectGroup">
                            <select class="form-select stride-form-control" name="staff_id" id="userStaffId" required>
                                <option value="">Pilih pegawai</option>
                                <?php foreach ($availableStaffOptions as $staffOption): ?>
                                    <?php
                                    $staffLabel = $staffOption['full_name'] ?: 'Nama belum direkodkan';
                                    if (!empty($staffOption['no_jabatan'])) {
                                        $staffLabel .= ' (' . $staffOption['no_jabatan'] . ')';
                                    }
                                    ?>
                                    <option value="<?= (int) $staffOption['staff_id'] ?>">
                                        <?= stride_escape($staffLabel) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (!$availableStaffOptions): ?>
                                <div class="settings-help-text">Semua pegawai aktif telah mempunyai akaun pengguna.</div>
                            <?php endif; ?>
                        </div>
                        <input class="form-control stride-form-control" type="text" id="userStaffReadonly" disabled hidden>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="userUsername">Nama Pengguna <span class="text-danger">*</span></label>
                        <input class="form-control stride-form-control" type="text" name="username" id="userUsername" maxlength="100" required placeholder="Contoh: azlan.yusof">
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="userPassword">Kata Laluan <span class="text-danger" id="userPasswordRequired">*</span></label>
                        <input class="form-control stride-form-control" type="password" name="password" id="userPassword" minlength="6" maxlength="255" placeholder="Minimum 6 aksara">
                        <div class="settings-help-text" id="userPasswordHelp">Minimum 6 aksara untuk kata laluan akaun baharu.</div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="userRoleId">Peranan <span class="text-danger">*</span></label>
                            <select class="form-select stride-form-control" name="role_id" id="userRoleId" required>
                                <option value="">Pilih peranan</option>
                                <?php foreach ($roleOptions as $roleOption): ?>
                                    <option value="<?= (int) $roleOption['role_id'] ?>">
                                        <?= stride_escape($roleOption['role_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="userAccountStatus">Status Akaun <span class="text-danger">*</span></label>
                            <select class="form-select stride-form-control" name="account_status" id="userAccountStatus" required>
                                <option value="Active">Aktif</option>
                                <option value="Inactive">Tidak Aktif</option>
                            </select>
                        </div>
                    </div>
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
    <h2 id="settingsDeleteTitle">Sahkan Padam Akaun</h2>
    <p id="settingsDeleteDescription">Adakah anda pasti ingin memadam akaun pengguna berikut?</p>
    <dl class="stride-notice-record">
        <div><dt>Nama Pengguna</dt><dd data-delete-detail="primary"></dd></div>
        <div><dt>Nama Pegawai</dt><dd data-delete-detail="secondary"></dd></div>
    </dl>
    <div class="stride-notice-actions">
        <button class="btn btn-stride-outline" type="button" data-delete-cancel><i class="bi bi-x-lg"></i> Batal</button>
        <button class="btn btn-stride-danger" id="confirmSettingsDelete" type="button"><i class="bi bi-trash3"></i> Padam</button>
    </div>
</dialog>
<?php endif; ?>

<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>
