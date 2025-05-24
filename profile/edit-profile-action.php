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

if (empty($name) || empty($username) || empty($email)) {
    $_SESSION['profile_error'] = "Todos os campos são obrigatórios.";
    header("Location: edit-profile.php");
    exit();
}

// Handle profile picture upload (if provided)
$profile_picture_path = null;
if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
    $upload_dir = '../uploads/';
    $file_extension = pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION);
    $new_filename = 'profile_' . $userId . '_' . time() . '.' . $file_extension;
    $upload_path = $upload_dir . $new_filename;
    
    if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $upload_path)) {
        $profile_picture_path = $new_filename;
    }
}

// Update user data
try {
    if ($profile_picture_path) {
        $stmt = $pdo->prepare("UPDATE users SET name = ?, username = ?, email = ?, profile_picture = ? WHERE id = ?");
        $stmt->execute([$name, $username, $email, $profile_picture_path, $userId]);
    } else {
        $stmt = $pdo->prepare("UPDATE users SET name = ?, username = ?, email = ? WHERE id = ?");
        $stmt->execute([$name, $username, $email, $userId]);
    }
    
    $_SESSION['profile_success'] = "Perfil atualizado com sucesso!";
    header("Location: edit-profile.php");
    exit();
    
} catch (PDOException $e) {
    $_SESSION['profile_error'] = "Erro ao atualizar o perfil. Por favor, tente novamente.";
    header("Location: edit-profile.php");
    exit();
}
?>
