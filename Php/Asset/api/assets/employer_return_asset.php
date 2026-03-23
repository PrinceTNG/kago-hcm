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
    $asset_id = isset($input['asset_id']) ? intval($input['asset_id']) : null;

    if (!$asset_id) {
        throw new Exception('Asset ID is required');
    }

    $conn = getDBConnection();
    if (!$conn) {
        throw new Exception('Database connection failed');
    }

    $stmt = $conn->prepare("SELECT id FROM asset_assignments WHERE asset_id = ? AND assignment_status = 'active' LIMIT 1");
    $stmt->bind_param("i", $asset_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 0) {
        $stmt->close();
        closeDBConnection($conn);
        throw new Exception('No active assignment found for this asset');
    }
    $row = $result->fetch_assoc();
    $assignment_id = $row['id'];
    $stmt->close();

    $conn->begin_transaction();
    try {
        $up1 = $conn->prepare("UPDATE asset_assignments SET assignment_status = 'returned' WHERE id = ?");
        $up1->bind_param("i", $assignment_id);
        $up1->execute();
        $up1->close();

        $new_status = 'available';
        $up2 = $conn->prepare("UPDATE assets SET status = ? WHERE id = ?");
        $up2->bind_param("si", $new_status, $asset_id);
        $up2->execute();
        $up2->close();

        $conn->commit();
        closeDBConnection($conn);
        echo json_encode(['success' => true, 'message' => 'Asset returned successfully']);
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
