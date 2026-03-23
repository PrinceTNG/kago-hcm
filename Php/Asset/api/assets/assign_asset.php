<?php
session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../../config/database.php';
require_once '../middleware/auth.php';

// Handle OPTIONS request for CORS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

try {
    // Check employer authentication
    $user = checkEmployerAuth();
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    // Validate required fields
    if (!isset($input['asset_id']) || empty($input['asset_id'])) {
        throw new Exception('Asset ID is required');
    }
    
    if (!isset($input['employee_id']) || empty($input['employee_id'])) {
        throw new Exception('Employee ID is required');
    }
    
    if (!isset($input['assigned_date']) || empty($input['assigned_date'])) {
        throw new Exception('Assignment date is required');
    }
    
    $asset_id = intval($input['asset_id']);
    $employee_id = intval($input['employee_id']);
    $assigned_date = $input['assigned_date'];
    
    $conn = getDBConnection();
    if (!$conn) {
        throw new Exception('Database connection failed');
    }
    
    // Check if asset exists
    $asset_check = $conn->prepare("SELECT id, asset_name, asset_code, status FROM assets WHERE id = ?");
    $asset_check->bind_param("i", $asset_id);
    $asset_check->execute();
    $asset_result = $asset_check->get_result();
    
    if ($asset_result->num_rows === 0) {
        throw new Exception('Asset not found');
    }
    
    $asset = $asset_result->fetch_assoc();
    $asset_check->close();
    
    // Check if asset is available
    if ($asset['status'] !== 'available') {
        throw new Exception('Asset is not available for assignment');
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
    
    // Check if employee exists
    $emp_check = $conn->prepare("SELECT * FROM employees WHERE {$pk_col} = ? LIMIT 1");
    if (!$emp_check) {
        throw new Exception('Failed to prepare employee check query: ' . $conn->error);
    }
    $emp_check->bind_param("i", $employee_id);
    if (!$emp_check->execute()) {
        throw new Exception('Failed to execute employee check: ' . $emp_check->error);
    }
    $emp_result = $emp_check->get_result();
    
    if ($emp_result->num_rows === 0) {
        throw new Exception('Employee with ID ' . $employee_id . ' not found in database');
    }
    
    $employee = $emp_result->fetch_assoc();
    $emp_check->close();
    
    // Check if asset is already assigned to this employee
    $existing_check = $conn->prepare("SELECT id FROM asset_assignments WHERE asset_id = ? AND employee_id = ? AND assignment_status = 'active'");
    $existing_check->bind_param("ii", $asset_id, $employee_id);
    $existing_check->execute();
    
    if ($existing_check->get_result()->num_rows > 0) {
        throw new Exception('Asset is already assigned to this employee');
    }
    $existing_check->close();
    
    // Start transaction
    $conn->begin_transaction();
    
    try {
        // Create assignment
        $stmt = $conn->prepare("INSERT INTO asset_assignments (asset_id, employee_id, assigned_date, assignment_status, assigned_by) VALUES (?, ?, ?, 'active', ?)");
        $stmt->bind_param("iisi", $asset_id, $employee_id, $assigned_date, $user['user_id']);
        $stmt->execute();
        $assignment_id = $conn->insert_id;
        $stmt->close();
        
        // Update asset status to assigned
        $update_stmt = $conn->prepare("UPDATE assets SET status = 'assigned' WHERE id = ?");
        $update_stmt->bind_param("i", $asset_id);
        $update_stmt->execute();
        $update_stmt->close();
        
        // Commit transaction
        $conn->commit();
        
        closeDBConnection($conn);
        
        echo json_encode([
            'success' => true,
            'message' => 'Asset assigned successfully',
            'data' => [
                'assignment_id' => $assignment_id
            ]
        ]);
        
    } catch (Exception $e) {
        $conn->rollback();
        throw $e;
    }
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'error_details' => [
            'file' => $e->getFile(),
            'line' => $e->getLine()
        ]
    ]);
}
?>