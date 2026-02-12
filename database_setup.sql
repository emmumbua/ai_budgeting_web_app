-- AI Budgeting System Database Setup
-- Faulu Microfinance Bank
-- Generated: 2024

-- Create database if it doesn't exist
CREATE DATABASE IF NOT EXISTS `budgeting_app` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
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

-- Wallets Table
CREATE TABLE IF NOT EXISTS `wallets` (
    `user_id` INT PRIMARY KEY,
    `balance` DECIMAL(12,2) DEFAULT 0,
    `last_updated` TIMESTAMP NULL ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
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

-- Insert sample data for testing (optional)
-- Note: Remove this section in production

-- Sample user (password: password123)
INSERT IGNORE INTO `users` (`id`, `full_name`, `email`, `password_hash`, `role`, `is_verified`) 
VALUES (1, 'Demo User', 'demo@faulu.co.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', 1);

-- Sample wallet for demo user
INSERT IGNORE INTO `wallets` (`user_id`, `balance`) 
VALUES (1, 5000.00);

-- Sample transactions for demo user
INSERT IGNORE INTO `transactions` (`user_id`, `amount`, `type`, `category`, `date`, `description`) 
VALUES 
(1, 50000.00, 'income', 'Salary', '2024-01-01', 'Monthly salary'),
(1, 15000.00, 'expense', 'Food & Groceries', '2024-01-05', 'Monthly groceries shopping'),
(1, 8000.00, 'expense', 'Transportation', '2024-01-08', 'Fuel and transport costs'),
(1, 12000.00, 'expense', 'Rent', '2024-01-10', 'Monthly rent payment'),
(1, 5000.00, 'expense', 'Utilities', '2024-01-15', 'Electricity and water bills'),
(1, 3000.00, 'expense', 'Entertainment', '2024-01-20', 'Movies and dining out'),
(1, 2000.00, 'expense', 'Shopping', '2024-01-25', 'Clothing and personal items');

-- Sample budget for demo user
INSERT IGNORE INTO `budgets` (`id`, `user_id`, `name`, `duration`, `total_allocated`, `start_date`, `end_date`, `status`) 
VALUES (1, 1, 'Monthly Budget - January 2024', 'monthly', 45000.00, '2024-01-01', '2024-01-31', 'active');

-- Sample budget categories for demo budget
INSERT IGNORE INTO `budget_categories` (`budget_id`, `name`, `allocation`) 
VALUES 
(1, 'Food & Groceries', 15000.00),
(1, 'Transportation', 8000.00),
(1, 'Utilities', 5000.00),
(1, 'Entertainment', 5000.00),
(1, 'Shopping', 7000.00),
(1, 'Savings', 5000.00);

-- Create indexes for better performance
CREATE INDEX IF NOT EXISTS `idx_transactions_user_date` ON `transactions`(`user_id`, `date`);
CREATE INDEX IF NOT EXISTS `idx_transactions_type_date` ON `transactions`(`type`, `date`);
CREATE INDEX IF NOT EXISTS `idx_budgets_user_status` ON `budgets`(`user_id`, `status`);

-- Set up auto-archiving for expired budgets (optional - would require a scheduled job)
-- This would typically be handled by a cron job or scheduled task
-- Example: UPDATE budgets SET status = 'completed' WHERE status = 'active' AND end_date < CURDATE();

-- Performance optimization suggestions:
-- 1. Consider partitioning the transactions table by date for large datasets
-- 2. Add full-text search indexes for description fields if needed
-- 3. Implement data archiving for old transactions
-- 4. Use read replicas for reporting queries in production

-- Security notes:
-- 1. All passwords are hashed using PHP's password_hash() with bcrypt
-- 2. All user inputs should be sanitized and validated
-- 3. Use prepared statements to prevent SQL injection
-- 4. Implement proper session management and CSRF protection
-- 5. Use HTTPS in production to encrypt data in transit

-- Backup recommendations:
-- 1. Set up automated daily backups
-- 2. Store backups in multiple locations
-- 3. Test backup restoration procedures regularly
-- 4. Consider point-in-time recovery for critical data

-- Monitoring suggestions:
-- 1. Monitor database performance and query execution times
-- 2. Set up alerts for unusual activity
-- 3. Track user engagement and system usage patterns
-- 4. Monitor error logs and set up alerting
