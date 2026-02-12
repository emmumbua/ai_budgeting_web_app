<?php
/**
 * Transaction Controller
 * AI Budgeting Web App - Faulu Microfinance Bank
 */

require_once __DIR__ . '/../models/Transaction.php';

class TransactionController {
    private $transaction;
    
    public function __construct() {
        $database = new Database();
        $db = $database->getConnection();
        $this->transaction = new Transaction($db);
    }
    
    // Create transaction
    public function createTransaction() {
        header('Content-Type: application/json');
        
        if (!isLoggedIn()) {
            echo json_encode(['success' => false, 'message' => 'Not authenticated']);
            return;
        }
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = json_decode(file_get_contents('php://input'), true);
            
            $amount = $data['amount'] ?? '';
            $type = $data['type'] ?? '';
            $category = $data['category'] ?? '';
            $date = $data['date'] ?? '';
            $description = $data['description'] ?? '';
            $budget_id = $data['budget_id'] ?? null;
            
            // Validation
            if (empty($amount) || empty($type) || empty($category) || empty($date)) {
                echo json_encode(['success' => false, 'message' => 'Amount, type, category, and date are required']);
                return;
            }
            
            if (!in_array($type, ['income', 'expense'])) {
                echo json_encode(['success' => false, 'message' => 'Invalid transaction type']);
                return;
            }
            
            if (!is_numeric($amount) || floatval($amount) <= 0) {
                echo json_encode(['success' => false, 'message' => 'Amount must be a positive number']);
                return;
            }
            
            // Validate date
            if (!DateTime::createFromFormat('Y-m-d', $date)) {
                echo json_encode(['success' => false, 'message' => 'Invalid date format']);
                return;
            }
            
            // Validate budget_id if provided
            if ($budget_id && !is_numeric($budget_id)) {
                echo json_encode(['success' => false, 'message' => 'Invalid budget ID']);
                return;
            }
            
            $user_id = getUserId();
            $result = $this->transaction->createTransaction($user_id, $amount, $type, $category, $date, $description, $budget_id);
            echo json_encode($result);
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
        }
    }
    
    // Get user transactions
    public function getUserTransactions() {
        header('Content-Type: application/json');
        
        if (!isLoggedIn()) {
            echo json_encode(['success' => false, 'message' => 'Not authenticated']);
            return;
        }
        
        $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 50;
        $offset = isset($_GET['offset']) ? intval($_GET['offset']) : 0;
        
        $filters = [];
        if (isset($_GET['type'])) $filters['type'] = $_GET['type'];
        if (isset($_GET['category'])) $filters['category'] = $_GET['category'];
        if (isset($_GET['date_from'])) $filters['date_from'] = $_GET['date_from'];
        if (isset($_GET['date_to'])) $filters['date_to'] = $_GET['date_to'];
        if (isset($_GET['budget_id'])) $filters['budget_id'] = $_GET['budget_id'];
        
        $user_id = getUserId();
        $transactions = $this->transaction->getUserTransactions($user_id, $limit, $offset, $filters);
        
        echo json_encode(['success' => true, 'transactions' => $transactions]);
    }
    
    // Get transaction details
    public function getTransactionDetails() {
        header('Content-Type: application/json');
        
        if (!isLoggedIn()) {
            echo json_encode(['success' => false, 'message' => 'Not authenticated']);
            return;
        }
        
        $transaction_id = $_GET['transaction_id'] ?? '';
        
        if (empty($transaction_id) || !is_numeric($transaction_id)) {
            echo json_encode(['success' => false, 'message' => 'Invalid transaction ID']);
            return;
        }
        
        $user_id = getUserId();
        $transaction = $this->transaction->getTransactionById($transaction_id, $user_id);
        
        if ($transaction) {
            echo json_encode(['success' => true, 'transaction' => $transaction]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Transaction not found']);
        }
    }
    
    // Update transaction
    public function updateTransaction() {
        header('Content-Type: application/json');
        
        if (!isLoggedIn()) {
            echo json_encode(['success' => false, 'message' => 'Not authenticated']);
            return;
        }
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = json_decode(file_get_contents('php://input'), true);
            
            $transaction_id = $data['transaction_id'] ?? '';
            $amount = $data['amount'] ?? '';
            $type = $data['type'] ?? '';
            $category = $data['category'] ?? '';
            $date = $data['date'] ?? '';
            $description = $data['description'] ?? '';
            $budget_id = $data['budget_id'] ?? null;
            
            // Validation
            if (empty($transaction_id) || empty($amount) || empty($type) || empty($category) || empty($date)) {
                echo json_encode(['success' => false, 'message' => 'Transaction ID, amount, type, category, and date are required']);
                return;
            }
            
            if (!in_array($type, ['income', 'expense'])) {
                echo json_encode(['success' => false, 'message' => 'Invalid transaction type']);
                return;
            }
            
            if (!is_numeric($amount) || floatval($amount) <= 0) {
                echo json_encode(['success' => false, 'message' => 'Amount must be a positive number']);
                return;
            }
            
            if (!DateTime::createFromFormat('Y-m-d', $date)) {
                echo json_encode(['success' => false, 'message' => 'Invalid date format']);
                return;
            }
            
            if ($budget_id && !is_numeric($budget_id)) {
                echo json_encode(['success' => false, 'message' => 'Invalid budget ID']);
                return;
            }
            
            $user_id = getUserId();
            $result = $this->transaction->updateTransaction($transaction_id, $user_id, $amount, $type, $category, $date, $description, $budget_id);
            echo json_encode($result);
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
        }
    }
    
    // Delete transaction
    public function deleteTransaction() {
        header('Content-Type: application/json');
        
        if (!isLoggedIn()) {
            echo json_encode(['success' => false, 'message' => 'Not authenticated']);
            return;
        }
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = json_decode(file_get_contents('php://input'), true);
            $transaction_id = $data['transaction_id'] ?? '';
            
            if (empty($transaction_id) || !is_numeric($transaction_id)) {
                echo json_encode(['success' => false, 'message' => 'Invalid transaction ID']);
                return;
            }
            
            $user_id = getUserId();
            $result = $this->transaction->deleteTransaction($transaction_id, $user_id);
            echo json_encode($result);
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
        }
    }
    
    // Get transaction summary
    public function getTransactionSummary() {
        header('Content-Type: application/json');
        
        if (!isLoggedIn()) {
            echo json_encode(['success' => false, 'message' => 'Not authenticated']);
            return;
        }
        
        $filters = [];
        if (isset($_GET['date_from'])) $filters['date_from'] = $_GET['date_from'];
        if (isset($_GET['date_to'])) $filters['date_to'] = $_GET['date_to'];
        
        $user_id = getUserId();
        $summary = $this->transaction->getTransactionSummary($user_id, $filters);
        
        echo json_encode(['success' => true, 'summary' => $summary]);
    }
    
    // Get category-wise spending
    public function getCategorySpending() {
        header('Content-Type: application/json');
        
        if (!isLoggedIn()) {
            echo json_encode(['success' => false, 'message' => 'Not authenticated']);
            return;
        }
        
        $filters = [];
        if (isset($_GET['date_from'])) $filters['date_from'] = $_GET['date_from'];
        if (isset($_GET['date_to'])) $filters['date_to'] = $_GET['date_to'];
        
        $user_id = getUserId();
        $spending = $this->transaction->getCategorySpending($user_id, $filters);
        
        echo json_encode(['success' => true, 'spending' => $spending]);
    }
    
    // Get recent transactions
    public function getRecentTransactions() {
        header('Content-Type: application/json');
        
        if (!isLoggedIn()) {
            echo json_encode(['success' => false, 'message' => 'Not authenticated']);
            return;
        }
        
        $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 10;
        
        $user_id = getUserId();
        $transactions = $this->transaction->getRecentTransactions($user_id, $limit);
        
        echo json_encode(['success' => true, 'transactions' => $transactions]);
    }
    
    // Get wallet balance
    public function getWalletBalance() {
        header('Content-Type: application/json');
        
        if (!isLoggedIn()) {
            echo json_encode(['success' => false, 'message' => 'Not authenticated']);
            return;
        }
        
        $user_id = getUserId();
        $wallet = $this->transaction->getWalletBalance($user_id);
        
        echo json_encode(['success' => true, 'wallet' => $wallet]);
    }
    
    // Get available categories
    public function getAvailableCategories() {
        header('Content-Type: application/json');
        
        if (!isLoggedIn()) {
            echo json_encode(['success' => false, 'message' => 'Not authenticated']);
            return;
        }
        
        $user_id = getUserId();
        $categories = $this->transaction->getAvailableCategories($user_id);
        
        echo json_encode(['success' => true, 'categories' => $categories]);
    }
}
?>
