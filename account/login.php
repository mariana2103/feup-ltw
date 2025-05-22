<?php
session_start();
require_once '../config.php';
?>

<!DOCTYPE html>
<html lang="pt">
<head>
  <meta charset="UTF-8">
  <title>Login - Freelance Marketplace</title>
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="login-register-page">

  <div class="page-wrapper">
    <?php include '../includes/nav.php'; ?>

    <main class="main-container page-content">

      <h1 class="page-title">Login</h1>

      <div class="form-container">

        <form action="login-action.php" method="POST">
          <div class="form-group">
            <label for="username-email">Email/Username</label>
            <input type="text" id="username-email" name="username-email" required>
          </div>

          <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>
          </div>

          <?php if (isset($_SESSION['login_error'])): ?>
            <div class="form-error">
              <?= $_SESSION['login_error']; unset($_SESSION['login_error']); ?>
              <a href="forgot_password.php" class="forgot-password">Forgot Password?</a>
            </div>
          <?php endif; ?>

          <div class="form-group">
            <button type="submit" class="btn-submit">Login</button>
          </div>

          <div class="form-text">
            <p>Don't have an account? <a href="register.php">Register here</a></p>
          </div>

        </form>
      </div>

    </main>

    <?php include '../includes/footer.php'; ?>
  </div>

</body>
</html>
