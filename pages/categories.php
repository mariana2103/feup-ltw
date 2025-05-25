<?php
session_start();
require_once '../config.php';
?>

<!DOCTYPE html>
<html lang="pt">
<head>
  <meta charset="UTF-8">
  <title>Categorias</title>
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

  <?php include '../includes/nav.php'; ?>

  <main class="main-container">
    <section class="categories-section">
      <h1 class="section-title">Browse all categories</h1>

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

      <div class="categories-grid">
        <?php
        $stmt = $pdo->query("SELECT id, name FROM categories ORDER BY name ASC");

        while ($cat = $stmt->fetch()) {
            echo "<a href='../category.php?id=" . $cat['id'] . "' class='category-card'>" . htmlspecialchars($cat['name']) . "</a>";
        }
        
        ?>
      </div>
    </section>
  </main>        

  <?php include '../includes/footer.php'; ?>

</body>
</html>
