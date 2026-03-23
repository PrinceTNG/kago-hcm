<?php
require_once '../config/database.php';
require_once '../config/use_employees_data.php';

header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);

if (!$data) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$db = Database::getInstance();

// approved_by: use employee_id when using HumanCapital employees table
if (useEmployeesTable($db)) {
    $empRes = $db->query("SELECT employee_id FROM employees WHERE status = 'active' ORDER BY employee_id ASC LIMIT 1");
    $userId = ($empRes && $empRes->num_rows > 0) ? (int)$empRes->fetch_assoc()['employee_id'] : 1;
} else {
    $userResult = $db->query("SELECT id FROM users LIMIT 1");
    $user = $userResult ? $userResult->fetch_assoc() : null;
    $userId = $user['id'] ?? 1;
}

try {
    $goal_id = intval($data['goal_id'] ?? 0);
    $action = $data['action'] ?? '';
    $reason = trim(sanitize($data['reason'] ?? ''));
    if ($action === 'reject' && $reason === '') {
        $reason = 'Please revise your goal.';
    }

    if (!in_array($action, ['approve', 'reject'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        exit;
    }
    if ($goal_id < 1) {
        echo json_encode(['success' => false, 'message' => 'Invalid goal ID']);
        exit;
    }

    // Fetch goal by id only (no JOIN) so we always find it regardless of user_id matching employees/users
    $goalStmt = $db->prepare("SELECT * FROM employee_goals WHERE id = ?");
    $goalStmt->bind_param("i", $goal_id);
    $goalStmt->execute();
    $goalRes = $goalStmt->get_result();
    $goal = ($goalRes && $goalRes->num_rows > 0) ? $goalRes->fetch_assoc() : null;
    $goalStmt->close();

    if (!$goal) {
        echo json_encode(['success' => false, 'message' => 'Goal not found']);
        exit;
    }

    // When using employees table, drop FKs that could block UPDATE or notification insert
    if (useEmployeesTable($db)) {
        $tables = ['employee_goals', 'notifications'];
        foreach ($tables as $table) {
            $fks = @$db->query("SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '" . $db->escape($table) . "' AND REFERENCED_TABLE_NAME = 'users'");
            if ($fks && $fks->num_rows > 0) {
                while ($row = $fks->fetch_assoc()) {
                    $name = $row['CONSTRAINT_NAME'];
                    $safeName = '`' . str_replace('`', '``', $name) . '`';
                    @$db->query("ALTER TABLE `" . str_replace('`', '``', $table) . "` DROP FOREIGN KEY $safeName");
                }
            }
        }
    }

    if ($action === 'approve') {
        $stmt = $db->prepare("UPDATE employee_goals SET status = 'approved', approved_by = ?, approved_at = NOW() WHERE id = ?");
        $stmt->bind_param("ii", $userId, $goal_id);
        if (!$stmt->execute()) {
            echo json_encode(['success' => false, 'message' => 'Update failed: ' . ($db->error() ?: 'unknown error')]);
            exit;
        }

        $message = "Your goal '{$goal['title']}' has been approved.";
        @$db->query("INSERT INTO notifications (user_id, type, title, message) VALUES (" . (int)$goal['user_id'] . ", 'goal_approved', 'Goal Approved', " . "'" . $db->escape($message) . "')");

        echo json_encode(['success' => true, 'message' => 'Goal approved successfully']);
    } else {
        $stmt = $db->prepare("UPDATE employee_goals SET status = 'draft' WHERE id = ?");
        $stmt->bind_param("i", $goal_id);
        if (!$stmt->execute()) {
            echo json_encode(['success' => false, 'message' => 'Update failed: ' . ($db->error() ?: 'unknown error')]);
            exit;
        }

        $message = "Your goal '{$goal['title']}' needs revision. Reason: " . $reason;
        @$db->query("INSERT INTO notifications (user_id, type, title, message) VALUES (" . (int)$goal['user_id'] . ", 'goal_rejected', 'Goal Needs Revision', " . "'" . $db->escape($message) . "')");

        echo json_encode(['success' => true, 'message' => 'Goal returned for revision']);
    }

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>