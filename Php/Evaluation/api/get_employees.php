<?php
require_once '../config/database.php';
require_once '../config/use_employees_data.php';

header('Content-Type: application/json');

$db = Database::getInstance();

if (useEmployeesTable($db)) {
    $result = $db->query("SELECT employee_id AS id, full_name, email, position FROM employees WHERE status = 'active' ORDER BY full_name");
    $employees = [];
    while ($row = $result->fetch_assoc()) {
        $first = trim((string)(preg_match('/\s/', $row['full_name']) ? substr($row['full_name'], 0, strpos($row['full_name'], ' ')) : $row['full_name']));
        $last = trim((string)(preg_match('/\s/', $row['full_name']) ? substr($row['full_name'], strrpos($row['full_name'], ' ') + 1) : ''));
        if ($last === '' && $first !== '') $last = $first;
        $employees[] = ['id' => (int)$row['id'], 'first_name' => $first, 'last_name' => $last, 'email' => $row['email'] ?? '', 'position' => $row['position'] ?? ''];
    }
} else {
    $result = $db->query("SELECT id, first_name, last_name, email, position FROM users WHERE status = 'active' ORDER BY first_name, last_name");
    $employees = [];
    while ($row = $result->fetch_assoc()) {
        $employees[] = $row;
    }
}

echo json_encode($employees);
?>