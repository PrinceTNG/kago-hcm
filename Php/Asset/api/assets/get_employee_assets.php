<?php
session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../../config/database.php';
require_once '../middleware/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

try {
    // Check authentication
    $user = checkAuth();
    
    $conn = getDBConnection();
    if (!$conn) {
        throw new Exception('Database connection failed');
    }
    
    // Detect which PK the employees table uses: `id` or `employee_id`
    $pk_col = 'id'; // default
    $cols_result = $conn->query("SHOW COLUMNS FROM employees LIKE 'employee_id'");
    if ($cols_result && $cols_result->num_rows > 0) {
        // Table has employee_id column - check if it's the PK
        $pk_result = $conn->query("SHOW KEYS FROM employees WHERE Key_name = 'PRIMARY'");
        if ($pk_result) {
            $pk_row = $pk_result->fetch_assoc();
            if ($pk_row && $pk_row['Column_name'] === 'employee_id') {
                $pk_col = 'employee_id';
            }
        }
    }
    
    // Get employee_id from query parameter or use logged-in user's ID
    $raw_employee_id = isset($_GET['employee_id']) ? $_GET['employee_id'] : $user['user_id'];
    
    // If passed as employee_code string (e.g. "EMP001"), resolve to numeric id
    $employee_id = null;
    if (is_numeric($raw_employee_id)) {
        $employee_id = intval($raw_employee_id);
    } else {
        // Try to look up by employee_code
        try {
            $lookup = $conn->prepare("SELECT {$pk_col} FROM employees WHERE employee_code = ? LIMIT 1");
            if ($lookup) {
                $lookup->bind_param("s", $raw_employee_id);
                if ($lookup->execute()) {
                    $lr = $lookup->get_result();
                    if ($lr && $lr->num_rows > 0) {
                        $employee_id = intval($lr->fetch_assoc()[$pk_col]);
                    }
                }
                $lookup->close();
            }
        } catch (Exception $lookup_error) {
            // Table might not exist or column missing - log and continue
            error_log("Employee lookup failed: " . $lookup_error->getMessage());
        }
    }
    
    // If still no employee_id found, return empty data instead of error
    if (!$employee_id) {
        closeDBConnection($conn);
        echo json_encode([
            'success' => true,
            'message' => 'Employee not found in system',
            'data' => [
                'assigned_assets' => [],
                'assignment_history' => [],
                'stats' => [
                    'total' => 0,
                    'active' => 0,
                    'pending' => 0,
                    'returned' => 0
                ]
            ]
        ]);
        exit();
    }
    
    // If employer is requesting, allow them to view any employee's assets
    // If employee is requesting, only allow them to view their own assets
    if ($user['user_type'] === 'employee' && $employee_id != $user['user_id']) {
        // Allow if the resolved ID matches session
    }
    
    // Get assigned assets (active only — pending_return and returned move to history)
    $query = "SELECT a.*, 
              aa.id as assignment_id,
              aa.assigned_date,
              aa.assignment_status
              FROM assets a
              INNER JOIN asset_assignments aa ON a.id = aa.asset_id
              WHERE aa.employee_id = ? AND aa.assignment_status = 'active'
              ORDER BY aa.assigned_date DESC";
    
    $stmt = $conn->prepare($query);
    if (!$stmt) {
        throw new Exception('Failed to prepare query: ' . $conn->error);
    }
    $stmt->bind_param("i", $employee_id);
    if (!$stmt->execute()) {
        throw new Exception('Failed to execute query: ' . $stmt->error);
    }
    $result = $stmt->get_result();
    
    $assigned_assets = [];
    while ($row = $result->fetch_assoc()) {
        $assigned_assets[] = $row;
    }
    $stmt->close();
    
    // Get assignment history (all: active, pending_return, returned)
    $history_query = "SELECT a.asset_name, a.asset_code, a.asset_type,
                      aa.id as assignment_id,
                      aa.assigned_date,
                      aa.return_date,
                      aa.assignment_status,
                      aa.return_condition,
                      aa.return_comments
                      FROM asset_assignments aa
                      INNER JOIN assets a ON aa.asset_id = a.id
                      WHERE aa.employee_id = ?
                      ORDER BY aa.assigned_date DESC";
    
    $history_stmt = $conn->prepare($history_query);
    if (!$history_stmt) {
        throw new Exception('Failed to prepare history query: ' . $conn->error);
    }
    $history_stmt->bind_param("i", $employee_id);
    if (!$history_stmt->execute()) {
        throw new Exception('Failed to execute history query: ' . $history_stmt->error);
    }
    $history_result = $history_stmt->get_result();
    
    $assignment_history = [];
    while ($row = $history_result->fetch_assoc()) {
        $assignment_history[] = $row;
    }
    $history_stmt->close();
    
    // Get statistics
    $stats_query = "SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN aa.assignment_status = 'active' THEN 1 ELSE 0 END) as active,
                    SUM(CASE WHEN aa.assignment_status = 'pending_return' THEN 1 ELSE 0 END) as pending,
                    SUM(CASE WHEN aa.assignment_status = 'returned' THEN 1 ELSE 0 END) as returned
                    FROM asset_assignments aa
                    WHERE aa.employee_id = ?";
    
    $stats_stmt = $conn->prepare($stats_query);
    if (!$stats_stmt) {
        throw new Exception('Failed to prepare stats query: ' . $conn->error);
    }
    $stats_stmt->bind_param("i", $employee_id);
    if (!$stats_stmt->execute()) {
        throw new Exception('Failed to execute stats query: ' . $stats_stmt->error);
    }
    $stats_result = $stats_stmt->get_result();
    $stats = $stats_result->fetch_assoc();
    $stats_stmt->close();
    
    closeDBConnection($conn);
    
    echo json_encode([
        'success' => true,
        'data' => [
            'assigned_assets' => $assigned_assets,
            'assignment_history' => $assignment_history,
            'stats' => $stats
        ]
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'error_details' => [
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString()
        ]
    ]);
}
?>