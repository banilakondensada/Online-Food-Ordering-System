<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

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

// Get user's orders with order items
$customer_id = $_SESSION['user_id'];
$orders = $pdo->prepare("
    SELECT o.*, 
           COUNT(oi.id) as item_count,
           GROUP_CONCAT(DISTINCT mi.name SEPARATOR ', ') as item_names
    FROM orders o 
    LEFT JOIN order_items oi ON o.id = oi.order_id
    LEFT JOIN menu_items mi ON oi.menu_item_id = mi.id
    WHERE o.customer_id = ? 
    GROUP BY o.id 
    ORDER BY o.order_date DESC
");
$orders->execute([$customer_id]);
$orders = $orders->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders - BanilaKondensada</title>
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

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        /* Header */
        header {
            background: var(--white);
            box-shadow: var(--shadow);
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 1000;
        }

        .navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 2rem;
        }

        .logo {
            font-size: 1.8rem;
            font-weight: bold;
            color: var(--black);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .logo i {
            color: var(--black);
        }

        .nav-links {
            display: flex;
            list-style: none;
            gap: 2rem;
        }

        .nav-links a {
            text-decoration: none;
            color: var(--gray-700);
            font-weight: 500;
            transition: var(--transition);
            padding: 0.5rem 1rem;
            border-radius: 8px;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .nav-links a:hover {
            color: var(--black);
            background: var(--gray-100);
        }

        .nav-links a.active {
            color: var(--black);
            background: var(--gray-100);
        }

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

        footer {
            background: var(--black);
            color: var(--white);
            padding: 2rem;
            text-align: center;
            margin-top: 4rem;
        }

        main {
            margin-top: 100px;
            min-height: calc(100vh - 200px);
            padding: 2rem 0;
            animation: slideIn 0.6s ease-out;
        }

        /* Orders Container */
        .orders-container {
            background: var(--white);
            border-radius: 20px;
            padding: 2.5rem;
            box-shadow: var(--shadow);
            transition: var(--transition);
            border: 1px solid var(--gray-200);
            animation: fadeIn 0.8s ease-out;
        }

        .orders-container:hover {
            box-shadow: var(--shadow-lg);
            transform: translateY(-5px);
        }

        .orders-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1.5rem;
            border-bottom: 2px solid var(--gray-200);
        }

        .orders-header h1 {
            font-size: 2rem;
            font-weight: 800;
            color: var(--black);
        }

        .orders-stats {
            display: flex;
            gap: 1.5rem;
        }

        .stat-item {
            text-align: center;
            padding: 1rem 1.5rem;
            background: var(--gray-50);
            border-radius: 12px;
            border: 1px solid var(--gray-200);
            transition: var(--transition);
        }

        .stat-item:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow);
        }

        .stat-number {
            font-size: 1.5rem;
            font-weight: 800;
            color: var(--black);
            margin-bottom: 0.25rem;
        }

        .stat-label {
            font-size: 0.85rem;
            color: var(--gray-600);
            font-weight: 500;
        }

        /* Order Cards */
        .order-card {
            border: 1px solid var(--gray-200);
            border-radius: 16px;
            padding: 2rem;
            margin-bottom: 1.5rem;
            transition: var(--transition);
            background: var(--white);
            position: relative;
            overflow: hidden;
            animation: fadeIn 0.8s ease-out;
        }

        .order-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
            border-color: var(--gray-300);
        }

        .order-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: var(--black);
            transform: scaleY(0);
            transition: var(--transition);
        }

        .order-card:hover::before {
            transform: scaleY(1);
        }

        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1.5rem;
        }

        .order-info h3 {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--black);
            margin-bottom: 0.5rem;
        }

        .order-date {
            color: var(--gray-600);
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .order-meta {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 0.75rem;
        }

        .order-total {
            font-size: 1.3rem;
            font-weight: 800;
            color: var(--black);
        }

        .order-items {
            color: var(--gray-600);
            font-size: 0.9rem;
            background: var(--gray-50);
            padding: 0.75rem 1rem;
            border-radius: 8px;
            border-left: 3px solid var(--gray-300);
        }

        .order-details {
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid var(--gray-200);
        }

        .detail-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.75rem;
        }

        .detail-label {
            color: var(--gray-600);
            font-weight: 500;
        }

        .detail-value {
            color: var(--black);
            font-weight: 600;
        }

        /* Status Badges */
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
        .status-cancelled { 
            background: var(--gray-700); 
            color: var(--white);
            border: 1px solid var(--gray-800);
        }

        /* Empty State */
        .empty-orders {
            text-align: center;
            padding: 4rem 2rem;
            color: var(--gray-500);
            animation: fadeIn 0.8s ease-out;
        }

        .empty-icon {
            font-size: 4rem;
            margin-bottom: 1.5rem;
            color: var(--gray-400);
        }

        .empty-orders h3 {
            font-size: 1.5rem;
            margin-bottom: 1rem;
            color: var(--gray-600);
        }

        .empty-orders p {
            margin-bottom: 2rem;
            color: var(--gray-500);
        }

        /* Order Actions */
        .order-actions {
            display: flex;
            gap: 1rem;
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid var(--gray-200);
        }

        .btn-sm {
            padding: 0.5rem 1rem;
            font-size: 0.85rem;
        }

        .btn-outline {
            background: transparent;
            border: 1px solid var(--gray-300);
            color: var(--gray-700);
        }

        .btn-outline:hover {
            background: var(--gray-50);
            border-color: var(--gray-400);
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

        /* Loading States */
        .loading {
            opacity: 0.6;
            pointer-events: none;
        }

        .btn-loading {
            position: relative;
            color: transparent !important;
        }

        .btn-loading:after {
            content: "";
            position: absolute;
            width: 16px;
            height: 16px;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            margin: auto;
            border: 2px solid transparent;
            border-top-color: currentColor;
            border-radius: 50%;
            animation: button-loading-spinner 1s ease infinite;
        }

        @keyframes button-loading-spinner {
            from { transform: rotate(0turn); }
            to { transform: rotate(1turn); }
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .navbar {
                padding: 1rem;
            }
            
            .nav-links {
                gap: 1rem;
            }
            
            .orders-header {
                flex-direction: column;
                gap: 1.5rem;
                align-items: flex-start;
            }
            
            .orders-stats {
                width: 100%;
                justify-content: space-between;
            }
            
            .stat-item {
                flex: 1;
                padding: 0.75rem 1rem;
            }
            
            .order-header {
                flex-direction: column;
                gap: 1rem;
            }
            
            .order-meta {
                align-items: flex-start;
                width: 100%;
            }
            
            .order-actions {
                flex-direction: column;
            }
            
            .order-actions .btn {
                width: 100%;
                justify-content: center;
            }
            
            main {
                margin-top: 80px;
                padding: 1rem 0;
            }
            
            .orders-container {
                padding: 1.5rem;
            }
            
            .order-card {
                padding: 1.5rem;
            }
        }

        /* Scrollbar Styling */
        .orders-container::-webkit-scrollbar {
            width: 6px;
        }

        .orders-container::-webkit-scrollbar-track {
            background: var(--gray-100);
            border-radius: 10px;
        }

        .orders-container::-webkit-scrollbar-thumb {
            background: var(--gray-400);
            border-radius: 10px;
        }

        .orders-container::-webkit-scrollbar-thumb:hover {
            background: var(--gray-500);
        }
    </style>
</head>
<body>
    <header>
        <nav class="navbar">
            <div class="logo">
                <i class="fas fa-mug-hot"></i>
                BanilaKondensada
            </div>
            <ul class="nav-links">
                <li><a href="menu.php">
                    <i class="fas fa-utensils"></i> Menu
                </a></li>
                <li><a href="orders.php" class="active">
                    <i class="fas fa-receipt"></i> My Orders
                </a></li>
                <li><a href="../logout.php">
                    <i class="fas fa-sign-out-alt"></i> Logout (<?php echo $_SESSION['username']; ?>)
                </a></li>
            </ul>
        </nav>
    </header>

    <main>
        <div class="container">
            <div class="orders-container">
                <div class="orders-header">
                    <div>
                        <h1>My Orders</h1>
                        <p style="color: var(--gray-600); margin-top: 0.5rem;">Track and manage your coffee orders</p>
                    </div>
                    <div class="orders-stats">
                        <div class="stat-item">
                            <div class="stat-number"><?php echo count($orders); ?></div>
                            <div class="stat-label">Total Orders</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number">
                                <?php 
                                    $pending = array_filter($orders, function($order) {
                                        return in_array($order['status'], ['pending', 'confirmed', 'preparing']);
                                    });
                                    echo count($pending);
                                ?>
                            </div>
                            <div class="stat-label">Active</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number">
                                <?php 
                                    $completed = array_filter($orders, function($order) {
                                        return $order['status'] === 'completed';
                                    });
                                    echo count($completed);
                                ?>
                            </div>
                            <div class="stat-label">Completed</div>
                        </div>
                    </div>
                </div>
                
                <?php if (empty($orders)): ?>
                    <div class="empty-orders">
                        <div class="empty-icon">
                            <i class="fas fa-receipt"></i>
                        </div>
                        <h3>No orders yet</h3>
                        <p>Start your first order from our delicious menu!</p>
                        <a href="menu.php" class="btn btn-primary">
                            <i class="fas fa-utensils"></i> Browse Menu
                        </a>
                    </div>
                <?php else: ?>
                    <div class="orders-list">
                        <?php foreach ($orders as $order): ?>
                            <div class="order-card">
                                <div class="order-header">
                                    <div class="order-info">
                                        <h3>Order #<?php echo $order['id']; ?></h3>
                                        <p class="order-date">
                                            <i class="fas fa-calendar"></i>
                                            <?php echo date('M j, Y g:i A', strtotime($order['order_date'])); ?>
                                        </p>
                                        <div class="order-items">
                                            <i class="fas fa-clipboard-list"></i>
                                            <?php 
                                                $itemText = $order['item_count'] . ' item' . ($order['item_count'] != 1 ? 's' : '');
                                                if (!empty($order['item_names'])) {
                                                    $itemText .= ': ' . htmlspecialchars($order['item_names']);
                                                }
                                                echo $itemText;
                                            ?>
                                        </div>
                                    </div>
                                    <div class="order-meta">
                                        <span class="order-total">₱<?php echo number_format($order['total_amount'], 2); ?></span>
                                        <span class="status-badge status-<?php echo $order['status']; ?>">
                                            <i class="fas fa-<?php 
                                                switch($order['status']) {
                                                    case 'pending': echo 'clock'; break;
                                                    case 'confirmed': echo 'check-circle'; break;
                                                    case 'preparing': echo 'utensils'; break;
                                                    case 'ready': echo 'mug-hot'; break;
                                                    case 'completed': echo 'check-double'; break;
                                                    case 'cancelled': echo 'times-circle'; break;
                                                    default: echo 'circle';
                                                }
                                            ?>"></i>
                                            <?php echo ucfirst($order['status']); ?>
                                        </span>
                                    </div>
                                </div>
                                
                                <div class="order-details">
                                    <?php if (!empty($order['location'])) { ?>
                                        <div class="detail-row">
                                            <span class="detail-label">
                                                <i class="fas fa-map-marker-alt"></i> Delivery Location:
                                            </span>
                                            <span class="detail-value"><?php echo htmlspecialchars($order['location']) . ', Mabini, Batangas'; ?></span>
                                        </div>
                                    <?php } ?>
                                    <?php if (!empty($order['special_instructions'])) { ?>
                                        <div class="detail-row">
                                            <span class="detail-label">
                                                <i class="fas fa-sticky-note"></i> Special Instructions:
                                            </span>
                                            <span class="detail-value"><?php echo htmlspecialchars($order['special_instructions']); ?></span>
                                        </div>
                                    <?php } ?>
                                </div>
                                                       
                                <div class="order-actions">
                                    <button class="btn btn-outline btn-sm" onclick="viewOrderDetails(<?php echo $order['id']; ?>)">
                                        <i class="fas fa-eye"></i> View Details
                                    </button>
                                    <?php if (in_array($order['status'], ['pending', 'confirmed'])): ?>
                                        <button class="btn btn-outline btn-sm" onclick="cancelOrder(<?php echo $order['id']; ?>)">
                                            <i class="fas fa-times"></i> Cancel Order
                                        </button>
                                    <?php endif; ?>
                                    <?php if ($order['status'] === 'completed'): ?>
                                        <button class="btn btn-outline btn-sm" onclick="reorder(<?php echo $order['id']; ?>)">
                                            <i class="fas fa-redo"></i> Reorder
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <footer>
        <div class="container">
            <p>&copy; 2024 BanilaKondensada Coffee Shop. All rights reserved.</p>
            <p style="color: var(--gray-400); margin-top: 0.5rem;">Contact: info@BanilaKondensada.com | (555) 123-4567</p>
        </div>
    </footer>

    <script>
        // Add staggered animation to order cards
        document.addEventListener('DOMContentLoaded', function() {
            const orderCards = document.querySelectorAll('.order-card');
            orderCards.forEach((card, index) => {
                card.style.animationDelay = `${index * 0.1}s`;
            });

            // Add animation to stat items
            const statItems = document.querySelectorAll('.stat-item');
            statItems.forEach((item, index) => {
                item.style.animationDelay = `${index * 0.2}s`;
                item.style.animation = 'fadeIn 0.8s ease-out both';
            });
        });

        // Order action functions
        function viewOrderDetails(orderId) {
            // In a real application, this would fetch and display order details
            alert(`Viewing details for order #${orderId}\n\nThis would show a detailed breakdown of the order items, pricing, and preparation status in a real application.`);
        }

        function cancelOrder(orderId) {
            if (confirm('Are you sure you want to cancel this order?')) {
                const orderCard = document.querySelector(`.order-card:nth-child(${Array.from(document.querySelectorAll('.order-card')).findIndex(card => card.textContent.includes(`Order #${orderId}`)) + 1})`);
                if (orderCard) {
                    orderCard.classList.add('loading');
                    
                    // Simulate API call
                    setTimeout(() => {
                        alert(`Order #${orderId} has been cancelled successfully.`);
                        // In a real application, you would update the UI and make an API call
                        location.reload(); // Refresh to show updated status
                    }, 1000);
                }
            }
        }

        function reorder(orderId) {
            const btn = event.target.closest('button');
            btn.classList.add('btn-loading');
            btn.disabled = true;
            
            // Simulate API call
            setTimeout(() => {
                alert(`Order #${orderId} has been added to your cart!\n\nProceed to checkout to complete your reorder.`);
                btn.classList.remove('btn-loading');
                btn.disabled = false;
                // In a real application, this would add the items to the cart
                window.location.href = 'checkout.php';
            }, 1500);
        }

        // Auto-refresh orders every 30 seconds for active orders
        setInterval(() => {
            const hasActiveOrders = document.querySelector('.status-pending, .status-confirmed, .status-preparing');
            if (hasActiveOrders) {
                console.log('Refreshing orders for status updates...');
                // In a real application, this would fetch updated order statuses
                // For demo purposes, we'll just log to console
            }
        }, 30000);
    </script>
</body>
</html>