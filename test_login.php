<?php
// Test Login Functionality
session_start();

echo "<h2>Login Test</h2>";

// Test database connection first
try {
    $pdo = new PDO("mysql:host=localhost;dbname=budgeting_app", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✓ Database connection successful<br>";
    
    // Check if demo user exists
    $stmt = $pdo->prepare("SELECT id, email, password_hash FROM users WHERE email = :email");
    $stmt->execute([':email' => 'demo@faulu.co.ke']);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user) {
        echo "✓ Demo user found<br>";
        echo "Email: " . $user['email'] . "<br>";
        echo "Password Hash: " . substr($user['password_hash'], 0, 20) . "...<br>";
        
        // Test password verification
        if (password_verify('password123', $user['password_hash'])) {
            echo "✓ Password verification successful<br>";
            
            // Test session creation
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['full_name'] = 'Demo User';
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = 'user';
            
            echo "✓ Session created successfully<br>";
            echo "Session ID: " . session_id() . "<br>";
            echo "User ID in session: " . $_SESSION['user_id'] . "<br>";
            
        } else {
            echo "✗ Password verification failed<br>";
        }
    } else {
        echo "✗ Demo user not found<br>";
    }
    
} catch (PDOException $e) {
    echo "✗ Database error: " . $e->getMessage() . "<br>";
}

echo "<br><h3>API Test</h3>";

// Test API endpoint
$ch = curl_init();
$data = json_encode([
    'email' => 'demo@faulu.co.ke',
    'password' => 'password123',
    'remember' => false
]);

curl_setopt($ch, CURLOPT_URL, 'http://localhost/AI%20BUDGETING%20WEB%20APP/backend/api/auth.php?action=login');
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "HTTP Status: $http_code<br>";
echo "API Response: " . htmlspecialchars($response) . "<br>";

$result = json_decode($response, true);

if ($result && $result['success']) {
    echo "✓ API Login successful<br>";
    echo "User: " . $result['user']['full_name'] . "<br>";
} else {
    echo "✗ API Login failed<br>";
    echo "Error: " . ($result['message'] ?? 'Unknown error') . "<br>";
}

echo "<br><h3>Next Steps</h3>";
echo "1. If all tests pass ✓, try logging in through the web interface<br>";
echo "2. Go to: <a href='frontend/login.html'>Login Page</a><br>";
echo "3. Use credentials: demo@faulu.co.ke / password123<br>";

if (extension_loaded('curl')) {
    echo "✓ cURL extension is loaded<br>";
} else {
    echo "✗ cURL extension is NOT loaded - this may affect API calls<br>";
}
?>
