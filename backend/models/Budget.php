<?php
/**
 * Budget Model
 * AI Budgeting Web App - Faulu Microfinance Bank
 */

require_once __DIR__ . '/../config/config.php';

class Budget {
    private $conn;
    private $budget_table = "budgets";
    private $categories_table = "budget_categories";
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    // Create new budget
    public function createBudget($user_id, $name, $duration, $categories) {
        try {
            // Calculate total allocated amount
            $total_allocated = 0;
            foreach ($categories as $category) {
                $total_allocated += floatval($category['allocation']);
            }
            
            // Calculate start and end dates based on duration
            $start_date = date('Y-m-d');
            $end_date = $this->calculateEndDate($start_date, $duration);
            
            // Insert budget
            $query = "INSERT INTO " . $this->budget_table . " 
                     (user_id, name, duration, total_allocated, start_date, end_date, status) 
                     VALUES (:user_id, :name, :duration, :total_allocated, :start_date, :end_date, 'active')";
            
            $stmt = $this->conn->prepare($query);
            
            $stmt->bindParam(":user_id", $user_id);
            $stmt->bindParam(":name", $name);
            $stmt->bindParam(":duration", $duration);
            $stmt->bindParam(":total_allocated", $total_allocated);
            $stmt->bindParam(":start_date", $start_date);
            $stmt->bindParam(":end_date", $end_date);
            
            if ($stmt->execute()) {
                $budget_id = $this->conn->lastInsertId();
                
                // Insert budget categories
                if ($this->addBudgetCategories($budget_id, $categories)) {
                    return ['success' => true, 'budget_id' => $budget_id, 'message' => 'Budget created successfully'];
                } else {
                    return ['success' => false, 'message' => 'Budget created but categories failed'];
                }
            } else {
                return ['success' => false, 'message' => 'Budget creation failed'];
            }
        } catch(PDOException $exception) {
            return ['success' => false, 'message' => 'Database error: ' . $exception->getMessage()];
        }
    }
    
    // Calculate end date based on duration
    private function calculateEndDate($start_date, $duration) {
        $date = new DateTime($start_date);
        
        if ($duration === 'weekly') {
            $date->add(new DateInterval('P7D'));
        } elseif ($duration === 'monthly') {
            $date->add(new DateInterval('P1M'));
        }
        
        return $date->format('Y-m-d');
    }
    
    // Add budget categories
    private function addBudgetCategories($budget_id, $categories) {
        try {
            $query = "INSERT INTO " . $this->categories_table . " 
                     (budget_id, name, allocation) VALUES (:budget_id, :name, :allocation)";
            
            $stmt = $this->conn->prepare($query);
            
            foreach ($categories as $category) {
                $stmt->bindParam(":budget_id", $budget_id);
                $stmt->bindParam(":name", $category['name']);
                $stmt->bindParam(":allocation", $category['allocation']);
                $stmt->execute();
            }
            
            return true;
        } catch(PDOException $exception) {
            return false;
        }
    }
    
    // Get user budgets
    public function getUserBudgets($user_id) {
        try {
            $query = "SELECT b.*, 
                     (SELECT COUNT(*) FROM " . $this->categories_table . " WHERE budget_id = b.id) as category_count,
                     (SELECT SUM(amount) FROM transactions WHERE budget_id = b.id AND type = 'expense') as total_spent
                     FROM " . $this->budget_table . " b 
                     WHERE b.user_id = :user_id 
                     ORDER BY b.created_at DESC";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":user_id", $user_id);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch(PDOException $exception) {
            return [];
        }
    }
    
    // Get budget details with categories
    public function getBudgetDetails($budget_id, $user_id) {
        try {
            // Get budget info
            $budget_query = "SELECT * FROM " . $this->budget_table . " 
                           WHERE id = :budget_id AND user_id = :user_id";
            $budget_stmt = $this->conn->prepare($budget_query);
            $budget_stmt->bindParam(":budget_id", $budget_id);
            $budget_stmt->bindParam(":user_id", $user_id);
            $budget_stmt->execute();
            
            $budget = $budget_stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$budget) {
                return null;
            }
            
            // Get budget categories
            $categories_query = "SELECT bc.*, 
                                 (SELECT SUM(amount) FROM transactions 
                                  WHERE budget_id = :budget_id AND category = bc.name AND type = 'expense') as spent
                                 FROM " . $this->categories_table . " bc 
                                 WHERE bc.budget_id = :budget_id";
            
            $categories_stmt = $this->conn->prepare($categories_query);
            $categories_stmt->bindParam(":budget_id", $budget_id);
            $categories_stmt->execute();
            
            $categories = $categories_stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Calculate spent amounts and percentages
            foreach ($categories as &$category) {
                $category['spent'] = floatval($category['spent'] ?? 0);
                $category['allocation'] = floatval($category['allocation']);
                $category['remaining'] = $category['allocation'] - $category['spent'];
                $category['percentage'] = $category['allocation'] > 0 ? 
                    round(($category['spent'] / $category['allocation']) * 100, 2) : 0;
            }
            
            $budget['categories'] = $categories;
            $budget['total_spent'] = array_sum(array_column($categories, 'spent'));
            $budget['total_allocated'] = floatval($budget['total_allocated']);
            $budget['total_remaining'] = $budget['total_allocated'] - $budget['total_spent'];
            $budget['overall_percentage'] = $budget['total_allocated'] > 0 ? 
                round(($budget['total_spent'] / $budget['total_allocated']) * 100, 2) : 0;
            
            return $budget;
        } catch(PDOException $exception) {
            return null;
        }
    }
    
    // Update budget
    public function updateBudget($budget_id, $user_id, $name, $duration, $categories) {
        try {
            // Calculate total allocated amount
            $total_allocated = 0;
            foreach ($categories as $category) {
                $total_allocated += floatval($category['allocation']);
            }
            
            // Calculate new end date
            $start_date = date('Y-m-d');
            $end_date = $this->calculateEndDate($start_date, $duration);
            
            // Update budget
            $query = "UPDATE " . $this->budget_table . " 
                     SET name = :name, duration = :duration, total_allocated = :total_allocated, 
                         start_date = :start_date, end_date = :end_date 
                     WHERE id = :budget_id AND user_id = :user_id";
            
            $stmt = $this->conn->prepare($query);
            
            $stmt->bindParam(":budget_id", $budget_id);
            $stmt->bindParam(":user_id", $user_id);
            $stmt->bindParam(":name", $name);
            $stmt->bindParam(":duration", $duration);
            $stmt->bindParam(":total_allocated", $total_allocated);
            $stmt->bindParam(":start_date", $start_date);
            $stmt->bindParam(":end_date", $end_date);
            
            if ($stmt->execute()) {
                // Delete existing categories
                $this->deleteBudgetCategories($budget_id);
                
                // Add new categories
                if ($this->addBudgetCategories($budget_id, $categories)) {
                    return ['success' => true, 'message' => 'Budget updated successfully'];
                } else {
                    return ['success' => false, 'message' => 'Budget updated but categories failed'];
                }
            } else {
                return ['success' => false, 'message' => 'Budget update failed'];
            }
        } catch(PDOException $exception) {
            return ['success' => false, 'message' => 'Database error: ' . $exception->getMessage()];
        }
    }
    
    // Delete budget categories
    private function deleteBudgetCategories($budget_id) {
        try {
            $query = "DELETE FROM " . $this->categories_table . " WHERE budget_id = :budget_id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":budget_id", $budget_id);
            return $stmt->execute();
        } catch(PDOException $exception) {
            return false;
        }
    }
    
    // Delete budget
    public function deleteBudget($budget_id, $user_id) {
        try {
            // Check if budget belongs to user
            $check_query = "SELECT id FROM " . $this->budget_table . " 
                          WHERE id = :budget_id AND user_id = :user_id";
            $check_stmt = $this->conn->prepare($check_query);
            $check_stmt->bindParam(":budget_id", $budget_id);
            $check_stmt->bindParam(":user_id", $user_id);
            $check_stmt->execute();
            
            if ($check_stmt->rowCount() === 0) {
                return ['success' => false, 'message' => 'Budget not found'];
            }
            
            // Delete budget categories (cascade will handle this)
            // Delete budget
            $query = "DELETE FROM " . $this->budget_table . " WHERE id = :budget_id AND user_id = :user_id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":budget_id", $budget_id);
            $stmt->bindParam(":user_id", $user_id);
            
            if ($stmt->execute()) {
                return ['success' => true, 'message' => 'Budget deleted successfully'];
            } else {
                return ['success' => false, 'message' => 'Budget deletion failed'];
            }
        } catch(PDOException $exception) {
            return ['success' => false, 'message' => 'Database error: ' . $exception->getMessage()];
        }
    }
    
    // Get budget progress
    public function getBudgetProgress($budget_id, $user_id) {
        try {
            $budget = $this->getBudgetDetails($budget_id, $user_id);
            
            if (!$budget) {
                return null;
            }
            
            // Calculate savings
            $total_income = $this->getTotalIncome($budget_id, $user_id);
            $total_expenses = $budget['total_spent'];
            $savings = $total_income - $total_expenses;
            
            return [
                'budget' => $budget,
                'total_income' => $total_income,
                'total_expenses' => $total_expenses,
                'savings' => $savings,
                'savings_status' => $this->getSavingsStatus($savings)
            ];
        } catch(PDOException $exception) {
            return null;
        }
    }
    
    // Get total income for budget
    private function getTotalIncome($budget_id, $user_id) {
        try {
            $query = "SELECT SUM(amount) as total FROM transactions 
                     WHERE budget_id = :budget_id AND user_id = :user_id AND type = 'income'";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":budget_id", $budget_id);
            $stmt->bindParam(":user_id", $user_id);
            $stmt->execute();
            
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return floatval($result['total'] ?? 0);
        } catch(PDOException $exception) {
            return 0;
        }
    }
    
    // Get savings status
    private function getSavingsStatus($savings) {
        if ($savings > 0) {
            return [
                'status' => 'saved',
                'message' => 'Amount Saved: KES ' . number_format($savings, 2),
                'class' => 'success'
            ];
        } elseif ($savings < 0) {
            return [
                'status' => 'overspending',
                'message' => 'Overspending: KES ' . number_format(abs($savings), 2),
                'class' => 'danger'
            ];
        } else {
            return [
                'status' => 'balanced',
                'message' => 'Balanced Budget',
                'class' => 'info'
            ];
        }
    }
    
    // Get active budgets for user
    public function getActiveBudgets($user_id) {
        try {
            $query = "SELECT * FROM " . $this->budget_table . " 
                     WHERE user_id = :user_id AND status = 'active' 
                     AND end_date >= CURDATE() 
                     ORDER BY end_date ASC";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":user_id", $user_id);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch(PDOException $exception) {
            return [];
        }
    }
    
    // Archive expired budgets
    public function archiveExpiredBudgets() {
        try {
            $query = "UPDATE " . $this->budget_table . " 
                     SET status = 'completed' 
                     WHERE status = 'active' AND end_date < CURDATE()";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            
            return $stmt->rowCount();
        } catch(PDOException $exception) {
            return 0;
        }
    }
}
?>
