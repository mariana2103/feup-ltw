<?php
session_start();
require_once 'config.php';

// Obter ID da categoria pela query
$categoryId = isset($_GET['id']) ? intval($_GET['id']) : null;
if (!$categoryId) {
    die('⚠️ Categoria não especificada.');
}


if (!$categoryId) {
    die('Categoria não especificada.');
}

// Buscar nome e descrição da categoria
$stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
$stmt->execute([$categoryId]);
$category = $stmt->fetch();

if (!$category) {
    die('Categoria não encontrada.');
}

// Buscar serviços dessa categoria
$stmt = $pdo->prepare("SELECT s.id, s.title, s.price, sm.file_path AS image, u.username
                       FROM services s
                       JOIN users u ON s.freelancer_id = u.id
                       LEFT JOIN service_media sm ON s.id = sm.service_id
                       WHERE s.category_id = ?
                       ORDER BY s.created_at DESC");
$stmt->execute([$categoryId]);
$services = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($category['name']) ?> | Freelance Marketplace</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<?php include 'includes/nav.php'; ?>

<main class="main-container">
    <section class="category-info">
        <h1><?= htmlspecialchars($category['name']) ?></h1>
        <p class="category-description"><?= htmlspecialchars($category['description']) ?></p>
    </section>

    <section class="category-services">
        <h2>Serviços em <?= htmlspecialchars($category['name']) ?></h2>

        <div class="item-list">
            <?php foreach ($services as $service): ?>
                <div class="item service-card">
                    <?php if ($service['image']): ?>
                        <img src="uploads/<?= htmlspecialchars($service['image']) ?>" alt="Imagem do serviço" class="service-image">
                    <?php else: ?>
                        <img src="assets/images/default-service.jpg" alt="Imagem padrão" class="service-image">
                    <?php endif; ?>
                    <h3><?= htmlspecialchars($service['title']) ?></h3>
                    <p>por <?= htmlspecialchars($service['username']) ?></p>
                    <p><strong><?= number_format($service['price'], 2) ?>€</strong></p>
                    <a href="view.php?id=<?= $service['id'] ?>" class="btn-small">Ver</a>
                </div>
            <?php endforeach; ?>

            <?php if (empty($services)): ?>
                <p class="erro-servicos">Nenhum serviço nesta categoria.</p>
            <?php endif; ?>
        </div>
    </section>
</main>

<?php include 'includes/footer.php'; ?>

</body>
</html>
