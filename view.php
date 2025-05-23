<?php
session_start();
require_once 'config.php';

// Validar o ID
$serviceId = isset($_GET['id']) ? intval($_GET['id']) : null;
if (!$serviceId) {
    die('Serviço não especificado.');
}

// Buscar informações do serviço
$stmt = $pdo->prepare("
    SELECT s.*, u.username, u.profile_picture, c.name AS category_name,
           AVG(r.rating) AS avg_rating, COUNT(r.id) AS total_reviews
    FROM services s
    JOIN users u ON s.freelancer_id = u.id
    JOIN categories c ON s.category_id = c.id
    LEFT JOIN reviews r ON s.id = r.service_id
    WHERE s.id = ?
    GROUP BY s.id
");
$stmt->execute([$serviceId]);
$service = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$service) {
    die('Serviço não encontrado.');
}

// Check if current user is the owner of this service
$isOwner = isset($_SESSION['user_id']) && $_SESSION['user_id'] == $service['freelancer_id'];

// Buscar todas as imagens do serviço
$stmt = $pdo->prepare("
    SELECT file_path
    FROM service_media
    WHERE service_id = ?
    ORDER BY id
");
$stmt->execute([$serviceId]);
$serviceImages = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Buscar comentários/reviews
$stmt = $pdo->prepare("
    SELECT r.*, u.username, u.profile_picture
    FROM reviews r
    JOIN users u ON r.user_id = u.id
    WHERE r.service_id = ?
    ORDER BY r.created_at DESC
");
$stmt->execute([$serviceId]);
$reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Buscar features do serviço
$stmt = $pdo->prepare("
    SELECT feature_text, feature_icon
    FROM service_features
    WHERE service_id = ?
");
$stmt->execute([$serviceId]);
$serviceFeatures = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Buscar serviços relacionados
$stmt = $pdo->prepare("
    SELECT s.id, s.title, s.price, sm.file_path AS image, u.username
    FROM services s
    JOIN users u ON s.freelancer_id = u.id
    LEFT JOIN service_media sm ON s.id = sm.service_id
    WHERE s.category_id = ? AND s.id != ?
    ORDER BY RANDOM()
    LIMIT 4
");
$stmt->execute([$service['category_id'], $serviceId]);
$relatedServices = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Processar envio de comentário
if ($_POST && isset($_POST['comment']) && isset($_SESSION['user_id'])) {
    $comment = trim($_POST['comment']);
    $rating = intval($_POST['rating']);
    
    if (!empty($comment) && $rating >= 1 && $rating <= 5) {
        // Check if user already reviewed this service
        $checkStmt = $pdo->prepare("SELECT id FROM reviews WHERE service_id = ? AND user_id = ?");
        $checkStmt->execute([$serviceId, $_SESSION['user_id']]);
        
        if (!$checkStmt->fetch()) {
            $stmt = $pdo->prepare("
                INSERT INTO reviews (service_id, user_id, rating, comment, created_at)
                VALUES (?, ?, ?, ?, NOW())
            ");
            $stmt->execute([$serviceId, $_SESSION['user_id'], $rating, $comment]);
        }
        header("Location: view.php?id=" . $serviceId);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($service['title']) ?> | Serviço</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/carousel.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
<div class="page-wrapper">
    <?php include 'includes/nav.php'; ?>
    <main class="main-container page-content">
        <div class="service-page">
            <!-- Service Header -->
            <div class="service-header">
                <div class="service-image-container">
                    <?php if (!empty($serviceImages)): ?>
                        <!-- Image Carousel -->
                        <div class="image-carousel">
                            <div class="carousel-container">
                                <div class="carousel-slides">
                                    <?php foreach ($serviceImages as $index => $image): ?>
                                        <div class="carousel-slide <?= $index === 0 ? 'active' : '' ?>">
                                            <img src="../assets<?= htmlspecialchars($image['file_path']) ?>" alt="Imagem do serviço <?= $index + 1 ?>">
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                
                                <?php if (count($serviceImages) > 1): ?>
                                    <!-- Navigation arrows -->
                                    <button class="carousel-btn carousel-prev" onclick="changeSlide(-1)">
                                        <i class="fas fa-chevron-left"></i>
                                    </button>
                                    <button class="carousel-btn carousel-next" onclick="changeSlide(1)">
                                        <i class="fas fa-chevron-right"></i>
                                    </button>
                                    
                                    <!-- Dots indicator -->
                                    <div class="carousel-dots">
                                        <?php foreach ($serviceImages as $index => $image): ?>
                                            <button class="carousel-dot <?= $index === 0 ? 'active' : '' ?>" onclick="currentSlide(<?= $index + 1 ?>)"></button>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php else: ?>
                        <img src="assets/images/default-service.jpg" alt="Imagem padrão" class="service-main-image">
                    <?php endif; ?>
                </div>
                
                <div class="service-info">
                    <h1 class="service-title"><?= htmlspecialchars($service['title']) ?></h1>
                    
                    <!-- Service Meta Info -->
                    <div class="service-meta">
                        <div class="freelancer-info">
                            <?php if ($service['profile_picture']): ?>
                                <img src="uploads/<?= htmlspecialchars($service['profile_picture']) ?>" alt="Profile" class="freelancer-avatar">
                            <?php else: ?>
                                <div class="freelancer-avatar-placeholder">
                                    <i class="fas fa-user"></i>
                                </div>
                            <?php endif; ?>
                            <div class="freelancer-details">
                                <span class="freelancer-name"><?= htmlspecialchars($service['username']) ?></span>
                                <span class="service-category"><?= htmlspecialchars($service['category_name']) ?></span>
                            </div>
                        </div>
                        <!-- Rating Display -->
                        <div class="service-rating" style="display: flex; align-items: center; gap: 15px;">
                            <div class="stars">
                                <?php 
                                $rating = $service['avg_rating'] ? round($service['avg_rating'], 1) : 0;
                                for ($i = 1; $i <= 5; $i++): 
                                ?>
                                    <i class="fas fa-star <?= $i <= $rating ? 'filled' : '' ?>"></i>
                                <?php endfor; ?>
                            </div>
                            <span class="rating-text"><?= $rating ?> (<?= $service['total_reviews'] ?> avaliações)</span>
                            
                            <?php if (!$isOwner): ?>
                                <!-- Submit rating link/button -->
                                <a href="submit_rating.php" class="btn btn-link">
                                    Submeter Avaliação
                                </a>
                            <?php endif; ?>
                        </div>

                    </div>
                    
                    <!-- Service Description -->
                    <div class="service-description">
                        <h3>Sobre este serviço</h3>
                        <p><?= nl2br(htmlspecialchars($service['description'])) ?></p>
                    </div>
                    
                    <!-- Service Details -->
                    <div class="service-details-grid">
                        <div class="service-detail-item">
                            <i class="fas fa-clock"></i>
                            <span>Entrega em <?= $service['delivery_time'] ?> dias</span>
                        </div>
                        <div class="service-detail-item">
                            <i class="fas fa-tag"></i>
                            <span><?= htmlspecialchars($service['category_name']) ?></span>
                        </div>
                    </div>
                </div>
                                
                <!-- Purchase/Owner Panel -->
                <div class="purchase-panel">
                    <div class="price-display">
                        <span class="price"><?= number_format($service['price'], 2) ?>€</span>
                    </div>

                    <?php if ($isOwner): ?>
                        <!-- Owner/Seller Actions -->
                        <div class="owner-actions btn-container">
                            <a href="services/edit-service.php?id=<?= $serviceId ?>" class="btn-primary edit-btn">
                                <i class="fas fa-edit"></i>
                                Editar Serviço
                            </a>

                            <a href="freelancer/orders.php?service_id=<?= $serviceId ?>" class="btn-secondary orders-btn">
                                <i class="fas fa-list-alt"></i>
                                Ver Encomendas
                            </a>
                        </div>

                    <?php else: ?>
                        <!-- Buyer Actions -->
                        <div class="action-buttons btn-container">
                        <button class="btn-primary purchase-btn" onclick="openModal()">
                            <i class="fas fa-shopping-cart"></i>
                            Comprar Agora
                            </button>


                            <a class="btn-secondary message-btn" href="services/service_chat.php?service_id=<?= $serviceId ?>">
                                <i class="fas fa-envelope"></i>
                                Enviar Mensagem
                            </a>
                        </div>
                    <?php endif; ?>

                    <div class="service-features">
                        <?php if (!empty($serviceFeatures)): ?>
                            <?php foreach ($serviceFeatures as $feature): ?>
                            <div class="feature-item">
                                <i class="<?= htmlspecialchars($feature['feature_icon']) ?>"></i>
                                <span><?= htmlspecialchars($feature['feature_text']) ?></span>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            
            <!-- Related Services -->
            <?php if (!empty($relatedServices)): ?>
                
            <div class="related-services">
                <h2>Serviços Relacionados</h2>
                <div class="related-services-grid">
                    <?php foreach ($relatedServices as $related): ?>
                    <div class="related-service-item">
                        <a href="view.php?id=<?= $related['id'] ?>">
                            <?php if ($related['image']): ?>
                                <img src="assets/<?= htmlspecialchars($related['image']) ?>" alt="Service Image">
                            <?php else: ?>
                                <img src="assets/images/default-service.jpg" alt="Default Image">
                            <?php endif; ?>
                            <div class="related-service-info">
                                <h4><?= htmlspecialchars($related['title']) ?></h4>
                                <p>por <?= htmlspecialchars($related['username']) ?></p>
                                <span class="price"><?= number_format($related['price'], 2) ?>€</span>
                            </div>
                        </a>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </main>
    <?php include 'includes/footer.php'; ?>
</div>

<!-- Modal do Chat -->
<div id="chatModal" class="chat-modal">
    <div class="chat-modal-content">
        <span class="chat-close" id="closeChatModal">&times;</span>
        <iframe id="chatIframe" src="" frameborder="0" style="width:100%;height:400px;"></iframe>
    </div>
</div>

<script>
// Carousel functionality
let currentSlideIndex = 0;
const slides = document.querySelectorAll('.carousel-slide');
const dots = document.querySelectorAll('.carousel-dot');

function showSlide(index) {
    // Hide all slides
    slides.forEach(slide => slide.classList.remove('active'));
    dots.forEach(dot => dot.classList.remove('active'));
    
    // Show current slide
    if (slides[index]) {
        slides[index].classList.add('active');
        dots[index]?.classList.add('active');
    }
}

function changeSlide(direction) {
    currentSlideIndex += direction;
    
    if (currentSlideIndex >= slides.length) {
        currentSlideIndex = 0;
    } else if (currentSlideIndex < 0) {
        currentSlideIndex = slides.length - 1;
    }
    
    showSlide(currentSlideIndex);
}

function currentSlide(index) {
    currentSlideIndex = index - 1;
    showSlide(currentSlideIndex);
}

// Purchase button functionality (for buyers only)
document.querySelector('.purchase-btn')?.addEventListener('click', function() {
    // Add purchase logic here
    alert('Funcionalidade de compra será implementada');
});

// Message button functionality (abre modal tipo messenger)
document.querySelector('.message-btn')?.addEventListener('click', function(e) {
    e.preventDefault();
    const chatModal = document.getElementById('chatModal');
    const chatIframe = document.getElementById('chatIframe');
    chatIframe.src = 'services/service_chat.php?service_id=<?= $serviceId ?>';
    chatModal.style.display = 'block';
});

// Fechar modal ao clicar no X
document.getElementById('closeChatModal').onclick = function() {
    document.getElementById('chatModal').style.display = 'none';
    document.getElementById('chatIframe').src = '';
};

// Fechar modal ao clicar fora do conteúdo
window.onclick = function(event) {
    const modal = document.getElementById('chatModal');
    if (event.target === modal) {
        modal.style.display = 'none';
        document.getElementById('chatIframe').src = '';
    }
};

// Chat modal functionality
const chatModal = document.getElementById('chatModal');
const closeChatModal = document.getElementById('closeChatModal');

document.querySelectorAll('.message-btn').forEach(button => {
    button.addEventListener('click', function() {
        const freelancerId = this.getAttribute('data-freelancer-id');
        const serviceId = this.getAttribute('data-service-id');
        const chatUrl = `services/service_chat.php?service_id=${serviceId}&freelancer_id=${freelancerId}`;
        
        document.getElementById('chatIframe').src = chatUrl;
        chatModal.style.display = 'block';
    });
});

closeChatModal.addEventListener('click', function() {
    chatModal.style.display = 'none';
});

// Close modal when clicking outside of it
window.addEventListener('click', function(event) {
    if (event.target == chatModal) {
        chatModal.style.display = 'none';
    }
});
</script>
<!-- Order Modal -->
<div id="orderModal" class="modal-overlay" style="display: none;">
  <div class="modal-content">
    <h2>Confirmar Encomenda</h2>
    <form method="POST" action="orders/order-process.php">
      <input type="hidden" name="service_id" value="<?= $serviceId ?>">

      <label for="order_details">Detalhes adicionais para o freelancer:</label>
      <textarea name="order_details" id="order_details" required></textarea>

      <label for="payment_method">Método de pagamento:</label>
      <select name="payment_method" id="payment_method" required>
        <option value="mbway">MB Way</option>
        <option value="paypal">PayPal</option>
        <option value="card">Cartão de Crédito</option>
      </select>

      <div class="modal-actions">
        <button type="submit" class="btn-primary">Confirmar Compra</button>
        <button type="button" class="btn-secondary" onclick="closeModal()">Cancelar</button>
      </div>
    </form>
  </div>
</div>



</body>
</html>