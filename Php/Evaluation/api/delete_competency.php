<?php
require_once '../config/database.php';

header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
$competency_id = isset($data['competency_id']) ? (int)$data['competency_id'] : 0;

if ($competency_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid competency ID']);
    exit;
}

$db = Database::getInstance();

// Remove employee assignments first (otherwise FK may block delete)
$db->query("DELETE FROM employee_competencies WHERE competency_id = $competency_id");
$db->query("DELETE FROM competencies WHERE id = $competency_id");
$affected = $db->getConnection()->affected_rows;

if ($affected > 0) {
    echo json_encode(['success' => true, 'message' => 'Competency deleted']);
} else {
    echo json_encode(['success' => false, 'message' => 'Competency not found or could not be deleted']);
}
