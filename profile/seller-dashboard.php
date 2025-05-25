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

// Fetch current orders from database
$stmt = $pdo->prepare("
    SELECT o.id as order_id, o.status, o.created_at, o.delivery_date, o.amount as price,
           s.title as service_title, s.delivery_time as delivery_time,
           u.username as buyer_name
    FROM orders o
    JOIN services s ON o.service_id = s.id
    JOIN users u ON o.client_id = u.id
    WHERE s.freelancer_id = :client_id AND o.status IN ('pending', 'in_progress', 'active')
    ORDER BY o.created_at DESC
");
$stmt->execute(['client_id' => $user_id]);
$current_orders = $stmt->fetchAll();
foreach ($current_orders as &$order) {
    // Supondo que delivery_time está em dias
    $created_at = new DateTime($order['created_at']);
    $created_at->modify('+' . intval($order['delivery_time']) . ' days');
    $order['deadline'] = $created_at->format('Y-m-d');
}
unset($order); // boa prática para evitar bugs


// Fetch current orders from database
$stmt = $pdo->prepare("
    SELECT o.id as order_id, o.status, o.created_at,o.completed_at as completed_at, o.delivery_date, o.amount as price,
           s.title as service_title,
           u.username as buyer_name
    FROM orders o
    JOIN services s ON o.service_id = s.id
    JOIN users u ON o.client_id = u.id
    WHERE s.freelancer_id = :client_id AND o.status IN ('completed', 'finished')
    ORDER BY o.created_at DESC
");
$stmt->execute(['client_id' => $user_id]);
$finished_orders = $stmt->fetchAll();

// Fetch services from database with all necessary data including images
$sql = "SELECT s.id as service_id, s.title, s.price, s.status, s.created_at,
            c.name as category,
            COUNT(DISTINCT o.id) as orders_count,
            COALESCE(AVG(r.rating), 0) as rating,
            sm.image_path
        FROM services s
        LEFT JOIN categories c ON s.category_id = c.id
        LEFT JOIN orders o ON s.id = o.service_id
        LEFT JOIN reviews r ON s.id = r.service_id
        LEFT JOIN (
            SELECT service_id, MIN(file_path) as image_path
            FROM service_media
            GROUP BY service_id
        ) sm ON s.id = sm.service_id
        WHERE s.freelancer_id = :user_id
        GROUP BY s.id, s.title, s.price, s.status, s.created_at, c.name, sm.image_path
        ORDER BY s.created_at DESC;
        ";

$stmt = $pdo->prepare($sql);
$stmt->execute([':user_id' => $user_id]);
$services = $stmt->fetchAll();

// Calculate earnings
$total_earnings = array_sum(array_column($finished_orders, 'price'));
$current_month_earnings = 0;
$pending_earnings = array_sum(array_column($current_orders, 'price'));

// Calculate this month's earnings (current month)
$current_month = date('Y-m');
foreach ($finished_orders as $order) {
    if (isset($order['completed_at']) && date('Y-m', strtotime($order['completed_at'])) === $current_month) {
        $current_month_earnings += $order['price'];
    }
}

?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seller Dashboard | <?php echo htmlspecialchars($user['username']); ?></title>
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
                <div class="profile-hero seller-hero">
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
                                <div class="seller-badge">
                                    <i class="fas fa-star"></i>
                                    Seller
                                </div>
                            </div>
                        </div>
                        
                        <div class="profile-info">
                            <h1 class="profile-name"><?php echo htmlspecialchars($user['username']); ?></h1>
                            <p class="profile-subtitle">Freelancer since <?php echo date('F Y', strtotime($user['created_at'] ?? '2024-01-01')); ?></p>
                            <p class="profile-location">
                                <i class="fas fa-map-marker-alt"></i>
                                <?php echo !empty($user['location']) ? htmlspecialchars($user['location']) : 'Location not set'; ?>
                            </p>

                            <div class="profile-stats seller-stats">
                                <div class="stat-item earnings-stat">
                                    <span class="stat-number">€<?php echo number_format($total_earnings, 0); ?></span>
                                    <span class="stat-label">Total Earnings</span>
                                </div>
                                <div class="stat-item">
                                    <span class="stat-number">€<?php echo number_format($current_month_earnings, 0); ?></span>
                                    <span class="stat-label">This Month</span>
                                </div>
                                <div class="stat-item">
                                    <span class="stat-number">€<?php echo number_format($pending_earnings, 0); ?></span>
                                    <span class="stat-label">Pending</span>
                                </div>
                                <div class="stat-item">
                                    <span class="stat-number"><?php echo count($services); ?></span>
                                    <span class="stat-label">Services</span>
                                </div>
                                <div class="stat-item">
                                    <span class="stat-number"><?php echo count($finished_orders); ?></span>
                                    <span class="stat-label">Completed</span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="profile-actions seller-actions">
                            <a href="../services/create-service.php" class="profile-btn profile-btn-primary">
                                <i class="fas fa-plus"></i>
                                New Service
                            </a>
                            <a href="edit-profile.php" class="profile-btn profile-btn-secondary">
                                <i class="fas fa-edit"></i>
                                Edit Profile
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Quick Stats Cards -->
                <div class="quick-stats">
                    <div class="stats-card earnings-card">
                        <div class="stats-icon">
                            <i class="fas fa-euro-sign"></i>
                        </div>
                        <div class="stats-content">
                            <h3>€<?php echo number_format($total_earnings, 2); ?></h3>
                            <p>Total Earnings</p>
                            <span class="stats-trend positive">
                                <i class="fas fa-arrow-up"></i>
                                +€<?php echo number_format($current_month_earnings, 0); ?> this month
                            </span>
                        </div>
                    </div>
                    
                    <div class="stats-card orders-card">
                        <div class="stats-icon">
                            <i class="fas fa-shopping-cart"></i>
                        </div>
                        <div class="stats-content">
                            <h3><?php echo count($current_orders); ?></h3>
                            <p>Active Orders</p>
                            <span class="stats-trend">
                                <i class="fas fa-clock"></i>
                                €<?php echo number_format($pending_earnings, 0); ?> pending
                            </span>
                        </div>
                    </div>
                    
                    <div class="stats-card services-card">
                        <div class="stats-icon">
                            <i class="fas fa-briefcase"></i>
                        </div>
                        <div class="stats-content">
                            <h3><?php echo count(array_filter($services, function($s) { return $s['status'] === 'active'; })); ?></h3>
                            <p>Active Services</p>
                            <span class="stats-trend">
                                <i class="fas fa-star"></i>
                                <?php 
                                $avg_rating = count($services) > 0 ? array_sum(array_column($services, 'rating')) / count($services) : 0;
                                echo number_format($avg_rating, 1);
                                ?> avg. rating
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Services Section -->
                <div class="services-section">
                    <div class="section-header">
                        <h2>
                            <i class="fas fa-briefcase"></i>
                            My Services
                        </h2>
                        <div class="section-actions">
                            <a href="../services/create-service.php" class="btn btn-primary">
                                <i class="fas fa-plus"></i>
                                Create New Service
                            </a>
                        </div>
                    </div>
                    
                    <?php if (count($services) === 0): ?>
                        <p style="text-align: center; font-size: 1.1rem; color: #555; margin-top: 2rem;">
                            No services available. <a href="../services/create-service.php">Create your first service</a>
                        </p>
                    <?php else: ?>
                        <div class="services-grid">
                            <?php foreach ($services as $service): ?>
                                <div class="service-card">
                                    <div class="service-image-seller">
                                        <?php if ($service['image_path']): ?>
                                            <img src="../assets<?php echo htmlspecialchars($service['image_path']); ?>" alt="Service Image">
                                        <?php else: ?>
                                            <img src="../assets/images/default-service.jpg" alt="Default Image">
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="service-content">
                                        <div class="service-header">
                                            <div class="service-category-seller"><?php echo htmlspecialchars($service['category'] ?? 'Uncategorized'); ?></div>
                                            <div class="service-status status-<?php echo htmlspecialchars($service['status']); ?>">
                                                <?php if ($service['status'] === 'active'): ?>
                                                    <i class="fas fa-check-circle"></i> Active
                                                <?php else: ?>
                                                    <i class="fas fa-pause-circle"></i> Paused
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        
                                        <h3 class="service-title-seller"><?php echo htmlspecialchars($service['title']); ?></h3>
                                        
                                        <div class="service-meta">
                                            <div class="service-price-seller">€<?php echo number_format($service['price'], 2); ?></div>
                                            
                                            <div class="service-stats">
                                                <div class="service-stat">
                                                    <i class="fas fa-star"></i>
                                                    <span><?php echo number_format($service['rating'], 1); ?></span>
                                                </div>
                                                <div class="service-stat">
                                                    <i class="fas fa-shopping-cart"></i>
                                                    <span><?php echo (int)$service['orders_count']; ?></span>
                                                </div>

                                            </div>
                                            <a href="/view.php?id=<?= htmlspecialchars($service['service_id']) ?>" class="service-btn">Ver</a>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Orders Section -->
                <div class="orders-section">
                    <!-- Current Orders -->
                    <div class="orders-category">
                        <div class="category-header">
                            <h2>
                                <i class="fas fa-clock"></i>
                                Active Orders
                            </h2>
                            <span class="orders-count"><?php echo count($current_orders); ?> orders</span>
                        </div>
                        
                        <?php if (count($current_orders) === 0): ?>
                            <p style="text-align: center; color: #666; margin: 2rem 0;">No active orders at the moment.</p>
                        <?php else: ?>
                            <div class="orders-grid">
                                <?php foreach ($current_orders as $order): ?>
                                    <div class="order-card current-order seller-order">
                                        <div class="order-header">
                                            <div class="order-id">
                                                <span>#<?php echo str_pad($order['order_id'], 4, '0', STR_PAD_LEFT); ?></span>
                                            </div>
                                            <div class="order-status status-current">
                                                <i class="fas fa-spinner fa-spin"></i>
                                                <?php echo ucfirst($order['status']); ?>
                                            </div>
                                        </div>
                                        
                                        <div class="order-content">
                                            <h3 class="service-title"><?php echo htmlspecialchars($order['service_title']); ?></h3>
                                            <p class="buyer-name">
                                                <i class="fas fa-user"></i>
                                                Buyer: <?php echo htmlspecialchars($order['buyer_name']); ?>
                                            </p>
                                            <p class="order-date">
                                                <i class="fas fa-calendar"></i>
                                                Started: <?php echo date('d/m/Y', strtotime($order['created_at'])); ?>
                                            </p>
                                            <?php if ($order['deadline']): ?>
                                                <p class="order-deadline">
                                                    <i class="fas fa-clock"></i>
                                                    Deadline: <?php echo date('d/m/Y', strtotime($order['deadline'])); ?>
                                                </p>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <div class="order-footer">
                                            <div class="order-price seller-earning">+€<?php echo number_format($order['price'], 2); ?></div>
                                            <a href="../orders/order-management.php?order_id=<?php echo $order['order_id']; ?>" class="details-btn">
                                                Manage Order
                                            </a>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Finished Orders -->
                    <div class="orders-category">
                        <div class="category-header">
                            <h2>
                                <i class="fas fa-check-circle"></i>
                                Completed Orders
                            </h2>
                            <span class="orders-count"><?php echo count($finished_orders); ?> orders</span>
                        </div>
                        
                        <?php if (count($finished_orders) === 0): ?>
                            <p style="text-align: center; color: #666; margin: 2rem 0;">No completed orders yet.</p>
                        <?php else: ?>
                            <div class="orders-grid">
                                <?php foreach (array_slice($finished_orders, 0, 3) as $order): ?>
                                    <div class="order-card finished-order seller-order">
                                        <div class="order-header">
                                            <div class="order-id">
                                                <span>#<?php echo str_pad($order['order_id'], 4, '0', STR_PAD_LEFT); ?></span>
                                            </div>
                                            <div class="order-status status-finished">
                                                <i class="fas fa-check"></i>
                                                Completed
                                            </div>
                                        </div>
                                        
                                        <div class="order-content">
                                            <h3 class="service-title"><?php echo htmlspecialchars($order['service_title']); ?></h3>
                                            <p class="buyer-name">
                                                <i class="fas fa-user"></i>
                                                Buyer: <?php echo htmlspecialchars($order['buyer_name']); ?>
                                            </p>
                                            <p class="order-date">
                                                <i class="fas fa-calendar-check"></i>
                                                Completed: <?php echo date('d/m/Y', strtotime($order['completed_at'])); ?>
                                            </p>
                                        </div>
                                        
                                        <div class="order-footer">
                                            <div class="order-price seller-earning earned">+€<?php echo number_format($order['price'], 2); ?></div>
                                            <a href="order-details.php?order_id=<?php echo $order['order_id']; ?>" class="details-btn">
                                                View Details
                                            </a>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            
                            <?php if (count($finished_orders) > 3): ?>
                                <div class="section-footer">
                                    <a href="completed-orders.php" class="see-more-orders-btn">
                                        See all completed orders
                                        <i class="fas fa-arrow-right"></i>
                                    </a>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Logout Section -->
                <div class="logout-section">
                    <form action="/account/logout-action.php" method="POST">
                        <button type="submit" class="btn btn-danger logout-btn">
                            <i class="fas fa-sign-out-alt"></i>
                            Logout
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
            console.log('Change profile picture functionality');
        });

        // Smooth scroll to sections
        document.querySelectorAll('.stat-item').forEach(item => {
            item.addEventListener('click', function() {
                const label = this.querySelector('.stat-label').textContent.toLowerCase();
                let targetSection;
                
                if (label.includes('service')) {
                    targetSection = '.services-section';
                } else if (label.includes('earnings') || label.includes('month') || label.includes('pending')) {
                    targetSection = '.earnings-section';
                } else {
                    targetSection = '.orders-section';
                }
                
                document.querySelector(targetSection)?.scrollIntoView({ 
                    behavior: 'smooth' 
                });
            });
        });

        // Card hover effects
        document.querySelectorAll('.order-card, .service-card, .stats-card').forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-5px)';
            });
            
            card.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0)';
            });
        });

        // Service status toggle
        document.querySelectorAll('.service-card').forEach(card => {
            const statusElement = card.querySelector('.service-status');
            statusElement?.addEventListener('click', function(e) {
                e.preventDefault();
                // Add AJAX call to toggle service status
                console.log('Toggle service status');
            });
        });

        // Earnings counter animation
        function animateCounter(element, target) {
            let current = 0;
            const increment = target / 100;
            const timer = setInterval(() => {
                current += increment;
                if (current >= target) {
                    current = target;
                    clearInterval(timer);
                }
                element.textContent = '€' + Math.floor(current).toLocaleString();
            }, 20);
        }

        // Animate earnings on page load
        window.addEventListener('load', function() {
            const earningsElement = document.querySelector('.earnings-stat .stat-number');
            if (earningsElement) {
                const target = parseInt(earningsElement.textContent.replace(/[€,]/g, ''));
                animateCounter(earningsElement, target);
            }
        });
    </script>
    <style>

.service-image-seller {
  width: 100%;            /* O div da imagem ocupa 100% do card */
  
  max-height: 250px;      /* Limita a altura máxima da imagem */
  overflow: hidden;       /* Se a imagem for maior, corta o excesso */
  flex-shrink: 0;         /* Garante que não encolhe */
}

.service-image-seller img {
    aspect-ratio: 1 / 1;
  width: 100%;            /* Imagem preenche toda a largura do container */
  height: auto;           /* Mantém a proporção */
  display: block;         /* Remove espaço extra em baixo da imagem */
  object-fit: cover;      /* A imagem cobre o container, cortando se necessário */
}

        /* Additional Seller-Specific Styles */
        .seller-hero {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .seller-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: #ffd700;
            color: #333;
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 10px;
            font-weight: bold;
        }

        .seller-stats {
            grid-template-columns: repeat(5, 1fr);
        }

        .earnings-stat .stat-number {
            color:#257693;
            font-weight: 700;
        }

        .quick-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin: 20px 0;
        }

        .stats-card {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            align-items: center;
            gap: 15px;
            transition: transform 0.3s ease;
        }

        .stats-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            color: white;
        }

        .earnings-card .stats-icon { background:#257693; }
        .orders-card .stats-icon { background: #257693; }
        .services-card .stats-icon { background: #257693; }

        .stats-content h3 {
            margin: 0;
            font-size: 24px;
            font-weight: 700;
        }

        .stats-content p {
            margin: 5px 0;
            color: #666;
        }

        .stats-trend {
            font-size: 12px;
            padding: 2px 6px;
            border-radius: 6px;
        }

        .stats-trend.positive {
            background: #e8f5e8;
            color: #4CAF50;
        }

        .services-section, .earnings-section {
            margin: 30px 0;
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        /* SERVICES SECTION */
.services-section {
  max-width: 1200px;
  margin: 0 auto;
  padding: 40px 20px;
}

.section-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 40px;
  flex-wrap: wrap;
  gap: 20px;
}

.section-header h2 {
  font-size: clamp(1.8rem, 4vw, 2.5rem);
  font-weight: 800;
  background: linear-gradient(135deg, #257693 0%, #1A4351 100%);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
  letter-spacing: -0.02em;
  display: flex;
  align-items: center;
  gap: 12px;
  margin: 0;
}

.section-header h2 i {
  background: linear-gradient(135deg, #257693, #1A4351);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
  font-size: 0.9em;
}

.section-actions .btn {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 12px 24px;
  border-radius: 12px;
  text-decoration: none;
  font-weight: 600;
  font-size: 0.95rem;
  transition: all 0.3s ease;
  border: none;
  cursor: pointer;
}

.btn-primary {
  background: linear-gradient(135deg, #257693, #1A4351);
  color: #ffffff;
  box-shadow: 0 2px 8px rgba(37, 118, 147, 0.2);
}

.btn-primary:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 16px rgba(37, 118, 147, 0.3);
}

/* SERVICES GRID */
.services-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
  gap: 24px;
  margin-bottom: 30px;
}

.service-card {
  background: #ffffff;
  border-radius: 16px;
  padding: 24px;
  box-shadow: 0 2px 8px rgba(0,0,0,0.08);
  border: 1px solid rgba(37, 118, 147, 0.1);
  transition: all 0.3s ease;
  position: relative;
  overflow: hidden;
  min-height: 280px;
  display: flex;
  flex-direction: column;
}

.service-card::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  height: 4px;
  background: linear-gradient(135deg, #257693, #89A8B2);
  transform: scaleX(0);
  transition: transform 0.3s ease;
}

.service-card:hover::before {
  transform: scaleX(1);
}

.service-card:hover {
  transform: translateY(-8px);
  box-shadow: 0 6px 20px rgba(0,0,0,0.15);
  border-color: #257693;
}

/* SERVICE CARD STATUS VARIANTS */
.service-card.active {
  border-left: 4px solid #28a745;
}

.service-card.paused {
  border-left: 4px solid #ffc107;
  opacity: 0.9;
}

.service-card.inactive {
  border-left: 4px solid #dc3545;
  opacity: 0.8;
}

/* SERVICE HEADER */
.service-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  margin-bottom: 16px;
  gap: 12px;
}

.service-category-seller {
  background: linear-gradient(135deg, rgba(37, 118, 147, 0.1), rgba(137, 168, 178, 0.1));
  color: #257693;
  padding: 12px 12px;
  margin-top: 12px;
  border-radius: 20px;
  font-size: 0.8rem;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  border: 1px solid rgba(37, 118, 147, 0.2);
}

.service-status {
  display: flex;
  align-items: center;
  gap: 4px;
  margin-top: 12px;
  font-size: 0.8rem;
  font-weight: 600;
  padding: 12px 12px;
  border-radius: 20px;
  text-transform: uppercase;
  letter-spacing: 0.3px;
}

.status-active {
  background: rgba(40, 167, 69, 0.1);
  color: #28a745;
  border: 1px solid rgba(40, 167, 69, 0.2);
}

.status-paused {
  background: rgba(255, 193, 7, 0.1);
  color: #856404;
  border: 1px solid rgba(255, 193, 7, 0.3);
}

.status-inactive {
  background: rgba(220, 53, 69, 0.1);
  color: #dc3545;
  border: 1px solid rgba(220, 53, 69, 0.2);
}

/* SERVICE CONTENT */
.service-content {
  flex: 1;
}

.services-grid .service-card h3.service-title-seller {
  font-size: 1.3rem;
  margin: 0 0 12px 0;
  color: #257693;
  font-weight: 700;
  line-height: 1.3;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}


.service-price-seller {
  font-size: 1.5rem;
  font-weight: 800;
  color: #1A4351;
  background: linear-gradient(135deg, #257693, #1A4351);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
}

.service-stats {
  display: flex;
  gap: 20px;
  margin-bottom: 16px;
}

.service-stat {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 0.9rem;
  color: #666;
}

.service-stat i {
  color: #257693;
  font-size: 0.8rem;
}

.service-stat span {
  font-weight: 500;
}

/* SERVICE ACTIONS */
.service-actions {
  display: flex;
  gap: 12px;
  margin-top: auto;
}

.btn-sm {
  padding: 8px 16px;
  font-size: 0.85rem;
}

.btn-outline {
  background: transparent;
  color: #257693;
  border: 1px solid #257693;
}

.btn-outline:hover {
  background: #257693;
  color: #ffffff;
  transform: translateY(-1px);
  box-shadow: 0 2px 8px rgba(37, 118, 147, 0.2);
}

/* EMPTY STATE */
.services-section p {
  text-align: center;
  font-size: 1.1rem;
  color: #666;
  margin: 60px 0;
  padding: 40px 20px;
  background: rgba(37, 118, 147, 0.05);
  border-radius: 16px;
  border: 1px dashed rgba(37, 118, 147, 0.2);
}

.services-section p a {
  color: #257693;
  font-weight: 600;
  text-decoration: none;
  border-bottom: 2px solid transparent;
  transition: border-color 0.3s ease;
}

.services-section p a:hover {
  border-bottom-color: #257693;
}

/* ANIMATIONS */
@media (prefers-reduced-motion: no-preference) {
  .service-card {
    opacity: 0;
    transform: translateY(20px);
    animation: fadeInUp 0.6s ease forwards;
  }
  
  .service-card:nth-child(2n) {
    animation-delay: 0.1s;
  }
  
  .service-card:nth-child(3n) {
    animation-delay: 0.2s;
  }
  
  .service-card:nth-child(4n) {
    animation-delay: 0.3s;
  }
}

@keyframes fadeInUp {
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

/* RESPONSIVE DESIGN */
@media (max-width: 768px) {
  .services-section {
    padding: 30px 15px;
  }
  
  .section-header {
    flex-direction: column;
    align-items: flex-start;
    gap: 16px;
  }
  
  .services-grid {
    grid-template-columns: 1fr;
    gap: 20px;
  }
  
  .service-header {
    flex-direction: column;
    align-items: flex-start;
  }
  
  .service-stats {
    flex-direction: column;
    gap: 8px;
  }
  
  .service-actions {
    flex-direction: column;
  }
}

@media (max-width: 480px) {
  .services-grid {
    grid-template-columns: 1fr;
  }
  
  .service-card {
    min-height: 240px;
    padding: 20px;
  }
  
  .section-header h2 {
    font-size: 1.6rem;
  }
  
  .service-title-seller {
    font-size: 1.1rem;
  }
  
  .service-price-seller {
    font-size: 1.3rem;
  }
}

/* LOADING ANIMATION */
@keyframes shimmer {
  0% { background-position: -200px 0; }
  100% { background-position: calc(200px + 100%) 0; }
}

.loading-shimmer {
  background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%);
  background-size: 200px 100%;
  animation: shimmer 1.5s infinite;
}
        .seller-order {
            border-left: 4px solid #4CAF50;
        }

        .seller-earning {
            color: #4CAF50;
            font-weight: 700;
        }

        .seller-earning.earned {
            color: #2E7D32;
        }

        .buyer-name {
            color: #666;
            font-size: 14px;
        }

        .earnings-section {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .earnings-summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin: 20px 0 30px 0;
        }

        .earnings-item {
            text-align: center;
            padding: 20px;
            border-radius: 8px;
            background: #f8f9fa;
        }

        .earnings-label {
            font-size: 12px;
            color: #666;
            text-transform: uppercase;
            margin-bottom: 8px;
        }

        .earnings-amount {
            font-size: 24px;
            font-weight: 700;
        }

        .earnings-amount.available { color: #4CAF50; }
        .earnings-amount.pending { color: #FF9800; }
        .earnings-amount.total { color: #2196F3; }

        .earnings-actions {
            display: flex;
            gap: 15px;
            justify-content: center;
        }

        @media (max-width: 768px) {
            .seller-stats {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .quick-stats {
                grid-template-columns: 1fr;
            }
            
            .services-grid {
                grid-template-columns: 1fr;
            }
            
            .earnings-summary {
                grid-template-columns: 1fr;
            }
        }
    </style>
</body>
</html>