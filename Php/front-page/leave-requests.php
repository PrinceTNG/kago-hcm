<?php
header('Content-Type: application/json');
require_once '../config/database.php'; // Your existing Database class

class LeaveRequests {
    private $conn;
    
    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }
    
    // Get all leave requests
    public function getLeaveRequests($filters = []) {
        $status = isset($filters['status']) ? $filters['status'] : 'pending';
        $type = isset($filters['type']) ? $filters['type'] : 'all';
        $limit = isset($filters['limit']) ? (int)$filters['limit'] : 10;
        
        try {
            $sql = "SELECT 
                        lr.*,
                        e.full_name,
                        e.department,
                        e.employee_code,
                        e.position,
                        DATE_FORMAT(lr.start_date, '%d %b %Y') as formatted_start_date,
                        DATE_FORMAT(lr.end_date, '%d %b %Y') as formatted_end_date,
                        CASE 
                            WHEN lr.status = 'pending' THEN 'warning'
                            WHEN lr.status = 'approved' THEN 'success'
                            WHEN lr.status = 'rejected' THEN 'error'
                            ELSE 'gray'
                        END as status_color
                    FROM leave_requests lr
                    JOIN employees e ON lr.employee_id = e.employee_id
                    WHERE 1=1";
            
            $params = [];
            
            if ($status !== 'all') {
                $sql .= " AND lr.status = :status";
                $params[':status'] = $status;
            }
            
            if ($type !== 'all') {
                $sql .= " AND lr.leave_type = :type";
                $params[':type'] = $type;
            }
            
            $sql .= " ORDER BY lr.submitted_at DESC LIMIT :limit";
            $params[':limit'] = $limit;
            
            $stmt = $this->conn->prepare($sql);
            
            foreach ($params as $key => $value) {
                $paramType = is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR;
                $stmt->bindValue($key, $value, $paramType);
            }
            
            $stmt->execute();
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return [
                'success' => true,
                'data' => $results,
                'count' => count($results)
            ];
            
        } catch (PDOException $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    // Get single leave request
    public function getLeaveRequest($leave_id) {
        try {
            $sql = "SELECT 
                        lr.*,
                        e.full_name,
                        e.department,
                        e.employee_code,
                        e.position,
                        e.email,
                        e.phone,
                        DATE_FORMAT(lr.start_date, '%d %b %Y') as formatted_start_date,
                        DATE_FORMAT(lr.end_date, '%d %b %Y') as formatted_end_date,
                        DATE_FORMAT(lr.submitted_at, '%d %b %Y %h:%i %p') as submitted_formatted
                    FROM leave_requests lr
                    JOIN employees e ON lr.employee_id = e.employee_id
                    WHERE lr.leave_id = :leave_id";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':leave_id', $leave_id, PDO::PARAM_INT);
            $stmt->execute();
            
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            return [
                'success' => true,
                'data' => $result
            ];
            
        } catch (PDOException $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    // Update leave status (approve/reject)
    public function updateLeaveStatus($leave_id, $status, $rejection_reason = null, $reviewed_by = 1) {
        try {
            $sql = "UPDATE leave_requests 
                    SET status = :status, 
                        rejection_reason = :rejection_reason,
                        reviewed_by = :reviewed_by,
                        reviewed_at = NOW()
                    WHERE leave_id = :leave_id";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':status', $status);
            $stmt->bindValue(':rejection_reason', $rejection_reason);
            $stmt->bindValue(':reviewed_by', $reviewed_by, PDO::PARAM_INT);
            $stmt->bindValue(':leave_id', $leave_id, PDO::PARAM_INT);
            
            $success = $stmt->execute();
            
            // If approved, update leave balance (optional)
            if ($success && $status === 'approved') {
                $this->updateLeaveBalance($leave_id);
            }
            
            return [
                'success' => $success,
                'message' => 'Leave request updated successfully'
            ];
            
        } catch (PDOException $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    // Update leave balance (optional feature)
    private function updateLeaveBalance($leave_id) {
        try {
            // Get leave details
            $sql = "SELECT employee_id, leave_type, total_days FROM leave_requests WHERE leave_id = :leave_id";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':leave_id', $leave_id, PDO::PARAM_INT);
            $stmt->execute();
            $leave = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($leave) {
                $currentYear = date('Y');
                
                // Update or insert leave balance
                $sql = "INSERT INTO leave_balances (employee_id, leave_type, days_taken, year) 
                        VALUES (:employee_id, :leave_type, :days_taken, :year)
                        ON DUPLICATE KEY UPDATE 
                        days_taken = days_taken + VALUES(days_taken),
                        days_remaining = total_allocated_days - (days_taken + VALUES(days_taken))";
                
                $stmt = $this->conn->prepare($sql);
                $stmt->bindValue(':employee_id', $leave['employee_id'], PDO::PARAM_INT);
                $stmt->bindValue(':leave_type', $leave['leave_type']);
                $stmt->bindValue(':days_taken', $leave['total_days'], PDO::PARAM_INT);
                $stmt->bindValue(':year', $currentYear);
                
                $stmt->execute();
            }
            
        } catch (PDOException $e) {
            // Log error but don't fail the main operation
            error_log("Failed to update leave balance: " . $e->getMessage());
        }
    }
    
    // Get leave statistics
    public function getLeaveStatistics() {
        try {
            $sql = "SELECT 
                        status,
                        COUNT(*) as count
                    FROM leave_requests 
                    GROUP BY status";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute();
            
            return [
                'success' => true,
                'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)
            ];
            
        } catch (PDOException $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
}

// Handle API requests
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $leaveRequests = new LeaveRequests();
    
    if (isset($_GET['action'])) {
        switch ($_GET['action']) {
            case 'get':
                if (isset($_GET['id'])) {
                    $result = $leaveRequests->getLeaveRequest($_GET['id']);
                } else {
                    $filters = [
                        'status' => $_GET['status'] ?? 'all',
                        'type' => $_GET['type'] ?? 'all',
                        'limit' => $_GET['limit'] ?? 10
                    ];
                    $result = $leaveRequests->getLeaveRequests($filters);
                }
                break;
                
            case 'statistics':
                $result = $leaveRequests->getLeaveStatistics();
                break;
                
            default:
                $result = ['success' => false, 'error' => 'Invalid action'];
        }
    } else {
        $filters = [
            'status' => $_GET['status'] ?? 'pending',
            'type' => $_GET['type'] ?? 'all',
            'limit' => $_GET['limit'] ?? 10
        ];
        $result = $leaveRequests->getLeaveRequests($filters);
    }
    
    echo json_encode($result);
    
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $leaveRequests = new LeaveRequests();
    
    if (isset($data['action'])) {
        switch ($data['action']) {
            case 'update_status':
                $result = $leaveRequests->updateLeaveStatus(
                    $data['leave_id'],
                    $data['status'],
                    $data['rejection_reason'] ?? null,
                    $data['reviewed_by'] ?? 1
                );
                break;
                
            default:
                $result = ['success' => false, 'error' => 'Invalid action'];
        }
    } else {
        $result = ['success' => false, 'error' => 'No action specified'];
    }
    
    echo json_encode($result);
}
?>