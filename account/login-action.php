<?php
session_start();
require_once '../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = trim($_POST['username-email']);
    $password = $_POST['password'];

    try {
        // Ativar erros PDO para debugging
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        // Procurar utilizador por username ou email
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :input OR username = :input LIMIT 1");
        $stmt->bindParam(':input', $input);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // Verificar se o utilizador existe e a password está correta
        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['is_admin'] = $user['is_admin']; // Usar is_admin se for esse o campo
            $_SESSION['profile_picture'] = $user['profile_picture']; // Adicionado aqui


            header("Location: ../dashboard.php");
            exit();
        } else {
            $_SESSION['login_error'] = "Credenciais inválidas.";
            header("Location: login.php");
            exit();
        }

    } catch (PDOException $e) {
        // Em caso de erro na base de dados
        $_SESSION['login_error'] = "Erro interno: " . $e->getMessage();
        header("Location: login.php");
        exit();
    }
} else {
    header("Location: login.php");
    exit();
}
