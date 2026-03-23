<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
header('Content-Type: application/json');

// Add CORS headers
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Try to require the database config
try {
    require_once '../config/database.php';
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => 'Database configuration error: ' . $e->getMessage()
    ]);
    exit();
}

class AttendanceAPI {
    private $conn;
    
    public function __construct() {
        try {
            $db = new Database();
            $this->conn = $db->getConnection();
            
            // Test connection
            if (!$this->conn) {
                throw new Exception("Database connection failed");
            }
            
            // Set PDO error mode to exception
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch (Exception $e) {
            throw new Exception("Failed to initialize API: " . $e->getMessage());
        }
    }
    
    // Get all attendance records
    public function getAttendance($filters = []) {
        try {
            $query = "SELECT a.*, e.full_name, e.employee_code, e.department, e.position 
                      FROM attendance a 
                      JOIN employees e ON a.employee_id = e.employee_id 
                      WHERE 1=1";
            
            $params = [];
            
            // Apply filters
            if (!empty($filters['employee_id'])) {
                $query .= " AND a.employee_id = ?";
                $params[] = $filters['employee_id'];
            }
            
            if (!empty($filters['status'])) {
                $query .= " AND a.status = ?";
                $params[] = $filters['status'];
            }
            
            if (!empty($filters['start_date'])) {
                $query .= " AND a.attendance_date >= ?";
                $params[] = $filters['start_date'];
            }
            
            if (!empty($filters['end_date'])) {
                $query .= " AND a.attendance_date <= ?";
                $params[] = $filters['end_date'];
            }
            
            if (!empty($filters['search'])) {
                $query .= " AND (e.full_name LIKE ? OR e.employee_code LIKE ?)";
                $search_term = "%{$filters['search']}%";
                $params[] = $search_term;
                $params[] = $search_term;
            }
            
            $query .= " ORDER BY a.attendance_date DESC, e.full_name";
            
            $stmt = $this->conn->prepare($query);
            
            if (!empty($params)) {
                $stmt->execute($params);
            } else {
                $stmt->execute();
            }
            
            $attendance = [];
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                // Ensure all required fields exist
                $attendance[] = [
                    'attendance_id' => $row['attendance_id'] ?? null,
                    'employee_id' => $row['employee_id'] ?? null,
                    'employee_code' => $row['employee_code'] ?? '',
                    'full_name' => $row['full_name'] ?? '',
                    'attendance_date' => $row['attendance_date'] ?? '',
                    'status' => $row['status'] ?? '',
                    'clock_in' => $row['clock_in'] ?? null,
                    'clock_out' => $row['clock_out'] ?? null,
                    'work_hours' => $row['work_hours'] ?? null,
                    'department' => $row['department'] ?? '',
                    'position' => $row['position'] ?? '',
                    'leave_type' => $row['leave_type'] ?? null,
                    'leave_reason' => $row['leave_reason'] ?? null,
                    'late_reason' => $row['late_reason'] ?? null,
                    'absent_reason' => $row['absent_reason'] ?? null,
                ];
            }
            
            return ['success' => true, 'data' => $attendance];
            
        } catch (Exception $e) {
            error_log("getAttendance error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to fetch attendance: ' . $e->getMessage()];
        }
    }
    
    // Get employees list
    public function getEmployees($filters = []) {
        try {
            $query = "SELECT employee_id, employee_code, full_name, department, position 
                      FROM employees WHERE status = 'active'";
            
            $params = [];
            
            if (!empty($filters['department'])) {
                $query .= " AND department = ?";
                $params[] = $filters['department'];
            }
            
            if (!empty($filters['search'])) {
                $query .= " AND (full_name LIKE ? OR employee_code LIKE ?)";
                $search_term = "%{$filters['search']}%";
                $params[] = $search_term;
                $params[] = $search_term;
            }
            
            $query .= " ORDER BY full_name";
            
            $stmt = $this->conn->prepare($query);
            
            if (!empty($params)) {
                $stmt->execute($params);
            } else {
                $stmt->execute();
            }
            
            $employees = [];
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $employees[] = [
                    'employee_id' => $row['employee_id'] ?? null,
                    'employee_code' => $row['employee_code'] ?? '',
                    'full_name' => $row['full_name'] ?? '',
                    'department' => $row['department'] ?? '',
                    'position' => $row['position'] ?? '',
                ];
            }
            
            return ['success' => true, 'data' => $employees];
            
        } catch (Exception $e) {
            error_log("getEmployees error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to fetch employees: ' . $e->getMessage()];
        }
    }
    
    // Create attendance record
    public function createAttendance($data) {
        try {
            // Validate required fields
            if (empty($data['employee_id']) || empty($data['attendance_date']) || empty($data['status'])) {
                throw new Exception("Missing required fields");
            }
            
            // Check for duplicate entry
            $checkQuery = "SELECT attendance_id FROM attendance 
                          WHERE employee_id = ? AND attendance_date = ?";
            $checkStmt = $this->conn->prepare($checkQuery);
            $checkStmt->execute([$data['employee_id'], $data['attendance_date']]);
            
            if ($checkStmt->rowCount() > 0) {
                throw new Exception('Attendance already recorded for this date');
            }
            
            // Get employee code
            $empQuery = "SELECT employee_code FROM employees WHERE employee_id = ?";
            $empStmt = $this->conn->prepare($empQuery);
            $empStmt->execute([$data['employee_id']]);
            
            if ($empStmt->rowCount() === 0) {
                throw new Exception("Employee not found");
            }
            
            $employee = $empStmt->fetch(PDO::FETCH_ASSOC);
            $employee_code = $employee['employee_code'];
            
            // Calculate work hours if both clock in and out are provided
            $work_hours = null;
            if (!empty($data['clock_in']) && !empty($data['clock_out'])) {
                $start = strtotime($data['clock_in']);
                $end = strtotime($data['clock_out']);
                $work_hours = round(($end - $start) / 3600, 2);
            }
            
            $query = "INSERT INTO attendance (
                employee_id, employee_code, attendance_date, 
                clock_in, clock_out, work_hours, status,
                leave_type, leave_reason, late_reason, absent_reason,
                approved_by, created_by
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            // Use session user_id or default to 1 for demo
            $user_id = $_SESSION['user_id'] ?? 1;
            
            $params = [
                $data['employee_id'],
                $employee_code,
                $data['attendance_date'],
                $data['clock_in'] ?? '',
                $data['clock_out'] ?? '',
                $work_hours,
                $data['status'],
                $data['leave_type'] ?? '',
                $data['leave_reason'] ?? '',
                $data['late_reason'] ?? '',
                $data['absent_reason'] ?? '',
                $user_id,
                $user_id
            ];
            
            $stmt = $this->conn->prepare($query);
            
            if ($stmt->execute($params)) {
                $last_id = $this->conn->lastInsertId();
                return ['success' => true, 'id' => $last_id];
            } else {
                throw new Exception("Insert failed");
            }
            
        } catch (Exception $e) {
            error_log("createAttendance error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to create attendance: ' . $e->getMessage()];
        }
    }
    
    // Update attendance record
    public function updateAttendance($id, $data) {
        try {
            // Validate ID
            if (empty($id) || !is_numeric($id)) {
                throw new Exception("Invalid attendance ID");
            }
            
            // Calculate work hours if both clock in and out are provided
            $work_hours = null;
            if (!empty($data['clock_in']) && !empty($data['clock_out'])) {
                $start = strtotime($data['clock_in']);
                $end = strtotime($data['clock_out']);
                $work_hours = round(($end - $start) / 3600, 2);
            }
            
            $query = "UPDATE attendance SET 
                clock_in = ?, 
                clock_out = ?, 
                work_hours = ?, 
                status = ?,
                leave_type = ?, 
                leave_reason = ?, 
                late_reason = ?, 
                absent_reason = ?,
                approved_by = ?,
                updated_at = CURRENT_TIMESTAMP
                WHERE attendance_id = ?";
            
            // Use session user_id or default to 1 for demo
            $user_id = $_SESSION['user_id'] ?? 1;
            
            $params = [
                $data['clock_in'] ?? '',
                $data['clock_out'] ?? '',
                $work_hours,
                $data['status'],
                $data['leave_type'] ?? '',
                $data['leave_reason'] ?? '',
                $data['late_reason'] ?? '',
                $data['absent_reason'] ?? '',
                $user_id,
                $id
            ];
            
            $stmt = $this->conn->prepare($query);
            
            if ($stmt->execute($params)) {
                return ['success' => true];
            } else {
                throw new Exception("Update failed");
            }
            
        } catch (Exception $e) {
            error_log("updateAttendance error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to update attendance: ' . $e->getMessage()];
        }
    }
    
    // Bulk assign attendance for date range
    public function bulkAssignAttendance($data) {
        try {
            // Validate required data
            if (empty($data['employee_ids']) || empty($data['status']) || empty($data['start_date'])) {
                throw new Exception("Missing required fields for bulk assignment");
            }
            
            $this->conn->beginTransaction();
            
            $start_date = new DateTime($data['start_date']);
            $end_date = new DateTime($data['end_date'] ?? $data['start_date']);
            
            $success_count = 0;
            $error_messages = [];
            
            // Loop through each date in range
            $interval = new DateInterval('P1D');
            $date_period = new DatePeriod($start_date, $interval, $end_date->modify('+1 day'));
            
            // Use session user_id or default to 1 for demo
            $user_id = $_SESSION['user_id'] ?? 1;
            
            foreach ($date_period as $date) {
                $current_date = $date->format('Y-m-d');
                
                // Skip weekends if selected
                if ($data['skip_weekends'] ?? false) {
                    $day_of_week = $date->format('N');
                    if ($day_of_week >= 6) {
                        continue;
                    }
                }
                
                // Check for holidays
                $holidayCheck = $this->conn->prepare("
                    SELECT holiday_id FROM holidays 
                    WHERE holiday_date = ? AND (country_code = 'ZA' OR country_code IS NULL)
                ");
                
                $holidayCheck->execute([$current_date]);
                
                // If holiday, mark as holiday instead of other status
                $status = ($holidayCheck->rowCount() > 0) ? 'holiday' : $data['status'];
                
                // Process each employee
                foreach ($data['employee_ids'] as $employee_id) {
                    try {
                        // Check if record already exists
                        $checkStmt = $this->conn->prepare("
                            SELECT attendance_id FROM attendance 
                            WHERE employee_id = ? AND attendance_date = ?
                        ");
                        
                        $checkStmt->execute([$employee_id, $current_date]);
                        
                        if ($checkStmt->rowCount() > 0) {
                            // Skip if override_existing is false
                            if (!($data['override_existing'] ?? false)) {
                                continue;
                            }
                            
                            // Update existing record
                            $updateStmt = $this->conn->prepare("
                                UPDATE attendance SET 
                                status = ?, 
                                leave_type = ?,
                                leave_reason = ?,
                                approved_by = ?,
                                updated_at = CURRENT_TIMESTAMP
                                WHERE employee_id = ? AND attendance_date = ?
                            ");
                            
                            $updateStmt->execute([
                                $status,
                                $data['leave_type'] ?? '',
                                $data['leave_reason'] ?? '',
                                $user_id,
                                $employee_id,
                                $current_date
                            ]);
                        } else {
                            // Insert new record
                            // Get employee code
                            $empStmt = $this->conn->prepare("
                                SELECT employee_code FROM employees WHERE employee_id = ?
                            ");
                            
                            $empStmt->execute([$employee_id]);
                            
                            if ($empStmt->rowCount() === 0) {
                                throw new Exception("Employee not found: ID {$employee_id}");
                            }
                            
                            $employee = $empStmt->fetch(PDO::FETCH_ASSOC);
                            $employee_code = $employee['employee_code'];
                            
                            $insertStmt = $this->conn->prepare("
                                INSERT INTO attendance (
                                    employee_id, employee_code, attendance_date, 
                                    status, leave_type, leave_reason,
                                    approved_by, created_by
                                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                            ");
                            
                            $insertStmt->execute([
                                $employee_id,
                                $employee_code,
                                $current_date,
                                $status,
                                $data['leave_type'] ?? '',
                                $data['leave_reason'] ?? '',
                                $user_id,
                                $user_id
                            ]);
                        }
                        
                        $success_count++;
                    } catch (Exception $e) {
                        $error_messages[] = "Employee ID {$employee_id} on {$current_date}: " . $e->getMessage();
                    }
                }
            }
            
            $this->conn->commit();
            
            return [
                'success' => true,
                'count' => $success_count,
                'errors' => $error_messages
            ];
            
        } catch (Exception $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollback();
            }
            error_log("bulkAssignAttendance error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Bulk assignment failed: ' . $e->getMessage()];
        }
    }
}

// Handle API requests
try {
    $api = new AttendanceAPI();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'API initialization failed: ' . $e->getMessage()]);
    exit();
}

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

try {
    switch ($method) {
        case 'GET':
            switch ($action) {
                case 'get_attendance':
                    $filters = [
                        'employee_id' => $_GET['employee_id'] ?? '',
                        'status' => $_GET['status'] ?? '',
                        'start_date' => $_GET['start_date'] ?? '',
                        'end_date' => $_GET['end_date'] ?? '',
                        'search' => $_GET['search'] ?? ''
                    ];
                    echo json_encode($api->getAttendance($filters));
                    break;
                    
                case 'get_attendance_by_id':
                    $id = $_GET['id'] ?? 0;
                    echo json_encode(['success' => false, 'message' => 'Not implemented']);
                    break;
                    
                case 'get_employees':
                    $filters = [
                        'department' => $_GET['department'] ?? '',
                        'search' => $_GET['search'] ?? ''
                    ];
                    echo json_encode($api->getEmployees($filters));
                    break;
                    
                case 'get_departments':
                    echo json_encode(['success' => false, 'message' => 'Not implemented']);
                    break;
                    
                default:
                    http_response_code(400);
                    echo json_encode(['success' => false, 'message' => 'Invalid action']);
            }
            break;
            
        case 'POST':
            // Get POST data
            $contentType = $_SERVER["CONTENT_TYPE"] ?? '';
            
            if (strpos($contentType, "application/json") !== false) {
                $data = json_decode(file_get_contents("php://input"), true);
            } else {
                $data = $_POST;
            }
            
            if ($data === null) {
                $data = [];
            }
            
            switch ($action) {
                case 'create':
                    echo json_encode($api->createAttendance($data));
                    break;
                    
                case 'update':
                    $id = $_GET['id'] ?? 0;
                    echo json_encode($api->updateAttendance($id, $data));
                    break;
                    
                case 'bulk_assign':
                    echo json_encode($api->bulkAssignAttendance($data));
                    break;
                    
                default:
                    http_response_code(400);
                    echo json_encode(['success' => false, 'message' => 'Invalid action']);
            }
            break;
            
        default:
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
?>