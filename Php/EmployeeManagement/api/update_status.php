<?php
// api/update_status.php - Update employee status

require_once '../config.php';
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['employee_id']) || !isset($input['status'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Missing parameters'
    ]);
    exit;
}

$conn = getDBConnection();

$stmt = $conn->prepare("UPDATE employees SET status = ?, updated_at = CURRENT_TIMESTAMP WHERE employee_id = ?");
$stmt->bind_param("si", $input['status'], $input['employee_id']);

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode([
        'success' => false,
        'message' => $stmt->error
    ]);
}

$stmt->close();
$conn->close();
?>