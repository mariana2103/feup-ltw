<?php
session_start();
require_once '../config.php';

// Buscar erros e dados do formulário (se existirem)
$errors = $_SESSION['errors'] ?? [];
$form_data = $_SESSION['form_data'] ?? [];
unset($_SESSION['errors'], $_SESSION['form_data']);
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Register | Freelance Marketplace</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="login-register-page">
    <div class="page-wrapper">
        <?php include '../includes/nav.php'; ?>
        
        <main class="main-container page-content">
            <h1 class="page-title">Register</h1>
            
            <div class="form-container">
                <form action="register-action.php" method="POST">
                    <!-- Nome -->
                    <div class="form-group">
                        <label for="name">Full Name</label>
                        <input type="text" id="name" name="name" required
                               value="<?= htmlspecialchars($form_data['name'] ?? '') ?>">
                    </div>
                    
                    <!-- Username -->
                    <div class="form-group <?= isset($errors['username']) ? 'error' : '' ?>">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" required
                               value="<?= htmlspecialchars($form_data['username'] ?? '') ?>">
                        <?php if (isset($errors['username'])): ?>
                            <p class="error-message"><?= htmlspecialchars($errors['username']) ?></p>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Email -->
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" required
                               value="<?= htmlspecialchars($form_data['email'] ?? '') ?>">
                    </div>
                    
                    <!-- Password -->
                    <div class="form-group <?= isset($errors['password']) ? 'error' : '' ?>">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" required>
                    </div>
                    
                    <!-- Confirm Password -->
                    <div class="form-group <?= isset($errors['password']) ? 'error' : '' ?>">
                        <label for="confirm-password">Confirm Password</label>
                        <input type="password" id="confirm-password" name="confirm_password" required>
                        <?php if (isset($errors['password'])): ?>
                            <p class="error-message"><?= htmlspecialchars($errors['password']) ?></p>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Botão -->
                    <div class="form-group">
                        <button type="submit" class="btn-submit">Sign Up</button>
                    </div>
                    
                    <div class="form-text">
                        <p>Already have an account? <a href="login.php">Login here</a></p>
                    </div>
                </form>
            </div>
        </main>
        
        <?php include '../includes/footer.php'; ?>
    </div>
</body>
</html>