<?php
session_start();
require_once '../config.php';

// Verifica se o utilizador está autenticado
$user_id = $_SESSION['user_id'] ?? null;
if (!$user_id) {
    die('Utilizador não autenticado.');
}

$conversation_id = null;
$service_id = null;
$seller_id = null;
$service_title = null;
$conversation = null;

// Se vier conversation_id no GET, usar diretamente
if (isset($_GET['conversation_id'])) {
    $conversation_id = (int) $_GET['conversation_id'];

    // Verificar se esta conversa pertence ao utilizador (por segurança)
    $stmt = $pdo->prepare("
        SELECT c.*, s.freelancer_id, s.title AS service_title
        FROM conversations c
        JOIN services s ON c.service_id = s.id
        WHERE c.id = ? AND (c.participant1_id = ? OR c.participant2_id = ?)
        LIMIT 1
    ");
    $stmt->execute([$conversation_id, $user_id, $user_id]);
    $conversation = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$conversation) {
        die('Conversa não encontrada ou sem permissão.');
    }

    $service_id = $conversation['service_id'];
    $service_title = $conversation['service_title'];
    $seller_id = $conversation['freelancer_id'];

// Se vier service_id no GET, criar ou obter conversa
} elseif (isset($_GET['service_id'])) {
    $service_id = (int) $_GET['service_id'];

    // Obter o freelancer_id e título do serviço
    $stmt = $pdo->prepare("SELECT freelancer_id, title FROM services WHERE id = ?");
    $stmt->execute([$service_id]);
    $service = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$service) {
        die('Serviço não encontrado.');
    }

    $seller_id = $service['freelancer_id'];
    $service_title = $service['title'];

    // Ordenar participantes para manter consistência (participant1 < participant2)
    $p1 = min($user_id, $seller_id);
    $p2 = max($user_id, $seller_id);

    // Verificar se a conversa já existe
    $stmt = $pdo->prepare("
        SELECT id, participant1_id, participant2_id
        FROM conversations
        WHERE participant1_id = ? AND participant2_id = ? AND service_id = ?
        LIMIT 1
    ");
    $stmt->execute([$p1, $p2, $service_id]);
    $conversation = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$conversation) {
        // Criar nova conversa
        $stmt = $pdo->prepare("
            INSERT INTO conversations (participant1_id, participant2_id, service_id)
            VALUES (?, ?, ?)
        ");
        $stmt->execute([$p1, $p2, $service_id]);
        $conversation_id = $pdo->lastInsertId();

        // Atualizar a conversa para posterior uso
        $conversation = [
            'id' => $conversation_id,
            'participant1_id' => $p1,
            'participant2_id' => $p2,
            'service_id' => $service_id,
            'freelancer_id' => $seller_id,
            'service_title' => $service_title,
        ];
    } else {
        $conversation_id = $conversation['id'];
    }

} else {
    die('É necessário fornecer conversation_id ou service_id.');
}

// Saber se o utilizador é o dono do serviço
$is_owner = ($user_id == $seller_id);

// Obter informações dos participantes
$stmt = $pdo->prepare("
    SELECT id, username, profile_picture
    FROM users
    WHERE id IN (?, ?)
");
$stmt->execute([$user_id, $seller_id]);
$participants = $stmt->fetchAll(PDO::FETCH_ASSOC);

$other_user = null;
foreach ($participants as $participant) {
    if ($participant['id'] != $user_id) {
        $other_user = $participant;
        break;
    }
}

// Enviar nova mensagem, se for POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty(trim($_POST['message']))) {
    $msg = trim($_POST['message']);

    // Definir receiver_id: o outro participante da conversa
    if ($user_id == $seller_id) {
        // Se o user é vendedor, o receiver é o outro participante
        $receiver_id = ($conversation['participant1_id'] == $user_id) ? $conversation['participant2_id'] : $conversation['participant1_id'];
    } else {
        // Se não, o receiver é o vendedor
        $receiver_id = $seller_id;
    }

    if (!$receiver_id) {
        die('Erro interno: destinatário da mensagem não definido.');
    }

    // Inserir a mensagem na base de dados
    $stmt = $pdo->prepare("
        INSERT INTO messages (sender_id, receiver_id, content, conversation_id)
        VALUES (?, ?, ?, ?)
    ");
    $stmt->execute([$user_id, $receiver_id, $msg, $conversation_id]);

    // Redirecionar para evitar reenvio no refresh
    header("Location: chat.php?conversation_id=" . urlencode($conversation_id));
    exit;
}

// Buscar mensagens da conversa, ordenadas por data ascendente
$stmt = $pdo->prepare("
    SELECT m.*, u.username AS sender_username, u.profile_picture AS sender_picture
    FROM messages m
    JOIN users u ON m.sender_id = u.id
    WHERE m.conversation_id = ?
    ORDER BY m.created_at ASC
");
$stmt->execute([$conversation_id]);
$messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat - <?= htmlspecialchars($service_title ?? 'Serviço') ?> | Freelance Marketplace</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/chat.css">
</head>
<body>
    <div class="page-wrapper">
        <?php include '../includes/nav.php'; ?>

        <main class="main-container page-content">
            <div class="chat-page">
                <!-- Chat Header -->
                <div class="chat-header">
                    <div class="chat-header-left">
                        <?php if ($is_owner): ?>
                            <a href="seller-selection.php?service_id=<?= $service_id ?>" class="btn-back">
                                Ver Mensagens do serviço
                            </a>
                            <a href="../orders/order-management.php" class="btn-back">
                                Ver Encomendas
                            </a>
                        <?php else: ?>
                            <a href="../view.php?id=<?= htmlspecialchars($service_id) ?>" class="btn-back">

                                Voltar ao Serviço
                            </a>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Chat Container -->
                <div class="chat-container">
                    <!-- Messages Area -->
                    <div class="chat-messages" id="chatMessages">
                        <?php if (empty($messages)): ?>
                            <div class="empty-chat">
                                <div class="empty-chat-icon">
                                    <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                                    </svg>
                                </div>
                                <h3>Inicia a conversa</h3>
                                <p>Nenhuma mensagem ainda. Seja o primeiro a enviar uma mensagem sobre este serviço!</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($messages as $msg): ?>
                                <div class="message-wrapper <?= $msg['sender_id'] == $user_id ? 'sent' : 'received' ?>">
                                    <div class="message-content">
                                        <div class="message-bubble">
                                            <p><?= nl2br(htmlspecialchars($msg['content'] ?? '')) ?></p>
                                        </div>
                                        <div class="message-meta">
                                            <span class="message-sender"><?= htmlspecialchars($msg['sender_username'] ?? 'Anónimo') ?></span>
                                            <span class="message-time"><?= date('H:i', strtotime($msg['created_at'] ?? '')) ?></span>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <!-- Message Input Form -->
                    <div class="chat-input-container">
                        <form class="chat-form" method="POST" action="">
                            <div class="input-wrapper">
                                <textarea name="message" 
                                          placeholder="Escreve a tua mensagem..." 
                                          required
                                          rows="1"
                                          id="messageInput"></textarea>
                                <button type="submit" class="send-button">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <line x1="22" y1="2" x2="11" y2="13"/>
                                        <polygon points="22,2 15,22 11,13 2,9 22,2"/>
                                    </svg>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </main>

        <?php include '../includes/footer.php'; ?>
    </div>

    <script>
        // Auto-resize textarea
        const messageInput = document.getElementById('messageInput');
        messageInput.addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = Math.min(this.scrollHeight, 120) + 'px';
        });

        // Auto-scroll to bottom
        function scrollToBottom() {
            const messagesContainer = document.getElementById('chatMessages');
            messagesContainer.scrollTop = messagesContainer.scrollHeight;
        }

        // Scroll to bottom on page load
        window.addEventListener('load', scrollToBottom);

        // Handle form submission with Enter key
        messageInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                if (this.value.trim()) {
                    this.closest('form').submit();
                }
            }
        });

        // Override back navigation
        window.history.pushState(null, '', window.location.href);
        window.onpopstate = function(event) {
            <?php if ($is_owner): ?>
                window.location.href = 'seller-selection.php?service_id=<?= (int)$service_id ?>';
            <?php else: ?>
                window.location.href = '../view.php?id=<?= (int)$service_id ?>';
            <?php endif; ?>
        };
    </script>
</body>
</html>