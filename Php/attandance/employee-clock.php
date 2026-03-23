<?php
/**
 * Employee Clock In/Out API
 * Handles employee recording of clock in/out times
 */

// Set default timezone to South Africa  
date_default_timezone_set('Africa/Johannesburg');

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

// Get employee ID from session or request
$employeeId = $_SESSION['employee_id'] ?? $_SESSION['user_id'] ?? ($_POST['employee_id'] ?? $_GET['employee_id'] ?? null);

if (!$employeeId) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Employee ID not found. Please login first.']);
    exit;
}

$action = $_GET['action'] ?? ($_POST['action'] ?? '');

try {
    switch ($action) {
        case 'clock_in':
            handleClockIn($conn, $employeeId);
            break;
        case 'clock_out':
            handleClockOut($conn, $employeeId);
            break;
        case 'get_today_status':
            getTodayStatus($conn, $employeeId);
            break;
        case 'get_attendance':
            getAttendanceRecords($conn, $employeeId);
            break;
        default:
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
            break;
    }
} catch (Exception $e) {
    error_log("Employee Clock API Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}

/**
 * Handle Clock In
 */
function handleClockIn($conn, $employeeId) {
    try {
        $today = date('Y-m-d');
        $clockInTime = date('H:i:s');
        
        // Check if already clocked in
        $checkSql = "SELECT * FROM attendance WHERE employee_id = ? AND attendance_date = ? AND clock_in IS NOT NULL";
        $checkStmt = $conn->prepare($checkSql);
        $checkStmt->execute([$employeeId, $today]);
        $exists = $checkStmt->fetch(PDO::FETCH_ASSOC);
        
        if ($exists && $exists['clock_out'] === null) {
            http_response_code(400);
            echo json_encode([
                'status' => 'error', 
                'message' => 'Already clocked in. Please clock out first.',
                'clock_in_time' => $exists['clock_in']
            ]);
            return;
        }
        
        // Insert or update attendance record with clock in time
        $sql = "INSERT INTO attendance (employee_id, attendance_date, status, clock_in, created_at) 
                VALUES (?, ?, 'present', ?, NOW())
                ON DUPLICATE KEY UPDATE clock_in = VALUES(clock_in), updated_at = NOW()";
        
        $stmt = $conn->prepare($sql);
        if ($stmt->execute([$employeeId, $today, $clockInTime])) {
            // Get the updated record
            $getSql = "SELECT clock_in, clock_out, work_hours, attendance_date FROM attendance 
                      WHERE employee_id = ? AND attendance_date = ?";
            $getStmt = $conn->prepare($getSql);
            $getStmt->execute([$employeeId, $today]);
            $record = $getStmt->fetch(PDO::FETCH_ASSOC);
            
            // Create employee notification for clock in
            require_once __DIR__ . '/../employee-notifications-helper.php';
            createEmployeeNotification(
                $employeeId,
                'clock_in',
                'Clocked In Successfully ⏰',
                "You clocked in at {$clockInTime}. Have a productive day!",
                ['link' => '../attandance/attandance.html']
            );
            
            echo json_encode([
                'status' => 'success',
                'message' => 'Successfully clocked in',
                'clock_in_time' => $clockInTime,
                'record' => $record
            ]);
        } else {
            http_response_code(500);
            echo json_encode(['status' => 'error', 'message' => 'Failed to record clock in']);
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
}

/**
 * Handle Clock Out
 */
function handleClockOut($conn, $employeeId) {
    try {
        $today = date('Y-m-d');
        $clockOutTime = date('H:i:s');
        
        // Get the clock in time
        $getSql = "SELECT clock_in FROM attendance WHERE employee_id = ? AND attendance_date = ?";
        $getStmt = $conn->prepare($getSql);
        $getStmt->execute([$employeeId, $today]);
        $record = $getStmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$record || !$record['clock_in']) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'No clock in time found for today']);
            return;
        }
        
        // Calculate work hours
        $clockInDateTime = new DateTime($today . ' ' . $record['clock_in']);
        $clockOutDateTime = new DateTime($today . ' ' . $clockOutTime);
        $interval = $clockInDateTime->diff($clockOutDateTime);
        $workHours = $interval->h + ($interval->i / 60);
        
        // Update record with clock out time
        $sql = "UPDATE attendance 
                SET clock_out = ?, work_hours = ?, updated_at = NOW() 
                WHERE employee_id = ? AND attendance_date = ?";
        
        $stmt = $conn->prepare($sql);
        if ($stmt->execute([$clockOutTime, $workHours, $employeeId, $today])) {
            // Create employee notification for clock out
            require_once __DIR__ . '/../employee-notifications-helper.php';
            $hoursText = round($workHours, 2);
            createEmployeeNotification(
                $employeeId,
                'clock_out',
                'Clocked Out Successfully 🏠',
                "You clocked out at {$clockOutTime}. Total work hours: {$hoursText} hours. See you tomorrow!",
                ['link' => '../attandance/attandance.html']
            );
            
            echo json_encode([
                'status' => 'success',
                'message' => 'Successfully clocked out',
                'clock_out_time' => $clockOutTime,
                'work_hours' => round($workHours, 2),
                'clock_in_time' => $record['clock_in']
            ]);
        } else {
            http_response_code(500);
            echo json_encode(['status' => 'error', 'message' => 'Failed to record clock out']);
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
}

/**
 * Get Today's Status
 */
function getTodayStatus($conn, $employeeId) {
    try {
        $today = date('Y-m-d');
        
        $sql = "SELECT attendance_id, clock_in, clock_out, work_hours, status 
                FROM attendance 
                WHERE employee_id = ? AND attendance_date = ?";
        
        $stmt = $conn->prepare($sql);
        $stmt->execute([$employeeId, $today]);
        $record = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($record) {
            $isClockedIn = $record['clock_in'] && !$record['clock_out'];
            echo json_encode([
                'status' => 'success',
                'data' => $record,
                'is_clocked_in' => $isClockedIn,
                'has_clocked_in_today' => (bool)$record['clock_in']
            ]);
        } else {
            echo json_encode([
                'status' => 'success',
                'data' => null,
                'is_clocked_in' => false,
                'has_clocked_in_today' => false,
                'message' => 'No attendance record for today'
            ]);
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
}

/**
 * Get Attendance Records
 */
function getAttendanceRecords($conn, $employeeId) {
    try {
        $startDate = $_GET['start_date'] ?? date('Y-m-01');
        $endDate = $_GET['end_date'] ?? date('Y-m-t');
        
        $sql = "SELECT attendance_id, attendance_date, clock_in, clock_out, work_hours, status 
                FROM attendance 
                WHERE employee_id = ? AND attendance_date BETWEEN ? AND ?
                ORDER BY attendance_date DESC";
        
        $stmt = $conn->prepare($sql);
        $stmt->execute([$employeeId, $startDate, $endDate]);
        $records = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'status' => 'success',
            'data' => $records,
            'count' => count($records)
        ]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
}
?>
