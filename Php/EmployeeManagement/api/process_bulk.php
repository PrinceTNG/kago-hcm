<?php
// api/process_bulk.php - Process Bulk Employee Onboarding

// Suppress PHP errors in JSON responses
error_reporting(0);
ini_set('display_errors', 0);

require_once '../config.php';
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

// Check if we have employee data
if (!isset($input['employees']) || !is_array($input['employees'])) {
    echo json_encode([
        'success' => false,
        'message' => 'No employee data received'
    ]);
    exit;
}

$employees = $input['employees'];
$conn = getDBConnection();

$results = [];
$successCount = 0;
$failCount = 0;

foreach ($employees as $emp) {
    // Create system account: when true, employee can log in to employee portal with email + password
    $createAccount = isset($emp['create_account']) ? (bool)$emp['create_account'] : true;
    $password = $emp['password'] ?? '';
    if ($createAccount && empty($password)) {
        $results[] = [
            'success' => false,
            'name' => $emp['full_name'] ?? 'Unknown',
            'error' => 'Password required when creating system account'
        ];
        $failCount++;
        continue;
    }
    $hashedPassword = $createAccount ? password_hash($password, PASSWORD_DEFAULT) : null;
    if ($hashedPassword === null) {
        // No login: use a hash that will never verify (employee cannot log in)
        $hashedPassword = password_hash('__NO_LOGIN__', PASSWORD_DEFAULT);
    }

    // Extract age and date of birth from ID number
    $idNumber = $emp['id_number'] ?? '';
    $age = null;
    $dateOfBirth = null;
    
    if ($idNumber && strlen($idNumber) >= 6) {
        $year = intval(substr($idNumber, 0, 2));
        $month = intval(substr($idNumber, 2, 2));
        $day = intval(substr($idNumber, 4, 2));
        
        $currentYear = intval(date('Y')) % 100;
        $fullYear = $year <= $currentYear ? 2000 + $year : 1900 + $year;
        
        try {
            $birthDate = new DateTime("$fullYear-$month-$day");
            $now = new DateTime();
            $age = $now->diff($birthDate)->y;
            $dateOfBirth = $birthDate->format('Y-m-d');
        } catch (Exception $e) {
            // Invalid date, skip
        }
    }
    
    // Prepare SQL using correct column names for existing table
    $stmt = $conn->prepare("INSERT INTO employees (
        employee_code, full_name, email, cell_number, id_number, passport_number,
        street_name, suburb, city, postal_code,
        age, date_of_birth, department, position, employment_type, start_date, 
        work_location, tax_number, password_hash, status
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')");
    
    if (!$stmt) {
        $results[] = [
            'success' => false,
            'name' => $emp['full_name'],
            'error' => 'Failed to prepare statement: ' . $conn->error
        ];
        $failCount++;
        continue;
    }
    
    $passportNumber = $emp['passport_number'] ?? '';
    $addressStreet = $emp['address_street'] ?? '';
    $addressProvince = $emp['address_province'] ?? '';
    $addressCity = $emp['address_city'] ?? '';
    $addressPostalCode = $emp['address_postal_code'] ?? '';
    $taxNumber = $emp['tax_number'] ?? '';
    $phone = $emp['phone'] ?? '';
    
    // Calculate date of birth from ID number
    $year = intval(substr($idNumber, 0, 2));
    $month = intval(substr($idNumber, 2, 2));
    $day = intval(substr($idNumber, 4, 2));
    $currentYear = intval(date('Y')) % 100;
    $fullYear = $year <= $currentYear ? 2000 + $year : 1900 + $year;
    $dateOfBirth = "$fullYear-" . str_pad($month, 2, '0', STR_PAD_LEFT) . "-" . str_pad($day, 2, '0', STR_PAD_LEFT);
    
    $stmt->bind_param("ssssssssssissssssss",
        $emp['employee_code'],
        $emp['full_name'],
        $emp['email'],
        $phone,
        $emp['id_number'],
        $passportNumber,
        $addressStreet,
        $addressProvince,
        $addressCity,
        $addressPostalCode,
        $age,
        $dateOfBirth,
        $emp['department'],
        $emp['position'],
        $emp['employment_type'],
        $emp['start_date'],
        $emp['work_location'],
        $taxNumber,
        $hashedPassword
    );
    
    if ($stmt->execute()) {
        $results[] = [
            'success' => true,
            'name' => $emp['full_name'],
            'employee_code' => $emp['employee_code']
        ];
        $successCount++;
    } else {
        $results[] = [
            'success' => false,
            'name' => $emp['full_name'],
            'error' => $stmt->error
        ];
        $failCount++;
    }
    
    $stmt->close();
}

$conn->close();

echo json_encode([
    'success' => $successCount > 0,
    'processed' => $successCount,
    'failed' => $failCount,
    'total' => count($employees),
    'message' => $successCount > 0 ? "$successCount employee(s) processed successfully" : "Failed to process employees",
    'results' => $results
]);
?>