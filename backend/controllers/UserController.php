<?php
/**
 * User Controller
 * AI Budgeting Web App - Faulu Microfinance Bank
 */

require_once __DIR__ . '/../models/User.php';

class UserController {
    private $user;
    
    public function __construct() {
        $database = new Database();
        $db = $database->getConnection();
        $this->user = new User($db);
    }
    
    // Handle registration
    public function register() {
        header('Content-Type: application/json');
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = json_decode(file_get_contents('php://input'), true);
            
            $full_name = $data['full_name'] ?? '';
            $email = $data['email'] ?? '';
            $phone = $data['phone'] ?? '';
            $password = $data['password'] ?? '';
            $confirm_password = $data['confirm_password'] ?? '';
            
            // Validation
            if (empty($full_name) || empty($email) || empty($password)) {
                echo json_encode(['success' => false, 'message' => 'Full name, email, and password are required']);
                return;
            }
            
            if (!validateEmail($email)) {
                echo json_encode(['success' => false, 'message' => 'Invalid email format']);
                return;
            }
            
            if ($password !== $confirm_password) {
                echo json_encode(['success' => false, 'message' => 'Passwords do not match']);
                return;
            }
            
            // Register user
            $result = $this->user->register($full_name, $email, $phone, $password);
            echo json_encode($result);
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
        }
    }
    
    // Handle login
    public function login() {
        header('Content-Type: application/json');
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = json_decode(file_get_contents('php://input'), true);
            
            $email = $data['email'] ?? '';
            $password = $data['password'] ?? '';
            $remember = $data['remember'] ?? false;
            
            // Validation
            if (empty($email) || empty($password)) {
                echo json_encode(['success' => false, 'message' => 'Email and password are required']);
                return;
            }
            
            // Login user
            $result = $this->user->login($email, $password, $remember);
            echo json_encode($result);
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
        }
    }
    
    // Handle logout
    public function logout() {
        header('Content-Type: application/json');
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $result = $this->user->logout();
            echo json_encode($result);
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
        }
    }
    
    // Get user profile
    public function getProfile() {
        header('Content-Type: application/json');
        
        if (defined('BYPASS_AUTH') && BYPASS_AUTH) {
            // Temporary bypass for development
            echo json_encode([
                'success' => true,
                'user' => [
                    'id' => 1,
                    'full_name' => 'Demo User',
                    'email' => 'demo@faulu.co.ke',
                    'phone' => '+254 700 000000',
                    'role' => 'user',
                    'created_at' => '2024-01-01 00:00:00',
                    'last_login' => date('Y-m-d H:i:s'),
                    'is_verified' => 1
                ],
                'bypass' => true
            ]);
            return;
        }
        
        if (!isLoggedIn()) {
            echo json_encode(['success' => false, 'message' => 'Not authenticated']);
            return;
        }
        
        $user_id = getUserId();
        $user_data = $this->user->getUserById($user_id);
        
        if ($user_data) {
            echo json_encode(['success' => true, 'user' => $user_data]);
        } else {
            echo json_encode(['success' => false, 'message' => 'User not found']);
        }
    }
    
    // Update user profile
    public function updateProfile() {
        header('Content-Type: application/json');
        
        if (!isLoggedIn()) {
            echo json_encode(['success' => false, 'message' => 'Not authenticated']);
            return;
        }
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = json_decode(file_get_contents('php://input'), true);
            
            $full_name = $data['full_name'] ?? '';
            $email = $data['email'] ?? '';
            $phone = $data['phone'] ?? '';
            
            // Validation
            if (empty($full_name) || empty($email)) {
                echo json_encode(['success' => false, 'message' => 'Full name and email are required']);
                return;
            }
            
            if (!validateEmail($email)) {
                echo json_encode(['success' => false, 'message' => 'Invalid email format']);
                return;
            }
            
            $user_id = getUserId();
            $result = $this->user->updateProfile($user_id, $full_name, $email, $phone);
            echo json_encode($result);
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
        }
    }
    
    // Change password
    public function changePassword() {
        header('Content-Type: application/json');
        
        if (!isLoggedIn()) {
            echo json_encode(['success' => false, 'message' => 'Not authenticated']);
            return;
        }
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = json_decode(file_get_contents('php://input'), true);
            
            $current_password = $data['current_password'] ?? '';
            $new_password = $data['new_password'] ?? '';
            $confirm_password = $data['confirm_password'] ?? '';
            
            // Validation
            if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
                echo json_encode(['success' => false, 'message' => 'All password fields are required']);
                return;
            }
            
            if ($new_password !== $confirm_password) {
                echo json_encode(['success' => false, 'message' => 'New passwords do not match']);
                return;
            }
            
            $user_id = getUserId();
            $result = $this->user->changePassword($user_id, $current_password, $new_password);
            echo json_encode($result);
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
        }
    }
    
    // Check authentication status
    public function checkAuth() {
        header('Content-Type: application/json');
        
        if (isLoggedIn()) {
            $user_id = getUserId();
            $user_data = $this->user->getUserById($user_id);
            echo json_encode(['success' => true, 'authenticated' => true, 'user' => $user_data]);
        } else {
            echo json_encode(['success' => true, 'authenticated' => false]);
        }
    }
}
?>
