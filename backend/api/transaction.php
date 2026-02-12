<?php
/**
 * Transaction API Endpoints
 * AI Budgeting Web App - Faulu Microfinance Bank
 */

// Start session
session_start();

// TEMPORARY DEVELOPMENT BYPASS - DISABLE FOR PRODUCTION
define('BYPASS_AUTH', true);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../controllers/TransactionController.php';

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

// Check if user is authenticated for all transaction endpoints
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit();
}

$controller = new TransactionController();
$action = $_GET['action'] ?? '';

switch ($action) {
    case 'create':
        $controller->createTransaction();
        break;
        
    case 'list':
        $controller->getUserTransactions();
        break;
        
    case 'details':
        $controller->getTransactionDetails();
        break;
        
    case 'update':
        $controller->updateTransaction();
        break;
        
    case 'delete':
        $controller->deleteTransaction();
        break;
        
    case 'summary':
        $controller->getTransactionSummary();
        break;
        
    case 'category-spending':
        $controller->getCategorySpending();
        break;
        
    case 'recent':
        $controller->getRecentTransactions();
        break;
        
    case 'wallet':
        $controller->getWalletBalance();
        break;
        
    case 'categories':
        $controller->getAvailableCategories();
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}
?>
