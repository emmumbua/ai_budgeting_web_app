<?php
/**
 * AI Controller
 * AI Budgeting Web App - Faulu Microfinance Bank
 */

require_once __DIR__ . '/../models/AIAdvisor.php';

class AIController {
    private $aiAdvisor;
    
    public function __construct() {
        $database = new Database();
        $db = $database->getConnection();
        $this->aiAdvisor = new AIAdvisor($db);
    }
    
    // Chat with AI
    public function chat() {
        header('Content-Type: application/json');
        
        if (!isLoggedIn()) {
            echo json_encode(['success' => false, 'message' => 'Not authenticated']);
            return;
        }
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = json_decode(file_get_contents('php://input'), true);
            $user_message = $data['message'] ?? '';
            
            if (empty($user_message)) {
                echo json_encode(['success' => false, 'message' => 'Message is required']);
                return;
            }
            
            $user_id = getUserId();
            
            // Generate AI response
            $ai_response = $this->aiAdvisor->generateAIResponse($user_id, $user_message);
            
            // Save conversation
            $this->aiAdvisor->saveConversation($user_id, $user_message, $ai_response);
            
            echo json_encode([
                'success' => true,
                'response' => $ai_response,
                'timestamp' => date('Y-m-d H:i:s')
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
        }
    }
    
    // Get conversation history
    public function getConversationHistory() {
        header('Content-Type: application/json');
        
        if (!isLoggedIn()) {
            echo json_encode(['success' => false, 'message' => 'Not authenticated']);
            return;
        }
        
        $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 20;
        $user_id = getUserId();
        
        $history = $this->aiAdvisor->getConversationHistory($user_id, $limit);
        
        echo json_encode(['success' => true, 'history' => $history]);
    }
    
    // Get spending analysis
    public function getSpendingAnalysis() {
        header('Content-Type: application/json');
        
        if (!isLoggedIn()) {
            echo json_encode(['success' => false, 'message' => 'Not authenticated']);
            return;
        }
        
        $user_id = getUserId();
        $analysis = $this->aiAdvisor->analyzeSpendingPatterns($user_id);
        
        echo json_encode(['success' => true, 'analysis' => $analysis]);
    }
    
    // Get dashboard insights
    public function getInsights() {
        header('Content-Type: application/json');
        
        if (!isLoggedIn()) {
            echo json_encode(['success' => false, 'message' => 'Not authenticated']);
            return;
        }
        
        $user_id = getUserId();
        $insights = $this->aiAdvisor->getDashboardInsights($user_id);
        
        echo json_encode(['success' => true, 'insights' => $insights]);
    }
    
    // Clear conversation history
    public function clearHistory() {
        header('Content-Type: application/json');
        
        if (!isLoggedIn()) {
            echo json_encode(['success' => false, 'message' => 'Not authenticated']);
            return;
        }
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $user_id = getUserId();
            
            if ($this->aiAdvisor->clearConversationHistory($user_id)) {
                echo json_encode(['success' => true, 'message' => 'Conversation history cleared']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to clear history']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
        }
    }
}
?>
