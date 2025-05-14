<?php
session_start();
require_once '../config.php';

// Verificar se é admin
if (!isset($_SESSION['user_id']) || $_SESSION['is_admin'] != 1) {
    header("Location: /index.php");
    exit();
}

// Validar input
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["user_id"])) {
    $user_id = filter_var($_POST["user_id"], FILTER_VALIDATE_INT);

    if ($user_id && $user_id != $_SESSION['user_id']) {
        try {
            // Tornar o utilizador admin
            $stmt = $pdo->prepare("UPDATE users SET is_admin = 1 WHERE id = :id");
            $stmt->execute(['id' => $user_id]);

            $_SESSION['msg'] = "Utilizador promovido a administrador com sucesso.";
        } catch (PDOException $e) {
            $_SESSION['msg'] = "Erro ao promover utilizador: " . $e->getMessage();
        }
    } else {
        $_SESSION['msg'] = "ID inválido ou não permitido.";
    }
} else {
    $_SESSION['msg'] = "Pedido inválido.";
}

// Redirecionar de volta
header("Location: user.php");
exit();
