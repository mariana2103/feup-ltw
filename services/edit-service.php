<?php
// edit-service.php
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

// Get service ID from URL
$serviceId = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Verify service exists and belongs to user
$serviceStmt = $pdo->prepare("SELECT * FROM services WHERE id = ? AND freelancer_id = ?");
$serviceStmt->execute([$serviceId, $userId]);
$service = $serviceStmt->fetch(PDO::FETCH_ASSOC);

if (!$service) {
    header('Location: ../services.php');
    exit();
}

// Get existing features
$featStmt = $pdo->prepare("SELECT feature_text FROM service_features WHERE service_id = ?");
$featStmt->execute([$serviceId]);
$existingFeatures = $featStmt->fetchAll(PDO::FETCH_COLUMN, 0);

// Get existing media
$mediaStmt = $pdo->prepare("SELECT id, file_path, media_type FROM service_media WHERE service_id = ?");
$mediaStmt->execute([$serviceId]);
$existingMedia = $mediaStmt->fetchAll(PDO::FETCH_ASSOC);


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_service'])) {
  try {
      $pdo->beginTransaction();

      // Apagar media do disco e da base de dados
      $mediaStmt = $pdo->prepare("SELECT file_path FROM service_media WHERE service_id = ?");
      $mediaStmt->execute([$serviceId]);
      $mediaFiles = $mediaStmt->fetchAll(PDO::FETCH_COLUMN);

      foreach ($mediaFiles as $filePath) {
          $fullPath = __DIR__ . '/../assets' . $filePath;
          if (file_exists($fullPath)) {
              unlink($fullPath);
          }
      }

      // Apagar media da base de dados
      $pdo->prepare("DELETE FROM service_media WHERE service_id = ?")->execute([$serviceId]);

      // Apagar features
      $pdo->prepare("DELETE FROM service_features WHERE service_id = ?")->execute([$serviceId]);

      // Apagar serviço
      $pdo->prepare("DELETE FROM services WHERE id = ? AND freelancer_id = ?")->execute([$serviceId, $userId]);

      $pdo->commit();

      // Redirecionar para lista de serviços
      header('Location: ../services.php?msg=servico_eliminado');
      exit();

  } catch (Exception $e) {
      $pdo->rollBack();
      $errors[] = "Erro ao eliminar serviço: " . $e->getMessage();
  }

}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title        = trim($_POST['title'] ?? '');
    $description  = trim($_POST['description'] ?? '');
    $categoryId   = intval($_POST['category_id'] ?? 0);
    $price        = floatval($_POST['price'] ?? 0);
    $deliveryTime = intval($_POST['delivery_time'] ?? 0);
    $featuresArr  = $_POST['features'] ?? [];
    $deletedIds   = array_filter(explode(',', $_POST['deleted_media'] ?? ''), 'is_numeric');

    // Validate
    if ($title === '')       $errors[] = 'Título é obrigatório.';
    if ($description === '') $errors[] = 'Descrição é obrigatória.';
    if ($categoryId <= 0)     $errors[] = 'Seleciona uma categoria.';
    if ($price <= 0)          $errors[] = 'Define um preço válido.';
    if ($deliveryTime <= 0)   $errors[] = 'Define tempo de entrega em dias.';

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // Update service
            $sql = "UPDATE services SET category_id = ?, title = ?, description = ?, price = ?, delivery_time = ? WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$categoryId, $title, $description, $price, $deliveryTime, $serviceId]);

            // Handle features - delete all and reinsert
            $pdo->prepare("DELETE FROM service_features WHERE service_id = ?")->execute([$serviceId]);
            if (is_array($featuresArr) && count($featuresArr)) {
                $featStmt = $pdo->prepare("INSERT INTO service_features (service_id, feature_text) VALUES (?, ?)");
                foreach ($featuresArr as $feat) {
                    $feat = trim($feat);
                    if ($feat !== '') {
                        $featStmt->execute([$serviceId, $feat]);
                    }
                }
            }

            // Handle deleted media
            if (!empty($deletedIds)) {
                // Get file paths before deleting from database
                $placeholders = implode(',', array_fill(0, count($deletedIds), '?'));
                $selectStmt = $pdo->prepare("SELECT file_path FROM service_media WHERE id IN ($placeholders) AND service_id = ?");
                $params = array_merge($deletedIds, [$serviceId]);
                $selectStmt->execute($params);
                $filesToDelete = $selectStmt->fetchAll(PDO::FETCH_COLUMN);

                // Delete from database
                $deleteStmt = $pdo->prepare("DELETE FROM service_media WHERE id IN ($placeholders) AND service_id = ?");
                $deleteStmt->execute($params);

                // Delete physical files
                foreach ($filesToDelete as $filePath) {
                    $fullPath = __DIR__ . '/../assets' . $filePath;
                    if (file_exists($fullPath)) {
                        if (!unlink($fullPath)) {
                            error_log("Erro ao apagar o ficheiro: $fullPath");
                        }
                    }
                }
            }

            // Handle new media upload
            if (!empty($_FILES['media']['name']) && is_array($_FILES['media']['name'])) {
                $mediaStmt = $pdo->prepare("INSERT INTO service_media (service_id, file_path, media_type) VALUES (?, ?, ?)");
                
                $uploadDir = __DIR__ . '/../assets';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                
                $fileCount = count($_FILES['media']['name']);
                for ($i = 0; $i < $fileCount; $i++) {
                    if (empty($_FILES['media']['name'][$i]) || $_FILES['media']['error'][$i] !== UPLOAD_ERR_OK) {
                        continue;
                    }
                    
                    $originalName = basename($_FILES['media']['name'][$i]);
                    $tmpPath = $_FILES['media']['tmp_name'][$i];
                    $fileSize = $_FILES['media']['size'][$i];
                    
                    if ($fileSize > 10 * 1024 * 1024) {
                        $errors[] = "Arquivo $originalName é muito grande (máximo 10MB).";
                        continue;
                    }
                    
                    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
                    $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'mp4', 'avi', 'mov'];
                    
                    if (!in_array($extension, $allowedExtensions)) {
                        $errors[] = "Tipo de arquivo não permitido: $originalName";
                        continue;
                    }
                    
                    $newName = uniqid() . "_" . $originalName;
                    $relativePath = "/image/" . $newName;
                    $fullPath = $uploadDir . $relativePath;
                    
                    if (move_uploaded_file($tmpPath, $fullPath)) {
                        $mediaType = in_array($extension, ['mp4', 'avi', 'mov']) ? 'video' : 'image';
                        $mediaStmt->execute([$serviceId, $relativePath, $mediaType]);
                    } else {
                        $errors[] = "Erro ao fazer upload do arquivo: $originalName";
                    }
                }
            }

            if (empty($errors)) {
                $pdo->commit();
                header('Location: ../view.php?id=' . $serviceId);
                exit();
            } else {
                $pdo->rollBack();
            }
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = "Erro ao atualizar serviço: " . $e->getMessage();
        }
    }
} else {
    // Pre-fill form with existing data
    $_POST['title'] = $service['title'];
    $_POST['description'] = $service['description'];
    $_POST['category_id'] = $service['category_id'];
    $_POST['price'] = $service['price'];
    $_POST['delivery_time'] = $service['delivery_time'];
    $_POST['features'] = $existingFeatures;
}

?>
<!DOCTYPE html>
<html lang="pt">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Editar Serviço | Freelance Marketplace</title>
  <link rel="stylesheet" href="../assets/css/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
  
</head>
<body>
<?php include '../includes/nav.php'; ?>

<main class="create-service">
  <h2><i class="fas fa-edit"></i> Editar Serviço</h2>
  <?php if (!empty($errors)): ?>
    <div class="form-error">
      <?php foreach ($errors as $err): ?>
        <p><?= htmlspecialchars($err) ?></p>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <form action="edit-service.php?id=<?= $serviceId ?>" method="post" enctype="multipart/form-data" class="form-container">
    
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
          <option value="<?= $cat['id'] ?>" <?= (($cat['id'] == ($_POST['category_id'] ?? $service['category_id'])) ? 'selected' : '') ?>>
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
               value="<?= htmlspecialchars($_POST['price'] ?? $service['price']) ?>" 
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
               value="<?= htmlspecialchars($_POST['delivery_time'] ?? $service['delivery_time']) ?>" 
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
        <?php foreach ($_POST['features'] ?? $existingFeatures as $feat): ?>
          <span class="tag" data-feat="<?= htmlspecialchars($feat) ?>">
            <?= htmlspecialchars($feat) ?><span class="remove">&times;</span>
            <input type="hidden" name="features[]" value="<?= htmlspecialchars($feat) ?>" id="feat-<?= str_replace(' ', '-', $feat) ?>">
          </span>
        <?php endforeach; ?>
        <input type="text" id="feature-input" placeholder="Ex: Suporte 24/7, Design Responsivo, SEO Básico..." autocomplete="off">
      </div>
      <div class="help-text">
        <i class="fas fa-keyboard"></i>
        Pressiona Enter para adicionar cada característica
      </div>
    </div>

    <!-- Media Upload Section -->
    <div class="form-section">
      <h3><i class="fas fa-images"></i> Galeria de Imagens/Vídeos</h3>
    </div>

    <div class="form-group">
      <label>
        <i class="fas fa-images"></i>
        Mídia Existente
      </label>
      <div class="existing-media" id="existing-media" style="display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 15px;">
        <?php foreach ($existingMedia as $media): ?>
          <div class="media-item" data-media-id="<?= $media['id'] ?>" style="position: relative; width: 100px; height: 100px;">
            <?php if ($media['media_type'] === 'image'): ?>
                <img src="../assets<?= htmlspecialchars($media['file_path']) ?>"
                   style="width: 100%; height: 100%; object-fit: cover; border: 1px solid #ddd; border-radius: 4px;">
            <?php else: ?>
              <video src="../assets<?= htmlspecialchars($media['file_path']) ?>" 
                     style="width: 100%; height: 100%; object-fit: cover; border: 1px solid #ddd; border-radius: 4px;"
                     controls></video>
            <?php endif; ?>
            <button type="button" 
                    class="remove-media-btn"
                    data-media-id="<?= $media['id'] ?>"
                    style="position: absolute; top: 2px; right: 2px; background: red; color: white; border: none; border-radius: 50%; width: 20px; height: 20px; cursor: pointer; font-size: 12px; line-height: 1; padding: 0;">
              ×
            </button>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="form-group">
      <label for="media">
        <i class="fas fa-upload"></i>
        Adicionar Novos Uploads (Imagens/Vídeos)
      </label>
      <input type="file" name="media[]" id="media" accept="image/*,video/*" multiple>
      
      
      <div id="preview" style="margin-top: 10px; display: flex; gap: 10px; flex-wrap: wrap;"></div>
      <div class="help-text">
        <i class="fas fa-image"></i>
        Adiciona novas imagens ou vídeos do teu trabalho (máximo 10MB por arquivo)
      </div>
    </div>
    <input type="hidden" name="deleted_media" id="deleted_media">

    <!-- Submit Button -->
    <div class="form-group">
      <button type="submit">
        <i class="fas fa-save"></i>
        Atualizar Serviço
      </button>
    </div>
        <!-- botão para eliminar serviço -->
        <div class="form-groups" style="margin-top: 30px;">
    <button 
      type="submit" 
      name="delete_service" 
      value="1" 
      class="delete-service-btn"
      onclick="return confirm('Tens a certeza que queres eliminar este serviço? Esta ação não pode ser desfeita.');">
      <i class="fas fa-trash"></i> Eliminar Serviço
    </button>

    </div>
  </form>
</main>

<?php include '../includes/footer.php'; ?>
<script>
(function () {
  // Feature tag picker with improved UX
  const inputFeat = document.getElementById('feature-input');
  const tagsFeat = document.getElementById('feature-tags');
  const chosenFeat = new Set(<?= json_encode($_POST['features'] ?? $existingFeatures) ?>);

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

  // Handle removal of existing media
  const deletedMediaField = document.getElementById('deleted_media');
  let deletedMediaIds = [];

  document.addEventListener('click', function(e) {
    if (e.target.classList.contains('remove-media-btn')) {
      e.preventDefault();
      const mediaItem = e.target.closest('.media-item');
      const mediaId = e.target.getAttribute('data-media-id');
      
      // Add to deleted media list
      if (!deletedMediaIds.includes(mediaId)) {
        deletedMediaIds.push(mediaId);
        deletedMediaField.value = deletedMediaIds.join(',');
      }
      
      // Remove from DOM
      mediaItem.remove();
    }
  });
const mediaInput = document.getElementById('media');
const preview = document.getElementById('preview');

mediaInput.addEventListener('change', function () {
  // Para cada arquivo selecionado...
  Array.from(this.files).forEach((file, index) => {
    const previewItem = document.createElement('div');
    previewItem.style.position = 'relative';
    previewItem.style.width = '100px';
    previewItem.style.height = '100px';
    previewItem.style.margin = '5px';
    previewItem.dataset.fileIndex = index;

    // Se for imagem, criar preview com FileReader
    if (file.type.startsWith('image/')) {
      const reader = new FileReader();
      reader.onload = e => {
        const img = document.createElement('img');
        img.src = e.target.result;
        img.style.width = '100%';
        img.style.height = '100%';
        img.style.objectFit = 'cover';
        img.style.border = '1px solid #ddd';
        img.style.borderRadius = '4px';
        previewItem.appendChild(img);
      };
      reader.readAsDataURL(file);

    // Se for vídeo, criar preview com URL.createObjectURL
    } else if (file.type.startsWith('video/')) {
      const video = document.createElement('video');
      video.src = URL.createObjectURL(file);
      video.style.width = '100%';
      video.style.height = '100%';
      video.style.objectFit = 'cover';
      video.style.border = '1px solid #ddd';
      video.style.borderRadius = '4px';
      video.controls = true;
      previewItem.appendChild(video);
    }

    // Botão para remover só o preview visual
    const removeBtn = document.createElement('button');
    removeBtn.type = 'button';
    removeBtn.innerHTML = '×';
    removeBtn.style.position = 'absolute';
    removeBtn.style.top = '2px';
    removeBtn.style.right = '2px';
    removeBtn.style.background = 'red';
    removeBtn.style.color = 'white';
    removeBtn.style.border = 'none';
    removeBtn.style.borderRadius = '50%';
    removeBtn.style.width = '20px';
    removeBtn.style.height = '20px';
    removeBtn.style.cursor = 'pointer';
    removeBtn.style.fontSize = '12px';
    removeBtn.style.lineHeight = '1';
    removeBtn.style.padding = '0';

    removeBtn.addEventListener('click', function () {
      previewItem.remove(); // Remove só o preview da interface
    });

    previewItem.appendChild(removeBtn);
    preview.appendChild(previewItem);
  });
});

})();
</script>

</body>
</html>