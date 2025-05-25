<?php
// create_conversation.php - Handle creation of new conversations
session_start();
require_once '../config.php';

if (!isset($_SESSION['user_id']) || !isset($_GET['service_id'])) {
    header('Location: index.php');
    exit;
}

$serviceId = intval($_GET['service_id']);
$clientId = $_SESSION['user_id'];

// Get service information and freelancer ID
$stmt = $pdo->prepare("SELECT freelancer_id FROM services WHERE id = ?");
$stmt->execute([$serviceId]);
$service = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$service) {
    header('Location: index.php');
    exit;
}

$freelancerId = $service['freelancer_id'];

// Don't allow freelancer to message themselves
if ($clientId == $freelancerId) {
    header('Location: view.php?id=' . $serviceId . '&error=cannot_message_self');
    exit;
}

// Check if conversation already exists
$stmt = $pdo->prepare("
    SELECT id FROM conversations 
    WHERE service_id = ? 
    AND ((participant1_id = ? AND participant2_id = ?) 
         OR (participant1_id = ? AND participant2_id = ?))
");
$stmt->execute([$serviceId, $clientId, $freelancerId, $freelancerId, $clientId]);
$existingConversation = $stmt->fetch(PDO::FETCH_ASSOC);

if ($existingConversation) {
    // Redirect to existing conversation
    header('Location: chat.php?conversation_id=' . $existingConversation['id']);
    exit;
}

// Create new conversation
try {
    $stmt = $pdo->prepare("
        INSERT INTO conversations (participant1_id, participant2_id, service_id, created_at, updated_at)
        VALUES (?, ?, ?, datetime('now'), datetime('now'))
    ");
    $stmt->execute([$clientId, $freelancerId, $serviceId]);
    
    $conversationId = $pdo->lastInsertId();
    
    // Redirect to new conversation
    header('Location: chat.php?conversation_id=' . $conversationId);
    exit;
    
} catch (Exception $e) {
    // Handle error - maybe conversation was created in the meantime
    header('Location: view.php?id=' . $serviceId . '&error=conversation_creation_failed');
    exit;
}
?>