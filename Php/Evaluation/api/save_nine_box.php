<?php
require_once '../config/database.php';
require_once '../config/use_employees_data.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../admin/nine_box.php');
    exit;
}

$db = Database::getInstance();
if (useEmployeesTable($db)) {
    $empRes = $db->query("SELECT employee_id FROM employees WHERE status = 'active' ORDER BY employee_id ASC LIMIT 1");
    $userId = ($empRes && $empRes->num_rows > 0) ? (int)$empRes->fetch_assoc()['employee_id'] : 1;
} else {
    $userResult = $db->query("SELECT id FROM users LIMIT 1");
    $user = $userResult ? $userResult->fetch_assoc() : null;
    $userId = $user['id'] ?? 1;
}

$user_id = intval($_POST['user_id']);
$performance_rating = sanitize($_POST['performance_rating'] ?? '');
$potential_rating = sanitize($_POST['potential_rating'] ?? '');
$notes = sanitize($_POST['notes'] ?? '');

if ($user_id < 1 || !in_array($performance_rating, ['low', 'medium', 'high'], true) || !in_array($potential_rating, ['low', 'medium', 'high'], true)) {
    header('Location: ../admin/nine_box.php?error=invalid');
    exit;
}

// Calculate box position (1-9)
$positions = [
    'high_high' => 9, 'high_medium' => 6, 'high_low' => 3,
    'medium_high' => 8, 'medium_medium' => 5, 'medium_low' => 2,
    'low_high' => 7, 'low_medium' => 4, 'low_low' => 1
];
$box_position = $positions[$potential_rating . '_' . $performance_rating] ?? 5;

// Get active cycle (safe when no cycle exists)
$cycleResult = $db->query("SELECT id FROM review_cycles WHERE status = 'active' ORDER BY start_date DESC LIMIT 1");
$cycle = ($cycleResult && $cycleResult->num_rows > 0) ? $cycleResult->fetch_assoc() : null;
$cycle_id = $cycle ? (int)$cycle['id'] : 0;

// When using employees table, user_id stores employee_id — drop FK to users(id) so insert succeeds (run once)
if (useEmployeesTable($db)) {
    $fk = $db->query("SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'nine_box_placements' AND REFERENCED_TABLE_NAME = 'users' LIMIT 1");
    if ($fk && $fk->num_rows > 0) {
        $name = $fk->fetch_assoc()['CONSTRAINT_NAME'];
        $safeName = '`' . str_replace('`', '``', $name) . '`';
        @$db->query("ALTER TABLE nine_box_placements DROP FOREIGN KEY $safeName");
    }
}

$stmt = $db->prepare("INSERT INTO nine_box_placements (user_id, cycle_id, performance_rating, potential_rating, box_position, notes, assessed_by, assessed_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
$stmt->bind_param("iissisi", $user_id, $cycle_id, $performance_rating, $potential_rating, $box_position, $notes, $userId);

if (!$stmt->execute()) {
    header('Location: ../admin/nine_box.php?error=save');
    exit;
}

header('Location: ../admin/nine_box.php?success=1');
?>