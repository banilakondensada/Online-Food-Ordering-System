<?php
$host = "localhost";
$dbname = "coffee_shop";
$username = "root";
$password = "";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Add revenue tracking column
    $pdo->exec("ALTER TABLE orders ADD COLUMN revenue_generated DECIMAL(10,2) DEFAULT 0");
    $pdo->exec("UPDATE orders SET revenue_generated = total_amount WHERE payment_status = 'paid'");
    
    echo "✅ Database updated successfully! Revenue tracking added.";
    echo "<br><a href='index.php'>Go to Homepage</a>";
    
} catch(PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>