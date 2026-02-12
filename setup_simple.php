<?php
// Simple Database Setup Script using mysqli
// This script will create the database and tables for the AI Budgeting System

// Database configuration
$host = "localhost";
$username = "root";
$password = "";
$dbname = "budgeting_app";

echo "<h2>AI Budgeting System - Database Setup</h2>";

// Check if mysqli extension is loaded
if (!extension_loaded('mysqli')) {
    die("Error: mysqli extension is not loaded. Please enable it in your php.ini file.");
}

// Connect to MySQL
$conn = new mysqli($host, $username, $password);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error . "<br>Please check your MySQL server is running.");
}

echo "✓ Connected to MySQL successfully<br>";

// Create database
$sql = "CREATE DATABASE IF NOT EXISTS `$dbname` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
if ($conn->query($sql)) {
    echo "✓ Database '$dbname' created or already exists<br>";
} else {
    echo "✗ Error creating database: " . $conn->error . "<br>";
}

// Select the database
$conn->select_db($dbname);

// Create tables
$tables = [
    "users" => "
        CREATE TABLE IF NOT EXISTS `users` (
            `id` INT PRIMARY KEY AUTO_INCREMENT,
            `full_name` VARCHAR(150) NOT NULL,
            `email` VARCHAR(150) UNIQUE NOT NULL,
            `phone` VARCHAR(20) NULL,
            `password_hash` VARCHAR(255) NOT NULL,
            `role` ENUM('user','admin') DEFAULT 'user',
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `last_login` TIMESTAMP NULL,
            `is_verified` TINYINT(1) DEFAULT 0
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ",
    
    "wallets" => "
        CREATE TABLE IF NOT EXISTS `wallets` (
            `user_id` INT PRIMARY KEY,
            `balance` DECIMAL(12,2) DEFAULT 0,
            `last_updated` TIMESTAMP NULL ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ",
    
    "budgets" => "
        CREATE TABLE IF NOT EXISTS `budgets` (
            `id` INT PRIMARY KEY AUTO_INCREMENT,
            `user_id` INT NOT NULL,
            `name` VARCHAR(150) NOT NULL,
            `duration` ENUM('weekly','monthly') NOT NULL,
            `total_allocated` DECIMAL(12,2) NOT NULL DEFAULT 0,
            `start_date` DATE,
            `end_date` DATE,
            `status` ENUM('active','completed','archived') DEFAULT 'active',
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ",
    
    "budget_categories" => "
        CREATE TABLE IF NOT EXISTS `budget_categories` (
            `id` INT PRIMARY KEY AUTO_INCREMENT,
            `budget_id` INT NOT NULL,
            `name` VARCHAR(100) NOT NULL,
            `allocation` DECIMAL(12,2) NOT NULL,
            FOREIGN KEY (`budget_id`) REFERENCES `budgets`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ",
    
    "transactions" => "
        CREATE TABLE IF NOT EXISTS `transactions` (
            `id` INT PRIMARY KEY AUTO_INCREMENT,
            `user_id` INT NOT NULL,
            `budget_id` INT NULL,
            `amount` DECIMAL(12,2) NOT NULL,
            `type` ENUM('income','expense') NOT NULL,
            `category` VARCHAR(100) NOT NULL,
            `date` DATE NOT NULL,
            `description` TEXT,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
            FOREIGN KEY (`budget_id`) REFERENCES `budgets`(`id`) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ",
    
    "ai_conversations" => "
        CREATE TABLE IF NOT EXISTS `ai_conversations` (
            `id` INT PRIMARY KEY AUTO_INCREMENT,
            `user_id` INT NOT NULL,
            `user_message` TEXT,
            `ai_response` TEXT,
            `intent` VARCHAR(100) NULL,
            `confidence` DECIMAL(5,4) NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ",
    
    "reports" => "
        CREATE TABLE IF NOT EXISTS `reports` (
            `id` INT PRIMARY KEY AUTO_INCREMENT,
            `user_id` INT NOT NULL,
            `type` VARCHAR(50) NOT NULL,
            `filter_meta` JSON,
            `file_path` VARCHAR(255),
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    "
];

// Create each table
foreach ($tables as $table_name => $sql) {
    if ($conn->query($sql)) {
        echo "✓ Table '$table_name' created successfully<br>";
    } else {
        echo "✗ Error creating table '$table_name': " . $conn->error . "<br>";
    }
}

// Insert demo user
$demo_password = password_hash('password123', PASSWORD_DEFAULT);
$sql = "INSERT IGNORE INTO `users` (`id`, `full_name`, `email`, `password_hash`, `role`, `is_verified`) 
        VALUES (1, 'Demo User', 'demo@faulu.co.ke', '$demo_password', 'user', 1)";

if ($conn->query($sql)) {
    echo "✓ Demo user created successfully<br>";
} else {
    echo "ℹ Demo user already exists or creation failed<br>";
}

// Create demo wallet
$sql = "INSERT IGNORE INTO `wallets` (`user_id`, `balance`) VALUES (1, 5000.00)";
if ($conn->query($sql)) {
    echo "✓ Demo wallet created successfully<br>";
}

// Insert sample transactions
$sql = "INSERT IGNORE INTO `transactions` (`user_id`, `amount`, `type`, `category`, `date`, `description`) 
        VALUES 
        (1, 50000.00, 'income', 'Salary', '2024-01-01', 'Monthly salary'),
        (1, 15000.00, 'expense', 'Food & Groceries', '2024-01-05', 'Monthly groceries shopping'),
        (1, 8000.00, 'expense', 'Transportation', '2024-01-08', 'Fuel and transport costs'),
        (1, 12000.00, 'expense', 'Rent', '2024-01-10', 'Monthly rent payment')";

if ($conn->query($sql)) {
    echo "✓ Sample transactions created successfully<br>";
}

echo "<br><h3>✅ Database Setup Complete!</h3>";
echo "<p><strong>Database Name:</strong> $dbname</p>";
echo "<p><strong>Demo User:</strong> demo@faulu.co.ke</p>";
echo "<p><strong>Demo Password:</strong> password123</p>";
echo "<p><a href='index.html'>Go to Application</a></p>";

$conn->close();
?>
