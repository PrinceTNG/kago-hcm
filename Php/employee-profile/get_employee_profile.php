<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';

$response = ['status' => 'error', 'message' => 'Invalid request', 'data' => null];

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    $employeeId = $_GET['id'] ?? $_POST['id'] ?? null;
    
    if (!$employeeId) {
        throw new Exception('Employee ID is required');
    }
    
    // Support both numeric employee_id and string employee_code
    if (is_numeric($employeeId)) {
        $query = "SELECT * FROM employees WHERE employee_id = :id";
    } else {
        $query = "SELECT * FROM employees WHERE employee_code = :id";
    }
    
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id', $employeeId);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        $emp = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $formattedEmployee = [
            'id'              => $emp['employee_code'],
            'employee_id'     => $emp['employee_id'],
            'employee_code'   => $emp['employee_code'],
            'fullName'        => $emp['full_name'],
            'email'           => $emp['email'],
            'phone'           => $emp['phone'] ?: $emp['cell_number'] ?: $emp['mobile_phone'],
            'dateOfBirth'     => $emp['date_of_birth'],
            'idNumber'        => $emp['id_number'],
            'gender'          => $emp['gender'],
            'nationality'     => $emp['nationality'],
            'taxNumber'       => $emp['tax_number'],
            'bio'             => $emp['bio'],
            'position'        => $emp['position'],
            'department'      => $emp['department'],
            'employmentType'  => $emp['employment_type'],
            'status'          => $emp['status'],
            'startDate'       => $emp['start_date'],
            'workLocation'    => $emp['work_location'],
            'bankName'        => $emp['bank_name'],
            'bankAccountNumber' => $emp['bank_account_number'],
            'branchCode'      => $emp['branch_code'],
            'linkedin'        => $emp['linkedin_url'],
            'twitter'         => $emp['twitter_url'],
            'facebook'        => $emp['facebook_url'],
            'instagram'       => $emp['instagram_url'],
            'profile_picture' => $emp['profile_picture'] ?? $emp['profile_image'] ?? null,
            'passportNumber'  => $emp['passport_number'],
            'age'             => $emp['age'],
            'city'            => $emp['city'],
            'suburb'          => $emp['suburb'],
            'streetName'      => $emp['street_name'],
            'postalCode'      => $emp['postal_code'],
            'createdAt'       => $emp['created_at']
        ];
        
        $response = [
            'status' => 'success',
            'message' => 'Employee profile loaded successfully',
            'data' => $formattedEmployee
        ];
    } else {
        throw new Exception('Employee not found');
    }
    
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
} catch (PDOException $e) {
    $response['message'] = 'Database error: ' . $e->getMessage();
}

echo json_encode($response);
?>