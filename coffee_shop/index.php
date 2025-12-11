<?php
session_start();

// Simple database configuration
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

// Handle login
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['login'])) {
    $username = $_POST['username'];
    $password = $_POST['password'];
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        
        switch($user['role']) {
            case 'admin':
                header("Location: admin/dashboard.php");
                break;
            case 'staff':
                header("Location: staff/dashboard.php");
                break;
            default:
                header("Location: customer/menu.php");
        }
        exit();
    } else {
        $error = "Invalid credentials!";
    }
}

// Get featured products for homepage
$featured_products = $pdo->query("SELECT * FROM menu_items WHERE is_available = 1 LIMIT 3")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BanilaKondensada - Modern Coffee Shop</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <style>
        :root {
            --primary: #000000;
            --secondary: #333333;
            --accent: #666666;
            --dark: #111111;
            --light: #f8f8f8;
            --white: #ffffff;
            --black: #000000;
            --gray-50: #fafafa;
            --gray-100: #f5f5f5;
            --gray-200: #e5e5e5;
            --gray-300: #d4d4d4;
            --gray-400: #a3a3a3;
            --gray-500: #737373;
            --gray-600: #525252;
            --gray-700: #404040;
            --gray-800: #262626;
            --gray-900: #171717;
            --shadow: 0 8px 30px rgba(0,0,0,0.08);
            --shadow-lg: 0 20px 50px rgba(0,0,0,0.12);
            --gradient: linear-gradient(135deg, #000000 0%, #333333 100%);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: var(--gray-800);
            background: var(--white);
            overflow-x: hidden;
            font-weight: 400;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        /* Modern Header */
        header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            box-shadow: var(--shadow);
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 1000;
            transition: all 0.3s ease;
            border-bottom: 1px solid var(--gray-200);
        }

        .navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1.2rem 2rem;
        }

        .logo {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--black);
            display: flex;
            align-items: center;
            gap: 0.5rem;
            letter-spacing: -0.5px;
        }

        .nav-links {
            display: flex;
            list-style: none;
            gap: 2.5rem;
            align-items: center;
        }

        .nav-links a {
            text-decoration: none;
            color: var(--gray-700);
            font-weight: 500;
            font-size: 1rem;
            transition: all 0.3s ease;
            position: relative;
        }

        .nav-links a:hover {
            color: var(--black);
        }

        .nav-links a::after {
            content: '';
            position: absolute;
            width: 0;
            height: 2px;
            bottom: -5px;
            left: 0;
            background: var(--black);
            transition: width 0.3s ease;
        }

        .nav-links a:hover::after {
            width: 100%;
        }

        /* Modern Hero Section */
        .hero {
            background: linear-gradient(135deg, rgba(0,0,0,0.9) 0%, rgba(51,51,51,0.9) 100%), 
                        url('https://images.unsplash.com/photo-1501339847302-ac426a4a7cbb?ixlib=rb-4.0.3&auto=format&fit=crop&w=2000&q=80');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            color: var(--white);
            margin-top: 0;
            position: relative;
            overflow: hidden;
        }

        .hero-content {
            position: relative;
            z-index: 2;
            max-width: 800px;
        }

        .hero-content h1 {
            font-size: 4rem;
            margin-bottom: 1.5rem;
            font-weight: 700;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
            animation: fadeInUp 1s ease;
            letter-spacing: -1px;
            line-height: 1.1;
        }

        .hero-content p {
            font-size: 1.3rem;
            margin-bottom: 2.5rem;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.3);
            animation: fadeInUp 1s ease 0.2s both;
            color: var(--gray-300);
            font-weight: 400;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Modern Button Styles */
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 15px 35px;
            border: none;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .btn-primary {
            background: var(--black);
            color: var(--white);
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.3);
            background: var(--gray-800);
        }

        .btn-secondary {
            background: transparent;
            color: var(--white);
            border: 2px solid var(--white);
        }

        .btn-secondary:hover {
            background: var(--white);
            color: var(--black);
        }

        /* Featured Products */
        .featured-products {
            padding: 6rem 0;
            background: var(--white);
        }

        .section-title {
            text-align: center;
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 3rem;
            color: var(--black);
            letter-spacing: -1px;
        }

        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 2.5rem;
            margin-top: 3rem;
        }

        .product-card {
            background: var(--white);
            border-radius: 16px;
            overflow: hidden;
            box-shadow: var(--shadow);
            transition: all 0.3s ease;
            position: relative;
            border: 1px solid var(--gray-200);
        }

        .product-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-lg);
        }

        .product-image {
            height: 250px;
            overflow: hidden;
            position: relative;
            background: var(--gray-100);
        }

        .product-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s ease;
        }

        .product-card:hover .product-image img {
            transform: scale(1.05);
        }

        .product-badge {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background: var(--black);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .product-content {
            padding: 1.5rem;
        }

        .product-title {
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: var(--black);
        }

        .product-description {
            color: var(--gray-600);
            margin-bottom: 1rem;
            line-height: 1.5;
            font-size: 0.95rem;
        }

        .product-price {
            font-size: 1.4rem;
            font-weight: 700;
            color: var(--black);
            margin-bottom: 1rem;
        }

        /* Features Section */
        .features {
            padding: 6rem 0;
            background: var(--gray-50);
        }

        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 2.5rem;
        }

        .feature-card {
            background: var(--white);
            padding: 3rem 2rem;
            border-radius: 16px;
            text-align: center;
            box-shadow: var(--shadow);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            border: 1px solid var(--gray-200);
        }

        .feature-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--black);
        }

        .feature-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .feature-icon {
            width: 80px;
            height: 80px;
            background: var(--black);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            font-size: 2rem;
            color: var(--white);
        }

        .feature-card h3 {
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 1rem;
            color: var(--black);
        }

        .feature-card p {
            color: var(--gray-600);
            line-height: 1.6;
        }

        /* Map Section */
        .map-section {
            padding: 6rem 0;
            background: var(--white);
        }

        .map-container {
            background: var(--white);
            border-radius: 16px;
            overflow: hidden;
            box-shadow: var(--shadow);
            margin-top: 2rem;
            border: 1px solid var(--gray-200);
        }

        #map {
            height: 500px;
            width: 100%;
            border-radius: 12px;
        }

        .map-info {
            margin-top: 2rem;
            text-align: center;
        }

        .map-info h3 {
            font-size: 1.5rem;
            margin-bottom: 1rem;
            color: var(--black);
            font-weight: 600;
        }

        .address-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            margin-top: 2rem;
        }

        .address-card {
            background: var(--gray-50);
            padding: 2rem;
            border-radius: 12px;
            text-align: center;
            border-left: 4px solid var(--black);
        }

        .address-card i {
            font-size: 2rem;
            color: var(--black);
            margin-bottom: 1rem;
        }

        .address-card h4 {
            font-size: 1.1rem;
            margin-bottom: 0.5rem;
            color: var(--black);
            font-weight: 600;
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 2000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            backdrop-filter: blur(5px);
        }

        .modal-content {
            background-color: var(--white);
            margin: 10% auto;
            padding: 3rem;
            border-radius: 20px;
            width: 90%;
            max-width: 450px;
            position: relative;
            box-shadow: var(--shadow-lg);
            animation: modalSlideIn 0.3s ease;
            border: 1px solid var(--gray-200);
        }

        @keyframes modalSlideIn {
            from {
                opacity: 0;
                transform: translateY(-50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .close {
            position: absolute;
            right: 1.5rem;
            top: 1.5rem;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--gray-500);
            transition: color 0.3s ease;
        }

        .close:hover {
            color: var(--black);
        }

        .error {
            color: #dc2626;
            margin-bottom: 1rem;
            padding: 1rem;
            background: #fef2f2;
            border-radius: 10px;
            border-left: 4px solid #dc2626;
            font-size: 0.9rem;
        }

        input[type="text"], input[type="password"] {
            width: 100%;
            padding: 15px;
            margin: 10px 0;
            border: 2px solid var(--gray-300);
            border-radius: 10px;
            font-size: 1rem;
            transition: border-color 0.3s ease;
            background: var(--white);
            color: var(--gray-800);
        }

        input[type="text"]:focus, input[type="password"]:focus {
            outline: none;
            border-color: var(--black);
        }

        /* Footer */
        footer {
            background: var(--black);
            color: var(--white);
            padding: 4rem 0 2rem;
        }

        .footer-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 3rem;
            margin-bottom: 2rem;
        }

        .footer-section h3 {
            font-size: 1.3rem;
            margin-bottom: 1.5rem;
            color: var(--white);
            font-weight: 600;
        }

        .social-links {
            display: flex;
            gap: 1rem;
            margin-top: 1rem;
        }

        .social-link {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            color: var(--white);
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .social-link:hover {
            background: var(--white);
            color: var(--black);
            transform: translateY(-3px);
        }

        .footer-bottom {
            text-align: center;
            padding-top: 2rem;
            border-top: 1px solid rgba(255,255,255,0.1);
            color: var(--gray-400);
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .navbar {
                flex-direction: column;
                gap: 1rem;
            }

            .nav-links {
                gap: 1.5rem;
            }

            .hero-content h1 {
                font-size: 2.5rem;
            }

            .hero-content p {
                font-size: 1.1rem;
            }

            .products-grid {
                grid-template-columns: 1fr;
            }

            #map {
                height: 300px;
            }

            .address-details {
                grid-template-columns: 1fr;
            }
            
            .section-title {
                font-size: 2rem;
            }
        }

        /* Demo Accounts Styling */
        .demo-accounts {
            background: var(--gray-50);
            border: 1px solid var(--gray-200);
            border-radius: 12px;
            padding: 1.5rem;
            margin-top: 2rem;
        }

        .demo-accounts h4 {
            color: var(--black);
            margin-bottom: 1rem;
            text-align: center;
            font-weight: 600;
        }

        .demo-account {
            background: var(--white);
            padding: 0.75rem;
            margin: 0.5rem 0;
            border-radius: 8px;
            border-left: 4px solid var(--black);
            font-size: 0.9rem;
        }
    </style>
</head>
<body>
    <!-- Modern Header -->
    <header>
        <nav class="navbar">
            <div class="logo">
                <i class="fas fa-mug-hot"></i>
                BanilaKondensada
            </div>
            <ul class="nav-links">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <li><a href="customer/menu.php">Menu</a></li>
                    <li><a href="customer/orders.php">My Orders</a></li>
                    <li><a href="customer/cart.php">
                        <i class="fas fa-shopping-cart"></i> Cart
                    </a></li>
                    <li><a href="logout.php">
                        <i class="fas fa-sign-out-alt"></i> <?php echo $_SESSION['username']; ?>
                    </a></li>
                <?php else: ?>
                    <li><a href="index.php">Home</a></li>
                    <li><a href="#location">Location</a></li>
                    <li><a href="#" id="login-btn">
                        <i class="fas fa-sign-in-alt"></i> Login
                    </a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </header>

    <!-- Modern Hero Section -->
    <section class="hero">
        <div class="hero-content">
            <h1>Experience Premium Coffee</h1>
            <p>Freshly roasted beans from Batangas, crafted with passion and precision</p>
            <div style="display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap;">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="customer/menu.php" class="btn btn-primary">
                        <i class="fas fa-shopping-bag"></i> Order Now
                    </a>
                <?php else: ?>
                    <a href="#" id="order-now-btn" class="btn btn-primary">
                        <i class="fas fa-shopping-bag"></i> Order Now
                    </a>
                    <a href="#" id="login-hero-btn" class="btn btn-secondary">
                        <i class="fas fa-user"></i> Create Account
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Featured Products -->
    <section class="featured-products">
        <div class="container">
            <h2 class="section-title">Featured Brews</h2>
            <div class="products-grid">
                <?php foreach ($featured_products as $product): ?>
                    <div class="product-card">
                        <div class="product-image">
                            <?php if (!empty($product['image_url'])): ?>
                                <img src="<?php echo $product['image_url']; ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                            <?php else: ?>
                                <div style="background: var(--gray-200); width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; color: var(--gray-600); font-size: 3rem;">
                                    <i class="fas fa-mug-hot"></i>
                                </div>
                            <?php endif; ?>
                            <div class="product-badge">Bestseller</div>
                        </div>
                        <div class="product-content">
                            <h3 class="product-title"><?php echo htmlspecialchars($product['name']); ?></h3>
                            <p class="product-description"><?php echo htmlspecialchars($product['description']); ?></p>
                            <div class="product-price">₱<?php echo number_format($product['price'], 2); ?></div>
                            <?php if (isset($_SESSION['user_id'])): ?>
                                <a href="customer/menu.php" class="btn btn-primary" style="padding: 12px 25px; font-size: 0.9rem;">
                                    <i class="fas fa-plus"></i> Add to Cart
                                </a>
                            <?php else: ?>
                                <a href="#" class="btn btn-primary" style="padding: 12px 25px; font-size: 0.9rem;" onclick="document.getElementById('loginModal').style.display='block'">
                                    <i class="fas fa-plus"></i> Add to Cart
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features">
        <div class="container">
            <h2 class="section-title">Why Choose BanilaKondensada?</h2>
            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-seedling"></i>
                    </div>
                    <h3>Premium Batangas Beans</h3>
                    <p>100% authentic Barako and Arabica beans sourced directly from local Batangas farmers</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-bolt"></i>
                    </div>
                    <h3>Fast Delivery</h3>
                    <p>Quick 30-minute delivery within Mabini, Batangas. Fresh coffee delivered to your doorstep</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-award"></i>
                    </div>
                    <h3>Quality Guaranteed</h3>
                    <p>Every batch is carefully roasted and tested to ensure premium quality and taste</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-heart"></i>
                    </div>
                    <h3>Support Local</h3>
                    <p>Your purchase supports Batangas coffee farmers and their communities</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Map Section -->
    <section class="map-section" id="location">
        <div class="container">
            <h2 class="section-title">Visit Our Location</h2>
            <div class="map-container">
                <div id="map"></div>
            </div>
            <div class="map-info">
                <h3>BanilaKondensada - Mabini Branch</h3>
                <div class="address-details">
                    <div class="address-card">
                        <i class="fas fa-map-marker-alt"></i>
                        <h4>Address</h4>
                        <p>Malimatoc 1, Mabini<br>Batangas 4202<br>Coordinates: 13.7536, 120.9411</p>
                    </div>
                    <div class="address-card">
                        <i class="fas fa-clock"></i>
                        <h4>Opening Hours</h4>
                        <p>Monday - Sunday<br>7:00 AM - 9:00 PM</p>
                    </div>
                    <div class="address-card">
                        <i class="fas fa-phone"></i>
                        <h4>Contact</h4>
                        <p>(+63) 936 3819 649<br>info@banilakondensada.com</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Login Modal -->
    <div id="loginModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h2 style="margin-bottom: 1.5rem; text-align: center; color: var(--black); font-weight: 600;">Welcome Back</h2>
            <?php if (isset($error)) echo "<p class='error'>$error</p>"; ?>
            <form method="POST">
                <input type="text" name="username" placeholder="Enter your username" required>
                <input type="password" name="password" placeholder="Enter your password" required>
                <button type="submit" name="login" class="btn btn-primary" style="width: 100%; margin-top: 1rem;">
                    <i class="fas fa-sign-in-alt"></i> Login to Account
                </button>
            </form>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer>
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>BanilaKondensada</h3>
                    <p style="color: var(--gray-400);">Premium coffee experience from the heart of Batangas. Freshly roasted beans delivered to your doorstep.</p>
                    <div class="social-links">
                        <a href="https://www.facebook.com/profile.php?id=61583621647896" class="social-link facebook" target="_blank">
                            <i class="fab fa-facebook-f"></i>
                        </a>
                        <a href="https://www.instagram.com/banilakondensada_/" class="social-link instagram" target="_blank">
                            <i class="fab fa-instagram"></i>
                        </a>
                        <a href="https://www.tiktok.com/@.aldriiqn" class="social-link tiktok" target="_blank">
                            <i class="fab fa-tiktok"></i>
                        </a>
                    </div>
                </div>
                <div class="footer-section">
                    <h3>Quick Links</h3>
                    <ul style="list-style: none;">
                        <li><a href="index.php" style="color: var(--gray-400); text-decoration: none; transition: color 0.3s;">Home</a></li>
                        <li><a href="customer/menu.php" style="color: var(--gray-400); text-decoration: none; transition: color 0.3s;">Menu</a></li>
                        <li><a href="#location" style="color: var(--gray-400); text-decoration: none; transition: color 0.3s;">Location</a></li>
                        <li><a href="#" style="color: var(--gray-400); text-decoration: none; transition: color 0.3s;">About Us</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h3>Contact Info</h3>
                    <p style="color: var(--gray-400);"><i class="fas fa-map-marker-alt"></i> Malimatoc 1, Mabini, Batangas</p>
                    <p style="color: var(--gray-400);"><i class="fas fa-phone"></i> (+63) 936 3819 649</p>
                    <p style="color: var(--gray-400);"><i class="fas fa-envelope"></i> info@banilakondensada.com</p>
                    <p style="color: var(--gray-400);"><i class="fas fa-map-pin"></i> Coordinates: 13.7536, 120.9411</p>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2024 BanilaKondensada Coffee Shop. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        // Modal functionality
        const loginModal = document.getElementById('loginModal');
        const loginBtn = document.getElementById('login-btn');
        const orderNowBtn = document.getElementById('order-now-btn');
        const loginHeroBtn = document.getElementById('login-hero-btn');
        const closeModal = document.querySelector('.close');

        // Open modal functions
        if (loginBtn) {
            loginBtn.addEventListener('click', function(e) {
                e.preventDefault();
                loginModal.style.display = 'block';
            });
        }

        if (orderNowBtn) {
            orderNowBtn.addEventListener('click', function(e) {
                e.preventDefault();
                loginModal.style.display = 'block';
            });
        }

        if (loginHeroBtn) {
            loginHeroBtn.addEventListener('click', function(e) {
                e.preventDefault();
                loginModal.style.display = 'block';
            });
        }

        // Close modal
        if (closeModal) {
            closeModal.addEventListener('click', function() {
                loginModal.style.display = 'none';
            });
        }

        // Close modal when clicking outside
        window.addEventListener('click', function(event) {
            if (event.target === loginModal) {
                loginModal.style.display = 'none';
            }
        });

        // Header scroll effect
        window.addEventListener('scroll', function() {
            const header = document.querySelector('header');
            if (window.scrollY > 100) {
                header.style.background = 'rgba(255, 255, 255, 0.98)';
                header.style.boxShadow = '0 5px 20px rgba(0,0,0,0.1)';
            } else {
                header.style.background = 'rgba(255, 255, 255, 0.95)';
                header.style.boxShadow = 'var(--shadow)';
            }
        });

        // Auto-hide message after 5 seconds
        setTimeout(function() {
            const error = document.querySelector('.error');
            if (error) {
                error.style.display = 'none';
            }
        }, 5000);

        // Initialize Map
        function initMap() {
            // Exact coordinates for BanilaKondensada in Malimatoc 1, Mabini, Batangas
            const shopCoords = [13.717334, 120.905687];
            
            // Create map
            const map = L.map('map').setView(shopCoords, 15);

            // Add OpenStreetMap tiles
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
            }).addTo(map);

            // Add custom marker
            const coffeeIcon = L.divIcon({
                html: '<i class="fas fa-mug-hot" style="color: #000000; font-size: 24px;"></i>',
                iconSize: [30, 30],
                iconAnchor: [15, 30],
                className: 'coffee-marker'
            });

            // Add marker for coffee shop location
            const marker = L.marker(shopCoords, { icon: coffeeIcon }).addTo(map);
            
            // Add popup to marker
            marker.bindPopup(`
                <div style="text-align: center;">
                    <h3 style="margin: 0 0 10px 0; color: #000000; font-weight: 600;">BanilaKondensada</h3>
                    <p style="margin: 0; color: #666;">Malimatoc 1, Mabini, Batangas</p>
                    <p style="margin: 5px 0; color: #666;">Open: 7:00 AM - 9:00 PM</p>
                    <a href="https://www.google.com/maps?q=13.7536,120.9411" target="_blank" 
                       style="display: inline-block; background: #000000; color: white; padding: 8px 16px; border-radius: 6px; text-decoration: none; font-weight: 600; margin-top: 8px;">
                       <i class="fas fa-directions"></i> Get Directions
                    </a>
                    <p style="margin: 5px 0 0 0; font-size: 12px; color: #999;">Coordinates: 13.7536, 120.9411</p>
                </div>
            `).openPopup();

            // Add some styling to the map container
            map.getContainer().style.borderRadius = '12px';
        }

        // Initialize map when page loads
        document.addEventListener('DOMContentLoaded', function() {
            initMap();
        });
    </script>
</body>
</html>