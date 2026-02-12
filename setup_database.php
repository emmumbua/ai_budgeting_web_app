<?php
// Database Setup Script
// This script will create the database and tables for the AI Budgeting System

// Database configuration
$host = "localhost";
$username = "root";
$password = "";
$dbname = "budgeting_app";

try {
    // Connect to MySQL without specifying database
    $conn = new PDO("mysql:host=$host", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "Connected to MySQL successfully<br>";
    
    // Read and execute the SQL file
    $sql_file = file_get_contents('database_setup.sql');
    
    // Split the SQL file into individual statements
    $statements = preg_split('/;\s*\n/', $sql_file);
    
    foreach ($statements as $statement) {
        $statement = trim($statement);
        if (!empty($statement)) {
            try {
                $conn->exec($statement);
                echo "Executed: " . substr($statement, 0, 50) . "...<br>";
            } catch (PDOException $e) {
                echo "Error executing statement: " . $e->getMessage() . "<br>";
                echo "Statement was: " . substr($statement, 0, 100) . "...<br><br>";
            }
        }
    }
    
    echo "<br><strong>Database setup completed!</strong><br>";
    echo "Database name: $dbname<br>";
    echo "You can now access the application.<br>";
    
    // Test database connection
    $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Check if tables exist
    $stmt = $conn->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo "<br>Tables created: " . implode(", ", $tables) . "<br>";
    
    // Check if demo user exists
    $stmt = $conn->prepare("SELECT COUNT(*) FROM users WHERE email = :email");
    $stmt->execute([':email' => 'demo@faulu.co.ke']);
    $user_count = $stmt->fetchColumn();
    
    if ($user_count > 0) {
        echo "<br>Demo user created successfully.<br>";
        echo "Email: demo@faulu.co.ke<br>";
        echo "Password: password123<br>";
    }
    
} catch (PDOException $e) {
    echo "Database setup failed: " . $e->getMessage() . "<br>";
    echo "Please check your MySQL configuration and try again.<br>";
}
?>
