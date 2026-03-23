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
    // Check authentication
    $user = checkAuth();
    
    // Handle multipart form data (for file upload)
    $asset_id = isset($_POST['asset_id']) ? intval($_POST['asset_id']) : null;
    $return_date = isset($_POST['return_date']) ? $_POST['return_date'] : null;
    $return_condition = isset($_POST['condition']) ? $_POST['condition'] : null;
    $return_comments = isset($_POST['comments']) ? trim($_POST['comments']) : null;
    
    // Validate required fields
    if (!$asset_id) {
        throw new Exception('Asset ID is required');
    }
    
    if (!$return_date) {
        throw new Exception('Return date is required');
    }
    
    if (!$return_condition) {
        throw new Exception('Asset condition is required');
    }
    
    // Validate condition
    $valid_conditions = ['new', 'good', 'fair', 'poor', 'damaged'];
    if (!in_array($return_condition, $valid_conditions)) {
        throw new Exception('Invalid condition');
    }
    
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
    
    // Resolve employee_id (handle both numeric IDs and employee_code strings like "EMP001")
    $employee_id = null;
    if (is_numeric($user['user_id'])) {
        $employee_id = intval($user['user_id']);
    } else {
        // Look up by employee_code
        $lookup = $conn->prepare("SELECT {$pk_col} FROM employees WHERE employee_code = ? LIMIT 1");
        if ($lookup) {
            $lookup->bind_param("s", $user['user_id']);
            $lookup->execute();
            $lr = $lookup->get_result();
            if ($lr && $lr->num_rows > 0) {
                $employee_id = intval($lr->fetch_assoc()[$pk_col]);
            }
            $lookup->close();
        }
    }
    
    // If employee not found in database, provide helpful error
    if (!$employee_id) {
        throw new Exception('Employee not found. Please ensure employee "' . $user['user_id'] . '" exists in the database. Run add_test_employee.sql to create test employee.');
    }
    
    // Get assignment details
    $stmt = $conn->prepare("SELECT aa.id, aa.asset_id, aa.employee_id, aa.assignment_status, a.asset_name, a.asset_code 
                            FROM asset_assignments aa
                            INNER JOIN assets a ON aa.asset_id = a.id
                            WHERE aa.asset_id = ? AND aa.employee_id = ? AND aa.assignment_status = 'active'
                            LIMIT 1");
    $stmt->bind_param("ii", $asset_id, $employee_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        throw new Exception('Active asset assignment not found');
    }
    
    $assignment = $result->fetch_assoc();
    $assignment_id = $assignment['id'];
    $stmt->close();
    
    // Handle file upload if present
    $file_path = null;
    if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'application/pdf'];
        $file_type = $_FILES['attachment']['type'];
        $file_size = $_FILES['attachment']['size'];
        $max_size = 5 * 1024 * 1024; // 5MB
        
        if (!in_array($file_type, $allowed_types)) {
            throw new Exception('Invalid file type. Only JPG, PNG, and PDF are allowed.');
        }
        
        if ($file_size > $max_size) {
            throw new Exception('File size exceeds 5MB limit.');
        }
        
        // Create uploads directory if it doesn't exist
        $upload_dir = '../../uploads/asset_returns/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        // Generate unique filename
        $file_extension = pathinfo($_FILES['attachment']['name'], PATHINFO_EXTENSION);
        $file_name = 'return_' . $assignment_id . '_' . time() . '.' . $file_extension;
        $file_path = $upload_dir . $file_name;
        
        if (!move_uploaded_file($_FILES['attachment']['tmp_name'], $file_path)) {
            throw new Exception('Failed to upload file');
        }
        
        // Store relative path
        $file_path = 'uploads/asset_returns/' . $file_name;
    }
    
    // Start transaction
    $conn->begin_transaction();
    
    try {
        // Update assignment with return information
        $update_stmt = $conn->prepare("UPDATE asset_assignments 
                                       SET return_date = ?, 
                                           return_condition = ?, 
                                           return_comments = ?,
                                           return_attachment = ?,
                                           assignment_status = 'pending_return'
                                       WHERE id = ?");
        $update_stmt->bind_param("ssssi", $return_date, $return_condition, $return_comments, $file_path, $assignment_id);
        $update_stmt->execute();
        $update_stmt->close();
        
        // Commit transaction
        $conn->commit();
        
        closeDBConnection($conn);
        
        echo json_encode([
            'success' => true,
            'message' => 'Asset return request submitted successfully'
        ]);
        
    } catch (Exception $e) {
        $conn->rollback();
        // Delete uploaded file if transaction fails
        if ($file_path && file_exists('../../' . $file_path)) {
            unlink('../../' . $file_path);
        }
        throw $e;
    }
    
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