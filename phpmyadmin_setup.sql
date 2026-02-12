-- AI Budgeting System - Direct phpMyAdmin Setup
-- Database: budgeting_app
-- Copy and paste this entire content into phpMyAdmin SQL tab

-- Create database (if not exists)
CREATE DATABASE IF NOT EXISTS `budgeting_app` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Use the database
USE `budgeting_app`;

-- Users Table
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT PRIMARY KEY AUTO_INCREMENT,
    `full_name` VARCHAR(150) NOT NULL,
    `email` VARCHAR(150) UNIQUE NOT NULL,
    `phone` VARCHAR(20) NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `role` ENUM('user','admin') DEFAULT 'user',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `last_login` TIMESTAMP NULL,
    `is_verified` TINYINT(1) DEFAULT 0,
    INDEX `idx_email` (`email`),
    INDEX `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Wallets Table
CREATE TABLE IF NOT EXISTS `wallets` (
    `user_id` INT PRIMARY KEY,
    `balance` DECIMAL(12,2) DEFAULT 0,
    `last_updated` TIMESTAMP NULL ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Budgets Table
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
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    INDEX `idx_user_id` (`user_id`),
    INDEX `idx_status` (`status`),
    INDEX `idx_dates` (`start_date`, `end_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Budget Categories Table
CREATE TABLE IF NOT EXISTS `budget_categories` (
    `id` INT PRIMARY KEY AUTO_INCREMENT,
    `budget_id` INT NOT NULL,
    `name` VARCHAR(100) NOT NULL,
    `allocation` DECIMAL(12,2) NOT NULL,
    FOREIGN KEY (`budget_id`) REFERENCES `budgets`(`id`) ON DELETE CASCADE,
    INDEX `idx_budget_id` (`budget_id`),
    INDEX `idx_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Transactions Table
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
    FOREIGN KEY (`budget_id`) REFERENCES `budgets`(`id`) ON DELETE SET NULL,
    INDEX `idx_user_id` (`user_id`),
    INDEX `idx_budget_id` (`budget_id`),
    INDEX `idx_type` (`type`),
    INDEX `idx_category` (`category`),
    INDEX `idx_date` (`date`),
    INDEX `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- AI Conversations Table
CREATE TABLE IF NOT EXISTS `ai_conversations` (
    `id` INT PRIMARY KEY AUTO_INCREMENT,
    `user_id` INT NOT NULL,
    `user_message` TEXT,
    `ai_response` TEXT,
    `intent` VARCHAR(100) NULL,
    `confidence` DECIMAL(5,4) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    INDEX `idx_user_id` (`user_id`),
    INDEX `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Reports Table
CREATE TABLE IF NOT EXISTS `reports` (
    `id` INT PRIMARY KEY AUTO_INCREMENT,
    `user_id` INT NOT NULL,
    `type` VARCHAR(50) NOT NULL,
    `filter_meta` JSON,
    `file_path` VARCHAR(255),
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    INDEX `idx_user_id` (`user_id`),
    INDEX `idx_type` (`type`),
    INDEX `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert Demo User (password: password123)
INSERT IGNORE INTO `users` (`id`, `full_name`, `email`, `password_hash`, `role`, `is_verified`) 
VALUES (1, 'Demo User', 'demo@faulu.co.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', 1);

-- Create Demo Wallet
INSERT IGNORE INTO `wallets` (`user_id`, `balance`) 
VALUES (1, 5000.00);

-- Insert Sample Transactions
INSERT IGNORE INTO `transactions` (`user_id`, `amount`, `type`, `category`, `date`, `description`) 
VALUES 
(1, 50000.00, 'income', 'Salary', '2024-01-01', 'Monthly salary'),
(1, 15000.00, 'expense', 'Food & Groceries', '2024-01-05', 'Monthly groceries shopping'),
(1, 8000.00, 'expense', 'Transportation', '2024-01-08', 'Fuel and transport costs'),
(1, 12000.00, 'expense', 'Rent', '2024-01-10', 'Monthly rent payment'),
(1, 5000.00, 'expense', 'Utilities', '2024-01-15', 'Electricity and water bills'),
(1, 3000.00, 'expense', 'Entertainment', '2024-01-20', 'Movies and dining out'),
(1, 2000.00, 'expense', 'Shopping', '2024-01-25', 'Clothing and personal items');

-- Create Sample Budget
INSERT IGNORE INTO `budgets` (`id`, `user_id`, `name`, `duration`, `total_allocated`, `start_date`, `end_date`, `status`) 
VALUES (1, 1, 'Monthly Budget - January 2024', 'monthly', 45000.00, '2024-01-01', '2024-01-31', 'active');

-- Create Sample Budget Categories
INSERT IGNORE INTO `budget_categories` (`budget_id`, `name`, `allocation`) 
VALUES 
(1, 'Food & Groceries', 15000.00),
(1, 'Transportation', 8000.00),
(1, 'Utilities', 5000.00),
(1, 'Entertainment', 5000.00),
(1, 'Shopping', 7000.00),
(1, 'Savings', 5000.00);

-- Create additional indexes for performance
CREATE INDEX IF NOT EXISTS `idx_transactions_user_date` ON `transactions`(`user_id`, `date`);
CREATE INDEX IF NOT EXISTS `idx_transactions_type_date` ON `transactions`(`type`, `date`);
CREATE INDEX IF NOT EXISTS `idx_budgets_user_status` ON `budgets`(`user_id`, `status`);

-- Success message
SELECT 'Database setup completed successfully!' as message,
       'budgeting_app' as database_name,
       'demo@faulu.co.ke' as demo_email,
       'password123' as demo_password;
