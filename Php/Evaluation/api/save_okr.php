<?php
require_once '../config/database.php';
require_once '../config/use_employees_data.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$db = Database::getInstance();

// Resolve current user (employee_id when using employees table)
if (useEmployeesTable($db)) {
    $e = getCurrentEmployee($db);
    $userId = $e ? (int)$e['id'] : 0;
} else {
    $userResult = $db->query("SELECT id FROM users LIMIT 1");
    $userId = ($userResult && $userResult->num_rows > 0) ? (int)$userResult->fetch_assoc()['id'] : 1;
}
if ($userId <= 0) $userId = 1;

// Accept JSON or form
$data = [];
if (strpos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false) {
    $data = json_decode(file_get_contents('php://input'), true) ?: [];
} else {
    $data = [
        'objective' => $_POST['objective'] ?? '',
        'description' => $_POST['description'] ?? '',
        'quarter' => $_POST['quarter'] ?? '',
        'year' => isset($_POST['year']) ? (int)$_POST['year'] : (int)date('Y'),
        'level' => $_POST['level'] ?? 'individual',
        'key_results' => []
    ];
    if (!empty($_POST['kr_title'])) {
        $data['key_results'][] = [
            'title' => $_POST['kr_title'],
            'target_value' => isset($_POST['kr_target']) ? (float)$_POST['kr_target'] : 0,
            'unit' => $_POST['kr_unit'] ?? ''
        ];
    }
}

$objective = trim(sanitize($data['objective'] ?? ''));
if ($objective === '') {
    echo json_encode(['success' => false, 'message' => 'Objective is required']);
    exit;
}

$description = trim(sanitize($data['description'] ?? ''));
$quarter = trim(sanitize($data['quarter'] ?? ''));
$year = (int)($data['year'] ?? date('Y'));
$level = in_array($data['level'] ?? '', ['company', 'department', 'team', 'individual'], true) ? $data['level'] : 'individual';
$keyResults = is_array($data['key_results'] ?? null) ? $data['key_results'] : [];

$db->query("INSERT INTO okrs (user_id, team_id, department_id, parent_okr_id, level, objective, description, quarter, year, status, progress_percentage) VALUES ($userId, NULL, NULL, NULL, '" . $db->escape($level) . "', '" . $db->escape($objective) . "', '" . $db->escape($description) . "', '" . $db->escape($quarter) . "', $year, 'draft', 0)");
$okrId = $db->lastInsertId();
if (!$okrId) {
    echo json_encode(['success' => false, 'message' => 'Failed to create OKR: ' . ($db->error() ?: 'database error')]);
    exit;
}

foreach ($keyResults as $kr) {
    $title = trim(sanitize($kr['title'] ?? ''));
    if ($title === '') continue;
    $target = (float)($kr['target_value'] ?? 0);
    $unit = trim(sanitize($kr['unit'] ?? ''));
    $metric = in_array($kr['metric_type'] ?? '', ['number', 'percentage', 'currency', 'boolean'], true) ? $kr['metric_type'] : 'percentage';
    $db->query("INSERT INTO key_results (okr_id, title, description, metric_type, start_value, current_value, target_value, unit, weight, status) VALUES ($okrId, '" . $db->escape($title) . "', '', '" . $db->escape($metric) . "', 0, 0, $target, '" . $db->escape($unit) . "', 0, 'on_track')");
}

echo json_encode(['success' => true, 'id' => (int)$okrId, 'message' => 'OKR created successfully']);
