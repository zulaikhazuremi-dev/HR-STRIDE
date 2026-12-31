
<?php

// Authentication
require_once __DIR__ . '/../../../auth/auth_check.php';

// Database connection
require_once __DIR__ . '/../../../config/database.php';

// Audit Trail
require_once __DIR__ . '/../../../includes/audit.php';

// Only allow POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php');
    exit;
}

// Validate CSRF Token
if (
    empty($_POST['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])
) {
    die('Invalid CSRF Token.');
}


// --------------------------------------------------
// 1. Get form data
// --------------------------------------------------

$staff_id = (int) ($_POST['staff_id'] ?? 0);

$promotion_type = trim($_POST['promotion_type'] ?? '');
$promotion_type = $promotion_type !== '' ? $promotion_type : null;

$previous_grade_id = !empty($_POST['previous_grade_id'])
    ? (int) $_POST['previous_grade_id']
    : null;

$new_grade_id = !empty($_POST['new_grade_id'])
    ? (int) $_POST['new_grade_id']
    : null;

$promotion_scheme = trim($_POST['promotion_scheme'] ?? '');
$promotion_scheme = $promotion_scheme !== '' ? $promotion_scheme : null;

$effective_date = $_POST['effective_date'] ?? '';
$effective_date = $effective_date !== '' ? $effective_date : null;

$reference_number = trim($_POST['reference_number'] ?? '');
$reference_number = $reference_number !== '' ? $reference_number : null;

$review_date = $_POST['review_date'] ?? '';
$review_date = $review_date !== '' ? $review_date : null;

$catatan = trim($_POST['catatan'] ?? '');
$catatan = $catatan !== '' ? $catatan : null;

$user_id = (int) $_SESSION['user_id'];


// Initial status
$proses_status = 'Belum Diambil Tindakan';


// --------------------------------------------------
// 2. Validate input
// --------------------------------------------------

if ($staff_id <= 0) {
    header('Location: ../create.php?error=staff');
    exit;
}

try {

    $pdo->beginTransaction();

    // Verify active staff
    $staffSql = "
        SELECT staff_id
        FROM staff
        WHERE staff_id = :staff_id
          AND is_active = 1
        LIMIT 1
    ";

    $staffStmt = $pdo->prepare($staffSql);
    $staffStmt->execute([
        ':staff_id' => $staff_id
    ]);

    if (!$staffStmt->fetch(PDO::FETCH_ASSOC)) {
        throw new Exception('Pegawai tidak sah atau tidak aktif.');
    }


    // --------------------------------------------------
    // 3. Insert promotion record
    // --------------------------------------------------

    $sql = "
        INSERT INTO staff_promotion_history (
            staff_id,
            promotion_type,
            previous_grade_id,
            new_grade_id,
            promotion_scheme,
            effective_date,
            reference_number,
            proses_status,
            review_date,
            catatan
        ) VALUES (
            :staff_id,
            :promotion_type,
            :previous_grade_id,
            :new_grade_id,
            :promotion_scheme,
            :effective_date,
            :reference_number,
            :proses_status,
            :review_date,
            :catatan
        )
    ";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':staff_id' => $staff_id,
        ':promotion_type' => $promotion_type,
        ':previous_grade_id' => $previous_grade_id,
        ':new_grade_id' => $new_grade_id,
        ':promotion_scheme' => $promotion_scheme,
        ':effective_date' => $effective_date,
        ':reference_number' => $reference_number,
        ':proses_status' => $proses_status,
        ':review_date' => $review_date,
        ':catatan' => $catatan
    ]);

    $promotionId = (int) $pdo->lastInsertId();


    // --------------------------------------------------
    // 4. Record initial status history
    // --------------------------------------------------

    $historySql = "
        INSERT INTO promotion_action_history (
            promotion_id,
            old_status,
            new_status,
            catatan,
            updated_by
        ) VALUES (
            :promotion_id,
            :old_status,
            :new_status,
            :catatan,
            :updated_by
        )
    ";

    $historyStmt = $pdo->prepare($historySql);

    $historyStmt->execute([
        ':promotion_id' => $promotionId,
        ':old_status' => null,
        ':new_status' => $proses_status,
        ':catatan' => 'Rekod kenaikan pangkat diwujudkan.',
        ':updated_by' => $user_id
    ]);



    // --------------------------------------------------
    // 5. Record Audit Trail
    // --------------------------------------------------

    stride_audit_log(
        $pdo,
        'CREATE',
        'staff_promotion_history',
        $promotionId,
        null,
        [
            'staff_id' => $staff_id,
            'promotion_type' => $promotion_type,
            'previous_grade_id' => $previous_grade_id,
            'new_grade_id' => $new_grade_id,
            'promotion_scheme' => $promotion_scheme,
            'effective_date' => $effective_date,
            'reference_number' => $reference_number,
            'proses_status' => $proses_status,
            'review_date' => $review_date,
            'catatan' => $catatan
        ],
        $staff_id
    );


    // --------------------------------------------------
    // 6. Commit transaction
    // --------------------------------------------------

    $pdo->commit();


    


    // Redirect after successful save
    header('Location: ../index.php?success=1');
    exit;


} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Promotion Store Error: ' . $e->getMessage());

    header('Location: ../create.php?error=save');
    exit;
}
