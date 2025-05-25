<?php
session_start();
require_once '../config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$userId = $_SESSION['user_id'];

// Get specific order ID if provided
$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;

// Handle form submissions
$error_message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $action = $_POST['action'] ?? '';
        $order_id = (int)($_POST['order_id'] ?? 0);
        
        // Verify order belongs to this freelancer
        $verify_sql = "SELECT id FROM orders WHERE id = :order_id AND freelancer_id = :freelancer_id";
        $verify_stmt = $pdo->prepare($verify_sql);
        $verify_stmt->execute([':order_id' => $order_id, ':freelancer_id' => $userId]);
        
        if (!$verify_stmt->fetch()) {
            throw new Exception('Order not found or access denied.');
        }
        
        switch ($action) {
            case 'start_order':
                // Start the order (change status to in_progress)
                $update_sql = "UPDATE orders SET status = 'in_progress', updated_at = CURRENT_TIMESTAMP WHERE id = :order_id";
                $update_stmt = $pdo->prepare($update_sql);
                $update_stmt->execute([':order_id' => $order_id]);
                
                // Create notification for client
                $client_sql = "SELECT client_id FROM orders WHERE id = :order_id";
                $client_stmt = $pdo->prepare($client_sql);
                $client_stmt->execute([':order_id' => $order_id]);
                $client_id = $client_stmt->fetchColumn();
                
                $notification_sql = "
                INSERT INTO notifications (user_id, title, message, type, related_id, related_type, created_at)
                VALUES (:user_id, :title, :message, 'info', :related_id, 'order', CURRENT_TIMESTAMP)
                ";
                $notification_stmt = $pdo->prepare($notification_sql);
                $notification_stmt->execute([
                    ':user_id' => $client_id,
                    ':title' => 'Order Started',
                    ':message' => "Your order #$order_id has been started and is now in progress.",
                    ':related_id' => $order_id
                ]);
                
                $success_message = "Order started successfully!";
                break;
                
            case 'deliver_order':
                $delivery_message = trim($_POST['delivery_message'] ?? '');
                
                if (empty($delivery_message)) {
                    throw new Exception('Please provide a delivery message.');
                }
                
                // Handle file upload
                $uploaded_files = [];
                if (isset($_FILES['delivery_files']) && !empty($_FILES['delivery_files']['name'][0])) {
                    $upload_dir = '../uploads/deliveries/';
                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0755, true);
                    }
                    
                    for ($i = 0; $i < count($_FILES['delivery_files']['name']); $i++) {
                        if ($_FILES['delivery_files']['error'][$i] === UPLOAD_ERR_OK) {
                            $file_name = $_FILES['delivery_files']['name'][$i];
                            $file_tmp = $_FILES['delivery_files']['tmp_name'][$i];
                            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                            
                            // Allowed file types
                            $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx', 'txt', 'zip', 'rar', 'psd', 'ai', 'svg'];
                            
                            if (in_array($file_ext, $allowed_extensions)) {
                                $new_filename = $order_id . '_' . time() . '_' . $i . '.' . $file_ext;
                                $upload_path = $upload_dir . $new_filename;
                                
                                if (move_uploaded_file($file_tmp, $upload_path)) {
                                    $uploaded_files[] = 'uploads/deliveries/' . $new_filename;
                                }
                            }
                        }
                    }
                }
                
                // Update order with delivery
                $delivered_files_json = json_encode($uploaded_files);
                $update_sql = "
                UPDATE orders 
                SET status = 'completed', 
                    delivery_date = CURRENT_DATE,
                    delivered_files = :delivered_files,
                    updated_at = CURRENT_TIMESTAMP 
                WHERE id = :order_id
                ";
                $update_stmt = $pdo->prepare($update_sql);
                $update_stmt->execute([
                    ':order_id' => $order_id,
                    ':delivered_files' => $delivered_files_json
                ]);
                
                // Send delivery message to client
                $client_sql = "SELECT client_id FROM orders WHERE id = :order_id";
                $client_stmt = $pdo->prepare($client_sql);
                $client_stmt->execute([':order_id' => $order_id]);
                $client_id = $client_stmt->fetchColumn();
                
                $message_sql = "
                INSERT INTO messages (sender_id, receiver_id, content, created_at)
                VALUES (:sender_id, :receiver_id, :content, CURRENT_TIMESTAMP)
                ";
                $message_stmt = $pdo->prepare($message_sql);
                $message_stmt->execute([
                    ':sender_id' => $userId,
                    ':receiver_id' => $client_id,
                    ':content' => "Order #$order_id delivered!\n\n$delivery_message"
                ]);
                
                // Create notification for client
                $notification_sql = "
                INSERT INTO notifications (user_id, title, message, type, related_id, related_type, created_at)
                VALUES (:user_id, :title, :message, 'success', :related_id, 'order', CURRENT_TIMESTAMP)
                ";
                $notification_stmt = $pdo->prepare($notification_sql);
                $notification_stmt->execute([
                    ':user_id' => $client_id,
                    ':title' => 'Order Delivered',
                    ':message' => "Your order #$order_id has been completed and delivered!",
                    ':related_id' => $order_id
                ]);
                
                $success_message = "Order delivered successfully!";
                break;
                
            case 'send_message':
                $message_content = trim($_POST['message_content'] ?? '');
                
                if (empty($message_content)) {
                    throw new Exception('Please enter a message.');
                }
                
                // Get client ID for this order
                $client_sql = "SELECT client_id FROM orders WHERE id = :order_id";
                $client_stmt = $pdo->prepare($client_sql);
                $client_stmt->execute([':order_id' => $order_id]);
                $client_id = $client_stmt->fetchColumn();
                
                // Send message
                $message_sql = "
                INSERT INTO messages (sender_id, receiver_id, content, created_at)
                VALUES (:sender_id, :receiver_id, :content, CURRENT_TIMESTAMP)
                ";
                $message_stmt = $pdo->prepare($message_sql);
                $message_stmt->execute([
                    ':sender_id' => $userId,
                    ':receiver_id' => $client_id,
                    ':content' => $message_content
                ]);
                
                $success_message = "Message sent successfully!";
                break;
        }
        
    } catch (Exception $e) {
        $error_message = $e->getMessage();
    }
}

// Fetch orders based on view
$view = $_GET['view'] ?? 'all';
$where_clause = "WHERE o.freelancer_id = :freelancer_id";

switch ($view) {
    case 'pending':
        $where_clause .= " AND o.status = 'pending'";
        break;
    case 'active':
        $where_clause .= " AND o.status = 'in_progress'";
        break;
    case 'completed':
        $where_clause .= " AND o.status = 'completed'";
        break;
}

// If specific order ID is provided, fetch that order
if ($order_id > 0) {
    $where_clause .= " AND o.id = :order_id";
}

$sql = "
SELECT 
    o.id,
    o.amount,
    o.status,
     o.service_id,
    o.delivery_date,
    o.requirements,
    o.delivered_files,
    o.created_at,
    o.updated_at,
    s.title AS service_title,
    s.delivery_time,
    u.name AS client_name,
    u.email AS client_email
FROM orders o
JOIN services s ON s.id = o.service_id
JOIN users u ON u.id = o.client_id
$where_clause
ORDER BY o.created_at DESC
";

$stmt = $pdo->prepare($sql);
$params = [':freelancer_id' => $userId];
if ($order_id > 0) {
    $params[':order_id'] = $order_id;
}
$stmt->execute($params);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get order statistics
$stats_sql = "
SELECT 
    COUNT(*) as total_orders,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_orders,
    SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as active_orders,
    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_orders,
    SUM(CASE WHEN status = 'completed' THEN amount ELSE 0 END) as total_earnings
FROM orders 
WHERE freelancer_id = :freelancer_id
";
$stats_stmt = $pdo->prepare($stats_sql);
$stats_stmt->execute([':freelancer_id' => $userId]);
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Orders - Freelance Marketplace</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<?php include '../includes/nav.php'; ?>
<main class="main-container page-content freelancer-orders">

    <div class="container">
        <!-- Page Header -->
        <div class="page-header">
            <h1><i class="fas fa-tasks"></i> Order Management</h1>
            <p>Manage your orders, communicate with clients, and deliver your work</p>
        </div>

        <!-- Messages -->
        <?php if (!empty($error_message)): ?>
        <div class="message error">
            <i class="fas fa-exclamation-triangle"></i>
            <?php echo htmlspecialchars($error_message); ?>
        </div>
        <?php endif; ?>

        <?php if (!empty($success_message)): ?>
        <div class="message success">
            <i class="fas fa-check-circle"></i>
            <?php echo htmlspecialchars($success_message); ?>
        </div>
        <?php endif; ?>

        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card total">
                <i class="fas fa-clipboard-list"></i>
                <div class="number"><?php echo $stats['total_orders']; ?></div>
                <div class="label">Total Orders</div>
            </div>
            <div class="stat-card pending">
                <i class="fas fa-clock"></i>
                <div class="number"><?php echo $stats['pending_orders']; ?></div>
                <div class="label">Pending</div>
            </div>
            <div class="stat-card active">
                <i class="fas fa-play-circle"></i>
                <div class="number"><?php echo $stats['active_orders']; ?></div>
                <div class="label">Active</div>
            </div>
            <div class="stat-card completed">
                <i class="fas fa-check-circle"></i>
                <div class="number"><?php echo $stats['completed_orders']; ?></div>
                <div class="label">Completed</div>
            </div>
            <div class="stat-card earnings">
                <i class="fas fa-euro-sign"></i>
                <div class="number">€<?php echo number_format($stats['total_earnings'], 2); ?></div>
                <div class="label">Total Earnings</div>
            </div>
        </div>

        <!-- Filter Tabs -->
        <div class="filter-tabs">
            <a href="?view=all" class="filter-tab <?php echo $view === 'all' ? 'active' : ''; ?>">
                <i class="fas fa-list"></i> All Orders
            </a>
            <a href="?view=pending" class="filter-tab <?php echo $view === 'pending' ? 'active' : ''; ?>">
                <i class="fas fa-clock"></i> Pending
            </a>
            <a href="?view=active" class="filter-tab <?php echo $view === 'active' ? 'active' : ''; ?>">
                <i class="fas fa-play-circle"></i> Active
            </a>
            <a href="?view=completed" class="filter-tab <?php echo $view === 'completed' ? 'active' : ''; ?>">
                <i class="fas fa-check-circle"></i> Completed
            </a>
        </div>

        <!-- Orders Grid -->
        <div class="orders-grid">
            <?php if (empty($orders)): ?>
            <div class="empty-state">
                <i class="fas fa-inbox"></i>
                <h3>No orders found</h3>
                <p>You don't have any orders in this category yet.</p>
            </div>
            <?php else: ?>
                <?php foreach ($orders as $order): ?>
                <div class="order-card">
                    <div class="order-header">
                        <div class="order-info">
                            <h3><?php echo htmlspecialchars($order['service_title']); ?></h3>
                            <div class="order-meta">
                                <div class="meta-item">
                                    <i class="fas fa-hashtag"></i>
                                    Order #<?php echo $order['id']; ?>
                                </div>
                                <div class="meta-item">
                                    <i class="fas fa-user"></i>
                                    <?php echo htmlspecialchars($order['client_name']); ?>
                                </div>
                                <div class="meta-item">
                                    <i class="fas fa-calendar"></i>
                                    <?php echo date('M j, Y', strtotime($order['created_at'])); ?>
                                </div>
                                <?php if ($order['delivery_date']): ?>
                                <div class="meta-item">
                                    <i class="fas fa-truck"></i>
                                    Delivered: <?php echo date('M j, Y', strtotime($order['delivery_date'])); ?>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div style="text-align: right;">
                            <div class="order-status status-<?php echo $order['status']; ?>">
                                <?php echo ucfirst(str_replace('_', ' ', $order['status'])); ?>
                            </div>
                            <div class="order-amount">€<?php echo number_format($order['amount'], 2); ?></div>
                        </div>
                    </div>

                    <div class="order-content">
                        <?php if ($order['requirements']): ?>
                        <div class="requirements">
                            <h4><i class="fas fa-clipboard-list"></i> Client Requirements</h4>
                            <p><?php echo nl2br(htmlspecialchars($order['requirements'])); ?></p>
                        </div>
                        <?php endif; ?>

                        <?php if ($order['delivered_files']): ?>
                        <div class="requirements">
                            <h4><i class="fas fa-download"></i> Delivered Files</h4>
                            <?php 
                            $files = json_decode($order['delivered_files'], true);
                            if ($files):
                            ?>
                            <ul>
                                <?php foreach ($files as $file): ?>
                                <li><a href="../<?php echo htmlspecialchars($file); ?>" target="_blank"><?php echo basename($file); ?></a></li>
                                <?php endforeach; ?>
                            </ul>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                    </div>

                    <div class="order-actions">
                        <?php if ($order['status'] === 'pending'): ?>
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="action" value="start_order">
                            <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-play"></i> Start Order
                            </button>
                        </form>
                        <?php endif; ?>

                        <?php if ($order['status'] === 'in_progress'): ?>
                        <button class="btn btn-success" onclick="openDeliveryModal(<?php echo $order['id']; ?>)">
                            <i class="fas fa-upload"></i> Deliver Order
                        </button>
                        <?php endif; ?>

                        <a href="../services/chat.php?conversation_id=<?= $order['id'] ?>&service_id=<?= $order['service_id'] ?>" class="btn btn-info">
    <i class="fas fa-envelope"></i> Message Client
</a>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Delivery Modal -->
    <div id="deliveryModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-upload"></i> Deliver Order</h2>
                <span class="close" onclick="closeModal('deliveryModal')">&times;</span>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="deliver_order">
                <input type="hidden" name="order_id" id="delivery-order-id">
                
                <div class="form-group">
                    <label for="delivery-message">Delivery Message</label>
                    <textarea name="delivery_message" id="delivery-message" placeholder="Describe what you've delivered and any important notes for the client..." required></textarea>
                </div>
                
                <div class="form-group">
                    <label for="delivery-files">Upload Files (Optional)</label>
                    <input type="file" name="delivery_files[]" id="delivery-files" multiple>
                    <div class="file-upload-hint">
                        Supported formats: JPG, PNG, PDF, DOC, TXT, ZIP, PSD, AI, SVG (Max 10MB each)
                    </div>
                </div>
                
                <div class="order-actions">
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-check"></i> Complete Delivery
                    </button>
                    <button type="button" class="btn" onclick="closeModal('deliveryModal')">Cancel</button>
                </div>
                </form>
        </div>
    </div>

    <!-- Message Modal -->
    <div id="messageModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-envelope"></i> Send Message</h2>
                <span class="close" onclick="closeModal('messageModal')">&times;</span>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="send_message">
                <input type="hidden" name="order_id" id="message-order-id">
                
                <p><strong>To:</strong> <span id="client-name"></span></p>
                
                <div class="form-group">
                    <label for="message-content">Message</label>
                    <textarea name="message_content" id="message-content" placeholder="Type your message here..." required></textarea>
                </div>
                
                <div class="order-actions">
                    <button type="submit" class="btn btn-info">
                        <i class="fas fa-paper-plane"></i> Send Message
                    </button>
                    <button type="button" class="btn" onclick="closeModal('messageModal')">Cancel</button>
                </div>
            </form>
        </div>
    </div>
</main>
<?php include '../includes/footer.php'; ?>


    <script>
        function openDeliveryModal(orderId) {
            document.getElementById('delivery-order-id').value = orderId;
            document.getElementById('deliveryModal').style.display = 'block';
        }

        function openMessageModal(orderId, clientName) {
            document.getElementById('message-order-id').value = orderId;
            document.getElementById('client-name').textContent = clientName;
            document.getElementById('messageModal').style.display = 'block';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const deliveryModal = document.getElementById('deliveryModal');
            const messageModal = document.getElementById('messageModal');
            
            if (event.target === deliveryModal) {
                deliveryModal.style.display = 'none';
            }
            if (event.target === messageModal) {
                messageModal.style.display = 'none';
            }
        }

        // Auto-hide messages after 5 seconds
        setTimeout(function() {
            const messages = document.querySelectorAll('.message');
            messages.forEach(function(message) {
                message.style.opacity = '0';
                message.style.transition = 'opacity 0.5s ease';
                setTimeout(function() {
                    message.style.display = 'none';
                }, 500);
            });
        }, 5000);
        
        // File upload validation
        document.getElementById('delivery-files').addEventListener('change', function() {
            const files = this.files;
            const maxSize = 10 * 1024 * 1024; // 10MB
            const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'application/pdf', 
                                'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                                'text/plain', 'application/zip', 'application/x-rar-compressed',
                                'image/vnd.adobe.photoshop', 'application/postscript', 'image/svg+xml'];
            
            for (let i = 0; i < files.length; i++) {
                if (files[i].size > maxSize) {
                    alert('File "' + files[i].name + '" is too large. Maximum size is 10MB.');
                    this.value = '';
                    return;
                }
                
                if (!allowedTypes.includes(files[i].type)) {
                    alert('File "' + files[i].name + '" is not an allowed file type.');
                    this.value = '';
                    return;
                }
            }
        });
    </script>
</body>
</html>