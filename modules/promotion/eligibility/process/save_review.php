
<?php

require_once __DIR__ . '/../../../../auth/auth_check.php';
require_once __DIR__ . '/../../../../config/database.php';
require_once __DIR__ . '/../../../../includes/functions.php';
require_once __DIR__ . '/../../../../includes/audit.php';

// Pastikan request menggunakan POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php');
    exit;
}

$csrfToken = $_POST['csrf_token'] ?? '';

if (!hash_equals(stride_csrf_token(), $csrfToken)) {
    header('Location: ../view.php?id=' . (int) ($_POST['tracking_id'] ?? 0) . '&review=invalid_token');
    exit;
}

// Ambil input
$trackingId = filter_input(INPUT_POST, 'tracking_id', FILTER_VALIDATE_INT);
$reviewStatus = trim($_POST['review_status'] ?? '');
$catatan = trim($_POST['catatan'] ?? '');

$allowedStatuses = [
    'Disahkan',
    'Perlu Pembetulan',
    'Tidak Dapat Disahkan'
];

// Validasi input
if (!$trackingId || !in_array($reviewStatus, $allowedStatuses, true)) {
    header('Location: ../index.php?error=invalid_input');
    exit;
}

$userId = (int) $_SESSION['user_id'];

try {
    // Pastikan rekod tracking wujud
    $stmt = $pdo->prepare("
        SELECT tracking_id, staff_id
        FROM promotion_eligibility_tracking
        WHERE tracking_id = :tracking_id
        LIMIT 1
    ");

    $stmt->execute([
        ':tracking_id' => $trackingId
    ]);

    $tracking = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$tracking) {
        header('Location: ../index.php?error=record_not_found');
        exit;
    }

    $pdo->beginTransaction();

    // Simpan rekod semakan HR
    $stmt = $pdo->prepare("
        INSERT INTO promotion_eligibility_reviews (
            tracking_id,
            review_status,
            catatan,
            reviewed_by
        ) VALUES (
            :tracking_id,
            :review_status,
            :catatan,
            :reviewed_by
        )
    ");

    $stmt->execute([
        ':tracking_id' => $trackingId,
        ':review_status' => $reviewStatus,
        ':catatan' => $catatan !== '' ? $catatan : null,
        ':reviewed_by' => $userId
    ]);

    $reviewId = (int) $pdo->lastInsertId();

    // Rekod audit
    stride_audit_log(
        $pdo,
        'CREATE',
        'promotion_eligibility_reviews',
        $reviewId,
        null,
        [
            'tracking_id' => $trackingId,
            'review_status' => $reviewStatus,
            'catatan' => $catatan
        ],
        (int) $tracking['staff_id']
    );

    $pdo->commit();

    header('Location: ../view.php?id=' . $trackingId . '&review=success');
    exit;

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Promotion eligibility review error: ' . $e->getMessage());

    header('Location: ../view.php?id=' . $trackingId . '&review=error');
    exit;
}
