<?php
// api/update_employee.php - Update employee details

require_once '../config.php';
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['employee_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'No employee ID provided'
    ]);
    exit;
}

$conn = getDBConnection();

$stmt = $conn->prepare("UPDATE employees SET 
    full_name = ?,
    email = ?,
    cell_number = ?,
    passport_number = ?,
    street_name = ?,
    city = ?,
    suburb = ?,
    postal_code = ?,
    department = ?,
    position = ?,
    employment_type = ?,
    work_location = ?,
    tax_number = ?,
    bio = ?,
    facebook_url = ?,
    twitter_url = ?,
    linkedin_url = ?,
    instagram_url = ?,
    updated_at = CURRENT_TIMESTAMP
    WHERE employee_id = ?");

$passportNumber = $input['passport_number'] ?? $input['passportNumber'] ?? '';
$addressStreet = $input['address_street'] ?? $input['addressStreet'] ?? '';
$addressCity = $input['address_city'] ?? $input['addressCity'] ?? '';
$addressProvince = $input['address_province'] ?? $input['addressProvince'] ?? '';
$addressPostalCode = $input['address_postal_code'] ?? $input['addressPostalCode'] ?? '';
$phone = $input['phone'] ?? '';
$taxNumber = $input['tax_number'] ?? $input['taxNumber'] ?? '';
$bio = $input['bio'] ?? '';
$facebook = $input['facebook'] ?? '';
$twitter = $input['twitter'] ?? '';
$linkedin = $input['linkedin'] ?? '';
$instagram = $input['instagram'] ?? '';

$stmt->bind_param("ssssssssssssssssssi",
    $input['full_name'] ?? $input['fullName'],
    $input['email'],
    $phone,
    $passportNumber,
    $addressStreet,
    $addressCity,
    $addressProvince,
    $addressPostalCode,
    $input['department'],
    $input['position'],
    $input['employment_type'] ?? $input['employmentType'],
    $input['work_location'] ?? $input['workLocation'] ?? '',
    $taxNumber,
    $bio,
    $facebook,
    $twitter,
    $linkedin,
    $instagram,
    $input['employee_id'] ?? $input['id']
);

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode([
        'success' => false,
        'message' => $stmt->error
    ]);
}

$stmt->close();
$conn->close();
?>