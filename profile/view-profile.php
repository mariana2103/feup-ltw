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
        'price' => 200.00,
        'created_at' => '2024-11-20',
        'freelancer' => 'João Silva'
    ],
    [
        'order_id' => 2,
        'status' => 'current',
        'service_title' => 'Mobile App Development',
        'price' => 500.00,
        'created_at' => '2024-11-18',
        'freelancer' => 'Maria Santos'
    ]
];

// Hard-code finished orders (simulating database fetch)
$finished_orders = [
    [
        'order_id' => 3,
        'status' => 'finished',
        'service_title' => 'IT Consulting',
        'price' => 150.00,
        'created_at' => '2024-10-15',
        'freelancer' => 'Carlos Pereira'
    ],
    [
        'order_id' => 4,
        'status' => 'finished',
        'service_title' => 'Software Development',
        'price' => 800.00,
        'created_at' => '2024-09-20',
        'freelancer' => 'Ana Costa'
    ]
];

?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meu Perfil | <?php echo htmlspecialchars($user['username']); ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/profile.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
</head>
<body>
    <div class="page-wrapper">
    <div class="view-profile">
        <?php include '../includes/nav.php'; ?>
        
        <main class="main-container page-content">
            <div class="profile-container">
                <!-- Profile Header -->
                <div class="profile-hero">
                    <div class="profile-hero-content">
                        <div class="profile-avatar-section">
                            <div class="profile-avatar">
                                <?php if ($user['profile_picture']): ?>
                                    <img src="../uploads/<?php echo htmlspecialchars($user['profile_picture']); ?>" alt="Foto de Perfil">
                                <?php else: ?>
                                    <div class="avatar-placeholder">
                                        <i class="fas fa-user"></i>
                                    </div>
                                <?php endif; ?>
                                <div class="avatar-overlay">
                                    <i class="fas fa-camera"></i>
                                </div>
                            </div>
                        </div>
                        
                        <div class="profile-info">
                            <h1 class="profile-name"><?php echo htmlspecialchars($user['username']); ?></h1>
                            <p class="profile-subtitle">Membro desde <?php echo date('F Y', strtotime($user['created_at'] ?? '2024-01-01')); ?></p>
                            
                            <div class="profile-stats">
                                <div class="stat-item">
                                    <span class="stat-number"><?php echo count($current_orders); ?></span>
                                    <span class="stat-label">Pedidos Ativos</span>
                                </div>
                                <div class="stat-item">
                                    <span class="stat-number"><?php echo count($finished_orders); ?></span>
                                    <span class="stat-label">Pedidos Concluídos</span>
                                </div>
                                <div class="stat-item">
                                    <span class="stat-number">€<?php echo number_format(array_sum(array_column($finished_orders, 'price')), 0); ?></span>
                                    <span class="stat-label">Total Gasto</span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="profile-actions">
                            <a href="edit-profile.php" class="btn btn-primary">
                                <i class="fas fa-edit"></i>
                                Editar Perfil
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Profile Details -->
                <div class="profile-details">
                    <div class="details-grid">
                        <div class="detail-card">
                            <div class="detail-icon">
                                <i class="fas fa-envelope"></i>
                            </div>
                            <div class="detail-content">
                                <h3>Email</h3>
                                <p><?php echo htmlspecialchars($user['email']); ?></p>
                            </div>
                        </div>
                        
                        <div class="detail-card">
                            <div class="detail-icon">
                                <i class="fas fa-calendar-alt"></i>
                            </div>
                            <div class="detail-content">
                                <h3>Data de Nascimento</h3>
                                <p><?php echo $user['dob'] ? date('d/m/Y', strtotime($user['dob'])) : 'Não informado'; ?></p>
                            </div>
                        </div>
                        
                        <div class="detail-card">
                            <div class="detail-icon">
                                <i class="fas fa-map-marker-alt"></i>
                            </div>
                            <div class="detail-content">
                                <h3>Localização</h3>
                                <p><?php echo htmlspecialchars($user['location'] ?? 'Portugal'); ?></p>
                            </div>
                        </div>
                        
                        <div class="detail-card">
                            <div class="detail-icon">
                                <i class="fas fa-star"></i>
                            </div>
                            <div class="detail-content">
                                <h3>Avaliação</h3>
                                <div class="rating-display">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <i class="fas fa-star <?php echo $i <= 4.5 ? 'filled' : ''; ?>"></i>
                                    <?php endfor; ?>
                                    <span class="rating-text">4.5 (12 avaliações)</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Orders Section -->
                <div class="orders-section">
                    <!-- Current Orders -->
                    <div class="orders-category">
                        <div class="category-header">
                            <h2>
                                <i class="fas fa-clock"></i>
                                Pedidos Ativos
                            </h2>
                            <span class="orders-count"><?php echo count($current_orders); ?> pedidos</span>
                        </div>
                        
                        <div class="orders-grid">
                            <?php foreach ($current_orders as $order): ?>
                                <div class="order-card current-order">
                                    <div class="order-header">
                                        <div class="order-id">
                                            <span>#<?php echo str_pad($order['order_id'], 4, '0', STR_PAD_LEFT); ?></span>
                                        </div>
                                        <div class="order-status status-current">
                                            <i class="fas fa-spinner fa-spin"></i>
                                            Em Progresso
                                        </div>
                                    </div>
                                    
                                    <div class="order-content">
                                        <h3 class="service-title"><?php echo htmlspecialchars($order['service_title']); ?></h3>
                                        <p class="freelancer-name">
                                            <i class="fas fa-user"></i>
                                            <?php echo htmlspecialchars($order['freelancer']); ?>
                                        </p>
                                        <p class="order-date">
                                            <i class="fas fa-calendar"></i>
                                            <?php echo date('d/m/Y', strtotime($order['created_at'])); ?>
                                        </p>
                                    </div>
                                    
                                    <div class="order-footer">
                                        <div class="order-price">€<?php echo number_format($order['price'], 2); ?></div>
                                        <a href="order-details.php?order_id=<?php echo $order['order_id']; ?>" class="btn btn-outline">
                                            Ver Detalhes
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <div class="section-footer">
                            <a href="current-orders.php" class="btn btn-link">
                                Ver todos os pedidos ativos
                                <i class="fas fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>

                    <!-- Finished Orders -->
                    <div class="orders-category">
                        <div class="category-header">
                            <h2>
                                <i class="fas fa-check-circle"></i>
                                Pedidos Concluídos
                            </h2>
                            <span class="orders-count"><?php echo count($finished_orders); ?> pedidos</span>
                        </div>
                        
                        <div class="orders-grid">
                            <?php foreach ($finished_orders as $order): ?>
                                <div class="order-card finished-order">
                                    <div class="order-header">
                                        <div class="order-id">
                                            <span>#<?php echo str_pad($order['order_id'], 4, '0', STR_PAD_LEFT); ?></span>
                                        </div>
                                        <div class="order-status status-finished">
                                            <i class="fas fa-check"></i>
                                            Concluído
                                        </div>
                                    </div>
                                    
                                    <div class="order-content">
                                        <h3 class="service-title"><?php echo htmlspecialchars($order['service_title']); ?></h3>
                                        <p class="freelancer-name">
                                            <i class="fas fa-user"></i>
                                            <?php echo htmlspecialchars($order['freelancer']); ?>
                                        </p>
                                        <p class="order-date">
                                            <i class="fas fa-calendar"></i>
                                            <?php echo date('d/m/Y', strtotime($order['created_at'])); ?>
                                        </p>
                                    </div>
                                    
                                    <div class="order-footer">
                                        <div class="order-price">€<?php echo number_format($order['price'], 2); ?></div>
                                        <a href="order-details.php?order_id=<?php echo $order['order_id']; ?>" class="btn btn-outline">
                                            Ver Detalhes
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <div class="section-footer">
                            <a href="finished-orders.php" class="btn btn-link">
                                Ver todos os pedidos concluídos
                                <i class="fas fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Logout Section -->
                <div class="logout-section">
                    <form action="/account/logout-action.php" method="POST">
                        <button type="submit" class="btn btn-danger logout-btn">
                            <i class="fas fa-sign-out-alt"></i>
                            Terminar Sessão
                        </button>
                    </form>
                </div>
            </div>
        </main>

        <?php include '../includes/footer.php'; ?>
        </div>
    </div>

    <script>
        // Profile avatar hover effect
        document.querySelector('.profile-avatar')?.addEventListener('click', function() {
            // Add functionality to change profile picture
            console.log('Change profile picture functionality');
        });

        // Smooth scroll to orders
        document.querySelectorAll('.stat-item').forEach(item => {
            item.addEventListener('click', function() {
                document.querySelector('.orders-section').scrollIntoView({ 
                    behavior: 'smooth' 
                });
            });
        });

        // Order card hover effects
        document.querySelectorAll('.order-card').forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-5px)';
            });
            
            card.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0)';
            });
        });
    </script>
</body>
</html>