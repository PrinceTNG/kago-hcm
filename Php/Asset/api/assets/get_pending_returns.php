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
    
    // Ensure admin response columns exist
    $check = $conn->query("SHOW COLUMNS FROM asset_assignments LIKE 'admin_response'");
    if ($check && $check->num_rows === 0) {
        @$conn->query("ALTER TABLE asset_assignments ADD COLUMN admin_response VARCHAR(20) NULL, ADD COLUMN admin_reason TEXT NULL, ADD COLUMN responded_at TIMESTAMP NULL");
    }
    
    // Get pending return requests: assignment_status = 'pending_return'
    // Join assets and employees (use id or employee_id for employees)
    $emp_col = 'id';
    $ec = @$conn->query("SHOW COLUMNS FROM employees LIKE 'id'");
    if ($ec && $ec->num_rows === 0) {
        $emp_col = 'employee_id';
    }
    
    $query = "SELECT aa.id as assignment_id, aa.asset_id, aa.employee_id, aa.assigned_date,
              aa.return_date, aa.return_condition, aa.return_comments, aa.return_attachment,
              aa.assignment_status,
              a.asset_name, a.asset_code, a.serial_number,
              e.full_name as employee_name, e.employee_code
              FROM asset_assignments aa
              INNER JOIN assets a ON aa.asset_id = a.id
              LEFT JOIN employees e ON aa.employee_id = e.{$emp_col}
              WHERE aa.assignment_status = 'pending_return'
              ORDER BY aa.return_date ASC, aa.id ASC";
    
    $result = $conn->query($query);
    if (!$result) {
        throw new Exception('Query failed: ' . $conn->error);
    }
    
    $pending = [];
    while ($row = $result->fetch_assoc()) {
        $pending[] = $row;
    }
    
    closeDBConnection($conn);
    
    echo json_encode([
        'success' => true,
        'data' => ['pending_returns' => $pending]
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
