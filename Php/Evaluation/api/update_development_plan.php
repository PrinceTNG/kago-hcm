<?php
require_once '../config/database.php';
require_once '../config/use_employees_data.php';

header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
$plan_id = intval($data['plan_id'] ?? 0);
$progress = floatval($data['progress'] ?? 0);
$user_id_param = isset($data['user_id']) ? (int)$data['user_id'] : 0;

if (!$plan_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid plan ID']);
    exit;
}

$db = Database::getInstance();

// Use user_id from request (employee_id when using employees), else fallback to first user
if ($user_id_param > 0) {
    $userId = $user_id_param;
} elseif (useEmployeesTable($db)) {
    $empRes = $db->query("SELECT employee_id FROM employees WHERE status = 'active' ORDER BY employee_id ASC LIMIT 1");
    $userId = ($empRes && $empRes->num_rows > 0) ? (int)$empRes->fetch_assoc()['employee_id'] : 1;
} else {
    $userResult = $db->query("SELECT id FROM users LIMIT 1");
    $userId = ($userResult && $userResult->num_rows > 0) ? (int)$userResult->fetch_assoc()['id'] : 1;
}

// Verify ownership
$check = $db->query("SELECT id FROM development_plans WHERE id = $plan_id AND user_id = $userId");
if (!$check || $check->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Plan not found']);
    exit;
}

// Determine status
$status = 'in_progress';
if ($progress >= 100) {
    $status = 'completed';
} elseif ($progress == 0) {
    $status = 'planned';
}

$stmt = $db->prepare("UPDATE development_plans SET progress_percentage = ?, status = ? WHERE id = ?");
$stmt->bind_param("dsi", $progress, $status, $plan_id);
$stmt->execute();

echo json_encode(['success' => true, 'message' => 'Progress updated']);
?>