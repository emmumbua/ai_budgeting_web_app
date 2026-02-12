<?php
/**
 * AI API Endpoints
 * AI Budgeting Web App - Faulu Microfinance Bank
 */

// Start session
session_start();

// TEMPORARY DEVELOPMENT BYPASS - DISABLE FOR PRODUCTION
define('BYPASS_AUTH', true);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../controllers/AIController.php';

// Enable CORS
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Check if user is authenticated for all AI endpoints
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit();
}

$controller = new AIController();
$action = $_GET['action'] ?? '';

switch ($action) {
    case 'chat':
        $controller->chat();
        break;
        
    case 'history':
        $controller->getConversationHistory();
        break;
        
    case 'analysis':
        $controller->getSpendingAnalysis();
        break;
        
    case 'insights':
        $controller->getInsights();
        break;
        
    case 'clear':
        $controller->clearHistory();
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}
?>
