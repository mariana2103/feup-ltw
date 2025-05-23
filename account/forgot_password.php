<?php
session_start();
require_once '../config.php';

// Show success or error messages if set
$success = $_SESSION['forgot_success'] ?? null;
$error = $_SESSION['forgot_error'] ?? null;
unset($_SESSION['forgot_success'], $_SESSION['forgot_error']);
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Forgot Password | Freelance Marketplace</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .btn-submit {
            padding: 12px 32px;
            border-radius: 4px;
            font-size: 1rem;
            min-width: 180px;
            white-space: nowrap;
        }
    </style>
</head>
<body class="login-register-page">
    <div class="page-wrapper">
        <?php include '../includes/nav.php'; ?>

        <main class="main-container page-content">
            <h1 class="page-title">Forgot Password</h1>
            <div class="form-container">
                <?php if ($success): ?>
                    <div class="form-success"><?= htmlspecialchars($success) ?></div>
                <?php elseif ($error): ?>
                    <div class="form-error"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <form action="reset_password.php" method="POST">
                    <div class="form-group">
                        <label for="email">Enter your email address</label>
                        <input type="email" id="email" name="email" required>
                    </div>
                    <div class="form-group">
                        <button type="submit" class="btn-submit">Send Reset Link</button>
                    </div>
                    <div class="form-text">
                        <a href="login.php">Back to Login</a>
                    </div>
                </form>
            </div>
        </main>

        <?php include '../includes/footer.php'; ?>
    </div>
</body>
</html>