<?php
/**
 * Test Authentication Bypass
 */

echo "<h1>🔓 Authentication Bypass Test</h1>";

// Test auth check endpoint
echo "<h2>1. Authentication Check Test</h2>";
$url = "http://localhost/AI%20BUDGETING%20WEB%20APP/backend/api/auth.php?action=check";

$context = stream_context_create([
    'http' => [
        'method' => 'GET',
        'timeout' => 5,
        'header' => "Content-Type: application/json\r\n"
    ]
]);

$response = @file_get_contents($url, false, $context);

if ($response !== false) {
    $result = json_decode($response, true);
    
    if ($result && $result['success']) {
        echo "✅ Authentication check: SUCCESS<br>";
        echo "👤 User: " . $result['user']['full_name'] . " (" . $result['user']['email'] . ")<br>";
        
        if (isset($result['bypass']) && $result['bypass']) {
            echo "🟢 Bypass mode: ACTIVE<br>";
        } else {
            echo "🔴 Bypass mode: INACTIVE (normal auth)<br>";
        }
    } else {
        echo "❌ Authentication check: FAILED<br>";
        echo "Error: " . ($result['message'] ?? 'Unknown error') . "<br>";
    }
} else {
    echo "❌ Cannot reach API endpoint<br>";
    echo "Make sure XAMPP is running and try again.<br>";
}

// Test user profile endpoint
echo "<h2>2. User Profile Test</h2>";
$url = "http://localhost/AI%20BUDGETING%20WEB%20APP/backend/api/user.php?action=profile";

$response = @file_get_contents($url, false, $context);

if ($response !== false) {
    $result = json_decode($response, true);
    
    if ($result && $result['success']) {
        echo "✅ User profile: SUCCESS<br>";
        echo "👤 Name: " . $result['user']['full_name'] . "<br>";
        echo "📧 Email: " . $result['user']['email'] . "<br>";
        echo "📱 Phone: " . $result['user']['phone'] . "<br>";
        
        if (isset($result['bypass']) && $result['bypass']) {
            echo "🟢 Bypass mode: ACTIVE<br>";
        } else {
            echo "🔴 Bypass mode: INACTIVE (normal auth)<br>";
        }
    } else {
        echo "❌ User profile: FAILED<br>";
        echo "Error: " . ($result['message'] ?? 'Unknown error') . "<br>";
    }
} else {
    echo "❌ Cannot reach user API endpoint<br>";
}

// Test other endpoints
echo "<h2>3. Other API Endpoints Test</h2>";
$endpoints = [
    'budget.php?action=list' => 'Budget List',
    'transaction.php?action=list' => 'Transaction List',
    'ai.php?action=history' => 'AI History',
    'report.php?action=list' => 'Report List'
];

foreach ($endpoints as $endpoint => $description) {
    $url = "http://localhost/AI%20BUDGETING%20WEB%20APP/backend/api/$endpoint";
    
    $response = @file_get_contents($url, false, $context);
    
    if ($response !== false) {
        echo "✅ $description: ACCESSIBLE<br>";
    } else {
        echo "❌ $description: NOT ACCESSIBLE<br>";
    }
}

echo "<h2>🚀 Quick Access Test</h2>";
echo "<div style='background: #d4edda; padding: 15px; border-radius: 5px;'>";
echo "<h4>Test Direct Page Access:</h4>";
echo "<p>Click these links to test if pages load without login:</p>";
echo "<ul>";
echo "<li><a href='frontend/dashboard.html' target='_blank'>📊 Dashboard</a></li>";
echo "<li><a href='frontend/budgets.html' target='_blank'>💰 Budgets</a></li>";
echo "<li><a href='frontend/transactions.html' target='_blank'>💸 Transactions</a></li>";
echo "<li><a href='frontend/ai-advisor.html' target='_blank'>🤖 AI Advisor</a></li>";
echo "<li><a href='frontend/reports.html' target='_blank'>📈 Reports</a></li>";
echo "<li><a href='frontend/profile.html' target='_blank'>👤 Profile</a></li>";
echo "</ul>";
echo "</div>";

echo "<h2>🔧 Control Panel</h2>";
echo "<p><a href='development_mode.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>🎛️ Development Mode Control</a></p>";

echo "<h2>📋 Summary</h2>";
echo "<div style='background: #f8f9fa; padding: 15px; border-radius: 5px;'>";
echo "<h4>What this does:</h4>";
echo "<ul>";
echo "<li>✅ Bypasses all authentication checks</li>";
echo "<li>✅ Uses demo user (ID: 1) for all operations</li>";
echo "<li>✅ Allows direct access to all features</li>";
echo "<li>✅ Keeps login page intact for testing</li>";
echo "</ul>";
echo "<h4>What it doesn't do:</h4>";
echo "<ul>";
echo "<li>❌ Doesn't remove login page</li>";
echo "<li>❌ Doesn't delete authentication code</li>";
echo "<li>❌ Doesn't affect database security</li>";
echo "</ul>";
echo "</div>";
?>
