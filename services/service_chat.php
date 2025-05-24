<?php
session_start();
require_once '../config.php';

$user_id = $_SESSION['user_id'] ?? null;
$service_id = $_GET['service_id'] ?? null;

if (!$user_id || !$service_id) {
    die('Access denied.');
}

// Handle new message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['message'])) {
    $msg = trim($_POST['message']);
    $stmt = $pdo->prepare("INSERT INTO service_chats (service_id, sender_id, message) VALUES (?, ?, ?)");
    $stmt->execute([$service_id, $user_id, $msg]);
}

// Fetch chat messages
$stmt = $pdo->prepare("SELECT sc.*, u.username FROM service_chats sc JOIN users u ON sc.sender_id = u.id WHERE sc.service_id = ? ORDER BY sc.sent_at ASC");
$stmt->execute([$service_id]);
$messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Service Chat | Freelance Marketplace</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .chat-container {
            max-width: 600px;
            margin: 40px auto;
            background: #fff;
            padding: 24px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.07);
        }
        .chat-messages {
            max-height: 300px;
            overflow-y: auto;
            margin-bottom: 16px;
            border: 1px solid #eee;
            padding: 16px;
            border-radius: 4px;
        }
        .chat-message {
            margin-bottom: 12px;
        }
        .chat-message .sender {
            font-weight: bold;
            color: #333;
        }
        .chat-message .time {
            color: #888;
            font-size: 0.9em;
            margin-left: 8px;
        }
        .chat-form textarea {
            width: 100%;
            min-height: 60px;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            resize: vertical;
            font-family: inherit;
        }
        .btn-submit {
            margin-top: 8px;
            padding: 12px 24px;
            background: #007bff;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        .btn-submit:hover {
            background: #0056b3;
        }
    </style>
</head>
<body>
    <div class="page-wrapper">
        <?php include '../includes/nav.php'; ?>

        <main class="main-container page-content">
            <div class="chat-container">
                <h2>Chat about the Service</h2>
                <div class="chat-messages">
                    <?php foreach ($messages as $msg): ?>
                        <div class="chat-message">
                            <span class="sender"><?= htmlspecialchars($msg['username']) ?>:</span>
                            <span><?= nl2br(htmlspecialchars($msg['message'])) ?></span>
                            <span class="time"><?= htmlspecialchars($msg['sent_at']) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
                <form class="chat-form" method="POST">
                    <textarea name="message" placeholder="Type your message about the service..." required></textarea>
                    <button type="submit" class="btn-submit">Send</button>
                </form>
            </div>
        </main>

        <?php include '../includes/footer.php'; ?>
    </div>
</body>
</html