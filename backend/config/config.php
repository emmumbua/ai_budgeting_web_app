<?php
/**
 * Application Configuration
 * AI Budgeting Web App - Faulu Microfinance Bank
 */

// Session Configuration
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 0); // Set to 1 when using HTTPS

// Application Constants
define('APP_NAME', 'AI Budgeting System');
define('APP_VERSION', '1.0.0');
define('APP_URL', 'http://localhost/AI%20BUDGETING%20WEB%20APP');
define('ROOT_PATH', $_SERVER['DOCUMENT_ROOT'] . '/AI%20BUDGETING%20WEB%20APP');

// Security Constants
define('HASH_COST', 12);
define('SESSION_LIFETIME', 86400); // 24 hours
define('REMEMBER_LIFETIME', 2592000); // 30 days

// Currency and Locale
define('CURRENCY', 'KES');
define('CURRENCY_SYMBOL', 'KES ');
define('DATE_FORMAT', 'Y-m-d');
define('DATETIME_FORMAT', 'Y-m-d H:i:s');

// Budget Categories (Predefined)
define('PREDEFINED_CATEGORIES', json_encode([
    'Food & Groceries',
    'Transportation',
    'Utilities',
    'Entertainment',
    'Healthcare',
    'Shopping',
    'Education',
    'Savings',
    'Debt Repayment',
    'Other'
]));

// Error Reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Timezone
date_default_timezone_set('Africa/Nairobi');

// Include database configuration
require_once __DIR__ . '/database.php';

// Start session
session_start();

// Helper Functions
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

function validatePassword($password) {
    // Minimum 8 characters, at least 1 uppercase, 1 lowercase, 1 number
    return preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)[a-zA-Z\d@$!%*?&]{8,}$/', $password);
}

function generateToken() {
    return bin2hex(random_bytes(32));
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function getUserId() {
    return $_SESSION['user_id'] ?? null;
}

function redirect($url) {
    header("Location: " . $url);
    exit();
}

function flashMessage($type, $message) {
    $_SESSION['flash'][$type] = $message;
}

function getFlashMessage($type) {
    $message = $_SESSION['flash'][$type] ?? '';
    unset($_SESSION['flash'][$type]);
    return $message;
}

// CORS Headers for API
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");
?>
