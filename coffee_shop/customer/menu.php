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

// Get categories and menu items
$categories = $pdo->query("SELECT * FROM categories")->fetchAll(PDO::FETCH_ASSOC);
$menu_items = $pdo->query("SELECT m.*, c.name as category_name FROM menu_items m 
                           LEFT JOIN categories c ON m.category_id = c.id 
                           WHERE m.is_available = 1")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu - BanilaKondensada</title>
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

        .cart-count {
            background: var(--black);
            color: var(--white);
            border-radius: 50%;
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.75rem;
            font-weight: 600;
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

        /* Menu Styles */
        .category-filter {
            display: flex;
            gap: 1rem;
            margin: 2rem 0;
            flex-wrap: wrap;
            animation: fadeIn 0.8s ease-out 0.2s both;
        }

        .filter-btn {
            padding: 0.75rem 1.5rem;
            border: 2px solid var(--black);
            background: transparent;
            color: var(--black);
            border-radius: 25px;
            cursor: pointer;
            transition: var(--transition);
            font-weight: 600;
            font-size: 0.9rem;
        }

        .filter-btn.active,
        .filter-btn:hover {
            background: var(--black);
            color: var(--white);
            transform: translateY(-2px);
            box-shadow: var(--shadow);
        }

        .menu-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 2rem;
            margin-top: 2rem;
        }

        .menu-item {
            background: var(--white);
            border-radius: 20px;
            overflow: hidden;
            box-shadow: var(--shadow);
            transition: var(--transition);
            border: 1px solid var(--gray-200);
            animation: fadeIn 0.8s ease-out;
        }

        .menu-item:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-lg);
        }

        .menu-item-image {
            height: 220px;
            overflow: hidden;
            background: var(--gray-100);
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }

        .menu-item-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: var(--transition-slow);
        }

        .menu-item:hover .menu-item-image img {
            transform: scale(1.05);
        }

        .menu-item-content {
            padding: 1.75rem;
        }

        .menu-item-content h3 {
            margin-bottom: 0.75rem;
            color: var(--black);
            font-size: 1.25rem;
            font-weight: 700;
        }

        .description {
            color: var(--gray-600);
            margin-bottom: 1rem;
            line-height: 1.5;
        }

        .price {
            font-size: 1.3rem;
            font-weight: 800;
            color: var(--black);
            margin-bottom: 1.25rem;
        }

        /* Cart Sidebar */
        .cart-sidebar {
            position: fixed;
            right: -400px;
            top: 0;
            width: 400px;
            height: 100vh;
            background: var(--white);
            box-shadow: var(--shadow-lg);
            transition: var(--transition-slow);
            z-index: 1001;
            display: flex;
            flex-direction: column;
        }

        .cart-sidebar.active {
            right: 0;
        }

        .cart-header {
            padding: 1.75rem;
            border-bottom: 1px solid var(--gray-200);
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: var(--black);
            color: var(--white);
        }

        .cart-header h3 {
            font-size: 1.25rem;
            font-weight: 700;
        }

        .close-cart {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--white);
            transition: var(--transition);
        }

        .close-cart:hover {
            transform: scale(1.1);
        }

        .cart-items {
            padding: 1.25rem;
            height: calc(100vh - 200px);
            overflow-y: auto;
            flex: 1;
        }

        .cart-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1.25rem;
            border-bottom: 1px solid var(--gray-200);
            transition: var(--transition);
            border-radius: 12px;
            margin-bottom: 0.75rem;
        }

        .cart-item:hover {
            background: var(--gray-50);
            transform: translateX(-5px);
        }

        .cart-item-info {
            flex: 1;
        }

        .cart-item-info h4 {
            margin-bottom: 0.5rem;
            color: var(--black);
            font-weight: 600;
        }

        .cart-item-price {
            color: var(--gray-600);
            font-size: 0.9rem;
        }

        .customization {
            color: var(--gray-500);
            font-size: 0.85rem;
            margin-top: 0.25rem;
            font-style: italic;
        }

        .cart-item-actions {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .btn-quantity {
            background: var(--gray-200);
            border: none;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
        }

        .btn-quantity:hover {
            background: var(--gray-300);
            transform: scale(1.1);
        }

        .btn-remove {
            background: var(--gray-400);
            color: var(--white);
            border: none;
            width: 28px;
            height: 28px;
            border-radius: 50%;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
        }

        .btn-remove:hover {
            background: var(--gray-600);
            transform: scale(1.1);
        }

        .cart-footer {
            padding: 1.75rem;
            border-top: 1px solid var(--gray-200);
            background: var(--white);
        }

        .cart-total {
            font-size: 1.3rem;
            font-weight: 800;
            margin-bottom: 1.25rem;
            color: var(--black);
            display: flex;
            justify-content: space-between;
        }

        .empty-cart {
            text-align: center;
            color: var(--gray-500);
            padding: 3rem;
            font-style: italic;
        }

        .image-placeholder {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3.5rem;
            color: var(--gray-400);
            transition: var(--transition);
        }

        .menu-item:hover .image-placeholder {
            color: var(--gray-600);
            transform: scale(1.05);
        }

        /* Overlay for cart */
        .cart-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            opacity: 0;
            visibility: hidden;
            transition: var(--transition);
        }

        .cart-overlay.active {
            opacity: 1;
            visibility: visible;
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

        /* Responsive Design */
        @media (max-width: 768px) {
            .navbar {
                padding: 1rem;
            }
            
            .nav-links {
                gap: 1rem;
            }
            
            .cart-sidebar {
                width: 100%;
                right: -100%;
            }
            
            .menu-grid {
                grid-template-columns: 1fr;
                gap: 1.5rem;
            }
            
            .category-filter {
                justify-content: center;
            }
            
            main {
                margin-top: 80px;
                padding: 1rem 0;
            }
        }

        /* Scrollbar Styling */
        .cart-items::-webkit-scrollbar {
            width: 6px;
        }

        .cart-items::-webkit-scrollbar-track {
            background: var(--gray-100);
            border-radius: 10px;
        }

        .cart-items::-webkit-scrollbar-thumb {
            background: var(--gray-400);
            border-radius: 10px;
        }

        .cart-items::-webkit-scrollbar-thumb:hover {
            background: var(--gray-500);
        }

        /* Notification */
        .notification {
            position: fixed;
            top: 100px;
            right: 20px;
            background: var(--black);
            color: var(--white);
            padding: 1rem 2rem;
            border-radius: 10px;
            z-index: 1003;
            box-shadow: var(--shadow-lg);
            animation: slideInFromTop 0.5s ease-out;
        }

        @keyframes slideInFromTop {
            from { transform: translateY(-20px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
    </style>
</head>
<body>
    <!-- Cart Overlay -->
    <div class="cart-overlay" id="cart-overlay"></div>

    <header>
        <nav class="navbar">
            <div class="logo">
                <i class="fas fa-mug-hot"></i>
                BanilaKondensada
            </div>
            <ul class="nav-links">
                <li><a href="menu.php" style="color: var(--black); background: var(--gray-100);">
                    <i class="fas fa-utensils"></i> Menu
                </a></li>
                <li><a href="orders.php">
                    <i class="fas fa-receipt"></i> My Orders
                </a></li>
                <li><a href="#" id="cart-toggle">
                    <i class="fas fa-shopping-cart"></i> Cart 
                    <span class="cart-count" id="cart-count">0</span>
                </a></li>
                <li><a href="../logout.php">
                    <i class="fas fa-sign-out-alt"></i> Logout (<?php echo $_SESSION['username']; ?>)
                </a></li>
            </ul>
        </nav>
    </header>

    <main>
        <div class="container">
            <h1 style="font-size: 2.25rem; font-weight: 800; color: var(--black); margin-bottom: 0.5rem; animation: fadeIn 0.8s ease-out;">
                Our Menu
            </h1>
            <p style="color: var(--gray-600); margin-bottom: 2rem; animation: fadeIn 0.8s ease-out 0.2s both;">
                Discover our carefully crafted selection of coffee and treats
            </p>
            
            <!-- Category Filter -->
            <div class="category-filter">
                <button class="filter-btn active" data-category="all">All Items</button>
                <?php foreach ($categories as $category): ?>
                    <button class="filter-btn" data-category="<?php echo $category['id']; ?>">
                        <?php echo htmlspecialchars($category['name']); ?>
                    </button>
                <?php endforeach; ?>
            </div>

            <!-- Menu Grid -->
            <div class="menu-grid">
                <?php foreach ($menu_items as $item): ?>
                    <div class="menu-item" data-category="<?php echo $item['category_id']; ?>">
                        <div class="menu-item-image">
                            <?php if (!empty($item['image_url'])): ?>
                                <img src="<?php echo $item['image_url']; ?>" 
                                     alt="<?php echo htmlspecialchars($item['name']); ?>"
                                     onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                <div class="image-placeholder" style="display: none;">
                                    <i class="fas fa-<?php 
                                        switch($item['category_id']) {
                                            case 1: echo 'coffee'; break;
                                            case 2: echo 'mug-hot'; break;
                                            case 3: echo 'cookie'; break;
                                            case 4: echo 'bread-slice'; break;
                                            default: echo 'utensils';
                                        }
                                    ?>"></i>
                                </div>
                            <?php else: ?>
                                <div class="image-placeholder">
                                    <i class="fas fa-<?php 
                                        switch($item['category_id']) {
                                            case 1: echo 'coffee'; break;
                                            case 2: echo 'mug-hot'; break;
                                            case 3: echo 'cookie'; break;
                                            case 4: echo 'bread-slice'; break;
                                            default: echo 'utensils';
                                        }
                                    ?>"></i>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="menu-item-content">
                            <h3><?php echo htmlspecialchars($item['name']); ?></h3>
                            <p class="description"><?php echo htmlspecialchars($item['description']); ?></p>
                            <p class="price">₱<?php echo number_format($item['price'], 2); ?></p>
                            <button class="btn btn-primary add-to-cart" 
                                    data-item-id="<?php echo $item['id']; ?>"
                                    data-item-name="<?php echo htmlspecialchars($item['name']); ?>"
                                    data-item-price="<?php echo $item['price']; ?>">
                                <i class="fas fa-plus"></i> Add to Cart
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </main>

    <!-- Cart Sidebar -->
    <div class="cart-sidebar">
        <div class="cart-header">
            <h3>Your Cart</h3>
            <button class="close-cart">&times;</button>
        </div>
        <div class="cart-items" id="cart-items">
            <!-- Cart items will be loaded here -->
        </div>
        <div class="cart-footer">
            <div class="cart-total">
                <span>Total:</span>
                <span>₱<span id="cart-total">0.00</span></span>
            </div>
            <a href="checkout.php" class="btn btn-primary" style="width: 100%;">
                <i class="fas fa-shopping-bag"></i> Proceed to Checkout
            </a>
        </div>
    </div>

    <footer>
        <div class="container">
            <p>&copy; 2024 BanilaKondensada Coffee Shop. All rights reserved.</p>
            <p style="color: var(--gray-400); margin-top: 0.5rem;">Contact: info@BanilaKondensada.com | (555) 123-4567</p>
        </div>
    </footer>

    <script>
        // Cart functionality
        class Cart {
            constructor() {
                this.items = JSON.parse(localStorage.getItem('cart')) || [];
                this.updateCartDisplay();
            }

            addItem(itemId, itemName, itemPrice, quantity = 1, customization = '') {
                const existingItem = this.items.find(item => item.id === itemId && item.customization === customization);
                
                if (existingItem) {
                    existingItem.quantity += quantity;
                } else {
                    this.items.push({
                        id: itemId,
                        name: itemName,
                        price: parseFloat(itemPrice),
                        quantity: quantity,
                        customization: customization
                    });
                }
                
                this.saveCart();
                this.updateCartDisplay();
                this.showNotification(`${itemName} added to cart!`);
            }

            removeItem(index) {
                const itemName = this.items[index].name;
                this.items.splice(index, 1);
                this.saveCart();
                this.updateCartDisplay();
                this.showNotification(`${itemName} removed from cart!`);
            }

            updateQuantity(index, quantity) {
                if (quantity <= 0) {
                    this.removeItem(index);
                    return;
                }
                this.items[index].quantity = quantity;
                this.saveCart();
                this.updateCartDisplay();
            }

            getTotal() {
                return this.items.reduce((total, item) => total + (item.price * item.quantity), 0);
            }

            getTotalCount() {
                return this.items.reduce((total, item) => total + item.quantity, 0);
            }

            saveCart() {
                localStorage.setItem('cart', JSON.stringify(this.items));
            }

            updateCartDisplay() {
                const cartItems = document.getElementById('cart-items');
                const cartTotal = document.getElementById('cart-total');
                const cartCount = document.getElementById('cart-count');

                if (cartItems) {
                    cartItems.innerHTML = this.items.length === 0 ? 
                        '<p class="empty-cart">Your cart is empty</p>' : 
                        this.items.map((item, index) => `
                            <div class="cart-item">
                                <div class="cart-item-info">
                                    <h4>${item.name}</h4>
                                    <p class="cart-item-price">₱${item.price.toFixed(2)} x ${item.quantity}</p>
                                    ${item.customization ? `<p class="customization">${item.customization}</p>` : ''}
                                </div>
                                <div class="cart-item-actions">
                                    <button class="btn-quantity" onclick="cart.updateQuantity(${index}, ${item.quantity - 1})">-</button>
                                    <span style="min-width: 20px; text-align: center; font-weight: 600;">${item.quantity}</span>
                                    <button class="btn-quantity" onclick="cart.updateQuantity(${index}, ${item.quantity + 1})">+</button>
                                    <button class="btn-remove" onclick="cart.removeItem(${index})">&times;</button>
                                </div>
                            </div>
                        `).join('');
                }

                if (cartTotal) {
                    cartTotal.textContent = this.getTotal().toFixed(2);
                }

                if (cartCount) {
                    cartCount.textContent = this.getTotalCount();
                }
            }

            showNotification(message) {
                // Remove existing notification
                const existingNotification = document.querySelector('.notification');
                if (existingNotification) {
                    existingNotification.remove();
                }

                const notification = document.createElement('div');
                notification.className = 'notification';
                notification.innerHTML = `
                    <i class="fas fa-check-circle" style="margin-right: 0.5rem;"></i>
                    ${message}
                `;
                
                document.body.appendChild(notification);
                
                setTimeout(() => {
                    notification.style.opacity = '0';
                    notification.style.transform = 'translateY(-20px)';
                    setTimeout(() => {
                        notification.remove();
                    }, 300);
                }, 3000);
            }
        }

        // Initialize cart
        const cart = new Cart();

        // DOM Content Loaded
        document.addEventListener('DOMContentLoaded', function() {
            // Menu filtering
            const filterButtons = document.querySelectorAll('.filter-btn');
            const menuItems = document.querySelectorAll('.menu-item');

            filterButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const category = this.getAttribute('data-category');
                    
                    // Update active button
                    filterButtons.forEach(btn => btn.classList.remove('active'));
                    this.classList.add('active');
                    
                    // Filter items with animation
                    menuItems.forEach(item => {
                        if (category === 'all' || item.getAttribute('data-category') === category) {
                            item.style.display = 'block';
                            setTimeout(() => {
                                item.style.opacity = '1';
                                item.style.transform = 'translateY(0)';
                            }, 50);
                        } else {
                            item.style.opacity = '0';
                            item.style.transform = 'translateY(20px)';
                            setTimeout(() => {
                                item.style.display = 'none';
                            }, 300);
                        }
                    });
                });
            });

            // Add to cart functionality
            document.querySelectorAll('.add-to-cart').forEach(button => {
                button.addEventListener('click', function() {
                    const itemId = this.getAttribute('data-item-id');
                    const itemName = this.getAttribute('data-item-name');
                    const itemPrice = this.getAttribute('data-item-price');
                    
                    // Add animation to button
                    this.style.animation = 'pulse 0.5s ease';
                    setTimeout(() => {
                        this.style.animation = '';
                    }, 500);
                    
                    cart.addItem(itemId, itemName, itemPrice);
                });
            });

            // Cart toggle functionality
            const cartToggle = document.getElementById('cart-toggle');
            const cartSidebar = document.querySelector('.cart-sidebar');
            const closeCart = document.querySelector('.close-cart');
            const cartOverlay = document.getElementById('cart-overlay');

            if (cartToggle && cartSidebar) {
                cartToggle.addEventListener('click', function(e) {
                    e.preventDefault();
                    cartSidebar.classList.add('active');
                    cartOverlay.classList.add('active');
                    document.body.style.overflow = 'hidden';
                });
            }

            if (closeCart && cartSidebar) {
                closeCart.addEventListener('click', function() {
                    cartSidebar.classList.remove('active');
                    cartOverlay.classList.remove('active');
                    document.body.style.overflow = '';
                });
            }

            if (cartOverlay) {
                cartOverlay.addEventListener('click', function() {
                    cartSidebar.classList.remove('active');
                    cartOverlay.classList.remove('active');
                    document.body.style.overflow = '';
                });
            }

            // Add staggered animation to menu items
            const menuItemElements = document.querySelectorAll('.menu-item');
            menuItemElements.forEach((item, index) => {
                item.style.animationDelay = `${index * 0.1}s`;
            });
        });
    </script>
</body>
</html>