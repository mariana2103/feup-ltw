<?php

session_start();
require_once '../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($email) || empty($password) || empty($confirm_password)) {
        $_SESSION['reset_error'] = 'All fields are required.';
        header("Location: reset_password.php");
        exit;
    }

    if ($password !== $confirm_password) {
        $_SESSION['reset_error'] = 'Passwords do not match.';
        header("Location: reset_password.php");
        exit;
    }

    // Check if user exists
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $update = $pdo->prepare("UPDATE users SET password_hash = ? WHERE email = ?");
        $update->execute([$hashed_password, $email]);

        $_SESSION['reset_success'] = 'Your password has been reset. You can now log in.';
        header("Location: /index.php");
        exit;
    } else {
        $_SESSION['reset_error'] = 'No user found with that email.';
        header("Location: reset_password.php");
        exit;
    }
} else {
    header("Location: reset_password.php");
    exit;
}