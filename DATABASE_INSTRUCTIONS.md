# Database Setup Instructions for AI Budgeting System

## The Problem
You're unable to create accounts and log in because:
1. The database name in configuration (`budgeting_app`) doesn't match the database that was created
2. The MySQL extension for PHP is not enabled in your XAMPP setup

## Solution 1: Manual Database Setup (Recommended)

### Step 1: Open phpMyAdmin
1. Start XAMPP Control Panel
2. Start Apache and MySQL services
3. Click "Admin" button next to MySQL, or go to: http://localhost/phpmyadmin

### Step 2: Create Database
1. In phpMyAdmin, click "New" in the left sidebar
2. Enter database name: `budgeting_app`
3. Set collation to: `utf8mb4_unicode_ci`
4. Click "Create"

### Step 3: Import Tables
1. Select the `budgeting_app` database from the left sidebar
2. Click "Import" tab at the top
3. Choose file: `database_setup.sql` from your project folder
4. Click "Go" to import

### Step 4: Verify Setup
1. You should see these tables in the database:
   - users
   - wallets  
   - budgets
   - budget_categories
   - transactions
   - ai_conversations
   - reports

2. Check the `users` table contains a demo user:
   - Email: demo@faulu.co.ke
   - Password: password123

## Solution 2: Enable MySQL Extension in PHP

If you prefer to run PHP scripts:

### Step 1: Edit php.ini
1. Open XAMPP Control Panel
2. Click "Config" next to Apache
3. Select "PHP (php.ini)"
4. Find this line (around line 950):
   ```
   ;extension=mysqli
   ```
5. Remove the semicolon to uncomment it:
   ```
   extension=mysqli
   ```
6. Also uncomment these lines:
   ```
   extension=pdo_mysql
   extension=openssl
   ```
7. Save the file and restart Apache

### Step 2: Run Setup Script
1. Open browser to: http://localhost/AI%20BUDGETING%20WEB%20APP/setup_simple.php
2. Follow the on-screen instructions

## Solution 3: Quick Test

### Test Database Connection
1. Create a test file: `test_db.php`
2. Add this code:
   ```php
   <?php
   $conn = new mysqli("localhost", "root", "", "budgeting_app");
   if ($conn->connect_error) {
       die("Connection failed: " . $conn->connect_error);
   }
   echo "Database connection successful!";
   ?>
   ```
3. Access: http://localhost/AI%20BUDGETING%20WEB%20APP/test_db.php

## After Database Setup

Once the database is properly set up:

1. **Access the Application**: http://localhost/AI%20BUDGETING%20WEB%20APP/
2. **Register a New Account** or **Use Demo Account**:
   - Email: demo@faulu.co.ke
   - Password: password123
3. **Test Login**: Should work perfectly now

## Troubleshooting

### If you still get "could not find driver" error:
- Restart XAMPP completely
- Check that MySQL service is running
- Verify database name is exactly `budgeting_app`

### If registration fails:
- Check that all tables were created
- Verify the `users` table exists
- Check PHP error logs in XAMPP/logs/php_error_log

### If login fails after registration:
- Check that wallet was created for the user
- Verify password hashing is working
- Check session configuration in backend/config/config.php

## File Locations
- Database Config: `backend/config/database.php`
- SQL Setup File: `database_setup.sql`
- Test Script: `setup_simple.php`

The database name MUST match between the configuration file and the actual database created in MySQL.
