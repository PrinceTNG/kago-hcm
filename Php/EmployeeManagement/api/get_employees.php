<?php
// api/get_employees.php - Get all employees with statistics

// Suppress PHP errors in JSON responses
error_reporting(0);
ini_set('display_errors', 0);

require_once '../config.php';
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$conn = getDBConnection();

// Get all employees
$result = $conn->query("SELECT 
    employee_id, employee_code, full_name, email, phone, cell_number,
    department, position, status, created_at
FROM employees ORDER BY created_at DESC");

if (!$result) {
    echo json_encode([
        'success' => false,
        'message' => 'Query failed: ' . $conn->error
    ]);
    exit;
}

$employees = [];
while ($row = $result->fetch_assoc()) {
    $employees[] = [
        'id' => $row['employee_id'],
        'employee_id' => $row['employee_id'],
        'employee_code' => $row['employee_code'],
        'full_name' => $row['full_name'],
        'email' => $row['email'],
        'phone' => $row['phone'] ?: $row['cell_number'],
        'department' => $row['department'],
        'position' => $row['position'],
        'status' => $row['status'],
        'created_at' => $row['created_at']
    ];
}

// Get statistics
$stats = [
    'total' => 0,
    'active' => 0,
    'on_leave' => 0,
    'inactive' => 0,
    'by_department' => []
];

$statsResult = $conn->query("SELECT status, COUNT(*) as count FROM employees GROUP BY status");
if ($statsResult) {
    while ($row = $statsResult->fetch_assoc()) {
        $stats[$row['status']] = (int)$row['count'];
        $stats['total'] += (int)$row['count'];
    }
}

$deptResult = $conn->query("SELECT department, COUNT(*) as count FROM employees GROUP BY department");
if ($deptResult) {
    while ($row = $deptResult->fetch_assoc()) {
        $stats['by_department'][$row['department']] = (int)$row['count'];
    }
}

$conn->close();

echo json_encode([
    'success' => true,
    'employees' => $employees,
    'stats' => $stats
]);
?>