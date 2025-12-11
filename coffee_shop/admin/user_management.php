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
    if (isset($_POST['add_user'])) {
        // Add new user
        $username = $_POST['username'];
        $email = $_POST['email'];
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $role = $_POST['role'];

        $stmt = $pdo->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)");
        if ($stmt->execute([$username, $email, $password, $role])) {
            $message = "✅ User added successfully!";
        } else {
            $message = "❌ Error adding user! Username or email may already exist.";
        }
    } elseif (isset($_POST['update_user'])) {
        // Update user
        $id = $_POST['id'];
        $username = $_POST['username'];
        $email = $_POST['email'];
        $role = $_POST['role'];
        
        // Check if password is being updated
        if (!empty($_POST['password'])) {
            $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET username=?, email=?, password=?, role=? WHERE id=?");
            $success = $stmt->execute([$username, $email, $password, $role, $id]);
        } else {
            $stmt = $pdo->prepare("UPDATE users SET username=?, email=?, role=? WHERE id=?");
            $success = $stmt->execute([$username, $email, $role, $id]);
        }
        
        if ($success) {
            $message = "✅ User updated successfully!";
        } else {
            $message = "❌ Error updating user!";
        }
    } elseif (isset($_POST['delete_user'])) {
        // Delete user (cannot delete yourself)
        $id = $_POST['id'];
        if ($id != $_SESSION['user_id']) {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id=?");
            if ($stmt->execute([$id])) {
                $message = "✅ User deleted successfully!";
            } else {
                $message = "❌ Error deleting user!";
            }
        } else {
            $message = "❌ You cannot delete your own account!";
        }
    }
}

// Get all users
$users = $pdo->query("SELECT * FROM users ORDER BY role, username")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - BanilaKondensada</title>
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

        .form-group input, .form-group select {
            width: 100%;
            padding: 14px 16px;
            border: 1px solid var(--gray-300);
            border-radius: 12px;
            font-size: 1rem;
            transition: var(--transition);
            background: var(--white);
            color: var(--gray-900);
        }

        .form-group input:focus, .form-group select:focus {
            outline: none;
            border-color: var(--gray-600);
            box-shadow: 0 0 0 3px rgba(0, 0, 0, 0.05);
        }

        .password-note {
            font-size: 0.875rem;
            color: var(--gray-600);
            margin-top: 0.5rem;
            font-style: italic;
        }

        /* Users Table */
        .table-container {
            max-height: 600px;
            overflow-y: auto;
            border-radius: 12px;
            border: 1px solid var(--gray-200);
        }

        .users-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 0;
        }

        .users-table th, .users-table td {
            padding: 1.25rem 1rem;
            text-align: left;
            border-bottom: 1px solid var(--gray-200);
            transition: var(--transition);
        }

        .users-table th {
            background: var(--gray-50);
            font-weight: 700;
            color: var(--gray-800);
            position: sticky;
            top: 0;
            z-index: 10;
        }

        .users-table tr {
            transition: var(--transition);
        }

        .users-table tr:hover {
            background: var(--gray-50);
            transform: scale(1.01);
        }

        .role-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-block;
        }

        .role-admin { 
            background: var(--gray-800); 
            color: var(--white);
        }
        .role-staff { 
            background: var(--gray-400); 
            color: var(--black);
        }
        .role-customer { 
            background: var(--gray-200); 
            color: var(--gray-800);
        }

        .current-user {
            color: var(--gray-600);
            font-size: 0.8rem;
            font-weight: 600;
            margin-top: 0.25rem;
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
            
            .btn-group {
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
                <li><a href="menu_management.php">
                    <i class="fas fa-utensils"></i> Menu Management
                </a></li>
                <li><a href="user_management.php" class="active">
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
                <h1>User Management</h1>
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
                    <h3 id="form-title">Add New User</h3>
                    <form method="POST" id="user-form">
                        <input type="hidden" name="id" id="user-id">
                        
                        <div class="form-group">
                            <label for="username">Username</label>
                            <input type="text" id="username" name="username" required>
                        </div>

                        <div class="form-group">
                            <label for="email">Email</label>
                            <input type="email" id="email" name="email" required>
                        </div>

                        <div class="form-group">
                            <label for="password">Password</label>
                            <input type="password" id="password" name="password">
                            <div class="password-note">Leave blank to keep current password when editing</div>
                        </div>

                        <div class="form-group">
                            <label for="role">Role</label>
                            <select id="role" name="role" required>
                                <option value="customer">Customer</option>
                                <option value="staff">Staff</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>

                        <button type="submit" name="add_user" id="submit-btn" class="btn btn-primary">
                            <i class="fas fa-user-plus"></i> Add User
                        </button>
                        <button type="button" id="cancel-btn" class="btn btn-danger" style="display: none;">
                            <i class="fas fa-times"></i> Cancel Edit
                        </button>
                    </form>
                </div>

                <!-- Users List -->
                <div class="list-section">
                    <h3>System Users</h3>
                    <div class="table-container">
                        <table class="users-table">
                            <thead>
                                <tr>
                                    <th>Username</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th>Created</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $user): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($user['username']); ?></strong>
                                            <?php if ($user['id'] == $_SESSION['user_id']): ?>
                                                <div class="current-user">(Current User)</div>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                                        <td>
                                            <span class="role-badge role-<?php echo $user['role']; ?>">
                                                <?php echo ucfirst($user['role']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('M j, Y', strtotime($user['created_at'])); ?></td>
                                        <td>
                                            <div class="btn-group">
                                                <button class="btn btn-primary btn-sm" onclick="editUser(<?php echo htmlspecialchars(json_encode($user)); ?>)">
                                                    <i class="fas fa-edit"></i> Edit
                                                </button>
                                                <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                                    <form method="POST" style="display: inline;">
                                                        <input type="hidden" name="id" value="<?php echo $user['id']; ?>">
                                                        <button type="submit" name="delete_user" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this user?')">
                                                            <i class="fas fa-trash"></i> Delete
                                                        </button>
                                                    </form>
                                                <?php else: ?>
                                                    <button class="btn btn-danger btn-sm" disabled title="Cannot delete your own account">
                                                        <i class="fas fa-trash"></i> Delete
                                                    </button>
                                                <?php endif; ?>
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
        function editUser(user) {
            // Populate form with user data
            document.getElementById('user-id').value = user.id;
            document.getElementById('username').value = user.username;
            document.getElementById('email').value = user.email;
            document.getElementById('password').value = '';
            document.getElementById('role').value = user.role;
            
            // Change form to update mode
            document.getElementById('form-title').textContent = 'Edit User';
            document.getElementById('submit-btn').innerHTML = '<i class="fas fa-save"></i> Update User';
            document.getElementById('submit-btn').name = 'update_user';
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
            document.getElementById('user-form').reset();
            document.getElementById('user-id').value = '';
            document.getElementById('form-title').textContent = 'Add New User';
            document.getElementById('submit-btn').innerHTML = '<i class="fas fa-user-plus"></i> Add User';
            document.getElementById('submit-btn').name = 'add_user';
            document.getElementById('cancel-btn').style.display = 'none';
        }

        // Form submission loading animation
        document.getElementById('user-form').addEventListener('submit', function() {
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
            const tableRows = document.querySelectorAll('.users-table tbody tr');
            tableRows.forEach((row, index) => {
                row.style.animationDelay = `${index * 0.05}s`;
                row.style.animation = 'slideIn 0.5s ease-out both';
            });
        });
    </script>
</body>
</html>