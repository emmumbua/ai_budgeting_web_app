<?php
// Final Comprehensive Test for AI Budgeting System
session_start();

echo "<h1>🚀 AI Budgeting System - Final Test</h1>";

// Test 1: Database Connection
echo "<h2>1. Database Connection Test</h2>";
try {
    $pdo = new PDO("mysql:host=localhost;dbname=budgeting_app", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✅ Database connection: SUCCESS<br>";
} catch (PDOException $e) {
    echo "❌ Database connection: FAILED - " . $e->getMessage() . "<br>";
    echo "<strong>Fix:</strong> Import database using phpmyadmin_setup.sql<br>";
    exit();
}

// Test 2: Check Tables Exist
echo "<h2>2. Database Tables Test</h2>";
$tables = ['users', 'wallets', 'budgets', 'budget_categories', 'transactions', 'ai_conversations', 'reports'];
foreach ($tables as $table) {
    $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
    $exists = $stmt->rowCount() > 0;
    $status = $exists ? "✅" : "❌";
    echo "$status $table table exists<br>";
}

// Test 3: Demo User
echo "<h2>3. Demo User Test</h2>";
$stmt = $pdo->prepare("SELECT id, email, password_hash FROM users WHERE email = :email");
$stmt->execute([':email' => 'demo@faulu.co.ke']);
$demo_user = $stmt->fetch(PDO::FETCH_ASSOC);

if ($demo_user && password_verify('password123', $demo_user['password_hash'])) {
    echo "✅ Demo user: EXISTS and password VERIFIES<br>";
    echo "   Email: " . $demo_user['email'] . "<br>";
    echo "   User ID: " . $demo_user['id'] . "<br>";
} else {
    echo "❌ Demo user: NOT FOUND or password MISMATCH<br>";
}

// Test 4: Session Creation
echo "<h2>4. Session Test</h2>";
$_SESSION['test'] = 'working';
echo "✅ Session creation: " . (isset($_SESSION['test']) ? 'SUCCESS' : 'FAILED') . "<br>";

// Test 5: API Endpoints
echo "<h2>5. API Endpoints Test</h2>";

$api_tests = [
    'auth.php?action=check' => 'Authentication check',
    'auth.php?action=login' => 'Login endpoint',
    'user.php?action=profile' => 'User profile',
    'budget.php?action=list' => 'Budget list',
    'transaction.php?action=list' => 'Transaction list'
];

foreach ($api_tests as $endpoint => $description) {
    $url = "http://localhost/AI%20BUDGETING%20WEB%20APP/backend/api/$endpoint";
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    $status = ($http_code == 200) ? "✅" : "❌";
    echo "$status $description: HTTP $http_code<br>";
}

// Test 6: File Permissions
echo "<h2>6. File Permissions Test</h2>";
$files_to_check = [
    'backend/config/database.php' => 'Database config',
    'backend/config/config.php' => 'App config',
    'frontend/login.html' => 'Login page',
    'frontend/dashboard.html' => 'Dashboard page'
];

foreach ($files_to_check as $file => $description) {
    $exists = file_exists($file);
    $readable = is_readable($file);
    $status = ($exists && $readable) ? "✅" : "❌";
    echo "$status $description: " . ($exists && $readable ? 'EXISTS & READABLE' : 'MISSING OR NOT READABLE') . "<br>";
}

// Test 7: PHP Extensions
echo "<h2>7. PHP Extensions Test</h2>";
$required_extensions = ['pdo', 'pdo_mysql', 'mysqli', 'json', 'curl', 'session'];
foreach ($required_extensions as $ext) {
    $loaded = extension_loaded($ext);
    $status = $loaded ? "✅" : "❌";
    echo "$status $ext extension<br>";
}

echo "<h2>🎯 Summary</h2>";
echo "<div style='background: #f0f8ff; padding: 20px; border-radius: 10px;'>";
echo "<h3>Next Steps:</h3>";
echo "<ol>";
echo "<li><strong>Import Database:</strong> Use phpMyAdmin to import <code>phpmyadmin_setup.sql</code></li>";
echo "<li><strong>Test Registration:</strong> Go to <a href='frontend/register.html'>Register Page</a></li>";
echo "<li><strong>Test Login:</strong> Go to <a href='frontend/login.html'>Login Page</a> with demo@faulu.co.ke / password123</li>";
echo "<li><strong>Test Dashboard:</strong> Should redirect to dashboard after successful login</li>";
echo "</ol>";
echo "</div>";

echo "<h3>🔧 Troubleshooting:</h3>";
echo "<ul>";
echo "<li>If ❌ appears in tests, check XAMPP services are running</li>";
echo "<li>If database connection fails, verify database name is 'budgeting_app'</li>";
echo "<li>If API tests fail, check session_start() is working</li>";
echo "<li>If pages don't load, check JavaScript console for errors</li>";
echo "</ul>";

echo "<p><strong>🚀 Ready to Launch:</strong> If all tests show ✅, the system is ready!</p>";
?>
