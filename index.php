<?php
session_start();
require_once 'config.php';
?>

<!DOCTYPE html>
<html lang="pt">
<head>
  <meta charset="UTF-8">
  <title>Freelance Marketplace</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

  <?php include 'includes/nav.php'; ?>

  <main class="main-container">

    <h1 class="page-title">Find your perfect freelancer match…</h1>

    <div class="search-bar">
      <input type="text" placeholder="Search up your needs… we’ll do the rest!">
    </div>

    <!-- Popular Categories Section -->
    <section class="section">
      <div class="section-title">Popular Categories</div>
      <div class="item-list">
        <?php

        $popularIds = [1, 2, 3];

        $placeholders = str_repeat('?,', count($popularIds) -1 ) . '?';

        $stmt = $pdo->prepare("SELECT id, name FROM categories WHERE id IN ($placeholders) ORDER BY name ASC");
        $stmt->execute($popularIds);
        
while ($cat = $stmt->fetch()) {
    echo "<a href='category.php?id=" . $cat['id'] . "' class='category-item'>" . htmlspecialchars($cat['name']) . "</a>";
}

        ?>
      </div>
      <div class="see-more">
        <a href="/pages/categories.php" class="see-more-btn">See more</a>
      </div>

    </section>

    <!-- Popular Services Section -->
    <section class="section">
      <div class="section-title">Popular Services</div>
      <div class="item-list">
        <?php
        $stmt = $pdo->query("SELECT s.id, s.title, s.price, sm.file_path AS image, u.username
                             FROM services s
                             JOIN users u ON s.freelancer_id = u.id
                             LEFT JOIN service_media sm ON s.id = sm.service_id
                             ORDER BY s.created_at DESC
                             LIMIT 4");

        while ($service = $stmt->fetch()):
        ?>
        
          <div class="item service-card">
            <?php if ($service['image']): ?>
              <img src="uploads/<?= htmlspecialchars($service['image']) ?>" alt="Service Image" class="service-image">
            <?php else: ?>
              <img src="assets/images/default-service.jpg" alt="Default Image" class="service-image">
            <?php endif; ?>
            <h3><?= htmlspecialchars($service['title']) ?></h3>
            <p>por <?= htmlspecialchars($service['username']) ?></p>
            <p><strong><?= number_format($service['price'], 2) ?>€</strong></p>
            <a href="view.php?id=<?= $service['id'] ?>" class="btn-small">Ver</a>
          </div>
        <?php endwhile; ?>

        <div class="see-more">
          <a href="/pages/services.php" class="see-more-btn">See more</a>
        </div>

    </section>



  </main>

  <?php include 'includes/footer.php'; ?>

</body>
</html>
