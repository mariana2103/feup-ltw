<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: register.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Complete Your Profile</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

    <?php include '../includes/nav.php'; ?>

    <!-- Complete Your Profile Title Outside Form -->
    <h2>Complete Your Profile</h2>

    <div class="container">
        <!-- Form to complete profile -->
        <form action="complete-profile-action.php" method="post" enctype="multipart/form-data" class="form-container">
            <!-- Profile Picture -->
            <div class="profile-picture-wrapper">
                <?php 
                // Check if the user has a profile picture set
                $profile_picture = isset($_SESSION['profile_picture']) ? $_SESSION['profile_picture'] : null;
                
                // If there's a profile picture, display it. Otherwise, display the gray circle.
                if ($profile_picture && file_exists($profile_picture)) {
                    echo '<img src="' . $profile_picture . '" alt="Profile Picture">';
                } else {
                    echo '<div class="default-profile-picture"></div>';
                }
                ?>
                <input type="file" name="profile_picture" accept="image/*">
            </div>
            <input type="hidden" name="role" value="client">
            <!-- Wanna be a seller checkbox -->
            <div class="role-group">
                <label for="seller">Do you want to be a seller?</label>
                <input type="checkbox" name="role" value="seller" id="seller">
            </div>
                        <!-- Display the error message after the form -->
            <?php if (isset($_SESSION['profile_error'])): ?>
                <div class="form-error"><?= $_SESSION['profile_error'] ?></div>
                <?php unset($_SESSION['profile_error']); ?>
            <?php endif; ?>

            <!-- Submit button -->
            <div class="form-group">
                <button type="submit">Continue</button>
            </div>

        </form>
    </div>

    <?php include '../includes/footer.php'; ?>

</body>
</html>
