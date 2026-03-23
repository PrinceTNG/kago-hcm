<?php
// Get all departments for attendance filter
header('Content-Type: application/json');

session_start();

require_once __DIR__ . '/../config/database.php';

$database = new Database();
$conn = $database->getConnection();

if (!$conn) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Database connection failed']);
    exit;
}

try {
    $sql = "
        SELECT DISTINCT department
        FROM employees
        WHERE status = 'active' AND department IS NOT NULL
        ORDER BY department ASC
    ";

    $stmt = $conn->prepare($sql);
    $stmt->execute();

    $departments = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        if ($row['department']) {
            $departments[] = $row['department'];
        }
    }

    echo json_encode([
        'status' => 'success',
        'data' => $departments,
        'count' => count($departments)
    ]);

} catch (Exception $e) {
    error_log("Error fetching departments: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Failed to fetch departments']);
}
?>
