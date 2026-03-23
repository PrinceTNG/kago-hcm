<?php
// employee_profile_api.php - Combined API endpoint for employee profile operations
header('Content-Type: application/json');
require_once '../config/database.php';

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Check if user is authenticated
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access']);
    exit;
}

// Determine request method and route accordingly
$method = $_SERVER['REQUEST_METHOD'];

try {
    $pdo = Database::getConnection();
    
    switch ($method) {
        case 'GET':
            handleGetRequest($pdo);
            break;
            
        case 'POST':
            handlePostRequest($pdo);
            break;
            
        case 'PUT':
        case 'PATCH':
            handleUpdateRequest($pdo);
            break;
            
        default:
            http_response_code(405);
            echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    error_log("Employee Profile API Error: " . $e->getMessage());
    echo json_encode([
        'status' => 'error',
        'message' => 'An error occurred: ' . $e->getMessage()
    ]);
}

/**
 * Handle GET requests - Retrieve employee data
 */
function handleGetRequest($pdo) {
    // Get employee ID from request
    $employeeId = $_GET['id'] ?? null;
    
    if (!$employeeId) {
        // If no specific ID, check if requesting all employees
        if (isset($_GET['all']) && $_GET['all'] === 'true') {
            getAllEmployees($pdo);
            return;
        }
        
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Employee ID is required']);
        return;
    }
    
    getEmployeeProfile($pdo, $employeeId);
}

/**
 * Handle POST requests - Create new employee or specific actions
 */
function handlePostRequest($pdo) {
    $action = $_POST['action'] ?? null;
    
    if (!$action) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Action is required']);
        return;
    }
    
    switch ($action) {
        case 'update_personal_info':
        case 'update_employment_details':
        case 'update_contact_info':
        case 'update_banking_details':
            updateEmployeeData($pdo, $action);
            break;
            
        case 'create':
            createEmployee($pdo);
            break;
            
        case 'delete':
            deleteEmployee($pdo);
            break;
            
        default:
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
    }
}

/**
 * Handle PUT/PATCH requests - Update employee data
 */
function handleUpdateRequest($pdo) {
    // Parse JSON input for PUT/PATCH requests
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input || !isset($input['employee_id'])) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Invalid request data']);
        return;
    }
    
    // Generic update for any fields
    updateEmployeeFields($pdo, $input['employee_id'], $input, $_SESSION['user_id']);
}

/**
 * Get single employee profile
 */
function getEmployeeProfile($pdo, $employeeId) {
    try {
        $sql = "SELECT 
                    e.employee_id,
                    e.employee_code,
                    e.full_name,
                    e.known_as,
                    e.title,
                    e.email,
                    e.work_email,
                    e.personal_email,
                    e.phone,
                    e.work_phone,
                    e.mobile_phone,
                    e.whatsapp_number,
                    e.id_number,
                    e.passport_number,
                    e.date_of_birth,
                    e.place_of_birth,
                    e.gender,
                    e.marital_status,
                    e.nationality,
                    e.citizenship_status,
                    e.country_of_birth,
                    e.home_language,
                    e.other_languages,
                    e.race_demographic,
                    e.position,
                    e.job_title,
                    e.department,
                    e.sub_department,
                    e.team,
                    e.employment_type,
                    e.employment_status,
                    e.start_date,
                    e.probation_end_date,
                    e.confirmation_date,
                    e.end_date,
                    e.termination_reason,
                    e.notice_period_days,
                    e.last_working_date,
                    e.work_location,
                    e.work_location_type,
                    e.normal_working_hours,
                    e.weekly_hours,
                    e.shift_worker,
                    e.shift_details,
                    e.tax_number,
                    e.tax_status,
                    e.uif_number,
                    e.sdl_number,
                    e.pension_fund_number,
                    e.medical_aid_number,
                    e.medical_aid_scheme,
                    e.provident_fund_number,
                    e.union_membership,
                    e.bank_name,
                    e.bank_account_number,
                    e.account_holder_name,
                    e.branch_code,
                    e.branch_name,
                    e.account_type,
                    e.highest_qualification,
                    e.qualification_field,
                    e.institution_name,
                    e.year_completed,
                    e.additional_qualifications,
                    e.professional_memberships,
                    e.skills,
                    e.residential_address,
                    e.residential_suburb,
                    e.residential_city,
                    e.residential_province,
                    e.residential_postal_code,
                    e.postal_address,
                    e.postal_suburb,
                    e.postal_city,
                    e.postal_province,
                    e.postal_postal_code,
                    e.same_as_residential,
                    e.emergency_contact_name,
                    e.emergency_contact_relationship,
                    e.emergency_contact_phone,
                    e.emergency_contact_email,
                    e.emergency_contact_address,
                    e.next_of_kin_name,
                    e.next_of_kin_relationship,
                    e.next_of_kin_phone,
                    e.next_of_kin_id_number,
                    e.next_of_kin_address,
                    e.blood_type,
                    e.allergies,
                    e.chronic_conditions,
                    e.dietary_restrictions,
                    e.doctor_name,
                    e.doctor_phone,
                    e.medical_aid_name,
                    e.medical_aid_membership_number,
                    e.medical_aid_dependant_code,
                    e.salary_grade,
                    e.salary_band,
                    e.basic_salary,
                    e.housing_allowance,
                    e.transport_allowance,
                    e.communication_allowance,
                    e.other_allowances,
                    e.total_guaranteed_package,
                    e.payment_frequency,
                    e.payment_method,
                    e.last_performance_review,
                    e.next_performance_review,
                    e.performance_rating,
                    e.career_aspirations,
                    e.training_needs,
                    e.development_plan,
                    e.linkedin_url,
                    e.twitter_url,
                    e.facebook_url,
                    e.github_url,
                    e.portfolio_url,
                    e.bio,
                    e.profile_picture,
                    e.created_at,
                    e.updated_at,
                    m.full_name as reporting_manager_name,
                    s.full_name as second_line_manager_name,
                    d.full_name as dotted_line_manager_name
                FROM employees e
                LEFT JOIN employees m ON e.reporting_manager = m.employee_id
                LEFT JOIN employees s ON e.second_line_manager = s.employee_id
                LEFT JOIN employees d ON e.dotted_line_manager = d.employee_id
                WHERE e.employee_id = :id OR e.employee_code = :code";
        
        $stmt = $pdo->prepare($sql);
        
        // Determine if ID is numeric (employee_id) or string (employee_code)
        if (is_numeric($employeeId)) {
            $stmt->bindParam(':id', $employeeId, PDO::PARAM_INT);
            $stmt->bindValue(':code', null, PDO::PARAM_NULL);
        } else {
            $stmt->bindValue(':id', null, PDO::PARAM_NULL);
            $stmt->bindParam(':code', $employeeId, PDO::PARAM_STR);
        }
        
        $stmt->execute();
        $employee = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($employee) {
            // Format date fields for display
            $dateFields = ['date_of_birth', 'start_date', 'probation_end_date', 'confirmation_date', 'end_date'];
            foreach ($dateFields as $field) {
                if ($employee[$field]) {
                    $employee[$field] = date('Y-m-d', strtotime($employee[$field]));
                }
            }
            
            // Decode JSON fields
            $jsonFields = ['additional_qualifications', 'professional_memberships', 'skills'];
            foreach ($jsonFields as $field) {
                if ($employee[$field]) {
                    $employee[$field] = json_decode($employee[$field], true);
                }
            }
            
            echo json_encode([
                'status' => 'success',
                'data' => $employee
            ]);
        } else {
            http_response_code(404);
            echo json_encode([
                'status' => 'error',
                'message' => 'Employee not found'
            ]);
        }
        
    } catch (PDOException $e) {
        http_response_code(500);
        error_log("Database error: " . $e->getMessage());
        echo json_encode([
            'status' => 'error',
            'message' => 'Database error occurred'
        ]);
    }
}

/**
 * Get all employees (for dropdown/search)
 */
function getAllEmployees($pdo) {
    try {
        $sql = "SELECT 
                    employee_id as id,
                    employee_code,
                    full_name,
                    position,
                    department,
                    employment_status as status,
                    email,
                    profile_picture
                FROM employees 
                WHERE employment_status != 'terminated'
                ORDER BY full_name ASC";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
        $employees = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'status' => 'success',
            'data' => $employees
        ]);
        
    } catch (PDOException $e) {
        http_response_code(500);
        error_log("Database error: " . $e->getMessage());
        echo json_encode([
            'status' => 'error',
            'message' => 'Database error occurred'
        ]);
    }
}

/**
 * Update employee data based on action type
 */
function updateEmployeeData($pdo, $action) {
    $employeeId = $_POST['employee_id'] ?? null;
    
    if (!$employeeId) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Employee ID is required']);
        return;
    }
    
    $adminId = $_SESSION['user_id'];
    
    // Start transaction
    $pdo->beginTransaction();
    
    try {
        switch ($action) {
            case 'update_personal_info':
                $fields = getPersonalInfoFields($_POST);
                break;
                
            case 'update_employment_details':
                $fields = getEmploymentDetailsFields($_POST);
                break;
                
            case 'update_contact_info':
                $fields = getContactInfoFields($_POST);
                break;
                
            case 'update_banking_details':
                $fields = getBankingDetailsFields($_POST);
                break;
        }
        
        // Add update metadata
        $fields['updated_by'] = $adminId;
        $fields['updated_at'] = date('Y-m-d H:i:s');
        
        // Remove null values
        $fields = array_filter($fields, function($value) {
            return $value !== null && $value !== '';
        });
        
        $result = updateEmployeeFields($pdo, $employeeId, $fields, $adminId);
        
        // Commit transaction
        $pdo->commit();
        
        echo json_encode($result);
        
    } catch (Exception $e) {
        // Rollback transaction on error
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        
        http_response_code(500);
        error_log("Update error: " . $e->getMessage());
        echo json_encode([
            'status' => 'error',
            'message' => 'An error occurred: ' . $e->getMessage()
        ]);
    }
}

/**
 * Extract personal info fields from POST data
 */
function getPersonalInfoFields($data) {
    return [
        'full_name' => $data['fullName'] ?? null,
        'known_as' => $data['knownAs'] ?? null,
        'title' => $data['title'] ?? null,
        'email' => $data['email'] ?? null,
        'phone' => $data['phone'] ?? null,
        'mobile_phone' => $data['mobilePhone'] ?? null,
        'whatsapp_number' => $data['whatsapp'] ?? null,
        'id_number' => $data['idNumber'] ?? null,
        'date_of_birth' => $data['dateOfBirth'] ?? null,
        'gender' => $data['gender'] ?? null,
        'marital_status' => $data['maritalStatus'] ?? null,
        'nationality' => $data['nationality'] ?? null,
        'home_language' => $data['homeLanguage'] ?? null,
        'other_languages' => $data['otherLanguages'] ?? null,
        'bio' => $data['bio'] ?? null,
        'linkedin_url' => $data['linkedin'] ?? null,
        'twitter_url' => $data['twitter'] ?? null,
        'facebook_url' => $data['facebook'] ?? null,
        'instagram_url' => $data['instagram'] ?? null,
        'github_url' => $data['github'] ?? null,
        'portfolio_url' => $data['portfolio'] ?? null
    ];
}

/**
 * Extract employment details fields from POST data
 */
function getEmploymentDetailsFields($data) {
    return [
        'position' => $data['position'] ?? null,
        'job_title' => $data['jobTitle'] ?? null,
        'department' => $data['department'] ?? null,
        'sub_department' => $data['subDepartment'] ?? null,
        'team' => $data['team'] ?? null,
        'employment_type' => $data['employmentType'] ?? null,
        'employment_status' => $data['employmentStatus'] ?? null,
        'start_date' => $data['startDate'] ?? null,
        'probation_end_date' => $data['probationEndDate'] ?? null,
        'confirmation_date' => $data['confirmationDate'] ?? null,
        'end_date' => $data['endDate'] ?? null,
        'termination_reason' => $data['terminationReason'] ?? null,
        'work_location' => $data['workLocation'] ?? null,
        'work_location_type' => $data['workLocationType'] ?? null,
        'normal_working_hours' => $data['workingHours'] ?? null,
        'weekly_hours' => $data['weeklyHours'] ?? null,
        'shift_worker' => isset($data['shiftWorker']) ? ($data['shiftWorker'] === 'true' || $data['shiftWorker'] === true ? 1 : 0) : null,
        'shift_details' => $data['shiftDetails'] ?? null,
        'tax_number' => $data['taxNumber'] ?? null,
        'tax_status' => $data['taxStatus'] ?? null,
        'uif_number' => $data['uifNumber'] ?? null,
        'sdl_number' => $data['sdlNumber'] ?? null
    ];
}

/**
 * Extract contact info fields from POST data
 */
function getContactInfoFields($data) {
    return [
        'residential_address' => $data['residentialAddress'] ?? null,
        'residential_suburb' => $data['residentialSuburb'] ?? null,
        'residential_city' => $data['residentialCity'] ?? null,
        'residential_province' => $data['residentialProvince'] ?? null,
        'residential_postal_code' => $data['residentialPostalCode'] ?? null,
        'postal_address' => $data['postalAddress'] ?? null,
        'postal_suburb' => $data['postalSuburb'] ?? null,
        'postal_city' => $data['postalCity'] ?? null,
        'postal_province' => $data['postalProvince'] ?? null,
        'postal_postal_code' => $data['postalPostalCode'] ?? null,
        'same_as_residential' => isset($data['sameAsResidential']) ? ($data['sameAsResidential'] === 'true' || $data['sameAsResidential'] === true ? 1 : 0) : null,
        'emergency_contact_name' => $data['emergencyContactName'] ?? null,
        'emergency_contact_relationship' => $data['emergencyContactRelationship'] ?? null,
        'emergency_contact_phone' => $data['emergencyContactPhone'] ?? null,
        'emergency_contact_email' => $data['emergencyContactEmail'] ?? null,
        'emergency_contact_address' => $data['emergencyContactAddress'] ?? null,
        'next_of_kin_name' => $data['nextOfKinName'] ?? null,
        'next_of_kin_relationship' => $data['nextOfKinRelationship'] ?? null,
        'next_of_kin_phone' => $data['nextOfKinPhone'] ?? null,
        'next_of_kin_id_number' => $data['nextOfKinIdNumber'] ?? null,
        'next_of_kin_address' => $data['nextOfKinAddress'] ?? null
    ];
}

/**
 * Extract banking details fields from POST data
 */
function getBankingDetailsFields($data) {
    return [
        'bank_name' => $data['bankName'] ?? null,
        'bank_account_number' => $data['bankAccountNumber'] ?? null,
        'account_holder_name' => $data['accountHolderName'] ?? null,
        'branch_code' => $data['branchCode'] ?? null,
        'branch_name' => $data['branchName'] ?? null,
        'account_type' => $data['accountType'] ?? null,
        'bank_verification_date' => $data['bankVerificationDate'] ?? null
    ];
}

/**
 * Generic function to update employee fields
 */
function updateEmployeeFields($pdo, $employeeId, $fields, $adminId) {
    if (empty($fields)) {
        return ['status' => 'error', 'message' => 'No fields to update'];
    }
    
    // Build SET clause
    $setClause = [];
    $params = [':employee_id' => $employeeId];
    
    foreach ($fields as $field => $value) {
        $paramName = ':' . $field;
        $setClause[] = "`$field` = $paramName";
        $params[$paramName] = $value;
    }
    
    $sql = "UPDATE employees SET " . implode(', ', $setClause) . " WHERE employee_id = :employee_id";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    
    if ($stmt->rowCount() > 0) {
        // Log the update
        logEmployeeUpdate($pdo, $employeeId, $fields, $adminId);
        
        return [
            'status' => 'success', 
            'message' => 'Employee updated successfully',
            'employee_id' => $employeeId
        ];
    } else {
        return ['status' => 'error', 'message' => 'No changes made or employee not found'];
    }
}

/**
 * Create a new employee
 */
function createEmployee($pdo) {
    // Extract required fields
    $requiredFields = ['full_name', 'email', 'id_number', 'position', 'department', 'employment_type', 'start_date'];
    
    foreach ($requiredFields as $field) {
        if (empty($_POST[$field])) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => "Field '$field' is required"]);
            return;
        }
    }
    
    // Generate employee code
    $employeeCode = generateEmployeeCode($pdo);
    
    // Prepare fields for insertion
    $fields = [
        'employee_code' => $employeeCode,
        'full_name' => $_POST['full_name'],
        'email' => $_POST['email'],
        'id_number' => $_POST['id_number'],
        'position' => $_POST['position'],
        'department' => $_POST['department'],
        'employment_type' => $_POST['employment_type'],
        'employment_status' => $_POST['employment_status'] ?? 'active',
        'start_date' => $_POST['start_date'],
        'created_by' => $_SESSION['user_id'],
        'created_at' => date('Y-m-d H:i:s')
    ];
    
    // Add optional fields if provided
    $optionalFields = [
        'known_as', 'title', 'phone', 'mobile_phone', 'date_of_birth', 'gender',
        'marital_status', 'nationality', 'work_location', 'tax_number'
    ];
    
    foreach ($optionalFields as $field) {
        if (!empty($_POST[$field])) {
            $fields[$field] = $_POST[$field];
        }
    }
    
    // Generate temporary password (employee will need to reset)
    $tempPassword = bin2hex(random_bytes(8));
    $fields['password_hash'] = password_hash($tempPassword, PASSWORD_DEFAULT);
    
    // Build INSERT query
    $columns = implode(', ', array_keys($fields));
    $placeholders = ':' . implode(', :', array_keys($fields));
    
    $sql = "INSERT INTO employees ($columns) VALUES ($placeholders)";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($fields);
    
    $newEmployeeId = $pdo->lastInsertId();
    
    // Log the creation
    logEmployeeUpdate($pdo, $newEmployeeId, ['action' => 'CREATE'], $_SESSION['user_id']);
    
    echo json_encode([
        'status' => 'success',
        'message' => 'Employee created successfully',
        'employee_id' => $newEmployeeId,
        'employee_code' => $employeeCode,
        'temporary_password' => $tempPassword // Only for immediate display, not stored
    ]);
}

/**
 * Delete an employee (soft delete by changing status)
 */
function deleteEmployee($pdo) {
    $employeeId = $_POST['employee_id'] ?? null;
    
    if (!$employeeId) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Employee ID is required']);
        return;
    }
    
    $reason = $_POST['reason'] ?? 'No reason provided';
    $adminId = $_SESSION['user_id'];
    
    // Soft delete by updating status
    $sql = "UPDATE employees SET 
            employment_status = 'terminated',
            end_date = CURDATE(),
            termination_reason = :reason,
            updated_by = :admin_id,
            updated_at = NOW()
            WHERE employee_id = :employee_id";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':reason' => $reason,
        ':admin_id' => $adminId,
        ':employee_id' => $employeeId
    ]);
    
    if ($stmt->rowCount() > 0) {
        // Log the deletion
        logEmployeeUpdate($pdo, $employeeId, [
            'action' => 'DELETE',
            'reason' => $reason,
            'status' => 'terminated'
        ], $adminId);
        
        echo json_encode([
            'status' => 'success',
            'message' => 'Employee terminated successfully'
        ]);
    } else {
        http_response_code(404);
        echo json_encode(['status' => 'error', 'message' => 'Employee not found']);
    }
}

/**
 * Log employee updates for audit trail
 */
function logEmployeeUpdate($pdo, $employeeId, $fields, $adminId) {
    try {
        $logData = [
            'employee_id' => $employeeId,
            'admin_id' => $adminId,
            'action' => 'UPDATE',
            'changed_fields' => json_encode(array_keys($fields)),
            'new_values' => json_encode($fields),
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'Unknown',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'
        ];
        
        $sql = "INSERT INTO employee_update_logs 
                (employee_id, admin_id, action, changed_fields, new_values, ip_address, user_agent, created_at) 
                VALUES (:employee_id, :admin_id, :action, :changed_fields, :new_values, :ip_address, :user_agent, NOW())";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($logData);
        
    } catch (Exception $e) {
        // Don't fail the main operation if logging fails
        error_log("Failed to log employee update: " . $e->getMessage());
    }
}

/**
 * Generate unique employee code
 */
function generateEmployeeCode($pdo) {
    // Get the latest employee code
    $sql = "SELECT MAX(employee_code) as last_code FROM employees WHERE employee_code LIKE 'EMP%'";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result['last_code']) {
        // Extract number and increment
        $lastNumber = (int) substr($result['last_code'], 3);
        $nextNumber = $lastNumber + 1;
    } else {
        $nextNumber = 1;
    }
    
    // Format as EMP001, EMP002, etc.
    return 'EMP' . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);
}
?>