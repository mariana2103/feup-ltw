<?php
session_start();
require_once 'config.php';

$search = trim($_GET['q'] ?? '');

if ($search === '') {
    header('Location: index.php');
    exit();
}

$sql = "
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
JOIN categories c ON s.category_id = c.id
WHERE s.title LIKE :search OR c.name LIKE :search
ORDER BY s.created_at DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute([':search' => "%$search%"]);
$results = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="pt">
<head>
  <meta charset="UTF-8">
  <title>Search Results for <?= htmlspecialchars($search) ?></title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<?php include 'includes/nav.php'; ?>

<main class="main-container page-content">
  <h1 class="page-title">Search results for "<?= htmlspecialchars($search) ?>"</h1>

  <?php if (empty($results)): ?>
    <p>No results found.</p>
  <?php else: ?>
    <div class="responsive-service-list">
      <?php foreach ($results as $service): ?>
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
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</main>

<?php include 'includes/footer.php'; ?>
</body>
</html>
