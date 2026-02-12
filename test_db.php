<?php
// Test Database Connection for AI Budgeting System
echo "<h2>Database Connection Test</h2>";

// Test with mysqli
echo "<h3>Testing mysqli connection...</h3>";
if (extension_loaded('mysqli')) {
    echo "✓ mysqli extension is loaded<br>";
    
    try {
        $conn = new mysqli("localhost", "root", "", "budgeting_app");
        if ($conn->connect_error) {
            echo "✗ Connection failed: " . $conn->connect_error . "<br>";
        } else {
            echo "✓ Connected to database 'budgeting_app' successfully<br>";
            
            // Check if tables exist
            $result = $conn->query("SHOW TABLES");
            $tables = [];
            while ($row = $result->fetch_array()) {
                $tables[] = $row[0];
            }
            
            if (count($tables) > 0) {
                echo "✓ Found " . count($tables) . " tables: " . implode(", ", $tables) . "<br>";
                
                // Check if users table has data
                if (in_array('users', $tables)) {
                    $result = $conn->query("SELECT COUNT(*) as count FROM users");
                    $row = $result->fetch_assoc();
                    echo "✓ Users table has " . $row['count'] . " records<br>";
                    
                    // Check for demo user
                    $result = $conn->query("SELECT email FROM users WHERE email = 'demo@faulu.co.ke'");
                    if ($result->num_rows > 0) {
                        echo "✓ Demo user exists (demo@faulu.co.ke)<br>";
                    } else {
                        echo "ℹ Demo user not found<br>";
                    }
                }
            } else {
                echo "✗ No tables found. Please run database setup.<br>";
            }
            
            $conn->close();
        }
    } catch (Exception $e) {
        echo "✗ Error: " . $e->getMessage() . "<br>";
    }
} else {
    echo "✗ mysqli extension is NOT loaded<br>";
    echo "Please enable it in php.ini (uncomment extension=mysqli)<br>";
}

echo "<br>";

// Test with PDO
echo "<h3>Testing PDO connection...</h3>";
if (extension_loaded('pdo_mysql')) {
    echo "✓ pdo_mysql extension is loaded<br>";
    
    try {
        $pdo = new PDO("mysql:host=localhost;dbname=budgeting_app", "root", "");
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        echo "✓ PDO connection successful<br>";
        $pdo = null;
    } catch (PDOException $e) {
        echo "✗ PDO connection failed: " . $e->getMessage() . "<br>";
    }
} else {
    echo "✗ pdo_mysql extension is NOT loaded<br>";
    echo "Please enable it in php.ini (uncomment extension=pdo_mysql)<br>";
}

echo "<br>";

// Check PHP extensions
echo "<h3>PHP Extensions Status:</h3>";
$extensions = ['mysqli', 'pdo_mysql', 'openssl', 'mbstring', 'json'];
foreach ($extensions as $ext) {
    $status = extension_loaded($ext) ? "✓" : "✗";
    echo "$status $ext<br>";
}

echo "<br>";
echo "<h3>Next Steps:</h3>";
echo "1. If all tests pass ✓, your database is ready<br>";
echo "2. Access the application: <a href='index.html'>AI Budgeting System</a><br>";
echo "3. Register a new account or use demo: demo@faulu.co.ke / password123<br>";

if (!extension_loaded('mysqli') || !extension_loaded('pdo_mysql')) {
    echo "<br><strong>⚠️ Action Required:</strong><br>";
    echo "Edit your XAMPP php.ini file and uncomment:<br>";
    echo "extension=mysqli<br>";
    echo "extension=pdo_mysql<br>";
    echo "Then restart Apache service<br>";
}
?>
