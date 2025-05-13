<?php

if (!isset($_SESSION['user_id'])) {
    header("Location: ../account/register.php");
    exit();
}

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate selected categories (1 to 3)
    if (isset($_POST['categories']) && count($_POST['categories']) >= 1 && count($_POST['categories']) <= 3) {
        $selected_categories = implode(", ", $_POST['categories']);

        // Update the user preferences in the database
        $stmt = $pdo->prepare("UPDATE users SET favorite_categories = :categories WHERE id = :id");
        $stmt->execute([
            'categories' => $selected_categories,
            'id' => $user_id
        ]);

        $_SESSION['success'] = "Categorias favoritas atualizadas!";
        header("Location: view-profile.php");
        exit();
    } else {
        $_SESSION['error'] = "Por favor, selecione entre 1 e 3 categorias.";
    }
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
  <meta charset="UTF-8">
  <title>Escolher Categorias Favoritas</title>
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

  <?php include '../includes/nav.php'; ?>

  <main class="main-container choose-favorite-categories">
    <section class="categories-section">
      <h1 class="section-title">Escolha suas Categorias Favoritas</h1>
      
      <!-- Display any error or success messages -->
      <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger">
          <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
        </div>
      <?php elseif (isset($_SESSION['success'])): ?>
        <div class="alert alert-success">
          <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
        </div>
      <?php endif; ?>

      <form action="choose-favorite-categories.php" method="POST">
        <div class="categories-grid">
          <?php
          $categories = [
            'Design', 'Programação', 'Marketing', 'Tradução',
            'Fotografia', 'Edição de Vídeo', 'Escrita Criativa', 'Consultoria',
            'Administração', 'Música & Áudio', 'Redes Sociais', 'UX/UI',
            'Suporte Técnico', 'Gestão de Projetos', 'SEO', 'Animação'
          ];

          foreach ($categories as $cat) {
            echo "<div class='category-card' data-category='" . htmlspecialchars($cat) . "'>
                    <label>
                      <input type='radio' name='categories[]' value='" . htmlspecialchars($cat) . "'>
                      " . htmlspecialchars($cat) . "
                    </label>
                  </div>";
          }
          ?>
        </div>
        <button type="submit" class="btn-submit">Salvar Categorias</button>
      </form>
    </section>
  </main>

  <?php include '../includes/footer.php'; ?>

  <script>
    // Handle category selection and toggling of selected class
    const categoryCards = document.querySelectorAll('.category-card');

    categoryCards.forEach(card => {
      card.addEventListener('click', function() {
        // Toggle the 'selected' class
        this.classList.toggle('selected');
        
        // Find the radio input inside the card and check it
        const radio = this.querySelector('input[type="radio"]');
        if (this.classList.contains('selected')) {
          radio.checked = true; // Mark the radio button as checked
        } else {
          radio.checked = false; // Uncheck if unselected
        }
      });
    });
  </script>

</body>
</html>
<?php
session_start();
require_once '../config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: register.php");
    exit();
}

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate selected categories (1 to 3)
    if (isset($_POST['categories']) && count($_POST['categories']) >= 1 && count($_POST['categories']) <= 3) {
        $selected_categories = implode(", ", $_POST['categories']);

        // Update the user preferences in the database
        $stmt = $pdo->prepare("UPDATE users SET favorite_categories = :categories WHERE id = :id");
        $stmt->execute([
            'categories' => $selected_categories,
            'id' => $user_id
        ]);

        $_SESSION['success'] = "Categorias favoritas atualizadas!";
        header("Location: profile.php");
        exit();
    } else {
        $_SESSION['error'] = "Por favor, selecione entre 1 e 3 categorias.";
    }
}
?>
