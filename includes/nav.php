<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Freelance Marketplace</title>
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

  <nav class="navbar">
    <div class="logo">
      <a href="/index.php"><img src="assets/images/logo" alt="Logo"></a>
    </div>
    <div class="nav-links">
      
      <?php if (isset($_SESSION['user_id'])): ?>
        <?php if (isset($_SESSION['is_admin']) && $_SESSION['is_admin'] == 1): ?>
          <a href="/admin/dashboard.php" class="btn3">Admin Dashboard</a>
        <?php endif; ?>
        <!-- Verifica se o usuário é um vendedor -->
        <?php if (isset($_SESSION['is_seller']) && $_SESSION['is_seller']): ?>
          <a href="/services/create-service.php" class="btn3">Create a service</a>
        <?php else: ?>
          <?php if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1): ?>
              <a href="/account/become-seller.php" class="btn3">Become a seller</a>
          <?php endif; ?>
        <?php endif; ?>


        <!-- Foto de perfil do utilizador -->
        <div class="user-profile">
          <a href="<?php 
            if (isset($_SESSION['is_seller']) && $_SESSION['is_seller']) {
              echo '/profile/seller-dashboard.php';
            } else {
              echo '/profile/view-profile.php';
            }
          ?>">
            <?php if (isset($_SESSION['profile_picture']) && !empty($_SESSION['profile_picture'])): ?>
              <img src="/uploads/<?= htmlspecialchars($_SESSION['profile_picture']) ?>" alt="User Image" class="user-avatar">
            <?php else: ?>
              <div class="default-avatar"></div>
            <?php endif; ?>
          </a>


        </div>

      <?php else: ?>
        <!-- Para utilizadores não autenticados -->
        <a href="/account/register.php" class="btn1">Register</a>
        <a href="/account/login.php" class="btn2">Log In</a>
      <?php endif; ?>
    </div>
  </nav>

</body>
</html>
