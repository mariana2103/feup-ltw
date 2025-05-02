

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Freelance Marketplace</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

  <nav class="navbar">
    <div class="logo">
      <a href="index.php"><img src="assets/images/logo.png" alt="Logo"></a>
    </div>
    <div class="nav-links">
      <?php if (isset($_SESSION['user_id'])): ?>
        <!-- Verifica se o usuário é um vendedor -->
        <?php if ($_SESSION['is_seller']): ?>
          <!-- Para vendedores -->
          <a href="create_service.php" class="btn">Criar Serviço</a>
        <?php else: ?>
          <!-- Para utilizadores normais -->
          <a href="become_seller.php" class="btn">Ser Vendedor</a>
        <?php endif; ?>

        <!-- Foto de perfil do utilizador -->
        <div class="user-profile">
          <img src="uploads/<?= htmlspecialchars($_SESSION['user_image']) ?>" alt="User Image" class="user-avatar">
        </div>

      <?php else: ?>
        <!-- Para utilizadores não autenticados -->
        <a href="account/register.php" class="btn2">Register</a>
        <a href="account/login.php" class="btn1">Log In</a>
      <?php endif; ?>
    </div>
  </nav>

</body>
</html>
