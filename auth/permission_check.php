<?php

/**
 * ==========================================
 * HR STRIDE - SEMAKAN HAK AKSES PENGGUNA
 * ==========================================
 */

/**
 * Senarai label paparan mesra pengguna bagi setiap kod kebenaran modul.
 */
function stride_get_permission_labels(): array
{
    return [
        'dashboard.view' => 'Dashboard',
        'staff.view' => 'Maklumat Pegawai (Lihat)',
        'staff.manage' => 'Maklumat Pegawai (Urus)',
        'promotion.manage' => 'Kenaikan Pangkat',
        'retirement.manage' => 'Pegawai Bersara',
        'service_changes.manage' => 'Perubahan Perkhidmatan',
        'vacancy.manage' => 'Kekosongan Jawatan',
        'reports.view' => 'Laporan',
        'settings.manage' => 'Tetapan',
        'audit.view' => 'Sejarah Audit Trail'
    ];
}

/**
 * Ambil semua kod kebenaran yang diberikan kepada sesuatu peranan.
 */
function stride_get_role_permissions(PDO $pdo, int $roleId): array
{
    static $cache = [];

    if ($roleId <= 0) {
        return [];
    }

    if (isset($cache[$roleId])) {
        return $cache[$roleId];
    }

    $stmt = $pdo->prepare(
        'SELECT p.permission_name
         FROM role_permissions AS rp
         INNER JOIN permissions AS p ON p.permission_id = rp.permission_id
         WHERE rp.role_id = :role_id'
    );
    $stmt->execute(['role_id' => $roleId]);
    $cache[$roleId] = $stmt->fetchAll(PDO::FETCH_COLUMN);

    return $cache[$roleId];
}

/**
 * Semak sama ada pengguna semasa mempunyai kebenaran tertentu.
 */
function stride_has_permission(PDO $pdo, string $permissionName): bool
{
    $roleId = (int) ($_SESSION['role_id'] ?? 0);
    if ($roleId === 1) {
        return true;
    }

    return in_array($permissionName, stride_get_role_permissions($pdo, $roleId), true);
}

/**
 * Sekat capaian dengan status 403 sekiranya pengguna tidak mempunyai kebenaran.
 */
function stride_require_permission(PDO $pdo, string $permissionName): void
{
    if (!stride_has_permission($pdo, $permissionName)) {
        http_response_code(403);
        exit('Akses ditolak. Anda tidak mempunyai kebenaran untuk mengakses halaman ini.');
    }
}
