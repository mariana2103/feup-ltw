<?php
session_start();
require_once '../config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../account/login.php");
    exit();
}

$userId = $_SESSION['user_id'];

// Get form data (remove password fields)
$name = trim($_POST['name'] ?? '');
$username = trim($_POST['username'] ?? '');
$email = trim($_POST['email'] ?? '');
$currentPassword = $_POST['current_password'] ?? '';
$password = $_POST['password'] ?? '';
$confirmPassword = $_POST['confirm_password'] ?? '';
$location = trim($_POST['location'] ?? '');
$birthdate = trim($_POST['birthdate'] ?? '');  // Assumindo formato YYYY-MM-DD

if (empty($name) || empty($username) || empty($email)) {
    $_SESSION['profile_error'] = "Todos os campos são obrigatórios.";
    header("Location: edit-profile.php");
    exit();
}

// Upload da imagem de perfil (opcional)
$profilePicturePath = null;
if (!empty($_FILES['profile_picture']['name'])) {
    $targetDir = "../uploads/profile_pictures/";
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0777, true);
    }

    $fileName = basename($_FILES["profile_picture"]["name"]);
    $targetFile = $targetDir . uniqid() . "_" . $fileName;
    $imageFileType = strtolower(pathinfo($targetFile, PATHINFO_EXTENSION));

    $check = getimagesize($_FILES["profile_picture"]["tmp_name"]);
    if ($check === false) {
        $_SESSION['profile_error'] = "O ficheiro selecionado não é uma imagem válida.";
        header("Location: /edit-profile.php");
        exit();
    }

    if (!move_uploaded_file($_FILES["profile_picture"]["tmp_name"], $targetFile)) {
        $_SESSION['profile_error'] = "Erro ao carregar a imagem.";
        header("Location: /edit-profile.php");
        exit();
    }

    $profilePicturePath = $targetFile;
}

// Construir dinamicamente a query
$fieldsToUpdate = [];
$params = [];

if ($name !== '') {
    $fieldsToUpdate[] = "name = ?";
    $params[] = $name;
}
if ($username !== '') {
    $fieldsToUpdate[] = "username = ?";
    $params[] = $username;
}
if ($email !== '') {
    $fieldsToUpdate[] = "email = ?";
    $params[] = $email;
}
if ($location !== '') {
    $fieldsToUpdate[] = "location = ?";
    $params[] = $location;
}
if ($birthdate !== '') {
    $fieldsToUpdate[] = "birthdate = ?";
    $params[] = $birthdate;
}
if ($profilePicturePath) {
    $fieldsToUpdate[] = "profile_picture = ?";
    $params[] = $profilePicturePath;
}
if ($password !== '') {
    if (empty($currentPassword)) {
        $_SESSION['profile_error'] = "Para alterar a password, tens de introduzir a password atual.";
        header("Location: /edit-profile.php");
        exit();
    }

    $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || !password_verify($currentPassword, $user['password_hash'])) {
        $_SESSION['profile_error'] = "Password atual incorreta.";
        header("Location: /edit-profile.php");
        exit();
    }

    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    $fieldsToUpdate[] = "password_hash = ?";
    $params[] = $hashedPassword;
}

if (empty($fieldsToUpdate)) {
    $_SESSION['profile_error'] = "Nenhum campo foi alterado.";
    header("Location: /edit-profile.php");
    exit();
}

$sql = "UPDATE users SET " . implode(", ", $fieldsToUpdate) . " WHERE id = ?";
$params[] = $userId;

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    if ($profilePicturePath) {
        // Opcional: atualizar sessão com o caminho da imagem, se usares
        $_SESSION['profile_picture'] = str_replace('../assets', '', $profilePicturePath);
    }

    header("Location: /view-profile.php");
    exit();
    
} catch (PDOException $e) {
    $_SESSION['profile_error'] = "Erro ao atualizar o perfil. Por favor, tente novamente.";
    header("Location: edit-profile.php");
    exit();
}
?>
