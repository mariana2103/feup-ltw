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
            $stmt = $pdo->query("
            SELECT s.id, s.title, s.price, u.username,
                  (SELECT file_path FROM service_media 
                    WHERE service_id = s.id AND media_type = 'image'
                    ORDER BY created_at ASC LIMIT 1) AS image
            FROM services s
            JOIN users u ON s.freelancer_id = u.id
            ORDER BY s.created_at DESC
            ");

        while ($service = $stmt->fetch()):
          // Constrói o caminho completo para a imagem
          $imagePath = $service['image'] 
            ? '../assets' . $service['image'] 
            : '../assets/images/default-service.jpg';
            
        ?>
          <div class="service-card">

            <img src="<?= htmlspecialchars($imagePath) ?>" alt="Imagem do serviço" class="service-image">
            
            <h3><?= htmlspecialchars($service['title']) ?></h3>
            <p>por <?= htmlspecialchars($service['username']) ?></p>
            <p><strong><?= number_format($service['price'], 2) ?>€</strong></p>
            <a href="../view.php?id=<?= htmlspecialchars($service['id']) ?>" class="service-btn">Ver</a>
          </div>
        <?php endwhile; ?>
      </div>
    </section>
  </main>
  </div>

  <?php include '../includes/footer.php'; ?>
</body>
</html>
