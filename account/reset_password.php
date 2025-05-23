<?php
session_start();
require_once '../config.php';

// Show success or error messages if set
$success = $_SESSION['reset_success'] ?? null;
$error = $_SESSION['reset_error'] ?? null;
unset($_SESSION['reset_success'], $_SESSION['reset_error']);
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Reset Password | Freelance Marketplace</title>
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
            <h1 class="page-title">Reset Password</h1>
            <div class="form-container">
                <?php if ($success): ?>
                    <div class="form-success"><?= htmlspecialchars($success) ?></div>
                <?php elseif ($error): ?>
                    <div class="form-error"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <form action="reset_password_action.php" method="POST">
                    <div class="form-group">
                        <label for="email">Your Email</label>
                        <input type="email" id="email" name="email" required>
                    </div>
                    <div class="form-group">
                        <label for="password">New Password</label>
                        <input type="password" id="password" name="password" required minlength="6">
                    </div>
                    <div class="form-group">
                        <label for="confirm_password">Confirm New Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" required minlength="6">
                    </div>
                    <div class="form-group">
                        <button type="submit" class="btn-submit">Reset Password</button>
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