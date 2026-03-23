<?php
session_start();
header('Content-Type: application/json');

// Add CORS headers
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Database connection - Direct connection
$mysqli = new mysqli('localhost', 'root', '', 'humancapital2');

// Check connection
if ($mysqli->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed: ' . $mysqli->connect_error]);
    exit;
}

// Set charset to UTF-8
$mysqli->set_charset('utf8mb4');

// Check if user is authenticated (add your auth logic here)
// if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
//     echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
//     exit;
// }

$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

// Read php://input ONCE and store it globally so it can be reused
$GLOBALS['raw_input'] = file_get_contents('php://input');
$GLOBALS['parsed_input'] = json_decode($GLOBALS['raw_input'], true);

// Auto-detect action when not explicitly provided (for inline Alpine.js calls)
if (empty($action)) {
    if ($method === 'GET' && isset($_GET['page'])) {
        $action = 'get_employees';
    } elseif ($method === 'POST') {
        $input = $GLOBALS['parsed_input'];
        if (isset($input['employee_id']) && isset($input['status'])) {
            // PUT-style toggle sent as POST by axios
            $action = 'toggle_status';
        } else {
            $action = 'add_employee';
        }
    } elseif ($method === 'PUT') {
        $action = 'toggle_status';
    }
}

// Get employees with pagination and filters
if ($method === 'GET' && $action === 'get_employees') {
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
    $offset = ($page - 1) * $limit;
    
    $search = $_GET['search'] ?? '';
    $department = $_GET['department'] ?? '';
    $status = $_GET['status'] ?? '';
    $employment_type = $_GET['employment_type'] ?? '';
    
    $whereClauses = [];
    $params = [];
    $types = '';
    
    if (!empty($search)) {
        $whereClauses[] = "(full_name LIKE ? OR email LIKE ? OR employee_code LIKE ? OR mobile_phone LIKE ?)";
        $searchTerm = "%$search%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $types .= 'ssss';
    }
    
    if (!empty($department)) {
        $whereClauses[] = "department = ?";
        $params[] = $department;
        $types .= 's';
    }
    
    if (!empty($status)) {
        $whereClauses[] = "status = ?";
        $params[] = $status;
        $types .= 's';
    }
    
    if (!empty($employment_type)) {
        $whereClauses[] = "employment_type = ?";
        $params[] = $employment_type;
        $types .= 's';
    }
    
    $whereSQL = '';
    if (!empty($whereClauses)) {
        $whereSQL = 'WHERE ' . implode(' AND ', $whereClauses);
    }
    
    // Get total count
    $countQuery = "SELECT COUNT(*) as total FROM employees $whereSQL";
    $stmt = $mysqli->prepare($countQuery);
    
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    
    $stmt->execute();
    $countResult = $stmt->get_result();
    $total = $countResult->fetch_assoc()['total'];
    $stmt->close();
    
    // Get paginated results
    $query = "SELECT 
                employee_id, 
                employee_code, 
                full_name, 
                known_as,
                email, 
                mobile_phone,
                position, 
                job_title,
                department, 
                team,
                employment_type,
                employment_status as status,
                start_date,
                work_location_type,
                work_location,
                tax_number,
                last_login,
                created_at
              FROM employees 
              $whereSQL 
              ORDER BY created_at DESC 
              LIMIT ? OFFSET ?";
    
    $stmt = $mysqli->prepare($query);
    
    if (!empty($params)) {
        $types .= 'ii';
        $params[] = $limit;
        $params[] = $offset;
        $stmt->bind_param($types, ...$params);
    } else {
        $stmt->bind_param('ii', $limit, $offset);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    $employees = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    
    echo json_encode([
        'success' => true,
        'employees' => $employees,
        'total' => $total,
        'page' => $page,
        'limit' => $limit
    ]);
    exit;
}

// Get unique departments
if ($method === 'GET' && $action === 'get_departments') {
    $query = "SELECT DISTINCT department FROM employees WHERE department IS NOT NULL AND department != '' ORDER BY department";
    $result = $mysqli->query($query);
    $departments = [];
    
    while ($row = $result->fetch_assoc()) {
        $departments[] = $row['department'];
    }
    
    echo json_encode([
        'success' => true,
        'departments' => $departments
    ]);
    exit;
}

// Get active managers for reporting structure
if ($method === 'GET' && $action === 'get_managers') {
    $query = "SELECT employee_id, employee_code, full_name, position, department 
              FROM employees 
              WHERE employment_status IN ('active', 'on_leave') 
              AND (position LIKE '%Manager%' OR position LIKE '%Director%' OR position LIKE '%Head%' OR position LIKE '%Lead%')
              ORDER BY full_name";
    
    $result = $mysqli->query($query);
    $managers = [];
    
    while ($row = $result->fetch_assoc()) {
        $managers[] = $row;
    }
    
    echo json_encode([
        'success' => true,
        'managers' => $managers
    ]);
    exit;
}

// Generate employee code
if ($method === 'GET' && $action === 'generate_code') {
    $department = $_GET['department'] ?? '';
    $year = $_GET['year'] ?? date('Y');
    
    if (empty($department)) {
        echo json_encode(['success' => false, 'message' => 'Department prefix required']);
        exit;
    }
    
    // Get department prefix (first 3 letters)
    $deptPrefix = strtoupper(substr($department, 0, 3));
    
    // Check for existing codes with this prefix and year
    $query = "SELECT MAX(employee_code) as max_code 
              FROM employees 
              WHERE employee_code LIKE ?";
    
    $likePattern = $deptPrefix . $year . '%';
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param('s', $likePattern);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    
    $maxCode = $row['max_code'];
    
    if ($maxCode) {
        // Extract sequence number and increment
        $sequence = (int)substr($maxCode, -3);
        $sequence++;
    } else {
        $sequence = 1;
    }
    
    $employeeCode = $deptPrefix . $year . str_pad($sequence, 3, '0', STR_PAD_LEFT);
    
    echo json_encode([
        'success' => true,
        'code' => $employeeCode
    ]);
    exit;
}

// Add new employee - Comprehensive version
if ($method === 'POST' && $action === 'add_employee') {
    $data = $GLOBALS['parsed_input'];
    
    if (!$data) {
        echo json_encode(['success' => false, 'message' => 'Invalid JSON data']);
        exit;
    }
    
    // Check if this is the simple format (from inline Alpine.js modal)
    // Simple format has: full_name, email, password, position, department, etc.
    // but NOT the comprehensive fields like mobile_phone, nationality, home_language
    $isSimpleFormat = !isset($data['mobile_phone']) && !isset($data['nationality']) && isset($data['password']);
    
    if ($isSimpleFormat) {
        // Simple add employee (from inline modal)
        if (empty($data['full_name']) || empty($data['email']) || empty($data['password'])) {
            echo json_encode(['success' => false, 'message' => 'Full name, email and password are required']);
            exit;
        }
        
        // Check if email exists
        $checkEmail = $mysqli->prepare("SELECT employee_id FROM employees WHERE email = ?");
        $checkEmail->bind_param('s', $data['email']);
        $checkEmail->execute();
        $checkEmail->store_result();
        if ($checkEmail->num_rows > 0) {
            echo json_encode(['success' => false, 'message' => 'Email already exists']);
            exit;
        }
        $checkEmail->close();
        
        // Generate employee code
        $deptPrefix = strtoupper(substr($data['department'] ?? 'GEN', 0, 3));
        $year = date('Y');
        $codeStmt = $mysqli->prepare("SELECT MAX(employee_code) as max_code FROM employees WHERE employee_code LIKE ?");
        $likePattern = $deptPrefix . $year . '%';
        $codeStmt->bind_param('s', $likePattern);
        $codeStmt->execute();
        $codeRow = $codeStmt->get_result()->fetch_assoc();
        $codeStmt->close();
        $sequence = $codeRow['max_code'] ? (int)substr($codeRow['max_code'], -3) + 1 : 1;
        $employeeCode = $data['employee_code'] ?? ($deptPrefix . $year . str_pad($sequence, 3, '0', STR_PAD_LEFT));
        
        $fullName = $data['full_name'];
        $email = $data['email'];
        $password_hash = password_hash($data['password'], PASSWORD_DEFAULT);
        $phone = $data['phone'] ?? '';
        $idNumber = $data['id_number'] ?? '';
        $passportNumber = $data['passport_number'] ?? '';
        $position = $data['position'] ?? '';
        $department = $data['department'] ?? '';
        $employmentType = $data['employment_type'] ?? 'full-time';
        $startDate = $data['start_date'] ?? date('Y-m-d');
        $workLocation = $data['work_location'] ?? '';
        $taxNumber = $data['tax_number'] ?? '';
        $addressStreet = $data['address_street'] ?? '';
        $addressCity = $data['address_city'] ?? '';
        $addressProvince = $data['address_province'] ?? '';
        $addressPostal = $data['address_postal_code'] ?? '';
        
        $stmt = $mysqli->prepare("INSERT INTO employees (
            employee_code, full_name, email, cell_number, mobile_phone, id_number, passport_number,
            street_name, suburb, city, postal_code,
            department, position, job_title, employment_type, employment_status, status,
            start_date, work_location, tax_number, password_hash
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active', 'active', ?, ?, ?, ?)");
        
        if (!$stmt) {
            echo json_encode(['success' => false, 'message' => 'Prepare failed: ' . $mysqli->error]);
            exit;
        }
        
        $stmt->bind_param('sssssssssssssssssss',
            $employeeCode, $fullName, $email, $phone, $phone,
            $idNumber, $passportNumber, $addressStreet, $addressProvince, $addressCity, $addressPostal,
            $department, $position, $position, $employmentType, $startDate, $workLocation, $taxNumber, $password_hash
        );
        
        if ($stmt->execute()) {
            echo json_encode([
                'success' => true,
                'message' => 'Employee added successfully',
                'employee_id' => $stmt->insert_id,
                'employee_code' => $employeeCode
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to add employee: ' . $stmt->error]);
        }
        $stmt->close();
        exit;
    }
    
    // Validate required personal info fields (comprehensive form)
    $requiredPersonal = ['full_name', 'email', 'mobile_phone', 'id_number', 'date_of_birth', 'nationality', 'home_language'];
    foreach ($requiredPersonal as $field) {
        if (empty($data[$field])) {
            echo json_encode(['success' => false, 'message' => "$field is required"]);
            exit;
        }
    }
    
    // Validate required employment fields
    $requiredEmployment = ['position', 'department', 'employment_type', 'start_date'];
    foreach ($requiredEmployment as $field) {
        if (empty($data[$field])) {
            echo json_encode(['success' => false, 'message' => "$field is required"]);
            exit;
        }
    }
    
    // Validate required account fields
    $requiredAccount = ['password', 'bank_name', 'account_holder_name', 'bank_account_number', 'branch_code'];
    foreach ($requiredAccount as $field) {
        if (empty($data[$field])) {
            echo json_encode(['success' => false, 'message' => "$field is required"]);
            exit;
        }
    }
    
    // Validate POPIA consent
    if (empty($data['popia_consent']) || empty($data['terms_accepted'])) {
        echo json_encode(['success' => false, 'message' => 'POPIA consent and terms acceptance are required']);
        exit;
    }
    
    // Validate email
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Invalid email format']);
        exit;
    }
    
    // Validate SA ID number (13 digits)
    if (!preg_match('/^\d{13}$/', $data['id_number'])) {
        echo json_encode(['success' => false, 'message' => 'South African ID number must be 13 digits']);
        exit;
    }
    
    // Validate password strength
    if (strlen($data['password']) < 8) {
        echo json_encode(['success' => false, 'message' => 'Password must be at least 8 characters']);
        exit;
    }
    
    // Check if email already exists
    $checkEmail = $mysqli->prepare("SELECT employee_id FROM employees WHERE email = ?");
    $checkEmail->bind_param('s', $data['email']);
    $checkEmail->execute();
    $checkEmail->store_result();
    
    if ($checkEmail->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'Email already exists']);
        exit;
    }
    $checkEmail->close();
    
    // Check if ID number already exists
    $checkId = $mysqli->prepare("SELECT employee_id FROM employees WHERE id_number = ?");
    $checkId->bind_param('s', $data['id_number']);
    $checkId->execute();
    $checkId->store_result();
    
    if ($checkId->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'ID number already exists']);
        exit;
    }
    $checkId->close();
    
    // Hash password
    $password_hash = password_hash($data['password'], PASSWORD_DEFAULT);
    
    // Generate employee code if not provided
    if (empty($data['employee_code'])) {
        $deptPrefix = strtoupper(substr($data['department'], 0, 3));
        $year = date('Y');
        
        $codeQuery = "SELECT MAX(employee_code) as max_code 
                      FROM employees 
                      WHERE employee_code LIKE ?";
        
        $likePattern = $deptPrefix . $year . '%';
        $codeStmt = $mysqli->prepare($codeQuery);
        $codeStmt->bind_param('s', $likePattern);
        $codeStmt->execute();
        $codeResult = $codeStmt->get_result();
        $codeRow = $codeResult->fetch_assoc();
        $codeStmt->close();
        
        $maxCode = $codeRow['max_code'];
        
        if ($maxCode) {
            $sequence = (int)substr($maxCode, -3);
            $sequence++;
        } else {
            $sequence = 1;
        }
        
        $data['employee_code'] = $deptPrefix . $year . str_pad($sequence, 3, '0', STR_PAD_LEFT);
    }
    
    // Default values for optional fields
    $defaultValues = [
        'title' => 'Mr',
        'known_as' => '',
        'personal_email' => '',
        'whatsapp_number' => '',
        'passport_number' => '',
        'citizenship_status' => 'citizen',
        'race_demographic' => 'prefer_not_to_say',
        'job_title' => '',
        'team' => '',
        'employment_status' => 'active',
        'probation_end_date' => null,
        'work_location_type' => 'office',
        'work_location' => '',
        'reporting_manager' => null,
        'tax_number' => '',
        'uif_number' => '',
        'account_type' => 'cheque'
    ];
    
    foreach ($defaultValues as $key => $value) {
        if (!isset($data[$key])) {
            $data[$key] = $value;
        }
    }
    
    // Handle date fields
    $start_date = !empty($data['start_date']) ? $data['start_date'] : date('Y-m-d');
    $date_of_birth = !empty($data['date_of_birth']) ? $data['date_of_birth'] : null;
    $probation_end_date = !empty($data['probation_end_date']) ? $data['probation_end_date'] : null;
    
    // Use session admin_id or default to 1 for demo
    $admin_id = $_SESSION['admin_id'] ?? 1;
    $popia_consent_date = date('Y-m-d');
    $terms_accepted_date = date('Y-m-d');
    $password_changed_date = date('Y-m-d');
    
    // Insert employee with comprehensive fields
    $query = "INSERT INTO employees (
                title,
                employee_code, 
                full_name, 
                known_as,
                email, 
                personal_email,
                mobile_phone,
                whatsapp_number,
                id_number,
                passport_number,
                date_of_birth,
                gender,
                marital_status,
                nationality,
                citizenship_status,
                home_language,
                race_demographic,
                password_hash,
                position,
                job_title,
                department,
                team,
                employment_type,
                employment_status,
                start_date,
                probation_end_date,
                work_location_type,
                work_location,
                reporting_manager,
                tax_number,
                uif_number,
                bank_name,
                account_holder_name,
                bank_account_number,
                branch_code,
                account_type,
                popia_consent,
                popia_consent_date,
                terms_accepted,
                terms_accepted_date,
                password_changed_date,
                status,
                created_by,
                updated_by
              ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $mysqli->prepare($query);
    
    if (!$stmt) {
        echo json_encode(['success' => false, 'message' => 'Prepare failed: ' . $mysqli->error]);
        exit;
    }
    
    $stmt->bind_param(
        'ssssssssssssssssssssssssssssssssssssssssssssss',
        $data['title'],
        $data['employee_code'],
        $data['full_name'],
        $data['known_as'],
        $data['email'],
        $data['personal_email'],
        $data['mobile_phone'],
        $data['whatsapp_number'],
        $data['id_number'],
        $data['passport_number'],
        $date_of_birth,
        $data['gender'],
        $data['marital_status'],
        $data['nationality'],
        $data['citizenship_status'],
        $data['home_language'],
        $data['race_demographic'],
        $password_hash,
        $data['position'],
        $data['job_title'],
        $data['department'],
        $data['team'],
        $data['employment_type'],
        $data['employment_status'],
        $start_date,
        $probation_end_date,
        $data['work_location_type'],
        $data['work_location'],
        $data['reporting_manager'],
        $data['tax_number'],
        $data['uif_number'],
        $data['bank_name'],
        $data['account_holder_name'],
        $data['bank_account_number'],
        $data['branch_code'],
        $data['account_type'],
        $data['popia_consent'],
        $popia_consent_date,
        $data['terms_accepted'],
        $terms_accepted_date,
        $password_changed_date,
        $data['employment_status'], // status field
        $admin_id,
        $admin_id
    );
    
    if ($stmt->execute()) {
        $employee_id = $stmt->insert_id;
        
        // Log the action
        if (class_exists('AdminLogger')) {
            $logger = new AdminLogger();
            $logger->logEmployeeCreate($admin_id, $_SESSION['admin_name'] ?? 'System', $employee_id, $data['full_name']);
        }
        
        echo json_encode([
            'success' => true, 
            'message' => 'Employee added successfully',
            'employee_id' => $employee_id,
            'employee_code' => $data['employee_code']
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to add employee: ' . $stmt->error]);
    }
    
    $stmt->close();
    exit;
}

// Update employee status (activate/deactivate)
if (($method === 'POST' || $method === 'PUT') && $action === 'toggle_status') {
    $data = $GLOBALS['parsed_input'];
    
    // Support both formats:
    // Format 1 (inline Alpine.js): {employee_id, status} - status is the NEW status
    // Format 2 (manage-employees.js): {employee_id, current_status, new_status}
    if (isset($data['status']) && !isset($data['new_status'])) {
        // Get current status from DB
        $checkStmt = $mysqli->prepare("SELECT status FROM employees WHERE employee_id = ?");
        $checkStmt->bind_param('i', $data['employee_id']);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();
        $currentRow = $checkResult->fetch_assoc();
        $checkStmt->close();
        $data['current_status'] = $currentRow['status'] ?? 'active';
        $data['new_status'] = $data['status'];
    }
    
    if (empty($data['employee_id']) || empty($data['new_status'])) {
        echo json_encode(['success' => false, 'message' => 'Missing required fields']);
        exit;
    }
    
    // Validate status transition
    $validTransitions = [
        'active' => ['inactive', 'suspended', 'on_leave', 'terminated'],
        'inactive' => ['active'],
        'suspended' => ['active', 'inactive', 'terminated'],
        'on_leave' => ['active', 'inactive', 'suspended'],
        'probation' => ['active', 'inactive', 'suspended'],
        'notice_period' => ['terminated']
    ];
    
    $currentStatus = $data['current_status'] ?? 'active';
    if (isset($validTransitions[$currentStatus]) && 
        !in_array($data['new_status'], $validTransitions[$currentStatus])) {
        echo json_encode(['success' => false, 'message' => 'Invalid status transition']);
        exit;
    }
    
    // Get employee details for logging
    $empQuery = $mysqli->prepare("SELECT full_name, employee_code FROM employees WHERE employee_id = ?");
    $empQuery->bind_param('i', $data['employee_id']);
    $empQuery->execute();
    $empResult = $empQuery->get_result();
    $employee = $empResult->fetch_assoc();
    $empQuery->close();
    
    if (!$employee) {
        echo json_encode(['success' => false, 'message' => 'Employee not found']);
        exit;
    }
    
    // Update employee status (both status and employment_status columns)
    $query = "UPDATE employees SET status = ?, employment_status = ?, updated_by = ?, updated_at = CURRENT_TIMESTAMP WHERE employee_id = ?";
    $stmt = $mysqli->prepare($query);
    $admin_id = $_SESSION['admin_id'] ?? 1;
    
    $stmt->bind_param('ssii', $data['new_status'], $data['new_status'], $admin_id, $data['employee_id']);
    
    if ($stmt->execute()) {
        // Log the action
        if (class_exists('AdminLogger')) {
            $logger = new AdminLogger();
            $logger->logEmployeeStatusChange(
                $admin_id, 
                $_SESSION['admin_name'] ?? 'System', 
                $data['employee_id'], 
                $employee['full_name'], 
                $data['new_status']
            );
        }
        
        echo json_encode([
            'success' => true, 
            'message' => 'Employee status updated successfully',
            'employee_name' => $employee['full_name'],
            'old_status' => $data['current_status'],
            'new_status' => $data['new_status']
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update status: ' . $stmt->error]);
    }
    
    $stmt->close();
    exit;
}

// Get employee by ID for editing
if ($method === 'GET' && $action === 'get_employee') {
    $employee_id = $_GET['id'] ?? 0;
    
    if (!$employee_id) {
        echo json_encode(['success' => false, 'message' => 'Employee ID required']);
        exit;
    }
    
    $query = "SELECT * FROM employees WHERE employee_id = ?";
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param('i', $employee_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $employee = $result->fetch_assoc();
    $stmt->close();
    
    if ($employee) {
        // Remove sensitive data
        unset($employee['password_hash']);
        unset($employee['password_reset_token']);
        unset($employee['password_reset_expires']);
        
        echo json_encode([
            'success' => true,
            'employee' => $employee
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Employee not found']);
    }
    exit;
}

// Update employee
if ($method === 'POST' && $action === 'update_employee') {
    $data = $GLOBALS['parsed_input'];
    
    if (empty($data['employee_id'])) {
        echo json_encode(['success' => false, 'message' => 'Employee ID required']);
        exit;
    }
    
    // Get existing employee
    $existingQuery = $mysqli->prepare("SELECT * FROM employees WHERE employee_id = ?");
    $existingQuery->bind_param('i', $data['employee_id']);
    $existingQuery->execute();
    $existingResult = $existingQuery->get_result();
    $existingEmployee = $existingResult->fetch_assoc();
    $existingQuery->close();
    
    if (!$existingEmployee) {
        echo json_encode(['success' => false, 'message' => 'Employee not found']);
        exit;
    }
    
    // Build update query dynamically based on provided fields
    $updateFields = [];
    $updateValues = [];
    $updateTypes = '';
    
    // List of allowed update fields (exclude sensitive/auto fields)
    $allowedFields = [
        'full_name', 'known_as', 'email', 'personal_email', 'mobile_phone', 'whatsapp_number',
        'position', 'job_title', 'department', 'team', 'employment_type', 'employment_status',
        'work_location_type', 'work_location', 'reporting_manager', 'tax_number', 'uif_number',
        'bank_name', 'account_holder_name', 'bank_account_number', 'branch_code', 'account_type',
        'gender', 'marital_status', 'date_of_birth', 'nationality', 'home_language',
        'race_demographic', 'citizenship_status', 'passport_number', 'work_permit_number',
        'work_permit_expiry', 'emergency_contact_name', 'emergency_contact_phone',
        'emergency_contact_relationship', 'residential_address', 'postal_address'
    ];
    
    foreach ($allowedFields as $field) {
        if (isset($data[$field]) && $data[$field] !== $existingEmployee[$field]) {
            $updateFields[] = "$field = ?";
            $updateValues[] = $data[$field];
            $updateTypes .= 's';
        }
    }
    
    if (empty($updateFields)) {
        echo json_encode(['success' => false, 'message' => 'No changes detected']);
        exit;
    }
    
    $updateFields[] = "updated_by = ?";
    $updateValues[] = $_SESSION['admin_id'] ?? 1;
    $updateTypes .= 'i';
    
    $updateValues[] = $data['employee_id'];
    $updateTypes .= 'i';
    
    $updateQuery = "UPDATE employees SET " . implode(', ', $updateFields) . " WHERE employee_id = ?";
    $stmt = $mysqli->prepare($updateQuery);
    $stmt->bind_param($updateTypes, ...$updateValues);
    
    if ($stmt->execute()) {
        // Log the action
        if (class_exists('AdminLogger')) {
            $logger = new AdminLogger();
            $logger->logEmployeeUpdate(
                $_SESSION['admin_id'] ?? 1, 
                $_SESSION['admin_name'] ?? 'System', 
                $data['employee_id'], 
                $existingEmployee['full_name']
            );
        }
        
        echo json_encode(['success' => true, 'message' => 'Employee updated successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update employee: ' . $stmt->error]);
    }
    
    $stmt->close();
    exit;
}

// Delete employee (soft delete)
if ($method === 'POST' && $action === 'delete_employee') {
    $data = $GLOBALS['parsed_input'];
    
    if (empty($data['employee_id'])) {
        echo json_encode(['success' => false, 'message' => 'Employee ID required']);
        exit;
    }
    
    // Get employee details for logging
    $empQuery = $mysqli->prepare("SELECT full_name, employee_code FROM employees WHERE employee_id = ?");
    $empQuery->bind_param('i', $data['employee_id']);
    $empQuery->execute();
    $empResult = $empQuery->get_result();
    $employee = $empResult->fetch_assoc();
    $empQuery->close();
    
    if (!$employee) {
        echo json_encode(['success' => false, 'message' => 'Employee not found']);
        exit;
    }
    
    // Soft delete by setting status to terminated
    $query = "UPDATE employees SET status = 'terminated', employment_status = 'terminated', end_date = CURDATE(), 
              updated_by = ?, updated_at = CURRENT_TIMESTAMP WHERE employee_id = ?";
    
    $stmt = $mysqli->prepare($query);
    $admin_id = $_SESSION['admin_id'] ?? 1;
    $stmt->bind_param('ii', $admin_id, $data['employee_id']);
    
    if ($stmt->execute()) {
        // Log the action
        if (class_exists('AdminLogger')) {
            $logger = new AdminLogger();
            $logger->logEmployeeDelete(
                $admin_id, 
                $_SESSION['admin_name'] ?? 'System', 
                $data['employee_id'], 
                $employee['full_name']
            );
        }
        
        echo json_encode(['success' => true, 'message' => 'Employee deleted successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to delete employee: ' . $stmt->error]);
    }
    
    $stmt->close();
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid request or action']);
exit;