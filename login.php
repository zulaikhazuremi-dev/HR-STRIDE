
<?php

session_start();

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Redirect if user already logged in
if (!empty($_SESSION['user_id'])) {
    header('Location: modules/dashboard/index.php');
    exit;
}

?>



<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | STRIDE HR Management System</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
          rel="stylesheet">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/login.css">
</head>

<body>

<div class="login-wrapper">

    <div class="login-container">

        <!-- LEFT PANEL -->
        <div class="login-brand">

            <div class="brand-logo">
                <img src="assets/images/logo-stride.png"
                     alt="STRIDE Logo">
            </div>

            <div class="brand-heading">
                <h1>STRIDE</h1>

                <h2>
                    Human Resource<br>
                    Management System
                </h2>
            </div>

            <div class="brand-tagline">
                <p>
                    Manage People.<br>
                    Manage Service.<br>
                    Manage Excellence.
                </p>
            </div>

        </div>


        <!-- RIGHT PANEL -->
        <div class="login-form-panel">

            <div class="login-form-content">

                <div class="welcome-heading">
                    <h3>Welcome Back !</h3>
                    <p>Sign in to access STRIDE HR Management System</p>
                </div>

                <?php if (!empty($_SESSION['login_error'])): ?>

                    <div class="alert alert-danger" role="alert" aria-live="polite">
                        <?= htmlspecialchars($_SESSION['login_error'],
                        ENT_QUOTES, 'UTF-8') ?>
                    </div>

                    <?php unset($_SESSION['login_error']); ?>

                <?php endif; ?>

                <form action="auth/login_process.php" method="POST">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
                    >

                    <!-- USERNAME -->
                    <div class="form-group mb-4">

                        <label for="username">Username</label>

                        <input
                            type="text"
                            class="form-control"
                            id="username"
                            name="username"
                            placeholder="Enter your username"
                            autocomplete="username"
                            maxlength="100"
                            required
                        >

                    </div>


                    <!-- PASSWORD -->
                    <div class="form-group mb-4">

                        <div class="password-label">

                            <label for="password">Password</label>

                            <a href="#" class="forgot-password">
                                Forgot password?
                            </a>

                        </div>

                        <div class="password-input">

                            <input
                                type="password"
                                class="form-control"
                                id="password"
                                name="password"
                                maxlength="255"
                                placeholder="Enter your password"
                                autocomplete="current-password"
                                required
                            >

                            <button
                                type="button"
                                class="toggle-password"
                                id="togglePassword"
                                aria-label="Show password"
                            >
                                <i class="bi bi-eye-slash"></i>
                            </button>

                        </div>

                    </div>


                    <!-- SIGN IN BUTTON -->
                    <button type="submit" class="btn-signin">
                        Sign In
                    </button>

                </form>


                <div class="authorised-text">
                    Authorised personal only
                </div>

            </div>

        </div>

    </div>

</div>


<script>
    const togglePassword = document.getElementById('togglePassword');
    const password = document.getElementById('password');

    togglePassword.addEventListener('click', function () {

        const isPassword = password.type === 'password';

        password.type = isPassword ? 'text' : 'password';

        this.innerHTML = isPassword
            ? '<i class="bi bi-eye"></i>'
            : '<i class="bi bi-eye-slash"></i>';

        this.setAttribute(
            'aria-label',
            isPassword ? 'Hide password' : 'Show password'
        );

    });
</script>

</body>
</html>
