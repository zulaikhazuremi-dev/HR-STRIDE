<?php

// ========================================
// MODUL TETAPAN - PENGURUSAN PERANAN PENGGUNA
// ========================================

require_once dirname(__DIR__, 2) . '/auth/auth_check.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/config/database.php';
require_once dirname(__DIR__, 2) . '/auth/permission_check.php';
require_once dirname(__DIR__, 2) . '/includes/audit.php';

// Hanya Admin dibenarkan mengurus peranan dan kebenaran pengguna
if ((int) ($_SESSION['role_id'] ?? 0) !== 1) {
    http_response_code(403);
    exit('Akses ditolak. Halaman ini hanya untuk Admin.');
}

$pageTitle = 'Pengurusan Peranan';
$currentPage = 'settings-roles';
$breadcrumbs = [
    ['label' => 'Tetapan', 'url' => 'index.php'],
    ['label' => 'Pengurusan Peranan']
];
$pageCSS = ['settings.css'];
$pageJS = ['settings.js'];

// ========================================
// 1. TETAPAN PENAPIS & MESEJ SESI
// ========================================
$search = trim((string) ($_GET['search'] ?? ''));
$flash = $_SESSION['settings_roles_flash'] ?? '';
$flashType = $_SESSION['settings_roles_flash_type'] ?? 'success';
unset($_SESSION['settings_roles_flash'], $_SESSION['settings_roles_flash_type']);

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
    $redirect = 'roles.php' . ($search !== '' ? '?search=' . rawurlencode($search) : '');

    if (!stride_verify_csrf($_POST['csrf_token'] ?? null)) {
        $_SESSION['settings_roles_flash'] = 'Sesi borang tidak sah. Sila muat semula halaman dan cuba lagi.';
        $_SESSION['settings_roles_flash_type'] = 'error';
        header('Location: ' . $redirect);
        exit;
    }

    $action = (string) ($_POST['action'] ?? '');

    try {
        if ($action === 'delete') {
            $roleId = filter_var($_POST['role_id'] ?? null, FILTER_VALIDATE_INT);
            if (!$roleId || $roleId < 1) {
                throw new RuntimeException('Peranan tidak sah.');
            }
            if ($roleId === 1) {
                throw new RuntimeException('Peranan utama Admin tidak boleh dipadam.');
            }

            // Pastikan tiada pengguna masih menggunakan peranan ini
            $userCountStmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE role_id = :role_id');
            $userCountStmt->execute(['role_id' => $roleId]);
            if ((int) $userCountStmt->fetchColumn() > 0) {
                throw new RuntimeException('Peranan ini masih digunakan oleh akaun pengguna. Tukar peranan pengguna terlebih dahulu.');
            }

            $oldRoleStmt = $pdo->prepare('SELECT role_id, role_name, description FROM roles WHERE role_id = :role_id LIMIT 1');
            $oldRoleStmt->execute(['role_id' => $roleId]);
            $oldRole = $oldRoleStmt->fetch(PDO::FETCH_ASSOC) ?: null;

            $delete = $pdo->prepare('DELETE FROM roles WHERE role_id = :role_id');
            $delete->execute(['role_id' => $roleId]);
            $wasDeleted = $delete->rowCount() > 0;

            if ($wasDeleted && $oldRole) {
                stride_try_audit_log($pdo, 'DELETE', 'roles', $roleId, $oldRole, null);
            }

            $_SESSION['settings_roles_flash'] = $wasDeleted
                ? 'Peranan berjaya dipadam.'
                : 'Peranan tidak ditemui.';
            $_SESSION['settings_roles_flash_type'] = $wasDeleted ? 'success' : 'error';
        } elseif ($action === 'create' || $action === 'update') {
            $roleName = trim((string) ($_POST['role_name'] ?? ''));
            $description = trim((string) ($_POST['description'] ?? ''));
            $postedPermissions = $_POST['permissions'] ?? [];

            if ($roleName === '' || stride_text_length($roleName) > 100) {
                throw new RuntimeException('Nama peranan wajib diisi dan tidak melebihi 100 aksara.');
            }
            if (stride_text_length($description) > 1000) {
                throw new RuntimeException('Penerangan tidak boleh melebihi 1000 aksara.');
            }

            // Sahkan senarai ID kebenaran yang dipilih wujud dalam jadual permissions
            $validPermissionIds = [];
            if (is_array($postedPermissions) && $postedPermissions) {
                $existingPermissionIds = array_map(
                    'intval',
                    $pdo->query('SELECT permission_id FROM permissions')->fetchAll(PDO::FETCH_COLUMN)
                );
                foreach ($postedPermissions as $permId) {
                    $cleanId = filter_var($permId, FILTER_VALIDATE_INT);
                    if ($cleanId && in_array($cleanId, $existingPermissionIds, true)) {
                        $validPermissionIds[] = $cleanId;
                    }
                }
                $validPermissionIds = array_values(array_unique($validPermissionIds));
            }

            $pdo->beginTransaction();

            $oldRoleAudit = null;
            if ($action === 'create') {
                $insert = $pdo->prepare(
                    'INSERT INTO roles (role_name, description)
                     VALUES (:role_name, :description)'
                );
                $insert->execute([
                    'role_name' => $roleName,
                    'description' => $description !== '' ? $description : null
                ]);
                $roleId = (int) $pdo->lastInsertId();
                $_SESSION['settings_roles_flash'] = 'Peranan baharu berjaya ditambah.';
            } else {
                $roleId = filter_var($_POST['role_id'] ?? null, FILTER_VALIDATE_INT);
                if (!$roleId || $roleId < 1) {
                    throw new RuntimeException('Peranan tidak sah.');
                }

                // Kekalkan nama peranan utama Admin
                if ($roleId === 1) {
                    $roleName = 'Admin';
                }

                $oldRoleStmt = $pdo->prepare('SELECT role_name, description FROM roles WHERE role_id = :role_id LIMIT 1');
                $oldRoleStmt->execute(['role_id' => $roleId]);
                $oldRoleAudit = $oldRoleStmt->fetch(PDO::FETCH_ASSOC) ?: null;
                if ($oldRoleAudit !== null) {
                    $oldPermsStmt = $pdo->prepare('SELECT permission_id FROM role_permissions WHERE role_id = :role_id ORDER BY permission_id');
                    $oldPermsStmt->execute(['role_id' => $roleId]);
                    $oldRoleAudit['permissions'] = array_map('intval', $oldPermsStmt->fetchAll(PDO::FETCH_COLUMN));
                }

                $update = $pdo->prepare(
                    'UPDATE roles
                     SET role_name = :role_name,
                         description = :description
                     WHERE role_id = :role_id'
                );
                $update->execute([
                    'role_name' => $roleName,
                    'description' => $description !== '' ? $description : null,
                    'role_id' => $roleId
                ]);
                $_SESSION['settings_roles_flash'] = 'Peranan dan kebenaran berjaya dikemaskini.';
            }

            // Kemaskini senarai kebenaran untuk peranan ini
            $clearPerms = $pdo->prepare('DELETE FROM role_permissions WHERE role_id = :role_id');
            $clearPerms->execute(['role_id' => $roleId]);

            if ($validPermissionIds) {
                $insertPerm = $pdo->prepare(
                    'INSERT INTO role_permissions (role_id, permission_id)
                     VALUES (:role_id, :permission_id)'
                );
                foreach ($validPermissionIds as $permissionId) {
                    $insertPerm->execute([
                        'role_id' => $roleId,
                        'permission_id' => $permissionId
                    ]);
                }
            }

            stride_try_audit_log(
                $pdo,
                $action === 'create' ? 'CREATE' : 'UPDATE',
                'roles',
                $roleId,
                $oldRoleAudit,
                [
                    'role_name' => $roleName,
                    'description' => $description !== '' ? $description : null,
                    'permissions' => $validPermissionIds
                ]
            );

            $pdo->commit();
            $_SESSION['settings_roles_flash_type'] = 'success';
        } else {
            throw new RuntimeException('Tindakan tidak sah.');
        }
    } catch (PDOException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Settings roles save error: ' . $exception->getMessage());
        $_SESSION['settings_roles_flash'] = $exception->getCode() === '23000'
            ? 'Nama peranan ini sudah wujud.'
            : 'Rekod peranan tidak dapat disimpan. Sila cuba lagi.';
        $_SESSION['settings_roles_flash_type'] = 'error';
    } catch (RuntimeException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $_SESSION['settings_roles_flash'] = $exception->getMessage();
        $_SESSION['settings_roles_flash_type'] = 'error';
    }

    header('Location: ' . $redirect);
    exit;
}

// ========================================
// 3. AMBIL SENARAI PERANAN & KEBENARAN
// ========================================
$totalRoles = 0;
$totalPermissions = 0;
$rolesInUse = 0;
$totalAccounts = 0;
$permissions = [];
$roles = [];
$rolePermissionMap = [];
$schemaReady = true;

try {
    $totalRoles = (int) $pdo->query('SELECT COUNT(*) FROM roles')->fetchColumn();
    $totalPermissions = (int) $pdo->query('SELECT COUNT(*) FROM permissions')->fetchColumn();
    $rolesInUse = (int) $pdo->query('SELECT COUNT(DISTINCT role_id) FROM users')->fetchColumn();
    $totalAccounts = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();

    $permissions = $pdo->query(
        'SELECT permission_id, permission_name, description
         FROM permissions
         ORDER BY FIELD(
             permission_name,
             \'dashboard.view\',
             \'staff.view\',
             \'staff.manage\',
             \'promotion.manage\',
             \'retirement.manage\',
             \'service_changes.manage\',
             \'vacancy.manage\',
             \'reports.view\',
             \'settings.manage\',
             \'audit.view\'
         ), permission_name'
    )->fetchAll(PDO::FETCH_ASSOC);

    $permRows = $pdo->query('SELECT role_id, permission_id FROM role_permissions')->fetchAll(PDO::FETCH_ASSOC);
    foreach ($permRows as $permRow) {
        $rId = (int) $permRow['role_id'];
        $rolePermissionMap[$rId][] = (int) $permRow['permission_id'];
    }

    $whereSql = '';
    $parameters = [];
    if ($search !== '') {
        $whereSql = ' WHERE (r.role_name LIKE :search_name OR r.description LIKE :search_desc)';
        $term = '%' . $search . '%';
        $parameters['search_name'] = $term;
        $parameters['search_desc'] = $term;
    }

    $rolesStmt = $pdo->prepare(
        'SELECT r.role_id, r.role_name, r.description,
                COUNT(DISTINCT u.user_id) AS account_count,
                COUNT(DISTINCT rp.permission_id) AS permission_count
         FROM roles AS r
         LEFT JOIN users AS u ON u.role_id = r.role_id
         LEFT JOIN role_permissions AS rp ON rp.role_id = r.role_id' .
        $whereSql . '
         GROUP BY r.role_id, r.role_name, r.description
         ORDER BY r.role_name ASC'
    );
    $rolesStmt->execute($parameters);
    $roles = $rolesStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $exception) {
    $schemaReady = false;
    error_log('Settings roles load error: ' . $exception->getMessage());
}

// Papar nama modul mengikut nama antara muka (sidebar), bukan kod dalaman
$permissionLabels = stride_get_permission_labels();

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
                    <h1>PENGURUSAN PERANAN PENGGUNA</h1>
                    <p>Urus peranan sistem dan tetapkan kebenaran capaian modul</p>
                </div>
            </header>

            <?php require __DIR__ . '/includes/tabs.php'; ?>

            <?php if ($flash !== ''): ?>
                <div class="stride-alert <?= $flashClass ?>" role="status"><?= stride_escape($flash) ?></div>
            <?php endif; ?>

            <?php if (!$schemaReady): ?>
                <div class="stride-alert stride-alert-warning" role="alert">
                    Jadual peranan atau kebenaran belum tersedia dalam pangkalan data.
                </div>
            <?php else: ?>
                <section class="stride-stat-grid stride-stat-grid-four" aria-label="Ringkasan peranan pengguna">
                    <article class="stride-stat-card">
                        <span class="stride-stat-icon stride-stat-icon-blue"><i class="bi bi-shield-check"></i></span>
                        <div class="stride-stat-copy"><span>Jumlah Peranan</span><strong><?= number_format($totalRoles) ?></strong></div>
                    </article>
                    <article class="stride-stat-card">
                        <span class="stride-stat-icon stride-stat-icon-pink"><i class="bi bi-shield-lock"></i></span>
                        <div class="stride-stat-copy"><span>Jumlah Kebenaran</span><strong><?= number_format($totalPermissions) ?></strong></div>
                    </article>
                    <article class="stride-stat-card">
                        <span class="stride-stat-icon stride-stat-icon-green"><i class="bi bi-check2-circle"></i></span>
                        <div class="stride-stat-copy"><span>Peranan Digunakan</span><strong><?= number_format($rolesInUse) ?></strong></div>
                    </article>
                    <article class="stride-stat-card">
                        <span class="stride-stat-icon stride-stat-icon-yellow"><i class="bi bi-people"></i></span>
                        <div class="stride-stat-copy"><span>Akaun Berdaftar</span><strong><?= number_format($totalAccounts) ?></strong></div>
                    </article>
                </section>

                <section class="stride-card stride-panel" aria-label="Senarai peranan pengguna">
                    <div class="settings-toolbar">
                        <form method="get" class="settings-filters">
                            <label class="stride-search-box settings-search">
                                <span class="visually-hidden">Cari peranan</span>
                                <i class="bi bi-search" aria-hidden="true"></i>
                                <input type="search" name="search" value="<?= stride_escape($search) ?>" placeholder="Cari nama peranan atau penerangan...">
                            </label>
                            <?php if ($search !== ''): ?>
                                <a class="settings-reset" href="roles.php">Set semula</a>
                            <?php endif; ?>
                        </form>
                        <button class="btn btn-stride settings-add-button" type="button" data-bs-toggle="modal" data-bs-target="#roleModal" data-new-role>
                            <i class="bi bi-plus-lg"></i> Tambah Peranan
                        </button>
                    </div>

                    <div class="stride-table-container stride-table-wrap-flush">
                        <table class="stride-table stride-table-compact settings-roles-table">
                            <thead>
                                <tr>
                                    <th>Bil.</th>
                                    <th>Nama Peranan</th>
                                    <th>Penerangan</th>
                                    <th>Bilangan Akaun</th>
                                    <th>Bilangan Kebenaran</th>
                                    <th>Tindakan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($roles): ?>
                                    <?php foreach ($roles as $index => $roleRow): ?>
                                        <?php
                                        $roleId = (int) $roleRow['role_id'];
                                        $accountCount = (int) $roleRow['account_count'];
                                        $assignedPerms = $rolePermissionMap[$roleId] ?? [];
                                        $canDelete = ($roleId !== 1 && $accountCount === 0);
                                        ?>
                                        <tr>
                                            <td><?= $index + 1 ?></td>
                                            <td><strong><?= stride_escape($roleRow['role_name']) ?></strong></td>
                                            <td class="settings-desc-cell"><?= stride_escape($roleRow['description'] ?: '—') ?></td>
                                            <td><?= number_format($accountCount) ?></td>
                                            <td><?= number_format((int) $roleRow['permission_count']) ?></td>
                                            <td>
                                                <div class="stride-table-actions">
                                                    <button
                                                        class="stride-table-action stride-table-action-edit"
                                                        type="button"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#roleModal"
                                                        data-edit-role
                                                        data-role-id="<?= $roleId ?>"
                                                        data-role-name="<?= stride_escape($roleRow['role_name']) ?>"
                                                        data-description="<?= stride_escape($roleRow['description'] ?? '') ?>"
                                                        data-permissions="<?= stride_escape(json_encode($assignedPerms)) ?>"
                                                        aria-label="Sunting <?= stride_escape($roleRow['role_name']) ?>"
                                                    >
                                                        <i class="bi bi-pencil"></i>
                                                    </button>
                                                    <?php if ($canDelete): ?>
                                                        <form class="stride-table-delete-form" method="post">
                                                            <input type="hidden" name="csrf_token" value="<?= stride_escape(stride_csrf_token()) ?>">
                                                            <input type="hidden" name="action" value="delete">
                                                            <input type="hidden" name="role_id" value="<?= $roleId ?>">
                                                            <button
                                                                class="stride-table-action stride-table-action-delete"
                                                                type="submit"
                                                                data-delete-trigger
                                                                data-primary="<?= stride_escape($roleRow['role_name']) ?>"
                                                                data-secondary="<?= stride_escape($roleRow['description'] ?: 'Tiada penerangan') ?>"
                                                                aria-label="Padam <?= stride_escape($roleRow['role_name']) ?>"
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
                                    <tr><td colspan="6" class="stride-empty-cell">Tiada peranan ditemui.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <footer class="stride-table-footer">
                        <span>Menunjukkan <?= number_format(count($roles)) ?> peranan</span>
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
<div class="modal fade settings-modal" id="roleModal" tabindex="-1" aria-labelledby="roleModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form method="post" id="roleForm">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="roleModalTitle">Tambah Peranan Baharu</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= stride_escape(stride_csrf_token()) ?>">
                    <input type="hidden" name="action" id="roleAction" value="create">
                    <input type="hidden" name="role_id" id="roleId" value="">

                    <div class="mb-3">
                        <label class="form-label" for="roleName">Nama Peranan <span class="text-danger">*</span></label>
                        <input class="form-control stride-form-control" type="text" name="role_name" id="roleName" maxlength="100" required placeholder="Contoh: Pegawai HR">
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="roleDescription">Penerangan</label>
                        <textarea class="form-control stride-form-control" name="description" id="roleDescription" rows="2" maxlength="1000" placeholder="Nyatakan skop tugas atau tujuan peranan ini..."></textarea>
                    </div>

                    <div>
                        <label class="form-label">Kebenaran Modul</label>
                        <?php if ($permissions): ?>
                            <div class="settings-permission-grid">
                                <?php foreach ($permissions as $perm): ?>
                                    <?php $permDisplayName = $permissionLabels[$perm['permission_name']] ?? $perm['permission_name']; ?>
                                    <label class="settings-permission-item">
                                        <input type="checkbox" name="permissions[]" value="<?= (int) $perm['permission_id'] ?>">
                                        <div>
                                            <strong><?= stride_escape($permDisplayName) ?></strong>
                                            <?php if (!empty($perm['description'])): ?>
                                                <small><?= stride_escape($perm['description']) ?></small>
                                            <?php endif; ?>
                                        </div>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="stride-alert stride-alert-info mb-0">
                                Senarai kebenaran belum diisi dalam jadual <code>permissions</code>.
                            </div>
                        <?php endif; ?>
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
    <h2 id="settingsDeleteTitle">Sahkan Padam Peranan</h2>
    <p id="settingsDeleteDescription">Adakah anda pasti ingin memadam peranan berikut?</p>
    <dl class="stride-notice-record">
        <div><dt>Nama Peranan</dt><dd data-delete-detail="primary"></dd></div>
        <div><dt>Penerangan</dt><dd data-delete-detail="secondary"></dd></div>
    </dl>
    <div class="stride-notice-actions">
        <button class="btn btn-stride-outline" type="button" data-delete-cancel><i class="bi bi-x-lg"></i> Batal</button>
        <button class="btn btn-stride-danger" id="confirmSettingsDelete" type="button"><i class="bi bi-trash3"></i> Padam</button>
    </div>
</dialog>
<?php endif; ?>

<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>
