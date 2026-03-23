<?php
session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../../config/database.php';
require_once '../middleware/auth.php';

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
    $user = checkEmployerAuth();
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($input['assignment_id']) || empty($input['assignment_id'])) {
        throw new Exception('Assignment ID is required');
    }
    
    $assignment_id = intval($input['assignment_id']);
    $admin_reason = isset($input['admin_reason']) ? trim($input['admin_reason']) : '';
    
    if ($admin_reason === '') {
        throw new Exception('Please provide a reason for declining the return.');
    }
    
    $conn = getDBConnection();
    if (!$conn) {
        throw new Exception('Database connection failed');
    }
    
    $check = $conn->query("SHOW COLUMNS FROM asset_assignments LIKE 'admin_response'");
    if ($check && $check->num_rows === 0) {
        @$conn->query("ALTER TABLE asset_assignments ADD COLUMN admin_response VARCHAR(20) NULL, ADD COLUMN admin_reason TEXT NULL, ADD COLUMN responded_at TIMESTAMP NULL");
    }
    
    $stmt = $conn->prepare("SELECT id, asset_id, assignment_status FROM asset_assignments WHERE id = ? AND assignment_status = 'pending_return' LIMIT 1");
    $stmt->bind_param("i", $assignment_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        $stmt->close();
        closeDBConnection($conn);
        throw new Exception('Pending return request not found');
    }
    $stmt->close();
    
    $update = $conn->prepare("UPDATE asset_assignments SET assignment_status = 'active', admin_response = 'declined', admin_reason = ?, responded_at = NOW(), return_date = NULL, return_condition = NULL, return_comments = NULL, return_attachment = NULL WHERE id = ?");
    $update->bind_param("si", $admin_reason, $assignment_id);
    $update->execute();
    $update->close();
    
    closeDBConnection($conn);
    echo json_encode(['success' => true, 'message' => 'Return request declined. Employee keeps the asset.']);
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
