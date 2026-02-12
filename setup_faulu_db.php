<?php
// Faulu Budgeting System Database Setup
echo "<h2>🏦 Faulu Budgeting System - Database Setup</h2>";

// Database configuration
$host = "localhost";
$username = "root";
$password = "";
$dbname = "faulu_budget_db";

echo "<h3>📋 Setup Instructions:</h3>";
echo "<ol>";
echo "<li>Start XAMPP (Apache + MySQL)</li>";
echo "<li>Open phpMyAdmin: <a href='http://localhost/phpmyadmin' target='_blank'>http://localhost/phpmyadmin</a></li>";
echo "<li>Click 'Import' tab</li>";
echo "<li>Choose file: <code>faulu_budgeting_system.sql</code></li>";
echo "<li>Click 'Go' to import</li>";
echo "</ol>";

echo "<h3>🔗 Quick Links:</h3>";
echo "<p><a href='http://localhost/phpmyadmin' target='_blank' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Open phpMyAdmin</a></p>";

echo "<h3>📊 Database Details:</h3>";
echo "<div style='background: #f8f9fa; padding: 15px; border-radius: 5px;'>";
echo "<strong>Database Name:</strong> $dbname<br>";
echo "<strong>Host:</strong> $host<br>";
echo "<strong>User:</strong> $username<br>";
echo "<strong>Password:</strong> (empty)<br>";
echo "</div>";

echo "<h3>👤 Demo Account:</h3>";
echo "<div style='background: #d4edda; padding: 15px; border-radius: 5px; border-left: 4px solid #28a745;'>";
echo "<strong>Email:</strong> demo@faulu.co.ke<br>";
echo "<strong>Password:</strong> password123<br>";
echo "<strong>Initial Balance:</strong> KES 5,000<br>";
echo "</div>";

echo "<h3>📁 Tables Created:</h3>";
echo "<ul>";
echo "<li>users - User accounts and authentication</li>";
echo "<li>wallets - User wallet balances</li>";
echo "<li>budgets - Budget planning and management</li>";
echo "<li>budget_categories - Budget category allocations</li>";
echo "<li>transactions - Income and expense records</li>";
echo "<li>ai_conversations - AI advisor chat history</li>";
echo "<li>reports - Generated financial reports</li>";
echo "</ul>";

echo "<h3>🚀 After Setup:</h3>";
echo "<p>Once database is imported, you can:</p>";
echo "<ul>";
echo "<li><a href='frontend/register.html'>Register new account</a></li>";
echo "<li><a href='frontend/login.html'>Login with demo account</a></li>";
echo "<li><a href='index.html'>Visit main page</a></li>";
echo "</ul>";

// Test current database connection
echo "<h3>🔍 Current Status:</h3>";
try {
    $conn = new PDO("mysql:host=$host", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Check if database exists
    $stmt = $conn->query("SHOW DATABASES LIKE '$dbname'");
    $db_exists = $stmt->rowCount() > 0;
    
    if ($db_exists) {
        echo "<div style='background: #d4edda; padding: 15px; border-radius: 5px; border-left: 4px solid #28a745;'>";
        echo "✅ Database '$dbname' already exists!";
        
        // Check if tables exist
        $conn->exec("USE $dbname");
        $stmt = $conn->query("SHOW TABLES");
        $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        if (count($tables) > 0) {
            echo "<br>✅ Found " . count($tables) . " tables: " . implode(", ", $tables);
        } else {
            echo "<br>❌ Database exists but no tables found. Please import the SQL file.";
        }
        echo "</div>";
        
        echo "<p><a href='frontend/login.html' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Go to Login</a></p>";
    } else {
        echo "<div style='background: #fff3cd; padding: 15px; border-radius: 5px; border-left: 4px solid #ffc107;'>";
        echo "⚠️ Database '$dbname' does not exist yet. Please import the SQL file first.";
        echo "</div>";
    }
    
} catch (PDOException $e) {
    echo "<div style='background: #f8d7da; padding: 15px; border-radius: 5px; border-left: 4px solid #dc3545;'>";
    echo "❌ Cannot connect to MySQL: " . $e->getMessage();
    echo "<br>Please ensure XAMPP MySQL service is running.";
    echo "</div>";
}

echo "<hr>";
echo "<p><small><strong>Note:</strong> This setup uses the exact schema you provided with no unnecessary changes.</small></p>";
?>
