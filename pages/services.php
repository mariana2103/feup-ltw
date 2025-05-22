<?php
session_start();
require_once '../config.php';
?>

<!DOCTYPE html>
<html lang="pt">
<head>
  <meta charset="UTF-8">
  <title>Serviços</title>
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="page-wrapper">
    <?php include '../includes/nav.php'; ?>
          
    <main class="main-container page-content">
    <section class="services-section">
      <h1 class="section-title">Explora todos os Serviços</h1>

      <div class="services-grid">
        <?php
        $stmt = $pdo->query("SELECT s.id, s.title, s.price, sm.file_path AS image, u.username
                             FROM services s
                             JOIN users u ON s.freelancer_id = u.id
                             LEFT JOIN service_media sm ON s.id = sm.service_id
                             ORDER BY s.created_at DESC");

        while ($service = $stmt->fetch()):
        ?>
          <div class="service-card">
            <?php if ($service['image']): ?>
              <img src="../uploads/<?= htmlspecialchars($service['image']) ?>" alt="Imagem do serviço" class="service-image">
            <?php else: ?>
              <img src="../assets/images/default-service.jpg" alt="Imagem padrão" class="service-image">
            <?php endif; ?>
            <h3><?= htmlspecialchars($service['title']) ?></h3>
            <p>por <?= htmlspecialchars($service['username']) ?></p>
            <p><strong><?= number_format($service['price'], 2) ?>€</strong></p>
            <a href="view.php?id=<?= $service['id'] ?>" class="btn-small">Ver</a>
          </div>
        <?php endwhile; ?>
      </div>
    </section>
  </main>
  </div>

  <?php include '../includes/footer.php'; ?>

</body>
</html>
