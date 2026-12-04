
<?php

session_start();

require_once __DIR__ . '/../config/database.php';

// Only accept POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../login.php');
    exit;
}

// Check CSRF token
$csrfToken = $_POST['csrf_token'] ?? '';

if (
    empty($_SESSION['csrf_token']) ||
    !is_string($csrfToken) ||
    !hash_equals($_SESSION['csrf_token'], $csrfToken)
) {
    $_SESSION['login_error'] = 'Invalid request. Please try again.';
    header('Location: ../login.php');
    exit;
}

// Get form input
$username = $_POST['username'] ?? '';
$password = $_POST['password'] ?? '';

$username = is_string($username) ? trim($username) : '';
$password = is_string($password) ? $password : '';

// Validate empty input
if ($username === '' || $password === '') {
    $_SESSION['login_error'] = 'Please enter your username and password.';
    header('Location: ../login.php');
    exit;
}

try {

    // Find user and role
    $sql = "
        SELECT
            u.user_id,
            u.staff_id,
            u.username,
            u.password,
            u.role_id,
            u.account_status,
            r.role_name
        FROM users u
        INNER JOIN roles r
            ON u.role_id = r.role_id
        WHERE u.username = :username
        LIMIT 1
    ";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':username' => $username
    ]);

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // Check username and password
    if (!$user || !password_verify($password, $user['password'])) {

        $_SESSION['login_error'] = 'Invalid username or password.';

        header('Location: ../login.php');
        exit;
    }

    // Check account status
    if (strtolower(trim($user['account_status'])) !== 'active') {

        $_SESSION['login_error'] =
            'Your account is inactive or locked. Please contact the administrator.';

        header('Location: ../login.php');
        exit;
    }

    // Update last login before creating authenticated session
    $update = $pdo->prepare("
        UPDATE users
        SET last_login = NOW()
        WHERE user_id = :user_id
    ");

    $update->execute([
        ':user_id' => $user['user_id']
    ]);

    // Regenerate session ID after successful login
    session_regenerate_id(true);

    // Store user information in session
    $_SESSION['user_id'] = $user['user_id'];
    $_SESSION['staff_id'] = $user['staff_id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['role_id'] = $user['role_id'];
    $_SESSION['role_name'] = $user['role_name'];

    // Generate new CSRF token
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    // Redirect to dashboard
    header('Location: ../modules/dashboard/index.php');
    exit;

} catch (PDOException $e) {

    error_log('Login error: ' . $e->getMessage());

    $_SESSION['login_error'] =
        'Unable to process login. Please try again later.';

    header('Location: ../login.php');
    exit;
}
