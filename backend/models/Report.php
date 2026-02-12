<?php
/**
 * Report Model
 * AI Budgeting Web App - Faulu Microfinance Bank
 */

require_once __DIR__ . '/../config/config.php';

class Report {
    private $conn;
    private $table_name = "reports";
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    // Generate financial report
    public function generateFinancialReport($user_id, $report_type, $date_from, $date_to, $filters = []) {
        try {
            $report_data = [];
            
            switch ($report_type) {
                case 'summary':
                    $report_data = $this->generateSummaryReport($user_id, $date_from, $date_to);
                    break;
                case 'detailed':
                    $report_data = $this->generateDetailedReport($user_id, $date_from, $date_to, $filters);
                    break;
                case 'category':
                    $report_data = $this->generateCategoryReport($user_id, $date_from, $date_to);
                    break;
                case 'budget':
                    $report_data = $this->generateBudgetReport($user_id, $date_from, $date_to);
                    break;
                default:
                    $report_data = $this->generateSummaryReport($user_id, $date_from, $date_to);
            }
            
            // Save report to database
            $this->saveReport($user_id, $report_type, $filters, json_encode($report_data));
            
            return [
                'success' => true,
                'data' => $report_data,
                'type' => $report_type,
                'period' => [
                    'from' => $date_from,
                    'to' => $date_to
                ]
            ];
        } catch(PDOException $exception) {
            return ['success' => false, 'message' => 'Database error: ' . $exception->getMessage()];
        }
    }
    
    // Generate summary report
    private function generateSummaryReport($user_id, $date_from, $date_to) {
        // Get transaction summary
        $query = "SELECT 
                     SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END) as total_income,
                     SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) as total_expenses,
                     COUNT(CASE WHEN type = 'income' THEN 1 END) as income_count,
                     COUNT(CASE WHEN type = 'expense' THEN 1 END) as expense_count,
                     COUNT(*) as total_transactions
                 FROM transactions 
                 WHERE user_id = :user_id 
                 AND date BETWEEN :date_from AND :date_to";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->bindParam(":date_from", $date_from);
        $stmt->bindParam(":date_to", $date_to);
        $stmt->execute();
        
        $summary = $stmt->fetch(PDO::FETCH_ASSOC);
        $summary['net_savings'] = $summary['total_income'] - $summary['total_expenses'];
        $summary['savings_rate'] = $summary['total_income'] > 0 ? 
            (($summary['net_savings'] / $summary['total_income']) * 100) : 0;
        
        // Get wallet balance at start and end of period
        $wallet_start = $this->getWalletBalanceAtDate($user_id, $date_from);
        $wallet_end = $this->getWalletBalanceAtDate($user_id, $date_to);
        
        return [
            'summary' => $summary,
            'wallet_change' => [
                'start_balance' => $wallet_start,
                'end_balance' => $wallet_end,
                'change' => $wallet_end - $wallet_start
            ],
            'period' => $this->getPeriodInfo($date_from, $date_to),
            'generated_at' => date('Y-m-d H:i:s')
        ];
    }
    
    // Generate detailed report
    private function generateDetailedReport($user_id, $date_from, $date_to, $filters) {
        // Get all transactions with filters
        $query = "SELECT t.*, b.name as budget_name 
                 FROM transactions t 
                 LEFT JOIN budgets b ON t.budget_id = b.id 
                 WHERE t.user_id = :user_id 
                 AND t.date BETWEEN :date_from AND :date_to";
        
        $params = [':user_id' => $user_id, ':date_from' => $date_from, ':date_to' => $date_to];
        
        if (!empty($filters['type'])) {
            $query .= " AND t.type = :type";
            $params[':type'] = $filters['type'];
        }
        
        if (!empty($filters['category'])) {
            $query .= " AND t.category = :category";
            $params[':category'] = $filters['category'];
        }
        
        $query .= " ORDER BY t.date DESC, t.created_at DESC";
        
        $stmt = $this->conn->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        
        $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Calculate totals
        $total_income = 0;
        $total_expenses = 0;
        
        foreach ($transactions as $transaction) {
            if ($transaction['type'] === 'income') {
                $total_income += floatval($transaction['amount']);
            } else {
                $total_expenses += floatval($transaction['amount']);
            }
        }
        
        return [
            'transactions' => $transactions,
            'totals' => [
                'total_income' => $total_income,
                'total_expenses' => $total_expenses,
                'net_savings' => $total_income - $total_expenses,
                'transaction_count' => count($transactions)
            ],
            'filters' => $filters,
            'period' => $this->getPeriodInfo($date_from, $date_to),
            'generated_at' => date('Y-m-d H:i:s')
        ];
    }
    
    // Generate category report
    private function generateCategoryReport($user_id, $date_from, $date_to) {
        $query = "SELECT category, 
                     SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END) as income,
                     SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) as expense,
                     COUNT(*) as transaction_count
                 FROM transactions 
                 WHERE user_id = :user_id 
                 AND date BETWEEN :date_from AND :date_to
                 GROUP BY category 
                 ORDER BY expense DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->bindParam(":date_from", $date_from);
        $stmt->bindParam(":date_to", $date_to);
        $stmt->execute();
        
        $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Calculate percentages
        $total_expenses = array_sum(array_column($categories, 'expense'));
        
        foreach ($categories as &$category) {
            $category['net'] = $category['income'] - $category['expense'];
            $category['expense_percentage'] = $total_expenses > 0 ? 
                (($category['expense'] / $total_expenses) * 100) : 0;
        }
        
        return [
            'categories' => $categories,
            'total_expenses' => $total_expenses,
            'period' => $this->getPeriodInfo($date_from, $date_to),
            'generated_at' => date('Y-m-d H:i:s')
        ];
    }
    
    // Generate budget report
    private function generateBudgetReport($user_id, $date_from, $date_to) {
        // Get budgets and their performance
        $query = "SELECT b.*, 
                     (SELECT SUM(amount) FROM transactions 
                      WHERE budget_id = b.id AND type = 'expense' 
                      AND date BETWEEN :date_from AND :date_to) as spent
                 FROM budgets b 
                 WHERE b.user_id = :user_id 
                 AND b.status = 'active'
                 AND ((b.start_date BETWEEN :date_from AND :date_to) 
                      OR (b.end_date BETWEEN :date_from AND :date_to)
                      OR (b.start_date <= :date_from AND b.end_date >= :date_to))";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->bindParam(":date_from", $date_from);
        $stmt->bindParam(":date_to", $date_to);
        $stmt->execute();
        
        $budgets = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($budgets as &$budget) {
            $budget['spent'] = floatval($budget['spent'] ?? 0);
            $budget['allocated'] = floatval($budget['total_allocated']);
            $budget['remaining'] = $budget['allocated'] - $budget['spent'];
            $budget['percentage_used'] = $budget['allocated'] > 0 ? 
                (($budget['spent'] / $budget['allocated']) * 100) : 0;
            
            // Get category breakdown
            $budget['categories'] = $this->getBudgetCategoryBreakdown($budget['id'], $date_from, $date_to);
        }
        
        return [
            'budgets' => $budgets,
            'summary' => [
                'total_budgets' => count($budgets),
                'total_allocated' => array_sum(array_column($budgets, 'allocated')),
                'total_spent' => array_sum(array_column($budgets, 'spent')),
                'total_remaining' => array_sum(array_column($budgets, 'remaining'))
            ],
            'period' => $this->getPeriodInfo($date_from, $date_to),
            'generated_at' => date('Y-m-d H:i:s')
        ];
    }
    
    // Get budget category breakdown
    private function getBudgetCategoryBreakdown($budget_id, $date_from, $date_to) {
        $query = "SELECT bc.name, bc.allocation,
                     (SELECT SUM(t.amount) FROM transactions t 
                      WHERE t.category = bc.name AND t.type = 'expense' 
                      AND t.date BETWEEN :date_from AND :date_to) as spent
                 FROM budget_categories bc 
                 WHERE bc.budget_id = :budget_id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":budget_id", $budget_id);
        $stmt->bindParam(":date_from", $date_from);
        $stmt->bindParam(":date_to", $date_to);
        $stmt->execute();
        
        $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($categories as &$category) {
            $category['spent'] = floatval($category['spent'] ?? 0);
            $category['allocation'] = floatval($category['allocation']);
            $category['remaining'] = $category['allocation'] - $category['spent'];
            $category['percentage_used'] = $category['allocation'] > 0 ? 
                (($category['spent'] / $category['allocation']) * 100) : 0;
        }
        
        return $categories;
    }
    
    // Get wallet balance at specific date
    private function getWalletBalanceAtDate($user_id, $date) {
        $query = "SELECT balance FROM wallets 
                 WHERE user_id = :user_id AND last_updated <= :date 
                 ORDER BY last_updated DESC LIMIT 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->bindParam(":date", $date);
        $stmt->execute();
        
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ? floatval($result['balance']) : 0;
    }
    
    // Get period information
    private function getPeriodInfo($date_from, $date_to) {
        $from = new DateTime($date_from);
        $to = new DateTime($date_to);
        $interval = $from->diff($to);
        
        return [
            'days' => $interval->days + 1,
            'weeks' => ceil(($interval->days + 1) / 7),
            'months' => $interval->m + ($interval->y * 12),
            'from_formatted' => $from->format('F j, Y'),
            'to_formatted' => $to->format('F j, Y')
        ];
    }
    
    // Save report to database
    private function saveReport($user_id, $report_type, $filters, $report_data) {
        try {
            $query = "INSERT INTO " . $this->table_name . " 
                     (user_id, type, filter_meta, file_path) 
                     VALUES (:user_id, :type, :filter_meta, :file_path)";
            
            $stmt = $this->conn->prepare($query);
            
            $filter_json = json_encode($filters);
            $file_path = "reports/{$user_id}_{$report_type}_" . date('Y-m-d_H-i-s') . ".json";
            
            $stmt->bindParam(":user_id", $user_id);
            $stmt->bindParam(":type", $report_type);
            $stmt->bindParam(":filter_meta", $filter_json);
            $stmt->bindParam(":file_path", $file_path);
            
            return $stmt->execute();
        } catch(PDOException $exception) {
            return false;
        }
    }
    
    // Get saved reports
    public function getSavedReports($user_id, $limit = 20) {
        try {
            $query = "SELECT * FROM " . $this->table_name . " 
                     WHERE user_id = :user_id 
                     ORDER BY created_at DESC 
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
    
    // Delete saved report
    public function deleteReport($report_id, $user_id) {
        try {
            $query = "DELETE FROM " . $this->table_name . " 
                     WHERE id = :report_id AND user_id = :user_id";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":report_id", $report_id);
            $stmt->bindParam(":user_id", $user_id);
            
            return $stmt->execute();
        } catch(PDOException $exception) {
            return false;
        }
    }
    
    // Export report to CSV
    public function exportToCSV($report_data, $report_type) {
        $filename = "report_{$report_type}_" . date('Y-m-d_H-i-s') . ".csv";
        
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        
        $output = fopen('php://output', 'w');
        
        switch ($report_type) {
            case 'summary':
                fputcsv($output, ['Metric', 'Amount', 'Count']);
                fputcsv($output, ['Total Income', $report_data['summary']['total_income'], $report_data['summary']['income_count']]);
                fputcsv($output, ['Total Expenses', $report_data['summary']['total_expenses'], $report_data['summary']['expense_count']]);
                fputcsv($output, ['Net Savings', $report_data['summary']['net_savings'], '-']);
                fputcsv($output, ['Savings Rate', $report_data['summary']['savings_rate'] . '%', '-']);
                break;
                
            case 'detailed':
                fputcsv($output, ['Date', 'Type', 'Category', 'Description', 'Amount', 'Budget']);
                foreach ($report_data['transactions'] as $transaction) {
                    fputcsv($output, [
                        $transaction['date'],
                        $transaction['type'],
                        $transaction['category'],
                        $transaction['description'],
                        $transaction['amount'],
                        $transaction['budget_name'] ?? 'No Budget'
                    ]);
                }
                break;
                
            case 'category':
                fputcsv($output, ['Category', 'Income', 'Expense', 'Net', 'Transactions', 'Expense %']);
                foreach ($report_data['categories'] as $category) {
                    fputcsv($output, [
                        $category['category'],
                        $category['income'],
                        $category['expense'],
                        $category['net'],
                        $category['transaction_count'],
                        $category['expense_percentage'] . '%'
                    ]);
                }
                break;
        }
        
        fclose($output);
        exit();
    }
}
?>
