<?php
/**
 * login.php — Secure login page
 */
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

session_init();

// Already logged in? redirect
if (is_logged_in()) {
    redirect('/pages/dashboard.php');
}

$error   = '';
$success = '';

// Handle timeout / logout messages
if (!empty($_GET['timeout']))    $success = 'Your session has expired. Please log in again.';
if (!empty($_GET['logged_out'])) $success = 'You have been successfully logged out.';

// Process login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $error = 'Security token mismatch. Please try again.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($username) || empty($password)) {
            $error = 'Please enter both username and password.';
        } else {
            $user = auth_login($username, $password);
            if ($user) {
                redirect('/pages/dashboard.php');
            } else {
                $error = 'Invalid credentials or your account has been suspended.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Login to EduManage Pro — Student Management System">
    <title>Login — <?= APP_NAME ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/main.css">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/auth.css">
</head>
<body class="auth-page">
    <div class="grid-bg"></div>

    <div class="auth-container">
        <div class="auth-card">
            <!-- Brand -->
            <div class="auth-brand">
                <div class="auth-logo"><i class="fas fa-graduation-cap"></i></div>
                <div class="auth-app-name"><?= APP_NAME ?></div>
                <div class="auth-tagline">Student Record Management System</div>
            </div>

            <!-- Title -->
            <h2 class="auth-title">Welcome back</h2>
            <p class="auth-subtitle">Sign in to access your dashboard</p>

            <!-- Alerts -->
            <?php if ($error): ?>
            <div class="auth-alert error">
                <i class="fas fa-exclamation-circle"></i>
                <?= clean($error) ?>
            </div>
            <?php endif; ?>

            <?php if ($success): ?>
            <div class="auth-alert success">
                <i class="fas fa-check-circle"></i>
                <?= clean($success) ?>
            </div>
            <?php endif; ?>

            <!-- Login Form -->
            <form class="auth-form" method="POST" action="" id="loginForm" novalidate>
                <?= csrf_field() ?>

                <div class="form-group">
                    <label class="form-label" for="username">Username or Email</label>
                    <div class="input-wrapper">
                        <input
                            type="text"
                            id="username"
                            name="username"
                            placeholder="Enter your username or email"
                            value="<?= clean($_POST['username'] ?? '') ?>"
                            autocomplete="username"
                            required
                        >
                        <i class="fas fa-user input-icon"></i>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="password">Password</label>
                    <div class="input-wrapper">
                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Enter your password"
                            autocomplete="current-password"
                            required
                        >
                        <i class="fas fa-lock input-icon"></i>
                        <i class="fas fa-eye input-toggle" id="togglePwd" title="Show/hide password"></i>
                    </div>
                </div>

                <button type="submit" class="auth-btn" id="loginBtn">
                    <span class="btn-text">Sign In <i class="fas fa-arrow-right"></i></span>
                    <span class="btn-spinner"><i class="fas fa-spinner fa-spin"></i></span>
                </button>
            </form>

            <!-- Demo Credentials -->
            <div class="auth-demo">
                <p>🎓 Demo Credentials</p>
                <table>
                    <tr><td>Admin</td><td>admin / password</td></tr>
                    <tr><td>Teacher</td><td>prof_sharma / password</td></tr>
                    <tr><td>Student</td><td>stu_001 / password</td></tr>
                </table>
            </div>
        </div>
    </div>

    <script>
        // Toggle password visibility
        document.getElementById('togglePwd')?.addEventListener('click', function() {
            const pwd = document.getElementById('password');
            const isHidden = pwd.type === 'password';
            pwd.type = isHidden ? 'text' : 'password';
            this.classList.toggle('fa-eye', !isHidden);
            this.classList.toggle('fa-eye-slash', isHidden);
        });

        // Loading state on submit
        document.getElementById('loginForm')?.addEventListener('submit', function() {
            document.getElementById('loginBtn')?.classList.add('loading');
        });
    </script>
</body>
</html>
