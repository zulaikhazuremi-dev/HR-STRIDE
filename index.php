<?php

session_start();

if (!empty($_SESSION['user_id'])) {
    header('Location: modules/dashboard/index.php');
    exit;
}

header('Location: login.php');
exit;
