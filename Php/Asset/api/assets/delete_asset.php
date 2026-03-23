<?php
session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../../config/database.php';
require_once '../middleware/auth.php';

// Handle OPTIONS request for CORS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

try {
    // Check employer authentication
    $user = checkEmployerAuth();
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($input['id']) || empty($input['id'])) {
        throw new Exception('Asset ID is required');
    }
    
    $asset_id = intval($input['id']);
    
    $conn = getDBConnection();
    if (!$conn) {
        throw new Exception('Database connection failed');
    }
    
    // Get asset details before deletion
    $check_stmt = $conn->prepare("SELECT asset_name, asset_code FROM assets WHERE id = ?");
    $check_stmt->bind_param("i", $asset_id);
    $check_stmt->execute();
    $result = $check_stmt->get_result();
    
    if ($result->num_rows === 0) {
        throw new Exception('Asset not found');
    }
    
    $asset = $result->fetch_assoc();
    $check_stmt->close();
    
    // Check if asset is currently assigned
    $assignment_check = $conn->prepare("SELECT id FROM asset_assignments WHERE asset_id = ? AND assignment_status = 'active'");
    $assignment_check->bind_param("i", $asset_id);
    $assignment_check->execute();
    
    if ($assignment_check->get_result()->num_rows > 0) {
        throw new Exception('Cannot delete asset that is currently assigned. Please return the asset first.');
    }
    $assignment_check->close();
    
    // Delete asset
    $stmt = $conn->prepare("DELETE FROM assets WHERE id = ?");
    $stmt->bind_param("i", $asset_id);
    
    if (!$stmt->execute()) {
        throw new Exception('Failed to delete asset');
    }
    
    $stmt->close();
    closeDBConnection($conn);
    
    echo json_encode([
        'success' => true,
        'message' => 'Asset deleted successfully'
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>