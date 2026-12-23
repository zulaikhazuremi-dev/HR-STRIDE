<?php

// ========================================
// MODUL TETAPAN - TETAPAN SISTEM & AKAUN SAYA
// ========================================

require_once dirname(__DIR__, 2) . '/auth/auth_check.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/config/database.php';
require_once dirname(__DIR__, 2) . '/auth/permission_check.php';
require_once dirname(__DIR__, 2) . '/includes/audit.php';

$pageTitle = 'Tetapan Sistem';
$currentPage = 'settings-system';
$breadcrumbs = [
    ['label' => 'Tetapan', 'url' => 'index.php'],
    ['label' => 'Tetapan Sistem']
];
$pageCSS = ['settings.css'];
$pageJS = [];

$currentUserId = (int) ($_SESSION['user_id'] ?? 0);
$currentRoleId = (int) ($_SESSION['role_id'] ?? 0);
$isAdmin = ($currentRoleId === 1);

$flash = $_SESSION['settings_system_flash'] ?? '';
$flashType = $_SESSION['settings_system_flash_type'] ?? 'success';
unset($_SESSION['settings_system_flash'], $_SESSION['settings_system_flash_type']);

$flashClasses = [
    'success' => 'stride-alert-success',
    'error' => 'stride-alert-danger',
    'info' => 'stride-alert-info'
];
$flashClass = $flashClasses[$flashType] ?? $flashClasses['info'];

// ========================================
// 1. PROSES BORANG (TUKAR KATA LALUAN / INFO SISTEM)
// ========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!stride_verify_csrf($_POST['csrf_token'] ?? null)) {
        $_SESSION['settings_system_flash'] = 'Sesi borang tidak sah. Sila muat semula halaman dan cuba lagi.';
        $_SESSION['settings_system_flash_type'] = 'error';
        header('Location: system.php');
        exit;
    }

    $action = (string) ($_POST['action'] ?? 'change_password');

    try {
        if ($action === 'change_password') {
            $currentPassword = (string) ($_POST['current_password'] ?? '');
            $newPassword = (string) ($_POST['new_password'] ?? '');
            $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

            if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
                throw new RuntimeException('Sila lengkapkan semua medan kata laluan.');
            }
            if (stride_text_length($newPassword) < 6) {
                throw new RuntimeException('Kata laluan baharu mestilah sekurang-kurangnya 6 aksara.');
            }
            if ($newPassword !== $confirmPassword) {
                throw new RuntimeException('Pengesahan kata laluan baharu tidak sepadan.');
            }
            if ($newPassword === $currentPassword) {
                throw new RuntimeException('Kata laluan baharu mestilah berbeza daripada kata laluan semasa.');
            }

            $userStmt = $pdo->prepare('SELECT user_id, password, staff_id FROM users WHERE user_id = :user_id LIMIT 1');
            $userStmt->execute(['user_id' => $currentUserId]);
            $userRow = $userStmt->fetch(PDO::FETCH_ASSOC);

            if (!$userRow || !password_verify($currentPassword, $userRow['password'])) {
                throw new RuntimeException('Kata laluan semasa tidak tepat.');
            }

            $updateStmt = $pdo->prepare('UPDATE users SET password = :password WHERE user_id = :user_id');
            $updateStmt->execute([
                'password' => password_hash($newPassword, PASSWORD_DEFAULT),
                'user_id' => $currentUserId
            ]);

            stride_try_audit_log(
                $pdo,
                'UPDATE',
                'users',
                $currentUserId,
                null,
                ['password_changed' => true],
                !empty($userRow['staff_id']) ? (int) $userRow['staff_id'] : null
            );

            $_SESSION['settings_system_flash'] = 'Kata laluan akaun anda berjaya dikemaskini.';
            $_SESSION['settings_system_flash_type'] = 'success';
        } elseif ($action === 'update_system') {
            if (!$isAdmin) {
                throw new RuntimeException('Hanya Admin dibenarkan mengemaskini maklumat sistem.');
            }

            $values = [
                'organization_name' => trim((string) ($_POST['organization_name'] ?? '')),
                'system_name' => trim((string) ($_POST['system_name'] ?? '')),
                'contact_email' => trim((string) ($_POST['contact_email'] ?? '')),
                'default_retirement_age' => trim((string) ($_POST['default_retirement_age'] ?? '60')),
                'retirement_notice_months' => trim((string) ($_POST['retirement_notice_months'] ?? '12'))
            ];

            if ($values['organization_name'] === '' || stride_text_length($values['organization_name']) > 200) {
                throw new RuntimeException('Nama organisasi wajib diisi (maksimum 200 aksara).');
            }
            if ($values['system_name'] === '' || stride_text_length($values['system_name']) > 100) {
                throw new RuntimeException('Nama sistem wajib diisi (maksimum 100 aksara).');
            }
            if ($values['contact_email'] !== '' && (!filter_var($values['contact_email'], FILTER_VALIDATE_EMAIL) || stride_text_length($values['contact_email']) > 150)) {
                throw new RuntimeException('Format e-mel rasmi tidak sah.');
            }

            $retirementAge = filter_var($values['default_retirement_age'], FILTER_VALIDATE_INT);
            if (!$retirementAge || $retirementAge < 50 || $retirementAge > 70) {
                throw new RuntimeException('Umur persaraan lalai mesti antara 50 hingga 70 tahun.');
            }
            $noticeMonths = filter_var($values['retirement_notice_months'], FILTER_VALIDATE_INT);
            if (!$noticeMonths || $noticeMonths < 1 || $noticeMonths > 36) {
                throw new RuntimeException('Tempoh notis bakal bersara mesti antara 1 hingga 36 bulan.');
            }

            $values['default_retirement_age'] = (string) $retirementAge;
            $values['retirement_notice_months'] = (string) $noticeMonths;

            $oldSettings = stride_get_system_settings($pdo);

            $pdo->beginTransaction();
            $upsert = $pdo->prepare(
                'INSERT INTO system_settings (setting_key, setting_value, setting_group, updated_by)
                 VALUES (:setting_key, :setting_value, :setting_group, :updated_by)
                 ON DUPLICATE KEY UPDATE
                    setting_value = VALUES(setting_value),
                    updated_by = VALUES(updated_by)'
            );
            foreach ($values as $key => $val) {
                $group = in_array($key, ['default_retirement_age', 'retirement_notice_months'], true) ? 'hr_policy' : 'general';
                $upsert->execute([
                    'setting_key' => $key,
                    'setting_value' => $val,
                    'setting_group' => $group,
                    'updated_by' => $currentUserId ?: null
                ]);
            }
            $pdo->commit();

            stride_try_audit_log($pdo, 'UPDATE', 'system_settings', null, $oldSettings, $values);

            $_SESSION['settings_system_flash'] = 'Maklumat sistem berjaya dikemaskini.';
            $_SESSION['settings_system_flash_type'] = 'success';
        } else {
            throw new RuntimeException('Tindakan tidak sah.');
        }
    } catch (RuntimeException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $_SESSION['settings_system_flash'] = $exception->getMessage();
        $_SESSION['settings_system_flash_type'] = 'error';
    } catch (PDOException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Settings system error: ' . $exception->getMessage());
        $_SESSION['settings_system_flash'] = 'Perubahan gagal disimpan. Sila cuba lagi.';
        $_SESSION['settings_system_flash_type'] = 'error';
    }

    header('Location: system.php');
    exit;
}

// ========================================
// 2. MUAT MAKLUMAT AKAUN LOG MASUK & INFO SISTEM
// ========================================
$account = null;
$userPermissions = [];
$permissionLabels = stride_get_permission_labels();
$lastUpdated = '';
$settings = stride_get_system_settings($pdo, $lastUpdated);

try {
    $accStmt = $pdo->prepare(
        'SELECT u.user_id, u.username, u.account_status, u.last_login,
                r.role_id, r.role_name, r.description AS role_description,
                s.staff_code, s.no_jabatan, s.full_name, s.jawatan, s.email, s.phone_number,
                g.gred_code
         FROM users u
         LEFT JOIN roles r ON r.role_id = u.role_id
         LEFT JOIN staff s ON s.staff_id = u.staff_id
         LEFT JOIN gred g ON g.gred_id = s.gred_id
         WHERE u.user_id = :user_id
         LIMIT 1'
    );
    $accStmt->execute(['user_id' => $currentUserId]);
    $account = $accStmt->fetch(PDO::FETCH_ASSOC) ?: null;

    if ($currentRoleId === 1) {
        $userPermissions = array_keys($permissionLabels);
    } elseif ($currentRoleId > 0) {
        $userPermissions = stride_get_role_permissions($pdo, $currentRoleId);
    }
} catch (PDOException $exception) {
    error_log('Settings system load error: ' . $exception->getMessage());
}

$displayUsername = $account['username'] ?? ($_SESSION['username'] ?? '—');
$displayRole = $account['role_name'] ?? ($_SESSION['role_name'] ?? '—');
$displayStatus = strtolower((string) ($account['account_status'] ?? 'active')) === 'active' ? 'Aktif' : 'Tidak Aktif';
$displayLastLogin = !empty($account['last_login']) ? stride_format_date($account['last_login'], 'd/m/Y H:i') : 'Sesi Semasa';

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
                    <h1>TETAPAN SISTEM</h1>
                    <p>Maklumat akaun log masuk anda, keselamatan kata laluan dan info sistem HR STRIDE</p>
                </div>
            </header>

            <?php require __DIR__ . '/includes/tabs.php'; ?>

            <?php if ($flash !== ''): ?>
                <div class="stride-alert <?= $flashClass ?>" role="status"><?= stride_escape($flash) ?></div>
            <?php endif; ?>

            <section class="stride-stat-grid stride-stat-grid-four" aria-label="Ringkasan akaun log masuk">
                <article class="stride-stat-card">
                    <span class="stride-stat-icon stride-stat-icon-blue"><i class="bi bi-person-circle"></i></span>
                    <div class="stride-stat-copy"><span>Nama Pengguna</span><strong><?= stride_escape($displayUsername) ?></strong></div>
                </article>
                <article class="stride-stat-card">
                    <span class="stride-stat-icon stride-stat-icon-yellow"><i class="bi bi-shield-check"></i></span>
                    <div class="stride-stat-copy"><span>Peranan Akaun</span><strong><?= stride_escape($displayRole) ?></strong></div>
                </article>
                <article class="stride-stat-card">
                    <span class="stride-stat-icon stride-stat-icon-green"><i class="bi bi-check2-circle"></i></span>
                    <div class="stride-stat-copy"><span>Status Akaun</span><strong><?= stride_escape($displayStatus) ?></strong></div>
                </article>
                <article class="stride-stat-card">
                    <span class="stride-stat-icon stride-stat-icon-pink"><i class="bi bi-clock"></i></span>
                    <div class="stride-stat-copy"><span>Log Masuk Terakhir</span><strong><?= stride_escape($displayLastLogin) ?></strong></div>
                </article>
            </section>

            <div class="settings-overview-grid audit-diff-grid">
                <section class="stride-card stride-panel stride-settings-panel">
                    <header class="stride-settings-heading">
                        <div>
                            <h2><i class="bi bi-person-badge"></i> Akaun Saya</h2>
                            <p>Maklumat pengguna dan pegawai yang sedang log masuk.</p>
                        </div>
                    </header>
                    <dl class="settings-summary-list">
                        <div><dt>Nama Penuh</dt><dd><?= stride_escape($account['full_name'] ?? '—') ?></dd></div>
                        <div><dt>No. Jabatan / Kod</dt><dd><?= stride_escape(($account['no_jabatan'] ?? '') !== '' ? $account['no_jabatan'] : ($account['staff_code'] ?? '—')) ?></dd></div>
                        <div><dt>Jawatan &amp; Gred</dt><dd><?= stride_escape(trim(($account['jawatan'] ?? '') . (!empty($account['gred_code']) ? ' (' . $account['gred_code'] . ')' : '')) ?: '—') ?></dd></div>
                        <div><dt>E-mel</dt><dd><?= stride_escape($account['email'] ?? '—') ?></dd></div>
                        <div><dt>No. Telefon</dt><dd><?= stride_escape($account['phone_number'] ?? '—') ?></dd></div>
                        <div><dt>Peranan Sistem</dt><dd><?= stride_escape($displayRole) ?></dd></div>
                    </dl>
                    <?php if ($userPermissions): ?>
                        <div class="settings-access-badges">
                            <span class="settings-detail-label">Modul Dibenarkan:</span>
                            <div class="settings-badge-wrap">
                                <?php foreach ($userPermissions as $permCode): ?>
                                    <span class="stride-badge stride-badge-info"><?= stride_escape($permissionLabels[$permCode] ?? $permCode) ?></span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </section>

                <section class="stride-card stride-panel stride-settings-panel">
                    <header class="stride-settings-heading">
                        <div>
                            <h2><i class="bi bi-key"></i> Tukar Kata Laluan</h2>
                            <p>Kemaskini kata laluan akaun anda sendiri.</p>
                        </div>
                    </header>
                    <form method="post" action="" class="settings-form-body">
                        <input type="hidden" name="csrf_token" value="<?= stride_escape(stride_csrf_token()) ?>">
                        <input type="hidden" name="action" value="change_password">

                        <div class="mb-3">
                            <label class="form-label" for="currentPassword">Kata Laluan Semasa <span class="text-danger">*</span></label>
                            <input class="form-control stride-form-control" type="password" id="currentPassword" name="current_password" required autocomplete="current-password">
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="newPassword">Kata Laluan Baharu <span class="text-danger">*</span></label>
                            <input class="form-control stride-form-control" type="password" id="newPassword" name="new_password" minlength="6" required autocomplete="new-password" placeholder="Minimum 6 aksara">
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="confirmPassword">Sahkan Kata Laluan Baharu <span class="text-danger">*</span></label>
                            <input class="form-control stride-form-control" type="password" id="confirmPassword" name="confirm_password" minlength="6" required autocomplete="new-password">
                        </div>

                        <div class="d-flex justify-content-end">
                            <button class="btn btn-stride" type="submit">
                                <i class="bi bi-shield-lock"></i> Kemaskini Kata Laluan
                            </button>
                        </div>
                    </form>
                </section>
            </div>

            <section class="stride-card stride-panel stride-settings-panel">
                <header class="stride-settings-heading">
                    <div>
                        <h2><i class="bi bi-info-circle"></i> Maklumat Sistem</h2>
                        <p>Maklumat asas persekitaran dan rujukan sistem HR STRIDE.</p>
                    </div>
                    <?php if ($isAdmin): ?>
                        <div class="settings-heading-actions">
                            <button class="btn btn-stride-outline" type="button" data-bs-toggle="modal" data-bs-target="#systemInfoModal">
                                <i class="bi bi-pencil"></i> Kemaskini Info
                            </button>
                        </div>
                    <?php endif; ?>
                </header>
                <div class="settings-form-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <span class="settings-detail-label">Nama Sistem</span>
                            <strong class="settings-detail-value"><?= stride_escape($settings['system_name']) ?></strong>
                        </div>
                        <div class="col-md-8">
                            <span class="settings-detail-label">Organisasi</span>
                            <strong class="settings-detail-value"><?= stride_escape($settings['organization_name']) ?></strong>
                        </div>
                        <div class="col-md-4">
                            <span class="settings-detail-label">E-mel Rasmi HR</span>
                            <strong class="settings-detail-value"><?= stride_escape($settings['contact_email'] ?: '—') ?></strong>
                        </div>
                        <div class="col-md-4">
                            <span class="settings-detail-label">Umur Persaraan Lalai</span>
                            <strong class="settings-detail-value"><?= (int) $settings['default_retirement_age'] ?> Tahun (Notis <?= (int) $settings['retirement_notice_months'] ?> Bulan)</strong>
                        </div>
                        <div class="col-md-4">
                            <span class="settings-detail-label">Zon Masa &amp; Persekitaran</span>
                            <strong class="settings-detail-value"><?= stride_escape(date_default_timezone_get()) ?> · PHP <?= stride_escape(PHP_VERSION) ?></strong>
                        </div>
                    </div>
                    <?php if ($lastUpdated !== ''): ?>
                        <p class="settings-help-text mt-3 mb-0">Info sistem dikemaskini pada <?= stride_escape(stride_format_date($lastUpdated, 'd/m/Y H:i')) ?></p>
                    <?php endif; ?>
                </div>
            </section>

            <div class="stride-form-actions settings-page-actions">
                <a class="btn btn-stride-outline" href="index.php">
                    <i class="bi bi-arrow-left"></i> Kembali
                </a>
            </div>
        </main>
    </div>
</div>

<?php if ($isAdmin): ?>
<div class="modal fade settings-modal" id="systemInfoModal" tabindex="-1" aria-labelledby="systemInfoModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="post" action="">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="systemInfoModalTitle">Kemaskini Maklumat Sistem</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= stride_escape(stride_csrf_token()) ?>">
                    <input type="hidden" name="action" value="update_system">

                    <div class="mb-3">
                        <label class="form-label" for="sysOrganizationName">Nama Organisasi <span class="text-danger">*</span></label>
                        <input class="form-control stride-form-control" type="text" id="sysOrganizationName" name="organization_name" maxlength="200" required value="<?= stride_escape($settings['organization_name']) ?>">
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label" for="sysName">Nama Sistem <span class="text-danger">*</span></label>
                            <input class="form-control stride-form-control" type="text" id="sysName" name="system_name" maxlength="100" required value="<?= stride_escape($settings['system_name']) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="sysEmail">E-mel Rasmi HR</label>
                            <input class="form-control stride-form-control" type="email" id="sysEmail" name="contact_email" maxlength="150" value="<?= stride_escape($settings['contact_email']) ?>">
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="sysRetAge">Umur Bersara Lalai (Tahun)</label>
                            <input class="form-control stride-form-control" type="number" id="sysRetAge" name="default_retirement_age" min="50" max="70" required value="<?= stride_escape($settings['default_retirement_age']) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="sysNoticeMonths">Notis Bakal Bersara (Bulan)</label>
                            <input class="form-control stride-form-control" type="number" id="sysNoticeMonths" name="retirement_notice_months" min="1" max="36" required value="<?= stride_escape($settings['retirement_notice_months']) ?>">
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
<?php endif; ?>

<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>
