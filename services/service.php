<?php
session_start();
require_once 'config.php';

$serviceId = isset($_GET['id']) ? intval($_GET['id']) : null;
if (!$serviceId) {
    die('Serviço não especificado.');
}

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
</head>
<body>

  <div class="page-wrapper">
    <?php include 'includes/nav.php'; ?>

    <main class="main-container page-content">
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
    </div>

    <?php include 'includes/footer.php'; ?>

</body>
</html>
