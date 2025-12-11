<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

$order_id = $_GET['order_id'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Success - BanilaKondensada</title>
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

        /* Success Container */
        .success-container {
            text-align: center;
            padding: 4rem 2rem;
            background: var(--white);
            border-radius: 20px;
            box-shadow: var(--shadow);
            margin: 2rem auto;
            max-width: 600px;
            transition: var(--transition);
            border: 1px solid var(--gray-200);
            animation: fadeIn 0.8s ease-out;
            position: relative;
            overflow: hidden;
        }

        .success-container:hover {
            box-shadow: var(--shadow-lg);
            transform: translateY(-5px);
        }

        .success-container::before {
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

        .success-container:hover::before {
            transform: scaleX(1);
        }

        .success-icon {
            font-size: 5rem;
            color: var(--black);
            margin-bottom: 1.5rem;
            animation: successPulse 1s ease-out;
            position: relative;
        }

        .success-icon::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 100px;
            height: 100px;
            background: var(--gray-100);
            border-radius: 50%;
            transform: translate(-50%, -50%) scale(0);
            z-index: -1;
            animation: ripple 1s ease-out 0.5s;
        }

        .success-container h1 {
            font-size: 2.5rem;
            font-weight: 800;
            color: var(--black);
            margin-bottom: 1rem;
            animation: fadeIn 0.8s ease-out 0.3s both;
        }

        .success-container p {
            font-size: 1.1rem;
            color: var(--gray-600);
            margin-bottom: 1rem;
            line-height: 1.6;
            animation: fadeIn 0.8s ease-out 0.5s both;
        }

        .order-number {
            background: var(--gray-100);
            color: var(--black);
            padding: 0.75rem 1.5rem;
            border-radius: 50px;
            font-weight: 700;
            font-size: 1.2rem;
            display: inline-block;
            margin: 1rem 0;
            animation: fadeIn 0.8s ease-out 0.7s both;
            border: 2px solid var(--gray-300);
        }

        .action-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin-top: 2.5rem;
            animation: fadeIn 0.8s ease-out 0.9s both;
            flex-wrap: wrap;
        }

        .confetti {
            position: absolute;
            width: 10px;
            height: 10px;
            background: var(--black);
            border-radius: 50%;
            opacity: 0;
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

        @keyframes successPulse {
            0% { transform: scale(0.8); opacity: 0; }
            50% { transform: scale(1.1); }
            100% { transform: scale(1); opacity: 1; }
        }

        @keyframes ripple {
            0% { transform: translate(-50%, -50%) scale(0); opacity: 1; }
            100% { transform: translate(-50%, -50%) scale(2); opacity: 0; }
        }

        @keyframes confettiFall {
            0% { transform: translateY(-100px) rotate(0deg); opacity: 1; }
            100% { transform: translateY(500px) rotate(360deg); opacity: 0; }
        }

        /* Status Timeline */
        .status-timeline {
            display: flex;
            justify-content: space-between;
            margin: 2rem auto;
            max-width: 500px;
            position: relative;
            animation: fadeIn 0.8s ease-out 1.1s both;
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
            .navbar {
                padding: 1rem;
            }
            
            .nav-links {
                gap: 1rem;
            }
            
            .success-container {
                padding: 3rem 1.5rem;
                margin: 1rem auto;
            }
            
            .success-container h1 {
                font-size: 2rem;
            }
            
            .action-buttons {
                flex-direction: column;
                align-items: center;
            }
            
            .action-buttons .btn {
                width: 100%;
                max-width: 250px;
            }
            
            .status-timeline {
                padding: 0 1rem;
            }
            
            .status-label {
                font-size: 0.75rem;
            }
            
            main {
                margin-top: 80px;
                padding: 1rem 0;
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
                <li><a href="orders.php">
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
            <div class="success-container">
                <div class="success-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <h1>Order Placed Successfully!</h1>
                <p>Thank you for your order. We've received it and will start preparing right away.</p>
                <div class="order-number">
                    Order #<?php echo $order_id; ?>
                </div>
                <p>You'll receive a notification when your order is ready for pickup.</p>

                <?php
                // Get order location from database
                $host = "localhost";
                $dbname = "coffee_shop";
                $username = "root";
                $password = "";

                try {
                    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
                    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                    
                    $order_stmt = $pdo->prepare("SELECT location FROM orders WHERE id = ?");
                    $order_stmt->execute([$order_id]);
                    $order = $order_stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if ($order && !empty($order['location'])) {
                        echo '<div style="background: #FAFAFA; padding: 1.5rem; border-radius: 12px; margin: 1.5rem 0; text-align: left; animation: fadeIn 0.8s ease-out 0.7s both;">';
                        echo '<div style="display: flex; align-items: center; gap: 1rem;">';
                        echo '<div style="background: #000000; color: #FFFFFF; width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center;">';
                        echo '<i class="fas fa-map-marker-alt"></i>';
                        echo '</div>';
                        echo '<div>';
                        echo '<h4 style="margin: 0; color: #000000;">Delivery Location</h4>';
                        echo '<p style="margin: 0.25rem 0 0 0; color: #757575;">' . htmlspecialchars($order['location']) . ', Mabini, Batangas</p>';
                        echo '</div>';
                        echo '</div>';
                        echo '</div>';
                    }
                } catch(PDOException $e) {
                    // Silently fail if we can't get location
                }
                ?>

                <!-- Order Status Timeline -->
                <div class="status-timeline">
                    <div class="status-step completed">
                        <div class="status-dot"></div>
                        <div class="status-label">Order Placed</div>
                    </div>
                    <div class="status-step active">
                        <div class="status-dot"></div>
                        <div class="status-label">Preparing</div>
                    </div>
                    <div class="status-step">
                        <div class="status-dot"></div>
                        <div class="status-label">Ready</div>
                    </div>
                    <div class="status-step">
                        <div class="status-dot"></div>
                        <div class="status-label">Completed</div>
                    </div>
                </div>

                <div class="action-buttons">
                    <a href="orders.php" class="btn btn-primary">
                        <i class="fas fa-receipt"></i> View My Orders
                    </a>
                    <a href="menu.php" class="btn btn-secondary">
                        <i class="fas fa-utensils"></i> Order Again
                    </a>
                </div>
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
        // Create confetti effect
        document.addEventListener('DOMContentLoaded', function() {
            createConfetti();
            
            // Animate status timeline
            animateTimeline();
        });

        function createConfetti() {
            const successContainer = document.querySelector('.success-container');
            const colors = ['#000000', '#424242', '#616161', '#757575'];
            
            for (let i = 0; i < 50; i++) {
                const confetti = document.createElement('div');
                confetti.className = 'confetti';
                confetti.style.left = Math.random() * 100 + '%';
                confetti.style.backgroundColor = colors[Math.floor(Math.random() * colors.length)];
                confetti.style.width = (Math.random() * 8 + 4) + 'px';
                confetti.style.height = confetti.style.width;
                
                const animationDuration = Math.random() * 3 + 2;
                const animationDelay = Math.random() * 2;
                
                confetti.style.animation = `confettiFall ${animationDuration}s ease-out ${animationDelay}s forwards`;
                
                successContainer.appendChild(confetti);
            }
        }

        function animateTimeline() {
            const steps = document.querySelectorAll('.status-step');
            
            steps.forEach((step, index) => {
                if (index > 0) { // Skip the first step (already completed)
                    setTimeout(() => {
                        step.classList.add('completed');
                    }, index * 1000);
                }
            });
        }

        // Add loading animation to buttons if needed
        document.querySelectorAll('.btn').forEach(button => {
            button.addEventListener('click', function(e) {
                if (this.href === '#' || this.getAttribute('onclick')) {
                    this.classList.add('btn-loading');
                    this.disabled = true;
                }
            });
        });
    </script>
</body>
</html>