<?php
session_start();
require_once '../config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: register.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch user profile information
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id");
$stmt->execute(['id' => $user_id]);
$user = $stmt->fetch();

// Hard-code current orders (simulating database fetch)
$current_orders = [
    [
        'order_id' => 1,
        'status' => 'current',
        'service_title' => 'Website Design',
        'price' => 200.00
    ],
    [
        'order_id' => 2,
        'status' => 'current',
        'service_title' => 'Mobile App Development',
        'price' => 500.00
    ]
];

// Hard-code finished orders (simulating database fetch)
$finished_orders = [
    [
        'order_id' => 3,
        'status' => 'finished',
        'service_title' => 'IT Consulting',
        'price' => 150.00
    ],
    [
        'order_id' => 4,
        'status' => 'finished',
        'service_title' => 'Software Development',
        'price' => 800.00
    ]
];

?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>View Profile</title>
  <link rel="stylesheet" href="../assets/css/style.css">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet"> <!-- Add FontAwesome CDN -->
</head>
<body>
  <div class="page-wrapper">
    <?php include '../includes/nav.php'; ?>
          
    <main class="main-container page-content">
    <h2>Your Profile</h2> <!-- Big profile title -->
      <section class="profile-section">

        <div class="profile-header">
          <div class="profile-info">
            
            <p class="category-title">Username:</p> <!-- Category title -->
            <p><?php echo htmlspecialchars($user['username']); ?></p>
            <p class="category-title">Email:</p> <!-- Category title -->
            <p><?php echo htmlspecialchars($user['email']); ?></p>
            <p class="category-title">Date of Birth:</p> <!-- Category title -->
            <p><?php echo htmlspecialchars($user['dob']); ?></p>
          </div>

          <div class="profile-image">
            <img src="../uploads/<?php echo htmlspecialchars($user['profile_picture']); ?>" alt="Profile Picture">
            <a href="edit-profile.php" class="edit-btn">
              <i class="fas fa-edit"></i> Edit Profile
            </a>
          </div>
        </div>
      </section>

      <section class="orders-section">
        <h2>Current Orders</h2>
        <div class="orders-list current-orders">
          <?php foreach ($current_orders as $order): ?>
            <div class="order-card">
              <p><strong>Order #<?php echo htmlspecialchars($order['order_id']); ?></strong></p>
              <p>Status: <?php echo htmlspecialchars($order['status']); ?></p>
              <p>Service: <?php echo htmlspecialchars($order['service_title']); ?></p>
              <p>Price: €<?php echo number_format($order['price'], 2, ',', '.'); ?></p>
              <a href="order-details.php?order_id=<?php echo htmlspecialchars($order['order_id']); ?>" class="see-more-btn">See More</a>
            </div>
          <?php endforeach; ?>
        </div>

        <a href="current-orders.php" class="see-more-btn">See more current orders</a>

        <h2>Completed Orders</h2>
        <div class="orders-list finished-orders">
          <?php foreach ($finished_orders as $order): ?>
            <div class="order-card">
              <p><strong>Order #<?php echo htmlspecialchars($order['order_id']); ?></strong></p>
              <p>Status: <?php echo htmlspecialchars($order['status']); ?></p>
              <p>Service: <?php echo htmlspecialchars($order['service_title']); ?></p>
              <p>Price: €<?php echo number_format($order['price'], 2, ',', '.'); ?></p>
              <a href="order-details.php?order_id=<?php echo htmlspecialchars($order['order_id']); ?>" class="see-more-btn">See More</a>
            </div>
          <?php endforeach; ?>
        </div>

        <a href="finished-orders.php" class="see-more-btn">See more completed orders</a>
      </section>
    </main>
    <div style="text-align: center; margin-top: 30px;">
      <form action="/account/logout-action.php"  method="POST">
        <button type="submit" class="logout-btn">
          <i class="fas fa-sign-out-alt"></i> Logout
        </button>
      </form>
    </div>

    <?php include '../includes/footer.php'; ?>
  </div>

</body>
</html>
