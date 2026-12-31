
<?php

require_once __DIR__ . '/../../../auth/auth_check.php';
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../includes/functions.php';

$pageTitle = 'Rekod Tindakan HR';
$currentPage = 'promotion-actions';



// Get promotion status action history
$actionSql = "
    SELECT
        pah.action_id,
        pah.promotion_id,
        pah.old_status,
        pah.new_status,
        pah.catatan,
        pah.created_at,
        u.username,
        s.full_name,
        s.no_jabatan
    FROM promotion_action_history pah
    INNER JOIN staff_promotion_history sph
        ON pah.promotion_id = sph.promotion_id
    INNER JOIN staff s
        ON sph.staff_id = s.staff_id
    LEFT JOIN users u
        ON pah.updated_by = u.user_id
    ORDER BY pah.created_at DESC, pah.action_id DESC
";

$actionStmt = $pdo->query($actionSql);
$actionRecords = $actionStmt->fetchAll(PDO::FETCH_ASSOC);


// Get promotion eligibility review history
$reviewSql = "
    SELECT
        per.review_id,
        per.tracking_id,
        per.review_status,
        per.catatan,
        per.reviewed_at,
        u.username,
        s.full_name,
        s.no_jabatan,
        pet.promotion_route
    FROM promotion_eligibility_reviews per
    INNER JOIN promotion_eligibility_tracking pet
        ON per.tracking_id = pet.tracking_id
    INNER JOIN staff s
        ON pet.staff_id = s.staff_id
    LEFT JOIN users u
        ON per.reviewed_by = u.user_id
    ORDER BY per.reviewed_at DESC, per.review_id DESC
";

$reviewStmt = $pdo->query($reviewSql);
$reviewRecords = $reviewStmt->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/../../../includes/header.php';

?>

<div class="app-container">

    <?php require_once __DIR__ . '/../../../includes/sidebar.php'; ?>

    <div class="main-area">

        <?php require_once __DIR__ . '/../../../includes/navbar.php'; ?>

        <main class="page-content">

            <!-- Page Heading -->
            <div class="mb-4">
                <h4 class="fw-bold">Rekod Tindakan HR</h4>
                <p class="text-muted mb-0">
                    Sejarah tindakan dan semakan HR berkaitan kenaikan pangkat.
                </p>
            </div>

            <!-- Promotion Status Action History -->
            <div class="card border-0 shadow-sm mb-4">

                <div class="card-header bg-white py-3">
                    <h5 class="mb-0 fw-semibold">
                        Sejarah Tindakan Kenaikan Pangkat
                    </h5>
                </div>

                <div class="card-body">

                    <div class="table-responsive">

                        <table class="table table-hover align-middle">

                            <thead>
                                <tr>
                                    <th>Tarikh</th>
                                    <th>Nama Pegawai</th>
                                    <th>No. Jabatan</th>
                                    <th>Status Asal</th>
                                    <th>Status Baharu</th>
                                    <th>Tindakan Oleh</th>
                                    <th>Catatan</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php if (empty($actionRecords)): ?>

                                    <tr>
                                        <td colspan="7" class="text-center text-muted py-4">
                                            Tiada rekod tindakan.
                                        </td>
                                    </tr>

                                <?php else: ?>

                                    <?php foreach ($actionRecords as $record): ?>

                                        <tr>

                                            <td>
                                                <?= date(
                                                    'd/m/Y H:i',
                                                    strtotime($record['created_at'])
                                                ) ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars(
                                                    $record['full_name'],
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars(
                                                    $record['no_jabatan'] ?? '-',
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>
                                            </td>

                                            <td>
                                                <?php if (!empty($record['old_status'])): ?>
                                                    <?= stride_promotion_status_badge($record['old_status']) ?>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>

                                            <td>
                                                <?= stride_promotion_status_badge($record['new_status']) ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars(
                                                    $record['username'] ?? '-',
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars(
                                                    $record['catatan'] ?? '-',
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>
                                            </td>

                                        </tr>

                                    <?php endforeach; ?>

                                <?php endif; ?>

                            </tbody>

                        </table>

                    </div>

                </div>

            </div>


            <!-- Eligibility Review History -->
            <div class="card border-0 shadow-sm">

                <div class="card-header bg-white py-3">
                    <h5 class="mb-0 fw-semibold">
                        Sejarah Semakan Kelayakan
                    </h5>
                </div>

                <div class="card-body">

                    <div class="table-responsive">

                        <table class="table table-hover align-middle">

                            <thead>
                                <tr>
                                    <th>Tarikh Semakan</th>
                                    <th>Nama Pegawai</th>
                                    <th>No. Jabatan</th>
                                    <th>Laluan Kelayakan</th>
                                    <th>Status Semakan</th>
                                    <th>Disemak Oleh</th>
                                    <th>Catatan</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php if (empty($reviewRecords)): ?>

                                    <tr>
                                        <td colspan="7" class="text-center text-muted py-4">
                                            Tiada rekod semakan kelayakan.
                                        </td>
                                    </tr>

                                <?php else: ?>

                                    <?php foreach ($reviewRecords as $record): ?>

                                        <tr>

                                            <td>
                                                <?= date(
                                                    'd/m/Y H:i',
                                                    strtotime($record['reviewed_at'])
                                                ) ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars(
                                                    $record['full_name'],
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars(
                                                    $record['no_jabatan'] ?? '-',
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars(
                                                    $record['promotion_route'],
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>
                                            </td>

                                            <td>
                                               <?= stride_eligibility_status_badge($record['review_status']) ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars(
                                                    $record['username'] ?? '-',
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars(
                                                    $record['catatan'] ?? '-',
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>
                                            </td>

                                        </tr>

                                    <?php endforeach; ?>

                                <?php endif; ?>

                            </tbody>

                        </table>

                    </div>

                </div>

            </div>

        </main>

    </div>

</div>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>
