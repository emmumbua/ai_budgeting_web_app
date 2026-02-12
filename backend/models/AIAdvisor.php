<?php
/**
 * AI Advisor Model
 * AI Budgeting Web App - Faulu Microfinance Bank
 */

require_once __DIR__ . '/../config/config.php';

class AIAdvisor {
    private $conn;
    private $conversations_table = "ai_conversations";
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    // Save conversation
    public function saveConversation($user_id, $user_message, $ai_response, $intent = null, $confidence = null) {
        try {
            $query = "INSERT INTO " . $this->conversations_table . " 
                     (user_id, user_message, ai_response, intent, confidence) 
                     VALUES (:user_id, :user_message, :ai_response, :intent, :confidence)";
            
            $stmt = $this->conn->prepare($query);
            
            $stmt->bindParam(":user_id", $user_id);
            $stmt->bindParam(":user_message", $user_message);
            $stmt->bindParam(":ai_response", $ai_response);
            $stmt->bindParam(":intent", $intent);
            $stmt->bindParam(":confidence", $confidence);
            
            return $stmt->execute();
        } catch(PDOException $exception) {
            return false;
        }
    }
    
    // Get conversation history
    public function getConversationHistory($user_id, $limit = 20) {
        try {
            $query = "SELECT * FROM " . $this->conversations_table . " 
                     WHERE user_id = :user_id 
                     ORDER BY created_at DESC 
                     LIMIT :limit";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":user_id", $user_id);
            $stmt->bindValue(":limit", (int)$limit, PDO::PARAM_INT);
            $stmt->execute();
            
            return array_reverse($stmt->fetchAll(PDO::FETCH_ASSOC)); // Reverse to show oldest first
        } catch(PDOException $exception) {
            return [];
        }
    }
    
    // Analyze spending patterns
    public function analyzeSpendingPatterns($user_id) {
        try {
            // Get recent transactions (last 3 months)
            $query = "SELECT category, type, amount, date 
                     FROM transactions 
                     WHERE user_id = :user_id 
                     AND date >= DATE_SUB(CURDATE(), INTERVAL 3 MONTH)
                     ORDER BY date DESC";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":user_id", $user_id);
            $stmt->execute();
            
            $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (empty($transactions)) {
                return $this->getEmptyAnalysis();
            }
            
            return $this->processSpendingData($transactions);
        } catch(PDOException $exception) {
            return $this->getEmptyAnalysis();
        }
    }
    
    // Process spending data for analysis
    private function processSpendingData($transactions) {
        $analysis = [
            'total_income' => 0,
            'total_expenses' => 0,
            'category_spending' => [],
            'monthly_trends' => [],
            'top_expense_categories' => [],
            'spending_anomalies' => [],
            'insights' => []
        ];
        
        // Calculate totals and category spending
        foreach ($transactions as $transaction) {
            if ($transaction['type'] === 'income') {
                $analysis['total_income'] += floatval($transaction['amount']);
            } else {
                $analysis['total_expenses'] += floatval($transaction['amount']);
                
                $category = $transaction['category'];
                if (!isset($analysis['category_spending'][$category])) {
                    $analysis['category_spending'][$category] = 0;
                }
                $analysis['category_spending'][$category] += floatval($transaction['amount']);
            }
        }
        
        // Sort categories by spending
        arsort($analysis['category_spending']);
        $analysis['top_expense_categories'] = array_slice($analysis['category_spending'], 0, 5, true);
        
        // Generate insights
        $analysis['insights'] = $this->generateInsights($analysis);
        
        return $analysis;
    }
    
    // Generate AI insights
    private function generateInsights($analysis) {
        $insights = [];
        
        // Spending vs Income insight
        if ($analysis['total_expenses'] > $analysis['total_income']) {
            $insights[] = [
                'type' => 'warning',
                'title' => 'Overspending Alert',
                'message' => 'Your expenses exceed your income by KES ' . 
                    number_format($analysis['total_expenses'] - $analysis['total_income'], 2) . 
                    '. Consider reducing expenses in high-spending categories.',
                'icon' => 'exclamation-triangle'
            ];
        } else {
            $savings_rate = (($analysis['total_income'] - $analysis['total_expenses']) / $analysis['total_income']) * 100;
            $insights[] = [
                'type' => 'success',
                'title' => 'Good Savings Rate',
                'message' => 'You\'re saving ' . round($savings_rate, 1) . '% of your income. ' .
                    ($savings_rate > 20 ? 'Excellent job!' : 'Consider aiming for 20% savings rate.'),
                'icon' => 'piggy-bank'
            ];
        }
        
        // Top category insight
        if (!empty($analysis['top_expense_categories'])) {
            $top_category = key($analysis['top_expense_categories']);
            $top_amount = $analysis['top_expense_categories'][$top_category];
            $percentage = ($top_amount / $analysis['total_expenses']) * 100;
            
            if ($percentage > 40) {
                $insights[] = [
                    'type' => 'warning',
                    'title' => 'High Spending in ' . $top_category,
                    'message' => $top_category . ' accounts for ' . round($percentage, 1) . 
                        '% of your expenses. Consider setting a budget limit for this category.',
                    'icon' => 'chart-pie'
                ];
            }
        }
        
        // Budget recommendations
        $insights[] = [
            'type' => 'info',
            'title' => 'Budget Recommendation',
            'message' => 'Based on your spending patterns, consider allocating ' . 
                number_format($analysis['total_expenses'] * 0.3, 2) . 
                ' for essential categories and ' . 
                number_format($analysis['total_expenses'] * 0.2, 2) . 
                ' for discretionary spending.',
            'icon' => 'lightbulb'
        ];
        
        return $insights;
    }
    
    // Get empty analysis for new users
    private function getEmptyAnalysis() {
        return [
            'total_income' => 0,
            'total_expenses' => 0,
            'category_spending' => [],
            'monthly_trends' => [],
            'top_expense_categories' => [],
            'spending_anomalies' => [],
            'insights' => [
                [
                    'type' => 'info',
                    'title' => 'Welcome to AI Advisor',
                    'message' => 'Start tracking your income and expenses to receive personalized financial insights and recommendations.',
                    'icon' => 'robot'
                ]
            ]
        ];
    }
    
    // Generate AI response based on user query
    public function generateAIResponse($user_id, $user_message) {
        // Get user's financial data
        $analysis = $this->analyzeSpendingPatterns($user_id);
        
        // Simple pattern matching for common queries
        $message_lower = strtolower($user_message);
        
        // Check for specific query patterns
        if (strpos($message_lower, 'how am i doing') !== false || strpos($message_lower, 'summary') !== false) {
            return $this->generateSummaryResponse($analysis);
        } elseif (strpos($message_lower, 'spending') !== false && strpos($message_lower, 'most') !== false) {
            return $this->generateTopSpendingResponse($analysis);
        } elseif (strpos($message_lower, 'save') !== false) {
            return $this->generateSavingsResponse($analysis);
        } elseif (strpos($message_lower, 'budget') !== false || strpos($message_lower, 'recommendation') !== false) {
            return $this->generateBudgetResponse($analysis);
        } elseif (strpos($message_lower, 'overspend') !== false) {
            return $this->generateOverspendingResponse($analysis);
        } else {
            return $this->generateGeneralResponse($analysis);
        }
    }
    
    // Generate summary response
    private function generateSummaryResponse($analysis) {
        $net_savings = $analysis['total_income'] - $analysis['total_expenses'];
        $savings_status = $net_savings > 0 ? 'saving' : ($net_savings < 0 ? 'overspending' : 'breaking even');
        
        $response = "Based on your recent financial activity:\n\n";
        $response .= "• Total Income: KES " . number_format($analysis['total_income'], 2) . "\n";
        $response .= "• Total Expenses: KES " . number_format($analysis['total_expenses'], 2) . "\n";
        $response .= "• Net Position: " . ($savings_status === 'saving' ? 'Saving' : ($savings_status === 'overspending' ? 'Overspending' : 'Breaking even')) . 
                    " KES " . number_format(abs($net_savings), 2) . "\n\n";
        
        if (!empty($analysis['top_expense_categories'])) {
            $top_category = key($analysis['top_expense_categories']);
            $response .= "Your highest expense category is {$top_category} at KES " . 
                        number_format($analysis['top_expense_categories'][$top_category], 2) . ".";
        }
        
        return $response;
    }
    
    // Generate top spending response
    private function generateTopSpendingResponse($analysis) {
        if (empty($analysis['top_expense_categories'])) {
            return "I don't have enough spending data to analyze your top expense categories yet. Start tracking your expenses to get detailed insights.";
        }
        
        $response = "Here are your top spending categories:\n\n";
        $rank = 1;
        
        foreach ($analysis['top_expense_categories'] as $category => $amount) {
            $percentage = ($amount / $analysis['total_expenses']) * 100;
            $response .= "{$rank}. {$category}: KES " . number_format($amount, 2) . 
                        " (" . round($percentage, 1) . "%)\n";
            $rank++;
        }
        
        return $response;
    }
    
    // Generate savings response
    private function generateSavingsResponse($analysis) {
        $net_savings = $analysis['total_income'] - $analysis['total_expenses'];
        $savings_rate = $analysis['total_income'] > 0 ? 
            (($net_savings / $analysis['total_income']) * 100) : 0;
        
        $response = "Your current savings analysis:\n\n";
        $response .= "• Net Savings: KES " . number_format($net_savings, 2) . "\n";
        $response .= "• Savings Rate: " . round($savings_rate, 1) . "%\n\n";
        
        if ($savings_rate < 10) {
            $response .= "Recommendation: Try to increase your savings rate to at least 20% of your income. " .
                        "Consider reducing expenses in " . key($analysis['top_expense_categories']) . " category.";
        } elseif ($savings_rate >= 20) {
            $response .= "Excellent! You're maintaining a healthy savings rate above 20%. " .
                        "Consider investing your savings for better returns.";
        } else {
            $response .= "Good progress! You're on the right track. " .
                        "Try to gradually increase your savings rate to 20%.";
        }
        
        return $response;
    }
    
    // Generate budget response
    private function generateBudgetResponse($analysis) {
        $response = "Based on your spending patterns, here are my budget recommendations:\n\n";
        
        if (empty($analysis['top_expense_categories'])) {
            $response .= "Start tracking your expenses for a few weeks to get personalized budget recommendations.";
        } else {
            $total_expenses = $analysis['total_expenses'];
            $response .= "Recommended monthly budget allocations:\n\n";
            
            foreach ($analysis['top_expense_categories'] as $category => $amount) {
                $recommended = $amount * 1.1; // Add 10% buffer
                $response .= "• {$category}: KES " . number_format($recommended, 2) . "\n";
            }
            
            $response .= "\nThese allocations include a 10% buffer for unexpected expenses. " .
                        "Review and adjust based on your actual needs.";
        }
        
        return $response;
    }
    
    // Generate overspending response
    private function generateOverspendingResponse($analysis) {
        $net_savings = $analysis['total_income'] - $analysis['total_expenses'];
        
        if ($net_savings >= 0) {
            return "Great news! You're not currently overspending. Your income exceeds your expenses by KES " . 
                   number_format($net_savings, 2) . ". Keep up the good financial discipline!";
        }
        
        $response = "I notice you're overspending by KES " . number_format(abs($net_savings), 2) . ".\n\n";
        
        if (!empty($analysis['top_expense_categories'])) {
            $top_category = key($analysis['top_expense_categories']);
            $response .= "Your highest expense category is {$top_category}. " .
                        "Consider these strategies:\n\n";
            $response .= "• Set a strict budget limit for {$top_category}\n";
            $response .= "• Track every expense in this category\n";
            $response .= "• Look for cheaper alternatives or reduce frequency\n";
            $response .= "• Consider if expenses in this category are essential\n\n";
        }
        
        $response .= "Would you like me to help you create a budget plan to get back on track?";
        
        return $response;
    }
    
    // Generate general response
    private function generateGeneralResponse($analysis) {
        $responses = [
            "I'm here to help you manage your finances better. You can ask me about your spending patterns, savings, budget recommendations, or financial advice.",
            "Based on your financial data, I can provide insights on your spending habits, help you create budgets, and suggest ways to save more money.",
            "Feel free to ask me questions like 'How am I doing this month?', 'Where am I spending the most?', or 'Can I afford to save more?'"
        ];
        
        return $responses[array_rand($responses)];
    }
    
    // Get financial insights for dashboard
    public function getDashboardInsights($user_id) {
        $analysis = $this->analyzeSpendingPatterns($user_id);
        return $analysis['insights'];
    }
    
    // Clear conversation history
    public function clearConversationHistory($user_id) {
        try {
            $query = "DELETE FROM " . $this->conversations_table . " WHERE user_id = :user_id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":user_id", $user_id);
            return $stmt->execute();
        } catch(PDOException $exception) {
            return false;
        }
    }
}
?>
