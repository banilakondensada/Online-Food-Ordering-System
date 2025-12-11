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

// Handle form actions
$message = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_item'])) {
        // Add new menu item
        $name = $_POST['name'];
        $description = $_POST['description'];
        $price = $_POST['price'];
        $category_id = $_POST['category_id'];
        $is_available = isset($_POST['is_available']) ? 1 : 0;
        $image_url = $_POST['image_url'];

        $stmt = $pdo->prepare("INSERT INTO menu_items (name, description, price, category_id, is_available, image_url) VALUES (?, ?, ?, ?, ?, ?)");
        if ($stmt->execute([$name, $description, $price, $category_id, $is_available, $image_url])) {
            $message = "✅ Menu item added successfully!";
        } else {
            $message = "❌ Error adding menu item!";
        }
    } elseif (isset($_POST['update_item'])) {
        // Update menu item
        $id = $_POST['id'];
        $name = $_POST['name'];
        $description = $_POST['description'];
        $price = $_POST['price'];
        $category_id = $_POST['category_id'];
        $is_available = isset($_POST['is_available']) ? 1 : 0;
        $image_url = $_POST['image_url'];

        $stmt = $pdo->prepare("UPDATE menu_items SET name=?, description=?, price=?, category_id=?, is_available=?, image_url=? WHERE id=?");
        if ($stmt->execute([$name, $description, $price, $category_id, $is_available, $image_url, $id])) {
            $message = "✅ Menu item updated successfully!";
        } else {
            $message = "❌ Error updating menu item!";
        }
    } elseif (isset($_POST['delete_item'])) {
        // Delete menu item
        $id = $_POST['id'];
        $stmt = $pdo->prepare("DELETE FROM menu_items WHERE id=?");
        if ($stmt->execute([$id])) {
            $message = "✅ Menu item deleted successfully!";
        } else {
            $message = "❌ Error deleting menu item!";
        }
    }
}

// Get all menu items with category names
$menu_items = $pdo->query("
    SELECT m.*, c.name as category_name 
    FROM menu_items m 
    LEFT JOIN categories c ON m.category_id = c.id 
    ORDER BY m.category_id, m.name
")->fetchAll(PDO::FETCH_ASSOC);

// Get categories for dropdown
$categories = $pdo->query("SELECT * FROM categories")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu Management - BanilaKondensada</title>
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

        /* Management Container */
        .management-container {
            display: grid;
            grid-template-columns: 1fr 1.5fr;
            gap: 2.5rem;
            margin-top: 1rem;
            animation: fadeIn 0.8s ease-out 0.4s both;
        }

        .form-section, .list-section {
            background: var(--white);
            padding: 2.5rem;
            border-radius: 20px;
            box-shadow: var(--shadow);
            transition: var(--transition);
            border: 1px solid var(--gray-200);
        }

        .form-section:hover, .list-section:hover {
            box-shadow: var(--shadow-lg);
            transform: translateY(-5px);
        }

        .form-section h3, .list-section h3 {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            color: var(--black);
            padding-bottom: 0.75rem;
            border-bottom: 2px solid var(--gray-200);
        }

        .form-group {
            margin-bottom: 1.5rem;
            animation: fadeIn 0.6s ease-out;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.75rem;
            font-weight: 600;
            color: var(--gray-800);
            font-size: 0.95rem;
        }

        .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            padding: 14px 16px;
            border: 1px solid var(--gray-300);
            border-radius: 12px;
            font-size: 1rem;
            transition: var(--transition);
            background: var(--white);
            color: var(--gray-900);
        }

        .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
            outline: none;
            border-color: var(--gray-600);
            box-shadow: 0 0 0 3px rgba(0, 0, 0, 0.05);
        }

        .form-group textarea {
            height: 120px;
            resize: vertical;
            font-family: inherit;
        }

        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .checkbox-group input {
            width: auto;
            transform: scale(1.2);
        }

        /* Menu Items Table */
        .table-container {
            max-height: 600px;
            overflow-y: auto;
            border-radius: 12px;
            border: 1px solid var(--gray-200);
        }

        .menu-items-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 0;
        }

        .menu-items-table th, .menu-items-table td {
            padding: 1.25rem 1rem;
            text-align: left;
            border-bottom: 1px solid var(--gray-200);
            transition: var(--transition);
        }

        .menu-items-table th {
            background: var(--gray-50);
            font-weight: 700;
            color: var(--gray-800);
            position: sticky;
            top: 0;
            z-index: 10;
        }

        .menu-items-table tr {
            transition: var(--transition);
        }

        .menu-items-table tr:hover {
            background: var(--gray-50);
            transform: scale(1.01);
        }

        .menu-item-image {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
            transition: var(--transition);
        }

        .menu-item-image:hover {
            transform: scale(1.8);
            z-index: 5;
            position: relative;
            box-shadow: var(--shadow-lg);
        }

        .status-available {
            color: var(--gray-700);
            font-weight: 600;
            padding: 6px 12px;
            background: var(--gray-100);
            border-radius: 20px;
            font-size: 0.85rem;
            display: inline-block;
        }

        .status-unavailable {
            color: var(--gray-500);
            font-weight: 600;
            padding: 6px 12px;
            background: var(--gray-100);
            border-radius: 20px;
            font-size: 0.85rem;
            display: inline-block;
            text-decoration: line-through;
        }

        .btn-group {
            display: flex;
            gap: 0.5rem;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 10px 20px;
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

        .btn-sm {
            padding: 8px 16px;
            font-size: 0.85rem;
        }

        .btn-danger {
            background: var(--gray-200);
            color: var(--gray-800);
        }

        .btn-danger:hover {
            background: var(--gray-300);
            transform: translateY(-2px);
        }

        .message {
            padding: 1.25rem;
            margin-bottom: 1.5rem;
            border-radius: 12px;
            font-weight: 600;
            animation: slideInFromTop 0.5s ease-out;
            box-shadow: var(--shadow);
        }

        .success {
            background: var(--gray-100);
            color: var(--gray-800);
            border-left: 4px solid var(--gray-700);
        }

        .error {
            background: var(--gray-100);
            color: var(--gray-800);
            border-left: 4px solid var(--gray-500);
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
            
            .management-container {
                gap: 1.5rem;
            }
            
            .form-section, .list-section {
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

        /* Loading animation for form submission */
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
                <small>ADMIN PANEL</small>
            </div>
            <ul class="nav-links">
                <li><a href="dashboard.php">
                    <i class="fas fa-chart-line"></i> Dashboard
                </a></li>
                <li><a href="menu_management.php" class="active">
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
                <h1>Menu Management</h1>
                <div class="user-info">
                    <span>Welcome, <?php echo $_SESSION['username']; ?></span>
                    <div class="user-avatar">
                        <i class="fas fa-user"></i>
                    </div>
                </div>
            </div>

            <?php if ($message): ?>
                <div class="message <?php echo strpos($message, '✅') !== false ? 'success' : 'error'; ?>">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <div class="management-container">
                <!-- Add/Edit Form -->
                <div class="form-section">
                    <h3 id="form-title">Add New Menu Item</h3>
                    <form method="POST" id="menu-form">
                        <input type="hidden" name="id" id="item-id">
                        
                        <div class="form-group">
                            <label for="name">Item Name</label>
                            <input type="text" id="name" name="name" required>
                        </div>

                        <div class="form-group">
                            <label for="description">Description</label>
                            <textarea id="description" name="description" required></textarea>
                        </div>

                        <div class="form-group">
                            <label for="price">Price (₱)</label>
                            <input type="number" id="price" name="price" step="0.01" min="0" required>
                        </div>

                        <div class="form-group">
                            <label for="category_id">Category</label>
                            <select id="category_id" name="category_id" required>
                                <option value="">Select Category</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?php echo $category['id']; ?>"><?php echo htmlspecialchars($category['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="image_url">Image URL</label>
                            <input type="url" id="image_url" name="image_url" placeholder="https://example.com/image.jpg">
                        </div>

                        <div class="form-group">
                            <div class="checkbox-group">
                                <input type="checkbox" id="is_available" name="is_available" value="1" checked>
                                <label for="is_available">Available for ordering</label>
                            </div>
                        </div>

                        <button type="submit" name="add_item" id="submit-btn" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Add Menu Item
                        </button>
                        <button type="button" id="cancel-btn" class="btn btn-danger" style="display: none;">
                            <i class="fas fa-times"></i> Cancel Edit
                        </button>
                    </form>
                </div>

                <!-- Menu Items List -->
                <div class="list-section">
                    <h3>Current Menu Items</h3>
                    <div class="table-container">
                        <table class="menu-items-table">
                            <thead>
                                <tr>
                                    <th>Image</th>
                                    <th>Name</th>
                                    <th>Category</th>
                                    <th>Price</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($menu_items as $item): ?>
                                    <tr>
                                        <td>
                                            <?php if (!empty($item['image_url'])): ?>
                                                <img src="<?php echo $item['image_url']; ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" class="menu-item-image">
                                            <?php else: ?>
                                                <div style="width: 60px; height: 60px; background: var(--gray-200); display: flex; align-items: center; justify-content: center; border-radius: 8px; color: var(--gray-500);">
                                                    <i class="fas fa-utensils"></i>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($item['name']); ?></strong><br>
                                            <small style="color: var(--gray-600);"><?php echo htmlspecialchars($item['description']); ?></small>
                                        </td>
                                        <td><?php echo htmlspecialchars($item['category_name']); ?></td>
                                        <td style="font-weight: 600;">₱<?php echo number_format($item['price'], 2); ?></td>
                                        <td>
                                            <span class="<?php echo $item['is_available'] ? 'status-available' : 'status-unavailable'; ?>">
                                                <?php echo $item['is_available'] ? 'Available' : 'Unavailable'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="btn-group">
                                                <button class="btn btn-primary btn-sm" onclick="editItem(<?php echo htmlspecialchars(json_encode($item)); ?>)">
                                                    <i class="fas fa-edit"></i> Edit
                                                </button>
                                                <form method="POST" style="display: inline;">
                                                    <input type="hidden" name="id" value="<?php echo $item['id']; ?>">
                                                    <button type="submit" name="delete_item" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this item?')">
                                                        <i class="fas fa-trash"></i> Delete
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function editItem(item) {
            // Populate form with item data
            document.getElementById('item-id').value = item.id;
            document.getElementById('name').value = item.name;
            document.getElementById('description').value = item.description;
            document.getElementById('price').value = item.price;
            document.getElementById('category_id').value = item.category_id;
            document.getElementById('image_url').value = item.image_url || '';
            document.getElementById('is_available').checked = item.is_available == 1;
            
            // Change form to update mode
            document.getElementById('form-title').textContent = 'Edit Menu Item';
            document.getElementById('submit-btn').innerHTML = '<i class="fas fa-save"></i> Update Menu Item';
            document.getElementById('submit-btn').name = 'update_item';
            document.getElementById('cancel-btn').style.display = 'inline-flex';
            
            // Add animation to form
            document.querySelector('.form-section').style.animation = 'pulse 0.5s ease';
            setTimeout(() => {
                document.querySelector('.form-section').style.animation = '';
            }, 500);
            
            // Scroll to form
            document.querySelector('.form-section').scrollIntoView({ behavior: 'smooth', block: 'start' });
        }

        document.getElementById('cancel-btn').addEventListener('click', function() {
            resetForm();
        });

        function resetForm() {
            document.getElementById('menu-form').reset();
            document.getElementById('item-id').value = '';
            document.getElementById('form-title').textContent = 'Add New Menu Item';
            document.getElementById('submit-btn').innerHTML = '<i class="fas fa-plus"></i> Add Menu Item';
            document.getElementById('submit-btn').name = 'add_item';
            document.getElementById('cancel-btn').style.display = 'none';
        }

        // Form submission loading animation
        document.getElementById('menu-form').addEventListener('submit', function() {
            const submitBtn = document.getElementById('submit-btn');
            submitBtn.classList.add('btn-loading');
            submitBtn.disabled = true;
        });

        // Auto-hide message after 5 seconds
        setTimeout(function() {
            const message = document.querySelector('.message');
            if (message) {
                message.style.opacity = '0';
                message.style.transform = 'translateY(-10px)';
                setTimeout(() => {
                    message.style.display = 'none';
                }, 300);
            }
        }, 5000);

        // Add subtle animation to table rows on load
        document.addEventListener('DOMContentLoaded', function() {
            const tableRows = document.querySelectorAll('.menu-items-table tbody tr');
            tableRows.forEach((row, index) => {
                row.style.animationDelay = `${index * 0.05}s`;
                row.style.animation = 'slideIn 0.5s ease-out both';
            });
        });
    </script>
</body>
</html>