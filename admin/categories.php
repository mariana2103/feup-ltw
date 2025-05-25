<?php
session_start();
require_once '../config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['is_admin'] != 1) {
    header("Location: ../index.php");
    exit();
}

$errors = [];

// Criar nova categoria
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['new_category'])) {
    $name = trim($_POST['new_category']);
    if ($name !== '') {
        $stmt = $pdo->prepare("INSERT INTO categories (name) VALUES (?)");
        $stmt->execute([$name]);
    } else {
        $errors[] = "Category name cannot be empty.";
    }
}

// Eliminar categoria
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
    $stmt->execute([$id]);
}

// Obter categorias
$stmt = $pdo->query("SELECT id, name FROM categories ORDER BY name");
$categories = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Categories</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<?php include '../includes/nav.php'; ?>

<main class="main-container admin-categories">
  <h1 class="section-title">Manage Categories</h1>

  <form method="POST" action="" class="category-form">
    <input type="text" name="new_category" placeholder="New category name" required>
    <button type="submit" class="btn1">Add Category</button>
  </form>

  <?php if (!empty($errors)): ?>
    <div class="alert-msg">
        <?php foreach ($errors as $e): ?>
            <p><?= htmlspecialchars($e) ?></p>
        <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <table class="styled-table">
    <thead>
      <tr>
        <th>#</th>
        <th>Category Name</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($categories as $index => $cat): ?>
        <tr>
          <td><?= $index + 1 ?></td>
          <td><?= htmlspecialchars($cat['name']) ?></td>
          <td>
            <a href="?delete=<?= $cat['id'] ?>" class="action-btn danger" onclick="return confirm('Are you sure?')">Delete</a>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</main>



<?php include '../includes/footer.php'; ?>
</body>
</html>
