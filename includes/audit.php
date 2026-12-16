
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
