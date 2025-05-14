<?php
session_start();

// Block non-admins
if (!isset($_SESSION['user_id']) || $_SESSION['is_admin'] != 1) {
    header("Location: /index.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>

    <?php include '../includes/nav.php'; ?>

    <main class="main-container">
        <h1 class="page-title">Admin Dashboard</h1>

        <div class="admin-cards">

            <div class="card">
                <h2>Manage Users</h2>
                <p>View and elevate users to admin.</p>
                <a href="user.php" class="btn1">Go to User Management</a>
            </div>

            <div class="card">
                <h2>Service Categories</h2>
                <p>Create or manage service categories.</p>
                <a href="categories.php" class="btn1">Manage Categories</a>
            </div>

          
        </div>
    </main>

    <?php include '../includes/footer.php'; ?>

</body>
</html>
