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

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $customer_id = $_SESSION['user_id'];
    $special_instructions = $_POST['special_instructions'] ?? '';
    $location = $_POST['location'] ?? '';
    
    // Validate location
    if (empty($location)) {
        $error = "Please select your location in Mabini, Batangas";
    } else {
        // Get cart items from form data
        $cart_data = json_decode($_POST['cart_data'], true);
        
        if ($cart_data && count($cart_data) > 0) {
            try {
                $pdo->beginTransaction();
                
                // Calculate total and revenue (revenue is 70% of total for profit calculation)
                $total = 0;
                foreach ($cart_data as $item) {
                    $total += $item['price'] * $item['quantity'];
                }
                
                // Revenue generated is the total amount (for simplicity, we'll use total as revenue)
                // In a real scenario, you might calculate profit differently
                $revenue_generated = $total;
                
                // Create order with revenue_generated and location
                $order_query = "INSERT INTO orders (customer_id, total_amount, revenue_generated, special_instructions, location, status, payment_status) 
                               VALUES (?, ?, ?, ?, ?, 'pending', 'paid')";
                $order_stmt = $pdo->prepare($order_query);
                $order_stmt->execute([$customer_id, $total, $revenue_generated, $special_instructions, $location]);
                
                $order_id = $pdo->lastInsertId();
                
                // Add order items
                $item_query = "INSERT INTO order_items (order_id, menu_item_id, quantity, unit_price, customization) 
                              VALUES (?, ?, ?, ?, ?)";
                $item_stmt = $pdo->prepare($item_query);
                
                foreach ($cart_data as $item) {
                    $item_stmt->execute([
                        $order_id,
                        $item['id'],
                        $item['quantity'],
                        $item['price'],
                        $item['customization'] ?? ''
                    ]);
                }
                
                $pdo->commit();
                
                // Clear cart and redirect to success page
                echo "<script>
                    localStorage.removeItem('cart');
                    window.location.href = 'order_success.php?order_id=' + $order_id;
                </script>";
                exit();
                
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = "Order failed: " . $e->getMessage();
            }
        } else {
            $error = "Your cart is empty!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - BanilaKondensada</title>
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

        /* Checkout Container */
        .checkout-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 3rem;
            margin-top: 2rem;
        }

        .order-summary, .checkout-form {
            background: var(--white);
            padding: 2.5rem;
            border-radius: 20px;
            box-shadow: var(--shadow);
            transition: var(--transition);
            border: 1px solid var(--gray-200);
            animation: fadeIn 0.8s ease-out;
        }

        .order-summary:hover, .checkout-form:hover {
            box-shadow: var(--shadow-lg);
            transform: translateY(-5px);
        }

        .order-summary h3, .checkout-form h3 {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            color: var(--black);
            padding-bottom: 0.75rem;
            border-bottom: 2px solid var(--gray-200);
        }

        .checkout-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1.25rem 0;
            border-bottom: 1px solid var(--gray-200);
            transition: var(--transition);
        }

        .checkout-item:hover {
            background: var(--gray-50);
            padding-left: 1rem;
            padding-right: 1rem;
            margin: 0 -1rem;
            border-radius: 8px;
        }

        .checkout-item-info {
            flex: 1;
        }

        .checkout-item-name {
            font-weight: 600;
            color: var(--black);
            margin-bottom: 0.25rem;
        }

        .checkout-item-details {
            color: var(--gray-600);
            font-size: 0.9rem;
        }

        .checkout-item-price {
            font-weight: 700;
            color: var(--black);
        }

        .order-total {
            font-size: 1.5rem;
            font-weight: 800;
            text-align: right;
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 3px solid var(--black);
            color: var(--black);
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.75rem;
            font-weight: 600;
            color: var(--gray-800);
        }

        .form-group textarea {
            width: 100%;
            padding: 14px 16px;
            border: 1px solid var(--gray-300);
            border-radius: 12px;
            resize: vertical;
            font-family: inherit;
            font-size: 1rem;
            transition: var(--transition);
            background: var(--white);
            color: var(--gray-900);
        }

        .form-group textarea:focus {
            outline: none;
            border-color: var(--gray-600);
            box-shadow: 0 0 0 3px rgba(0, 0, 0, 0.05);
        }

        .error {
            background: var(--gray-100);
            color: var(--gray-800);
            padding: 1.25rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            border-left: 4px solid var(--gray-500);
            font-weight: 600;
            animation: slideInFromTop 0.5s ease-out;
            box-shadow: var(--shadow);
        }

        .empty-cart {
            text-align: center;
            padding: 3rem;
            color: var(--gray-500);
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

        @keyframes slideInFromTop {
            from { transform: translateY(-20px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .checkout-container {
                grid-template-columns: 1fr;
                gap: 2rem;
            }
            
            .navbar {
                padding: 1rem;
            }
            
            .nav-links {
                gap: 1rem;
            }
            
            .order-summary, .checkout-form {
                padding: 1.5rem;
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
                <li><a href="menu.php">Menu</a></li>
                <li><a href="orders.php">My Orders</a></li>
                <li><a href="../logout.php">Logout (<?php echo $_SESSION['username']; ?>)</a></li>
            </ul>
        </nav>
    </header>

    <main>
        <div class="container">
            <h1 style="font-size: 2.25rem; font-weight: 800; color: var(--black); margin-bottom: 0.5rem; animation: fadeIn 0.8s ease-out;">
                Checkout
            </h1>
            <p style="color: var(--gray-600); margin-bottom: 2rem; animation: fadeIn 0.8s ease-out 0.2s both;">
                Review your order and complete your purchase
            </p>
            
            <?php if (isset($error)): ?>
                <div class="error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <div class="checkout-container">
                <div class="order-summary">
                    <h3>Order Summary</h3>
                    <div id="checkout-items">
                        <!-- Items will be populated by JavaScript -->
                    </div>
                    <div class="order-total">
                        Total: ₱<span id="checkout-total">0.00</span>
                    </div>
                </div>
                
                <div class="checkout-form">
                    <h3>Order Information</h3>
                    <form method="POST" id="checkout-form">
                        <input type="hidden" name="cart_data" id="cart-data">

                        <div class="form-group">
                            <label for="location">
                                <i class="fas fa-map-marker-alt"></i> Delivery Location (Mabini, Batangas) *
                            </label>
                            <select name="location" id="location" required style="width: 100%; padding: 14px 16px; border: 1px solid #E0E0E0; border-radius: 12px; font-family: inherit; font-size: 1rem; background: #FFFFFF; color: #212121;">
                                <option value="">Select your barangay</option>
                                <option value="Anilao">Anilao</option>
                                <option value="Anilao Proper">Anilao Proper</option>
                                <option value="Bagalangit">Bagalangit</option>
                                <option value="Bulacan">Bulacan</option>
                                <option value="Calamias">Calamias</option>
                                <option value="Estrella">Estrella</option>
                                <option value="Gasang">Gasang</option>
                                <option value="Laurel">Laurel</option>
                                <option value="Ligaya">Ligaya</option>
                                <option value="Mainaga">Mainaga</option>
                                <option value="Mainit">Mainit</option>
                                <option value="Majuben">Majuben</option>
                                <option value="Malimatoc I">Malimatoc I</option>
                                <option value="Malimatoc II">Malimatoc II</option>
                                <option value="Nag-Iba">Nag-Iba</option>
                                <option value="Pilahan">Pilahan</option>
                                <option value="Poblacion">Poblacion</option>
                                <option value="San Francisco">San Francisco</option>
                                <option value="San Jose">San Jose</option>
                                <option value="San Juan">San Juan</option>
                                <option value="San Teodoro">San Teodoro</option>
                                <option value="Santa Mesa">Santa Mesa</option>
                                <option value="Santo Niño">Santo Niño</option>
                                <option value="Santo Tomas">Santo Tomas</option>
                                <option value="Solo">Solo</option>
                                <option value="Talaga">Talaga</option>
                                <option value="Talaga Proper">Talaga Proper</option>
                            </select>
                        </div>
                           
                        <div class="form-group">
                            <label for="special_instructions">
                                <i class="fas fa-sticky-note"></i> Special Instructions
                            </label>
                            <textarea name="special_instructions" id="special_instructions" rows="4" 
                                      placeholder="Any special requests, dietary restrictions, or preparation preferences..."></textarea>
                        </div>
                        
                        <button type="submit" class="btn btn-primary" style="width: 100%; padding: 16px;">
                            <i class="fas fa-shopping-bag"></i> Place Order
                        </button>
                    </form>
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
        // Load cart data on page load
        document.addEventListener('DOMContentLoaded', function() {
            const cart = JSON.parse(localStorage.getItem('cart')) || [];
            const checkoutItems = document.getElementById('checkout-items');
            const checkoutTotal = document.getElementById('checkout-total');
            const cartData = document.getElementById('cart-data');
            
            let total = 0;
            let html = '';
            
            if (cart.length === 0) {
                html = '<div class="empty-cart">Your cart is empty</div>';
            } else {
                cart.forEach((item, index) => {
                    const itemTotal = item.price * item.quantity;
                    total += itemTotal;
                    html += `
                        <div class="checkout-item">
                            <div class="checkout-item-info">
                                <div class="checkout-item-name">${item.name}</div>
                                <div class="checkout-item-details">
                                    Quantity: ${item.quantity}
                                    ${item.customization ? ` • ${item.customization}` : ''}
                                </div>
                            </div>
                            <div class="checkout-item-price">₱${itemTotal.toFixed(2)}</div>
                        </div>
                    `;
                });
            }
            
            checkoutItems.innerHTML = html;
            checkoutTotal.textContent = total.toFixed(2);
            cartData.value = JSON.stringify(cart);

            // Add animation to checkout items
            const checkoutItemElements = document.querySelectorAll('.checkout-item');
            checkoutItemElements.forEach((item, index) => {
                item.style.animationDelay = `${index * 0.1}s`;
                item.style.animation = 'fadeIn 0.6s ease-out both';
            });
        });

        // Form submission loading animation
        document.getElementById('checkout-form').addEventListener('submit', function() {
            const submitBtn = this.querySelector('button[type="submit"]');
            submitBtn.classList.add('btn-loading');
            submitBtn.disabled = true;
        });

        // Auto-hide error message after 5 seconds
        setTimeout(function() {
            const error = document.querySelector('.error');
            if (error) {
                error.style.opacity = '0';
                error.style.transform = 'translateY(-10px)';
                setTimeout(() => {
                    error.style.display = 'none';
                }, 300);
            }
        }, 5000);
    </script>
</body>
</html>