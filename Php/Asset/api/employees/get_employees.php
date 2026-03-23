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
    $user = checkEmployerAuth();
    
    $conn = getDBConnection();
    if (!$conn) {
        throw new Exception('Database connection failed');
    }
    
    // Detect which PK the employees table uses: `id` or `employee_id`
    // The EmployeeManagement module creates it with `id`, other modules use `employee_id`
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
    
    // Detect status column: could be `status` or `employment_status`
    $status_col = 'status';
    $status_check = $conn->query("SHOW COLUMNS FROM employees LIKE 'employment_status'");
    if ($status_check && $status_check->num_rows > 0) {
        // Has employment_status column — check if also has status
        $status_check2 = $conn->query("SHOW COLUMNS FROM employees LIKE 'status'");
        if (!$status_check2 || $status_check2->num_rows === 0) {
            $status_col = 'employment_status';
        }
    }
    
    $query = "SELECT {$pk_col} as id, full_name, email, 
              COALESCE(employee_code, '') as employee_code,
              COALESCE(phone, '') as phone, 
              COALESCE(department, '') as department, 
              COALESCE(position, '') as position,
              COALESCE({$status_col}, 'active') as status
              FROM employees 
              ORDER BY full_name ASC";
    
    $result = $conn->query($query);
    if (!$result) {
        throw new Exception('Query failed: ' . $conn->error);
    }
    
    $employees = [];
    while ($row = $result->fetch_assoc()) {
        $employees[] = $row;
    }
    
    closeDBConnection($conn);
    
    echo json_encode([
        'success' => true,
        'data' => [
            'employees' => $employees
        ]
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
