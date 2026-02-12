<?php
/**
 * Transaction Model
 * AI Budgeting Web App - Faulu Microfinance Bank
 */

require_once __DIR__ . '/../config/config.php';

class Transaction {
    private $conn;
    private $table_name = "transactions";
    private $wallets_table = "wallets";
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    // Create new transaction
    public function createTransaction($user_id, $amount, $type, $category, $date, $description, $budget_id = null) {
        try {
            // Start transaction
            $this->conn->beginTransaction();
            
            // Insert transaction
            $query = "INSERT INTO " . $this->table_name . " 
                     (user_id, budget_id, amount, type, category, date, description) 
                     VALUES (:user_id, :budget_id, :amount, :type, :category, :date, :description)";
            
            $stmt = $this->conn->prepare($query);
            
            $stmt->bindParam(":user_id", $user_id);
            $stmt->bindParam(":budget_id", $budget_id);
            $stmt->bindParam(":amount", $amount);
            $stmt->bindParam(":type", $type);
            $stmt->bindParam(":category", $category);
            $stmt->bindParam(":date", $date);
            $stmt->bindParam(":description", $description);
            
            if ($stmt->execute()) {
                $transaction_id = $this->conn->lastInsertId();
                
                // Update wallet balance
                if ($this->updateWalletBalance($user_id, $amount, $type)) {
                    $this->conn->commit();
                    return ['success' => true, 'transaction_id' => $transaction_id, 'message' => 'Transaction recorded successfully'];
                } else {
                    $this->conn->rollback();
                    return ['success' => false, 'message' => 'Transaction recorded but wallet update failed'];
                }
            } else {
                $this->conn->rollback();
                return ['success' => false, 'message' => 'Transaction creation failed'];
            }
        } catch(PDOException $exception) {
            $this->conn->rollback();
            return ['success' => false, 'message' => 'Database error: ' . $exception->getMessage()];
        }
    }
    
    // Update wallet balance
    private function updateWalletBalance($user_id, $amount, $type) {
        try {
            $query = "UPDATE " . $this->wallets_table . " 
                     SET balance = balance " . ($type === 'income' ? '+' : '-') . " :amount,
                         last_updated = NOW() 
                     WHERE user_id = :user_id";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":user_id", $user_id);
            $stmt->bindParam(":amount", $amount);
            
            return $stmt->execute();
        } catch(PDOException $exception) {
            return false;
        }
    }
    
    // Get user transactions
    public function getUserTransactions($user_id, $limit = 50, $offset = 0, $filters = []) {
        try {
            $query = "SELECT t.*, b.name as budget_name 
                     FROM " . $this->table_name . " t 
                     LEFT JOIN budgets b ON t.budget_id = b.id 
                     WHERE t.user_id = :user_id";
            
            $params = [':user_id' => $user_id];
            
            // Apply filters
            if (!empty($filters['type'])) {
                $query .= " AND t.type = :type";
                $params[':type'] = $filters['type'];
            }
            
            if (!empty($filters['category'])) {
                $query .= " AND t.category = :category";
                $params[':category'] = $filters['category'];
            }
            
            if (!empty($filters['date_from'])) {
                $query .= " AND t.date >= :date_from";
                $params[':date_from'] = $filters['date_from'];
            }
            
            if (!empty($filters['date_to'])) {
                $query .= " AND t.date <= :date_to";
                $params[':date_to'] = $filters['date_to'];
            }
            
            if (!empty($filters['budget_id'])) {
                $query .= " AND t.budget_id = :budget_id";
                $params[':budget_id'] = $filters['budget_id'];
            }
            
            $query .= " ORDER BY t.date DESC, t.created_at DESC LIMIT :limit OFFSET :offset";
            
            $stmt = $this->conn->prepare($query);
            
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            
            $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
            
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch(PDOException $exception) {
            return [];
        }
    }
    
    // Get transaction by ID
    public function getTransactionById($transaction_id, $user_id) {
        try {
            $query = "SELECT t.*, b.name as budget_name 
                     FROM " . $this->table_name . " t 
                     LEFT JOIN budgets b ON t.budget_id = b.id 
                     WHERE t.id = :transaction_id AND t.user_id = :user_id";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":transaction_id", $transaction_id);
            $stmt->bindParam(":user_id", $user_id);
            $stmt->execute();
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch(PDOException $exception) {
            return null;
        }
    }
    
    // Update transaction
    public function updateTransaction($transaction_id, $user_id, $amount, $type, $category, $date, $description, $budget_id = null) {
        try {
            // Get original transaction
            $original = $this->getTransactionById($transaction_id, $user_id);
            if (!$original) {
                return ['success' => false, 'message' => 'Transaction not found'];
            }
            
            // Start transaction
            $this->conn->beginTransaction();
            
            // Revert original transaction from wallet
            $revert_amount = $original['amount'];
            $revert_type = $original['type'] === 'income' ? 'expense' : 'income';
            $this->updateWalletBalance($user_id, $revert_amount, $revert_type);
            
            // Update transaction
            $query = "UPDATE " . $this->table_name . " 
                     SET amount = :amount, type = :type, category = :category, 
                         date = :date, description = :description, budget_id = :budget_id 
                     WHERE id = :transaction_id AND user_id = :user_id";
            
            $stmt = $this->conn->prepare($query);
            
            $stmt->bindParam(":transaction_id", $transaction_id);
            $stmt->bindParam(":user_id", $user_id);
            $stmt->bindParam(":amount", $amount);
            $stmt->bindParam(":type", $type);
            $stmt->bindParam(":category", $category);
            $stmt->bindParam(":date", $date);
            $stmt->bindParam(":description", $description);
            $stmt->bindParam(":budget_id", $budget_id);
            
            if ($stmt->execute()) {
                // Apply new transaction to wallet
                if ($this->updateWalletBalance($user_id, $amount, $type)) {
                    $this->conn->commit();
                    return ['success' => true, 'message' => 'Transaction updated successfully'];
                } else {
                    $this->conn->rollback();
                    return ['success' => false, 'message' => 'Transaction updated but wallet update failed'];
                }
            } else {
                $this->conn->rollback();
                return ['success' => false, 'message' => 'Transaction update failed'];
            }
        } catch(PDOException $exception) {
            $this->conn->rollback();
            return ['success' => false, 'message' => 'Database error: ' . $exception->getMessage()];
        }
    }
    
    // Delete transaction
    public function deleteTransaction($transaction_id, $user_id) {
        try {
            // Get transaction before deletion
            $transaction = $this->getTransactionById($transaction_id, $user_id);
            if (!$transaction) {
                return ['success' => false, 'message' => 'Transaction not found'];
            }
            
            // Start transaction
            $this->conn->beginTransaction();
            
            // Delete transaction
            $query = "DELETE FROM " . $this->table_name . " 
                     WHERE id = :transaction_id AND user_id = :user_id";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":transaction_id", $transaction_id);
            $stmt->bindParam(":user_id", $user_id);
            
            if ($stmt->execute()) {
                // Revert transaction from wallet
                $revert_amount = $transaction['amount'];
                $revert_type = $transaction['type'] === 'income' ? 'expense' : 'income';
                
                if ($this->updateWalletBalance($user_id, $revert_amount, $revert_type)) {
                    $this->conn->commit();
                    return ['success' => true, 'message' => 'Transaction deleted successfully'];
                } else {
                    $this->conn->rollback();
                    return ['success' => false, 'message' => 'Transaction deleted but wallet update failed'];
                }
            } else {
                $this->conn->rollback();
                return ['success' => false, 'message' => 'Transaction deletion failed'];
            }
        } catch(PDOException $exception) {
            $this->conn->rollback();
            return ['success' => false, 'message' => 'Database error: ' . $exception->getMessage()];
        }
    }
    
    // Get transaction summary
    public function getTransactionSummary($user_id, $filters = []) {
        try {
            $query = "SELECT 
                         SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END) as total_income,
                         SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) as total_expenses,
                         COUNT(*) as total_transactions,
                         COUNT(CASE WHEN type = 'income' THEN 1 END) as income_count,
                         COUNT(CASE WHEN type = 'expense' THEN 1 END) as expense_count
                     FROM " . $this->table_name . " 
                     WHERE user_id = :user_id";
            
            $params = [':user_id' => $user_id];
            
            // Apply filters
            if (!empty($filters['date_from'])) {
                $query .= " AND date >= :date_from";
                $params[':date_from'] = $filters['date_from'];
            }
            
            if (!empty($filters['date_to'])) {
                $query .= " AND date <= :date_to";
                $params[':date_to'] = $filters['date_to'];
            }
            
            $stmt = $this->conn->prepare($query);
            
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            
            $stmt->execute();
            
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Calculate net savings
            $result['net_savings'] = $result['total_income'] - $result['total_expenses'];
            
            return $result;
        } catch(PDOException $exception) {
            return [
                'total_income' => 0,
                'total_expenses' => 0,
                'total_transactions' => 0,
                'income_count' => 0,
                'expense_count' => 0,
                'net_savings' => 0
            ];
        }
    }
    
    // Get category-wise spending
    public function getCategorySpending($user_id, $filters = []) {
        try {
            $query = "SELECT category, 
                         SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END) as income,
                         SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) as expense,
                         COUNT(*) as transaction_count
                     FROM " . $this->table_name . " 
                     WHERE user_id = :user_id";
            
            $params = [':user_id' => $user_id];
            
            // Apply filters
            if (!empty($filters['date_from'])) {
                $query .= " AND date >= :date_from";
                $params[':date_from'] = $filters['date_from'];
            }
            
            if (!empty($filters['date_to'])) {
                $query .= " AND date <= :date_to";
                $params[':date_to'] = $filters['date_to'];
            }
            
            $query .= " GROUP BY category ORDER BY expense DESC";
            
            $stmt = $this->conn->prepare($query);
            
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch(PDOException $exception) {
            return [];
        }
    }
    
    // Get recent transactions
    public function getRecentTransactions($user_id, $limit = 10) {
        try {
            $query = "SELECT t.*, b.name as budget_name 
                     FROM " . $this->table_name . " t 
                     LEFT JOIN budgets b ON t.budget_id = b.id 
                     WHERE t.user_id = :user_id 
                     ORDER BY t.date DESC, t.created_at DESC 
                     LIMIT :limit";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":user_id", $user_id);
            $stmt->bindValue(":limit", (int)$limit, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch(PDOException $exception) {
            return [];
        }
    }
    
    // Get user wallet balance
    public function getWalletBalance($user_id) {
        try {
            $query = "SELECT balance, last_updated FROM " . $this->wallets_table . " 
                     WHERE user_id = :user_id";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":user_id", $user_id);
            $stmt->execute();
            
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            return $result ? [
                'balance' => floatval($result['balance']),
                'last_updated' => $result['last_updated']
            ] : ['balance' => 0, 'last_updated' => null];
        } catch(PDOException $exception) {
            return ['balance' => 0, 'last_updated' => null];
        }
    }
    
    // Get available categories for user
    public function getAvailableCategories($user_id) {
        try {
            // Get categories from user's budgets
            $query = "SELECT DISTINCT name FROM budget_categories bc 
                     JOIN budgets b ON bc.budget_id = b.id 
                     WHERE b.user_id = :user_id AND b.status = 'active'";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":user_id", $user_id);
            $stmt->execute();
            
            $budget_categories = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            // Get predefined categories
            $predefined = json_decode(PREDEFINED_CATEGORIES, true);
            
            // Merge and remove duplicates
            $all_categories = array_unique(array_merge($budget_categories, $predefined));
            
            return array_values($all_categories);
        } catch(PDOException $exception) {
            return json_decode(PREDEFINED_CATEGORIES, true);
        }
    }
}
?>
