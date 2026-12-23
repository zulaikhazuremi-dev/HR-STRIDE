<?php
// Bar navigasi tab bagi semua halaman Modul Tetapan dan Sejarah Audit
$tabsBaseUrl = function_exists('stride_base_url') ? stride_base_url() : '';
$isAdminUser = ((int) ($_SESSION['role_id'] ?? 0) === 1);
$settingsTabs = [
    ['key' => 'settings', 'label' => 'Ringkasan', 'url' => $tabsBaseUrl . '/modules/settings/index.php', 'icon' => 'bi-grid', 'admin' => false],
    ['key' => 'settings-users', 'label' => 'Pengguna', 'url' => $tabsBaseUrl . '/modules/settings/users.php', 'icon' => 'bi-people', 'admin' => true],
    ['key' => 'settings-roles', 'label' => 'Peranan', 'url' => $tabsBaseUrl . '/modules/settings/roles.php', 'icon' => 'bi-shield-check', 'admin' => true],
    ['key' => 'settings-master', 'label' => 'Data Induk', 'url' => $tabsBaseUrl . '/modules/settings/master_data.php', 'icon' => 'bi-database', 'admin' => true],
    ['key' => 'settings-system', 'label' => 'Tetapan Sistem', 'url' => $tabsBaseUrl . '/modules/settings/system.php', 'icon' => 'bi-sliders', 'admin' => false],
    ['key' => 'audit', 'label' => 'Sejarah Audit', 'url' => $tabsBaseUrl . '/modules/audit/index.php', 'icon' => 'bi-clock-history', 'admin' => true]
];
?>
<nav class="settings-tabs" aria-label="Navigasi Tetapan">
    <?php foreach ($settingsTabs as $tab): ?>
        <?php if ($tab['admin'] && !$isAdminUser) {
            continue;
        } ?>
        <?php $isActiveTab = (($currentPage ?? '') === $tab['key']); ?>
        <a class="settings-tab <?= $isActiveTab ? 'is-active' : '' ?>" href="<?= stride_escape($tab['url']) ?>" <?= $isActiveTab ? 'aria-current="page"' : '' ?>>
            <i class="bi <?= stride_escape($tab['icon']) ?>"></i>
            <span><?= stride_escape($tab['label']) ?></span>
        </a>
    <?php endforeach; ?>
</nav>
