<?php
/**
 * Development Mode Toggle
 * Use this file to easily enable/disable authentication bypass
 */

echo "<h1>🔧 Development Mode Control</h1>";

// Check current status
$auth_files = [
    'backend/api/auth.php',
    'backend/api/user.php', 
    'backend/api/budget.php',
    'backend/api/transaction.php',
    'backend/api/ai.php',
    'backend/api/report.php'
];

$enabled_count = 0;
$total_count = count($auth_files);

foreach ($auth_files as $file) {
    if (file_exists($file)) {
        $content = file_get_contents($file);
        if (strpos($content, "define('BYPASS_AUTH', true)") !== false) {
            $enabled_count++;
        }
    }
}

echo "<h2>📊 Current Status</h2>";
echo "<div style='background: #f8f9fa; padding: 20px; border-radius: 10px;'>";
echo "<p><strong>Authentication Bypass:</strong> ";
if ($enabled_count === $total_count) {
    echo "<span style='color: #28a745; font-weight: bold;'>ENABLED</span> 🟢</p>";
    echo "<p>You can access all features without logging in.</p>";
} else {
    echo "<span style='color: #dc3545; font-weight: bold;'>DISABLED</span> 🔴</p>";
    echo "<p>You must login to access features.</p>";
}
echo "<p><small>Enabled in $enabled_count/$total_count API files</small></p>";
echo "</div>";

echo "<h2>🔧 Quick Actions</h2>";
echo "<div style='display: flex; gap: 10px; margin-bottom: 20px;'>";

// Enable bypass button
echo "<form method='post' style='display: inline;'>";
echo "<input type='hidden' name='action' value='enable'>";
echo "<button type='submit' style='background: #28a745; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer;'>🟢 Enable Bypass</button>";
echo "</form>";

// Disable bypass button  
echo "<form method='post' style='display: inline;'>";
echo "<input type='hidden' name='action' value='disable'>";
echo "<button type='submit' style='background: #dc3545; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer;'>🔴 Disable Bypass</button>";
echo "</form>";

echo "</div>";

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    foreach ($auth_files as $file) {
        if (file_exists($file)) {
            $content = file_get_contents($file);
            
            if ($action === 'enable') {
                // Enable bypass
                if (strpos($content, "define('BYPASS_AUTH', true)") === false) {
                    $content = str_replace(
                        "// Start session\nsession_start();",
                        "// Start session\nsession_start();\n\n// TEMPORARY DEVELOPMENT BYPASS - DISABLE FOR PRODUCTION\ndefine('BYPASS_AUTH', true);",
                        $content
                    );
                }
            } else {
                // Disable bypass
                $content = preg_replace(
                    "/\n\/\/ TEMPORARY DEVELOPMENT BYPASS - DISABLE FOR PRODUCTION\ndefine\('BYPASS_AUTH', true\);/",
                    "",
                    $content
                );
            }
            
            file_put_contents($file, $content);
        }
    }
    
    // Redirect to refresh status
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

echo "<h2>📱 Quick Access Links</h2>";
echo "<div style='background: #e3f2fd; padding: 15px; border-radius: 5px;'>";
echo "<h4>Direct Access (No Login Required):</h4>";
echo "<ul>";
echo "<li><a href='frontend/dashboard.html' target='_blank'>📊 Dashboard</a></li>";
echo "<li><a href='frontend/budgets.html' target='_blank'>💰 Budgets</a></li>";
echo "<li><a href='frontend/transactions.html' target='_blank'>💸 Transactions</a></li>";
echo "<li><a href='frontend/ai-advisor.html' target='_blank'>🤖 AI Advisor</a></li>";
echo "<li><a href='frontend/reports.html' target='_blank'>📈 Reports</a></li>";
echo "<li><a href='frontend/profile.html' target='_blank'>👤 Profile</a></li>";
echo "</ul>";
echo "</div>";

echo "<h2>⚠️ Important Notes</h2>";
echo "<div style='background: #fff3cd; padding: 15px; border-radius: 5px; border-left: 4px solid #ffc107;'>";
echo "<h4>Development Mode Only:</h4>";
echo "<ul>";
echo "<li><strong>Security:</strong> Never enable bypass in production</li>";
echo "<li><strong>Testing:</strong> Perfect for feature development and testing</li>";
echo "<li><strong>Demo Data:</strong> Uses demo user (ID: 1) for all operations</li>";
echo "<li><strong>Database:</strong> All changes affect real database</li>";
echo "</ul>";
echo "</div>";

echo "<h2>🔄 How to Disable</h2>";
echo "<div style='background: #d1ecf1; padding: 15px; border-radius: 5px; border-left: 4px solid #17a2b8;'>";
echo "<p>To restore normal authentication:</p>";
echo "<ol>";
echo "<li>Click '🔴 Disable Bypass' button above</li>";
echo "<li>Or manually remove <code>define('BYPASS_AUTH', true);</code> from API files</li>";
echo "<li>Restart web server if needed</li>";
echo "</ol>";
echo "</div>";

echo "<hr>";
echo "<p><small><strong>Current Mode:</strong> " . ($enabled_count === $total_count ? "Development (Bypass Enabled)" : "Production (Authentication Required)") . "</small></p>";
?>
