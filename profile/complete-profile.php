<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: register.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Complete Your Profile | Freelance Marketplace</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="page-wrapper">
    <?php include '../includes/nav.php'; ?>

    <main class="main-container page-content">
        <div class="complete-profile">
            <h2>Complete Your Profile</h2>

            <form action="complete-profile-action.php" method="post" enctype="multipart/form-data" class="form-container">
                <!-- Profile Picture -->
                <div class="profile-picture-wrapper">
                    <?php
                    $profile_picture = isset($_SESSION['profile_picture']) ? $_SESSION['profile_picture'] : null;

                    if ($profile_picture && file_exists($profile_picture)) {
                        echo '<img src="' . htmlspecialchars($profile_picture) . '" alt="Profile Picture">';
                    } else {
                        echo '<div class="default-profile-picture"></div>';
                    }
                    ?>
                    <input type="file" name="profile_picture" accept="image/*">
                </div>

                <!-- Location -->
                <label for="location">Location</label>
                <div class="form-group">
                    <input type="text" name="location" id="location" placeholder="e.g. Porto, Portugal" required>
                </div>

                <!-- Date of Birth -->
                <label for="date_of_birth">Date of Birth</label>
                <div class="form-group">
                 <input type="date" name="birthdate" id="birthdate" value="<?= htmlspecialchars($user['birthdate'] ?? '') ?>">
                </div>

                <input type="hidden" name="role" value="client">

                <!-- Wanna be a seller checkbox -->
                <div class="role-group">
                    <label for="seller">Do you want to be a seller?</label>
                    <input type="checkbox" name="role" value="seller" id="seller">
                </div>

                <!-- Display error message -->
                <?php if (isset($_SESSION['profile_error'])): ?>
                    <div class="form-error"><?= htmlspecialchars($_SESSION['profile_error']) ?></div>
                    <?php unset($_SESSION['profile_error']); ?>
                <?php endif; ?>

                <!-- Submit button -->
                <div class="form-group">
                    <button type="submit">Continue</button>
                </div>
            </form>
        </div>
    </main>

    <?php include '../includes/footer.php'; ?>
</div>
</body>
</html>
