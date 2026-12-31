
<?php

require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/../../../includes/functions.php';

$staffId = 18;

try {

    // 1. Kira kelayakan pegawai.
    $result = stride_calculate_staff_eligibility(
        $pdo,
        $staffId
    );

    echo '<h3>Keputusan Pengiraan</h3>';
    echo '<pre>';

    print_r($result);

    echo '</pre>';

    // 2. Simpan keputusan ke database.
    if ($result['status'] === 'Berjaya dikira') {

        $savedCount = stride_save_eligibility_tracking(
            $pdo,
            $result
        );

        echo '<h3>Proses Simpan</h3>';

        echo 'Jumlah laluan diproses: ' . $savedCount;

    }

} catch (Throwable $e) {

    echo '<h3>Ralat</h3>';

    echo '<pre>';
    echo htmlspecialchars(
        $e->getMessage(),
        ENT_QUOTES,
        'UTF-8'
    );
    echo '</pre>';
}
