
<?php

session_start();

// Check login session
if (empty($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit;
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | STRIDE</title>
</head>

<body>

    <h1>Welcome to STRIDE HR Management System</h1>

    <p>
        Welcome,
        <?= htmlspecialchars($_SESSION['username']) ?>
    </p>

    <p>
        Role:
        <?= htmlspecialchars($_SESSION['role_name'] ?? 'No Role') ?>
    </p>

    <a href="../../auth/logout.php">Logout</a>

</body>
</html>
