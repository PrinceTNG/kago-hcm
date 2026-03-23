<?php
session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: PUT');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../../config/database.php';
require_once '../middleware/auth.php';

// Handle OPTIONS request for CORS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

try {
    // Check employer authentication
    $user = checkEmployerAuth();
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    // Validate required fields
    if (!isset($input['id']) || empty($input['id'])) {
        throw new Exception('Asset ID is required');
    }
    
    $asset_id = intval($input['id']);
    
    $conn = getDBConnection();
    if (!$conn) {
        throw new Exception('Database connection failed');
    }
    
    // Check if asset exists
    $check_stmt = $conn->prepare("SELECT id, asset_name FROM assets WHERE id = ?");
    $check_stmt->bind_param("i", $asset_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows === 0) {
        throw new Exception('Asset not found');
    }
    
    $existing_asset = $check_result->fetch_assoc();
    $check_stmt->close();
    
    // Build update query dynamically based on provided fields
    $update_fields = [];
    $params = [];
    $types = '';
    
    if (isset($input['asset_name']) && !empty(trim($input['asset_name']))) {
        $update_fields[] = "asset_name = ?";
        $params[] = trim($input['asset_name']);
        $types .= 's';
    }
    
    if (isset($input['asset_code'])) {
        // Check if asset code is already used by another asset
        if (!empty(trim($input['asset_code']))) {
            $code_check = $conn->prepare("SELECT id FROM assets WHERE asset_code = ? AND id != ?");
            $code_check->bind_param("si", $input['asset_code'], $asset_id);
            $code_check->execute();
            if ($code_check->get_result()->num_rows > 0) {
                throw new Exception('Asset code already exists');
            }
            $code_check->close();
        }
        
        $update_fields[] = "asset_code = ?";
        $params[] = trim($input['asset_code']);
        $types .= 's';
    }
    
    if (isset($input['asset_type']) && !empty(trim($input['asset_type']))) {
        $update_fields[] = "asset_type = ?";
        $params[] = trim($input['asset_type']);
        $types .= 's';
    }
    
    if (isset($input['serial_number'])) {
        $update_fields[] = "serial_number = ?";
        $params[] = trim($input['serial_number']);
        $types .= 's';
    }
    
    if (isset($input['status'])) {
        $valid_statuses = ['available', 'assigned', 'maintenance', 'retired', 'lost'];
        if (!in_array($input['status'], $valid_statuses)) {
            throw new Exception('Invalid status');
        }
        $update_fields[] = "status = ?";
        $params[] = $input['status'];
        $types .= 's';
    }
    
    if (isset($input['condition'])) {
        $valid_conditions = ['new', 'good', 'fair', 'poor', 'damaged'];
        if (!in_array($input['condition'], $valid_conditions)) {
            throw new Exception('Invalid condition');
        }
        $update_fields[] = "`condition` = ?";
        $params[] = $input['condition'];
        $types .= 's';
    }
    
    if (isset($input['purchase_date']) && !empty($input['purchase_date'])) {
        $update_fields[] = "purchase_date = ?";
        $params[] = $input['purchase_date'];
        $types .= 's';
    }
    
    if (isset($input['purchase_price'])) {
        $update_fields[] = "purchase_price = ?";
        $params[] = !empty($input['purchase_price']) ? floatval($input['purchase_price']) : null;
        $types .= 'd';
    }
    
    if (isset($input['warranty_expiry'])) {
        $update_fields[] = "warranty_expiry = ?";
        $params[] = !empty($input['warranty_expiry']) ? $input['warranty_expiry'] : null;
        $types .= 's';
    }
    
    if (isset($input['notes'])) {
        $update_fields[] = "notes = ?";
        $params[] = trim($input['notes']);
        $types .= 's';
    }
    
    if (empty($update_fields)) {
        throw new Exception('No fields to update');
    }
    
    // Add asset_id to params
    $params[] = $asset_id;
    $types .= 'i';
    
    $query = "UPDATE assets SET " . implode(', ', $update_fields) . " WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param($types, ...$params);
    
    if (!$stmt->execute()) {
        throw new Exception('Failed to update asset');
    }
    
    $stmt->close();
    closeDBConnection($conn);
    
    echo json_encode([
        'success' => true,
        'message' => 'Asset updated successfully'
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>