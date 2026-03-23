<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once '../config/database.php';

$response = ['status' => 'error', 'message' => 'Invalid request'];

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Get JSON input
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input || !isset($input['id'])) {
        throw new Exception('Invalid input data - employee ID required');
    }
    
    $employeeId = $input['id'];
    unset($input['id']);
    
    // Map frontend field names to database column names
    $fieldMap = [
        'fullName'          => 'full_name',
        'email'             => 'email',
        'phone'             => 'phone',
        'idNumber'          => 'id_number',
        'position'          => 'position',
        'department'        => 'department',
        'employmentType'    => 'employment_type',
        'startDate'         => 'start_date',
        'status'            => 'status',
        'workLocation'      => 'work_location',
        'taxNumber'         => 'tax_number',
        'bio'               => 'bio',
        'dateOfBirth'       => 'date_of_birth',
        'gender'            => 'gender',
        'nationality'       => 'nationality',
        'bankName'          => 'bank_name',
        'bankAccountNumber' => 'bank_account_number',
        'branchCode'        => 'branch_code',
        'facebook'          => 'facebook_url',
        'twitter'           => 'twitter_url',
        'linkedin'          => 'linkedin_url',
        'instagram'         => 'instagram_url'
    ];
    
    $fields = [];
    $values = [];
    
    foreach ($input as $key => $value) {
        if (isset($fieldMap[$key])) {
            $col = $fieldMap[$key];
            $placeholder = ':' . str_replace('.', '_', $col);
            $fields[] = "$col = $placeholder";
            $values[$placeholder] = $value;
        }
    }
    
    // Also update job_title when position changes
    if (isset($input['position'])) {
        $fields[] = "job_title = :job_title";
        $values[':job_title'] = $input['position'];
    }
    
    // Also update cell_number and mobile_phone when phone changes
    if (isset($input['phone'])) {
        $fields[] = "cell_number = :cell_number";
        $values[':cell_number'] = $input['phone'];
        $fields[] = "mobile_phone = :mobile_phone";
        $values[':mobile_phone'] = $input['phone'];
    }
    
    // Sync employment_status when status changes
    if (isset($input['status'])) {
        $fields[] = "employment_status = :employment_status";
        $values[':employment_status'] = $input['status'];
    }
    
    if (empty($fields)) {
        throw new Exception('No fields to update');
    }
    
    // Determine if ID is numeric (employee_id) or code (employee_code)
    if (is_numeric($employeeId)) {
        $whereClause = "employee_id = :employee_id";
    } else {
        $whereClause = "employee_code = :employee_id";
    }
    $values[':employee_id'] = $employeeId;
    
    $query = "UPDATE employees SET " . implode(', ', $fields) . ", updated_at = NOW() WHERE $whereClause";
    
    $stmt = $conn->prepare($query);
    
    foreach ($values as $key => &$val) {
        $stmt->bindParam($key, $val);
    }
    
    if ($stmt->execute()) {
        $response = [
            'status' => 'success',
            'message' => 'Employee profile updated successfully'
        ];
    } else {
        throw new Exception('Failed to update employee profile');
    }
    
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
} catch (PDOException $e) {
    $response['message'] = 'Database error: ' . $e->getMessage();
}

echo json_encode($response);
?>