<?php
// api/export_employees.php - Export employees to CSV

require_once '../config.php';

$conn = getDBConnection();
$result = $conn->query("SELECT * FROM employees ORDER BY created_at DESC");

// Set headers for CSV download
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="employees_' . date('Y-m-d') . '.csv"');
header('Pragma: no-cache');
header('Expires: 0');

$output = fopen('php://output', 'w');

// Add UTF-8 BOM for Excel compatibility
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// Add column headers
fputcsv($output, [
    'Employee Code',
    'Full Name',
    'Email',
    'Phone',
    'ID Number',
    'Age',
    'Gender',
    'Department',
    'Position',
    'Employment Type',
    'Start Date',
    'Work Location',
    'Status',
    'Created At'
]);

// Add data rows
while ($row = $result->fetch_assoc()) {
    fputcsv($output, [
        $row['employee_code'],
        $row['full_name'],
        $row['email'],
        $row['phone'],
        $row['id_number'],
        $row['age'],
        $row['gender'],
        $row['department'],
        $row['position'],
        $row['employment_type'],
        $row['start_date'],
        $row['work_location'],
        $row['status'],
        $row['created_at']
    ]);
}

fclose($output);
$conn->close();
exit;
?>