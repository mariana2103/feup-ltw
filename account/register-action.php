<?php
session_start();
require_once '../config.php';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $name = trim($_POST['name']);
  $username = trim($_POST['username']);
  $email = trim($_POST['email']);
  $password = $_POST['password'];
  $confirm_password = $_POST['confirm_password'];

  // Inicializar erros
  $_SESSION['errors'] = [];
  $_SESSION['form_data'] = [
    'name' => $name,
    'username' => $username,
    'email' => $email,
  ];

  // Validar password
  if ($password !== $confirm_password) {
    $_SESSION['errors']['password'] = "Passwords don't match!";
  }

  // Verificar se username ou email já existem
  $stmt = $pdo->prepare("SELECT id FROM users WHERE username = :username OR email = :email");
  $stmt->execute(['username' => $username, 'email' => $email]);
  if ($stmt->fetch()) {
    $_SESSION['errors']['username'] = "Username or email already in use!";
  }

  // Se houver erros, voltar para o formulário
  if (!empty($_SESSION['errors'])) {
    header("Location: register.php");
    exit;
  }

  // Criar utilizador
  $password_hash = password_hash($password, PASSWORD_DEFAULT);
  $insert = $pdo->prepare("INSERT INTO users (name, username, email, password_hash) 
                           VALUES (:name, :username, :email, :password_hash)");
  $insert->execute([
    'name' => $name,
    'username' => $username,
    'email' => $email,
    'password_hash' => $password_hash
  ]);

  // Após registo com sucesso
  $_SESSION['user_id'] = $pdo->lastInsertId(); // guardar ID para o próximo passo

  // Debug para verificar se o ID do usuário está sendo armazenado corretamente
  if (isset($_SESSION['user_id'])) {
    echo "User ID is set: " . $_SESSION['user_id']; // Aqui será exibido o ID do usuário
  } else {
    echo "User ID is NOT set."; // Se não estiver definido, vai mostrar isso
  }

  // Redirecionar para completar o perfil
  header("Location: ../profile/complete-profile.php");
  exit();
}
