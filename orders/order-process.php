<?php
session_start();
require_once '../config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$userId = $_SESSION['user_id'];

// Get service_id from URL - required parameter
$service_id = 0;
if (isset($_GET['service_id'])) {
    $service_id = (int)$_GET['service_id'];
} elseif (isset($_GET['id'])) {
    $service_id = (int)$_GET['id'];
}elseif (isset($_GET['serviceId'])) {
    $service_id = (int)$_GET['serviceId'];
}


// Fetch the specific service
$sql = "
SELECT 
    s.id,
    s.title,
    s.description,
    s.price,
    s.delivery_time,
    s.freelancer_id,
    u.name AS freelancer_name,
    c.name AS category_name
FROM services s
JOIN users u ON u.id = s.freelancer_id
JOIN categories c ON c.id = s.category_id
WHERE s.id = :service_id AND s.status = 'active'
";

$stmt = $pdo->prepare($sql);
$stmt->execute([':service_id' => $service_id]);
$service = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$service) {
    header('Location: services.php');
    exit;
}

// Handle form submission
$error_message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $order_type = $_POST['order_type'] ?? 'service';
        $payment_method = $_POST['payment_method'] ?? 'card';
        $requirements = trim($_POST['requirements'] ?? '');
        
        if ($order_type === 'service') {
            // Regular service order
            if (empty($requirements)) {
                throw new Exception('Please provide your special requirements.');
            }
            
            // Create order
            $order_sql = "
            INSERT INTO orders (client_id, service_id, freelancer_id, amount, requirements, status, created_at, updated_at)
            VALUES (:client_id, :service_id, :freelancer_id, :amount, :requirements, 'pending', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
            ";
            $order_stmt = $pdo->prepare($order_sql);
            $order_stmt->execute([
                ':client_id' => $userId,
                ':service_id' => $service_id,
                ':freelancer_id' => $service['freelancer_id'],
                ':amount' => $service['price'],
                ':requirements' => $requirements
            ]);
            
            $order_id = $pdo->lastInsertId();
            
            // Create notification for freelancer
            $notification_sql = "
            INSERT INTO notifications (user_id, title, message, type, related_id, related_type, created_at)
            VALUES (:user_id, :title, :message, 'info', :related_id, 'order', CURRENT_TIMESTAMP)
            ";
            $notification_stmt = $pdo->prepare($notification_sql);
            $notification_stmt->execute([
                ':user_id' => $service['freelancer_id'],
                ':title' => 'New Order Received',
                ':message' => "You have received a new order for: {$service['title']}",
                ':related_id' => $order_id
            ]);
            
            $success_message = "Order placed successfully! Order ID: #$order_id";
            
        } else {
            // Custom request
            $custom_requirements = trim($_POST['custom_requirements'] ?? '');
            
            if (empty($custom_requirements)) {
                throw new Exception('Please provide detailed requirements for your custom request.');
            }
            
            // Create custom request
            $request_sql = "
            INSERT INTO custom_requests (client_id, freelancer_id, title, description, budget, status, created_at)
            VALUES (:client_id, :freelancer_id, :title, :description, :budget, 'pending', CURRENT_TIMESTAMP)
            ";
            $request_stmt = $pdo->prepare($request_sql);
            $request_stmt->execute([
                ':client_id' => $userId,
                ':freelancer_id' => $service['freelancer_id'],
                ':title' => 'Custom Request for ' . $service['freelancer_name'],
                ':description' => $custom_requirements,
                ':budget' => 0 // To be discussed
            ]);
            
            $request_id = $pdo->lastInsertId();
            
            // Create notification for freelancer
            $notification_sql = "
            INSERT INTO notifications (user_id, title, message, type, related_id, related_type, created_at)
            VALUES (:user_id, :title, :message, 'info', :related_id, 'custom_request', CURRENT_TIMESTAMP)
            ";
            $notification_stmt = $pdo->prepare($notification_sql);
            $notification_stmt->execute([
                ':user_id' => $service['freelancer_id'],
                ':title' => 'New Custom Request',
                ':message' => "You have received a custom request from a client.",
                ':related_id' => $request_id
            ]);
            
            $success_message = "Custom request submitted successfully! Request ID: #$request_id";
        }
        
    } catch (Exception $e) {
        $error_message = $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order: <?php echo htmlspecialchars($service['title']); ?> - Freelance Marketplace</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        /* Import Google Fonts */
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');


        /* Order Process Container */
        .order-process {
            max-width: 1200px;
            margin: 4rem auto;
            padding: 0 2rem;
            display: grid;
            grid-template-columns: 1fr 400px;
            gap: 3rem;
            align-items: start;
        }

        /* Page Title */
        .order-title {
            grid-column: 1 / -1;
            text-align: center;
            margin-bottom: 2rem;
        }

        .order-title h1 {
            font-size: 2.5rem;
            font-weight: 700;
            color: #257693;
            margin-bottom: 0.5rem;
            position: relative;
        }

        .order-title h1::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 4px;
            background: linear-gradient(90deg, #257693, #89A8B2);
            border-radius: 2px;
        }

        /* Main Order Form */
        .order-form-container {
            background: white;
            border-radius: 20px;
            padding: 2.5rem;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            backdrop-filter: blur(10px);
        }

        .order-form-container h2 {
            font-size: 1.8rem;
            font-weight: 600;
            color: #257693;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 0.8rem;
        }

        /* Form Groups */
        .form-group {
            margin-bottom: 2rem;
        }

        .form-group label {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 0.8rem;
            font-size: 1.1rem;
        }

        .form-group label i {
            color: #257693;
            font-size: 1.2rem;
        }

        .form-group textarea {
            width: 100%;
            padding: 1rem 1.2rem;
            border: 2px solid #e1e8ed;
            border-radius: 12px;
            font-size: 1rem;
            font-family: inherit;
            transition: all 0.3s ease;
            background: #fafbfc;
            min-height: 120px;
            resize: vertical;
        }

        .form-group textarea:focus {
            outline: none;
            border-color: #257693;
            background: white;
            box-shadow: 0 0 0 3px rgba(37, 118, 147, 0.1);
            transform: translateY(-2px);
        }

        /* Order Type Selection */
        .order-type-selection {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .order-type-card {
            padding: 1.5rem;
            border: 2px solid #e1e8ed;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-align: center;
            background: #fafbfc;
        }

        .order-type-card:hover {
            border-color: #257693;
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(37, 118, 147, 0.15);
        }

        .order-type-card.selected {
            border-color: #257693;
            background: linear-gradient(135deg, #257693, #1A4351);
            color: white;
        }

        .order-type-card i {
            font-size: 2rem;
            margin-bottom: 1rem;
            display: block;
        }

        .order-type-card h3 {
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .order-type-card p {
            font-size: 0.9rem;
            opacity: 0.8;
        }

        /* Order Summary Sidebar */
        .order-summary {
            position: sticky;
            top: 2rem;
            background: white;
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            height: fit-content;
        }

        .order-summary h3 {
            font-size: 1.5rem;
            font-weight: 600;
            color: #257693;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        /* Service Info Card */
        .service-info {
            padding: 1.5rem;
            border: 2px solid #e1e8ed;
            border-radius: 12px;
            margin-bottom: 2rem;
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
        }

        .service-info h4 {
            font-size: 1.2rem;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 1rem;
        }

        .freelancer-details {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1rem;
            background: white;
            border-radius: 8px;
        }


        .freelancer-info-order h4 {
            font-size: 1.5rem;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 0.2rem;
        }

        .freelancer-details h5 {
            font-size: 1.1rem;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 0.2rem;
        }

        .freelancer-details p {
            color: #6c757d;
            font-size: 0.9rem;
        }

        .service-detail {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.8rem;
            padding: 0.5rem 0;
            border-bottom: 1px solid #dee2e6;
        }

        .service-detail:last-child {
            border-bottom: none;
            margin-bottom: 0;
        }

        .service-detail .label {
            font-weight: 500;
            color: #6c757d;
        }

        .service-detail .value {
            font-weight: 600;
            color: #2c3e50;
        }

        .price-value {
            color: #257693 !important;
            font-size: 1.1rem;
        }

        /* Payment Section */
        .payment-section {
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 2px solid #e1e8ed;
        }

        .payment-methods {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .payment-method {
            padding: 1rem;
            border: 2px solid #e1e8ed;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-align: center;
            background: #fafbfc;
        }

        .payment-method:hover {
            border-color: #257693;
            transform: translateY(-2px);
        }

        .payment-method.selected {
            border-color: #257693;
            background: linear-gradient(135deg, #257693, #1A4351);
            color: white;
        }

        .payment-method i {
            font-size: 1.5rem;
            margin-bottom: 0.5rem;
            display: block;
        }

        /* Total Price */
        .total-price {
            background: linear-gradient(135deg, #257693, #1A4351);
            color: white;
            padding: 1.5rem;
            border-radius: 12px;
            text-align: center;
            margin-bottom: 2rem;
        }

        .total-price .label {
            font-size: 1rem;
            opacity: 0.9;
            margin-bottom: 0.5rem;
        }

        .total-price .amount {
            font-size: 2rem;
            font-weight: 700;
        }

        /* Custom Request Notice */
        .custom-notice {
            background: linear-gradient(135deg, #17a2b8, #138496);
            color: white;
            padding: 1rem;
            border-radius: 12px;
            text-align: center;
            margin-bottom: 2rem;
            font-size: 0.9rem;
        }

        /* Submit Button */
        .submit-order-btn {
            width: 100%;
            padding: 1rem;
            font-size: 1.1rem;
            font-weight: 600;
            color: white;
            background: linear-gradient(135deg, #28a745, #20c997);
            border: none;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        .submit-order-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(40, 167, 69, 0.3);
        }

        .submit-order-btn:disabled {
            background: #6c757d;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        /* Error Messages */
        .form-error {
            background: linear-gradient(135deg, #dc3545, #c82333);
            color: white;
            padding: 1rem;
            border-radius: 12px;
            margin-bottom: 2rem;
        }

        /* Success Message */
        .success-message {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
            padding: 2rem;
            border-radius: 12px;
            text-align: center;
            margin-bottom: 2rem;
        }

        .success-message i {
            font-size: 3rem;
            margin-bottom: 1rem;
            display: block;
        }

        /* Responsive Design */
        @media (max-width: 1024px) {
            .order-process {
                grid-template-columns: 1fr;
                gap: 2rem;
            }

            .order-summary {
                position: static;
            }
        }

        @media (max-width: 768px) {
            .order-process {
                padding: 0 1rem;
                margin: 2rem auto;
            }

            .order-form-container,
            .order-summary {
                padding: 1.5rem;
            }

            .order-type-selection,
            .payment-methods {
                grid-template-columns: 1fr;
            }

            .order-title h1 {
                font-size: 2rem;
            }
        }
    </style>
</head>
<body>
<?php include '../includes/nav.php'; ?>
    <div class="order-process">
        <!-- Page Title -->
        <div class="order-title">
            <h1><i class="fas fa-shopping-cart"></i> Complete Your Order</h1>
        </div>

        <!-- Main Order Form -->
        <div class="order-form-container">
            <h2><i class="fas fa-file-invoice"></i> Order Details</h2>

            <!-- Error Message -->
            <?php if (!empty($error_message)): ?>
            <div class="form-error">
                <i class="fas fa-exclamation-triangle"></i>
                <?php echo htmlspecialchars($error_message); ?>
            </div>
            <?php endif; ?>

            <!-- Success Message -->
            <?php if (!empty($success_message)): ?>
            <div class="success-message">
                <i class="fas fa-check-circle"></i>
                <h3>Success!</h3>
                <p><?php echo htmlspecialchars($success_message); ?></p>
            </div>
            <?php endif; ?>

            <form id="order-form" method="POST">
                <!-- Order Type Selection -->
                <div class="form-group">
                    <label><i class="fas fa-list"></i> Order Type</label>
                    <div class="order-type-selection">
                        <div class="order-type-card selected" data-type="service">
                            <i class="fas fa-box"></i>
                            <h3>Order This Service</h3>
                            <p>Order the service as displayed with your requirements</p>
                        </div>
                        <div class="order-type-card" data-type="custom">
                            <i class="fas fa-magic"></i>
                            <h3>Custom Request</h3>
                            <p>Request something custom from this freelancer</p>
                        </div>
                    </div>
                    <input type="hidden" name="order_type" id="order-type-input" value="service">
                </div>
                                <!-- Freelancer Info -->
                <div class="freelancer-info-order">

                <h4><?php echo htmlspecialchars($service['title']); ?></h4>

                <div class="freelancer-details">
                    <h5><?php echo htmlspecialchars($service['freelancer_name']); ?></h5>
                    <p><?php echo htmlspecialchars($service['category_name']); ?></p>
                </div>
                </div>


                <!-- Requirements Field -->
                <div class="form-group" id="service-requirements">
                    <label for="requirements"><i class="fas fa-clipboard-list"></i> Special Requirements</label>
                    <textarea id="requirements" name="requirements" placeholder="Describe your specific requirements, preferences, deadlines, or any additional details for this order..." required></textarea>
                </div>
                    
                

                <!-- Custom Requirements Field -->
                <div class="form-group" id="custom-requirements" style="display: none;">
                    <label for="custom-requirements-text"><i class="fas fa-magic"></i> Custom Request Details</label>
                    <textarea id="custom-requirements-text" name="custom_requirements" placeholder="Describe in detail what you would like this freelancer to create for you. Include your budget expectations and timeline..."></textarea>
                </div>

                <!-- Payment Method -->
                <input type="hidden" name="payment_method" id="payment-method-input" value="card">
            </form>
        </div>

        <!-- Order Summary Sidebar -->
        <div class="order-summary">
            <h3><i class="fas fa-receipt"></i> Payment Options</h3>
            <div class="service-detail">
                    <span class="label">Delivery Time:</span>
                    <span class="value"><?php echo $service['delivery_time']; ?> days</span>
                </div>
                <div class="service-detail" id="price-detail">
                    <span class="label">Price:</span>
                    <span class="value price-value">€<?php echo number_format($service['price'], 2); ?></span>
                </div>


            <!-- Custom Request Notice -->
            <div class="custom-notice" id="custom-notice" style="display: none;">
                <i class="fas fa-info-circle"></i>
                <p>For custom requests, pricing will be discussed and agreed upon with the freelancer.</p>
            </div>

            <!-- Payment Section -->
            <div class="payment-section">
                <h4><i class="fas fa-credit-card"></i> Payment Method</h4>
                <div class="payment-methods">
                    <div class="payment-method selected" data-method="card">
                        <i class="fas fa-credit-card"></i>
                        <span>Credit Card</span>
                    </div>
                    <div class="payment-method" data-method="paypal">
                        <i class="fab fa-paypal"></i>
                        <span>PayPal</span>
                    </div>
                </div>

                <!-- Total Price -->
                <div class="total-price" id="total-price-section">
                    <div class="label">Total Amount</div>
                    <div class="amount">€<?php echo number_format($service['price'], 2); ?></div>
                </div>

                <!-- Submit Button -->
                <button type="submit" class="submit-order-btn" form="order-form">
                    <i class="fas fa-lock"></i>
                    <span id="submit-btn-text">Place Order</span>
                </button>
            </div>
        </div>
    </div>
    <?php include '../includes/footer.php'; ?>

    <script>
        // Global variables
        let orderType = 'service';
        let paymentMethod = 'card';

        // Initialize page
        document.addEventListener('DOMContentLoaded', function() {
            setupEventListeners();
        });

        // Setup event listeners
        function setupEventListeners() {
            // Order type selection
            document.querySelectorAll('.order-type-card').forEach(card => {
                card.addEventListener('click', function() {
                    document.querySelectorAll('.order-type-card').forEach(c => c.classList.remove('selected'));
                    this.classList.add('selected');
                    orderType = this.dataset.type;
                    document.getElementById('order-type-input').value = orderType;
                    toggleOrderType();
                });
            });

            // Payment method selection
            document.querySelectorAll('.payment-method').forEach(method => {
                method.addEventListener('click', function() {
                    document.querySelectorAll('.payment-method').forEach(m => m.classList.remove('selected'));
                    this.classList.add('selected');
                    paymentMethod = this.dataset.method;
                    document.getElementById('payment-method-input').value = paymentMethod;
                });
            });
        }

        // Toggle between service order and custom request
        function toggleOrderType() {
            const serviceRequirements = document.getElementById('service-requirements');
            const customRequirements = document.getElementById('custom-requirements');
            const priceDetail = document.getElementById('price-detail');
            const customNotice = document.getElementById('custom-notice');
            const totalPriceSection = document.getElementById('total-price-section');
            const submitBtnText = document.getElementById('submit-btn-text');
            const requirementsField = document.getElementById('requirements');
            const customRequirementsField = document.getElementById('custom-requirements-text');
            
            if (orderType === 'custom') {
                // Show custom request fields
                serviceRequirements.style.display = 'none';
                customRequirements.style.display = 'block';
                priceDetail.style.display = 'none';
                customNotice.style.display = 'block';
                totalPriceSection.style.display = 'none';
                submitBtnText.textContent = 'Send Custom Request';
                
                // Update required fields
                requirementsField.removeAttribute('required');
                customRequirementsField.setAttribute('required', 'required');
            } else {
                // Show service order fields
                serviceRequirements.style.display = 'block';
                customRequirements.style.display = 'none';
                priceDetail.style.display = 'flex';
                customNotice.style.display = 'none';
                totalPriceSection.style.display = 'block';
                submitBtnText.textContent = 'Place Order';
                
                // Update required fields
                requirementsField.setAttribute('required', 'required');
                customRequirementsField.removeAttribute('required');
            }
        }

        // Form validation
        document.getElementById('order-form').addEventListener('submit', function(e) {
            if (orderType === 'service') {
                const requirements = document.getElementById('requirements').value.trim();
                if (!requirements) {
                    e.preventDefault();
                    alert('Please provide your special requirements for this service.');
                    return false;
                }
            } else {
                const customRequirements = document.getElementById('custom-requirements-text').value.trim();
                if (!customRequirements) {
                    e.preventDefault();
                    alert('Please provide detailed requirements for your custom request.');
                    return false;
                }
            }
        });
    </script>
</body>
</html>