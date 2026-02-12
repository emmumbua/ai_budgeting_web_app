<?php
/**
 * Budget Controller
 * AI Budgeting Web App - Faulu Microfinance Bank
 */

require_once __DIR__ . '/../models/Budget.php';

class BudgetController {
    private $budget;
    
    public function __construct() {
        $database = new Database();
        $db = $database->getConnection();
        $this->budget = new Budget($db);
    }
    
    // Create budget
    public function createBudget() {
        header('Content-Type: application/json');
        
        if (!isLoggedIn()) {
            echo json_encode(['success' => false, 'message' => 'Not authenticated']);
            return;
        }
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = json_decode(file_get_contents('php://input'), true);
            
            $name = $data['name'] ?? '';
            $duration = $data['duration'] ?? '';
            $categories = $data['categories'] ?? [];
            
            // Validation
            if (empty($name) || empty($duration) || empty($categories)) {
                echo json_encode(['success' => false, 'message' => 'Budget name, duration, and categories are required']);
                return;
            }
            
            if (!in_array($duration, ['weekly', 'monthly'])) {
                echo json_encode(['success' => false, 'message' => 'Invalid duration']);
                return;
            }
            
            // Validate categories
            $total_allocation = 0;
            foreach ($categories as $category) {
                if (empty($category['name']) || !isset($category['allocation']) || floatval($category['allocation']) <= 0) {
                    echo json_encode(['success' => false, 'message' => 'Each category must have a name and positive allocation']);
                    return;
                }
                $total_allocation += floatval($category['allocation']);
            }
            
            if ($total_allocation <= 0) {
                echo json_encode(['success' => false, 'message' => 'Total allocation must be greater than 0']);
                return;
            }
            
            $user_id = getUserId();
            $result = $this->budget->createBudget($user_id, $name, $duration, $categories);
            echo json_encode($result);
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
        }
    }
    
    // Get user budgets
    public function getUserBudgets() {
        header('Content-Type: application/json');
        
        if (!isLoggedIn()) {
            echo json_encode(['success' => false, 'message' => 'Not authenticated']);
            return;
        }
        
        $user_id = getUserId();
        $budgets = $this->budget->getUserBudgets($user_id);
        
        echo json_encode(['success' => true, 'budgets' => $budgets]);
    }
    
    // Get budget details
    public function getBudgetDetails() {
        header('Content-Type: application/json');
        
        if (!isLoggedIn()) {
            echo json_encode(['success' => false, 'message' => 'Not authenticated']);
            return;
        }
        
        $budget_id = $_GET['budget_id'] ?? '';
        
        if (empty($budget_id) || !is_numeric($budget_id)) {
            echo json_encode(['success' => false, 'message' => 'Invalid budget ID']);
            return;
        }
        
        $user_id = getUserId();
        $budget = $this->budget->getBudgetDetails($budget_id, $user_id);
        
        if ($budget) {
            echo json_encode(['success' => true, 'budget' => $budget]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Budget not found']);
        }
    }
    
    // Update budget
    public function updateBudget() {
        header('Content-Type: application/json');
        
        if (!isLoggedIn()) {
            echo json_encode(['success' => false, 'message' => 'Not authenticated']);
            return;
        }
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = json_decode(file_get_contents('php://input'), true);
            
            $budget_id = $data['budget_id'] ?? '';
            $name = $data['name'] ?? '';
            $duration = $data['duration'] ?? '';
            $categories = $data['categories'] ?? [];
            
            // Validation
            if (empty($budget_id) || empty($name) || empty($duration) || empty($categories)) {
                echo json_encode(['success' => false, 'message' => 'Budget ID, name, duration, and categories are required']);
                return;
            }
            
            if (!in_array($duration, ['weekly', 'monthly'])) {
                echo json_encode(['success' => false, 'message' => 'Invalid duration']);
                return;
            }
            
            // Validate categories
            $total_allocation = 0;
            foreach ($categories as $category) {
                if (empty($category['name']) || !isset($category['allocation']) || floatval($category['allocation']) <= 0) {
                    echo json_encode(['success' => false, 'message' => 'Each category must have a name and positive allocation']);
                    return;
                }
                $total_allocation += floatval($category['allocation']);
            }
            
            if ($total_allocation <= 0) {
                echo json_encode(['success' => false, 'message' => 'Total allocation must be greater than 0']);
                return;
            }
            
            $user_id = getUserId();
            $result = $this->budget->updateBudget($budget_id, $user_id, $name, $duration, $categories);
            echo json_encode($result);
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
        }
    }
    
    // Delete budget
    public function deleteBudget() {
        header('Content-Type: application/json');
        
        if (!isLoggedIn()) {
            echo json_encode(['success' => false, 'message' => 'Not authenticated']);
            return;
        }
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = json_decode(file_get_contents('php://input'), true);
            $budget_id = $data['budget_id'] ?? '';
            
            if (empty($budget_id) || !is_numeric($budget_id)) {
                echo json_encode(['success' => false, 'message' => 'Invalid budget ID']);
                return;
            }
            
            $user_id = getUserId();
            $result = $this->budget->deleteBudget($budget_id, $user_id);
            echo json_encode($result);
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
        }
    }
    
    // Get budget progress
    public function getBudgetProgress() {
        header('Content-Type: application/json');
        
        if (!isLoggedIn()) {
            echo json_encode(['success' => false, 'message' => 'Not authenticated']);
            return;
        }
        
        $budget_id = $_GET['budget_id'] ?? '';
        
        if (empty($budget_id) || !is_numeric($budget_id)) {
            echo json_encode(['success' => false, 'message' => 'Invalid budget ID']);
            return;
        }
        
        $user_id = getUserId();
        $progress = $this->budget->getBudgetProgress($budget_id, $user_id);
        
        if ($progress) {
            echo json_encode(['success' => true, 'progress' => $progress]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Budget not found']);
        }
    }
    
    // Get active budgets
    public function getActiveBudgets() {
        header('Content-Type: application/json');
        
        if (!isLoggedIn()) {
            echo json_encode(['success' => false, 'message' => 'Not authenticated']);
            return;
        }
        
        $user_id = getUserId();
        $budgets = $this->budget->getActiveBudgets($user_id);
        
        echo json_encode(['success' => true, 'budgets' => $budgets]);
    }
    
    // Archive expired budgets
    public function archiveExpiredBudgets() {
        header('Content-Type: application/json');
        
        if (!isLoggedIn()) {
            echo json_encode(['success' => false, 'message' => 'Not authenticated']);
            return;
        }
        
        $archived_count = $this->budget->archiveExpiredBudgets();
        
        echo json_encode([
            'success' => true, 
            'message' => "Archived {$archived_count} expired budgets",
            'archived_count' => $archived_count
        ]);
    }
}
?>
