<?php
/**
 * Payroll Operations API - humancapital2
 * Actions: get_statistics, get_departments, get_employees (available), get_payroll_records, get_payroll_details,
 *          add_to_payroll, update_payroll, get_benefits, get_payroll_periods, get_payslip
 */
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$mysqli = new mysqli('localhost', 'root', '', 'humancapital2');
if ($mysqli->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}
$mysqli->set_charset('utf8mb4');

// Create payroll tables if not exist
$mysqli->query("CREATE TABLE IF NOT EXISTS payroll_records (
    payroll_id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id INT NOT NULL,
    basic_salary DECIMAL(12,2) DEFAULT 0,
    payment_frequency VARCHAR(20) DEFAULT 'monthly',
    gross_pay DECIMAL(12,2) DEFAULT 0,
    total_benefits DECIMAL(12,2) DEFAULT 0,
    tax_paye DECIMAL(12,2) DEFAULT 0,
    uif DECIMAL(12,2) DEFAULT 0,
    sdl DECIMAL(12,2) DEFAULT 0,
    garnishee_amount DECIMAL(12,2) DEFAULT 0,
    net_pay DECIMAL(12,2) DEFAULT 0,
    status VARCHAR(20) DEFAULT 'active',
    effective_date DATE DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_employee (employee_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$mysqli->query("CREATE TABLE IF NOT EXISTS employee_benefits (
    id INT AUTO_INCREMENT PRIMARY KEY,
    payroll_id INT NOT NULL,
    benefit_type VARCHAR(50) DEFAULT NULL,
    benefit_name VARCHAR(255) DEFAULT NULL,
    amount DECIMAL(12,2) DEFAULT 0,
    percentage DECIMAL(5,2) DEFAULT 0,
    company_contribution DECIMAL(12,2) DEFAULT 0,
    employee_contribution DECIMAL(12,2) DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_payroll (payroll_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$mysqli->query("CREATE TABLE IF NOT EXISTS payroll_periods (
    id INT AUTO_INCREMENT PRIMARY KEY,
    period_name VARCHAR(100) NOT NULL,
    period_type VARCHAR(20) DEFAULT 'monthly',
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    payment_date DATE NOT NULL,
    status VARCHAR(20) DEFAULT 'draft',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Link to employer/payroll/SQL schema: sars_tax_tables for PAYE
$mysqli->query("CREATE TABLE IF NOT EXISTS sars_tax_tables (
    tax_year YEAR NOT NULL,
    tax_type VARCHAR(20) DEFAULT 'annual',
    bracket_from DECIMAL(12,2) NOT NULL,
    bracket_to DECIMAL(12,2) NOT NULL,
    fixed_amount DECIMAL(12,2) DEFAULT 0.00,
    percentage DECIMAL(5,2) NOT NULL,
    rebate DECIMAL(10,2) DEFAULT 0.00,
    threshold DECIMAL(10,2) DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (tax_year, tax_type, bracket_from),
    INDEX idx_tax_year (tax_year),
    INDEX idx_tax_type (tax_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$res = $mysqli->query("SELECT 1 FROM sars_tax_tables LIMIT 1");
if (!$res || $res->num_rows === 0) {
    $y = (int)date('Y');
    $brackets = [
        [$y, 'annual', 0, 237100, 0, 18, 17235, 95750],
        [$y, 'annual', 237101, 370500, 42678, 26, 17235, 95750],
        [$y, 'annual', 370501, 512800, 77362, 31, 17235, 95750],
        [$y, 'annual', 512801, 673000, 121475, 36, 17235, 95750],
        [$y, 'annual', 673001, 857900, 179147, 39, 17235, 95750],
        [$y, 'annual', 857901, 1817000, 251258, 41, 17235, 95750],
        [$y, 'annual', 1817001, 999999999, 644489, 45, 17235, 95750],
    ];
    $stmt = $mysqli->prepare("INSERT IGNORE INTO sars_tax_tables (tax_year, tax_type, bracket_from, bracket_to, fixed_amount, percentage, rebate, threshold) VALUES (?,?,?,?,?,?,?,?)");
    foreach ($brackets as $b) { $stmt->bind_param("isdddddd", $b[0], $b[1], $b[2], $b[3], $b[4], $b[5], $b[6], $b[7]); $stmt->execute(); }
}

// Create company_settings table if not exist (needed for reports)
$mysqli->query("CREATE TABLE IF NOT EXISTS company_settings (
    company_id INT AUTO_INCREMENT PRIMARY KEY,
    company_name VARCHAR(255) NOT NULL DEFAULT 'Company',
    trading_name VARCHAR(255),
    email VARCHAR(150) DEFAULT '',
    phone VARCHAR(20) DEFAULT '',
    sars_paye_reference VARCHAR(50) DEFAULT '',
    sars_income_tax_number VARCHAR(50) DEFAULT '',
    sars_uif_reference VARCHAR(50) DEFAULT '',
    sars_sdl_reference VARCHAR(50) DEFAULT '',
    tax_year YEAR DEFAULT 2024,
    uif_contribution DECIMAL(5,2) DEFAULT 1.00,
    sdl_contribution DECIMAL(5,2) DEFAULT 1.00,
    skills_levy DECIMAL(5,2) DEFAULT 0.50,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$csCheck = $mysqli->query("SELECT 1 FROM company_settings LIMIT 1");
if (!$csCheck || $csCheck->num_rows === 0) {
    $mysqli->query("INSERT INTO company_settings (company_name, email, phone) VALUES ('KagoHC', 'payroll@kagohc.co.za', '+27 11 123 4567')");
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];
$input = null;
if ($method === 'POST' || $method === 'PUT') {
    $raw = file_get_contents('php://input');
    $input = json_decode($raw, true) ?: [];
    if (empty($action) && $input && !empty($input['action'])) $action = $input['action'];
}

// ---- setup_database (run full SQL schema) ----
if ($action === 'setup_database') {
    $results = [];
    $tables = [
        'payroll_records' => true,
        'employee_benefits' => true,
        'payroll_periods' => true,
        'sars_tax_tables' => true,
        'company_settings' => true
    ];
    // Check each table
    foreach (array_keys($tables) as $t) {
        $r = $mysqli->query("SELECT 1 FROM $t LIMIT 1");
        $results[$t] = $r !== false ? 'exists' : 'missing';
    }
    // Check employees table
    $r = $mysqli->query("SELECT COUNT(*) AS c FROM employees");
    $empCount = $r ? (int)$r->fetch_assoc()['c'] : 0;
    $results['employees'] = $empCount > 0 ? "exists ($empCount records)" : 'empty or missing';
    
    jsonOut(['success' => true, 'message' => 'Database schema verified', 'tables' => $results]);
}

function jsonOut($data) {
    echo json_encode($data);
    exit;
}

/** PAYE from sars_tax_tables (annual brackets); matches build/Php/payroll/api/endpoints/payslips.php logic */
function calculatePAYE($mysqli, $annualIncome, $taxYear = null) {
    if ($taxYear === null) $taxYear = (int)date('Y');
    $annualIncome = (float)$annualIncome;
    $stmt = $mysqli->prepare("SELECT bracket_from, bracket_to, fixed_amount, percentage, rebate FROM sars_tax_tables WHERE tax_year = ? AND tax_type = 'annual' ORDER BY bracket_from ASC");
    $stmt->bind_param('i', $taxYear);
    $stmt->execute();
    $res = $stmt->get_result();
    $brackets = [];
    while ($row = $res->fetch_assoc()) $brackets[] = $row;
    if (empty($brackets)) {
        return max(0, round($annualIncome * 0.18 - 17235, 2));
    }
    $paye = 0;
    $cumulativeTax = 0;
    $rebate = isset($brackets[0]['rebate']) ? (float)$brackets[0]['rebate'] : 17235;
    foreach ($brackets as $b) {
        $from = (float)$b['bracket_from'];
        $to = $b['bracket_to'] !== null ? (float)$b['bracket_to'] : 999999999;
        $rate = (float)$b['percentage'] / 100;
        if ($annualIncome <= $from) break;
        if ($annualIncome <= $to) {
            $cumulativeTax += ($annualIncome - $from) * $rate;
            break;
        }
        $cumulativeTax += ($to - $from) * $rate;
    }
    return max(0, round($cumulativeTax - $rebate, 2));
}

// Status column for employees (support both)
$statusCol = 'status';
$r = $mysqli->query("SHOW COLUMNS FROM employees LIKE 'employment_status'");
if ($r && $r->num_rows > 0) $statusCol = 'employment_status';

// ---- get_departments ----
if ($action === 'get_departments') {
    $res = $mysqli->query("SELECT DISTINCT department FROM employees WHERE department IS NOT NULL AND department != '' ORDER BY department");
    $list = [];
    while ($row = $res->fetch_assoc()) $list[] = $row['department'];
    jsonOut(['success' => true, 'departments' => $list]);
}

// ---- get_statistics ----
if ($action === 'get_statistics') {
    $stmt = $mysqli->query("SELECT COUNT(*) AS c FROM employees WHERE " . $statusCol . " NOT IN ('terminated')");
    $totalEmp = $stmt ? (int)$stmt->fetch_assoc()['c'] : 0;
    $stmt = $mysqli->query("SELECT COUNT(*) AS c FROM employees WHERE " . $statusCol . " = 'active'");
    $activeEmp = $stmt ? (int)$stmt->fetch_assoc()['c'] : 0;
    $stmt = $mysqli->query("SELECT COALESCE(SUM(gross_pay),0) AS s, COALESCE(SUM(net_pay),0) AS n, COALESCE(SUM(tax_paye),0) AS t FROM payroll_records WHERE status = 'active'");
    $row = $stmt ? $stmt->fetch_assoc() : ['s' => 0, 'n' => 0, 't' => 0];
    $totalGross = (float)($row['s'] ?? 0);
    $totalNet = (float)($row['n'] ?? 0);
    $totalTax = (float)($row['t'] ?? 0);
    $stmt = $mysqli->query("SELECT COALESCE(SUM(gross_pay),0) AS y FROM payroll_records WHERE status = 'active' AND YEAR(updated_at) = YEAR(CURDATE())");
    $ytdGross = $stmt ? (float)$stmt->fetch_assoc()['y'] : 0;
    $stmt = $mysqli->query("SELECT COALESCE(SUM(tax_paye),0) AS y FROM payroll_records WHERE status = 'active' AND YEAR(updated_at) = YEAR(CURDATE())");
    $ytdTax = $stmt ? (float)$stmt->fetch_assoc()['y'] : 0;
    jsonOut([
        'success' => true,
        'statistics' => [
            'active_employees' => $activeEmp,
            'total_monthly_payroll' => $totalGross,
            'average_salary' => $activeEmp ? $totalGross / $activeEmp : 0,
            'total_tax_liability' => $totalTax
        ],
        'employee_stats' => [
            'total_employees' => $totalEmp,
            'active_employees' => $activeEmp,
            'total_monthly_salary' => $totalGross,
            'pending_payments' => 0,
            'year_to_date_gross' => $ytdGross,
            'year_to_date_tax' => $ytdTax,
            'year_to_date_net' => $ytdGross - $ytdTax
        ]
    ]);
}

// ---- get_employees (available to add to payroll - not yet in payroll_records or terminated) ----
if ($action === 'get_employees') {
    $search = $mysqli->real_escape_string($_GET['search'] ?? '');
    $department = $mysqli->real_escape_string($_GET['department'] ?? '');
    $status = $mysqli->real_escape_string($_GET['status'] ?? 'active');
    $where = ["e." . $statusCol . " = ?"];
    $params = [$status];
    $types = 's';
    if ($search !== '') {
        $s = "%{$search}%";
        $where[] = "(e.full_name LIKE ? OR e.employee_code LIKE ? OR e.email LIKE ?)";
        $params = array_merge($params, [$s, $s, $s]);
        $types .= 'sss';
    }
    if ($department !== '') {
        $where[] = "e.department = ?";
        $params[] = $department;
        $types .= 's';
    }
    $whereSQL = implode(' AND ', $where);
    $sql = "SELECT e.employee_id, e.employee_code, e.full_name, e.email, e.position, e.department, e.employment_type, e.start_date, e.status,
            p.payroll_id, p.basic_salary, p.gross_pay, p.net_pay, p.payment_frequency
            FROM employees e
            LEFT JOIN payroll_records p ON e.employee_id = p.employee_id AND p.status != 'terminated'
            WHERE $whereSQL AND (p.payroll_id IS NULL OR p.status = 'terminated')
            ORDER BY e.full_name ASC";
    $stmt = $mysqli->prepare($sql);
    if ($params) $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $res = $stmt->get_result();
    $list = [];
    while ($row = $res->fetch_assoc()) {
        $list[] = [
            'employee_id' => (int)$row['employee_id'],
            'employee_code' => $row['employee_code'],
            'full_name' => $row['full_name'],
            'email' => $row['email'],
            'position' => $row['position'],
            'department' => $row['department'],
            'employment_type' => $row['employment_type'],
            'start_date' => $row['start_date'],
            'status' => $row['status'],
            'payroll_id' => $row['payroll_id'],
            'basic_salary' => (float)($row['basic_salary'] ?? 0),
            'gross_pay' => (float)($row['gross_pay'] ?? 0),
            'net_pay' => (float)($row['net_pay'] ?? 0),
            'payment_frequency' => $row['payment_frequency'] ?? 'monthly'
        ];
    }
    jsonOut(['success' => true, 'employees' => $list]);
}

// ---- list_payroll_employees (all active employees with optional payroll data - for Employees tab) ----
if ($action === 'list_payroll_employees') {
    $search = $mysqli->real_escape_string($_GET['search'] ?? '');
    $department = $mysqli->real_escape_string($_GET['department'] ?? '');
    $status = $mysqli->real_escape_string($_GET['status'] ?? '');
    $page = max(1, (int)($_GET['page'] ?? 1));
    $limit = max(1, min(100, (int)($_GET['limit'] ?? $_GET['pageSize'] ?? 20)));
    $offset = ($page - 1) * $limit;
    $where = ["(e." . $statusCol . " IS NULL OR e." . $statusCol . " != 'terminated')"];
    $params = [];
    $types = '';
    if ($search !== '') {
        $s = "%{$search}%";
        $where[] = "(e.full_name LIKE ? OR e.employee_code LIKE ? OR e.email LIKE ?)";
        $params[] = $s; $params[] = $s; $params[] = $s;
        $types .= 'sss';
    }
    if ($department !== '') {
        $where[] = "e.department = ?";
        $params[] = $department;
        $types .= 's';
    }
    if ($status === 'on_payroll') {
        $where[] = "p.payroll_id IS NOT NULL AND (p.status IS NULL OR p.status != 'terminated')";
    } elseif ($status === 'not_on_payroll') {
        $where[] = "p.payroll_id IS NULL";
    } elseif ($status !== '') {
        $where[] = "p.status = ?";
        $params[] = $status;
        $types .= 's';
    }
    $whereSQL = implode(' AND ', $where);
    $countSql = "SELECT COUNT(*) AS total FROM employees e LEFT JOIN payroll_records p ON e.employee_id = p.employee_id AND (p.status IS NULL OR p.status != 'terminated') WHERE $whereSQL";
    $stmt = $mysqli->prepare($countSql);
    if ($params) $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $total = (int)$stmt->get_result()->fetch_assoc()['total'];
    $params[] = $limit; $params[] = $offset;
    $types .= 'ii';
    $sql = "SELECT e.employee_id, e.employee_code, e.full_name, e.email, e.position, e.department, e.employment_type,
            COALESCE(e." . $statusCol . ", 'active') AS employment_status,
            p.payroll_id, p.basic_salary, p.payment_frequency, p.gross_pay, p.total_benefits, p.tax_paye, p.uif, p.sdl, p.net_pay, p.status AS payroll_status, p.effective_date, p.updated_at
            FROM employees e
            LEFT JOIN payroll_records p ON e.employee_id = p.employee_id AND (p.status IS NULL OR p.status != 'terminated')
            WHERE $whereSQL
            ORDER BY p.updated_at DESC, e.full_name ASC
            LIMIT ? OFFSET ?";
    $stmt = $mysqli->prepare($sql);
        $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $res = $stmt->get_result();
    $records = [];
    while ($row = $res->fetch_assoc()) {
        $records[] = [
            'payroll_id' => $row['payroll_id'] ? (int)$row['payroll_id'] : null,
            'employee_id' => (int)$row['employee_id'],
            'employee_code' => $row['employee_code'],
            'full_name' => $row['full_name'],
            'email' => $row['email'],
            'position' => $row['position'],
            'department' => $row['department'],
            'employment_type' => $row['employment_type'],
            'employment_status' => $row['employment_status'] ?? 'active',
            'basic_salary' => $row['basic_salary'] !== null ? (float)$row['basic_salary'] : 0,
            'payment_frequency' => $row['payment_frequency'] ?? 'monthly',
            'gross_pay' => $row['gross_pay'] !== null ? (float)$row['gross_pay'] : 0,
            'total_benefits' => $row['total_benefits'] !== null ? (float)$row['total_benefits'] : 0,
            'tax_paye' => $row['tax_paye'] !== null ? (float)$row['tax_paye'] : 0,
            'uif' => $row['uif'] !== null ? (float)$row['uif'] : 0,
            'sdl' => $row['sdl'] !== null ? (float)$row['sdl'] : 0,
            'net_pay' => $row['net_pay'] !== null ? (float)$row['net_pay'] : 0,
            'effective_date' => $row['effective_date'],
            'updated_at' => $row['updated_at'],
            'on_payroll' => !empty($row['payroll_id'])
        ];
    }
    jsonOut([
        'success' => true,
        'records' => $records,
        'employees' => $records,
        'total' => $total,
        'page' => $page,
        'pageSize' => $limit,
        'pagination' => ['total' => $total, 'page' => $page, 'limit' => $limit]
    ]);
}

// ---- get_payroll_records (list of employees on payroll only - legacy) ----
if ($action === 'get_payroll_records') {
    $search = $mysqli->real_escape_string($_GET['search'] ?? '');
    $department = $mysqli->real_escape_string($_GET['department'] ?? '');
    $status = $mysqli->real_escape_string($_GET['status'] ?? '');
    $page = max(1, (int)($_GET['page'] ?? 1));
    $limit = max(1, min(100, (int)($_GET['limit'] ?? $_GET['pageSize'] ?? 20)));
    $offset = ($page - 1) * $limit;
    $where = ["p.status != 'terminated'"];
    $params = [];
    $types = '';
    if ($search !== '') {
        $s = "%{$search}%";
        $where[] = "(e.full_name LIKE ? OR e.employee_code LIKE ? OR e.email LIKE ?)";
        $params[] = $s; $params[] = $s; $params[] = $s;
        $types .= 'sss';
    }
    if ($department !== '') {
        $where[] = "e.department = ?";
        $params[] = $department;
        $types .= 's';
    }
    if ($status !== '') {
        $where[] = "p.status = ?";
        $params[] = $status;
        $types .= 's';
    }
    $whereSQL = implode(' AND ', $where);
    $countSql = "SELECT COUNT(*) AS total FROM payroll_records p JOIN employees e ON p.employee_id = e.employee_id WHERE $whereSQL";
    $stmt = $mysqli->prepare($countSql);
    if ($params) $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $total = (int)$stmt->get_result()->fetch_assoc()['total'];
    $params[] = $limit; $params[] = $offset;
    $types .= 'ii';
    $sql = "SELECT p.payroll_id, p.employee_id, p.basic_salary, p.payment_frequency, p.gross_pay, p.total_benefits, p.tax_paye, p.uif, p.sdl, p.net_pay, p.status AS payroll_status, p.effective_date, p.updated_at,
            e.employee_code, e.full_name, e.email, e.position, e.department, e.employment_type, COALESCE(e." . $statusCol . ", e.status) AS employment_status
            FROM payroll_records p
            JOIN employees e ON p.employee_id = e.employee_id
            WHERE $whereSQL
            ORDER BY p.updated_at DESC
            LIMIT ? OFFSET ?";
    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $res = $stmt->get_result();
    $records = [];
    while ($row = $res->fetch_assoc()) {
        $records[] = [
            'payroll_id' => (int)$row['payroll_id'],
            'employee_id' => (int)$row['employee_id'],
            'employee_code' => $row['employee_code'],
            'full_name' => $row['full_name'],
            'email' => $row['email'],
            'position' => $row['position'],
            'department' => $row['department'],
            'employment_type' => $row['employment_type'],
            'employment_status' => $row['employment_status'] ?? $row['payroll_status'],
            'basic_salary' => (float)$row['basic_salary'],
            'payment_frequency' => $row['payment_frequency'],
            'gross_pay' => (float)$row['gross_pay'],
            'total_benefits' => (float)$row['total_benefits'],
            'tax_paye' => (float)$row['tax_paye'],
            'uif' => (float)$row['uif'],
            'sdl' => (float)$row['sdl'],
            'net_pay' => (float)$row['net_pay'],
            'effective_date' => $row['effective_date'],
            'updated_at' => $row['updated_at']
        ];
    }
    jsonOut([
        'success' => true,
        'records' => $records,
        'employees' => $records,
        'total' => $total,
        'page' => $page,
        'pageSize' => $limit,
        'pagination' => ['total' => $total, 'page' => $page, 'limit' => $limit]
    ]);
}

// ---- get_payroll_details ----
if ($action === 'get_payroll_details') {
    $id = (int)($_GET['id'] ?? 0);
    if (!$id) { jsonOut(['success' => false, 'message' => 'Payroll ID required']); }
    $stmt = $mysqli->prepare("SELECT p.*, e.employee_code, e.full_name, e.email, e.position, e.department, e.employment_type FROM payroll_records p JOIN employees e ON p.employee_id = e.employee_id WHERE p.payroll_id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    if (!$row) { jsonOut(['success' => false, 'message' => 'Record not found']); }
    $stmt2 = $mysqli->prepare("SELECT * FROM employee_benefits WHERE payroll_id = ? AND is_active = 1");
    $stmt2->bind_param('i', $id);
    $stmt2->execute();
    $benefits = [];
    $r = $stmt2->get_result();
    while ($b = $r->fetch_assoc()) $benefits[] = $b;
    $row['benefits'] = $benefits;
    jsonOut(['success' => true, 'record' => $row]);
}

// ---- get_benefits (default company rates) ----
if ($action === 'get_benefits') {
    jsonOut([
            'success' => true,
        'data' => [
            'company_benefits' => [
                'uif_employee_rate' => 1,
                'uif_employer_rate' => 1,
                'sdl_rate' => 1,
                'sdl_min_amount' => 500,
                'medical_aid_rate' => 5,
                'pension_rate' => 7.5,
                'annual_bonus_rate' => 8.33,
                'leave_days_per_year' => 21,
                'overtime_normal_rate' => 150,
                'overtime_weekend_rate' => 200,
                'overtime_holiday_rate' => 250,
                'minimum_wage_amount' => 4500
            ],
            'optional_benefits' => []
        ]
    ]);
}

// ---- get_payroll_periods ----
if ($action === 'get_payroll_periods') {
    $res = $mysqli->query("SELECT id, period_name, period_type, start_date, end_date, payment_date, status, created_at FROM payroll_periods ORDER BY start_date DESC LIMIT 24");
    $periods = [];
    while ($row = $res->fetch_assoc()) $periods[] = $row;
    jsonOut(['success' => true, 'data' => ['periods' => $periods]]);
}

// ---- create_payroll_period ----
if ($action === 'create_payroll_period' && ($method === 'POST')) {
    $name = $mysqli->real_escape_string($input['period_name'] ?? 'Payroll ' . date('F Y'));
    $type = $mysqli->real_escape_string($input['period_type'] ?? 'monthly');
    $start = $input['start_date'] ?? date('Y-m-d');
    $end = $input['end_date'] ?? date('Y-m-t');
    $payment = $input['payment_date'] ?? date('Y-m-d');
    $stmt = $mysqli->prepare("INSERT INTO payroll_periods (period_name, period_type, start_date, end_date, payment_date, status) VALUES (?,?,?,?,?,'draft')");
    $stmt->bind_param("sssss", $name, $type, $start, $end, $payment);
    if (!$stmt->execute()) { jsonOut(['success' => false, 'message' => 'Failed to create period']); }
    jsonOut(['success' => true, 'message' => 'Period created', 'data' => ['period_id' => (int)$mysqli->insert_id]]);
}

// ---- process_payroll (stub: mark period as calculated) ----
if ($action === 'process_payroll' && $method === 'POST') {
    $periodId = (int)($input['period_id'] ?? 0);
    $employeeIds = $input['employee_ids'] ?? [];
    if ($periodId) {
        $mysqli->query("UPDATE payroll_periods SET status = 'calculated' WHERE id = $periodId");
    }
    $total = 0;
    foreach ($employeeIds as $eid) {
        $r = $mysqli->query("SELECT net_pay FROM payroll_records WHERE employee_id = " . (int)$eid . " AND status = 'active'");
        if ($r && $row = $r->fetch_assoc()) $total += (float)$row['net_pay'];
    }
    jsonOut(['success' => true, 'message' => 'Payroll processed', 'data' => ['summary' => ['total_net' => $total, 'employee_count' => count($employeeIds)]]]);
}

// ---- approve_payroll ---- 
if ($action === 'approve_payroll' && $method === 'POST') {
    $periodId = (int)($input['period_id'] ?? 0);
    if ($periodId) $mysqli->query("UPDATE payroll_periods SET status = 'approved' WHERE id = $periodId");
    jsonOut(['success' => true, 'message' => 'Payroll approved']);
}

// ---- process_payments ----
if ($action === 'process_payments' && $method === 'POST') {
    $periodId = (int)($input['period_id'] ?? 0);
    if ($periodId) $mysqli->query("UPDATE payroll_periods SET status = 'paid' WHERE id = $periodId");
    jsonOut(['success' => true, 'message' => 'Payments processed']);
}

// ---- get_payslip (reference format: build/Php/payroll/api/endpoints/payslips.php) ----
if ($action === 'get_payslip') {
    $empId = (int)($_GET['employee_id'] ?? $input['employee_id'] ?? 0);
    if (!$empId) { jsonOut(['success' => false, 'message' => 'Employee ID required']); }
    $stmt = $mysqli->prepare("SELECT p.*, e.employee_code, e.full_name, e.email, e.position, e.department FROM payroll_records p JOIN employees e ON p.employee_id = e.employee_id WHERE p.employee_id = ? AND p.status = 'active'");
    $stmt->bind_param('i', $empId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    if (!$row) { jsonOut(['success' => false, 'message' => 'No active payroll record for this employee']); }
    $basic = (float)$row['basic_salary'];
    $totalBenefits = (float)$row['total_benefits'];
    $grossPay = (float)$row['gross_pay'];
    $paye = (float)$row['tax_paye'];
    $uif = (float)$row['uif'];
    $sdl = (float)$row['sdl'];
    $skillsLevy = round($basic * 0.005, 2);
    $totalDeductions = $paye + $uif + $sdl + $skillsLevy + (float)$row['garnishee_amount'];
    $netPay = (float)$row['net_pay'];
    $housing = isset($row['housing_allowance']) ? (float)$row['housing_allowance'] : 0;
    $transport = isset($row['transport_allowance']) ? (float)$row['transport_allowance'] : 0;
    $communication = isset($row['communication_allowance']) ? (float)$row['communication_allowance'] : 0;
    $otherAllowances = isset($row['other_allowances']) ? (float)$row['other_allowances'] : 0;
    $benStmt = $mysqli->prepare("SELECT benefit_name, amount FROM employee_benefits WHERE payroll_id = ? AND is_active = 1");
    $benStmt->bind_param('i', $row['payroll_id']);
    $benStmt->execute();
    $benRes = $benStmt->get_result();
    $earningsItems = [['type' => 'earning', 'name' => 'Basic Salary', 'amount' => $basic]];
    if ($housing > 0) $earningsItems[] = ['type' => 'earning', 'name' => 'Housing Allowance', 'amount' => $housing];
    if ($transport > 0) $earningsItems[] = ['type' => 'earning', 'name' => 'Transport Allowance', 'amount' => $transport];
    if ($communication > 0) $earningsItems[] = ['type' => 'earning', 'name' => 'Communication Allowance', 'amount' => $communication];
    if ($otherAllowances > 0) $earningsItems[] = ['type' => 'earning', 'name' => 'Other Allowances', 'amount' => $otherAllowances];
    while ($b = $benRes->fetch_assoc()) $earningsItems[] = ['type' => 'earning', 'name' => $b['benefit_name'], 'amount' => (float)$b['amount']];
    $deductionItems = [
        ['type' => 'tax', 'name' => 'PAYE', 'amount' => $paye],
        ['type' => 'tax', 'name' => 'UIF', 'amount' => $uif],
        ['type' => 'tax', 'name' => 'SDL', 'amount' => $sdl],
        ['type' => 'tax', 'name' => 'Skills Levy', 'amount' => $skillsLevy]
    ];
    if ((float)$row['garnishee_amount'] > 0) $deductionItems[] = ['type' => 'deduction', 'name' => 'Garnishee', 'amount' => (float)$row['garnishee_amount']];
    $employee = [
        'full_name' => $row['full_name'],
        'employee_code' => $row['employee_code'],
        'department' => $row['department'],
        'position' => $row['position'],
        'tax_number' => $row['tax_number'] ?? null,
        'payment_method' => $row['payment_method'] ?? 'bank_transfer',
        'bank_name' => $row['bank_name'] ?? null,
        'bank_account_number' => $row['bank_account_number'] ?? null,
        'branch_code' => $row['branch_code'] ?? null,
        'account_holder_name' => $row['account_holder_name'] ?? $row['full_name']
    ];
    $period = date('F Y');
    jsonOut([
        'success' => true,
        'data' => [
            'period_name' => $period,
            'payment_date' => date('Y-m-d'),
            'employee' => $employee,
            'earnings' => [
                'basic_salary' => $basic,
                'total_allowances' => $totalBenefits,
                'housing_allowance' => $housing,
                'transport_allowance' => $transport,
                'communication_allowance' => $communication,
                'other_allowances' => $otherAllowances,
                'overtime_pay' => 0,
                'gross_pay' => $grossPay
            ],
            'deductions' => [
                'paye_tax' => $paye,
                'uif_employee' => $uif,
                'sdl' => $sdl,
                'skills_levy' => $skillsLevy,
                'medical_aid_employee' => 0,
                'pension_employee' => 0,
                'other_deductions' => (float)$row['garnishee_amount'],
                'total_deductions' => $totalDeductions
            ],
            'summary' => ['net_pay' => $netPay],
            'items' => array_merge($earningsItems, $deductionItems),
            'earnings_items' => $earningsItems,
            'deduction_items' => $deductionItems,
            'employer_contributions' => [
                'uif_employer' => $uif,
                'sdl' => $sdl,
                'medical_aid_employer' => 0,
                'pension_employer' => 0,
                'total_employer_cost' => $grossPay + $uif + $sdl
            ]
        ]
    ]);
}

// ---- add_to_payroll ----
if ($action === 'add_to_payroll' && ($method === 'POST' || $method === 'PUT')) {
    $empId = (int)($input['employee_id'] ?? 0);
    if ($empId === 0 && !empty($input['employee_code'])) {
        $code = $mysqli->real_escape_string($input['employee_code']);
        $r = $mysqli->query("SELECT employee_id FROM employees WHERE employee_code = '$code' LIMIT 1");
        if ($r && $row = $r->fetch_assoc()) $empId = (int)$row['employee_id'];
    }
    if (!$empId) { jsonOut(['success' => false, 'message' => 'employee_id or employee_code required']); }
    $basic = (float)($input['basic_salary'] ?? 0);
    if ($basic <= 0) $basic = 5000; // default
    $freq = $mysqli->real_escape_string($input['payment_frequency'] ?? 'monthly');
    $totalBen = (float)($input['total_benefits'] ?? 0);
    $gross = round($basic + $totalBen, 2);
    $annualGross = $gross * 12;
    $tax = round(calculatePAYE($mysqli, $annualGross) / 12, 2);
    $uif = round(min($gross * 0.01, 177.12), 2);
    $sdl = round($gross * 0.01, 2);
    $garnishee = (float)($input['garnishee_amount'] ?? 0);
    $net = round($gross - $tax - $uif - $sdl - $garnishee, 2);
    $status = $mysqli->real_escape_string($input['status'] ?? 'active');
    $stmt = $mysqli->prepare("INSERT INTO payroll_records (employee_id, basic_salary, payment_frequency, gross_pay, total_benefits, tax_paye, uif, sdl, garnishee_amount, net_pay, status, effective_date) VALUES (?,?,?,?,?,?,?,?,?,?,?,CURDATE()) ON DUPLICATE KEY UPDATE basic_salary=VALUES(basic_salary), payment_frequency=VALUES(payment_frequency), gross_pay=VALUES(gross_pay), total_benefits=VALUES(total_benefits), tax_paye=VALUES(tax_paye), uif=VALUES(uif), sdl=VALUES(sdl), garnishee_amount=VALUES(garnishee_amount), net_pay=VALUES(net_pay), status=VALUES(status)");
    $stmt->bind_param("idsddddddds", $empId, $basic, $freq, $gross, $totalBen, $tax, $uif, $sdl, $garnishee, $net, $status);
    if (!$stmt->execute()) { jsonOut(['success' => false, 'message' => 'Failed to add payroll record']); }
    $payrollId = $mysqli->insert_id ?: $mysqli->query("SELECT payroll_id FROM payroll_records WHERE employee_id = $empId")->fetch_assoc()['payroll_id'];
    jsonOut(['success' => true, 'message' => 'Payroll record saved', 'payroll_id' => (int)$payrollId]);
}

// ---- update_payroll ----
if ($action === 'update_payroll' && ($method === 'POST' || $method === 'PUT')) {
    if (!$input || empty($input['payroll_id'])) { jsonOut(['success' => false, 'message' => 'payroll_id required']); }
    $pid = (int)$input['payroll_id'];
    $basic = (float)($input['basic_salary'] ?? 0);
    $freq = $mysqli->real_escape_string($input['payment_frequency'] ?? 'monthly');
    $totalBen = (float)($input['total_benefits'] ?? 0);
    $gross = round($basic + $totalBen, 2);
    $annualGross = $gross * 12;
    $tax = round(calculatePAYE($mysqli, $annualGross) / 12, 2);
    $uif = round(min($gross * 0.01, 177.12), 2);
    $sdl = round($gross * 0.01, 2);
    $garnishee = (float)($input['garnishee_amount'] ?? 0);
    $net = round($gross - $tax - $uif - $sdl - $garnishee, 2);
    $status = $mysqli->real_escape_string($input['status'] ?? 'active');
    $stmt = $mysqli->prepare("UPDATE payroll_records SET basic_salary=?, payment_frequency=?, gross_pay=?, total_benefits=?, tax_paye=?, uif=?, sdl=?, garnishee_amount=?, net_pay=?, status=? WHERE payroll_id=?");
    $stmt->bind_param("dsdddddddsi", $basic, $freq, $gross, $totalBen, $tax, $uif, $sdl, $garnishee, $net, $status, $pid);
    if (!$stmt->execute()) { jsonOut(['success' => false, 'message' => 'Failed to update']); }
    jsonOut(['success' => true, 'message' => 'Payroll record updated']);
}

// ---- calculate_payslip (preview; same format as get_payslip / reference payslips.php) ----
if ($action === 'calculate_payslip' && $method === 'POST') {
    if (!$input || empty($input['employee_id'])) { jsonOut(['success' => false, 'message' => 'employee_id required']); }
    $empId = (int)$input['employee_id'];
    $overtime = (float)($input['overtime_hours'] ?? 0);
    $stmt = $mysqli->prepare("SELECT p.*, e.full_name, e.employee_code, e.department, e.position FROM payroll_records p JOIN employees e ON p.employee_id = e.employee_id WHERE p.employee_id = ? AND p.status = 'active'");
    $stmt->bind_param('i', $empId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    if (!$row) { jsonOut(['success' => false, 'message' => 'No payroll record for this employee']); }
    $basic = (float)$row['basic_salary'];
    $allowances = (float)$row['total_benefits'];
    $otPay = round($overtime * 150, 2);
    $gross = round($basic + $allowances + $otPay, 2);
    $annualGross = $gross * 12;
    $paye = round(calculatePAYE($mysqli, $annualGross) / 12, 2);
    $uif = round(min($gross * 0.01, 177.12), 2);
    $sdl = round($gross * 0.01, 2);
    $skillsLevy = round($basic * 0.005, 2);
    $garnishee = (float)$row['garnishee_amount'];
    $totalDeductions = $paye + $uif + $sdl + $skillsLevy + $garnishee;
    $net = round($gross - $totalDeductions, 2);
    $earningsItems = [['type' => 'earning', 'name' => 'Basic Salary', 'amount' => $basic], ['type' => 'earning', 'name' => 'Allowances', 'amount' => $allowances]];
    if ($otPay > 0) $earningsItems[] = ['type' => 'earning', 'name' => 'Overtime', 'amount' => $otPay];
    $deductionItems = [['type' => 'tax', 'name' => 'PAYE', 'amount' => $paye], ['type' => 'tax', 'name' => 'UIF', 'amount' => $uif], ['type' => 'tax', 'name' => 'SDL', 'amount' => $sdl], ['type' => 'tax', 'name' => 'Skills Levy', 'amount' => $skillsLevy]];
    if ($garnishee > 0) $deductionItems[] = ['type' => 'deduction', 'name' => 'Garnishee', 'amount' => $garnishee];
    $employee = ['full_name' => $row['full_name'], 'employee_code' => $row['employee_code'], 'department' => $row['department'], 'position' => $row['position'], 'tax_number' => null, 'payment_method' => 'bank_transfer', 'bank_name' => null, 'bank_account_number' => null, 'branch_code' => null, 'account_holder_name' => $row['full_name']];
    jsonOut([
        'success' => true,
        'data' => [
            'period_name' => date('F Y'),
            'payment_date' => date('Y-m-d'),
            'employee' => $employee,
            'earnings' => ['basic_salary' => $basic, 'total_allowances' => $allowances, 'overtime_pay' => $otPay, 'gross_pay' => $gross],
            'deductions' => ['paye_tax' => $paye, 'uif_employee' => $uif, 'sdl' => $sdl, 'skills_levy' => $skillsLevy, 'total_deductions' => $totalDeductions],
            'summary' => ['net_pay' => $net],
            'items' => array_merge($earningsItems, $deductionItems),
            'earnings_items' => $earningsItems,
            'deduction_items' => $deductionItems,
            'employer_contributions' => ['uif_employer' => $uif, 'sdl' => $sdl, 'total_employer_cost' => $gross + $uif + $sdl]
        ]
    ]);
}

jsonOut(['success' => false, 'message' => 'Invalid action']);
