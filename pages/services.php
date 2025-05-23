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

      <div class="filter-button">

        <form method="GET" action="">

          <label>Categoria: </label>
          <select name="categoria">
          <option value="">Todas</option>
          <?php
            $catStmt = $pdo->query("SELECT id, name FROM categories ORDER BY name ASC");
            while ($cat = $catStmt->fetch()):
            $selected = ($_GET['categoria'] ?? '') == $cat['id'] ? 'selected' : '';
            echo "<option value='{$cat['id']}' $selected>" . htmlspecialchars($cat['name']) . "</option>";
            endwhile;
          ?>
          </select>

          <label>Preço mínimo:</label>
          <input type="number" name="preco_min" value="<?= htmlspecialchars($_GET['preco_min'] ?? '') ?>" min="0" step="0.01">

          <label>Preço máximo:</label>
          <input type="number" name="preco_max" value="<?= htmlspecialchars($_GET['preco_max'] ?? '') ?>" min="0" step="0.01">

          <button type="submit">Filtrar</button>
      </form>
        
    </div>
  

      <div class="services-grid">
        <?php


$sql = "
  SELECT s.id, s.title, s.price, u.username, sm.file_path AS image
  FROM services s
  JOIN users u ON s.freelancer_id = u.id
  LEFT JOIN (
    SELECT service_id, file_path
    FROM service_media
    WHERE media_type = 'image'
    AND (service_id, created_at) IN (
      SELECT service_id, MIN(created_at)
      FROM service_media
      WHERE media_type = 'image'
      GROUP BY service_id
    )
  ) sm ON sm.service_id = s.id
  WHERE 1=1
";



    $params = [];

    if (!empty($_GET['categoria'])) {
        $sql .= " AND s.category_id = :categoria";
        $params[':categoria'] = $_GET['categoria'];
    }

    if (!empty($_GET['preco_min'])) {
        $sql .= " AND s.price >= :preco_min";
        $params[':preco_min'] = $_GET['preco_min'];
    }

    if (!empty($_GET['preco_max'])) {
        $sql .= " AND s.price <= :preco_max";
        $params[':preco_max'] = $_GET['preco_max'];
    }

    $sql .= " ORDER BY s.created_at DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);




        $services = $stmt->fetchAll();

if (count($services) === 0): ?>
  <p style="text-align: center; font-size: 1.1rem; color: #555; margin-top: 2rem;">
    No services available.
  </p>
<?php else:
  foreach ($services as $service):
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
<?php
  endforeach;
endif;
?>



        
      </div>
    </section>
  </main>
  </div>

  <?php include '../includes/footer.php'; ?>
</body>
</html>
