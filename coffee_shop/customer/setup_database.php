<?php
// Complete Database Setup Script
$host = "localhost";
$username = "root";
$password = "";

try {
    // Connect to MySQL
    $pdo = new PDO("mysql:host=$host", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Create database
    $pdo->exec("CREATE DATABASE IF NOT EXISTS coffee_shop");
    $pdo->exec("USE coffee_shop");

    // Read and execute the SQL file
    $sql = file_get_contents('coffee_shop_complete.sql');
    $pdo->exec($sql);

    echo "<div style='font-family: Arial, sans-serif; max-width: 800px; margin: 50px auto; padding: 20px; background: #f8f9fa; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);'>";
    echo "<h1 style='color: #8B4513; text-align: center;'>☕ Brew & Bean - Database Setup Complete</h1>";
    echo "<div style='background: white; padding: 20px; border-radius: 8px; margin: 20px 0;'>";
    echo "<h3 style='color: #28a745;'>✅ Database Successfully Created!</h3>";
    echo "<p><strong>Database:</strong> coffee_shop</p>";
    echo "<p><strong>Tables Created:</strong> users, categories, menu_items, orders, order_items</p>";
    echo "<p><strong>Sample Data:</strong> 5 users, 5 categories, 30+ menu items with images</p>";
    echo "</div>";
    
    echo "<div style='background: #e7f3ff; padding: 20px; border-radius: 8px; margin: 20px 0;'>";
    echo "<h3 style='color: #007bff;'>🔑 Demo Login Accounts:</h3>";
    echo "<table style='width: 100%; border-collapse: collapse;'>";
    echo "<tr style='background: #d1ecf1;'><th style='padding: 10px; text-align: left;'>Role</th><th style='padding: 10px; text-align: left;'>Username</th><th style='padding: 10px; text-align: left;'>Password</th></tr>";
    echo "<tr><td style='padding: 10px; border-bottom: 1px solid #ddd;'>👑 Admin</td><td style='padding: 10px; border-bottom: 1px solid #ddd;'>admin</td><td style='padding: 10px; border-bottom: 1px solid #ddd;'>password</td></tr>";
    echo "<tr><td style='padding: 10px; border-bottom: 1px solid #ddd;'>👨‍💼 Staff</td><td style='padding: 10px; border-bottom: 1px solid #ddd;'>staff1</td><td style='padding: 10px; border-bottom: 1px solid #ddd;'>password</td></tr>";
    echo "<tr><td style='padding: 10px; border-bottom: 1px solid #ddd;'>👤 Customer</td><td style='padding: 10px; border-bottom: 1px solid #ddd;'>customer1</td><td style='padding: 10px; border-bottom: 1px solid #ddd;'>password</td></tr>";
    echo "</table>";
    echo "</div>";

    echo "<div style='text-align: center; margin-top: 30px;'>";
    echo "<a href='index.php' style='background: #8B4513; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; font-weight: bold; display: inline-block;'>🚀 Launch Coffee Shop</a>";
    echo "</div>";

    echo "</div>";

} catch(PDOException $e) {
    echo "<div style='font-family: Arial, sans-serif; max-width: 800px; margin: 50px auto; padding: 20px; background: #f8d7da; border-radius: 10px; color: #721c24;'>";
    echo "<h2>❌ Database Setup Failed</h2>";
    echo "<p><strong>Error:</strong> " . $e->getMessage() . "</p>";
    echo "<p>Please check your MySQL configuration and try again.</p>";
    echo "</div>";
}
?>