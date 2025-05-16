<?php
session_start();
require_once 'config.php';

$serviceId = isset($_GET['id']) ? intval($_GET['id']) : null;
if (!$serviceId) {
    die('Serviço não especificado.');
}

// Buscar serviço com dados do freelancer e imagem
$stmt = $pdo->prepare("SELECT s.*, u.username, u.profile_picture, c.name AS category_name, sm.file_path AS image
                       FROM services s
                       JOIN users u ON s.freelancer_id = u.id
                       JOIN categories c ON s.category_id = c.id
                       LEFT JOIN service_media sm ON s.id = sm.service_id
                       WHERE s.id = ?");
$stmt->execute([$serviceId]);
$service = $stmt->fetch();

if (!$service) {
    die('Serviço não encontrado.');
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($service['title']) ?> | Freelance Marketplace</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
      .service-view {
        max-width: 800px;
        margin: 40px auto;
        padding: 20px;
        background: #fff;
        border-radius: 12px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
      }
      .service-view img {
        max-width: 100%;
        border-radius: 8px;
        margin-bottom: 20px;
      }
      .service-view h1 {
        margin-bottom: 10px;
      }
      .service-meta {
        color: #666;
        font-size: 0.9rem;
        margin-bottom: 20px;
      }
    </style>
</head>
<body>

<?php include 'includes/nav.php'; ?>

<main class="main-container">
  <div class="service-view">
    <?php if ($service['image']): ?>
      <img src="uploads/<?= htmlspecialchars($service['image']) ?>" alt="Imagem do serviço">
    <?php else: ?>
      <img src="assets/images/default-service.jpg" alt="Imagem padrão">
    <?php endif; ?>

    <h1><?= htmlspecialchars($service['title']) ?></h1>
    <p class="service-meta">
      Categoria: <strong><?= htmlspecialchars($service['category_name']) ?></strong><br>
      Prestado por: <strong><?= htmlspecialchars($service['username']) ?></strong><br>
      Preço: <strong><?= number_format($service['price'], 2) ?>€</strong><br>
      Entrega em <strong><?= (int)$service['delivery_time'] ?> dias</strong>
    </p>

    <p><?= nl2br(htmlspecialchars($service['description'])) ?></p>
  </div>
</main>

<?php include 'includes/footer.php'; ?>

</body>
</html>
