<?php
/**
 * Budget API Endpoints
 * AI Budgeting Web App - Faulu Microfinance Bank
 */

// Start session
session_start();

// TEMPORARY DEVELOPMENT BYPASS - DISABLE FOR PRODUCTION
define('BYPASS_AUTH', true);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../controllers/BudgetController.php';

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

// Check if user is authenticated for all budget endpoints
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit();
}

$controller = new BudgetController();
$action = $_GET['action'] ?? '';

switch ($action) {
    case 'create':
        $controller->createBudget();
        break;
        
    case 'list':
        $controller->getUserBudgets();
        break;
        
    case 'details':
        $controller->getBudgetDetails();
        break;
        
    case 'update':
        $controller->updateBudget();
        break;
        
    case 'delete':
        $controller->deleteBudget();
        break;
        
    case 'progress':
        $controller->getBudgetProgress();
        break;
        
    case 'active':
        $controller->getActiveBudgets();
        break;
        
    case 'archive':
        $controller->archiveExpiredBudgets();
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}
?>
