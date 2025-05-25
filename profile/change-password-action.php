<?php
session_start();
require_once '../config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../account/login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_SESSION['user_id'];
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Validation
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $_SESSION['password_error'] = 'All fields are required.';
        header("Location: change-password.php");
        exit;
    }

    if ($new_password !== $confirm_password) {
        $_SESSION['password_error'] = 'New passwords do not match.';
        header("Location: change-password.php");
        exit;
    }

    if (strlen($new_password) < 6) {
        $_SESSION['password_error'] = 'New password must be at least 6 characters long.';
        header("Location: change-password.php");
        exit;
    }

    // Get current password hash from database
    $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();

    if (!$user) {
        $_SESSION['password_error'] = 'User not found.';
        header("Location: change-password.php");
        exit;
    }

    // Verify current password
    if (!password_verify($current_password, $user['password_hash'])) {
        $_SESSION['password_error'] = 'Current password is incorrect.';
        header("Location: change-password.php");
        exit;
    }

    // Update password
    $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);
    $update_stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
    $update_stmt->execute([$new_password_hash, $user_id]);

    $_SESSION['password_success'] = 'Password changed successfully!';
    header("Location: change-password.php");
    exit;

} else {
    header("Location: change-password.php");
    exit;
}
?>