<?php

session_start();
require_once '../config.php';

// Get user info (assuming user id is stored in session)
$user_id = $_SESSION['user_id'] ?? null;
if (!$user_id) {
    header("Location: ../account/login.php");
    exit;
}

// Fetch user data
$stmt = $pdo->prepare("SELECT location, birthdate FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Fetch all categories for interests
$cat_stmt = $pdo->query("SELECT id, name FROM categories ORDER BY name ASC");
$categories = $cat_stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch user's current interests (assuming a user_categories table)
$interest_stmt = $pdo->prepare("SELECT category_id FROM user_categories WHERE user_id = ?");
$interest_stmt->execute([$user_id]);
$user_interests = $interest_stmt->fetchAll(PDO::FETCH_COLUMN, 0);
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Edit Profile | Freelance Marketplace</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .edit-profile-container {
            max-width: 520px;
            margin: 40px auto;
            background: #fff;
            padding: 32px 24px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.07);
        }
        .form-group {
            margin-bottom: 18px;
        }
        .categories-list {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 10px;
        }
        .category-checkbox {
            display: flex;
            align-items: center;
            background: #f5f5f5;
            border-radius: 4px;
            padding: 6px 12px;
        }
        .category-checkbox input[type="checkbox"] {
            margin-right: 6px;
        }
        .btn-submit {
            padding: 12px 32px;
            border-radius: 4px;
            font-size: 1rem;
            min-width: 180px;
            white-space: nowrap;
        }
    </style>
</head>
<body>
    <div class="page-wrapper">
        <?php include '../includes/nav.php'; ?>

        <main class="main-container page-content">
            <div class="edit-profile-container">
                <h1>Edit Profile</h1>
                <form action="edit-profile-action.php" method="POST">
                    <div class="form-group">
                        <label for="location">Location</label>
                        <input type="text" id="location" name="location" value="<?= htmlspecialchars($user['location'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label for="birthdate">Data de Nascimento</label>
                        <input type="date" id="birthdate" name="birthdate" value="<?= htmlspecialchars($user['birthdate'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>Interests</label>
                        <div class="categories-list">
                            <?php foreach ($categories as $cat): ?>
                                <label class="category-checkbox">
                                    <input type="checkbox" name="categories[]" value="<?= htmlspecialchars($cat['id']) ?>"
                                        <?= in_array($cat['id'], $user_interests) ? 'checked' : '' ?>>
                                    <?= htmlspecialchars($cat['name']) ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="form-group">
                        <button type="submit" class="btn-submit">Save Changes</button>
                    </div>
                </form>
            </div>
        </main>
        <?php include '../includes/footer.php'; ?>
    </div>
</body>
</html>