<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');

require_once '../config/database.php';

$response = ['status' => 'error', 'message' => 'Invalid request', 'data' => []];

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    $query = "SELECT employee_id, employee_code, full_name, position, department, status 
              FROM employees 
              ORDER BY full_name ASC";
    
    $stmt = $conn->prepare($query);
    $stmt->execute();
    
    $employees = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $employees[] = [
            'id' => $row['employee_code'],
            'employee_id' => $row['employee_id'],
            'fullName' => $row['full_name'],
            'position' => $row['position'],
            'department' => $row['department'],
            'status' => $row['status']
        ];
    }
    
    $response = [
        'status' => 'success',
        'message' => 'Employees loaded successfully',
        'data' => $employees
    ];
    
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
} catch (PDOException $e) {
    $response['message'] = 'Database error: ' . $e->getMessage();
}

echo json_encode($response);
?>