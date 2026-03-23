<?php
// api/get_employee.php - Get single employee

// Suppress PHP errors in JSON responses
error_reporting(0);
ini_set('display_errors', 0);

require_once '../config.php';
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

if (!isset($_GET['id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'No ID provided'
    ]);
    exit;
}

$id = intval($_GET['id']);
$conn = getDBConnection();

$stmt = $conn->prepare("SELECT 
    employee_id, employee_code, full_name, email, phone, cell_number,
    id_number, passport_number, passport_country,
    street_name, suburb, city, postal_code, country,
    age, date_of_birth, department, position, employment_type, start_date, 
    work_location, tax_number, status, bio,
    facebook_url, twitter_url, linkedin_url, instagram_url,
    created_at, updated_at
FROM employees WHERE employee_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $employee = $result->fetch_assoc();
    
    // Map to expected format
    $mappedEmployee = [
        'id' => $employee['employee_id'],
        'employee_id' => $employee['employee_id'],
        'employee_code' => $employee['employee_code'],
        'full_name' => $employee['full_name'],
        'email' => $employee['email'],
        'phone' => $employee['phone'] ?: $employee['cell_number'],
        'id_number' => $employee['id_number'],
        'passport_number' => $employee['passport_number'],
        'address_street' => $employee['street_name'],
        'address_city' => $employee['city'],
        'address_province' => $employee['suburb'],
        'address_postal_code' => $employee['postal_code'],
        'age' => $employee['age'],
        'gender' => null, // Not in this table
        'department' => $employee['department'],
        'position' => $employee['position'],
        'employment_type' => $employee['employment_type'],
        'start_date' => $employee['start_date'],
        'work_location' => $employee['work_location'],
        'tax_number' => $employee['tax_number'],
        'status' => $employee['status'],
        'bio' => $employee['bio'],
        'facebook_url' => $employee['facebook_url'],
        'twitter_url' => $employee['twitter_url'],
        'linkedin_url' => $employee['linkedin_url'],
        'instagram_url' => $employee['instagram_url'],
        'created_at' => $employee['created_at']
    ];
    
    echo json_encode([
        'success' => true,
        'employee' => $mappedEmployee
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Employee not found'
    ]);
}

$stmt->close();
$conn->close();
?>