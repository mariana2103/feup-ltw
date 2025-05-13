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
  <style>
    .services-section {
      padding: 60px 40px;
    }

    .section-title {
      font-size: 2.4rem;
      font-weight: bold;
      margin-bottom: 40px;
      text-align: center;
    }

    .services-grid {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 30px;
    }

    .service-card {
      background-color: #fff;
      border-radius: 12px;
      aspect-ratio: 1 / 1;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: space-between;
      padding: 16px;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
      transition: transform 0.2s ease, box-shadow 0.2s ease;
      text-align: center;
    }

    .service-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 6px 16px rgba(0, 0, 0, 0.15);
    }

    .service-image {
      width: 100%;
      height: 60%;
      object-fit: cover;
      border-radius: 8px;
      margin-bottom: 10px;
    }

    .service-card h3 {
      font-size: 1.1rem;
      margin: 5px 0;
    }

    .btn-small {
      background-color: #f06b40;
      color: #FAF6F4;
      padding: 6px 12px;
      border: none;
      border-radius: 8px;
      text-decoration: none;
      font-size: 0.9rem;
      margin-top: 8px;
    }

    .btn-small:hover {
      background-color: #d9552f;
    }

    @media (max-width: 992px) {
      .services-grid {
        grid-template-columns: repeat(2, 1fr);
      }
    }

    @media (max-width: 600px) {
      .services-grid {
        grid-template-columns: 1fr;
      }
    }
  </style>
</head>
<body>

  <?php include '../includes/nav.php'; ?>

  <main class="main-container">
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

  <?php include '../includes/footer.php'; ?>

</body>
</html>
