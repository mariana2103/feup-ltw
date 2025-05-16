<?php
session_start();
require_once 'config.php';

// Validar o ID
$serviceId = isset($_GET['id']) ? intval($_GET['id']) : null;
if (!$serviceId) {
    die('Serviço não especificado.');
}

// Buscar informações do serviço
$stmt = $pdo->prepare("
    SELECT s.*, u.username, u.profile_picture, c.name AS category_name, sm.file_path AS image
    FROM services s
    JOIN users u ON s.freelancer_id = u.id
    JOIN categories c ON s.category_id = c.id
    LEFT JOIN service_media sm ON s.id = sm.service_id
    WHERE s.id = ?
");
$stmt->execute([$serviceId]);
$service = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$service) {
    die('Serviço não encontrado.');
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
  <meta charset="UTF-8">
  <title><?= htmlspecialchars($service['title']) ?> | Serviço</title>
  <link rel="stylesheet" href="assets/css/style.css">
  <style>
    .service-details {
      max-width: 900px;
      margin: 40px auto;
      padding: 20px;
      background-color: #fff;
      border-radius: 12px;
      box-shadow: 0 2px 12px rgba(0,0,0,0.1);
    }

    .service-details img {
      width: 100%;
      max-height: 300px;
      object-fit: cover;
      border-radius: 8px;
      margin-bottom: 20px;
    }

    .service-details h1 {
      font-size: 2rem;
      margin-bottom: 10px;
    }

    .service-meta {
      color: #666;
      margin-bottom: 20px;
    }

    .service-price {
      font-size: 1.4rem;
      color: #f06b40;
      font-weight: bold;
      margin-top: 20px;
    }
  </style>
</head>
<body>

<?php include 'includes/nav.php'; ?>

<main class="main-container">
  <div class="service-details">
    <?php if ($service['image']): ?>
      <img src="uploads/<?= htmlspecialchars($service['image']) ?>" alt="Imagem do serviço">
    <?php else: ?>
      <img src="assets/images/default-service.jpg" alt="Imagem padrão">
    <?php endif; ?>

    <h1><?= htmlspecialchars($service['title']) ?></h1>
    <p class="service-meta">Por <strong><?= htmlspecialchars($service['username']) ?></strong> | Categoria: <?= htmlspecialchars($service['category_name']) ?> | Entrega em <?= $service['delivery_time'] ?> dias</p>

    <p><?= nl2br(htmlspecialchars($service['description'])) ?></p>

    <div class="service-price"><?= number_format($service['price'], 2) ?>€</div>
  </div>
</main>

<?php include 'includes/footer.php'; ?>

</body>
</html>
