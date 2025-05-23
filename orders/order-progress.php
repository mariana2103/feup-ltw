<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    die("Tem de estar autenticado.");
}

if ($_POST) {
    $clientId = $_SESSION['user_id'];
    $serviceId = intval($_POST['service_id']);
    $requirements = trim($_POST['order_details']);

    // Get freelancer_id and amount from the selected service
    $stmt = $pdo->prepare("SELECT user_id AS freelancer_id, price AS amount FROM services WHERE id = ?");
    $stmt->execute([$serviceId]);
    $service = $stmt->fetch();

    if (!$service) {
        die("Serviço inválido.");
    }

    $freelancerId = $service['freelancer_id'];
    $amount = $service['amount'];

    // Insert the order
    $insert = $pdo->prepare("
        INSERT INTO orders (client_id, service_id, freelancer_id, amount, requirements, status)
        VALUES (?, ?, ?, ?, ?, 'pending')
    ");
    $insert->execute([$clientId, $serviceId, $freelancerId, $amount, $requirements]);

    header("Location: order_success.php");
    exit;
}
?>
