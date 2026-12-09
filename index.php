
<?php

session_start();

// Jika pengguna sudah login
if (isset($_SESSION['user_id'])) {

    header('Location: modules/dashboard/index.php');
    exit;

}

// Jika belum login
header('Location: login.php');
exit;

