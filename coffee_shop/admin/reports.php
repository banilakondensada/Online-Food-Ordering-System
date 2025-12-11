<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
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

// Get report data
$total_revenue = $pdo->query("SELECT SUM(total_amount) as total FROM orders WHERE payment_status = 'paid'")->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
$total_orders = $pdo->query("SELECT COUNT(*) as total FROM orders")->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
$total_customers = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'customer'")->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

// Get recent orders
$recent_orders = $pdo->query("
    SELECT o.*, u.username 
    FROM orders o 
    JOIN users u ON o.customer_id = u.id 
    ORDER BY o.order_date DESC 
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);

// Get popular items
$popular_items = $pdo->query("
    SELECT m.name, COUNT(oi.id) as order_count, SUM(oi.quantity) as total_quantity,
           SUM(oi.quantity * oi.unit_price) as revenue
    FROM order_items oi
    JOIN menu_items m ON oi.menu_item_id = m.id
    JOIN orders o ON oi.order_id = o.id
    WHERE o.payment_status = 'paid'
    GROUP BY m.id, m.name
    ORDER BY revenue DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);

// Get daily sales for the last 7 days for the chart
$daily_sales = $pdo->query("
    SELECT 
        DATE(order_date) as date,
        COUNT(*) as order_count,
        SUM(total_amount) as revenue
    FROM orders 
    WHERE order_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    AND payment_status = 'paid'
    GROUP BY DATE(order_date)
    ORDER BY date ASC
")->fetchAll(PDO::FETCH_ASSOC);

// Get monthly sales for the last 6 months
$monthly_sales = $pdo->query("
    SELECT 
        DATE_FORMAT(order_date, '%Y-%m') as month,
        DATE_FORMAT(order_date, '%b %Y') as month_name,
        COUNT(*) as order_count,
        SUM(total_amount) as revenue
    FROM orders 
    WHERE order_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    AND payment_status = 'paid'
    GROUP BY DATE_FORMAT(order_date, '%Y-%m'), DATE_FORMAT(order_date, '%b %Y')
    ORDER BY month ASC
")->fetchAll(PDO::FETCH_ASSOC);

// Get order status distribution
$order_status = $pdo->query("
    SELECT status, COUNT(*) as count
    FROM orders
    GROUP BY status
")->fetchAll(PDO::FETCH_ASSOC);

// Prepare chart data
$daily_labels = [];
$daily_revenue_data = [];
$daily_orders_data = [];

// Fill last 7 days (including days with no sales)
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $formatted_date = date('M j', strtotime($date));
    
    $daily_labels[] = $formatted_date;
    
    // Find if we have data for this date
    $found = false;
    foreach ($daily_sales as $day) {
        if ($day['date'] == $date) {
            $daily_revenue_data[] = floatval($day['revenue']);
            $daily_orders_data[] = intval($day['order_count']);
            $found = true;
            break;
        }
    }
    
    if (!$found) {
        $daily_revenue_data[] = 0;
        $daily_orders_data[] = 0;
    }
}

// Prepare monthly chart data
$monthly_labels = [];
$monthly_revenue_data = [];
foreach ($monthly_sales as $month) {
    $monthly_labels[] = $month['month_name'];
    $monthly_revenue_data[] = floatval($month['revenue']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports & Analytics - BanilaKondensada</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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

        /* Reports Grid */
        .reports-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1.5rem;
            margin: 2rem 0 2.5rem 0;
        }

        .stat-card {
            background: var(--white);
            padding: 2rem;
            border-radius: 20px;
            box-shadow: var(--shadow);
            border-left: 6px solid var(--black);
            transition: var(--transition);
            animation: fadeIn 0.8s ease-out;
            position: relative;
            overflow: hidden;
            text-align: center;
        }

        .stat-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-lg);
        }

        .stat-card:before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: var(--black);
            transform: scaleX(0);
            transform-origin: left;
            transition: var(--transition);
        }

        .stat-card:hover:before {
            transform: scaleX(1);
        }

        .stat-card h3 {
            font-size: 1rem;
            color: var(--gray-600);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 1rem;
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 800;
            margin-bottom: 0.75rem;
            color: var(--black);
        }

        .stat-card p {
            color: var(--gray-600);
            font-size: 0.9rem;
        }

        /* Chart Containers */
        .chart-container {
            background: var(--white);
            padding: 2rem;
            border-radius: 20px;
            box-shadow: var(--shadow);
            margin-bottom: 2rem;
            transition: var(--transition);
            animation: slideIn 0.8s ease-out;
        }

        .chart-container:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .chart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .chart-title {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--black);
        }

        .chart-actions {
            display: flex;
            gap: 0.5rem;
        }

        .chart-btn {
            padding: 0.5rem 1rem;
            border: 1px solid var(--gray-300);
            background: var(--white);
            border-radius: 8px;
            cursor: pointer;
            font-size: 0.9rem;
            font-weight: 500;
            transition: var(--transition);
            color: var(--gray-700);
        }

        .chart-btn.active {
            background: var(--black);
            color: var(--white);
            border-color: var(--black);
        }

        .chart-btn:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow);
        }

        /* Report Sections */
        .report-section {
            background: var(--white);
            padding: 2rem;
            border-radius: 20px;
            box-shadow: var(--shadow);
            margin-bottom: 2rem;
            transition: var(--transition);
            animation: fadeIn 0.8s ease-out;
        }

        .report-section:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .report-section h3 {
            font-size: 1.25rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            color: var(--black);
            padding-bottom: 0.75rem;
            border-bottom: 2px solid var(--gray-200);
        }

        /* Tables */
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }

        .data-table th, .data-table td {
            padding: 1.25rem 1rem;
            text-align: left;
            border-bottom: 1px solid var(--gray-200);
            transition: var(--transition);
        }

        .data-table th {
            background: var(--gray-50);
            font-weight: 700;
            color: var(--gray-800);
        }

        .data-table tr {
            transition: var(--transition);
        }

        .data-table tr:hover {
            background: var(--gray-50);
            transform: scale(1.01);
        }

        .status-badge {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-block;
        }

        .status-pending { background: var(--gray-100); color: var(--gray-700); }
        .status-confirmed { background: var(--gray-200); color: var(--gray-800); }
        .status-preparing { background: var(--gray-300); color: var(--black); }
        .status-ready { background: var(--gray-400); color: var(--black); }
        .status-completed { background: var(--gray-500); color: var(--white); }
        .status-cancelled { background: var(--gray-700); color: var(--white); }

        .revenue-positive { 
            color: var(--gray-800); 
            font-weight: 700;
        }

        .empty-data {
            text-align: center;
            color: var(--gray-500);
            padding: 3rem;
            font-style: italic;
        }

        /* Management Container for side-by-side sections */
        .management-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin-bottom: 2rem;
        }

        /* Order Status Distribution */
        .status-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-top: 1rem;
        }

        .status-item {
            background: var(--white);
            padding: 1.5rem;
            border-radius: 12px;
            box-shadow: var(--shadow);
            text-align: center;
            transition: var(--transition);
            border: 1px solid var(--gray-200);
        }

        .status-item:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .status-count {
            font-size: 1.75rem;
            font-weight: 800;
            color: var(--black);
            margin-bottom: 0.5rem;
        }

        /* Export Section */
        .export-section {
            background: var(--white);
            padding: 2rem;
            border-radius: 20px;
            box-shadow: var(--shadow);
            margin-bottom: 2rem;
            transition: var(--transition);
            animation: fadeIn 0.8s ease-out;
        }

        .export-section:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .export-section h3 {
            font-size: 1.25rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            color: var(--black);
        }

        .export-actions {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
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
            font-size: 0.9rem;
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

        /* Animations */
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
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

        /* Responsive Design */
        @media (max-width: 1200px) {
            .management-container {
                grid-template-columns: 1fr;
            }
        }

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
            
            .reports-grid {
                grid-template-columns: 1fr;
            }
            
            .management-container {
                gap: 1.5rem;
            }
            
            .chart-container, .report-section, .export-section {
                padding: 1.5rem;
            }
            
            .export-actions {
                flex-direction: column;
            }
        }

        /* Scrollbar Styling */
        .table-container::-webkit-scrollbar {
            width: 8px;
        }

        .table-container::-webkit-scrollbar-track {
            background: var(--gray-100);
            border-radius: 10px;
        }

        .table-container::-webkit-scrollbar-thumb {
            background: var(--gray-400);
            border-radius: 10px;
        }

        .table-container::-webkit-scrollbar-thumb:hover {
            background: var(--gray-500);
        }

        /* Loading animation for auto-refresh */
        .refreshing {
            position: relative;
        }

        .refreshing:after {
            content: "";
            position: absolute;
            width: 20px;
            height: 20px;
            top: 50%;
            right: -30px;
            border: 2px solid transparent;
            border-top-color: var(--gray-600);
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
                <small>ADMIN PANEL</small>
            </div>
            <ul class="nav-links">
                <li><a href="dashboard.php">
                    <i class="fas fa-chart-line"></i> Dashboard
                </a></li>
                <li><a href="menu_management.php">
                    <i class="fas fa-utensils"></i> Menu Management
                </a></li>
                <li><a href="user_management.php">
                    <i class="fas fa-users"></i> User Management
                </a></li>
                <li><a href="reports.php" class="active">
                    <i class="fas fa-chart-bar"></i> Analytics & Reports
                </a></li>
                <li><a href="../logout.php">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a></li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="header">
                <h1>Reports & Analytics</h1>
                <div class="user-info">
                    <span>Welcome, <?php echo $_SESSION['username']; ?></span>
                    <div class="user-avatar">
                        <i class="fas fa-user"></i>
                    </div>
                </div>
            </div>

            <!-- Key Metrics -->
            <div class="reports-grid">
                <div class="stat-card">
                    <h3>Total Revenue</h3>
                    <div class="stat-number">₱<?php echo number_format($total_revenue, 2); ?></div>
                    <p>All-time sales from paid orders</p>
                </div>
                <div class="stat-card">
                    <h3>Total Orders</h3>
                    <div class="stat-number"><?php echo number_format($total_orders); ?></div>
                    <p>All orders processed</p>
                </div>
                <div class="stat-card">
                    <h3>Customers</h3>
                    <div class="stat-number"><?php echo number_format($total_customers); ?></div>
                    <p>Registered customers</p>
                </div>
                <div class="stat-card">
                    <h3>Avg. Order Value</h3>
                    <div class="stat-number">₱<?php echo $total_orders > 0 ? number_format($total_revenue / $total_orders, 2) : '0.00'; ?></div>
                    <p>Average per order</p>
                </div>
            </div>

            <!-- Sales Charts -->
            <div class="chart-container">
                <div class="chart-header">
                    <span class="chart-title">Sales Overview - Last 7 Days</span>
                    <div class="chart-actions">
                        <button class="chart-btn active" onclick="switchChart('revenue')">Revenue</button>
                        <button class="chart-btn" onclick="switchChart('orders')">Orders</button>
                    </div>
                </div>
                <canvas id="salesChart" height="300"></canvas>
            </div>

            <div class="chart-container">
                <div class="chart-header">
                    <span class="chart-title">Monthly Revenue - Last 6 Months</span>
                </div>
                <canvas id="monthlyChart" height="300"></canvas>
            </div>

            <div class="management-container">
                <!-- Recent Orders -->
                <div class="report-section">
                    <h3>Recent Orders</h3>
                    <div style="max-height: 400px; overflow-y: auto;">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Order ID</th>
                                    <th>Customer</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($recent_orders)): ?>
                                    <?php foreach ($recent_orders as $order): ?>
                                        <tr>
                                            <td>#<?php echo $order['id']; ?></td>
                                            <td><?php echo htmlspecialchars($order['username']); ?></td>
                                            <td>₱<?php echo number_format($order['total_amount'], 2); ?></td>
                                            <td>
                                                <span class="status-badge status-<?php echo $order['status']; ?>">
                                                    <?php echo ucfirst($order['status']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('M j, g:i A', strtotime($order['order_date'])); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" class="empty-data">No orders found</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Popular Items -->
                <div class="report-section">
                    <h3>Top Performing Products</h3>
                    <div style="max-height: 400px; overflow-y: auto;">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Item Name</th>
                                    <th>Orders</th>
                                    <th>Quantity</th>
                                    <th>Revenue</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($popular_items)): ?>
                                    <?php foreach ($popular_items as $item): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($item['name']); ?></td>
                                            <td><?php echo $item['order_count']; ?></td>
                                            <td><?php echo $item['total_quantity']; ?></td>
                                            <td class="revenue-positive">₱<?php echo number_format($item['revenue'], 2); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="empty-data">No product sales data yet</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Order Status Distribution -->
            <div class="report-section">
                <h3>Order Status Distribution</h3>
                <div class="status-grid">
                    <?php if (!empty($order_status)): ?>
                        <?php foreach ($order_status as $status): ?>
                            <div class="status-item">
                                <div class="status-count"><?php echo $status['count']; ?></div>
                                <div>
                                    <span class="status-badge status-<?php echo $status['status']; ?>">
                                        <?php echo ucfirst($status['status']); ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-data">No order status data available</div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Export Options -->
            <div class="export-section">
                <h3>Export Reports</h3>
                <div class="export-actions">
                    <button class="btn btn-primary" onclick="exportData('csv')">
                        <i class="fas fa-download"></i> Export Sales Report (CSV)
                    </button>
                    <button class="btn btn-primary" onclick="exportData('pdf')">
                        <i class="fas fa-file-pdf"></i> Export Full Report (PDF)
                    </button>
                    <button class="btn btn-primary" onclick="refreshData()">
                        <i class="fas fa-sync-alt"></i> Refresh Data
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Daily Sales Chart
        const salesCtx = document.getElementById('salesChart').getContext('2d');
        let salesChart = new Chart(salesCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($daily_labels); ?>,
                datasets: [{
                    label: 'Daily Revenue (₱)',
                    data: <?php echo json_encode($daily_revenue_data); ?>,
                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                    borderColor: 'rgba(0, 0, 0, 1)',
                    borderWidth: 2,
                    borderRadius: 5,
                    borderSkipped: false,
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        display: true,
                        position: 'top',
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return '₱' + context.parsed.y.toFixed(2);
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(0, 0, 0, 0.05)'
                        },
                        ticks: {
                            callback: function(value) {
                                return '₱' + value;
                            }
                        }
                    },
                    x: {
                        grid: {
                            color: 'rgba(0, 0, 0, 0.05)'
                        }
                    }
                }
            }
        });

        // Monthly Sales Chart
        const monthlyCtx = document.getElementById('monthlyChart').getContext('2d');
        const monthlyChart = new Chart(monthlyCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($monthly_labels); ?>,
                datasets: [{
                    label: 'Monthly Revenue (₱)',
                    data: <?php echo json_encode($monthly_revenue_data); ?>,
                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                    borderColor: 'rgba(0, 0, 0, 1)',
                    borderWidth: 2,
                    borderRadius: 5,
                    borderSkipped: false,
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        display: true,
                        position: 'top',
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return '₱' + context.parsed.y.toFixed(2);
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(0, 0, 0, 0.05)'
                        },
                        ticks: {
                            callback: function(value) {
                                return '₱' + value;
                            }
                        }
                    },
                    x: {
                        grid: {
                            color: 'rgba(0, 0, 0, 0.05)'
                        }
                    }
                }
            }
        });

        // Chart switching function
        function switchChart(type) {
            const revenueBtn = document.querySelector('.chart-btn:nth-child(1)');
            const ordersBtn = document.querySelector('.chart-btn:nth-child(2)');
            
            if (type === 'revenue') {
                revenueBtn.classList.add('active');
                ordersBtn.classList.remove('active');
                
                salesChart.data.datasets[0].label = 'Daily Revenue (₱)';
                salesChart.data.datasets[0].data = <?php echo json_encode($daily_revenue_data); ?>;
                salesChart.options.scales.y.ticks.callback = function(value) {
                    return '₱' + value;
                };
            } else {
                revenueBtn.classList.remove('active');
                ordersBtn.classList.add('active');
                
                salesChart.data.datasets[0].label = 'Daily Orders';
                salesChart.data.datasets[0].data = <?php echo json_encode($daily_orders_data); ?>;
                salesChart.options.scales.y.ticks.callback = function(value) {
                    return value;
                };
            }
            
            salesChart.update();
        }

        // Export functions
        function exportData(format) {
            const btn = event.target;
            const originalText = btn.innerHTML;
            
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generating ' + format.toUpperCase() + '...';
            btn.disabled = true;
            
            setTimeout(() => {
                alert(`Exported data as ${format.toUpperCase()}! This would download a ${format} file in a real application.`);
                btn.innerHTML = originalText;
                btn.disabled = false;
            }, 1500);
        }

        function refreshData() {
            const btn = event.target;
            const originalText = btn.innerHTML;
            
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Refreshing...';
            btn.disabled = true;
            
            setTimeout(() => {
                location.reload();
            }, 1000);
        }

        // Add subtle animation to table rows on load
        document.addEventListener('DOMContentLoaded', function() {
            const tableRows = document.querySelectorAll('.data-table tbody tr');
            tableRows.forEach((row, index) => {
                row.style.animationDelay = `${index * 0.05}s`;
                row.style.animation = 'slideIn 0.5s ease-out both';
            });
            
            // Add staggered animation to stat cards
            const statCards = document.querySelectorAll('.stat-card');
            statCards.forEach((card, index) => {
                card.style.animationDelay = `${index * 0.1}s`;
            });

            // Add animation to status items
            const statusItems = document.querySelectorAll('.status-item');
            statusItems.forEach((item, index) => {
                item.style.animationDelay = `${index * 0.1}s`;
                item.style.animation = 'fadeIn 0.6s ease-out both';
            });
        });

        // Auto-refresh data every 2 minutes with visual indicator
        setInterval(() => {
            const header = document.querySelector('.header h1');
            header.classList.add('refreshing');
            
            setTimeout(() => {
                location.reload();
            }, 1000);
        }, 120000);
    </script>
</body>
</html>