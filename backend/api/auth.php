<?php
/**
 * Authentication API Endpoints
 * AI Budgeting Web App - Faulu Microfinance Bank
 */

// Start session
session_start();

// TEMPORARY DEVELOPMENT BYPASS - DISABLE FOR PRODUCTION
define('BYPASS_AUTH', true);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../controllers/UserController.php';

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

$controller = new UserController();
$action = $_GET['action'] ?? '';

switch ($action) {
    case 'register':
        $controller->register();
        break;
        
    case 'login':
        $controller->login();
        break;
        
    case 'logout':
        $controller->logout();
        break;
        
    case 'check':
        if (BYPASS_AUTH) {
            // Temporary bypass for development
            echo json_encode([
                'success' => true, 
                'authenticated' => true,
                'user' => [
                    'id' => 1,
                    'full_name' => 'Demo User',
                    'email' => 'demo@faulu.co.ke',
                    'role' => 'user'
                ],
                'bypass' => true
            ]);
        } else {
            $controller->checkAuth();
        }
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}
?>
