<?php
session_start();
require_once '../config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: register.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$role = isset($_POST['role']) && in_array($_POST['role'], ['seller', 'client']) ? $_POST['role'] : 'client';
$location = $_POST['location'] ?? '';
$birthdate = $_POST['birthdate'] ?? '';  // Make sure form uses name="birthdate"
$upload_dir = '../uploads/';

if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

$filename = null;
if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
    $original_name = basename($_FILES['profile_picture']['name']);
    $extension = pathinfo($original_name, PATHINFO_EXTENSION);
    $filename = uniqid('profile_') . '.' . $extension;
    $target_path = $upload_dir . $filename;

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

$stmt = $pdo->prepare("UPDATE users SET profile_picture = :profile_picture, birthdate = :birthdate, location = :location, role = :role WHERE id = :id");
$stmt->execute([
    'profile_picture' => $filename,
    'birthdate' => $birthdate,
    'location' => $location,
    'role' => $role,
    'id' => $user_id
]);

$_SESSION['profile_picture'] = $filename;

if ($role === 'seller') {
    header("Location: ../account/become-seller.php");
} else {
    header("Location: choose-favorite-categories.php");
}
exit();
