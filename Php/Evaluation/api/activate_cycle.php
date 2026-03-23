<?php
require_once '../config/database.php';

header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
$cycle_id = intval($data['cycle_id'] ?? 0);

if (!$cycle_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid cycle ID']);
    exit;
}

$db = Database::getInstance();

// Update cycle status
$db->query("UPDATE review_cycles SET status = 'active' WHERE id = $cycle_id");

// Get cycle info
$cycle = $db->query("SELECT name FROM review_cycles WHERE id = $cycle_id")->fetch_assoc();

// Notify all employees with reviews in this cycle
$employees = $db->query("
    SELECT DISTINCT employee_id FROM performance_reviews WHERE cycle_id = $cycle_id
");

while ($emp = $employees->fetch_assoc()) {
    $notif_stmt = $db->prepare("INSERT INTO notifications (user_id, type, title, message) VALUES (?, 'review_cycle', 'Review Cycle Started', ?)");
    $message = "The review cycle '{$cycle['name']}' is now active. Please complete your self-assessment.";
    $notif_stmt->bind_param("is", $emp['employee_id'], $message);
    $notif_stmt->execute();
}

echo json_encode(['success' => true, 'message' => 'Cycle activated']);
?>