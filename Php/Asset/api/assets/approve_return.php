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
    $admin_reason = isset($input['admin_reason']) ? trim($input['admin_reason']) : null;
    $new_asset_status = isset($input['asset_status']) ? $input['asset_status'] : 'available';
    
    $valid_statuses = ['available', 'maintenance', 'retired', 'lost'];
    if (!in_array($new_asset_status, $valid_statuses)) {
        throw new Exception('Invalid asset status');
    }
    
    $conn = getDBConnection();
    if (!$conn) {
        throw new Exception('Database connection failed');
    }
    
    // Ensure admin response columns exist
    $check = $conn->query("SHOW COLUMNS FROM asset_assignments LIKE 'admin_response'");
    if ($check && $check->num_rows === 0) {
        @$conn->query("ALTER TABLE asset_assignments ADD COLUMN admin_response VARCHAR(20) NULL, ADD COLUMN admin_reason TEXT NULL, ADD COLUMN responded_at TIMESTAMP NULL");
    }
    
    $stmt = $conn->prepare("SELECT aa.id, aa.asset_id, aa.assignment_status
                            FROM asset_assignments aa
                            INNER JOIN assets a ON aa.asset_id = a.id
                            WHERE aa.id = ? AND aa.assignment_status = 'pending_return'
                            LIMIT 1");
    $stmt->bind_param("i", $assignment_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        $stmt->close();
        closeDBConnection($conn);
        throw new Exception('Pending return request not found');
    }
    
    $assignment = $result->fetch_assoc();
    $asset_id = $assignment['asset_id'];
    $stmt->close();
    
    $conn->begin_transaction();
    try {
        $update_assignment = $conn->prepare("UPDATE asset_assignments SET assignment_status = 'returned', admin_response = 'approved', admin_reason = ?, responded_at = NOW() WHERE id = ?");
        $update_assignment->bind_param("si", $admin_reason, $assignment_id);
        $update_assignment->execute();
        $update_assignment->close();
        
        $update_asset = $conn->prepare("UPDATE assets SET status = ? WHERE id = ?");
        $update_asset->bind_param("si", $new_asset_status, $asset_id);
        $update_asset->execute();
        $update_asset->close();
        
        $conn->commit();
        closeDBConnection($conn);
        echo json_encode(['success' => true, 'message' => 'Return approved. Asset is now available.']);
    } catch (Exception $e) {
        $conn->rollback();
        closeDBConnection($conn);
        throw $e;
    }
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
