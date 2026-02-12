<?php
/**
 * Report Controller
 * AI Budgeting Web App - Faulu Microfinance Bank
 */

require_once __DIR__ . '/../models/Report.php';

class ReportController {
    private $report;
    
    public function __construct() {
        $database = new Database();
        $db = $database->getConnection();
        $this->report = new Report($db);
    }
    
    // Generate report
    public function generateReport() {
        header('Content-Type: application/json');
        
        if (!isLoggedIn()) {
            echo json_encode(['success' => false, 'message' => 'Not authenticated']);
            return;
        }
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = json_decode(file_get_contents('php://input'), true);
            
            $report_type = $data['report_type'] ?? 'summary';
            $date_from = $data['date_from'] ?? '';
            $date_to = $data['date_to'] ?? '';
            $filters = $data['filters'] ?? [];
            
            // Validation
            if (empty($date_from) || empty($date_to)) {
                echo json_encode(['success' => false, 'message' => 'Date range is required']);
                return;
            }
            
            if (!in_array($report_type, ['summary', 'detailed', 'category', 'budget'])) {
                echo json_encode(['success' => false, 'message' => 'Invalid report type']);
                return;
            }
            
            // Validate dates
            if (!DateTime::createFromFormat('Y-m-d', $date_from) || 
                !DateTime::createFromFormat('Y-m-d', $date_to)) {
                echo json_encode(['success' => false, 'message' => 'Invalid date format']);
                return;
            }
            
            if ($date_from > $date_to) {
                echo json_encode(['success' => false, 'message' => 'From date cannot be after to date']);
                return;
            }
            
            $user_id = getUserId();
            $result = $this->report->generateFinancialReport($user_id, $report_type, $date_from, $date_to, $filters);
            echo json_encode($result);
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
        }
    }
    
    // Get saved reports
    public function getSavedReports() {
        header('Content-Type: application/json');
        
        if (!isLoggedIn()) {
            echo json_encode(['success' => false, 'message' => 'Not authenticated']);
            return;
        }
        
        $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 20;
        $user_id = getUserId();
        
        $reports = $this->report->getSavedReports($user_id, $limit);
        
        echo json_encode(['success' => true, 'reports' => $reports]);
    }
    
    // Delete saved report
    public function deleteReport() {
        header('Content-Type: application/json');
        
        if (!isLoggedIn()) {
            echo json_encode(['success' => false, 'message' => 'Not authenticated']);
            return;
        }
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = json_decode(file_get_contents('php://input'), true);
            $report_id = $data['report_id'] ?? '';
            
            if (empty($report_id) || !is_numeric($report_id)) {
                echo json_encode(['success' => false, 'message' => 'Invalid report ID']);
                return;
            }
            
            $user_id = getUserId();
            $result = $this->report->deleteReport($report_id, $user_id);
            
            if ($result) {
                echo json_encode(['success' => true, 'message' => 'Report deleted successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to delete report']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
        }
    }
    
    // Export report to CSV
    public function exportReport() {
        if (!isLoggedIn()) {
            echo json_encode(['success' => false, 'message' => 'Not authenticated']);
            return;
        }
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = json_decode(file_get_contents('php://input'), true);
            
            $report_data = $data['report_data'] ?? '';
            $report_type = $data['report_type'] ?? 'summary';
            
            if (empty($report_data)) {
                echo json_encode(['success' => false, 'message' => 'Report data is required']);
                return;
            }
            
            $this->report->exportToCSV(json_decode($report_data, true), $report_type);
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
        }
    }
}
?>
