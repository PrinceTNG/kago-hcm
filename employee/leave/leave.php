<?php
// employee_leave.php - Employee-facing leave request API
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

require_once '../config/database.php';

class EmployeeLeaveAPI {
    private $conn;
    private $requestMethod;
    private $employeeId;
    private $leaveId;

    public function __construct($conn, $requestMethod, $employeeId = null, $leaveId = null) {
        $this->conn = $conn;
        $this->requestMethod = $requestMethod;
        $this->employeeId = $employeeId;
        $this->leaveId = $leaveId;
    }

    public function processRequest() {
        // Get employee ID from session or JWT token in production
        // For now, we'll get it from URL or body
        if (!$this->employeeId && $this->requestMethod == 'GET') {
            $this->employeeId = $_GET['employee_id'] ?? null;
        }
        
        switch ($this->requestMethod) {
            case 'GET':
                if ($this->leaveId) {
                    $response = $this->getEmployeeLeaveRequest($this->employeeId, $this->leaveId);
                } else {
                    $response = $this->getEmployeeLeaves($this->employeeId);
                }
                break;
            case 'POST':
                $response = $this->submitLeaveRequest($this->employeeId);
                break;
            case 'PUT':
                $response = $this->updateEmployeeLeaveRequest($this->employeeId, $this->leaveId);
                break;
            case 'DELETE':
                $response = $this->cancelEmployeeLeaveRequest($this->employeeId, $this->leaveId);
                break;
            default:
                $response = $this->notFoundResponse();
                break;
        }
        
        header($response['status_code_header']);
        echo json_encode($response['body']);
    }

    // Submit new leave request
    private function submitLeaveRequest($employeeId) {
        $data = json_decode(file_get_contents('php://input'), true);
        
        // Validate required fields
        $required = ['leave_type_id', 'start_date', 'end_date', 'reason'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                return $this->errorResponse("Missing required field: {$field}", 400);
            }
        }
        
        // Validate employee exists
        if (!$this->validateEmployee($employeeId)) {
            return $this->errorResponse("Invalid employee ID", 400);
        }
        
        // Validate leave type exists
        if (!$this->validateLeaveType($data['leave_type_id'])) {
            return $this->errorResponse("Invalid leave type", 400);
        }
        
        // Calculate days requested
        $daysRequested = $this->calculateWorkingDays($data['start_date'], $data['end_date']);
        
        // Check leave balance
        if (!$this->checkLeaveBalance($employeeId, $data['leave_type_id'], $daysRequested)) {
            return $this->errorResponse("Insufficient leave balance", 400);
        }
        
        // Check for overlapping leave requests
        if ($this->hasOverlappingLeave($employeeId, $data['start_date'], $data['end_date'])) {
            return $this->errorResponse("You already have leave scheduled during this period", 400);
        }
        
        try {
            // Start transaction
            $this->conn->beginTransaction();
            
            // Insert leave request
            $query = "
                INSERT INTO leave_requests (
                    employee_id,
                    leave_type_id,
                    start_date,
                    end_date,
                    days_requested,
                    reason,
                    status
                ) VALUES (:employee_id, :leave_type_id, :start_date, :end_date, :days_requested, :reason, 'PENDING')
            ";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindValue(':employee_id', $employeeId, PDO::PARAM_INT);
            $stmt->bindValue(':leave_type_id', $data['leave_type_id'], PDO::PARAM_INT);
            $stmt->bindValue(':start_date', $data['start_date']);
            $stmt->bindValue(':end_date', $data['end_date']);
            $stmt->bindValue(':days_requested', $daysRequested);
            $stmt->bindValue(':reason', $data['reason']);
            
            if ($stmt->execute()) {
                $leaveRequestId = $this->conn->lastInsertId();
                
                // Create calendar entries
                $this->createCalendarEntries($leaveRequestId, $employeeId, $data['leave_type_id'], 
                    $data['start_date'], $data['end_date']);
                
                // Send notification to manager
                $this->notifyManager($employeeId, $leaveRequestId);
                
                $this->conn->commit();
                
                return $this->successResponse([
                    'message' => 'Leave request submitted successfully',
                    'leave_request_id' => $leaveRequestId,
                    'days_requested' => $daysRequested,
                    'status' => 'PENDING'
                ]);
            } else {
                $this->conn->rollBack();
                return $this->errorResponse("Failed to submit leave request", 500);
            }
            
        } catch (PDOException $e) {
            $this->conn->rollBack();
            return $this->errorResponse("Database error: " . $e->getMessage(), 500);
        }
    }

    // Get employee's leave requests
    private function getEmployeeLeaves($employeeId) {
        if (!$employeeId) {
            return $this->errorResponse("Employee ID required", 400);
        }
        
        $filters = $this->getFilters();
        
        // Build WHERE clause
        $whereClause = "WHERE lr.employee_id = :employee_id";
        $params = [':employee_id' => $employeeId];
        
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
        
        // Pagination
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
        $offset = ($page - 1) * $limit;
        
        $query = "
            SELECT 
                lr.id as leave_id,
                lt.name as leave_type_name,
                lt.code as leave_type_code,
                lr.start_date,
                lr.end_date,
                lr.days_requested as total_days,
                lr.reason,
                lr.status,
                lr.submitted_at,
                la.decision_date as reviewed_at,
                la.comment as decision_comment,
                approver.full_name as approver_name
            FROM leave_requests lr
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
            
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            
            $stmt->execute();
            $leaves = $stmt->fetchAll();
            
            // Format response
            $formattedLeaves = array_map(function($row) {
                return [
                    'leave_id' => $row['leave_id'],
                    'leave_type' => strtolower($row['leave_type_code']),
                    'leave_type_name' => $row['leave_type_name'],
                    'start_date' => $row['start_date'],
                    'end_date' => $row['end_date'],
                    'total_days' => (float)$row['total_days'],
                    'reason' => $row['reason'],
                    'status' => strtolower($row['status']),
                    'submitted_at' => $row['submitted_at'],
                    'reviewed_at' => $row['reviewed_at'],
                    'decision_comment' => $row['decision_comment'],
                    'approver_name' => $row['approver_name']
                ];
            }, $leaves);
            
            // Get total count
            $countQuery = "SELECT COUNT(*) as total FROM leave_requests lr {$whereClause}";
            $countStmt = $this->conn->prepare($countQuery);
            
            $countParams = array_filter($params, function($key) {
                return !in_array($key, [':limit', ':offset']);
            }, ARRAY_FILTER_USE_KEY);
            
            foreach ($countParams as $key => $value) {
                $countStmt->bindValue($key, $value);
            }
            
            $countStmt->execute();
            $total = $countStmt->fetch()['total'];
            
            // Get leave balances
            $balances = $this->getLeaveBalances($employeeId);
            
            return $this->successResponse([
                'leaves' => $formattedLeaves,
                'total' => $total,
                'page' => $page,
                'limit' => $limit,
                'total_pages' => ceil($total / $limit),
                'leave_balances' => $balances
            ]);
            
        } catch (PDOException $e) {
            return $this->errorResponse("Database error: " . $e->getMessage(), 500);
        }
    }

    // Get single leave request
    private function getEmployeeLeaveRequest($employeeId, $leaveId) {
        $query = "
            SELECT 
                lr.id as leave_id,
                lt.name as leave_type_name,
                lt.code as leave_type_code,
                lr.start_date,
                lr.end_date,
                lr.days_requested as total_days,
                lr.reason,
                lr.status,
                lr.submitted_at,
                la.decision_date as reviewed_at,
                la.comment as decision_comment,
                approver.full_name as approver_name
            FROM leave_requests lr
            JOIN leave_types lt ON lr.leave_type_id = lt.id
            LEFT JOIN leave_approvals la ON lr.id = la.leave_request_id AND la.approval_level = 1
            LEFT JOIN employees approver ON la.approver_id = approver.employee_id
            WHERE lr.id = :leave_id AND lr.employee_id = :employee_id
        ";
        
        try {
            $stmt = $this->conn->prepare($query);
            $stmt->bindValue(':leave_id', $leaveId, PDO::PARAM_INT);
            $stmt->bindValue(':employee_id', $employeeId, PDO::PARAM_INT);
            $stmt->execute();
            
            if ($stmt->rowCount() === 0) {
                return $this->errorResponse("Leave request not found", 404);
            }
            
            $leave = $stmt->fetch();
            
            return $this->successResponse([
                'leave_id' => $leave['leave_id'],
                'leave_type' => strtolower($leave['leave_type_code']),
                'leave_type_name' => $leave['leave_type_name'],
                'start_date' => $leave['start_date'],
                'end_date' => $leave['end_date'],
                'total_days' => (float)$leave['total_days'],
                'reason' => $leave['reason'],
                'status' => strtolower($leave['status']),
                'submitted_at' => $leave['submitted_at'],
                'reviewed_at' => $leave['reviewed_at'],
                'decision_comment' => $leave['decision_comment'],
                'approver_name' => $leave['approver_name']
            ]);
            
        } catch (PDOException $e) {
            return $this->errorResponse("Database error: " . $e->getMessage(), 500);
        }
    }

    // Update leave request (only for pending requests)
    private function updateEmployeeLeaveRequest($employeeId, $leaveId) {
        $data = json_decode(file_get_contents('php://input'), true);
        
        try {
            // Check if leave exists and belongs to employee
            $checkQuery = "SELECT status FROM leave_requests WHERE id = :leave_id AND employee_id = :employee_id";
            $checkStmt = $this->conn->prepare($checkQuery);
            $checkStmt->bindValue(':leave_id', $leaveId, PDO::PARAM_INT);
            $checkStmt->bindValue(':employee_id', $employeeId, PDO::PARAM_INT);
            $checkStmt->execute();
            
            if ($checkStmt->rowCount() === 0) {
                return $this->errorResponse("Leave request not found", 404);
            }
            
            $leave = $checkStmt->fetch();
            
            if ($leave['status'] !== 'PENDING') {
                return $this->errorResponse("Only pending leave requests can be updated", 400);
            }
            
            // Build update query dynamically
            $updates = [];
            $params = [':leave_id' => $leaveId, ':employee_id' => $employeeId];
            
            if (isset($data['reason'])) {
                $updates[] = "reason = :reason";
                $params[':reason'] = $data['reason'];
            }
            
            if (isset($data['start_date']) && isset($data['end_date'])) {
                $daysRequested = $this->calculateWorkingDays($data['start_date'], $data['end_date']);
                
                // Check for overlapping leave (excluding current request)
                if ($this->hasOverlappingLeave($employeeId, $data['start_date'], $data['end_date'], $leaveId)) {
                    return $this->errorResponse("You already have other leave scheduled during this period", 400);
                }
                
                $updates[] = "start_date = :start_date";
                $updates[] = "end_date = :end_date";
                $updates[] = "days_requested = :days_requested";
                $params[':start_date'] = $data['start_date'];
                $params[':end_date'] = $data['end_date'];
                $params[':days_requested'] = $daysRequested;
            }
            
            if (empty($updates)) {
                return $this->errorResponse("No fields to update", 400);
            }
            
            $updateQuery = "UPDATE leave_requests SET " . implode(', ', $updates) . 
                          " WHERE id = :leave_id AND employee_id = :employee_id";
            
            $updateStmt = $this->conn->prepare($updateQuery);
            
            foreach ($params as $key => $value) {
                $updateStmt->bindValue($key, $value);
            }
            
            if ($updateStmt->execute()) {
                return $this->successResponse([
                    'message' => 'Leave request updated successfully'
                ]);
            } else {
                return $this->errorResponse("Failed to update leave request", 500);
            }
            
        } catch (PDOException $e) {
            return $this->errorResponse("Database error: " . $e->getMessage(), 500);
        }
    }

    // Cancel leave request
    private function cancelEmployeeLeaveRequest($employeeId, $leaveId) {
        try {
            // Check if leave exists and belongs to employee
            $checkQuery = "SELECT status FROM leave_requests WHERE id = :leave_id AND employee_id = :employee_id";
            $checkStmt = $this->conn->prepare($checkQuery);
            $checkStmt->bindValue(':leave_id', $leaveId, PDO::PARAM_INT);
            $checkStmt->bindValue(':employee_id', $employeeId, PDO::PARAM_INT);
            $checkStmt->execute();
            
            if ($checkStmt->rowCount() === 0) {
                return $this->errorResponse("Leave request not found", 404);
            }
            
            $leave = $checkStmt->fetch();
            
            // Only allow cancellation of pending requests
            if ($leave['status'] !== 'PENDING') {
                return $this->errorResponse("Only pending leave requests can be cancelled", 400);
            }
            
            $updateQuery = "UPDATE leave_requests SET status = 'CANCELLED' WHERE id = :leave_id AND employee_id = :employee_id";
            $updateStmt = $this->conn->prepare($updateQuery);
            $updateStmt->bindValue(':leave_id', $leaveId, PDO::PARAM_INT);
            $updateStmt->bindValue(':employee_id', $employeeId, PDO::PARAM_INT);
            
            if ($updateStmt->execute()) {
                // Delete calendar entries
                $deleteCalendarQuery = "DELETE FROM leave_calendar WHERE leave_request_id = :leave_id";
                $deleteStmt = $this->conn->prepare($deleteCalendarQuery);
                $deleteStmt->bindValue(':leave_id', $leaveId, PDO::PARAM_INT);
                $deleteStmt->execute();
                
                return $this->successResponse([
                    'message' => 'Leave request cancelled successfully'
                ]);
            } else {
                return $this->errorResponse("Failed to cancel leave request", 500);
            }
            
        } catch (PDOException $e) {
            return $this->errorResponse("Database error: " . $e->getMessage(), 500);
        }
    }

    // Helper methods
    private function validateEmployee($employeeId) {
        $query = "SELECT employee_id FROM employees WHERE employee_id = :id AND employment_status = 'active'";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':id', $employeeId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    private function validateLeaveType($leaveTypeId) {
        $query = "SELECT id FROM leave_types WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':id', $leaveTypeId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    private function calculateWorkingDays($startDate, $endDate) {
        // Simple calculation excluding weekends
        $start = new DateTime($startDate);
        $end = new DateTime($endDate);
        $end->modify('+1 day'); // Include end date
        
        $interval = new DateInterval('P1D');
        $period = new DatePeriod($start, $interval, $end);
        
        $days = 0;
        foreach ($period as $date) {
            $dayOfWeek = $date->format('N'); // 1 = Monday, 7 = Sunday
            if ($dayOfWeek < 6) { // Monday to Friday
                $days++;
            }
        }
        
        return $days;
    }

    private function checkLeaveBalance($employeeId, $leaveTypeId, $daysRequested) {
        $query = "
            SELECT balance_days 
            FROM leave_balances 
            WHERE employee_id = :employee_id 
            AND leave_type_id = :leave_type_id
            AND cycle_start <= CURDATE() 
            AND cycle_end >= CURDATE()
        ";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':employee_id', $employeeId, PDO::PARAM_INT);
        $stmt->bindValue(':leave_type_id', $leaveTypeId, PDO::PARAM_INT);
        $stmt->execute();
        
        if ($stmt->rowCount() === 0) {
            // No balance record found, assume zero balance
            return $daysRequested <= 0;
        }
        
        $balance = $stmt->fetch()['balance_days'];
        return $balance >= $daysRequested;
    }

    private function hasOverlappingLeave($employeeId, $startDate, $endDate, $excludeLeaveId = null) {
        $query = "
            SELECT COUNT(*) as count 
            FROM leave_requests 
            WHERE employee_id = :employee_id 
            AND status IN ('PENDING', 'APPROVED')
            AND (
                (start_date <= :end_date AND end_date >= :start_date)
                OR (start_date BETWEEN :start_date AND :end_date)
                OR (end_date BETWEEN :start_date AND :end_date)
            )
        ";
        
        $params = [
            ':employee_id' => $employeeId,
            ':start_date' => $startDate,
            ':end_date' => $endDate
        ];
        
        if ($excludeLeaveId) {
            $query .= " AND id != :exclude_id";
            $params[':exclude_id'] = $excludeLeaveId;
        }
        
        $stmt = $this->conn->prepare($query);
        
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        
        $stmt->execute();
        $result = $stmt->fetch();
        
        return $result['count'] > 0;
    }

    private function createCalendarEntries($leaveRequestId, $employeeId, $leaveTypeId, $startDate, $endDate) {
        $start = new DateTime($startDate);
        $end = new DateTime($endDate);
        $end->modify('+1 day'); // Include end date
        
        $interval = new DateInterval('P1D');
        $period = new DatePeriod($start, $interval, $end);
        
        foreach ($period as $date) {
            $dayOfWeek = $date->format('N');
            if ($dayOfWeek < 6) { // Monday to Friday
                $insertQuery = "
                    INSERT INTO leave_calendar (
                        leave_request_id,
                        employee_id,
                        leave_date,
                        leave_type_id
                    ) VALUES (:leave_id, :employee_id, :leave_date, :leave_type_id)
                ";
                
                $stmt = $this->conn->prepare($insertQuery);
                $stmt->bindValue(':leave_id', $leaveRequestId, PDO::PARAM_INT);
                $stmt->bindValue(':employee_id', $employeeId, PDO::PARAM_INT);
                $stmt->bindValue(':leave_date', $date->format('Y-m-d'));
                $stmt->bindValue(':leave_type_id', $leaveTypeId, PDO::PARAM_INT);
                $stmt->execute();
            }
        }
    }

    private function notifyManager($employeeId, $leaveRequestId) {
        // Get employee's manager
        $query = "
            SELECT reporting_manager 
            FROM employees 
            WHERE employee_id = :employee_id
        ";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':employee_id', $employeeId, PDO::PARAM_INT);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $result = $stmt->fetch();
            $managerId = $result['reporting_manager'];
            
            if ($managerId) {
                $notifyQuery = "
                    INSERT INTO leave_notifications (
                        user_id,
                        leave_request_id,
                        type,
                        title,
                        message
                    ) VALUES (
                        :user_id,
                        :leave_request_id,
                        'NEW_REQUEST',
                        'New Leave Request',
                        CONCAT('A new leave request requires your approval')
                    )
                ";
                
                $notifyStmt = $this->conn->prepare($notifyQuery);
                $notifyStmt->bindValue(':user_id', $managerId, PDO::PARAM_INT);
                $notifyStmt->bindValue(':leave_request_id', $leaveRequestId, PDO::PARAM_INT);
                $notifyStmt->execute();
            }
        }
    }

    private function getLeaveBalances($employeeId) {
        $query = "
            SELECT 
                lt.name as leave_type,
                lt.code as leave_code,
                COALESCE(lb.balance_days, 0) as balance_days,
                lt.max_days_per_year,
                lb.cycle_start,
                lb.cycle_end
            FROM leave_types lt
            LEFT JOIN leave_balances lb ON lt.id = lb.leave_type_id 
                AND lb.employee_id = :employee_id
                AND lb.cycle_start <= CURDATE() 
                AND lb.cycle_end >= CURDATE()
            WHERE lt.requires_balance = TRUE
        ";
        
        try {
            $stmt = $this->conn->prepare($query);
            $stmt->bindValue(':employee_id', $employeeId, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            return [];
        }
    }

    private function getFilters() {
        return [
            'status' => $_GET['status'] ?? '',
            'leave_type' => $_GET['leave_type'] ?? '',
            'start_date' => $_GET['start_date'] ?? '',
            'end_date' => $_GET['end_date'] ?? ''
        ];
    }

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

// Extract employee ID and leave ID if present
$employeeId = null;
$leaveId = null;

// URL pattern: /employee_leave/{employeeId} or /employee_leave/{employeeId}/{leaveId}
if (isset($uriSegments[2]) && is_numeric($uriSegments[2])) {
    $employeeId = (int)$uriSegments[2];
}
if (isset($uriSegments[3]) && is_numeric($uriSegments[3])) {
    $leaveId = (int)$uriSegments[3];
}

// Create API instance and process request
$api = new EmployeeLeaveAPI($conn, $requestMethod, $employeeId, $leaveId);
$api->processRequest();
?>