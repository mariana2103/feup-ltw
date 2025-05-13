<?php
session_start();
require_once '../config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: register.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Garante que o valor de role vem corretamente, com fallback para 'client'
$role = isset($_POST['role']) && in_array($_POST['role'], ['seller', 'client']) ? $_POST['role'] : 'client';

// Diretório de upload
$upload_dir = '../uploads/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0755, true); // cria a pasta se não existir
}

$filename = null;

// Verifica se o upload da imagem foi bem-sucedido
if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
    $original_name = basename($_FILES['profile_picture']['name']);
    $extension = pathinfo($original_name, PATHINFO_EXTENSION);
    $filename = uniqid('profile_') . '.' . $extension;
    $target_path = $upload_dir . $filename;

    // Move o ficheiro
    if (!move_uploaded_file($_FILES['profile_picture']['tmp_name'], $target_path)) {
        $_SESSION['profile_error'] = "Erro ao guardar a imagem.";
        header("Location: complete-profile.php");
        exit();
    }
} else {
    $_SESSION['profile_error'] = "Erro no upload da imagem.";
    header("Location: complete-profile.php");
    exit();
}

// Atualiza a base de dados com o caminho da imagem
$stmt = $pdo->prepare("UPDATE users SET profile_picture = :profile_picture WHERE id = :id");
$stmt->execute([
    'profile_picture' => $filename,
    'id' => $user_id
]);

// Armazena a imagem na sessão
$_SESSION['profile_picture'] = $filename;

// Redirecionar consoante o papel escolhido
if ($role === 'seller') {
    header("Location: seller-setup.php");
} else {
    header("Location: choose-favorite-categories.php");
}
exit();
