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
    if (!isset($input['asset_name']) || empty(trim($input['asset_name']))) {
        throw new Exception('Asset name is required');
    }
    
    if (!isset($input['asset_type']) || empty(trim($input['asset_type']))) {
        throw new Exception('Asset type is required');
    }
    
    if (!isset($input['purchase_date']) || empty(trim($input['purchase_date']))) {
        throw new Exception('Purchase date is required');
    }
    
    $asset_name = trim($input['asset_name']);
    $asset_code = isset($input['asset_code']) ? trim($input['asset_code']) : null;
    $asset_type = trim($input['asset_type']);
    $serial_number = isset($input['serial_number']) ? trim($input['serial_number']) : null;
    $status = isset($input['status']) ? $input['status'] : 'available';
    $condition = isset($input['condition']) ? $input['condition'] : 'good';
    $purchase_date = $input['purchase_date'];
    $purchase_price = isset($input['purchase_price']) && !empty($input['purchase_price']) ? floatval($input['purchase_price']) : null;
    $warranty_expiry = isset($input['warranty_expiry']) && !empty($input['warranty_expiry']) ? $input['warranty_expiry'] : null;
    $notes = isset($input['notes']) ? trim($input['notes']) : null;
    
    // Validate status
    $valid_statuses = ['available', 'assigned', 'maintenance', 'retired', 'lost'];
    if (!in_array($status, $valid_statuses)) {
        throw new Exception('Invalid status');
    }
    
    // Validate condition
    $valid_conditions = ['new', 'good', 'fair', 'poor', 'damaged'];
    if (!in_array($condition, $valid_conditions)) {
        throw new Exception('Invalid condition');
    }
    
    $conn = getDBConnection();
    if (!$conn) {
        throw new Exception('Database connection failed');
    }
    
    // Check if asset code already exists (if provided)
    if ($asset_code) {
        $check_stmt = $conn->prepare("SELECT id FROM assets WHERE asset_code = ?");
        $check_stmt->bind_param("s", $asset_code);
        $check_stmt->execute();
        if ($check_stmt->get_result()->num_rows > 0) {
            throw new Exception('Asset code already exists');
        }
        $check_stmt->close();
    } else {
        // Generate asset code if not provided
        $asset_code = strtoupper(substr($asset_type, 0, 3)) . '-' . str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
    }
    
    // Insert asset (created_by = admin_id)
    $stmt = $conn->prepare("INSERT INTO assets (asset_name, asset_code, asset_type, serial_number, status, `condition`, purchase_date, purchase_price, warranty_expiry, notes, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssssdssi", $asset_name, $asset_code, $asset_type, $serial_number, $status, $condition, $purchase_date, $purchase_price, $warranty_expiry, $notes, $user['user_id']);
    
    if (!$stmt->execute()) {
        throw new Exception('Failed to create asset');
    }
    
    $asset_id = $conn->insert_id;
    
    $stmt->close();
    closeDBConnection($conn);
    
    echo json_encode([
        'success' => true,
        'message' => 'Asset created successfully',
        'data' => [
            'asset_id' => $asset_id,
            'asset_code' => $asset_code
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