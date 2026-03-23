<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
header('Content-Type: application/json');

// Add CORS headers
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, OPTIONS");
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
    
    // Get all attendance records - VIEW ONLY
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
            
            // Handle date range filters
            if (!empty($filters['date_range'])) {
                $dateCondition = $this->getDateRangeCondition($filters['date_range']);
                if ($dateCondition) {
                    $query .= " AND " . $dateCondition;
                }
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
                $attendance[] = [
                    'attendance_id' => $row['attendance_id'] ?? null,
                    'employee_id' => $row['employee_id'] ?? null,
                    'employee_code' => $row['employee_code'] ?? '',
                    'full_name' => $row['full_name'] ?? '',
                    'attendance_date' => $row['attendance_date'] ?? '',
                    'status' => $row['status'] ?? '',
                    'department' => $row['department'] ?? '',
                    'position' => $row['position'] ?? '',
                    'leave_type' => $row['leave_type'] ?? null,
                    'leave_reason' => $row['leave_reason'] ?? null,
                    'late_reason' => $row['late_reason'] ?? null,
                    'absent_reason' => $row['absent_reason'] ?? null,
                    'half_day_reason' => $row['half_day_reason'] ?? null,
                ];
            }
            
            return ['success' => true, 'data' => $attendance];
            
        } catch (Exception $e) {
            error_log("getAttendance error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to fetch attendance records: ' . $e->getMessage()];
        }
    }
    
    // Get employees list - for search suggestions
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
    
    // Helper function to generate date range conditions
    private function getDateRangeCondition($dateRange) {
        $today = date('Y-m-d');
        
        switch ($dateRange) {
            case 'today':
                return "a.attendance_date = '$today'";
            case 'week':
                $monday = date('Y-m-d', strtotime('monday this week'));
                $sunday = date('Y-m-d', strtotime('sunday this week'));
                return "a.attendance_date BETWEEN '$monday' AND '$sunday'";
            case 'month':
                $firstDay = date('Y-m-01');
                $lastDay = date('Y-m-t');
                return "a.attendance_date BETWEEN '$firstDay' AND '$lastDay'";
            case 'last_month':
                $firstDayLastMonth = date('Y-m-01', strtotime('-1 month'));
                $lastDayLastMonth = date('Y-m-t', strtotime('-1 month'));
                return "a.attendance_date BETWEEN '$firstDayLastMonth' AND '$lastDayLastMonth'";
            case 'year':
                $firstDayYear = date('Y-01-01');
                $lastDayYear = date('Y-12-31');
                return "a.attendance_date BETWEEN '$firstDayYear' AND '$lastDayYear'";
            default:
                return null;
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
                        'search' => $_GET['search'] ?? '',
                        'date_range' => $_GET['date_range'] ?? ''
                    ];
                    echo json_encode($api->getAttendance($filters));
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
                    echo json_encode(['success' => false, 'message' => 'Invalid action. Available actions: get_attendance, get_employees']);
            }
            break;
            
        case 'POST':
            // This is a view-only API, no POST methods allowed
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'POST method not allowed for view-only API']);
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