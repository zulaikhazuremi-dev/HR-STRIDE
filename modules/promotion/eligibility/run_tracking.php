
<?php

require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/functions.php';

if (PHP_SAPI !== 'cli') {
    require_once __DIR__ . '/../../../auth/auth_check.php';

    if (
        !isset($_SESSION['user_id']) ||
        !isset($_SESSION['role_id']) ||
        (int) $_SESSION['role_id'] !== 1
    ) {
        http_response_code(403);
        exit('Akses tidak dibenarkan.');
    }
}

$stmt = $pdo->query("
    SELECT staff_id
    FROM staff
    WHERE is_active = 1
      AND kategori_pegawai_id IN (2, 3)
    ORDER BY staff_id
");

$staffIds = $stmt->fetchAll(PDO::FETCH_COLUMN);

$success = 0;
$failed = 0;
$results = [];

foreach ($staffIds as $staffId) {

    try {

        $calculation = stride_calculate_staff_eligibility(
            $pdo,
            (int) $staffId
        );

        if ($calculation['status'] !== 'Berjaya dikira') {
            $failed++;

            $results[] = [
                'staff_id' => $staffId,
                'status' => $calculation['status']
            ];

            continue;
        }

        $count = stride_save_eligibility_tracking(
            $pdo,
            $calculation
        );

        $success++;

        $results[] = [
            'staff_id' => $staffId,
            'status' => 'Berjaya',
            'routes_processed' => $count
        ];

    } catch (Throwable $e) {

        $failed++;

        $results[] = [
            'staff_id' => $staffId,
            'status' => 'Gagal',
            'message' => $e->getMessage()
        ];
    }
}



echo json_encode([
    'total_staff' => count($staffIds),
    'success' => $success,
    'failed' => $failed,
    'results' => $results
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
