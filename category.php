<?php
session_start();
require_once 'config.php';

// Get category ID from query
$categoryId = isset($_GET['id']) ? intval($_GET['id']) : null;
if (!$categoryId) {
    die('⚠️ Categoria não especificada.');
}

// Fetch category details
$stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
$stmt->execute([$categoryId]);
$category = $stmt->fetch();

if (!$category) {
    die('Category not found');
}

// Build base SQL query
$sql = "SELECT s.id, s.title, s.price, sm.file_path AS image, u.username
        FROM services s
        JOIN users u ON s.freelancer_id = u.id
        LEFT JOIN service_media sm ON sm.id = (
            SELECT id FROM service_media
            WHERE service_id = s.id AND media_type = 'image'
            ORDER BY created_at ASC
            LIMIT 1
        )
        WHERE s.category_id = :category_id";

$params = [':category_id' => $categoryId];
if (!empty($_GET['q'])) {
    $sql .= " AND s.title LIKE :search";
    $params[':search'] = '%' . $_GET['q'] . '%';
}


// Add filters based on GET parameters
if (!empty($_GET['preco_min'])) {
    $sql .= " AND s.price >= :preco_min";
    $params[':preco_min'] = floatval($_GET['preco_min']);
}

if (!empty($_GET['preco_max'])) {
    $sql .= " AND s.price <= :preco_max";
    $params[':preco_max'] = floatval($_GET['preco_max']);
}

// Add sorting
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'recent';
switch ($sort) {
    case 'price_asc':
        $sql .= " ORDER BY s.price ASC";
        break;
    case 'price_desc':
        $sql .= " ORDER BY s.price DESC";
        break;
    case 'popular':
        // You might need to join with order/views table here
        $sql .= " ORDER BY s.views DESC";
        break;
    default: // recent
        $sql .= " ORDER BY s.created_at DESC";
}

// Execute query
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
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
<div class="page-wrapper">
    <?php include 'includes/nav.php'; ?>

    <main class="main-container page-content">
    <section class="category-services">
        <h1> <?= htmlspecialchars($category['name']) ?> Services</h1>

        <!-- Search -->
        <div class="filter-button">
        <form method="GET" action="" style="flex-wrap: nowrap;">
  <input type="hidden" name="id" value="<?= $categoryId ?>">
  <label for="search-query" style="white-space: nowrap;"></label>
  <input
    type="text"
    id="search-query"
    name="q"
    placeholder="Search up your needs… we’ll do the rest!"
    value="<?= htmlspecialchars($_GET['q'] ?? '') ?>"
    style="flex: 1;"
  >
  <button type="submit" style="flex-shrink: 0;">Search</button>
</form>

    </div>
        
        <!-- Filter Section -->
        <div class="filter-button">
            <form method="GET" action="">
                <input type="hidden" name="id" value="<?= $categoryId ?>">
                
                <label>Minimum price:</label>
                <input type="number" name="preco_min" 
                       value="<?= htmlspecialchars($_GET['preco_min'] ?? '') ?>" 
                       min="0" step="0.01" placeholder="Minimum">
                
                <label>Maximum price:</label>
                <input type="number" name="preco_max" 
                       value="<?= htmlspecialchars($_GET['preco_max'] ?? '') ?>" 
                       min="0" step="0.01" placeholder="Maximum">

                
                <button type="submit">Apply</button>
            </form>
        </div>

        <div class="item-list">
            <?php foreach ($services as $service): ?>
                <div class="item service-card">
                    <?php if ($service['image']): ?>
                        <img src="assets/<?= htmlspecialchars($service['image']) ?>" alt="Imagem do serviço" class="service-image">
                    <?php else: ?>
                        <img src="assets/images/default-service.jpg" alt="Imagem padrão" class="service-image">
                    <?php endif; ?>
                    <h3><?= htmlspecialchars($service['title']) ?></h3>
                    <p>por <?= htmlspecialchars($service['username']) ?></p>
                    <p><strong><?= number_format($service['price'], 2) ?>€</strong></p>
                    <a href="view.php?id=<?= $service['id'] ?>" class="btn-small">See more</a>
                </div>
            <?php endforeach; ?>

            <?php if (empty($services)): ?>
                <p class="erro-servicos">No services found with current filters</p>
            <?php endif; ?>
        </div>
    </section>
</main>
</div>

<?php include 'includes/footer.php'; ?>

</body>
</html>