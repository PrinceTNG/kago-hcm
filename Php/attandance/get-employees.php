<?php
// Get all employees for attendance dropdown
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
        SELECT 
            employee_id,
            employee_code,
            full_name,
            department,
            position,
            status
        FROM employees
        WHERE status = 'active'
        ORDER BY full_name ASC
    ";

    $stmt = $conn->prepare($sql);
    $stmt->execute();

    $employees = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $employees[] = $row;
    }

    echo json_encode([
        'status' => 'success',
        'data' => $employees,
        'count' => count($employees)
    ]);

} catch (Exception $e) {
    error_log("Error fetching employees: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Failed to fetch employees']);
}
?>
