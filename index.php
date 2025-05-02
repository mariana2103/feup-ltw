<?php
session_start();
require_once 'config.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Freelance Marketplace</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

  <?php include 'includes/nav.php'; ?>

  <main>
    <section class="hero">
      <h1>Welcome to the Freelance Marketplace</h1>
      <p>Find the right talent or start selling your services today.</p>

      <?php if (isset($_SESSION['user_id'])): ?>
        <a href="dashboard.php" class="btn">Go to Dashboard</a>
      <?php else: ?>
        <a href="register.php" class="btn">Join as Freelancer or Client</a>
        <a href="login.php" class="btn">Log In</a>
      <?php endif; ?>
    </section>

    <section class="featured-services">
      <h2>Featured Services</h2>
      <div class="services-grid">
        <?php
        // Alteração da consulta SQL para incluir a imagem
        $stmt = $pdo->query("SELECT s.id, s.title, s.price, sm.file_path AS image, u.username
                             FROM services s
                             JOIN users u ON s.freelancer_id = u.id
                             LEFT JOIN service_media sm ON s.id = sm.service_id
                             ORDER BY s.created_at DESC
                             LIMIT 4");

        while ($service = $stmt->fetch()): ?>
          <div class="service-card">
            <!-- Verifica se existe imagem para exibir -->
            <?php if ($service['image']): ?>
              <img src="uploads/<?= htmlspecialchars($service['image']) ?>" alt="Service Image">
            <?php else: ?>
              <img src="assets/images/default-service.jpg" alt="Default Image"> <!-- Imagem padrão, caso não haja imagem -->
            <?php endif; ?>
            <h3><?= htmlspecialchars($service['title']) ?></h3>
            <p>by <?= htmlspecialchars($service['username']) ?></p>
            <p><strong><?= number_format($service['price'], 2) ?>€</strong></p>
            <a href="services/view.php?id=<?= $service['id'] ?>" class="btn-small">View</a>
          </div>
        <?php endwhile; ?>
      </div>
    </section>
  </main>

  <?php include 'includes/footer.php'; ?>

</body>
</html>
