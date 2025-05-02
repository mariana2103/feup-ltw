<?php
session_start();
require_once '../config.php';
?>

<!DOCTYPE html>
<html lang="pt">
<head>
  <meta charset="UTF-8">
  <title>Register - Freelance Marketplace</title>
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="login-register-page">

  <?php include '../includes/nav.php'; ?>

  <main class="main-container">

    <h1 class="page-title">Register</h1>

    <div class="form-container">
      <form action="register-action.php" method="POST">
        <div class="form-group">
          <label for="name">Full Name</label>
          <input type="text" id="name" name="name" required>
        </div>

        <div class="form-group">
          <label for="username-email">Username/Email</label>
          <input type="text" id="username-email" name="username-email" required>
        </div>

        <div class="form-group">
          <label for="password">Password</label>
          <input type="password" id="password" name="password" required>
        </div>

        <div class="form-group">
          <label for="confirm-password">Confirm Password</label>
          <input type="password" id="confirm-password" name="confirm-password" required>
        </div>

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

</body>
</html>
