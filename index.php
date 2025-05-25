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

  <div class="page-wrapper">
    <?php include 'includes/nav.php'; ?>

    <main class="main-container page-content">

      <h1 class="index page-title">Find your perfect freelancer match…</h1>

      <div class="filter-button">
        <form method="GET" action="search.php" style="flex-wrap: nowrap;">
          <label for="search-query" style="white-space: nowrap;"></label>
          <input
          type="text"
          id="search-query"
          name="q"
          placeholder="Search up your needs… we’ll do the rest!"
          required
          style="flex: 1;"
          >
        <button type="submit" style="flex-shrink: 0;">Search</button>
      </form>
    </div>

      <!-- Popular Categories Section -->
      <section class="section">
        <div class="section-title">Popular Categories</div>
        <div class="responsive-category-list">
          <?php
          $stmt = $pdo->query("
            SELECT c.id, c.name, COUNT(s.id) AS service_count
            FROM categories c
            LEFT JOIN services s ON c.id = s.category_id
            GROUP BY c.id
            ORDER BY service_count DESC
            LIMIT 12
          ");

          while ($cat = $stmt->fetch()):
          ?>
            <a href="category.php?id=<?= htmlspecialchars($cat['id']) ?>" class="category-item">
              <?= htmlspecialchars($cat['name']) ?>
            </a>
          <?php endwhile; ?>
        </div>

        <div class="see-more">
          <a href="/pages/categories.php" class="see-more-btn">See more</a>
        </div>
      </section>

      <!-- Popular Services Section -->
      <section class="section">
        <div class="section-title">Popular Services</div>
        <div class="responsive-service-list">
          <?php
            $stmt = $pdo->query("
            SELECT s.id, s.title, s.price, u.username,
                  (
                    SELECT sm.file_path
                    FROM service_media sm
                    WHERE sm.service_id = s.id AND sm.media_type = 'image'
                    ORDER BY sm.created_at ASC, sm.id ASC
                    LIMIT 1
                  ) AS image
            FROM services s
            JOIN users u ON s.freelancer_id = u.id
            ORDER BY s.created_at DESC
            LIMIT 12
            ");


          while ($service = $stmt->fetch()):
          ?>
            <div class="service-item service-card--horizontal">
              <?php if ($service['image']): ?>
                <img src="assets/<?= htmlspecialchars($service['image']) ?>" alt="Service Image" class="service-image" />
              <?php else: ?>
                <img src="assets/images/default-service.jpg" alt="Default Image" class="service-image" />
              <?php endif; ?>

              <h3 class="service-title"><?= htmlspecialchars($service['title']) ?></h3>
              <p class="service-user">por <?= htmlspecialchars($service['username']) ?></p>
              <p class="service-price"><strong><?= number_format($service['price'], 2) ?>€</strong></p>
              <a href="view.php?id=<?= htmlspecialchars($service['id']) ?>" class="service-btn">See more</a>
            </div>

          <?php endwhile; ?>
        </div>

        <div class="see-more">
          <a href="/pages/services.php" class="see-more-btn">See more</a>
        </div>
      </section>

    </main>

    <?php include 'includes/footer.php'; ?>
  </div>

</body>
</html>
