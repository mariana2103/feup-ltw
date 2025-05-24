<?php
session_start();
require_once '../config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../account/login.php");
    exit();
}

$userId = $_SESSION['user_id'];

// Buscar os dados atuais do utilizador (ADICIONA location e date_of_birth)
$stmt = $pdo->prepare("SELECT name, username, email, profile_picture, location, birthdate FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    echo "User not found.";
    exit();
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Edit Profile | Freelance Marketplace</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .btn-secondary {
            padding: 12px 32px;
            border-radius: 8px;
            font-size: 1rem;
            min-width: 180px;
            white-space: nowrap;
            background: #89A8B2;
            color: white;
            border: none;
            text-decoration: none;
            display: inline-block;
            text-align: center;
            cursor: pointer;
        }
        .btn-secondary:hover {
            background: #7a9ba6;
        }
    </style>
</head>
<body>
<div class="page-wrapper">
    <?php include '../includes/nav.php'; ?>

    <main class="main-container page-content">
        <div class="complete-profile-tittle">
            <h1>Edit Your Profile</h1>
        </div>
            <h1>Edit Your Profile</h1>
        </div>
        <div class="complete-profile">
            <form action="edit-profile-action.php" method="post" enctype="multipart/form-data" class="form-container">
                <!-- Profile Picture -->
                <div class="profile-picture-wrapper">
                    <?php if ($user['profile_picture'] && file_exists($user['profile_picture'])): ?>
                        <img src="<?= htmlspecialchars($user['profile_picture']) ?>" alt="Profile Picture">
                    <?php else: ?>
                        <div class="default-profile-picture"></div>
                    <?php endif; ?>
                    <input type="file" name="profile_picture" accept="image/*">
                </div>

                <!-- Name -->
                <label for="name">Name</label>
                <div class="form-group">
                    <input type="text" name="name" id="name" value="<?= htmlspecialchars($user['name']) ?>" required>
                </div>

                <!-- Username -->
                <label for="username">Username</label>
                <div class="form-group">
                    <input type="text" name="username" id="username" value="<?= htmlspecialchars($user['username']) ?>" required>
                </div>

                <!-- Email -->
                <label for="email">Email</label>
                <div class="form-group">
                    <input type="email" name="email" id="email" value="<?= htmlspecialchars($user['email']) ?>" required>
                </div>

                <!-- Location -->
                <label for="location">Location</label>
                <div class="form-group">
                    <input type="text" name="location" id="location" value="<?= htmlspecialchars($user['location'] ?? '') ?>">
                </div>

                <!-- Date of Birth -->
                <label for="date_of_birth">Date of Birth</label>
                <div class="form-group">
                    <input type="date" name="birthdate" id="date_of_birth" value="<?= htmlspecialchars($user['date_of_birth'] ?? '') ?>">
                </div>

                <!-- Password Fields -->
                <label for="current_password">Current Password</label>
                <div class="form-group">
                    <input type="password" name="current_password" id="current_password">
                </div>

                <label for="password">New Password <small>(leave blank to keep current)</small></label>
                <div class="form-group">
                    <input type="password" name="password" id="password">
                </div>

                <label for="confirm_password">Confirm New Password</label>
                <div class="form-group">
                    <input type="password" name="confirm_password" id="confirm_password">
                </div>

                <!-- Error -->
                <?php if (isset($_SESSION['profile_error'])): ?>
                    <div class="form-error"><?= htmlspecialchars($_SESSION['profile_error']) ?></div>
                    <?php unset($_SESSION['profile_error']); ?>
                <?php endif; ?>

                <!-- Display success message -->
                <?php if (isset($_SESSION['profile_success'])): ?>
                    <div class="form-success"><?= htmlspecialchars($_SESSION['profile_success']) ?></div>
                    <?php unset($_SESSION['profile_success']); ?>
                <?php endif; ?>

                <!-- Change Password Button -->
                <div class="form-group">
                    <a href="change-password.php" class="btn-secondary">Change Password</a>
                </div>

                <!-- Submit -->
                <div class="form-group">
                    <button type="submit">Save Changes</button>
                </div>
            </form>
        </div>
    </main>

    <?php include '../includes/footer.php'; ?>
</div>
</body>
</html>
