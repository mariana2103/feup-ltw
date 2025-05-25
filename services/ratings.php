<?php
session_start();
require_once '../config.php';

// Validate and sanitize service ID
$serviceId = filter_input(INPUT_GET, 'serviceId', FILTER_VALIDATE_INT);
if (!$serviceId) {
    // Try alternative parameter name
    $serviceId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    if (!$serviceId) {
        http_response_code(400);
        die('<div class="error-message">Serviço não especificado ou inválido.</div>');
    }
}

// Get service details for context
try {
    $serviceStmt = $pdo->prepare("SELECT title, description FROM services WHERE id = ?");
    $serviceStmt->execute([$serviceId]);
    $service = $serviceStmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$service) {
        http_response_code(404);
        die('<div class="error-message">Serviço não encontrado.</div>');
    }
} catch (PDOException $e) {
    error_log('Database error: ' . $e->getMessage());
    die('<div class="error-message">Erro interno do servidor.</div>');
}

// Fetch reviews with pagination
$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT) ?: 1;
$limit = 10;
$offset = ($page - 1) * $limit;

try {
    // Get total count
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM reviews WHERE service_id = ?");
    $countStmt->execute([$serviceId]);
    $totalReviews = $countStmt->fetchColumn();
    
    // Get reviews with user info - using SQLite datetime functions
    $reviewsStmt = $pdo->prepare("
        SELECT r.*, u.username, u.profile_picture,
               CASE 
                   WHEN r.created_at >= datetime('now', '-1 day') THEN 'today'
                   WHEN r.created_at >= datetime('now', '-7 days') THEN 'week'
                   ELSE 'older'
               END as time_category
        FROM reviews r
        INNER JOIN users u ON r.user_id = u.id
        WHERE r.service_id = ?
        ORDER BY r.created_at DESC
        LIMIT ? OFFSET ?
    ");
    $reviewsStmt->execute([$serviceId, $limit, $offset]);
    $reviews = $reviewsStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calculate average rating
    $avgStmt = $pdo->prepare("SELECT AVG(CAST(rating as REAL)) as avg_rating FROM reviews WHERE service_id = ?");
    $avgStmt->execute([$serviceId]);
    // Fetch raw average (might be null)
        $avgRaw = $avgStmt->fetchColumn();

        // If null, use 0; otherwise round to one decimal place
        $avgRating = $avgRaw !== null ? round($avgRaw, 1) : 0;

    
} catch (PDOException $e) {
    error_log('Database error: ' . $e->getMessage());
    $reviews = [];
    $totalReviews = 0;
    $avgRating = 0;
}

// Handle review submission
$submissionError = '';
$submissionSuccess = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id'])) {
    $comment = trim($_POST['comment'] ?? '');
    $comment = htmlspecialchars($comment, ENT_QUOTES, 'UTF-8');
    $rating = isset($_POST['rating']) ? intval($_POST['rating']) : 0;
    
    // Debug: Log the received data
    error_log("Review submission attempt - User ID: " . $_SESSION['user_id'] . ", Service ID: $serviceId, Rating: $rating, Comment length: " . strlen($comment));
    
    if (empty($comment)) {
        $submissionError = 'O comentário não pode estar vazio.';
    } elseif ($rating < 1 || $rating > 5) {
        $submissionError = 'Selecione uma avaliação de 1 a 5 estrelas.';
    } else {
        try {
            // First, verify the service exists
            $serviceCheckStmt = $pdo->prepare("SELECT id FROM services WHERE id = ?");
            $serviceCheckStmt->execute([$serviceId]);
            if (!$serviceCheckStmt->fetch()) {
                $submissionError = 'Serviço não encontrado.';
            } else {
                // Check if user already reviewed this service
                $checkStmt = $pdo->prepare("SELECT id FROM reviews WHERE service_id = ? AND user_id = ?");
                $checkStmt->execute([$serviceId, $_SESSION['user_id']]);
                
                if ($checkStmt->fetch()) {
                    $submissionError = 'Você já avaliou este serviço.';
                } else {
                    // Insert new review - using datetime() for SQLite
                    $insertStmt = $pdo->prepare("
                        INSERT INTO reviews (service_id, user_id, rating, comment, created_at)
                        VALUES (?, ?, ?, ?, datetime('now'))
                    ");
                    $result = $insertStmt->execute([$serviceId, $_SESSION['user_id'], $rating, $comment]);
                    
                    if ($result) {
                        $submissionSuccess = true;
                        error_log("Review saved successfully - ID: " . $pdo->lastInsertId());
                        
                        // Redirect to prevent resubmission
                        header("Location: " . $_SERVER['PHP_SELF'] . "?serviceId=" . $serviceId . "&success=1");
                        exit;
                    } else {
                        $submissionError = 'Erro ao salvar avaliação. Verifique os dados e tente novamente.';
                        error_log("Failed to insert review - Error info: " . print_r($insertStmt->errorInfo(), true));
                    }
                }
            }
        } catch (PDOException $e) {
            error_log('Review insertion error: ' . $e->getMessage());
            $submissionError = 'Erro ao salvar avaliação: ' . $e->getMessage();
        }
    }
}

// Check for success message
$showSuccess = isset($_GET['success']);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Avaliações - <?= htmlspecialchars($service['title']) ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
</head>
<body class="reviews-page">
<?php include '../includes/nav.php'; ?>
    <div class="reviews-container">
    <!-- Page Header -->
        <div class="page-header">
            <h1><?= htmlspecialchars($service['title']) ?></h1>
            
            <?php if ($totalReviews > 0): ?>
                <div class="rating-summary">
                    <div class="avg-rating">
                        <span><?= $avgRating ?></span>
                        <div class="review-stars">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i class="fas fa-star <?= $i <= round($avgRating) ? 'filled' : '' ?>"></i>
                            <?php endfor; ?>
                        </div>
                    </div>
                    <div class="review-count">
                        <?= $totalReviews ?> <?= $totalReviews === 1 ? 'avaliação' : 'avaliações' ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Success/Error Messages -->
        <?php if ($showSuccess): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                Sua avaliação foi enviada com sucesso!
            </div>
        <?php endif; ?>

        <?php if ($submissionError): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-triangle"></i>
                <?= htmlspecialchars($submissionError) ?>
            </div>
        <?php endif; ?>

        <!-- Review Form -->
        <?php if (isset($_SESSION['user_id'])): ?>
            <div class="review-form-section">
                <h3 class="form-title">
                    <i class="fas fa-edit"></i>
                    Deixe sua avaliação
                </h3>
                <form method="POST" class="review-form">
                    <div class="rating-input">
                        <label class="rating-label">Sua avaliação:</label>
                        <div class="star-rating">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <input type="radio" name="rating" value="<?= $i ?>" id="star<?= $i ?>" required>
                            <label for="star<?= $i ?>"><i class="fas fa-star"></i></label>
                        <?php endfor; ?>
                        </div>

                    </div>
                    <textarea 
                        name="comment" 
                        class="comment-textarea" 
                        placeholder="Compartilhe sua experiência com este serviço..." 
                        required
                        maxlength="1000"
                    ></textarea>
                    <button type="submit" class="submit-btn">
                        <i class="fas fa-paper-plane"></i>
                        Enviar Avaliação
                    </button>
                    
                    <!-- Debug info (remove in production) -->
                    <?php if (isset($_SESSION['debug']) && $_SESSION['debug']): ?>
                        <div style="margin-top: 10px; padding: 10px; background: #f8f9fa; border-radius: 5px; font-size: 0.8em;">
                            Debug: Service ID = <?= $serviceId ?>, User ID = <?= $_SESSION['user_id'] ?? 'Not set' ?>
                        </div>
                    <?php endif; ?>
                </form>
            </div>
        <?php else: ?>
            <div class="login-prompt">
                <div class="login-prompt-icon">
                    <i class="fas fa-user-lock"></i>
                </div>
                <h3>Faça login para avaliar</h3>
                <p>Você precisa estar logado para deixar uma avaliação sobre este serviço.</p>
                <a href="login.php" class="login-btn">
                    <i class="fas fa-sign-in-alt"></i>
                    Fazer Login
                </a>
            </div>
        <?php endif; ?>

        <!-- Reviews List -->
        <div class="reviews-section">
            <h3 class="section-title">
                <i class="fas fa-comments"></i>
                Todas as Avaliações (<?= $totalReviews ?>)
            </h3>
            
            <?php if (empty($reviews)): ?>
                <div class="no-reviews">
                    <div class="no-reviews-icon">
                        <i class="fas fa-star-o"></i>
                    </div>
                    <h4>Nenhuma avaliação ainda</h4>
                    <p>Seja o primeiro a avaliar este serviço!</p>
                </div>
            <?php else: ?>
                <div class="reviews-list">
                    <?php foreach ($reviews as $review): ?>
                        <div class="review-item">
                            <div class="review-header">
                                <div class="reviewer-info">
                                    <div class="reviewer-details">
                                        <span class="reviewer-name"><?= htmlspecialchars($review['username']) ?></span>
                                        <div class="review-stars">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <i class="fas fa-star <?= $i <= $review['rating'] ? 'filled' : '' ?>"></i>
                                            <?php endfor; ?>
                                        </div>
                                    </div>
                                </div>
                                <span class="review-date">
                                    <?= date('d/m/Y', strtotime($review['created_at'])) ?>
                                </span>
                            </div>
                            <div class="review-content">
                                <p><?= nl2br(htmlspecialchars($review['comment'])) ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
document.addEventListener('DOMContentLoaded', function() {
    const starInputs = document.querySelectorAll('.star-rating input[type="radio"]');
    const starLabels = document.querySelectorAll('.star-rating label');
    
    // Add event listeners for hover effects
    starLabels.forEach((label, index) => {
        label.addEventListener('mouseenter', function() {
            const rating = index + 1; // index 0 = 1 star, index 1 = 2 stars, etc.
            highlightStars(rating);
        });
        
        label.addEventListener('click', function() {
            const rating = index + 1;
            console.log('Rating selected:', rating);
        });
    });
    
    // Reset stars on mouse leave
    document.querySelector('.star-rating').addEventListener('mouseleave', function() {
        const checkedInput = document.querySelector('.star-rating input:checked');
        if (checkedInput) {
            highlightStars(parseInt(checkedInput.value));
        } else {
            clearStars();
        }
    });
    
    // Function to highlight stars up to the given rating
    function highlightStars(rating) {
        starLabels.forEach((label, index) => {
            if (index < rating) {
                label.style.color = '#f39c12';
                label.style.transform = 'scale(1.1)';
            } else {
                label.style.color = '#ddd';
                label.style.transform = 'scale(1)';
            }
        });
    }
    
    // Function to clear all star highlights
    function clearStars() {
        starLabels.forEach(label => {
            label.style.color = '#ddd';
            label.style.transform = 'scale(1)';
        });
    }
    
    // Initialize stars based on any pre-selected rating
    const checkedInput = document.querySelector('.star-rating input:checked');
    if (checkedInput) {
        highlightStars(parseInt(checkedInput.value));
    }
});
    </script>
    <?php include '../includes/footer.php'; ?>
</body>
</html>