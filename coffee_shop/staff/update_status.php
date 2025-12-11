<?php
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] != 'staff' && $_SESSION['role'] != 'admin')) {
    header("Location: ../index.php");
    exit();
}

if (!isset($_GET['id'])) {
    header("Location: dashboard.php");
    exit();
}

$order_id = $_GET['id'];
$host = "localhost";
$dbname = "coffee_shop";
$username = "root";
$password = "";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Get order details
$order_stmt = $pdo->prepare("SELECT o.*, u.username as customer_name FROM orders o 
                            JOIN users u ON o.customer_id = u.id 
                            WHERE o.id = ?");
$order_stmt->execute([$order_id]);
$order = $order_stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    header("Location: dashboard.php");
    exit();
}

// Get order items
$items_stmt = $pdo->prepare("SELECT oi.*, mi.name as item_name, mi.image_url 
                            FROM order_items oi 
                            JOIN menu_items mi ON oi.menu_item_id = mi.id 
                            WHERE oi.order_id = ?");
$items_stmt->execute([$order_id]);
$order_items = $items_stmt->fetchAll(PDO::FETCH_ASSOC);

// Update status
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['status'])) {
    $new_status = $_POST['status'];
    $update_stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
    $update_stmt->execute([$new_status, $order_id]);
    
    header("Location: dashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Order Status - BanilaKondensada</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --black: #000000;
            --white: #FFFFFF;
            --gray-50: #FAFAFA;
            --gray-100: #F5F5F5;
            --gray-200: #EEEEEE;
            --gray-300: #E0E0E0;
            --gray-400: #BDBDBD;
            --gray-500: #9E9E9E;
            --gray-600: #757575;
            --gray-700: #616161;
            --gray-800: #424242;
            --gray-900: #212121;
            --shadow: 0 8px 30px rgba(0,0,0,0.08);
            --shadow-lg: 0 15px 50px rgba(0,0,0,0.1);
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            --transition-slow: all 0.5s cubic-bezier(0.4, 0, 0.2, 1);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: var(--gray-50);
            color: var(--gray-900);
            line-height: 1.6;
        }

        .admin-container {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar - Modern Black */
        .sidebar {
            width: 280px;
            background: var(--black);
            color: var(--white);
            padding: 2rem 0;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            box-shadow: var(--shadow-lg);
            z-index: 1000;
            transition: var(--transition);
        }

        .logo {
            text-align: center;
            margin-bottom: 2rem;
            padding: 0 1.5rem;
            animation: fadeIn 0.8s ease-out;
        }

        .logo h1 {
            font-size: 1.5rem;
            font-weight: 800;
            color: var(--white);
            letter-spacing: 0.5px;
        }

        .logo small {
            color: var(--gray-400);
            font-size: 0.75rem;
            letter-spacing: 1px;
        }

        .nav-links {
            list-style: none;
        }

        .nav-links li {
            margin-bottom: 0.25rem;
            padding: 0 1rem;
        }

        .nav-links a {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem 1.25rem;
            text-decoration: none;
            color: var(--gray-300);
            font-weight: 500;
            transition: var(--transition);
            border-radius: 12px;
            position: relative;
            overflow: hidden;
        }

        .nav-links a:before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            height: 100%;
            width: 4px;
            background: var(--white);
            transform: scaleY(0);
            transition: var(--transition);
        }

        .nav-links a:hover, .nav-links a.active {
            background: rgba(255, 255, 255, 0.05);
            color: var(--white);
            transform: translateX(5px);
        }

        .nav-links a:hover:before, .nav-links a.active:before {
            transform: scaleY(1);
        }

        .nav-links a i {
            width: 20px;
            text-align: center;
            font-size: 1.1rem;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: 280px;
            padding: 2rem;
            animation: slideIn 0.6s ease-out;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2.5rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid var(--gray-200);
            animation: fadeIn 0.8s ease-out 0.2s both;
        }

        .header h1 {
            font-size: 2.25rem;
            font-weight: 800;
            color: var(--black);
            letter-spacing: -0.5px;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 1rem;
            background: var(--white);
            padding: 0.75rem 1.25rem;
            border-radius: 12px;
            box-shadow: var(--shadow);
            transition: var(--transition);
        }

        .user-info:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-lg);
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            background: var(--gray-800);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--white);
            font-weight: bold;
        }

        /* Content Layout */
        .content-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2.5rem;
            margin-top: 1rem;
        }

        .order-info, .status-form {
            background: var(--white);
            padding: 2.5rem;
            border-radius: 20px;
            box-shadow: var(--shadow);
            transition: var(--transition);
            border: 1px solid var(--gray-200);
            animation: fadeIn 0.8s ease-out;
        }

        .order-info:hover, .status-form:hover {
            box-shadow: var(--shadow-lg);
            transform: translateY(-5px);
        }

        .order-info h3, .status-form h3 {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            color: var(--black);
            padding-bottom: 0.75rem;
            border-bottom: 2px solid var(--gray-200);
        }

        /* Order Details */
        .order-detail {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 0;
            border-bottom: 1px solid var(--gray-200);
            transition: var(--transition);
        }

        .order-detail:hover {
            background: var(--gray-50);
            padding-left: 1rem;
            padding-right: 1rem;
            margin: 0 -1rem;
            border-radius: 8px;
        }

        .detail-label {
            color: var(--gray-600);
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .detail-value {
            color: var(--black);
            font-weight: 600;
        }

        /* Status Badge */
        .status-badge {
            padding: 0.5rem 1.25rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: var(--transition);
        }

        .status-badge:hover {
            transform: scale(1.05);
        }

        .status-pending { 
            background: var(--gray-100); 
            color: var(--gray-700);
            border: 1px solid var(--gray-300);
        }
        .status-confirmed { 
            background: var(--gray-200); 
            color: var(--gray-800);
            border: 1px solid var(--gray-400);
        }
        .status-preparing { 
            background: var(--gray-300); 
            color: var(--black);
            border: 1px solid var(--gray-500);
        }
        .status-ready { 
            background: var(--gray-400); 
            color: var(--black);
            border: 1px solid var(--gray-600);
        }
        .status-completed { 
            background: var(--gray-600); 
            color: var(--white);
            border: 1px solid var(--gray-700);
        }

        /* Order Items */
        .order-items {
            margin-top: 1.5rem;
        }

        .order-items h4 {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 1rem;
            color: var(--black);
        }

        .item-list {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .order-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem;
            background: var(--gray-50);
            border-radius: 12px;
            border: 1px solid var(--gray-200);
            transition: var(--transition);
        }

        .order-item:hover {
            background: var(--gray-100);
            transform: translateX(5px);
        }

        .item-image {
            width: 50px;
            height: 50px;
            border-radius: 8px;
            background: var(--gray-200);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--gray-500);
            font-size: 1.25rem;
        }

        .item-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 8px;
        }

        .item-info {
            flex: 1;
        }

        .item-name {
            font-weight: 600;
            color: var(--black);
            margin-bottom: 0.25rem;
        }

        .item-details {
            color: var(--gray-600);
            font-size: 0.9rem;
        }

        /* Form Styles */
        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.75rem;
            font-weight: 600;
            color: var(--gray-800);
            font-size: 1rem;
        }

        .form-group select {
            width: 100%;
            padding: 14px 16px;
            border: 1px solid var(--gray-300);
            border-radius: 12px;
            font-size: 1rem;
            transition: var(--transition);
            background: var(--white);
            color: var(--gray-900);
            cursor: pointer;
        }

        .form-group select:focus {
            outline: none;
            border-color: var(--gray-600);
            box-shadow: 0 0 0 3px rgba(0, 0, 0, 0.05);
        }

        .status-option {
            padding: 0.75rem 1rem;
            border-radius: 8px;
            margin-bottom: 0.5rem;
            cursor: pointer;
            transition: var(--transition);
            border: 1px solid transparent;
        }

        .status-option:hover {
            background: var(--gray-100);
        }

        .status-option.selected {
            background: var(--black);
            color: var(--white);
            border-color: var(--black);
        }

        /* Buttons */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 12px 24px;
            border: none;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            font-size: 0.95rem;
            gap: 0.5rem;
        }

        .btn-primary {
            background: var(--black);
            color: var(--white);
        }

        .btn-primary:hover {
            background: var(--gray-800);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .btn-secondary {
            background: var(--gray-200);
            color: var(--gray-800);
        }

        .btn-secondary:hover {
            background: var(--gray-300);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .form-actions {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
        }

        /* Animations */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes slideIn {
            from { transform: translateY(20px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }

        /* Status Timeline */
        .status-timeline {
            display: flex;
            justify-content: space-between;
            margin: 2rem 0;
            position: relative;
        }

        .status-timeline::before {
            content: '';
            position: absolute;
            top: 15px;
            left: 0;
            right: 0;
            height: 2px;
            background: var(--gray-300);
            z-index: 1;
        }

        .status-step {
            display: flex;
            flex-direction: column;
            align-items: center;
            z-index: 2;
            flex: 1;
        }

        .status-dot {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: var(--white);
            border: 3px solid var(--gray-300);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 0.5rem;
            transition: var(--transition);
        }

        .status-step.active .status-dot {
            background: var(--black);
            border-color: var(--black);
        }

        .status-step.completed .status-dot {
            background: var(--black);
            border-color: var(--black);
        }

        .status-step.completed .status-dot::after {
            content: '✓';
            color: var(--white);
            font-weight: bold;
            font-size: 0.8rem;
        }

        .status-label {
            font-size: 0.85rem;
            color: var(--gray-600);
            text-align: center;
            font-weight: 500;
        }

        .status-step.active .status-label {
            color: var(--black);
            font-weight: 600;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                position: relative;
                height: auto;
            }
            
            .main-content {
                margin-left: 0;
                padding: 1.5rem;
            }
            
            .content-grid {
                grid-template-columns: 1fr;
                gap: 1.5rem;
            }
            
            .order-info, .status-form {
                padding: 1.5rem;
            }
            
            .form-actions {
                flex-direction: column;
            }
            
            .form-actions .btn {
                width: 100%;
                justify-content: center;
            }
            
            .status-timeline {
                padding: 0 1rem;
            }
            
            .status-label {
                font-size: 0.75rem;
            }
        }

        /* Loading animation */
        .btn-loading {
            position: relative;
            color: transparent !important;
        }

        .btn-loading:after {
            content: "";
            position: absolute;
            width: 20px;
            height: 20px;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            margin: auto;
            border: 2px solid transparent;
            border-top-color: var(--white);
            border-radius: 50%;
            animation: button-loading-spinner 1s ease infinite;
        }

        @keyframes button-loading-spinner {
            from { transform: rotate(0turn); }
            to { transform: rotate(1turn); }
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="logo">
                <h1><i class="fas fa-mug-hot"></i> BanilaKondensada</h1>
                <small>STAFF PANEL</small>
            </div>
            <ul class="nav-links">
                <li><a href="dashboard.php">
                    <i class="fas fa-chart-line"></i> Dashboard
                </a></li>
                <li><a href="update_status.php?id=<?php echo $order_id; ?>" class="active">
                    <i class="fas fa-edit"></i> Update Status
                </a></li>
                <li><a href="../logout.php">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a></li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="header">
                <h1>Update Order Status</h1>
                <div class="user-info">
                    <span>Welcome, <?php echo $_SESSION['username']; ?> (<?php echo $_SESSION['role']; ?>)</span>
                    <div class="user-avatar">
                        <i class="fas fa-user"></i>
                    </div>
                </div>
            </div>

            <div class="content-grid">
                <!-- Order Information -->
                <div class="order-info">
                    <h3>Order Details</h3>
                    
                    <div class="order-detail">
                        <span class="detail-label">
                            <i class="fas fa-hashtag"></i> Order ID
                        </span>
                        <span class="detail-value">#<?php echo $order['id']; ?></span>
                    </div>
                    
                    <div class="order-detail">
                        <span class="detail-label">
                            <i class="fas fa-user"></i> Customer
                        </span>
                        <span class="detail-value"><?php echo htmlspecialchars($order['customer_name']); ?></span>
                    </div>
                    
                    <div class="order-detail">
                        <span class="detail-label">
                            <i class="fas fa-calendar"></i> Order Date
                        </span>
                        <span class="detail-value"><?php echo date('M j, Y g:i A', strtotime($order['order_date'])); ?></span>
                    </div>
                    
                    <div class="order-detail">
                        <span class="detail-label">
                            <i class="fas fa-receipt"></i> Total Amount
                        </span>
                        <span class="detail-value">₱<?php echo number_format($order['total_amount'], 2); ?></span>
                    </div>
                    
                    <div class="order-detail">
                        <span class="detail-label">
                            <i class="fas fa-info-circle"></i> Current Status
                        </span>
                        <span class="status-badge status-<?php echo $order['status']; ?>">
                            <i class="fas fa-<?php 
                                switch($order['status']) {
                                    case 'pending': echo 'clock'; break;
                                    case 'confirmed': echo 'check-circle'; break;
                                    case 'preparing': echo 'utensils'; break;
                                    case 'ready': echo 'mug-hot'; break;
                                    case 'completed': echo 'check-double'; break;
                                    default: echo 'circle';
                                }
                            ?>"></i>
                            <?php echo ucfirst($order['status']); ?>
                        </span>
                    </div>

                    <?php if (!empty($order['special_instructions'])): ?>
                        <div class="order-detail">
                            <span class="detail-label">
                                <i class="fas fa-sticky-note"></i> Special Instructions
                            </span>
                            <span class="detail-value"><?php echo htmlspecialchars($order['special_instructions']); ?></span>
                        </div>
                    <?php endif; ?>

                    <!-- Order Items -->
                    <div class="order-items">
                        <h4>Order Items</h4>
                        <div class="item-list">
                            <?php foreach ($order_items as $item): ?>
                                <div class="order-item">
                                    <div class="item-image">
                                        <?php if (!empty($item['image_url'])): ?>
                                            <img src="<?php echo $item['image_url']; ?>" alt="<?php echo htmlspecialchars($item['item_name']); ?>">
                                        <?php else: ?>
                                            <i class="fas fa-utensils"></i>
                                        <?php endif; ?>
                                    </div>
                                    <div class="item-info">
                                        <div class="item-name"><?php echo htmlspecialchars($item['item_name']); ?></div>
                                        <div class="item-details">
                                            Quantity: <?php echo $item['quantity']; ?> × ₱<?php echo number_format($item['unit_price'], 2); ?>
                                            <?php if (!empty($item['customization'])): ?>
                                                <br><em><?php echo htmlspecialchars($item['customization']); ?></em>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Status Update Form -->
                <div class="status-form">
                    <h3>Update Order Status</h3>

                    <!-- Status Timeline -->
                    <div class="status-timeline">
                        <div class="status-step <?php echo in_array($order['status'], ['pending', 'confirmed', 'preparing', 'ready', 'completed']) ? 'completed' : ''; ?>">
                            <div class="status-dot"></div>
                            <div class="status-label">Pending</div>
                        </div>
                        <div class="status-step <?php echo in_array($order['status'], ['confirmed', 'preparing', 'ready', 'completed']) ? 'completed' : ''; ?>">
                            <div class="status-dot"></div>
                            <div class="status-label">Confirmed</div>
                        </div>
                        <div class="status-step <?php echo in_array($order['status'], ['preparing', 'ready', 'completed']) ? 'completed' : ''; ?>">
                            <div class="status-dot"></div>
                            <div class="status-label">Preparing</div>
                        </div>
                        <div class="status-step <?php echo in_array($order['status'], ['ready', 'completed']) ? 'completed' : ''; ?>">
                            <div class="status-dot"></div>
                            <div class="status-label">Ready</div>
                        </div>
                        <div class="status-step <?php echo $order['status'] === 'completed' ? 'completed' : ''; ?>">
                            <div class="status-dot"></div>
                            <div class="status-label">Completed</div>
                        </div>
                    </div>

                    <form method="POST" id="status-form">
                        <div class="form-group">
                            <label for="status">
                                <i class="fas fa-sync-alt"></i> Select New Status
                            </label>
                            <select name="status" id="status" required onchange="updateSelectedOption(this)">
                                <option value="pending" <?php echo $order['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="confirmed" <?php echo $order['status'] == 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                <option value="preparing" <?php echo $order['status'] == 'preparing' ? 'selected' : ''; ?>>Preparing</option>
                                <option value="ready" <?php echo $order['status'] == 'ready' ? 'selected' : ''; ?>>Ready for Pickup</option>
                                <option value="completed" <?php echo $order['status'] == 'completed' ? 'selected' : ''; ?>>Completed</option>
                            </select>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Update Status
                            </button>
                            <a href="dashboard.php" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Back to Dashboard
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Add staggered animation to order details and items
        document.addEventListener('DOMContentLoaded', function() {
            const orderDetails = document.querySelectorAll('.order-detail');
            orderDetails.forEach((detail, index) => {
                detail.style.animationDelay = `${index * 0.1}s`;
                detail.style.animation = 'fadeIn 0.6s ease-out both';
            });

            const orderItems = document.querySelectorAll('.order-item');
            orderItems.forEach((item, index) => {
                item.style.animationDelay = `${index * 0.05}s`;
                item.style.animation = 'fadeIn 0.6s ease-out both';
            });

            // Initialize status timeline
            updateStatusTimeline();
        });

        function updateSelectedOption(select) {
            const options = select.options;
            for (let i = 0; i < options.length; i++) {
                options[i].classList.remove('selected');
            }
            select.options[select.selectedIndex].classList.add('selected');
        }

        function updateStatusTimeline() {
            const status = document.getElementById('status').value;
            const steps = document.querySelectorAll('.status-step');
            
            steps.forEach(step => step.classList.remove('active', 'completed'));
            
            const statusOrder = ['pending', 'confirmed', 'preparing', 'ready', 'completed'];
            const currentIndex = statusOrder.indexOf(status);
            
            steps.forEach((step, index) => {
                if (index <= currentIndex) {
                    step.classList.add('completed');
                }
                if (index === currentIndex) {
                    step.classList.add('active');
                }
            });
        }

        // Update timeline when status changes
        document.getElementById('status').addEventListener('change', updateStatusTimeline);

        // Form submission loading animation
        document.getElementById('status-form').addEventListener('submit', function() {
            const submitBtn = this.querySelector('button[type="submit"]');
            submitBtn.classList.add('btn-loading');
            submitBtn.disabled = true;
        });

        // Initialize selected option
        document.addEventListener('DOMContentLoaded', function() {
            updateSelectedOption(document.getElementById('status'));
        });
    </script>
</body>
</html>