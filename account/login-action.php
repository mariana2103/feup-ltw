<?php
session_start();
require_once '../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = trim($_POST['username-email']);
    $password = $_POST['password'];
    
    try {
        // Enable PDO error mode for debugging
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Search for user by username or email
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :input OR username = :input LIMIT 1");
        $stmt->bindParam(':input', $input);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Verify if user exists and password is correct
        if ($user && password_verify($password, $user['password_hash'])) {
            // Set all necessary session variables
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['email'] = $user['email']; // Add email to session
            $_SESSION['is_admin'] = (bool)$user['is_admin']; // Ensure boolean
            if (isset($user['role']) && $user['role'] === 'seller') {
                $isSeller = true;
                $_SESSION['is_seller'] = true;
            } else {
                $isSeller = false;
                $_SESSION['is_seller'] = false; // optional, to clear the session flag if not seller
            }
            
            $_SESSION['profile_picture'] = $user['profile_picture'];
            
            // Optional: Add user's full name if it exists in your database
            if (isset($user['full_name'])) {
                $_SESSION['full_name'] = $user['full_name'];
            }
            
            // Log successful login for debugging (remove in production)
            error_log("User logged in successfully: ID={$user['id']}, Username={$user['username']}, Is_Seller=" . ($user['is_seller'] ? 'Yes' : 'No'));
            
            // Redirect to appropriate page based on user type
            if ($user['is_admin']) {
                header("Location: ../admin/dashboard.php");
            } elseif ($user['is_seller']) {
                header("Location: ../seller/dashboard.php");
            } else {
                header("Location: ../index.php");
            }
            exit();
        } else {
            $_SESSION['login_error'] = "Credenciais inválidas.";
            header("Location: login.php");
            exit();
        }
    } catch (PDOException $e) {
        // Log the actual error for debugging
        error_log("Login database error: " . $e->getMessage());
        
        // Show user-friendly error message
        $_SESSION['login_error'] = "Erro interno do servidor. Tente novamente.";
        header("Location: login.php");
        exit();
    }
} else {
    // If not POST request, redirect to login page
    header("Location: login.php");
    exit();
}
?>