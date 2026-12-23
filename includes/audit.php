
<?php

/**
 * ==========================================
 * HR STRIDE - AUDIT TRAIL FUNCTIONS
 * ==========================================
 */

/**
 * Rekod aktiviti pengguna dalam audit_logs.
 *
 * @param PDO    $pdo
 * @param string $action
 * @param string $tableName
 * @param int|null $recordId
 * @param array|null $oldValues
 * @param array|null $newValues
 * @param int|null $affectedStaffId
 */

function stride_audit_log(
    PDO $pdo,
    string $action,
    string $tableName,
    ?int $recordId = null,
    ?array $oldValues = null,
    ?array $newValues = null,
    ?int $affectedStaffId = null
) {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        throw new RuntimeException('Session belum dimulakan.');
    }

    $userId = $_SESSION['user_id'] ?? null;

    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;

    $sql = "
        INSERT INTO audit_logs (
            user_id,
            affected_staff_id,
            action,
            table_name,
            record_id,
            old_values,
            new_values,
            ip_address,
            created_at
        ) VALUES (
            :user_id,
            :affected_staff_id,
            :action,
            :table_name,
            :record_id,
            :old_values,
            :new_values,
            :ip_address,
            NOW()
        )
    ";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':user_id' => $userId,
        ':affected_staff_id' => $affectedStaffId,
        ':action' => strtoupper($action),
        ':table_name' => $tableName,
        ':record_id' => $recordId,
        ':old_values' => $oldValues !== null
            ? json_encode($oldValues, JSON_UNESCAPED_UNICODE)
            : null,
        ':new_values' => $newValues !== null
            ? json_encode($newValues, JSON_UNESCAPED_UNICODE)
            : null,
        ':ip_address' => $ipAddress
    ]);
}

/**
 * Rekod audit secara selamat tanpa mengganggu transaksi/aliran utama jika jadual audit belum sedia.
 */
function stride_try_audit_log(
    PDO $pdo,
    string $action,
    string $tableName,
    ?int $recordId = null,
    ?array $oldValues = null,
    ?array $newValues = null,
    ?int $affectedStaffId = null
): void {
    try {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }
        stride_audit_log($pdo, $action, $tableName, $recordId, $oldValues, $newValues, $affectedStaffId);
    } catch (Throwable $exception) {
        error_log('Audit log warning: ' . $exception->getMessage());
    }
}

/**
 * Ambil sejarah tindakan bagi satu rekod tertentu daripada audit_logs.
 */
function stride_get_record_audit_history(PDO $pdo, string $tableName, int $recordId, int $limit = 10): array
{
    if ($recordId <= 0 || $tableName === '') {
        return [];
    }

    try {
        $stmt = $pdo->prepare(
            'SELECT al.log_id, al.action, al.created_at, al.old_values, al.new_values, u.username
             FROM audit_logs al
             LEFT JOIN users u ON al.user_id = u.user_id
             WHERE al.table_name = :table_name
               AND al.record_id = :record_id
             ORDER BY al.created_at DESC, al.log_id DESC
             LIMIT :limit'
        );
        $stmt->bindValue(':table_name', $tableName);
        $stmt->bindValue(':record_id', $recordId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $exception) {
        return [];
    }
}

/**
 * Tukar nama jadual pangkalan data kepada nama modul yang mudah difahami.
 */
function stride_get_audit_module_label(?string $tableName): string
{
    static $moduleMap = null;

    if ($moduleMap === null) {
        $moduleMap = [
            'staff_retirement' => 'Pegawai Bersara',
            'staff_service_changes' => 'Perubahan Perkhidmatan',
            'position_establishments' => 'Kekosongan Jawatan',
            'positions' => 'Kekosongan Jawatan',
            'staff_promotion_history' => 'Kenaikan Pangkat',
            'staff' => 'Maklumat Pekerja',
            'staff_service' => 'Maklumat Pekerja',
            'staff_placement' => 'Maklumat Pekerja',
            'users' => 'Tetapan — Pengguna',
            'roles' => 'Tetapan — Peranan & Akses',
            'role_permissions' => 'Tetapan — Peranan & Akses',
            'permissions' => 'Tetapan — Peranan & Akses',
            'system_settings' => 'Tetapan — Sistem'
        ];

        $masterTablesFile = dirname(__DIR__) . '/modules/settings/includes/master_tables.php';
        if (is_file($masterTablesFile)) {
            $masterTables = require $masterTablesFile;
            if (is_array($masterTables)) {
                foreach ($masterTables as $tblKey => $meta) {
                    $moduleMap[$tblKey] = 'Tetapan — Data Induk (' . ($meta['label'] ?? $tblKey) . ')';
                }
            }
        }
    }

    $key = (string) ($tableName ?? '');
    if ($key === '') {
        return '—';
    }

    return $moduleMap[$key] ?? $key;
}

/**
 * Tukar kunci ID dan nilai mentah audit kepada label dan nama sebenar yang mudah difahami.
 */
function stride_format_audit_values(PDO $pdo, array $values): array
{
    static $lookupCache = [];

    $fieldLabels = [
        'staff_id' => 'Pegawai',
        'cawangan_id' => 'Cawangan',
        'bahagian_id' => 'Bahagian',
        'unit_id' => 'Unit',
        'lokasi_penempatan_id' => 'Lokasi Penempatan',
        'jenis_rekod_id' => 'Jenis Rekod',
        'change_type_id' => 'Jenis Perubahan',
        'role_id' => 'Peranan',
        'gred_id' => 'Gred',
        'previous_grade_id' => 'Gred Terdahulu',
        'new_grade_id' => 'Gred Baharu',
        'kategori_pegawai_id' => 'Kategori Pegawai',
        'kategori_perjawatan_id' => 'Kategori Perjawatan',
        'status_aktif' => 'Status',
        'permissions' => 'Kebenaran Modul',
        'tarikh_bersara' => 'Tarikh Bersara',
        'effective_date' => 'Tarikh Berkuat Kuasa',
        'status_pemantauan' => 'Status Pemantauan',
        'account_status' => 'Status Akaun'
    ];

    $lookupQueries = [
        'cawangan_id' => 'SELECT nama_cawangan FROM cawangan WHERE cawangan_id = :id LIMIT 1',
        'bahagian_id' => 'SELECT nama_bahagian FROM bahagian WHERE bahagian_id = :id LIMIT 1',
        'unit_id' => 'SELECT nama_unit FROM unit WHERE unit_id = :id LIMIT 1',
        'lokasi_penempatan_id' => 'SELECT nama_lokasi FROM lokasi_penempatan WHERE lokasi_penempatan_id = :id LIMIT 1',
        'jenis_rekod_id' => 'SELECT nama_jenis_rekod FROM ref_jenis_rekod_persaraan WHERE jenis_rekod_id = :id LIMIT 1',
        'change_type_id' => 'SELECT change_type_name FROM ref_staff_change_types WHERE change_type_id = :id LIMIT 1',
        'role_id' => 'SELECT role_name FROM roles WHERE role_id = :id LIMIT 1',
        'staff_id' => 'SELECT full_name FROM staff WHERE staff_id = :id LIMIT 1',
        'gred_id' => 'SELECT gred_code FROM gred WHERE gred_id = :id LIMIT 1',
        'previous_grade_id' => 'SELECT gred_code FROM gred WHERE gred_id = :id LIMIT 1',
        'new_grade_id' => 'SELECT gred_code FROM gred WHERE gred_id = :id LIMIT 1',
        'kategori_pegawai_id' => 'SELECT nama_kategori FROM kategori_pegawai WHERE kategori_pegawai_id = :id LIMIT 1',
        'kategori_perjawatan_id' => 'SELECT nama_kategori FROM kategori_perjawatan WHERE kategori_perjawatan_id = :id LIMIT 1'
    ];

    $formatted = [];
    foreach ($values as $rawKey => $value) {
        $key = (string) $rawKey;
        $label = $fieldLabels[$key] ?? ucwords(str_replace('_', ' ', $key));

        if ($value === null || $value === '') {
            $displayValue = '—';
        } elseif ($key === 'status_aktif') {
            $displayValue = ((int) $value === 1) ? 'Aktif' : 'Tidak Aktif';
        } elseif ($key === 'permissions' && is_array($value)) {
            $permNames = [];
            foreach ($value as $permId) {
                $idInt = (int) $permId;
                if (!isset($lookupCache['permission_id'][$idInt])) {
                    try {
                        $pStmt = $pdo->prepare('SELECT permission_name FROM permissions WHERE permission_id = :id LIMIT 1');
                        $pStmt->execute(['id' => $idInt]);
                        $lookupCache['permission_id'][$idInt] = $pStmt->fetchColumn() ?: ('#' . $idInt);
                    } catch (Throwable $e) {
                        $lookupCache['permission_id'][$idInt] = '#' . $idInt;
                    }
                }
                $permNames[] = $lookupCache['permission_id'][$idInt];
            }
            $displayValue = $permNames ? implode(', ', $permNames) : '—';
        } elseif (isset($lookupQueries[$key]) && is_numeric($value)) {
            $idInt = (int) $value;
            if (!isset($lookupCache[$key][$idInt])) {
                try {
                    $stmt = $pdo->prepare($lookupQueries[$key]);
                    $stmt->execute(['id' => $idInt]);
                    $resolved = $stmt->fetchColumn();
                    $lookupCache[$key][$idInt] = ($resolved !== false && $resolved !== '') ? (string) $resolved : (string) $idInt;
                } catch (Throwable $e) {
                    $lookupCache[$key][$idInt] = (string) $idInt;
                }
            }
            $displayValue = $lookupCache[$key][$idInt];
        } elseif (is_bool($value)) {
            $displayValue = $value ? 'Ya' : 'Tidak';
        } elseif (is_array($value)) {
            $displayValue = json_encode($value, JSON_UNESCAPED_UNICODE);
        } else {
            $displayValue = (string) $value;
        }

        $formatted[] = [
            'label' => $label,
            'value' => $displayValue
        ];
    }

    return $formatted;
}
