<?php
require_once '../config/database.php';
require_once '../config/use_employees_data.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$db = Database::getInstance();

// Use user_id from request (employee_id when using employees), else resolve
$user_id_param = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;
if ($user_id_param > 0) {
    $userId = $user_id_param;
} elseif (useEmployeesTable($db)) {
    $empRes = $db->query("SELECT employee_id FROM employees WHERE status = 'active' ORDER BY employee_id ASC LIMIT 1");
    $userId = ($empRes && $empRes->num_rows > 0) ? (int)$empRes->fetch_assoc()['employee_id'] : 1;
} else {
    $userResult = $db->query("SELECT id FROM users LIMIT 1");
    $userId = ($userResult && $userResult->num_rows > 0) ? (int)$userResult->fetch_assoc()['id'] : 1;
}

try {
    $goal_id = intval($_POST['goal_id'] ?? 0);
    $progress = floatval($_POST['progress'] ?? 0);
    $current_value = floatval($_POST['current_value'] ?? 0);
    $note = sanitize($_POST['note'] ?? '');

    // Verify goal belongs to user
    $check = $db->query("SELECT id, status FROM employee_goals WHERE id = $goal_id AND user_id = $userId");
    if (!$check || $check->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Goal not found']);
        exit;
    }

    $goal = $check->fetch_assoc();
    
    // Determine new status
    $new_status = $goal['status'];
    if ($progress >= 100) {
        $new_status = 'completed';
    } elseif ($progress > 0 && $goal['status'] === 'approved') {
        $new_status = 'in_progress';
    }

    // Update goal
    $stmt = $db->prepare("UPDATE employee_goals SET progress_percentage = ?, current_value = ?, status = ?, updated_at = NOW() WHERE id = ?");
    $stmt->bind_param("ddsi", $progress, $current_value, $new_status, $goal_id);
    $stmt->execute();

    // Add progress update log
    if (!empty($note) || $progress > 0) {
        $log_stmt = $db->prepare("INSERT INTO goal_updates (goal_id, user_id, update_type, content, progress_value) VALUES (?, ?, 'progress', ?, ?)");
        $log_stmt->bind_param("iisd", $goal_id, $userId, $note, $progress);
        $log_stmt->execute();
    }

    echo json_encode(['success' => true, 'message' => 'Progress updated successfully']);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>