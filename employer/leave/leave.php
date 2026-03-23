<?php
// leave.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Include your database connection
require_once '../config/database.php';

class LeaveRequestAPI {
    private $conn;
    private $requestMethod;
    private $leaveId;

    public function __construct($conn, $requestMethod, $leaveId = null) {
        $this->conn = $conn;
        $this->requestMethod = $requestMethod;
        $this->leaveId = $leaveId;
    }

    // Main process function
    public function processRequest() {
        switch ($this->requestMethod) {
            case 'GET':
                if ($this->leaveId) {
                    $response = $this->getLeaveRequest($this->leaveId);
                } else {
                    $response = $this->getAllLeaveRequests();
                }
                break;
            case 'PUT':
                $response = $this->updateLeaveRequest($this->leaveId);
                break;
            case 'DELETE':
                $response = $this->deleteLeaveRequest($this->leaveId);
                break;
            default:
                $response = $this->notFoundResponse();
                break;
        }
        
        header($response['status_code_header']);
        echo json_encode($response['body']);
    }

    // Get all leave requests with filters - FIXED FOR PDO
    private function getAllLeaveRequests() {
        $filters = $this->getFilters();
        
        // Build WHERE clause based on filters
        $whereClause = "WHERE 1=1";
        $params = [];
        
        if (!empty($filters['status'])) {
            $whereClause .= " AND lr.status = :status";
            $params[':status'] = strtoupper($filters['status']);
        }
        
        if (!empty($filters['leave_type'])) {
            $whereClause .= " AND lt.code = :leave_type";
            $params[':leave_type'] = strtoupper($filters['leave_type']);
        }
        
        if (!empty($filters['start_date'])) {
            $whereClause .= " AND lr.start_date >= :start_date";
            $params[':start_date'] = $filters['start_date'];
        }
        
        if (!empty($filters['end_date'])) {
            $whereClause .= " AND lr.end_date <= :end_date";
            $params[':end_date'] = $filters['end_date'];
        }
        
        if (!empty($filters['search'])) {
            $whereClause .= " AND (e.full_name LIKE :search OR e.employee_code LIKE :search2)";
            $searchTerm = "%{$filters['search']}%";
            $params[':search'] = $searchTerm;
            $params[':search2'] = $searchTerm;
        }
        
        // Get pagination
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
        $offset = ($page - 1) * $limit;
        
        // Main query
        $query = "
            SELECT 
                lr.id as leave_id,
                e.employee_id,
                e.employee_code,
                e.full_name,
                e.department,
                e.position,
                lt.name as leave_type_name,
                lt.code as leave_type_code,
                lr.start_date,
                lr.end_date,
                lr.days_requested as total_days,
                lr.reason,
                lr.status,
                lr.submitted_at,
                approver.full_name as reviewer_name,
                la.decision_date as reviewed_at,
                la.comment as rejection_reason
            FROM leave_requests lr
            JOIN employees e ON lr.employee_id = e.employee_id
            JOIN leave_types lt ON lr.leave_type_id = lt.id
            LEFT JOIN leave_approvals la ON lr.id = la.leave_request_id AND la.approval_level = 1
            LEFT JOIN employees approver ON la.approver_id = approver.employee_id
            {$whereClause}
            ORDER BY lr.submitted_at DESC
            LIMIT :limit OFFSET :offset
        ";
        
        $params[':limit'] = $limit;
        $params[':offset'] = $offset;
        
        try {
            $stmt = $this->conn->prepare($query);
            
            // Bind parameters
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            
            $stmt->execute();
            $leaveRequests = $stmt->fetchAll();
            
            // Format data for frontend
            $formattedLeaves = array_map(function($row) {
                return [
                    'leave_id' => $row['leave_id'],
                    'employee_id' => $row['employee_id'],
                    'employee_code' => $row['employee_code'],
                    'full_name' => $row['full_name'],
                    'department' => $row['department'],
                    'position' => $row['position'],
                    'leave_type' => strtolower($row['leave_type_code']),
                    'leave_type_name' => $row['leave_type_name'],
                    'start_date' => $row['start_date'],
                    'end_date' => $row['end_date'],
                    'total_days' => (float)$row['total_days'],
                    'reason' => $row['reason'],
                    'status' => strtolower($row['status']),
                    'submitted_at' => $row['submitted_at'],
                    'reviewer_name' => $row['reviewer_name'],
                    'reviewed_at' => $row['reviewed_at'],
                    'rejection_reason' => $row['rejection_reason']
                ];
            }, $leaveRequests);
            
            // Get total count for pagination
            $countQuery = "
                SELECT COUNT(*) as total 
                FROM leave_requests lr
                JOIN employees e ON lr.employee_id = e.employee_id
                JOIN leave_types lt ON lr.leave_type_id = lt.id
                {$whereClause}
            ";
            
            $countStmt = $this->conn->prepare($countQuery);
            
            // Remove limit and offset from params for count query
            $countParams = array_filter($params, function($key) {
                return !in_array($key, [':limit', ':offset']);
            }, ARRAY_FILTER_USE_KEY);
            
            foreach ($countParams as $key => $value) {
                $countStmt->bindValue($key, $value);
            }
            
            $countStmt->execute();
            $total = $countStmt->fetch()['total'];
            
            // Get statistics
            $stats = $this->getStatistics($filters);
            
            return $this->successResponse([
                'leaves' => $formattedLeaves,
                'total' => $total,
                'page' => $page,
                'limit' => $limit,
                'total_pages' => ceil($total / $limit),
                'stats' => $stats
            ]);
            
        } catch (PDOException $e) {
            return $this->errorResponse("Database error: " . $e->getMessage(), 500);
        }
    }

    // Get single leave request by ID - FIXED FOR PDO
    private function getLeaveRequest($id) {
        $query = "
            SELECT 
                lr.id as leave_id,
                e.employee_id,
                e.employee_code,
                e.full_name,
                e.department,
                e.position,
                lt.name as leave_type_name,
                lt.code as leave_type_code,
                lr.start_date,
                lr.end_date,
                lr.days_requested as total_days,
                lr.reason,
                lr.status,
                lr.submitted_at,
                approver.full_name as reviewer_name,
                la.decision_date as reviewed_at,
                la.comment as rejection_reason
            FROM leave_requests lr
            JOIN employees e ON lr.employee_id = e.employee_id
            JOIN leave_types lt ON lr.leave_type_id = lt.id
            LEFT JOIN leave_approvals la ON lr.id = la.leave_request_id 
                AND la.approval_level = 1
            LEFT JOIN employees approver ON la.approver_id = approver.employee_id
            WHERE lr.id = :id
        ";
        
        try {
            $stmt = $this->conn->prepare($query);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            
            if ($stmt->rowCount() === 0) {
                return $this->notFoundResponse();
            }
            
            $leaveRequest = $stmt->fetch();
            
            return $this->successResponse([
                'leave_id' => $leaveRequest['leave_id'],
                'employee_id' => $leaveRequest['employee_id'],
                'employee_code' => $leaveRequest['employee_code'],
                'full_name' => $leaveRequest['full_name'],
                'department' => $leaveRequest['department'],
                'position' => $leaveRequest['position'],
                'leave_type' => strtolower($leaveRequest['leave_type_code']),
                'leave_type_name' => $leaveRequest['leave_type_name'],
                'start_date' => $leaveRequest['start_date'],
                'end_date' => $leaveRequest['end_date'],
                'total_days' => (float)$leaveRequest['total_days'],
                'reason' => $leaveRequest['reason'],
                'status' => strtolower($leaveRequest['status']),
                'submitted_at' => $leaveRequest['submitted_at'],
                'reviewer_name' => $leaveRequest['reviewer_name'],
                'reviewed_at' => $leaveRequest['reviewed_at'],
                'rejection_reason' => $leaveRequest['rejection_reason']
            ]);
            
        } catch (PDOException $e) {
            return $this->errorResponse("Database error: " . $e->getMessage(), 500);
        }
    }

    // Update leave request status (approve/reject/cancel) - FIXED FOR PDO
    private function updateLeaveRequest($id) {
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (empty($data['action'])) {
            return $this->errorResponse("Action is required", 400);
        }
        
        $action = strtoupper($data['action']);
        $rejection_reason = $data['rejection_reason'] ?? null;
        
        try {
            // Check current leave request
            $checkQuery = "
                SELECT lr.*, e.full_name, e.employee_code 
                FROM leave_requests lr
                JOIN employees e ON lr.employee_id = e.employee_id
                WHERE lr.id = :id
            ";
            
            $checkStmt = $this->conn->prepare($checkQuery);
            $checkStmt->bindValue(':id', $id, PDO::PARAM_INT);
            $checkStmt->execute();
            
            if ($checkStmt->rowCount() === 0) {
                return $this->errorResponse("Leave request not found", 404);
            }
            
            $leaveRequest = $checkStmt->fetch();
            $currentStatus = strtoupper($leaveRequest['status']);
            
            // Validate transition
            $validTransitions = [
                'PENDING' => ['APPROVED', 'REJECTED', 'CANCELLED'],
                'APPROVED' => ['CANCELLED'],
                'REJECTED' => [],
                'CANCELLED' => []
            ];
            
            if (!in_array($action, $validTransitions[$currentStatus])) {
                return $this->errorResponse("Invalid status transition", 400);
            }
            
            // Update leave request
            $updateQuery = "
                UPDATE leave_requests 
                SET status = :status, 
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = :id
            ";
            
            $updateStmt = $this->conn->prepare($updateQuery);
            $updateStmt->bindValue(':status', $action);
            $updateStmt->bindValue(':id', $id, PDO::PARAM_INT);
            
            if ($updateStmt->execute()) {
                // Update or create approval record
                if ($action === 'APPROVED' || $action === 'REJECTED') {
                    // For now, use admin user ID 1 as approver
                    $approverId = 1;
                    
                    $approvalQuery = "
                        INSERT INTO leave_approvals (
                            leave_request_id,
                            approver_id,
                            decision,
                            comment,
                            decision_date,
                            approval_level
                        ) VALUES (:leave_id, :approver_id, :decision, :comment, NOW(), 1)
                        ON DUPLICATE KEY UPDATE
                            decision = VALUES(decision),
                            comment = VALUES(comment),
                            decision_date = VALUES(decision_date)
                    ";
                    
                    $approvalStmt = $this->conn->prepare($approvalQuery);
                    $approvalStmt->bindValue(':leave_id', $id, PDO::PARAM_INT);
                    $approvalStmt->bindValue(':approver_id', $approverId, PDO::PARAM_INT);
                    $approvalStmt->bindValue(':decision', $action);
                    $approvalStmt->bindValue(':comment', $rejection_reason);
                    $approvalStmt->execute();
                }
                
                return $this->successResponse([
                    'message' => "Leave request {$action} successfully",
                    'status' => $action
                ]);
            } else {
                return $this->errorResponse("Failed to update leave request", 500);
            }
            
        } catch (PDOException $e) {
            return $this->errorResponse("Database error: " . $e->getMessage(), 500);
        }
    }

    // Delete leave request (soft delete) - FIXED FOR PDO
    private function deleteLeaveRequest($id) {
        try {
            // Check if leave exists
            $checkQuery = "SELECT status FROM leave_requests WHERE id = :id";
            $checkStmt = $this->conn->prepare($checkQuery);
            $checkStmt->bindValue(':id', $id, PDO::PARAM_INT);
            $checkStmt->execute();
            
            if ($checkStmt->rowCount() === 0) {
                return $this->errorResponse("Leave request not found", 404);
            }
            
            $leaveRequest = $checkStmt->fetch();
            $status = $leaveRequest['status'];
            
            // Only allow deletion of pending or cancelled
            if (!in_array($status, ['PENDING', 'CANCELLED'])) {
                return $this->errorResponse("Cannot delete {$status} leave requests", 400);
            }
            
            // Soft delete (update status to cancelled if not already)
            if ($status !== 'CANCELLED') {
                $updateQuery = "UPDATE leave_requests SET status = 'CANCELLED' WHERE id = :id";
                $updateStmt = $this->conn->prepare($updateQuery);
                $updateStmt->bindValue(':id', $id, PDO::PARAM_INT);
                $updateStmt->execute();
            }
            
            return $this->successResponse([
                'message' => 'Leave request cancelled successfully'
            ]);
            
        } catch (PDOException $e) {
            return $this->errorResponse("Database error: " . $e->getMessage(), 500);
        }
    }

    // Helper function to get statistics - FIXED FOR PDO
    private function getStatistics($filters) {
        $whereClause = "WHERE 1=1";
        $params = [];
        
        if (!empty($filters['status'])) {
            $whereClause .= " AND lr.status = :status";
            $params[':status'] = strtoupper($filters['status']);
        }
        
        if (!empty($filters['leave_type'])) {
            $whereClause .= " AND lt.code = :leave_type";
            $params[':leave_type'] = strtoupper($filters['leave_type']);
        }
        
        if (!empty($filters['start_date'])) {
            $whereClause .= " AND lr.start_date >= :start_date";
            $params[':start_date'] = $filters['start_date'];
        }
        
        if (!empty($filters['end_date'])) {
            $whereClause .= " AND lr.end_date <= :end_date";
            $params[':end_date'] = $filters['end_date'];
        }
        
        $query = "
            SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN lr.status = 'PENDING' THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN lr.status = 'APPROVED' THEN 1 ELSE 0 END) as approved,
                SUM(CASE WHEN lr.status = 'REJECTED' THEN 1 ELSE 0 END) as rejected,
                SUM(CASE WHEN lr.status = 'CANCELLED' THEN 1 ELSE 0 END) as cancelled
            FROM leave_requests lr
            JOIN employees e ON lr.employee_id = e.employee_id
            JOIN leave_types lt ON lr.leave_type_id = lt.id
            {$whereClause}
        ";
        
        try {
            $stmt = $this->conn->prepare($query);
            
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            
            $stmt->execute();
            return $stmt->fetch();
            
        } catch (PDOException $e) {
            return [
                'total' => 0,
                'pending' => 0,
                'approved' => 0,
                'rejected' => 0,
                'cancelled' => 0
            ];
        }
    }

    // Helper function to get filters from request
    private function getFilters() {
        return [
            'status' => $_GET['status'] ?? '',
            'leave_type' => $_GET['leave_type'] ?? '',
            'start_date' => $_GET['start_date'] ?? '',
            'end_date' => $_GET['end_date'] ?? '',
            'search' => $_GET['search'] ?? '',
            'employee_id' => $_GET['employee_id'] ?? ''
        ];
    }

    // Response helpers
    private function successResponse($data, $code = 200) {
        return [
            'status_code_header' => 'HTTP/1.1 ' . $code . ' OK',
            'body' => [
                'success' => true,
                'data' => $data
            ]
        ];
    }

    private function errorResponse($message, $code = 400) {
        return [
            'status_code_header' => 'HTTP/1.1 ' . $code . ' Bad Request',
            'body' => [
                'success' => false,
                'error' => $message
            ]
        ];
    }

    private function notFoundResponse() {
        return [
            'status_code_header' => 'HTTP/1.1 404 Not Found',
            'body' => [
                'success' => false,
                'error' => 'Resource not found'
            ]
        ];
    }
}

// Handle CORS preflight
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Get database connection
try {
    $database = new Database();
    $conn = $database->getConnection();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Database connection failed: ' . $e->getMessage()
    ]);
    exit();
}

// Parse request
$requestMethod = $_SERVER['REQUEST_METHOD'];
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uriSegments = explode('/', $uri);

// Extract leave ID if present
$leaveId = null;
if (isset($uriSegments[3]) && is_numeric($uriSegments[3])) {
    $leaveId = (int)$uriSegments[3];
}

// Create API instance and process request
$api = new LeaveRequestAPI($conn, $requestMethod, $leaveId);
$api->processRequest();
?>