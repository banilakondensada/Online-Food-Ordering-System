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

// Get real-time statistics with revenue tracking - FIXED QUERIES
$total_revenue_result = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) as total FROM orders WHERE payment_status = 'paid'");
$total_revenue = $total_revenue_result->fetch(PDO::FETCH_ASSOC)['total'];

$total_orders_result = $pdo->query("SELECT COUNT(*) as total FROM orders");
$total_orders = $total_orders_result->fetch(PDO::FETCH_ASSOC)['total'];

$total_customers_result = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'customer'");
$total_customers = $total_customers_result->fetch(PDO::FETCH_ASSOC)['total'];

$total_products_result = $pdo->query("SELECT COUNT(*) as total FROM menu_items");
$total_products = $total_products_result->fetch(PDO::FETCH_ASSOC)['total'];

$pending_orders_result = $pdo->query("SELECT COUNT(*) as total FROM orders WHERE status IN ('pending', 'confirmed')");
$pending_orders = $pending_orders_result->fetch(PDO::FETCH_ASSOC)['total'];

// Get daily revenue for the last 7 days - FIXED QUERY
$daily_revenue = $pdo->query("
    SELECT 
        DATE(order_date) as date,
        COALESCE(SUM(total_amount), 0) as revenue,
        COUNT(*) as orders
    FROM orders 
    WHERE order_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    AND payment_status = 'paid'
    GROUP BY DATE(order_date)
    ORDER BY date
")->fetchAll(PDO::FETCH_ASSOC);

// Fill missing days with zero revenue for chart
$last_7_days = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $last_7_days[$date] = ['date' => $date, 'revenue' => 0, 'orders' => 0];
}

foreach ($daily_revenue as $day) {
    if (isset($last_7_days[$day['date']])) {
        $last_7_days[$day['date']] = $day;
    }
}

$chart_data = array_values($last_7_days);

// Get popular products - FIXED QUERY
$popular_products = $pdo->query("
    SELECT 
        m.name,
        COUNT(oi.id) as order_count,
        SUM(oi.quantity) as total_quantity,
        COALESCE(SUM(oi.quantity * oi.unit_price), 0) as revenue
    FROM order_items oi
    JOIN menu_items m ON oi.menu_item_id = m.id
    JOIN orders o ON oi.order_id = o.id
    WHERE o.payment_status = 'paid'
    GROUP BY m.id, m.name
    ORDER BY revenue DESC
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

// Get order status distribution
$order_status = $pdo->query("
    SELECT 
        status,
        COUNT(*) as count,
        COALESCE(SUM(total_amount), 0) as revenue
    FROM orders
    WHERE payment_status = 'paid'
    GROUP BY status
")->fetchAll(PDO::FETCH_ASSOC);

// Calculate growth percentages - FIXED CALCULATIONS
$yesterday_revenue_result = $pdo->query("
    SELECT COALESCE(SUM(total_amount), 0) as revenue 
    FROM orders 
    WHERE DATE(order_date) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)
    AND payment_status = 'paid'
");
$yesterday_revenue = $yesterday_revenue_result->fetch(PDO::FETCH_ASSOC)['revenue'];

$last_week_revenue_result = $pdo->query("
    SELECT COALESCE(SUM(total_amount), 0) as revenue 
    FROM orders 
    WHERE order_date BETWEEN DATE_SUB(CURDATE(), INTERVAL 7 DAY) AND DATE_SUB(CURDATE(), INTERVAL 1 DAY)
    AND payment_status = 'paid'
");
$last_week_revenue = $last_week_revenue_result->fetch(PDO::FETCH_ASSOC)['revenue'];

$revenue_growth = 0;
if ($last_week_revenue > 0) {
    $revenue_growth = (($total_revenue - $last_week_revenue) / $last_week_revenue) * 100;
}

// Get recent orders
$recent_orders = $pdo->query("
    SELECT o.*, u.username 
    FROM orders o 
    JOIN users u ON o.customer_id = u.id 
    ORDER BY o.order_date DESC 
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - BanilaKondensada</title>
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

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2.5rem;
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

        .stat-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1.5rem;
        }

        .stat-title {
            font-size: 0.95rem;
            color: var(--gray-600);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--white);
            background: var(--black);
            transition: var(--transition);
        }

        .stat-card:hover .stat-icon {
            transform: scale(1.1) rotate(5deg);
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 800;
            margin-bottom: 0.75rem;
            color: var(--black);
        }

        .stat-growth {
            font-size: 0.9rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .growth-positive { color: var(--gray-700); }
        .growth-negative { color: var(--gray-500); }

        /* Charts Grid */
        .charts-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 2rem;
            margin-bottom: 2.5rem;
        }

        .chart-container {
            background: var(--white);
            padding: 2rem;
            border-radius: 20px;
            box-shadow: var(--shadow);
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

        /* Tables */
        .table-container {
            background: var(--white);
            padding: 2rem;
            border-radius: 20px;
            box-shadow: var(--shadow);
            margin-bottom: 2rem;
            transition: var(--transition);
            animation: fadeIn 0.8s ease-out;
        }

        .table-container:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .table-title {
            font-size: 1.25rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            color: var(--black);
            padding-bottom: 0.75rem;
            border-bottom: 2px solid var(--gray-200);
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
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

        .no-data {
            text-align: center;
            color: var(--gray-500);
            padding: 3rem;
            font-style: italic;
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
            .charts-grid {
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
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .charts-grid {
                gap: 1.5rem;
            }
            
            .chart-container, .table-container {
                padding: 1.5rem;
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
                <li><a href="dashboard.php" class="active">
                    <i class="fas fa-chart-line"></i> Dashboard
                </a></li>
                <li><a href="menu_management.php">
                    <i class="fas fa-utensils"></i> Menu Management
                </a></li>
                <li><a href="user_management.php">
                    <i class="fas fa-users"></i> User Management
                </a></li>
                <li><a href="reports.php">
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
                <h1>Admin Dashboard</h1>
                <div class="user-info">
                    <span>Welcome, <?php echo $_SESSION['username']; ?></span>
                    <div class="user-avatar">
                        <i class="fas fa-user"></i>
                    </div>
                </div>
            </div>

            <!-- Statistics Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-title">TOTAL REVENUE</div>
                        <div class="stat-icon">
                            <i class="fas fa-money-bill-wave"></i>
                        </div>
                    </div>
                    <div class="stat-number">₱<?php echo number_format($total_revenue, 2); ?></div>
                    <div class="stat-growth <?php echo $revenue_growth >= 0 ? 'growth-positive' : 'growth-negative'; ?>">
                        <i class="fas fa-arrow-<?php echo $revenue_growth >= 0 ? 'up' : 'down'; ?>"></i>
                        <?php echo number_format(abs($revenue_growth), 1); ?>% from last week
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-title">TOTAL ORDERS</div>
                        <div class="stat-icon">
                            <i class="fas fa-shopping-bag"></i>
                        </div>
                    </div>
                    <div class="stat-number"><?php echo number_format($total_orders); ?></div>
                    <div class="stat-growth <?php echo $pending_orders > 0 ? 'growth-positive' : ''; ?>">
                        <i class="fas fa-clock"></i>
                        <?php echo $pending_orders; ?> pending orders
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-title">TOTAL CUSTOMERS</div>
                        <div class="stat-icon">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>
                    <div class="stat-number"><?php echo number_format($total_customers); ?></div>
                    <div class="stat-growth growth-positive">
                        <i class="fas fa-user-plus"></i>
                        Registered customers
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-title">MENU ITEMS</div>
                        <div class="stat-icon">
                            <i class="fas fa-coffee"></i>
                        </div>
                    </div>
                    <div class="stat-number"><?php echo number_format($total_products); ?></div>
                    <div class="stat-growth growth-positive">
                        <i class="fas fa-utensils"></i>
                        Available products
                    </div>
                </div>
            </div>

            <!-- Charts Grid -->
            <div class="charts-grid">
                <div class="chart-container">
                    <div class="chart-header">
                        <div class="chart-title">Revenue Overview (Last 7 Days)</div>
                    </div>
                    <canvas id="revenueChart" height="300"></canvas>
                </div>

                <div class="chart-container">
                    <div class="chart-header">
                        <div class="chart-title">Order Status Distribution</div>
                    </div>
                    <canvas id="statusChart" height="300"></canvas>
                </div>
            </div>

            <!-- Popular Products -->
            <div class="table-container">
                <div class="table-title">Top Performing Products</div>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Product Name</th>
                            <th>Orders</th>
                            <th>Quantity Sold</th>
                            <th>Revenue Generated</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($popular_products)): ?>
                            <?php foreach ($popular_products as $product): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($product['name']); ?></strong></td>
                                    <td><?php echo $product['order_count']; ?></td>
                                    <td><?php echo $product['total_quantity']; ?></td>
                                    <td class="revenue-positive">₱<?php echo number_format($product['revenue'], 2); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" class="no-data">No product sales data yet</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Recent Activity -->
            <div class="table-container">
                <div class="table-title">Recent Orders</div>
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
                                <td colspan="5" class="no-data">No orders yet</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        // Revenue Chart - FIXED
        const revenueCtx = document.getElementById('revenueChart').getContext('2d');
        const revenueChart = new Chart(revenueCtx, {
            type: 'line',
            data: {
                labels: [<?php 
                    $labels = [];
                    foreach ($chart_data as $day) {
                        $labels[] = "'" . date('M j', strtotime($day['date'])) . "'";
                    }
                    echo implode(',', $labels);
                ?>],
                datasets: [{
                    label: 'Daily Revenue',
                    data: [<?php 
                        $data = [];
                        foreach ($chart_data as $day) {
                            $data[] = $day['revenue'];
                        }
                        echo implode(',', $data);
                    ?>],
                    borderColor: '#000000',
                    backgroundColor: 'rgba(0, 0, 0, 0.05)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4,
                    pointBackgroundColor: '#000000',
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 2,
                    pointRadius: 5,
                    pointHoverRadius: 7
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        display: false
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

        // Status Chart - FIXED
        const statusCtx = document.getElementById('statusChart').getContext('2d');
        const statusChart = new Chart(statusCtx, {
            type: 'doughnut',
            data: {
                labels: [<?php 
                    $statusLabels = [];
                    foreach ($order_status as $status) {
                        $statusLabels[] = "'" . ucfirst($status['status']) . "'";
                    }
                    echo implode(',', $statusLabels);
                ?>],
                datasets: [{
                    data: [<?php 
                        $statusData = [];
                        foreach ($order_status as $status) {
                            $statusData[] = $status['count'];
                        }
                        echo implode(',', $statusData);
                    ?>],
                    backgroundColor: [
                        '#f5f5f5', '#eeeeee', '#e0e0e0', '#bdbdbd', '#9e9e9e', '#757575'
                    ],
                    borderColor: '#ffffff',
                    borderWidth: 3,
                    hoverOffset: 15
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            usePointStyle: true,
                            padding: 20
                        }
                    }
                },
                cutout: '65%'
            }
        });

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
        });

        // Auto-refresh data every 30 seconds with visual indicator
        setInterval(() => {
            const header = document.querySelector('.header h1');
            header.classList.add('refreshing');
            
            setTimeout(() => {
                location.reload();
            }, 1000);
        }, 30000);
    </script>
</body>
</html>