
<?php

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check whether user is logged in
if (empty($_SESSION['user_id'])) {

    // Redirect to login page
    header('Location: /hr_STRIDE/login.php');
    exit;
}
