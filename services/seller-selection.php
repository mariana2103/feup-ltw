<?php
session_start();
require_once '../config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$userId = $_SESSION['user_id'];

// Pega tanto service_id quanto id, para flexibilidade
$service_id = 0;

if (isset($_GET['service_id'])) {
    $service_id = (int)$_GET['service_id'];
} elseif (isset($_GET['id'])) {
    $service_id = (int)$_GET['id'];
}

if ($service_id <= 0) {
    echo "Serviço inválido.";
    exit;
}

// Continua o resto do código com $serviceId válido...

// A partir daqui, $serviceId é válido e podes usar no teu código

// Modifica a query para só buscar as conversas do serviço atual:
    $sql = "
SELECT 
    c.id AS conversation_id,
    c.service_id,
    s.title AS service_title,
    s.price AS service_price,
    -- Escolhes qual dos participantes é o 'outro' para mostrar o nome e id:
    CASE 
        WHEN c.participant1_id = :current_user_id THEN u2.id
        ELSE u1.id
    END AS other_user_id,
    CASE 
        WHEN c.participant1_id = :current_user_id THEN u2.name
        ELSE u1.name
    END AS other_user_name,
    CASE 
        WHEN c.participant1_id = :current_user_id THEN u2.role
        ELSE u1.role
    END AS other_user_role,
    c.updated_at AS conversation_updated_at,
    c.created_at AS conversation_created_at,
    m.content AS last_message,
    m.created_at AS last_message_at
FROM conversations c
JOIN services s ON s.id = c.service_id
JOIN users u1 ON u1.id = c.participant1_id
JOIN users u2 ON u2.id = c.participant2_id
LEFT JOIN messages m ON m.id = (
    SELECT id FROM messages 
    WHERE conversation_id = c.id 
    ORDER BY created_at DESC 
    LIMIT 1
)
WHERE (c.participant1_id = :current_user_id OR c.participant2_id = :current_user_id)
AND c.service_id = :service_id
ORDER BY c.updated_at DESC
";
;
    

$stmt = $pdo->prepare($sql);
$stmt->execute([
    ':current_user_id' => $userId,
    ':service_id' => $service_id
]);
$conversations = $stmt->fetchAll(PDO::FETCH_ASSOC);


// Agora $conversations tem todas as conversas onde o user participa,
// com o outro participante identificado e a última mensagem carregada.

// Podes iterar e mostrar no teu HTML como quiseres, ex:

?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Minhas Mensagens</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head><body>
    <div class="page-wrapper">
        <?php include '../includes/nav.php'; ?>
        
        <main class="main-container page-content">
            <div class="messages-container">
                <div class="messages-header">
                    <h1><i class="fas fa-comments"></i> Minhas Mensagens</h1>
                </div>
                        <!-- Botão voltar -->
<!-- Botão voltar -->
<div class="back-button-container">
  <a href="../view.php?id=<?= (int)$service_id ?>" class="btn-back">
    <i class="fas fa-arrow-left"></i> Voltar ao Serviço
  </a>
</div>



                <?php if (empty($conversations)): ?>
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <h3>Nenhuma mensagem ainda</h3>
                        <p>Quando começar a comunicar com freelancers ou clientes, as suas conversas aparecerão aqui.</p>
                    </div>
                <?php else: ?>
                    <div class="messages-list">
                        <?php foreach ($conversations as $conversation): ?>
                            <a href="chat.php?conversation_id=<?= (int)$conversation['conversation_id'] ?>&service_id=<?= (int)$conversation['service_id'] ?>" class="chat-item">

                                <div class="chat-content">
                                    
                                <div class="chat-info">
                                <div class="chat-header">
                                    <h3 class="service-title"><?= htmlspecialchars($conversation['other_user_name']) ?></h3>

                                </div>
                                
                                <?php if (!empty($conversation['last_message'])): ?>
                                    <div class="chat-time">
                                        <strong>Last activity:</strong>
                                        <?= date('d/m/Y H:i', strtotime($conversation['last_message_at'] ?: $conversation['conversation_updated_at'] ?: $conversation['conversation_created_at'])) ?>
                                    </div>
                                    <div class="last-message">
                                        <strong>Last message:</strong> <?= htmlspecialchars($conversation['last_message']) ?>
                                    </div>
                                <?php else: ?>
                                    <div class="last-message" style="font-style: italic;">
                                        <strong>Conversation started</strong>
                                    </div>
                                <?php endif; ?>
                            </div>

                                    
                                    <div class="chat-actions">
                                        <?php if (!empty($conversation['service_price'])): ?>
                                            <div class="service-price">
                                                <?= number_format($conversation['service_price'], 2, ',', '.') ?>€
                                            </div>
                                        <?php endif; ?>
                                        
                                        <span class="btn-chat">
                                            <i class="fas fa-comments"></i>
                                            Ver Chat
                                        </span>
                                    </div>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </main>
        
        <?php include '../includes/footer.php'; ?>
    </div>

</body>
</html>
