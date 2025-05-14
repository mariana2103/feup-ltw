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
      <h1 class="section-title">Explora todas as Categorias</h1>

      <div class="categories-grid">
        <?php
        $categories = [
          'Design', 'Programação', 'Marketing', 'Tradução',
          'Fotografia', 'Edição de Vídeo', 'Escrita Criativa', 'Consultoria',
          'Administração', 'Música & Áudio', 'Redes Sociais', 'UX/UI',
          'Suporte Técnico', 'Gestão de Projetos', 'SEO', 'Animação'
        ];

        foreach ($categories as $cat) {
          echo "<div class='category-card'>" . htmlspecialchars($cat) . "</div>";
        }
        ?>
      </div>
    </section>
  </main>        

  <?php include '../includes/footer.php'; ?>

</body>
</html>
