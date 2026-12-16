
<?php

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../includes/functions.php';

// Check whether user is logged in
if (empty($_SESSION['user_id'])) {

    // Redirect to login page
    header('Location: ' . stride_base_url() . '/login.php');
    exit;
}
