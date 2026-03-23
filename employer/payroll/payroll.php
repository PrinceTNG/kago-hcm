<?php
/**
 * Payroll Management System API
 * South African Payroll with SARS Tax, UIF, SDL, and POPIA Compliance
 * 
 * @package PayrollSystem
 * @version 1.0.0
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Company-ID, X-API-Key');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Require database connection only
require_once __DIR__ . '/../config/database.php';

// ============================
// UTILITY FUNCTIONS
// ============================

/**
 * Validate JWT token
 */
function validateToken() {
    $headers = getallheaders();
    
    // Check for Authorization header
    if (!isset($headers['Authorization'])) {
        return false;
    }
    
    $authHeader = $headers['Authorization'];
    if (strpos($authHeader, 'Bearer ') !== 0) {
        return false;
    }
    
    $token = substr($authHeader, 7);
    
    // Decode JWT token (simplified - in production use a proper JWT library)
    $parts = explode('.', $token);
    if (count($parts) !== 3) {
        return false;
    }
    
    $payload = json_decode(base64_decode($parts[1]), true);
    
    // Check token expiration
    if (isset($payload['exp']) && $payload['exp'] < time()) {
        return false;
    }
    
    // Verify signature (simplified - in production verify with secret)
    return $payload;
}

/**
 * Check user permissions
 */
function checkPermission($user, $requiredPermission) {
    if (!$user) {
        return false;
    }
    
    $accessLevels = [
        'employee' => ['view_own_payslip', 'update_profile'],
        'manager' => ['view_department', 'approve_leave', 'view_payroll'],
        'admin' => ['manage_employees', 'process_payroll', 'view_reports'],
        'super_admin' => ['all']
    ];
    
    $userLevel = $user['access_level'] ?? 'employee';
    
    if ($userLevel === 'super_admin') {
        return true;
    }
    
    return in_array($requiredPermission, $accessLevels[$userLevel]);
}

/**
 * Log system activity
 */
function logActivity($db, $companyId, $userId, $action, $details = null) {
    try {
        $query = "INSERT INTO system_logs 
                 (company_id, user_id, user_type, action, details, ip_address, user_agent, created_at)
                 VALUES 
                 (:company_id, :user_id, :user_type, :action, :details, :ip, :agent, NOW())";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':company_id', $companyId);
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindValue(':user_type', 'admin');
        $stmt->bindParam(':action', $action);
        $stmt->bindParam(':details', $details);
        $stmt->bindValue(':ip', $_SERVER['REMOTE_ADDR'] ?? '');
        $stmt->bindValue(':agent', $_SERVER['HTTP_USER_AGENT'] ?? '');
        $stmt->execute();
    } catch (Exception $e) {
        // Silent fail for logging
    }
}

/**
 * Validate South African ID number
 */
function validateSAID($idNumber) {
    if (strlen($idNumber) !== 13 || !is_numeric($idNumber)) {
        return false;
    }
    
    // Extract birth date
    $year = substr($idNumber, 0, 2);
    $month = substr($idNumber, 2, 2);
    $day = substr($idNumber, 4, 2);
    
    // Add century
    $year = ($year < 50) ? "20$year" : "19$year";
    
    // Check if date is valid
    if (!checkdate($month, $day, $year)) {
        return false;
    }
    
    // Luhn algorithm check digit validation
    $sum = 0;
    for ($i = 0; $i < 12; $i++) {
        $digit = (int)$idNumber[$i];
        if ($i % 2 == 0) {
            $sum += $digit;
        } else {
            $product = $digit * 2;
            $sum += floor($product / 10) + ($product % 10);
        }
    }
    
    $checkDigit = (10 - ($sum % 10)) % 10;
    
    return $checkDigit == $idNumber[12];
}

// ============================
// PAYROLL CALCULATION FUNCTIONS
// ============================

/**
 * Calculate PAYE tax using SARS 2024 tax tables
 */
function calculatePAYE($annualIncome, $age, $periodType = 'monthly') {
    // SARS 2024 Tax Rebates
    $rebates = [
        'primary' => 17235,    // Under 65
        'secondary' => 9444,   // 65-74
        'tertiary' => 3145     // 75+
    ];
    
    // SARS 2024 Tax Thresholds
    $thresholds = [
        'under_65' => 95750,
        '65_74' => 148217,
        '75_over' => 165689
    ];
    
    // SARS 2024 Tax Brackets (Annual)
    $brackets = [
        ['from' => 0, 'to' => 237100, 'rate' => 0.18, 'deduction' => 0],
        ['from' => 237101, 'to' => 370500, 'rate' => 0.26, 'deduction' => 42678],
        ['from' => 370501, 'to' => 512800, 'rate' => 0.31, 'deduction' => 77362],
        ['from' => 512801, 'to' => 673000, 'rate' => 0.36, 'deduction' => 121475],
        ['from' => 673001, 'to' => 857900, 'rate' => 0.39, 'deduction' => 179147],
        ['from' => 857901, 'to' => 1817000, 'rate' => 0.41, 'deduction' => 251258],
        ['from' => 1817001, 'to' => 999999999, 'rate' => 0.45, 'deduction' => 644489]
    ];
    
    // Calculate tax based on brackets
    $tax = 0;
    foreach ($brackets as $bracket) {
        if ($annualIncome > $bracket['from']) {
            $bracketIncome = min($annualIncome, $bracket['to']) - $bracket['from'];
            $tax += $bracketIncome * $bracket['rate'];
        }
    }
    
    // Apply rebate based on age
    $rebate = $rebates['primary']; // Default for under 65
    if ($age >= 75) {
        $rebate = $rebates['primary'] + $rebates['secondary'] + $rebates['tertiary'];
    } elseif ($age >= 65) {
        $rebate = $rebates['primary'] + $rebates['secondary'];
    }
    
    // Apply rebate
    $tax -= $rebate;
    
    // Apply threshold
    $threshold = $thresholds['under_65'];
    if ($age >= 75) {
        $threshold = $thresholds['75_over'];
    } elseif ($age >= 65) {
        $threshold = $thresholds['65_74'];
    }
    
    if ($annualIncome <= $threshold) {
        $tax = 0;
    }
    
    // Ensure tax is not negative
    $tax = max(0, $tax);
    
    // Convert to period amount
    switch ($periodType) {
        case 'weekly':
            return $tax / 52;
        case 'biweekly':
            return $tax / 26;
        case 'semimonthly':
            return $tax / 24;
        case 'monthly':
        default:
            return $tax / 12;
    }
}

/**
 * Calculate UIF contribution
 */
function calculateUIF($grossPay, $employeeRate, $employerRate) {
    $maxUIF = 17712 / 12; // Monthly maximum for 2024
    
    $employeeUIF = min($grossPay * ($employeeRate / 100), $maxUIF);
    $employerUIF = min($grossPay * ($employerRate / 100), $maxUIF);
    
    return [
        'employee' => $employeeUIF,
        'employer' => $employerUIF,
        'total' => $employeeUIF + $employerUIF
    ];
}

/**
 * Calculate SDL
 */
function calculateSDL($grossPay, $sdlRate, $sdlMinAmount) {
    $sdlAmount = $grossPay * ($sdlRate / 100);
    return max($sdlAmount, $sdlMinAmount);
}

/**
 * Calculate medical aid tax credit
 */
function calculateMedicalAidCredit($numDependents, $periodType = 'monthly') {
    // Monthly medical tax credits for 2024
    $credits = [
        'main_member' => 364,
        'first_dependent' => 364,
        'additional_dependent' => 246
    ];
    
    $monthlyCredit = $credits['main_member'];
    
    if ($numDependents >= 1) {
        $monthlyCredit += $credits['first_dependent'];
    }
    
    if ($numDependents >= 2) {
        $monthlyCredit += ($numDependents - 1) * $credits['additional_dependent'];
    }
    
    // Convert to period amount
    switch ($periodType) {
        case 'weekly':
            return $monthlyCredit * 12 / 52;
        case 'biweekly':
            return $monthlyCredit * 12 / 26;
        case 'semimonthly':
            return $monthlyCredit / 2;
        case 'monthly':
        default:
            return $monthlyCredit;
    }
}

// ============================
// DATABASE FUNCTIONS
// ============================

/**
 * Get company settings
 */
function getCompanySettings($db, $companyId) {
    $query = "SELECT * FROM company_settings WHERE company_id = :company_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':company_id', $companyId);
    $stmt->execute();
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

/**
 * Get employee for payroll
 */
function getEmployeeForPayroll($db, $employeeId, $companyId) {
    $query = "SELECT 
                e.*,
                cs.uif_employee_rate,
                cs.uif_employer_rate,
                cs.sdl_rate,
                cs.sdl_min_amount,
                cs.medical_aid_rate,
                cs.pension_rate,
                cs.overtime_normal_rate,
                cs.overtime_weekend_rate,
                cs.overtime_holiday_rate
              FROM employees e
              LEFT JOIN company_settings cs ON e.company_id = cs.company_id
              WHERE e.employee_id = :employee_id 
              AND e.company_id = :company_id
              AND e.employment_status = 'active'";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':employee_id', $employeeId);
    $stmt->bindParam(':company_id', $companyId);
    $stmt->execute();
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

/**
 * Get active employees for company
 */
function getActiveEmployees($db, $companyId, $department = null) {
    $query = "SELECT * FROM employees 
              WHERE company_id = :company_id 
              AND employment_status = 'active'";
    
    if ($department) {
        $query .= " AND department = :department";
    }
    
    $query .= " ORDER BY full_name ASC";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':company_id', $companyId);
    
    if ($department) {
        $stmt->bindParam(':department', $department);
    }
    
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// ============================
// MAIN API HANDLER
// ============================

try {
    // Initialize database
    $database = new Database();
    $db = $database->getConnection();
    
    // Validate authentication
    $user = validateToken();
    
    if (!$user) {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'message' => 'Unauthorized: Invalid or expired token',
            'error_code' => 'UNAUTHORIZED'
        ]);
        exit;
    }
    
    // Get request method and data
    $method = $_SERVER['REQUEST_METHOD'];
    $data = json_decode(file_get_contents("php://input"), true);
    
    // Get URL path
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $segments = explode('/', trim($path, '/'));
    $endpoint = end($segments);
    
    // Get company ID from header or user data
    $companyId = $_SERVER['HTTP_X_COMPANY_ID'] ?? $user['company_id'] ?? null;
    
    if (!$companyId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Company ID required']);
        exit;
    }
    
    // Log API access
    logActivity($db, $companyId, $user['id'], "API_ACCESS", json_encode([
        'endpoint' => $endpoint,
        'method' => $method
    ]));
    
    // Route requests
    switch ($method) {
        case 'GET':
            handleGetRequest($db, $endpoint, $_GET, $user, $companyId);
            break;
            
        case 'POST':
            handlePostRequest($db, $endpoint, $data, $user, $companyId);
            break;
            
        case 'PUT':
            handlePutRequest($db, $endpoint, $data, $user, $companyId);
            break;
            
        case 'DELETE':
            handleDeleteRequest($db, $endpoint, $data, $user, $companyId);
            break;
            
        default:
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    }
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error',
        'error' => $e->getMessage()
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'System error',
        'error' => $e->getMessage()
    ]);
}

// ============================
// REQUEST HANDLERS
// ============================

function handleGetRequest($db, $endpoint, $queryParams, $user, $companyId) {
    switch ($endpoint) {
        case 'payroll-stats':
            getPayrollStatistics($db, $companyId);
            break;
            
        case 'payroll-employees':
            getPayrollEmployees($db, $companyId, $queryParams);
            break;
            
        case 'payroll-periods':
            getPayrollPeriods($db, $companyId, $queryParams);
            break;
            
        case 'payroll-runs':
            getPayrollRuns($db, $companyId, $queryParams);
            break;
            
        case 'payroll-benefits':
            getPayrollBenefits($db, $companyId);
            break;
            
        case 'payslip':
            getPayslipData($db, $queryParams, $user, $companyId);
            break;
            
        case 'tax-tables':
            getTaxTables($db);
            break;
            
        case 'reports':
            getPayrollReports($db, $companyId, $queryParams);
            break;
            
        default:
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Endpoint not found']);
    }
}

function handlePostRequest($db, $endpoint, $data, $user, $companyId) {
    switch ($endpoint) {
        case 'create-payroll-period':
            createPayrollPeriod($db, $data, $user, $companyId);
            break;
            
        case 'process-payroll':
            processPayroll($db, $data, $user, $companyId);
            break;
            
        case 'approve-payroll':
            approvePayroll($db, $data, $user, $companyId);
            break;
            
        case 'process-payments':
            processPayments($db, $data, $user, $companyId);
            break;
            
        case 'generate-report':
            generatePayrollReport($db, $data, $user, $companyId);
            break;
            
        case 'calculate-payslip':
            calculateIndividualPayslip($db, $data, $user, $companyId);
            break;
            
        default:
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Endpoint not found']);
    }
}

function handlePutRequest($db, $endpoint, $data, $user, $companyId) {
    switch ($endpoint) {
        case 'update-employee-payroll':
            updateEmployeePayrollInfo($db, $data, $user, $companyId);
            break;
            
        case 'update-payroll-run':
            updatePayrollRun($db, $data, $user, $companyId);
            break;
            
        case 'update-benefits':
            updateCompanyBenefits($db, $data, $user, $companyId);
            break;
            
        default:
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Endpoint not found']);
    }
}

function handleDeleteRequest($db, $endpoint, $data, $user, $companyId) {
    switch ($endpoint) {
        case 'delete-payroll-period':
            deletePayrollPeriod($db, $data, $user, $companyId);
            break;
            
        case 'delete-payroll-run':
            deletePayrollRun($db, $data, $user, $companyId);
            break;
            
        default:
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Endpoint not found']);
    }
}

// ============================
// BUSINESS LOGIC FUNCTIONS
// ============================

function getPayrollStatistics($db, $companyId) {
    try {
        // Total active employees
        $query = "SELECT COUNT(*) as total_employees,
                         SUM(CASE WHEN employment_status = 'active' THEN 1 ELSE 0 END) as active_employees,
                         SUM(basic_salary) as total_monthly_salary
                  FROM employees 
                  WHERE company_id = :company_id";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':company_id', $companyId);
        $stmt->execute();
        $stats = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Recent payroll periods
        $periodQuery = "SELECT COUNT(*) as total_periods,
                               SUM(total_gross) as year_to_date_gross,
                               SUM(total_tax) as year_to_date_tax,
                               SUM(total_net) as year_to_date_net
                        FROM payroll_periods 
                        WHERE company_id = :company_id
                        AND YEAR(start_date) = YEAR(CURDATE())
                        AND status IN ('paid', 'reconciled')";
        
        $periodStmt = $db->prepare($periodQuery);
        $periodStmt->bindParam(':company_id', $companyId);
        $periodStmt->execute();
        $periodStats = $periodStmt->fetch(PDO::FETCH_ASSOC);
        
        // Pending payments
        $paymentQuery = "SELECT COUNT(*) as pending_payments,
                                SUM(amount) as pending_amount
                         FROM payroll_payments 
                         WHERE company_id = :company_id
                         AND status = 'pending'";
        
        $paymentStmt = $db->prepare($paymentQuery);
        $paymentStmt->bindParam(':company_id', $companyId);
        $paymentStmt->execute();
        $paymentStats = $paymentStmt->fetch(PDO::FETCH_ASSOC);
        
        // Department breakdown
        $deptQuery = "SELECT department, COUNT(*) as employee_count, 
                             SUM(basic_salary) as total_salary
                      FROM employees 
                      WHERE company_id = :company_id
                      AND employment_status = 'active'
                      GROUP BY department";
        
        $deptStmt = $db->prepare($deptQuery);
        $deptStmt->bindParam(':company_id', $companyId);
        $deptStmt->execute();
        $departments = $deptStmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'data' => [
                'employee_stats' => $stats,
                'payroll_stats' => $periodStats,
                'payment_stats' => $paymentStats,
                'departments' => $departments,
                'timestamp' => date('Y-m-d H:i:s')
            ]
        ]);
        
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function getPayrollEmployees($db, $companyId, $params) {
    try {
        $conditions = ["company_id = :company_id"];
        $bindings = [':company_id' => $companyId];
        
        // Apply filters
        if (!empty($params['search'])) {
            $conditions[] = "(full_name LIKE :search OR employee_code LIKE :search OR email LIKE :search)";
            $bindings[':search'] = "%{$params['search']}%";
        }
        
        if (!empty($params['department'])) {
            $conditions[] = "department = :department";
            $bindings[':department'] = $params['department'];
        }
        
        if (!empty($params['status'])) {
            $conditions[] = "employment_status = :status";
            $bindings[':status'] = $params['status'];
        } else {
            $conditions[] = "employment_status = 'active'";
        }
        
        // Build WHERE clause
        $whereClause = implode(' AND ', $conditions);
        
        // Count total
        $countQuery = "SELECT COUNT(*) as total FROM employees WHERE {$whereClause}";
        $countStmt = $db->prepare($countQuery);
        foreach ($bindings as $key => $value) {
            $countStmt->bindValue($key, $value);
        }
        $countStmt->execute();
        $total = $countStmt->fetchColumn();
        
        // Pagination
        $page = max(1, intval($params['page'] ?? 1));
        $limit = min(100, max(10, intval($params['limit'] ?? 20)));
        $offset = ($page - 1) * $limit;
        
        // Get employees
        $query = "SELECT 
                    employee_id,
                    employee_code,
                    full_name,
                    email,
                    phone,
                    position,
                    department,
                    employment_type,
                    employment_status,
                    basic_salary,
                    housing_allowance,
                    transport_allowance,
                    communication_allowance,
                    other_allowances,
                    total_guaranteed_package,
                    payment_frequency,
                    tax_number,
                    uif_number,
                    bank_name,
                    bank_account_number,
                    branch_code,
                    start_date,
                    created_at
                  FROM employees 
                  WHERE {$whereClause}
                  ORDER BY full_name ASC
                  LIMIT :limit OFFSET :offset";
        
        $stmt = $db->prepare($query);
        foreach ($bindings as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        
        $employees = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Get unique departments for filter
        $deptQuery = "SELECT DISTINCT department FROM employees 
                     WHERE company_id = :company_id 
                     AND department IS NOT NULL 
                     ORDER BY department";
        $deptStmt = $db->prepare($deptQuery);
        $deptStmt->bindParam(':company_id', $companyId);
        $deptStmt->execute();
        $departments = $deptStmt->fetchAll(PDO::FETCH_COLUMN, 0);
        
        echo json_encode([
            'success' => true,
            'data' => [
                'employees' => $employees,
                'departments' => $departments,
                'pagination' => [
                    'total' => $total,
                    'page' => $page,
                    'limit' => $limit,
                    'pages' => ceil($total / $limit)
                ]
            ]
        ]);
        
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function createPayrollPeriod($db, $data, $user, $companyId) {
    try {
        // Validate required fields
        $required = ['period_name', 'period_type', 'start_date', 'end_date', 'payment_date'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => "Missing required field: {$field}"]);
                return;
            }
        }
        
        // Validate dates
        $startDate = new DateTime($data['start_date']);
        $endDate = new DateTime($data['end_date']);
        $paymentDate = new DateTime($data['payment_date']);
        
        if ($endDate <= $startDate) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'End date must be after start date']);
            return;
        }
        
        if ($paymentDate < $endDate) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Payment date cannot be before end date']);
            return;
        }
        
        // Check for overlapping periods
        $checkQuery = "SELECT COUNT(*) as count FROM payroll_periods 
                      WHERE company_id = :company_id 
                      AND (
                        (start_date <= :end_date AND end_date >= :start_date)
                        OR payment_date = :payment_date
                      )
                      AND status NOT IN ('cancelled')";
        
        $checkStmt = $db->prepare($checkQuery);
        $checkStmt->bindParam(':company_id', $companyId);
        $checkStmt->bindParam(':start_date', $data['start_date']);
        $checkStmt->bindParam(':end_date', $data['end_date']);
        $checkStmt->bindParam(':payment_date', $data['payment_date']);
        $checkStmt->execute();
        
        if ($checkStmt->fetchColumn() > 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Payroll period overlaps with existing period']);
            return;
        }
        
        // Create period
        $query = "INSERT INTO payroll_periods 
                  (company_id, period_name, period_type, start_date, end_date, 
                   payment_date, status, created_by, created_at)
                  VALUES 
                  (:company_id, :period_name, :period_type, :start_date, :end_date,
                   :payment_date, 'draft', :created_by, NOW())";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':company_id', $companyId);
        $stmt->bindParam(':period_name', $data['period_name']);
        $stmt->bindParam(':period_type', $data['period_type']);
        $stmt->bindParam(':start_date', $data['start_date']);
        $stmt->bindParam(':end_date', $data['end_date']);
        $stmt->bindParam(':payment_date', $data['payment_date']);
        $stmt->bindParam(':created_by', $user['id']);
        
        if ($stmt->execute()) {
            $periodId = $db->lastInsertId();
            
            // Log activity
            logActivity($db, $companyId, $user['id'], "PAYROLL_PERIOD_CREATED", json_encode([
                'period_id' => $periodId,
                'period_name' => $data['period_name']
            ]));
            
            echo json_encode([
                'success' => true,
                'message' => 'Payroll period created successfully',
                'period_id' => $periodId
            ]);
        } else {
            throw new Exception('Failed to create payroll period');
        }
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function processPayroll($db, $data, $user, $companyId) {
    try {
        // Begin transaction
        $db->beginTransaction();
        
        // Validate input
        if (empty($data['period_id'])) {
            throw new Exception('Period ID required');
        }
        
        $periodId = $data['period_id'];
        
        // Get period details
        $periodQuery = "SELECT * FROM payroll_periods 
                       WHERE period_id = :period_id 
                       AND company_id = :company_id
                       AND status = 'draft'";
        
        $periodStmt = $db->prepare($periodQuery);
        $periodStmt->bindParam(':period_id', $periodId);
        $periodStmt->bindParam(':company_id', $companyId);
        $periodStmt->execute();
        $period = $periodStmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$period) {
            throw new Exception('Payroll period not found or not in draft status');
        }
        
        // Get company settings
        $companySettings = getCompanySettings($db, $companyId);
        
        // Get active employees (or specific employees if provided)
        $employeeIds = [];
        if (!empty($data['employee_ids']) && is_array($data['employee_ids'])) {
            // Use provided employee IDs
            $employeeIds = $data['employee_ids'];
        } else {
            // Get all active employees
            $employees = getActiveEmployees($db, $companyId, $data['department'] ?? null);
            $employeeIds = array_column($employees, 'employee_id');
        }
        
        if (empty($employeeIds)) {
            throw new Exception('No employees found for payroll processing');
        }
        
        // Initialize totals
        $totals = [
            'total_gross' => 0,
            'total_tax' => 0,
            'total_uif_employee' => 0,
            'total_uif_employer' => 0,
            'total_sdl' => 0,
            'total_deductions' => 0,
            'total_net' => 0,
            'total_employer_cost' => 0,
            'employee_count' => 0
        ];
        
        // Process each employee
        foreach ($employeeIds as $employeeId) {
            // Get employee details
            $employee = getEmployeeForPayroll($db, $employeeId, $companyId);
            
            if (!$employee) {
                continue;
            }
            
            // Calculate age for tax
            $dob = new DateTime($employee['date_of_birth']);
            $today = new DateTime();
            $age = $today->diff($dob)->y;
            
            // Calculate basic pay
            $basicSalary = $employee['basic_salary'] ?? 0;
            
            // Calculate allowances
            $allowances = [
                'housing' => $employee['housing_allowance'] ?? 0,
                'transport' => $employee['transport_allowance'] ?? 0,
                'communication' => $employee['communication_allowance'] ?? 0,
                'other' => $employee['other_allowances'] ?? 0
            ];
            
            $totalAllowances = array_sum($allowances);
            
            // Calculate overtime (simplified - in production, get from timesheets)
            $overtimeHours = $data['overtime_hours'][$employeeId] ?? 0;
            $overtimeRate = $companySettings['overtime_normal_rate'] ?? 150;
            $overtimePay = ($overtimeHours * ($basicSalary / 160)) * ($overtimeRate / 100);
            
            // Calculate gross pay
            $grossPay = $basicSalary + $totalAllowances + $overtimePay;
            
            // Calculate PAYE tax
            $annualIncome = $grossPay * 12; // Convert to annual
            $payeTax = calculatePAYE($annualIncome, $age, $period['period_type']);
            
            // Calculate UIF
            $uif = calculateUIF(
                $grossPay,
                $companySettings['uif_employee_rate'] ?? 1,
                $companySettings['uif_employer_rate'] ?? 1
            );
            
            // Calculate SDL
            $sdl = calculateSDL(
                $grossPay,
                $companySettings['sdl_rate'] ?? 1,
                $companySettings['sdl_min_amount'] ?? 500
            );
            
            // Calculate medical aid contribution
            $medicalAidRate = $companySettings['medical_aid_rate'] ?? 50;
            $medicalAidEmployee = $grossPay * ($medicalAidRate / 100);
            $medicalAidEmployer = $medicalAidEmployee * 0.5; // 50% employer contribution
            
            // Calculate pension
            $pensionRate = $companySettings['pension_rate'] ?? 15;
            $pensionEmployee = $grossPay * ($pensionRate / 100);
            $pensionEmployer = $pensionEmployee; // 100% match
            
            // Calculate other deductions
            $otherDeductions = $data['other_deductions'][$employeeId] ?? 0;
            
            // Calculate total deductions
            $totalDeductions = $payeTax + $uif['employee'] + $medicalAidEmployee + 
                              $pensionEmployee + $otherDeductions;
            
            // Calculate net pay
            $netPay = $grossPay - $totalDeductions;
            
            // Calculate employer cost
            $employerCost = $grossPay + $uif['employer'] + $sdl + 
                           $medicalAidEmployer + $pensionEmployer;
            
            // Insert payroll run
            $runQuery = "INSERT INTO payroll_runs 
                        (period_id, employee_id, basic_salary, regular_pay, overtime_pay, allowances,
                         total_earnings, gross_pay, paye_tax, uif_employee, uif_employer, sdl_employer,
                         medical_aid_employee, medical_aid_employer, pension_employee, pension_employer,
                         other_deductions, total_deductions, net_pay, employer_cost, status, created_at)
                        VALUES 
                        (:period_id, :employee_id, :basic_salary, :regular_pay, :overtime_pay, :allowances,
                         :total_earnings, :gross_pay, :paye_tax, :uif_employee, :uif_employer, :sdl_employer,
                         :medical_aid_employee, :medical_aid_employer, :pension_employee, :pension_employer,
                         :other_deductions, :total_deductions, :net_pay, :employer_cost, 'calculated', NOW())";
            
            $runStmt = $db->prepare($runQuery);
            $runStmt->bindParam(':period_id', $periodId);
            $runStmt->bindParam(':employee_id', $employeeId);
            $runStmt->bindParam(':basic_salary', $basicSalary);
            $runStmt->bindParam(':regular_pay', $grossPay);
            $runStmt->bindParam(':overtime_pay', $overtimePay);
            $runStmt->bindParam(':allowances', $totalAllowances);
            $runStmt->bindParam(':total_earnings', $grossPay);
            $runStmt->bindParam(':gross_pay', $grossPay);
            $runStmt->bindParam(':paye_tax', $payeTax);
            $runStmt->bindParam(':uif_employee', $uif['employee']);
            $runStmt->bindParam(':uif_employer', $uif['employer']);
            $runStmt->bindParam(':sdl_employer', $sdl);
            $runStmt->bindParam(':medical_aid_employee', $medicalAidEmployee);
            $runStmt->bindParam(':medical_aid_employer', $medicalAidEmployer);
            $runStmt->bindParam(':pension_employee', $pensionEmployee);
            $runStmt->bindParam(':pension_employer', $pensionEmployer);
            $runStmt->bindParam(':other_deductions', $otherDeductions);
            $runStmt->bindParam(':total_deductions', $totalDeductions);
            $runStmt->bindParam(':net_pay', $netPay);
            $runStmt->bindParam(':employer_cost', $employerCost);
            $runStmt->execute();
            
            // Update totals
            $totals['total_gross'] += $grossPay;
            $totals['total_tax'] += $payeTax;
            $totals['total_uif_employee'] += $uif['employee'];
            $totals['total_uif_employer'] += $uif['employer'];
            $totals['total_sdl'] += $sdl;
            $totals['total_deductions'] += $totalDeductions;
            $totals['total_net'] += $netPay;
            $totals['total_employer_cost'] += $employerCost;
            $totals['employee_count']++;
            
            // Insert allowances breakdown
            foreach ($allowances as $type => $amount) {
                if ($amount > 0) {
                    $allowanceQuery = "INSERT INTO payroll_allowances 
                                      (run_id, allowance_type, amount, taxable, created_at)
                                      VALUES 
                                      (:run_id, :type, :amount, 1, NOW())";
                    
                    $allowanceStmt = $db->prepare($allowanceQuery);
                    $allowanceStmt->bindValue(':run_id', $db->lastInsertId());
                    $allowanceStmt->bindParam(':type', $type);
                    $allowanceStmt->bindParam(':amount', $amount);
                    $allowanceStmt->execute();
                }
            }
        }
        
        // Update period totals and status
        $updatePeriodQuery = "UPDATE payroll_periods 
                             SET total_gross = :total_gross,
                                 total_deductions = :total_deductions,
                                 total_net = :total_net,
                                 total_tax = :total_tax,
                                 total_uif = :total_uif,
                                 total_sdl = :total_sdl,
                                 status = 'calculated',
                                 processed_by = :processed_by,
                                 processed_at = NOW()
                             WHERE period_id = :period_id";
        
        $updateStmt = $db->prepare($updatePeriodQuery);
        $updateStmt->bindParam(':total_gross', $totals['total_gross']);
        $updateStmt->bindParam(':total_deductions', $totals['total_deductions']);
        $updateStmt->bindParam(':total_net', $totals['total_net']);
        $updateStmt->bindParam(':total_tax', $totals['total_tax']);
        $updateStmt->bindParam(':total_uif', $totals['total_uif_employee']);
        $updateStmt->bindParam(':total_sdl', $totals['total_sdl']);
        $updateStmt->bindParam(':processed_by', $user['id']);
        $updateStmt->bindParam(':period_id', $periodId);
        $updateStmt->execute();
        
        // Log activity
        logActivity($db, $companyId, $user['id'], "PAYROLL_PROCESSED", json_encode([
            'period_id' => $periodId,
            'employee_count' => $totals['employee_count'],
            'total_gross' => $totals['total_gross'],
            'total_net' => $totals['total_net']
        ]));
        
        // Commit transaction
        $db->commit();
        
        echo json_encode([
            'success' => true,
            'message' => 'Payroll processed successfully',
            'data' => [
                'period_id' => $periodId,
                'summary' => $totals
            ]
        ]);
        
    } catch (Exception $e) {
        $db->rollBack();
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function calculateIndividualPayslip($db, $data, $user, $companyId) {
    try {
        if (empty($data['employee_id'])) {
            throw new Exception('Employee ID required');
        }
        
        $employeeId = $data['employee_id'];
        
        // Get employee details
        $employee = getEmployeeForPayroll($db, $employeeId, $companyId);
        
        if (!$employee) {
            throw new Exception('Employee not found');
        }
        
        // Get company settings
        $companySettings = getCompanySettings($db, $companyId);
        
        // Calculate age
        $dob = new DateTime($employee['date_of_birth']);
        $today = new DateTime();
        $age = $today->diff($dob)->y;
        
        // Calculate basic pay
        $basicSalary = $employee['basic_salary'] ?? 0;
        
        // Calculate allowances
        $allowances = [
            'housing' => $employee['housing_allowance'] ?? 0,
            'transport' => $employee['transport_allowance'] ?? 0,
            'communication' => $employee['communication_allowance'] ?? 0,
            'other' => $employee['other_allowances'] ?? 0
        ];
        
        $totalAllowances = array_sum($allowances);
        
        // Get overtime hours from input or default to 0
        $overtimeHours = $data['overtime_hours'] ?? 0;
        $overtimeRate = $companySettings['overtime_normal_rate'] ?? 150;
        $overtimePay = ($overtimeHours * ($basicSalary / 160)) * ($overtimeRate / 100);
        
        // Calculate gross pay
        $grossPay = $basicSalary + $totalAllowances + $overtimePay;
        
        // Calculate PAYE tax
        $annualIncome = $grossPay * 12;
        $payeTax = calculatePAYE($annualIncome, $age, 'monthly');
        
        // Calculate UIF
        $uif = calculateUIF(
            $grossPay,
            $companySettings['uif_employee_rate'] ?? 1,
            $companySettings['uif_employer_rate'] ?? 1
        );
        
        // Calculate SDL
        $sdl = calculateSDL(
            $grossPay,
            $companySettings['sdl_rate'] ?? 1,
            $companySettings['sdl_min_amount'] ?? 500
        );
        
        // Calculate medical aid
        $medicalAidRate = $companySettings['medical_aid_rate'] ?? 50;
        $medicalAidEmployee = $grossPay * ($medicalAidRate / 100);
        $medicalAidEmployer = $medicalAidEmployee * 0.5;
        
        // Calculate pension
        $pensionRate = $companySettings['pension_rate'] ?? 15;
        $pensionEmployee = $grossPay * ($pensionRate / 100);
        $pensionEmployer = $pensionEmployee;
        
        // Other deductions
        $otherDeductions = $data['other_deductions'] ?? 0;
        
        // Total deductions
        $totalDeductions = $payeTax + $uif['employee'] + $medicalAidEmployee + 
                          $pensionEmployee + $otherDeductions;
        
        // Net pay
        $netPay = $grossPay - $totalDeductions;
        
        // Employer cost
        $employerCost = $grossPay + $uif['employer'] + $sdl + 
                       $medicalAidEmployer + $pensionEmployer;
        
        // Build payslip data
        $payslip = [
            'employee' => [
                'name' => $employee['full_name'],
                'employee_code' => $employee['employee_code'],
                'department' => $employee['department'],
                'position' => $employee['position'],
                'tax_number' => $employee['tax_number']
            ],
            'earnings' => [
                'basic_salary' => $basicSalary,
                'allowances' => $allowances,
                'total_allowances' => $totalAllowances,
                'overtime_hours' => $overtimeHours,
                'overtime_pay' => $overtimePay,
                'gross_pay' => $grossPay
            ],
            'deductions' => [
                'paye_tax' => $payeTax,
                'uif_employee' => $uif['employee'],
                'medical_aid_employee' => $medicalAidEmployee,
                'pension_employee' => $pensionEmployee,
                'other_deductions' => $otherDeductions,
                'total_deductions' => $totalDeductions
            ],
            'employer_contributions' => [
                'uif_employer' => $uif['employer'],
                'sdl' => $sdl,
                'medical_aid_employer' => $medicalAidEmployer,
                'pension_employer' => $pensionEmployer,
                'total_employer_cost' => $employerCost
            ],
            'summary' => [
                'gross_pay' => $grossPay,
                'total_deductions' => $totalDeductions,
                'net_pay' => $netPay,
                'employer_cost' => $employerCost
            ],
            'calculation_date' => date('Y-m-d H:i:s')
        ];
        
        echo json_encode([
            'success' => true,
            'data' => $payslip
        ]);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function getPayslipData($db, $params, $user, $companyId) {
    try {
        if (empty($params['employee_id'])) {
            throw new Exception('Employee ID required');
        }
        
        $employeeId = $params['employee_id'];
        $periodId = $params['period_id'] ?? null;
        
        // Check if employee has permission
        if ($user['access_level'] !== 'super_admin' && 
            $user['access_level'] !== 'admin' && 
            $user['id'] != $employeeId) {
            throw new Exception('Unauthorized to view this payslip');
        }
        
        if ($periodId) {
            // Get specific payroll run
            $query = "SELECT 
                        pr.*,
                        e.full_name,
                        e.employee_code,
                        e.department,
                        e.position,
                        e.tax_number,
                        e.bank_name,
                        e.bank_account_number,
                        e.branch_code,
                        p.period_name,
                        p.start_date,
                        p.end_date,
                        p.payment_date
                      FROM payroll_runs pr
                      JOIN employees e ON pr.employee_id = e.employee_id
                      JOIN payroll_periods p ON pr.period_id = p.period_id
                      WHERE pr.employee_id = :employee_id
                      AND pr.period_id = :period_id
                      AND e.company_id = :company_id";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':employee_id', $employeeId);
            $stmt->bindParam(':period_id', $periodId);
            $stmt->bindParam(':company_id', $companyId);
            $stmt->execute();
            
            $payslip = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$payslip) {
                throw new Exception('Payslip not found for specified period');
            }
            
            // Get allowances breakdown
            $allowanceQuery = "SELECT * FROM payroll_allowances 
                              WHERE run_id = :run_id";
            $allowanceStmt = $db->prepare($allowanceQuery);
            $allowanceStmt->bindValue(':run_id', $payslip['run_id']);
            $allowanceStmt->execute();
            $allowances = $allowanceStmt->fetchAll(PDO::FETCH_ASSOC);
            
            $payslip['allowances_breakdown'] = $allowances;
            
        } else {
            // Get latest payslip
            $query = "SELECT 
                        pr.*,
                        e.full_name,
                        e.employee_code,
                        e.department,
                        e.position,
                        e.tax_number,
                        e.bank_name,
                        e.bank_account_number,
                        e.branch_code,
                        p.period_name,
                        p.start_date,
                        p.end_date,
                        p.payment_date
                      FROM payroll_runs pr
                      JOIN employees e ON pr.employee_id = e.employee_id
                      JOIN payroll_periods p ON pr.period_id = p.period_id
                      WHERE pr.employee_id = :employee_id
                      AND e.company_id = :company_id
                      ORDER BY p.end_date DESC
                      LIMIT 1";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':employee_id', $employeeId);
            $stmt->bindParam(':company_id', $companyId);
            $stmt->execute();
            
            $payslip = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$payslip) {
                // No payroll runs yet, return basic employee info
                $query = "SELECT 
                            employee_id,
                            full_name,
                            employee_code,
                            department,
                            position,
                            basic_salary,
                            housing_allowance,
                            transport_allowance,
                            communication_allowance,
                            other_allowances,
                            tax_number,
                            bank_name,
                            bank_account_number,
                            branch_code
                          FROM employees 
                          WHERE employee_id = :employee_id
                          AND company_id = :company_id";
                
                $stmt = $db->prepare($query);
                $stmt->bindParam(':employee_id', $employeeId);
                $stmt->bindParam(':company_id', $companyId);
                $stmt->execute();
                
                $payslip = $stmt->fetch(PDO::FETCH_ASSOC);
                $payslip['status'] = 'no_payroll_data';
            }
        }
        
        echo json_encode([
            'success' => true,
            'data' => $payslip
        ]);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function approvePayroll($db, $data, $user, $companyId) {
    try {
        if (empty($data['period_id'])) {
            throw new Exception('Period ID required');
        }
        
        $periodId = $data['period_id'];
        
        // Check if user has permission
        if (!checkPermission($user, 'approve_payroll')) {
            throw new Exception('Insufficient permissions');
        }
        
        // Start transaction
        $db->beginTransaction();
        
        // Update period status
        $query = "UPDATE payroll_periods 
                 SET status = 'approved',
                     approved_by = :approved_by,
                     approved_at = NOW()
                 WHERE period_id = :period_id 
                 AND company_id = :company_id
                 AND status = 'calculated'";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':period_id', $periodId);
        $stmt->bindParam(':company_id', $companyId);
        $stmt->bindParam(':approved_by', $user['id']);
        $stmt->execute();
        
        if ($stmt->rowCount() === 0) {
            throw new Exception('Payroll period not found or not in calculated status');
        }
        
        // Update payroll runs status
        $runQuery = "UPDATE payroll_runs 
                    SET status = 'approved'
                    WHERE period_id = :period_id
                    AND status = 'calculated'";
        
        $runStmt = $db->prepare($runQuery);
        $runStmt->bindParam(':period_id', $periodId);
        $runStmt->execute();
        
        // Log activity
        logActivity($db, $companyId, $user['id'], "PAYROLL_APPROVED", json_encode([
            'period_id' => $periodId
        ]));
        
        $db->commit();
        
        echo json_encode([
            'success' => true,
            'message' => 'Payroll approved successfully'
        ]);
        
    } catch (Exception $e) {
        $db->rollBack();
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function processPayments($db, $data, $user, $companyId) {
    try {
        if (empty($data['period_id'])) {
            throw new Exception('Period ID required');
        }
        
        $periodId = $data['period_id'];
        
        // Start transaction
        $db->beginTransaction();
        
        // Get approved payroll runs
        $query = "SELECT pr.run_id, pr.employee_id, pr.net_pay,
                         e.full_name, e.bank_account_number, 
                         e.bank_name, e.branch_code, e.account_holder_name
                  FROM payroll_runs pr
                  JOIN employees e ON pr.employee_id = e.employee_id
                  WHERE pr.period_id = :period_id 
                  AND pr.status = 'approved'
                  AND pr.net_pay > 0
                  AND e.bank_account_number IS NOT NULL";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':period_id', $periodId);
        $stmt->execute();
        $runs = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (empty($runs)) {
            throw new Exception('No approved payroll runs found for payment');
        }
        
        $processedCount = 0;
        $totalAmount = 0;
        $paymentMethod = $data['payment_method'] ?? 'bank_transfer';
        
        foreach ($runs as $run) {
            // Generate unique reference
            $reference = 'PAY' . date('Ymd') . str_pad($run['run_id'], 6, '0', STR_PAD_LEFT);
            
            // Create payment record
            $paymentQuery = "INSERT INTO payroll_payments 
                            (run_id, employee_id, payment_date, amount, payment_method,
                             bank_name, account_number, branch_code, reference_number,
                             status, processed_by, processed_at)
                            VALUES 
                            (:run_id, :employee_id, NOW(), :amount, :payment_method,
                             :bank_name, :account_number, :branch_code, :reference,
                             'processing', :processed_by, NOW())";
            
            $paymentStmt = $db->prepare($paymentQuery);
            $paymentStmt->bindParam(':run_id', $run['run_id']);
            $paymentStmt->bindParam(':employee_id', $run['employee_id']);
            $paymentStmt->bindParam(':amount', $run['net_pay']);
            $paymentStmt->bindParam(':payment_method', $paymentMethod);
            $paymentStmt->bindParam(':bank_name', $run['bank_name']);
            $paymentStmt->bindParam(':account_number', $run['bank_account_number']);
            $paymentStmt->bindParam(':branch_code', $run['branch_code']);
            $paymentStmt->bindParam(':reference', $reference);
            $paymentStmt->bindParam(':processed_by', $user['id']);
            $paymentStmt->execute();
            
            // Update payroll run status
            $updateQuery = "UPDATE payroll_runs 
                           SET status = 'paid', 
                               paid_at = NOW(),
                               payment_method = :payment_method,
                               bank_reference = :reference
                           WHERE run_id = :run_id";
            
            $updateStmt = $db->prepare($updateQuery);
            $updateStmt->bindParam(':run_id', $run['run_id']);
            $updateStmt->bindParam(':payment_method', $paymentMethod);
            $updateStmt->bindParam(':reference', $reference);
            $updateStmt->execute();
            
            $processedCount++;
            $totalAmount += $run['net_pay'];
        }
        
        // Update period status
        $periodQuery = "UPDATE payroll_periods 
                       SET status = 'paid',
                           paid_at = NOW()
                       WHERE period_id = :period_id";
        
        $periodStmt = $db->prepare($periodQuery);
        $periodStmt->bindParam(':period_id', $periodId);
        $periodStmt->execute();
        
        // Log payment batch
        $batchQuery = "INSERT INTO payment_batches 
                      (company_id, period_id, total_amount, employee_count,
                       payment_method, processed_by, processed_at)
                      VALUES 
                      (:company_id, :period_id, :amount, :count,
                       :method, :processed_by, NOW())";
        
        $batchStmt = $db->prepare($batchQuery);
        $batchStmt->bindParam(':company_id', $companyId);
        $batchStmt->bindParam(':period_id', $periodId);
        $batchStmt->bindParam(':amount', $totalAmount);
        $batchStmt->bindParam(':count', $processedCount);
        $batchStmt->bindParam(':method', $paymentMethod);
        $batchStmt->bindParam(':processed_by', $user['id']);
        $batchStmt->execute();
        
        // Log activity
        logActivity($db, $companyId, $user['id'], "PAYMENTS_PROCESSED", json_encode([
            'period_id' => $periodId,
            'employee_count' => $processedCount,
            'total_amount' => $totalAmount
        ]));
        
        $db->commit();
        
        echo json_encode([
            'success' => true,
            'message' => 'Payments processed successfully',
            'data' => [
                'processed_count' => $processedCount,
                'total_amount' => $totalAmount,
                'payment_method' => $paymentMethod
            ]
        ]);
        
    } catch (Exception $e) {
        $db->rollBack();
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

// ============================
// ADDITIONAL SUPPORT FUNCTIONS
// ============================

function getPayrollPeriods($db, $companyId, $params) {
    try {
        $conditions = ["company_id = :company_id"];
        $bindings = [':company_id' => $companyId];
        
        // Apply filters
        if (!empty($params['year'])) {
            $conditions[] = "YEAR(start_date) = :year";
            $bindings[':year'] = $params['year'];
        }
        
        if (!empty($params['status'])) {
            $conditions[] = "status = :status";
            $bindings[':status'] = $params['status'];
        }
        
        if (!empty($params['search'])) {
            $conditions[] = "period_name LIKE :search";
            $bindings[':search'] = "%{$params['search']}%";
        }
        
        $whereClause = implode(' AND ', $conditions);
        
        // Count total
        $countQuery = "SELECT COUNT(*) FROM payroll_periods WHERE {$whereClause}";
        $countStmt = $db->prepare($countQuery);
        foreach ($bindings as $key => $value) {
            $countStmt->bindValue($key, $value);
        }
        $countStmt->execute();
        $total = $countStmt->fetchColumn();
        
        // Pagination
        $page = max(1, intval($params['page'] ?? 1));
        $limit = min(100, max(10, intval($params['limit'] ?? 20)));
        $offset = ($page - 1) * $limit;
        
        // Get periods
        $query = "SELECT 
                    period_id,
                    period_name,
                    period_type,
                    start_date,
                    end_date,
                    payment_date,
                    status,
                    total_gross,
                    total_net,
                    total_tax,
                    total_uif,
                    total_sdl,
                    created_at,
                    processed_at,
                    approved_at,
                    paid_at
                  FROM payroll_periods 
                  WHERE {$whereClause}
                  ORDER BY start_date DESC
                  LIMIT :limit OFFSET :offset";
        
        $stmt = $db->prepare($query);
        foreach ($bindings as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        
        $periods = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'data' => [
                'periods' => $periods,
                'pagination' => [
                    'total' => $total,
                    'page' => $page,
                    'limit' => $limit,
                    'pages' => ceil($total / $limit)
                ]
            ]
        ]);
        
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function getPayrollBenefits($db, $companyId) {
    try {
        // Get company benefits
        $query = "SELECT 
                 medical_aid_rate,
                 pension_rate,
                 annual_bonus_rate,
                 leave_days_per_year,
                 uif_employee_rate,
                 uif_employer_rate,
                 sdl_rate,
                 sdl_min_amount,
                 overtime_normal_rate,
                 overtime_weekend_rate,
                 overtime_holiday_rate,
                 minimum_wage_amount
                 FROM company_settings 
                 WHERE company_id = :company_id";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':company_id', $companyId);
        $stmt->execute();
        $companyBenefits = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Get optional benefits
        $optionalQuery = "SELECT 
                         benefit_id,
                         benefit_name,
                         description,
                         benefit_type,
                         rate,
                         amount,
                         who_pays,
                         is_enabled,
                         is_mandatory,
                         applicable_to
                         FROM optional_benefits 
                         WHERE company_id = :company_id
                         ORDER BY benefit_name";
        
        $optionalStmt = $db->prepare($optionalQuery);
        $optionalStmt->bindParam(':company_id', $companyId);
        $optionalStmt->execute();
        $optionalBenefits = $optionalStmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'data' => [
                'company_benefits' => $companyBenefits,
                'optional_benefits' => $optionalBenefits
            ]
        ]);
        
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function updateCompanyBenefits($db, $data, $user, $companyId) {
    try {
        if (empty($data['company_benefits'])) {
            throw new Exception('No benefit data provided');
        }
        
        $benefits = $data['company_benefits'];
        
        $query = "UPDATE company_settings 
                 SET medical_aid_rate = :medical_aid_rate,
                     pension_rate = :pension_rate,
                     annual_bonus_rate = :annual_bonus_rate,
                     leave_days_per_year = :leave_days,
                     uif_employee_rate = :uif_employee,
                     uif_employer_rate = :uif_employer,
                     sdl_rate = :sdl_rate,
                     sdl_min_amount = :sdl_min,
                     overtime_normal_rate = :overtime_normal,
                     overtime_weekend_rate = :overtime_weekend,
                     overtime_holiday_rate = :overtime_holiday,
                     minimum_wage_amount = :minimum_wage,
                     updated_at = NOW(),
                     updated_by = :updated_by
                 WHERE company_id = :company_id";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':medical_aid_rate', $benefits['medical_aid_rate']);
        $stmt->bindParam(':pension_rate', $benefits['pension_rate']);
        $stmt->bindParam(':annual_bonus_rate', $benefits['annual_bonus_rate']);
        $stmt->bindParam(':leave_days', $benefits['leave_days_per_year']);
        $stmt->bindParam(':uif_employee', $benefits['uif_employee_rate']);
        $stmt->bindParam(':uif_employer', $benefits['uif_employer_rate']);
        $stmt->bindParam(':sdl_rate', $benefits['sdl_rate']);
        $stmt->bindParam(':sdl_min', $benefits['sdl_min_amount']);
        $stmt->bindParam(':overtime_normal', $benefits['overtime_normal_rate']);
        $stmt->bindParam(':overtime_weekend', $benefits['overtime_weekend_rate']);
        $stmt->bindParam(':overtime_holiday', $benefits['overtime_holiday_rate']);
        $stmt->bindParam(':minimum_wage', $benefits['minimum_wage_amount']);
        $stmt->bindParam(':updated_by', $user['id']);
        $stmt->bindParam(':company_id', $companyId);
        
        $stmt->execute();
        
        // Update optional benefits if provided
        if (!empty($data['optional_benefits']) && is_array($data['optional_benefits'])) {
            foreach ($data['optional_benefits'] as $benefit) {
                if (empty($benefit['benefit_id'])) {
                    // Insert new benefit
                    $insertQuery = "INSERT INTO optional_benefits 
                                   (company_id, benefit_name, description, benefit_type,
                                    rate, amount, who_pays, is_enabled, is_mandatory,
                                    applicable_to, created_at)
                                   VALUES 
                                   (:company_id, :name, :desc, :type,
                                    :rate, :amount, :who_pays, :enabled, :mandatory,
                                    :applicable_to, NOW())";
                    
                    $insertStmt = $db->prepare($insertQuery);
                    $insertStmt->bindParam(':company_id', $companyId);
                    $insertStmt->bindParam(':name', $benefit['benefit_name']);
                    $insertStmt->bindParam(':desc', $benefit['description']);
                    $insertStmt->bindParam(':type', $benefit['benefit_type']);
                    $insertStmt->bindParam(':rate', $benefit['rate']);
                    $insertStmt->bindParam(':amount', $benefit['amount']);
                    $insertStmt->bindParam(':who_pays', $benefit['who_pays']);
                    $insertStmt->bindParam(':enabled', $benefit['is_enabled'], PDO::PARAM_BOOL);
                    $insertStmt->bindParam(':mandatory', $benefit['is_mandatory'], PDO::PARAM_BOOL);
                    $insertStmt->bindParam(':applicable_to', $benefit['applicable_to']);
                    $insertStmt->execute();
                    
                } else {
                    // Update existing benefit
                    $updateQuery = "UPDATE optional_benefits 
                                   SET benefit_name = :name,
                                       description = :desc,
                                       benefit_type = :type,
                                       rate = :rate,
                                       amount = :amount,
                                       who_pays = :who_pays,
                                       is_enabled = :enabled,
                                       is_mandatory = :mandatory,
                                       applicable_to = :applicable_to,
                                       updated_at = NOW()
                                   WHERE benefit_id = :benefit_id
                                   AND company_id = :company_id";
                    
                    $updateStmt = $db->prepare($updateQuery);
                    $updateStmt->bindParam(':name', $benefit['benefit_name']);
                    $updateStmt->bindParam(':desc', $benefit['description']);
                    $updateStmt->bindParam(':type', $benefit['benefit_type']);
                    $updateStmt->bindParam(':rate', $benefit['rate']);
                    $updateStmt->bindParam(':amount', $benefit['amount']);
                    $updateStmt->bindParam(':who_pays', $benefit['who_pays']);
                    $updateStmt->bindParam(':enabled', $benefit['is_enabled'], PDO::PARAM_BOOL);
                    $updateStmt->bindParam(':mandatory', $benefit['is_mandatory'], PDO::PARAM_BOOL);
                    $updateStmt->bindParam(':applicable_to', $benefit['applicable_to']);
                    $updateStmt->bindParam(':benefit_id', $benefit['benefit_id']);
                    $updateStmt->bindParam(':company_id', $companyId);
                    $updateStmt->execute();
                }
            }
        }
        
        // Log activity
        logActivity($db, $companyId, $user['id'], "BENEFITS_UPDATED", json_encode([
            'updated_fields' => array_keys($benefits)
        ]));
        
        echo json_encode([
            'success' => true,
            'message' => 'Benefits updated successfully'
        ]);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function generatePayrollReport($db, $data, $user, $companyId) {
    try {
        if (empty($data['report_type'])) {
            throw new Exception('Report type required');
        }
        
        $reportType = $data['report_type'];
        $startDate = $data['start_date'] ?? date('Y-m-01');
        $endDate = $data['end_date'] ?? date('Y-m-t');
        $format = $data['format'] ?? 'json';
        
        $reportData = [];
        
        switch ($reportType) {
            case 'monthly_summary':
                $reportData = generateMonthlySummaryReport($db, $companyId, $startDate, $endDate);
                break;
                
            case 'employee_earnings':
                $reportData = generateEmployeeEarningsReport($db, $companyId, $startDate, $endDate);
                break;
                
            case 'tax_summary':
                $reportData = generateTaxSummaryReport($db, $companyId, $startDate, $endDate);
                break;
                
            case 'department_summary':
                $reportData = generateDepartmentSummaryReport($db, $companyId, $startDate, $endDate);
                break;
                
            default:
                throw new Exception('Invalid report type');
        }
        
        // Save report to database
        $query = "INSERT INTO payroll_reports 
                  (company_id, report_type, period_start, period_end, 
                   format, data, generated_by, generated_at)
                  VALUES 
                  (:company_id, :report_type, :start_date, :end_date,
                   :format, :data, :generated_by, NOW())";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':company_id', $companyId);
        $stmt->bindParam(':report_type', $reportType);
        $stmt->bindParam(':start_date', $startDate);
        $stmt->bindParam(':end_date', $endDate);
        $stmt->bindParam(':format', $format);
        $stmt->bindParam(':data', json_encode($reportData));
        $stmt->bindParam(':generated_by', $user['id']);
        $stmt->execute();
        
        $reportId = $db->lastInsertId();
        
        // Log activity
        logActivity($db, $companyId, $user['id'], "REPORT_GENERATED", json_encode([
            'report_type' => $reportType,
            'report_id' => $reportId
        ]));
        
        echo json_encode([
            'success' => true,
            'message' => 'Report generated successfully',
            'data' => [
                'report_id' => $reportId,
                'report_type' => $reportType,
                'period' => [
                    'start' => $startDate,
                    'end' => $endDate
                ],
                'summary' => $reportData['summary'] ?? [],
                'records' => count($reportData['data'] ?? [])
            ]
        ]);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

// Helper function for monthly summary report
function generateMonthlySummaryReport($db, $companyId, $startDate, $endDate) {
    $query = "SELECT 
                p.period_name,
                p.start_date,
                p.end_date,
                p.payment_date,
                p.status,
                COUNT(pr.run_id) as employee_count,
                SUM(pr.gross_pay) as total_gross,
                SUM(pr.paye_tax) as total_tax,
                SUM(pr.uif_employee + pr.uif_employer) as total_uif,
                SUM(pr.sdl_employer) as total_sdl,
                SUM(pr.total_deductions) as total_deductions,
                SUM(pr.net_pay) as total_net,
                SUM(pr.employer_cost) as total_employer_cost
              FROM payroll_periods p
              LEFT JOIN payroll_runs pr ON p.period_id = pr.period_id
              WHERE p.company_id = :company_id
              AND p.start_date >= :start_date
              AND p.end_date <= :end_date
              GROUP BY p.period_id
              ORDER BY p.start_date DESC";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':company_id', $companyId);
    $stmt->bindParam(':start_date', $startDate);
    $stmt->bindParam(':end_date', $endDate);
    $stmt->execute();
    
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calculate totals
    $summary = [
        'total_periods' => count($data),
        'total_employees' => array_sum(array_column($data, 'employee_count')),
        'total_gross' => array_sum(array_column($data, 'total_gross')),
        'total_tax' => array_sum(array_column($data, 'total_tax')),
        'total_uif' => array_sum(array_column($data, 'total_uif')),
        'total_sdl' => array_sum(array_column($data, 'total_sdl')),
        'total_net' => array_sum(array_column($data, 'total_net'))
    ];
    
    return [
        'data' => $data,
        'summary' => $summary
    ];
}

// Helper function for employee earnings report
function generateEmployeeEarningsReport($db, $companyId, $startDate, $endDate) {
    $query = "SELECT 
                e.full_name,
                e.employee_code,
                e.department,
                e.position,
                COUNT(pr.run_id) as periods_paid,
                SUM(pr.gross_pay) as total_gross,
                SUM(pr.paye_tax) as total_tax,
                SUM(pr.uif_employee) as total_uif,
                SUM(pr.total_deductions) as total_deductions,
                SUM(pr.net_pay) as total_net
              FROM employees e
              JOIN payroll_runs pr ON e.employee_id = pr.employee_id
              JOIN payroll_periods p ON pr.period_id = p.period_id
              WHERE e.company_id = :company_id
              AND e.employment_status = 'active'
              AND p.start_date >= :start_date
              AND p.end_date <= :end_date
              GROUP BY e.employee_id
              ORDER BY e.full_name";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':company_id', $companyId);
    $stmt->bindParam(':start_date', $startDate);
    $stmt->bindParam(':end_date', $endDate);
    $stmt->execute();
    
    return [
        'data' => $stmt->fetchAll(PDO::FETCH_ASSOC),
        'summary' => [
            'total_employees' => $stmt->rowCount(),
            'period_range' => "$startDate to $endDate"
        ]
    ];
}

// ============================
// ERROR HANDLING AND CLEANUP
// ============================

function cleanupResources($db = null) {
    if ($db) {
        $db = null;
    }
}

// Register shutdown function
register_shutdown_function('cleanupResources');

?>