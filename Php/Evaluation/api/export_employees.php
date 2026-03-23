<?php
require_once '../config/database.php';
require_once '../config/use_employees_data.php';

$db = Database::getInstance();

// Use same employees table as employer (manage-employees); do not use users.
if (useEmployeesTable($db)) {
    $result = $db->query("
        SELECT e.employee_id, e.employee_code, e.full_name, e.email, e.phone, e.position, e.status, e.start_date as hire_date,
               d.name as department,
               m.full_name as manager
        FROM employees e
        LEFT JOIN kpi_departments d ON (d.name = e.department OR d.code = e.department)
        LEFT JOIN employees m ON m.employee_id = e.reporting_manager
        ORDER BY e.full_name
    ");
    $output = fopen('php://output', 'w');
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="employees_' . date('Y-m-d') . '.csv"');
    fputcsv($output, ['Employee ID', 'Employee Code', 'Full Name', 'Email', 'Phone', 'Position', 'Department', 'Manager', 'Status', 'Start Date']);
    while ($row = $result->fetch_assoc()) {
        fputcsv($output, [
            $row['employee_id'],
            $row['employee_code'] ?? '',
            $row['full_name'],
            $row['email'],
            $row['phone'] ?? '',
            $row['position'],
            $row['department'] ?? '',
            $row['manager'] ?? '',
            $row['status'] ?? 'active',
            $row['hire_date'] ?? ''
        ]);
    }
} else {
    $result = $db->query("
        SELECT u.employee_id, u.first_name, u.last_name, u.email, u.phone, u.position, u.role, u.status, u.hire_date,
               d.name as department,
               CONCAT(m.first_name, ' ', m.last_name) as manager
        FROM users u
        LEFT JOIN kpi_departments d ON u.department_id = d.id
        LEFT JOIN users m ON u.manager_id = m.id
        ORDER BY u.first_name, u.last_name
    ");
    $output = fopen('php://output', 'w');
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="employees_' . date('Y-m-d') . '.csv"');
    fputcsv($output, ['Employee ID', 'First Name', 'Last Name', 'Email', 'Phone', 'Position', 'Department', 'Role', 'Manager', 'Status', 'Hire Date']);
    while ($row = $result->fetch_assoc()) {
        fputcsv($output, [
            $row['employee_id'],
            $row['first_name'],
            $row['last_name'],
            $row['email'],
            $row['phone'],
            $row['position'],
            $row['department'],
            $row['role'],
            $row['manager'],
            $row['status'],
            $row['hire_date']
        ]);
    }
}
fclose($output);
?>