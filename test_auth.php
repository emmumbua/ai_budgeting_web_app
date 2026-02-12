<?php
// Test Both Registration and Login
session_start();

echo "<h2>Authentication System Test</h2>";

// Test database connection
try {
    $pdo = new PDO("mysql:host=localhost;dbname=budgeting_app", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✓ Database connection successful<br>";
} catch (PDOException $e) {
    echo "✗ Database error: " . $e->getMessage() . "<br>";
    exit();
}

echo "<h3>1. Registration Test</h3>";

// Test registration API
$reg_data = json_encode([
    'full_name' => 'Test User',
    'email' => 'test@example.com',
    'phone' => '0712345678',
    'password' => 'testpass123',
    'confirm_password' => 'testpass123'
]);

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, 'http://localhost/AI%20BUDGETING%20WEB%20APP/backend/api/auth.php?action=register');
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $reg_data);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);

$reg_response = curl_exec($ch);
$reg_http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "Registration HTTP Status: $reg_http_code<br>";
echo "Registration Response: " . htmlspecialchars($reg_response) . "<br>";

$reg_result = json_decode($reg_response, true);

if ($reg_result && $reg_result['success']) {
    echo "✓ Registration successful<br>";
    echo "User ID: " . $reg_result['user_id'] . "<br>";
    
    // Test login with new user
    echo "<h3>2. Login Test with New User</h3>";
    
    $login_data = json_encode([
        'email' => 'test@example.com',
        'password' => 'testpass123',
        'remember' => false
    ]);
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, 'http://localhost/AI%20BUDGETING%20WEB%20APP/backend/api/auth.php?action=login');
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $login_data);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    
    $login_response = curl_exec($ch);
    $login_http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    echo "Login HTTP Status: $login_http_code<br>";
    echo "Login Response: " . htmlspecialchars($login_response) . "<br>";
    
    $login_result = json_decode($login_response, true);
    
    if ($login_result && $login_result['success']) {
        echo "✓ Login successful<br>";
        echo "User: " . $login_result['user']['full_name'] . "<br>";
        echo "Session should be created<br>";
    } else {
        echo "✗ Login failed<br>";
        echo "Error: " . ($login_result['message'] ?? 'Unknown error') . "<br>";
    }
    
} else {
    echo "✗ Registration failed<br>";
    echo "Error: " . ($reg_result['message'] ?? 'Unknown error') . "<br>";
}

echo "<h3>3. Demo User Login Test</h3>";

// Test login with demo user
$demo_data = json_encode([
    'email' => 'demo@faulu.co.ke',
    'password' => 'password123',
    'remember' => false
]);

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, 'http://localhost/AI%20BUDGETING%20WEB%20APP/backend/api/auth.php?action=login');
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $demo_data);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);

$demo_response = curl_exec($ch);
$demo_http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "Demo Login HTTP Status: $demo_http_code<br>";
echo "Demo Login Response: " . htmlspecialchars($demo_response) . "<br>";

$demo_result = json_decode($demo_response, true);

if ($demo_result && $demo_result['success']) {
    echo "✓ Demo login successful<br>";
    echo "User: " . $demo_result['user']['full_name'] . "<br>";
} else {
    echo "✗ Demo login failed<br>";
    echo "Error: " . ($demo_result['message'] ?? 'Unknown error') . "<br>";
}

echo "<h3>4. Database Verification</h3>";

// Check users table
$stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
$user_count = $stmt->fetchColumn();
echo "Total users in database: $user_count<br>";

// Check wallets table
$stmt = $pdo->query("SELECT COUNT(*) as count FROM wallets");
$wallet_count = $stmt->fetchColumn();
echo "Total wallets in database: $wallet_count<br>";

// Check if test user was created
$stmt = $pdo->prepare("SELECT id FROM users WHERE email = :email");
$stmt->execute([':email' => 'test@example.com']);
$test_user_exists = $stmt->fetchColumn();

if ($test_user_exists) {
    echo "✓ Test user was created successfully<br>";
} else {
    echo "✗ Test user creation failed<br>";
}

echo "<br><h3>Summary</h3>";
echo "1. ✓ Database connection working<br>";
echo "2. Registration API: " . ($reg_result['success'] ? '✓ Working' : '✗ Failed') . "<br>";
echo "3. Login API: " . ($login_result['success'] ?? $demo_result['success'] ? '✓ Working' : '✗ Failed') . "<br>";
echo "4. Demo user: " . ($demo_result['success'] ? '✓ Working' : '✗ Failed') . "<br>";

echo "<br><h3>Next Steps</h3>";
echo "1. If all tests pass ✓, the authentication system is working<br>";
echo "2. Try registering a new account through the web interface<br>";
echo "3. Try logging in with both demo and new credentials<br>";
echo "4. Go to: <a href='frontend/login.html'>Login Page</a><br>";

// Check required extensions
echo "<br><h3>PHP Extensions Check</h3>";
$extensions = ['curl', 'pdo', 'pdo_mysql', 'json'];
foreach ($extensions as $ext) {
    $status = extension_loaded($ext) ? "✓" : "✗";
    echo "$status $ext<br>";
}
?>
