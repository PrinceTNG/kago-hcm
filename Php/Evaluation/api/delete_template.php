<?php
require_once '../config/database.php';

header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
$template_id = intval($data['template_id'] ?? 0);

if (!$template_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid template ID']);
    exit;
}

$db = Database::getInstance();

// Check if template is in use
$usage = $db->query("SELECT COUNT(*) as count FROM performance_reviews WHERE template_id = $template_id")->fetch_assoc();

if ($usage['count'] > 0) {
    echo json_encode(['success' => false, 'message' => 'Cannot delete template that is in use']);
    exit;
}

// Delete template (cascade will handle categories and metrics)
$db->query("DELETE FROM kpi_templates WHERE id = $template_id");

echo json_encode(['success' => true, 'message' => 'Template deleted']);
?>