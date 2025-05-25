<?php
session_start();
require_once '../config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../account/login.php");
    exit();
}

// Show success or error messages
$success = $_SESSION['password_success'] ?? null;
$error = $_SESSION['password_error'] ?? null;
unset($_SESSION['password_success'], $_SESSION['password_error']);
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Change Password | Freelance Marketplace</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .change-password-container {
            max-width: 400px;
            margin: 40px auto;
            background: #fff;
            padding: 32px 24px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.07);
        }
        .form-group {
            margin-bottom: 18px;
        }
        .form-group label {
            display: block;
            font-size: 1rem;
            margin-bottom: 8px;
            color: #257693;
            font-weight: 600;
        }
        .form-group input {
            width: 92%;
            padding: 14px 18px;
            font-size: 1rem;
            border: 2px solid rgba(37, 118, 147, 0.2);
            border-radius: 12px;
            background: #ffffff;
            color: #123840;
            outline: none;
            transition: all 0.3s ease;
        }
        .form-group input:focus {
            border-color: #257693;
            box-shadow: 0 0 0 3px rgba(37, 118, 147, 0.1);
        }
        .btn-submit {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #257693, #1A4351);
            border: none;
            border-radius: 12px;
            font-size: 1.1rem;
            color: #ffffff;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 600;
            margin-top: 10px;
        }
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(37, 118, 147, 0.3);
        }
        .form-success {
            background-color: rgba(200, 255, 200, 0.8);
            color: #155724;
            padding: 12px 16px;
            font-size: 1rem;
            text-align: center;
            border-radius: 12px;
            border: 1px solid #c3e6cb;
            margin-bottom: 20px;
        }
        .form-error {
            background-color: rgba(255, 200, 200, 0.8);
            color: #721c24;
            padding: 12px 16px;
            font-size: 1rem;
            text-align: center;
            border-radius: 12px;
            border: 1px solid #f5c6cb;
            margin-bottom: 20px;
        }
        .back-link {
            text-align: center;
            margin-top: 20px;
        }
        .back-link a {
            color: #257693;
            text-decoration: none;
            font-weight: 600;
        }
        .back-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
<div class="page-wrapper">
    <?php include '../includes/nav.php'; ?>

    <main class="main-container page-content">
        <div class="change-password-container">
            <h1>Change Password</h1>
            
            <?php if ($success): ?>
                <div class="form-success"><?= htmlspecialchars($success) ?></div>
            <?php elseif ($error): ?>
                <div class="form-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form action="change-password-action.php" method="POST">
                <div class="form-group">
                    <label for="current_password">Current Password</label>
                    <input type="password" id="current_password" name="current_password" required>
                </div>
                <div class="form-group">
                    <label for="new_password">New Password</label>
                    <input type="password" id="new_password" name="new_password" required minlength="6">
                </div>
                <div class="form-group">
                    <label for="confirm_password">Confirm New Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" required minlength="6">
                </div>
                <div class="form-group">
                    <button type="submit" class="btn-submit">Change Password</button>
                </div>
            </form>
            
            <div class="back-link">
                <a href="edit-profile.php">← Back to Edit Profile</a>
            </div>
        </div>
    </main>

    <?php include '../includes/footer.php'; ?>
</div>
</body>
</html>