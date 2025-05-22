<?php
session_start();
require_once 'config.php';

$serviceId = isset($_GET['id']) ? intval($_GET['id']) : null;
if (!$serviceId) {
    die('Serviço não especificado.');
}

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

// Processar envio de comentário
if ($_POST && isset($_POST['comment']) && isset($_SESSION['user_id'])) {
    $comment = trim($_POST['comment']);
    $rating = intval($_POST['rating']);
    
    if (!empty($comment) && $rating >= 1 && $rating <= 5) {
        $checkStmt = $pdo->prepare("SELECT id FROM reviews WHERE service_id = ? AND user_id = ?");
        $checkStmt->execute([$serviceId, $_SESSION['user_id']]);

        if (!$checkStmt->fetch()) {
            $stmt = $pdo->prepare("
                INSERT INTO reviews (service_id, user_id, rating, comment, created_at)
                VALUES (?, ?, ?, ?, NOW())
            ");
            $stmt->execute([$serviceId, $_SESSION['user_id'], $rating, $comment]);
        }
        header("Location: avaliacoes.php?id=" . $serviceId);
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Avaliações</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="reviews-section">
    <h2>Avaliações (<?= count($reviews) ?>)</h2>

    <?php if (isset($_SESSION['user_id'])): ?>
    <div class="add-review">
        <h3>Deixe sua avaliação</h3>
        <form method="POST" class="review-form">
            <div class="rating-input">
                <span>Sua avaliação:</span>
                <div class="star-rating">
                    <?php for ($i = 5; $i >= 1; $i--): ?>
                        <input type="radio" name="rating" value="<?= $i ?>" id="star<?= $i ?>">
                        <label for="star<?= $i ?>"><i class="fas fa-star"></i></label>
                    <?php endfor; ?>
                </div>
            </div>
            <textarea name="comment" placeholder="Escreva sua avaliação..." required></textarea>
            <button type="submit" class="btn btn-primary">Enviar Avaliação</button>
        </form>
    </div>
    <?php endif; ?>

    <div class="reviews-list">
        <?php foreach ($reviews as $review): ?>
        <div class="review-item">
            <div class="review-header">
                <div class="reviewer-info">
                    <?php if ($review['profile_picture']): ?>
                        <img src="uploads/<?= htmlspecialchars($review['profile_picture']) ?>" alt="Profile" class="reviewer-avatar">
                    <?php else: ?>
                        <div class="reviewer-avatar-placeholder"><i class="fas fa-user"></i></div>
                    <?php endif; ?>
                    <div class="reviewer-details">
                        <span class="reviewer-name"><?= htmlspecialchars($review['username']) ?></span>
                        <div class="review-stars">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i class="fas fa-star <?= $i <= $review['rating'] ? 'filled' : '' ?>"></i>
                            <?php endfor; ?>
                        </div>
                    </div>
                </div>
                <span class="review-date"><?= date('d/m/Y', strtotime($review['created_at'])) ?></span>
            </div>
            <div class="review-content">
                <p><?= nl2br(htmlspecialchars($review['comment'])) ?></p>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
</body>
</html>
