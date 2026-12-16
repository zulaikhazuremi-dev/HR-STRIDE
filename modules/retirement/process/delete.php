<?php

// ========================================
// PROSES PADAM REKOD PEGAWAI BERSARA
// ========================================

require_once dirname(__DIR__, 3) . '/auth/auth_check.php';
require_once dirname(__DIR__, 3) . '/includes/functions.php';
require_once dirname(__DIR__, 3) . '/config/database.php';

// Hanya benarkan permintaan POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php');
    exit;
}

// Sahkan token CSRF
if (!stride_verify_csrf($_POST['csrf_token'] ?? null)) {
    $_SESSION['retirement_flash'] = 'Sesi borang tidak sah. Muat semula halaman dan cuba lagi.';
    $_SESSION['retirement_flash_type'] = 'error';
    header('Location: ../index.php');
    exit;
}

// Sahkan ID rekod yang hendak dipadam
$recordId = filter_input(INPUT_POST, 'retirement_id', FILTER_VALIDATE_INT);
if (!$recordId || $recordId < 1) {
    $_SESSION['retirement_flash'] = 'ID rekod persaraan tidak sah.';
    $_SESSION['retirement_flash_type'] = 'error';
    header('Location: ../index.php');
    exit;
}

try {
    $delete = $pdo->prepare('DELETE FROM staff_retirement WHERE retirement_id = :retirement_id');
    $delete->execute(['retirement_id' => $recordId]);
    $wasDeleted = $delete->rowCount() > 0;

    $_SESSION['retirement_flash_type'] = $wasDeleted ? 'success' : 'error';
    $_SESSION['retirement_flash'] = $wasDeleted
        ? 'Rekod pegawai bersara telah dipadam daripada sistem.'
        : 'Rekod persaraan tidak ditemui.';
} catch (PDOException $exception) {
    error_log('Retirement delete error: ' . $exception->getMessage());
    $_SESSION['retirement_flash_type'] = 'error';
    $_SESSION['retirement_flash'] = 'Rekod tidak dapat dipadam buat masa ini.';
}

header('Location: ../index.php');
exit;
