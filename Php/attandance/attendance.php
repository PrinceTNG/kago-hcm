<?php
// Employer Attendance Management API
header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 0);

// Enable CORS
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

session_start();

// Database Connection
require_once __DIR__ . '/../config/database.php';

$database = new Database();
$conn = $database->getConnection();

if (!$conn) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Database connection failed']);
    exit;
}

// Get request method and action
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? ($_POST['action'] ?? '');

// Get admin/manager ID from session
$adminId = $_SESSION['user_id'] ?? $_SESSION['admin_id'] ?? null;

// Handle requests
try {
    switch ($method) {
        case 'GET':
            handleGetRequest($action, $conn, $adminId);
            break;
        case 'POST':
            handlePostRequest($action, $conn, $adminId);
            break;
        default:
            http_response_code(405);
            echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
            break;
    }
} catch (Exception $e) {
    error_log("Employer Attendance API Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}

// ========== GET Request Handler ==========
function handleGetRequest($action, $conn, $adminId) {
    switch ($action) {
        case 'all_attendance':
            getAllAttendance($conn);
            break;
        case 'employee_attendance':
            getEmployeeAttendance($conn);
            break;
        case 'department_report':
            getDepartmentReport($conn);
            break;
        case 'daily_summary':
            getDailySummary($conn);
            break;
        case 'monthly_report':
            getMonthlyReport($conn);
            break;
        case 'attendance_trends':
            getAttendanceTrends($conn);
            break;
        case 'get_employees':
            getEmployeesList($conn);
            break;
        case 'get_departments':
            getDepartmentsList($conn);
            break;
        default:
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
            break;
    }
}

// ========== POST Request Handler ==========
function handlePostRequest($action, $conn, $adminId) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    switch ($action) {
        case 'approve_attendance':
            approveAttendance($conn, $input, $adminId);
            break;
        case 'reject_attendance':
            rejectAttendance($conn, $input, $adminId);
            break;
        case 'mark_attendance':
            markAttendance($conn, $input, $adminId);
            break;
        default:
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
            break;
    }
}

// ========== GET Functions ==========

function getAllAttendance($conn) {
    $startDate = $_GET['start_date'] ?? date('Y-m-01');
    $endDate = $_GET['end_date'] ?? date('Y-m-d');
    $department = $_GET['department'] ?? '';
    $status = $_GET['status'] ?? '';

    $sql = "SELECT 
                a.attendance_id,
                a.employee_id,
                a.attendance_date,
                a.status,
                a.clock_in,
                a.clock_out,
                a.work_hours,
                a.leave_type,
                a.leave_reason,
                a.late_reason,
                a.absent_reason,
                a.approved_by,
                a.approved_at,
                a.created_by,
                a.created_at,
                a.updated_at,
                e.full_name,
                e.employee_code,
                e.department,
                e.position
            FROM attendance a
            JOIN employees e ON a.employee_id = e.employee_id
            WHERE a.attendance_date BETWEEN ? AND ?";

    $params = [$startDate, $endDate];

    if ($department && $department !== 'all') {
        $sql .= " AND e.department = ?";
        $params[] = $department;
    }

    if ($status && $status !== 'all') {
        $sql .= " AND a.status = ?";
        $params[] = $status;
    }

    $sql .= " ORDER BY a.attendance_date DESC, e.full_name ASC";

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);

    $records = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $records[] = $row;
    }

    echo json_encode([
        'status' => 'success',
        'data' => $records,
        'count' => count($records),
        'date_range' => ['start' => $startDate, 'end' => $endDate]
    ]);
}

function getEmployeeAttendance($conn) {
    $employeeId = $_GET['employee_id'] ?? null;
    $startDate = $_GET['start_date'] ?? date('Y-m-01');
    $endDate = $_GET['end_date'] ?? date('Y-m-d');

    if (!$employeeId) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Employee ID required']);
        return;
    }

    $sql = "SELECT 
                a.attendance_id,
                a.employee_id,
                a.attendance_date,
                a.status,
                a.clock_in,
                a.clock_out,
                a.work_hours,
                a.leave_type,
                a.leave_reason,
                a.late_reason,
                a.absent_reason,
                e.full_name,
                e.employee_code,
                e.department
            FROM attendance a
            JOIN employees e ON a.employee_id = e.employee_id
            WHERE a.employee_id = ? AND a.attendance_date BETWEEN ? AND ?
            ORDER BY a.attendance_date DESC";

    $stmt = $conn->prepare($sql);
    $stmt->execute([$employeeId, $startDate, $endDate]);

    $records = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $records[] = $row;
    }

    echo json_encode([
        'status' => 'success',
        'data' => $records,
        'count' => count($records)
    ]);
}

function getDepartmentReport($conn) {
    $startDate = $_GET['start_date'] ?? date('Y-m-01');
    $endDate = $_GET['end_date'] ?? date('Y-m-d');

    $sql = "SELECT 
                e.department,
                COUNT(DISTINCT e.employee_id) as total_employees,
                SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as total_present,
                SUM(CASE WHEN a.status = 'absent' THEN 1 ELSE 0 END) as total_absent,
                SUM(CASE WHEN a.status = 'late' THEN 1 ELSE 0 END) as total_late,
                SUM(CASE WHEN a.status = 'leave' THEN 1 ELSE 0 END) as total_leave,
                ROUND(AVG(a.work_hours), 2) as avg_work_hours,
                ROUND(SUM(a.work_hours), 2) as total_work_hours
            FROM employees e
            LEFT JOIN attendance a ON e.employee_id = a.employee_id AND a.attendance_date BETWEEN ? AND ?
            GROUP BY e.department
            ORDER BY e.department ASC";

    $stmt = $conn->prepare($sql);
    $stmt->execute([$startDate, $endDate]);

    $departments = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $departments[] = $row;
    }

    echo json_encode([
        'status' => 'success',
        'data' => $departments
    ]);
}

function getDailySummary($conn) {
    $date = $_GET['date'] ?? date('Y-m-d');

    // Total employees = count of active employees (connects to employees table)
    $totalSql = "SELECT COUNT(*) as total_employees FROM employees WHERE status = 'active'";
    $totalStmt = $conn->prepare($totalSql);
    $totalStmt->execute();
    $totalRow = $totalStmt->fetch(PDO::FETCH_ASSOC);
    $totalEmployees = (int) ($totalRow['total_employees'] ?? 0);

    // Attendance counts for this date: distinct employees per status (no double-count from duplicate rows)
    $sql = "SELECT 
                COUNT(DISTINCT CASE WHEN a.status = 'present' THEN a.employee_id END) as present_count,
                COUNT(DISTINCT CASE WHEN a.status = 'absent' THEN a.employee_id END) as absent_count,
                COUNT(DISTINCT CASE WHEN a.status = 'late' THEN a.employee_id END) as late_count,
                COUNT(DISTINCT CASE WHEN a.status = 'leave' THEN a.employee_id END) as leave_count,
                COUNT(DISTINCT CASE WHEN a.status = 'holiday' THEN a.employee_id END) as holiday_count,
                ROUND(AVG(CASE WHEN a.status = 'present' THEN a.work_hours END), 2) as avg_work_hours
            FROM attendance a
            WHERE a.attendance_date = ?";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$date]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    $presentCount = (int) ($row['present_count'] ?? 0);
    $absentCount = (int) ($row['absent_count'] ?? 0);
    $lateCount = (int) ($row['late_count'] ?? 0);

    $data = [
        'total_employees' => $totalEmployees,
        'present_count' => $presentCount,
        'absent_count' => $absentCount,
        'late_count' => $lateCount,
        'leave_count' => (int) ($row['leave_count'] ?? 0),
        'holiday_count' => (int) ($row['holiday_count'] ?? 0),
        'avg_work_hours' => $row['avg_work_hours'] ?? null,
    ];
    echo json_encode(['status' => 'success', 'data' => $data]);
}

function getMonthlyReport($conn) {
    $year = $_GET['year'] ?? date('Y');
    $month = $_GET['month'] ?? date('m');

    // Total active employees (same base as daily summary) for consistent rates
    $totalSql = "SELECT COUNT(*) as n FROM employees WHERE status = 'active'";
    $totalStmt = $conn->prepare($totalSql);
    $totalStmt->execute();
    $totalRow = $totalStmt->fetch(PDO::FETCH_ASSOC);
    $totalActiveEmployees = (int) ($totalRow['n'] ?? 0);

    // Per day: distinct employees present (so rate can never exceed 100% from duplicates)
    $sql = "SELECT 
                DATE_FORMAT(attendance_date, '%Y-%m-%d') as date,
                COUNT(DISTINCT employee_id) as total_with_record,
                COUNT(DISTINCT CASE WHEN status = 'present' THEN employee_id END) as present_count,
                COUNT(DISTINCT CASE WHEN status = 'absent' THEN employee_id END) as absent_count,
                COUNT(DISTINCT CASE WHEN status = 'late' THEN employee_id END) as late_count,
                ROUND(AVG(CASE WHEN status = 'present' THEN work_hours END), 2) as avg_work_hours
            FROM attendance 
            WHERE DATE_FORMAT(attendance_date, '%Y-%m') = CONCAT(?, '-', ?)
            GROUP BY DATE_FORMAT(attendance_date, '%Y-%m-%d')
            ORDER BY attendance_date ASC";

    $stmt = $conn->prepare($sql);
    $stmt->execute([$year, $month]);

    $data = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        // Use total active employees so percentage is vs full roster, not just who had a record
        $row['total_employees'] = $totalActiveEmployees;
        $data[] = $row;
    }

    echo json_encode([
        'status' => 'success',
        'data' => $data,
        'period' => "$year-$month"
    ]);
}

function getAttendanceTrends($conn) {
    $startDate = $_GET['start_date'] ?? date('Y-m-01');
    $endDate = $_GET['end_date'] ?? date('Y-m-d');

    $sql = "SELECT 
                DATE_FORMAT(attendance_date, '%Y-%m-%d') as date,
                status,
                COUNT(*) as count
            FROM attendance 
            WHERE attendance_date BETWEEN ? AND ?
            GROUP BY DATE_FORMAT(attendance_date, '%Y-%m-%d'), status
            ORDER BY attendance_date ASC, status";

    $stmt = $conn->prepare($sql);
    $stmt->execute([$startDate, $endDate]);

    $trends = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $trends[] = $row;
    }

    echo json_encode([
        'status' => 'success',
        'data' => $trends
    ]);
}

// ========== Employee/Department lists (for employer dashboard) ==========

function getEmployeesList($conn) {
    $sql = "SELECT employee_id, employee_code, full_name, department, position 
            FROM employees WHERE status = 'active' ORDER BY full_name ASC";
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    $employees = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $employees[] = $row;
    }
    echo json_encode(['status' => 'success', 'data' => $employees, 'count' => count($employees)]);
}

function getDepartmentsList($conn) {
    $sql = "SELECT DISTINCT department FROM employees 
            WHERE status = 'active' AND department IS NOT NULL AND department != '' 
            ORDER BY department ASC";
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    $departments = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        if (!empty($row['department'])) {
            $departments[] = $row['department'];
        }
    }
    echo json_encode(['status' => 'success', 'data' => $departments, 'count' => count($departments)]);
}

// ========== POST Functions ==========

function approveAttendance($conn, $input, $adminId) {
    if (!isset($input['attendance_id'])) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Attendance ID required']);
        return;
    }

    $attendanceId = $input['attendance_id'];
    $approvalDate = date('Y-m-d H:i:s');

    $sql = "UPDATE attendance SET approved_by = ?, approved_at = ? WHERE attendance_id = ?";
    $stmt = $conn->prepare($sql);

    if ($stmt->execute([$adminId, $approvalDate, $attendanceId])) {
        echo json_encode(['status' => 'success', 'message' => 'Attendance approved']);
    } else {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Failed to approve attendance']);
    }
}

function rejectAttendance($conn, $input, $adminId) {
    if (!isset($input['attendance_id'])) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Attendance ID required']);
        return;
    }

    $attendanceId = $input['attendance_id'];
    $reason = $input['reason'] ?? null;

    $sql = "UPDATE attendance SET status = 'rejected', late_reason = ? WHERE attendance_id = ?";
    $stmt = $conn->prepare($sql);

    if ($stmt->execute([$reason, $attendanceId])) {
        echo json_encode(['status' => 'success', 'message' => 'Attendance rejected']);
    } else {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Failed to reject attendance']);
    }
}

function markAttendance($conn, $input, $adminId) {
    if (!isset($input['employee_id']) || !isset($input['attendance_date']) || !isset($input['status'])) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Employee ID, date, and status required']);
        return;
    }

    $employeeId = $input['employee_id'];
    $attendanceDate = $input['attendance_date'];
    $status = $input['status'];
    $reason = $input['reason'] ?? null;

    $sql = "INSERT INTO attendance (employee_id, attendance_date, status, late_reason, created_by) 
            VALUES (?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE status = VALUES(status), late_reason = VALUES(late_reason)";

    $stmt = $conn->prepare($sql);

    if ($stmt->execute([$employeeId, $attendanceDate, $status, $reason, $adminId])) {
        echo json_encode(['status' => 'success', 'message' => 'Attendance marked successfully']);
    } else {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Failed to mark attendance']);
    }
}

// Log Employee Login
function logEmployeeLogin($employeeId, $conn) {
    try {
        // Get current date and time
        $loginTime = date('Y-m-d H:i:s');
        $loginDate = date('Y-m-d');
        
        // Get employee IP address
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
        
        // Log in attendance table as login event
        $sql = "INSERT INTO attendance (employee_id, attendance_date, status, clock_in, created_at)
                VALUES (?, ?, 'Present', ?, NOW())
                ON DUPLICATE KEY UPDATE clock_in = ?";
        
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            error_log("Prepare failed");
            return false;
        }
        
        if ($stmt->execute([$employeeId, $loginDate, $loginTime, $loginTime])) {
            // Also log in audit_logs if table exists
            $auditSql = "INSERT INTO audit_logs (user_id, action, details, ip_address, created_at)
                        VALUES (?, 'employee_login', ?, ?, NOW())";
            
            try {
                $auditStmt = $conn->prepare($auditSql);
                $details = "Employee logged in at " . $loginTime;
                $auditStmt->execute([$employeeId, $details, $ipAddress]);
            } catch (Exception $e) {
                // Audit logs table may not exist, continue anyway
                error_log("Audit logging not available: " . $e->getMessage());
            }
            
            error_log("Employee $employeeId logged in at $loginTime from $ipAddress");
            return true;
        } else {
            error_log("Login logging failed");
            return false;
        }
    } catch (Exception $e) {
        error_log("Error logging employee login: " . $e->getMessage());
        return false;
    }
}

// Handle login logging request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action']) && $_GET['action'] === 'log_login') {
    $input = json_decode(file_get_contents("php://input"), true);
    
    if (!isset($input['employee_id'])) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Employee ID is required']);
        exit();
    }
    
    $employeeId = intval($input['employee_id']);
    
    if (logEmployeeLogin($employeeId, $conn)) {
        echo json_encode(['status' => 'success', 'message' => 'Login logged successfully']);
    } else {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Failed to log login']);
    }
    exit();
}

?>
