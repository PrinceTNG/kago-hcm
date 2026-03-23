<?php
header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 0);
require_once '../config/database.php';

$database = new Database();
$conn = $database->getConnection();

if (!$conn) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Database connection failed']);
    exit;
}

$employee_id = $_GET['employee_id'] ?? null;
if (!$employee_id) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Employee ID required']);
    exit;
}

$events = [];

// 1. Fetch Attendance Records (Present, Late, etc.)
$query = "SELECT attendance_date, status, clock_in, clock_out FROM attendance WHERE employee_id = ? ORDER BY attendance_date DESC";
$stmt = $conn->prepare($query);
$stmt->execute([$employee_id]);

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $events[] = [
        'title' => ucfirst($row['status']),
        'start' => $row['attendance_date'],
        'display' => 'block',
        'className' => 'event-' . $row['status'],
        'extendedProps' => [
            'clock_in' => $row['clock_in'],
            'clock_out' => $row['clock_out'],
            'type' => 'attendance'
        ]
    ];
}

// 2. Fetch Approved Leaves
$leave_query = "SELECT start_date, end_date, leave_type FROM leave_requests WHERE employee_id = ? AND status = 'approved'";
$l_stmt = $conn->prepare($leave_query);
$l_stmt->execute([$employee_id]);

while ($row = $l_stmt->fetch(PDO::FETCH_ASSOC)) {
    $events[] = [
        'title' => 'On Leave: ' . $row['leave_type'],
        'start' => $row['start_date'],
        'end' => date('Y-m-d', strtotime($row['end_date'] . ' +1 day')),
        'className' => 'event-leave',
        'backgroundColor' => '#3b82f6',
        'extendedProps' => [
            'type' => 'leave',
            'leave_type' => $row['leave_type']
        ]
    ];
}

echo json_encode([
    'status' => 'success',
    'data' => $events
]);
