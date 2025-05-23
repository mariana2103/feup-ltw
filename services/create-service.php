<?php
// create-service.php
session_start();
require_once '../config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: auth/login.php');
    exit();
}

$userId = $_SESSION['user_id'];
$errors = [];

// Fetch categories for select
$catStmt = $pdo->query("SELECT id, name FROM categories ORDER BY name");
$categories = $catStmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title        = trim($_POST['title'] ?? '');
    $description  = trim($_POST['description'] ?? '');
    $categoryId   = intval($_POST['category_id'] ?? 0);
    $price        = floatval($_POST['price'] ?? 0);
    $deliveryTime = intval($_POST['delivery_time'] ?? 0);
    $featuresArr  = $_POST['features'] ?? []; // array of strings

    // Validate
    if ($title === '')       $errors[] = 'Título é obrigatório.';
    if ($description === '') $errors[] = 'Descrição é obrigatória.';
    if ($categoryId <= 0)     $errors[] = 'Seleciona uma categoria.';
    if ($price <= 0)          $errors[] = 'Define um preço válido.';
    if ($deliveryTime <= 0)   $errors[] = 'Define tempo de entrega em dias.';

    if (empty($errors)) {
        // Insert service
        $sql = "INSERT INTO services (freelancer_id, category_id, title, description, price, delivery_time) VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$userId, $categoryId, $title, $description, $price, $deliveryTime]);
        $serviceId = $pdo->lastInsertId();

        // Insert features
        if (is_array($featuresArr) && count($featuresArr)) {
            $featStmt = $pdo->prepare("INSERT INTO service_features (service_id, feature_text) VALUES (?, ?)");
            foreach ($featuresArr as $feat) {
                $feat = trim($feat);
                if ($feat !== '') {
                    $featStmt->execute([$serviceId, $feat]);
                }
            }
        }

        // Handle media upload - FIXED VERSION
        if (!empty($_FILES['media']['name']) && is_array($_FILES['media']['name'])) {
            $mediaStmt = $pdo->prepare("INSERT INTO service_media (service_id, file_path, media_type) VALUES (?, ?, ?)");
            
            // Create upload directory if it doesn't exist
            $uploadDir = __DIR__ . '/../assets/image/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            
            $fileCount = count($_FILES['media']['name']);
            for ($i = 0; $i < $fileCount; $i++) {
                // Skip empty files
                if (empty($_FILES['media']['name'][$i]) || $_FILES['media']['error'][$i] !== UPLOAD_ERR_OK) {
                    continue;
                }
                
                $originalName = basename($_FILES['media']['name'][$i]);
                $tmpPath = $_FILES['media']['tmp_name'][$i];
                $fileSize = $_FILES['media']['size'][$i];
                
                // Validate file size (max 10MB)
                if ($fileSize > 10 * 1024 * 1024) {
                    $errors[] = "Arquivo $originalName é muito grande (máximo 10MB).";
                    continue;
                }
                
                // Get file extension
                $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
                $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'mp4', 'avi', 'mov'];
                
                if (!in_array($extension, $allowedExtensions)) {
                    $errors[] = "Tipo de arquivo não permitido: $originalName";
                    continue;
                }
                
                // Generate unique filename
                $newName = uniqid() . "_" . $originalName;
                $relativePath = "/image/" . $newName; // Path stored in database
                $fullPath = $uploadDir . $newName; // Full server path
                
                // Move uploaded file
                if (move_uploaded_file($tmpPath, $fullPath)) {
                    // Determine media type
                    $mediaType = in_array($extension, ['mp4', 'avi', 'mov']) ? 'video' : 'image';
                    
                    // Save to database
                    $mediaStmt->execute([$serviceId, $relativePath, $mediaType]);
                } else {
                    $errors[] = "Erro ao fazer upload do arquivo: $originalName";
                }
            }
        }

        // If no errors during upload, redirect
        if (empty($errors)) {
            header('Location: ../view.php?id=' . $serviceId);
            exit();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Criar Serviço | Freelance Marketplace</title>
  <link rel="stylesheet" href="../assets/css/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
<?php include '../includes/nav.php'; ?>

<main class="create-service">
  <h2><i class="fas fa-plus-circle"></i> Criar Novo Serviço</h2>
  <?php if (!empty($errors)): ?>
    <div class="form-error">
      <?php foreach ($errors as $err): ?>
        <p><?= htmlspecialchars($err) ?></p>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <form action="create-service.php" method="post" enctype="multipart/form-data" class="form-container">
    
    <!-- Basic Information Section -->
    <div class="form-section">
      <h3><i class="fas fa-info-circle"></i> Informações Básicas</h3>
    </div>

    <div class="form-group">
      <label for="title">
        <i class="fas fa-heading"></i>
        Título do Serviço
      </label>
      <input type="text" name="title" id="title" value="<?= htmlspecialchars($_POST['title'] ?? '') ?>" 
             placeholder="Ex: Desenvolvimento de Website Responsivo" required maxlength="100">
      <div class="help-text">
        <i class="fas fa-lightbulb"></i>
        Escolhe um título claro e atrativo que descreva o teu serviço
      </div>
    </div>

    <div class="form-group">
      <label for="description">
        <i class="fas fa-align-left"></i>
        Descrição Detalhada
      </label>
      <textarea name="description" id="description" rows="6" required 
                placeholder="Descreve detalhadamente o que incluis no teu serviço, metodologia, experiência..."><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
      <div class="help-text">
        <i class="fas fa-info"></i>
        Uma boa descrição aumenta as tuas chances de contratação
      </div>
    </div>
    <div class="form-group">
      <label for="category_id"><i class="fas fa-tags"></i> Categoria</label>
      <select name="category_id" id="category_id" required>
        <option value="">-- Seleciona Categoria --</option>
        <?php foreach ($categories as $cat): ?>
          <option value="<?= $cat['id'] ?>" <?= (($cat['id'] == ($_POST['category_id'] ?? $categoryId)) ? 'selected' : '') ?>>
            <?= htmlspecialchars($cat['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <!-- Pricing & Delivery Section -->
    <div class="form-section">
      <h3><i class="fas fa-euro-sign"></i> Preço & Entrega</h3>
    </div>

    <div class="form-row">
      <div class="form-group">
        <label for="price">
          <i class="fas fa-euro-sign"></i>
          Preço (€)
        </label>
        <input type="number" name="price" id="price" step="0.01" min="5" 
               value="<?= htmlspecialchars($_POST['price'] ?? '') ?>" 
               placeholder="25.00" required>
        <div class="help-text">
          <i class="fas fa-chart-line"></i>
          Preço mínimo: €5.00
        </div>
      </div>

      <div class="form-group">
        <label for="delivery_time">
          <i class="fas fa-clock"></i>
          Tempo de entrega (dias)
        </label>
        <input type="number" name="delivery_time" id="delivery_time" min="1" max="365"
               value="<?= htmlspecialchars($_POST['delivery_time'] ?? '') ?>" 
               placeholder="7" required>
        <div class="help-text">
          <i class="fas fa-calendar-alt"></i>
          Entre 1 e 365 dias
        </div>
      </div>
    </div>

    <!-- Features Section -->
    <div class="form-section">
      <h3><i class="fas fa-star"></i> Características do Serviço</h3>
    </div>

    <div class="form-group">
      <label for="feature-input">
        <i class="fas fa-list-ul"></i>
        Características Incluídas
      </label>
      <div id="feature-tags" class="tags-container">
        <input type="text" id="feature-input" placeholder="Ex: Suporte 24/7, Design Responsivo, SEO Básico..." autocomplete="off">
      </div>
      <div class="help-text">
        <i class="fas fa-keyboard"></i>
        Pressiona Enter para adicionar cada característica
      </div>
    </div>

    <!-- Media Upload Section - FIXED -->
    <div class="form-section">
      <h3><i class="fas fa-images"></i> Galeria de Imagens/Vídeos</h3>
    </div>

    <div class="form-group">
      <label for="media">
        <i class="fas fa-upload"></i>
        Uploads (Imagens/Vídeos)
      </label>
      <input type="file" name="media[]" id="media" accept="image/*,video/*" multiple>
      
      <div id="preview" style="margin-top: 10px; display: flex; gap: 10px; flex-wrap: wrap;"></div>
      <div class="help-text">
        <i class="fas fa-image"></i>
        Adiciona imagens ou vídeos do teu trabalho para aumentar a credibilidade (máximo 10MB por arquivo)
      </div>
    </div>

    <!-- Submit Button -->
    <div class="form-group">
      <button type="submit">
        <i class="fas fa-rocket"></i>
        Criar Serviço
      </button>
    </div>
  </form>
</main>

<?php include '../includes/footer.php'; ?>

<script>
(function(){
  // Feature tag picker with improved UX
  const inputFeat = document.getElementById('feature-input');
  const tagsFeat  = document.getElementById('feature-tags');
  const chosenFeat = new Set();
  
  function addFeatTag(val) {
    const feat = val.trim(); 
    if (!feat || chosenFeat.has(feat) || feat.length > 50) return;
    
    const tag = document.createElement('span'); 
    tag.className = 'tag'; 
    tag.dataset.feat = feat;
    tag.innerHTML = feat + '<span class="remove">&times;</span>';
    
    // Insert before the input
    tagsFeat.insertBefore(tag, inputFeat);
    chosenFeat.add(feat);
    
    const hidden = document.createElement('input');
    hidden.type = 'hidden';
    hidden.name = 'features[]';
    hidden.value = feat;
    hidden.id = 'feat-' + feat.replace(/\s+/g, '-');
    tagsFeat.appendChild(hidden);
    
    inputFeat.value = '';
    inputFeat.focus();
  }
  
  inputFeat.addEventListener('keydown', e => {
    if (e.key === 'Enter') {
      e.preventDefault(); 
      addFeatTag(inputFeat.value);
    }
  });
  
  tagsFeat.addEventListener('click', e => {
    if (!e.target.classList.contains('remove')) return;
    const tag = e.target.closest('.tag');
    const f = tag.dataset.feat;
    tag.remove();
    document.getElementById('feat-' + f.replace(/\s+/g, '-'))?.remove();
    chosenFeat.delete(f);
    inputFeat.focus();
  });

  // File preview functionality - SIMPLIFIED
  const mediaInput = document.getElementById('media');
  const preview = document.getElementById('preview');

  mediaInput.addEventListener('change', () => {
    preview.innerHTML = ''; // Clear previous previews
    
    Array.from(mediaInput.files).forEach(file => {
      if (file.type.startsWith('image/')) {
        const reader = new FileReader();
        reader.onload = e => {
          const img = document.createElement('img');
          img.src = e.target.result;
          img.style.width = '100px';
          img.style.height = '100px';
          img.style.objectFit = 'cover';
          img.style.border = '2px solid #ddd';
          img.style.borderRadius = '8px';
          preview.appendChild(img);
        };
        reader.readAsDataURL(file);
      } else if (file.type.startsWith('video/')) {
        const video = document.createElement('video');
        video.style.width = '100px';
        video.style.height = '100px';
        video.style.objectFit = 'cover';
        video.style.border = '2px solid #ddd';
        video.style.borderRadius = '8px';
        video.controls = true;
        video.src = URL.createObjectURL(file);
        preview.appendChild(video);
      }
    });
  });
})();
</script>

</body>
</html>