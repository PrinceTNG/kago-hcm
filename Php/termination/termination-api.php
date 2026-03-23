<?php
/**
 * Termination Management API
 * Actions: get_stats, get_employees, get_pending, get_terminated, initiate, complete, cancel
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

// Ensure employee_terminations table exists
$createTable = "CREATE TABLE IF NOT EXISTS employee_terminations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id INT NOT NULL,
    reason VARCHAR(500) DEFAULT NULL,
    termination_type VARCHAR(50) DEFAULT 'involuntary',
    requested_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    termination_date DATE DEFAULT NULL,
    notice_period_end DATE DEFAULT NULL,
    status ENUM('pending','completed','cancelled') NOT NULL DEFAULT 'pending',
    completed_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_employee (employee_id),
    INDEX idx_status (status),
    INDEX idx_notice (notice_period_end)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
$mysqli->query($createTable);

$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

function jsonResponse($data) {
    echo json_encode($data);
    exit;
}

// Use status column (support both status and employment_status for filtering)
$statusCol = 'status';
$checkCol = $mysqli->query("SHOW COLUMNS FROM employees LIKE 'employment_status'");
if ($checkCol && $checkCol->num_rows > 0) {
    $statusCol = 'employment_status';
}

// ---- get_stats ----
if ($action === 'get_stats') {
    $stats = [
        'activeEmployees' => 0,
        'pendingTerminations' => 0,
        'thisMonthTerminations' => 0,
        'inNoticePeriod' => 0
    ];
    $stmt = $mysqli->query("SELECT COUNT(*) AS c FROM employees WHERE " . $statusCol . " NOT IN ('terminated')");
    if ($stmt) $stats['activeEmployees'] = (int)$stmt->fetch_assoc()['c'];
    $stmt = $mysqli->query("SELECT COUNT(*) AS c FROM employee_terminations WHERE status = 'pending'");
    if ($stmt) $stats['pendingTerminations'] = (int)$stmt->fetch_assoc()['c'];
    $stmt = $mysqli->query("SELECT COUNT(*) AS c FROM employees WHERE " . $statusCol . " = 'terminated' AND MONTH(updated_at) = MONTH(CURRENT_DATE()) AND YEAR(updated_at) = YEAR(CURRENT_DATE())");
    if ($stmt) $stats['thisMonthTerminations'] = (int)$stmt->fetch_assoc()['c'];
    $stmt = $mysqli->query("SELECT COUNT(*) AS c FROM employee_terminations WHERE status = 'pending' AND notice_period_end >= CURDATE()");
    if ($stmt) $stats['inNoticePeriod'] = (int)$stmt->fetch_assoc()['c'];
    jsonResponse(['success' => true, 'stats' => $stats]);
}

// ---- get_employees (active only, for termination selection) ----
if ($action === 'get_employees') {
    try {
        $search = $mysqli->real_escape_string($_GET['search'] ?? '');
        $department = $mysqli->real_escape_string($_GET['department'] ?? '');
        $employment_type = $mysqli->real_escape_string($_GET['employment_type'] ?? '');
        $where = [$statusCol . " NOT IN ('terminated')"];
        $params = [];
        $types = '';
        if ($search !== '') {
            $s = "%{$search}%";
            $where[] = "(full_name LIKE ? OR email LIKE ? OR employee_code LIKE ? OR COALESCE(cell_number,'') LIKE ?)";
            $params = array_merge($params, [$s, $s, $s, $s]);
            $types .= 'ssss';
        }
        if ($department !== '') {
            $where[] = "department = ?";
            $params[] = $department;
            $types .= 's';
        }
        if ($employment_type !== '') {
            $where[] = "employment_type = ?";
            $params[] = $employment_type;
            $types .= 's';
        }
        $whereSQL = implode(' AND ', $where);
        // Select columns that exist (avoid job_title if missing; use position)
        $sql = "SELECT employee_id, employee_code, full_name, email, position, department, COALESCE(employment_type,'full-time') AS employment_type, " . $statusCol . " AS status, start_date, updated_at 
                FROM employees 
                WHERE $whereSQL 
                ORDER BY full_name ASC";
        $stmt = $mysqli->prepare($sql);
        if (!$stmt) {
            jsonResponse(['success' => false, 'message' => 'Query prepare failed: ' . $mysqli->error, 'employees' => []]);
        }
        if ($params) $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $res = $stmt->get_result();
        $list = [];
        while ($row = $res->fetch_assoc()) {
            $list[] = [
                'employee_id' => (int)$row['employee_id'],
                'employee_code' => $row['employee_code'] ?? '',
                'full_name' => $row['full_name'] ?? '',
                'email' => $row['email'] ?? '',
                'position' => $row['position'] ?? '',
                'department' => $row['department'] ?? '',
                'employment_type' => $row['employment_type'] ?? '',
                'status' => $row['status'] ?? '',
                'start_date' => $row['start_date'] ?? null,
                'updated_at' => $row['updated_at'] ?? null
            ];
        }
        jsonResponse(['success' => true, 'employees' => $list]);
    } catch (Exception $e) {
        jsonResponse(['success' => false, 'message' => $e->getMessage(), 'employees' => []]);
    }
}

// ---- get_departments ----
if ($action === 'get_departments') {
    $res = $mysqli->query("SELECT DISTINCT department FROM employees WHERE department IS NOT NULL AND department != '' AND " . $statusCol . " NOT IN ('terminated') ORDER BY department");
    $list = [];
    while ($row = $res->fetch_assoc()) $list[] = $row['department'];
    jsonResponse(['success' => true, 'departments' => $list]);
}

// ---- get_pending (terminations with status pending) ----
if ($action === 'get_pending') {
    $sql = "SELECT t.id, t.employee_id, t.reason, t.termination_type, t.requested_at, t.termination_date, t.notice_period_end, t.status,
            e.employee_code, e.full_name, e.email, e.position, e.department
            FROM employee_terminations t
            JOIN employees e ON e.employee_id = t.employee_id
            WHERE t.status = 'pending'
            ORDER BY t.notice_period_end ASC, t.requested_at DESC";
    $res = $mysqli->query($sql);
    $list = [];
    while ($row = $res->fetch_assoc()) {
        $list[] = [
            'id' => (int)$row['id'],
            'employee_id' => (int)$row['employee_id'],
            'employee_code' => $row['employee_code'],
            'full_name' => $row['full_name'],
            'email' => $row['email'],
            'position' => $row['position'],
            'department' => $row['department'],
            'reason' => $row['reason'],
            'termination_type' => $row['termination_type'],
            'requested_at' => $row['requested_at'],
            'termination_date' => $row['termination_date'],
            'notice_period_end' => $row['notice_period_end'],
            'status' => $row['status']
        ];
    }
    jsonResponse(['success' => true, 'pending' => $list]);
}

// ---- get_terminated (employees with status terminated) ----
if ($action === 'get_terminated') {
    $search = $mysqli->real_escape_string($_GET['search'] ?? '');
    $where = ["e." . $statusCol . " = 'terminated'"];
    $params = [];
    $types = '';
    if ($search !== '') {
        $s = "%{$search}%";
        $where[] = "(e.full_name LIKE ? OR e.email LIKE ? OR e.employee_code LIKE ?)";
        $params = [$s, $s, $s];
        $types = 'sss';
    }
    $whereSQL = implode(' AND ', $where);
    $sql = "SELECT e.employee_id, e.employee_code, e.full_name, e.email, e.position, e.department, e.updated_at,
            (SELECT reason FROM employee_terminations WHERE employee_id = e.employee_id AND status = 'completed' ORDER BY completed_at DESC LIMIT 1) AS reason,
            (SELECT termination_type FROM employee_terminations WHERE employee_id = e.employee_id AND status = 'completed' ORDER BY completed_at DESC LIMIT 1) AS termination_type,
            (SELECT termination_date FROM employee_terminations WHERE employee_id = e.employee_id AND status = 'completed' ORDER BY completed_at DESC LIMIT 1) AS termination_date,
            (SELECT completed_at FROM employee_terminations WHERE employee_id = e.employee_id AND status = 'completed' ORDER BY completed_at DESC LIMIT 1) AS completed_at
            FROM employees e
            WHERE $whereSQL
            ORDER BY e.updated_at DESC";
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
            'terminated_at' => $row['updated_at'],
            'reason' => $row['reason'],
            'termination_type' => $row['termination_type'],
            'termination_date' => $row['termination_date'],
            'completed_at' => $row['completed_at']
        ];
    }
    jsonResponse(['success' => true, 'terminated' => $list]);
}

// ---- initiate (start a termination - creates pending record) ----
if ($action === 'initiate' && $method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true) ?: [];
    $employee_id = (int)($input['employee_id'] ?? 0);
    $reason = $mysqli->real_escape_string($input['reason'] ?? '');
    $termination_type = $mysqli->real_escape_string($input['termination_type'] ?? 'involuntary');
    $termination_date = $input['termination_date'] ?? null;
    $notice_period_end = $input['notice_period_end'] ?? null;
    if (!$employee_id) {
        jsonResponse(['success' => false, 'message' => 'employee_id required']);
    }
    $stmt = $mysqli->prepare("INSERT INTO employee_terminations (employee_id, reason, termination_type, termination_date, notice_period_end, status) VALUES (?, ?, ?, ?, ?, 'pending')");
    $stmt->bind_param('issss', $employee_id, $reason, $termination_type, $termination_date, $notice_period_end);
    if (!$stmt->execute()) {
        jsonResponse(['success' => false, 'message' => 'Failed to create termination record']);
    }
    jsonResponse(['success' => true, 'message' => 'Termination initiated']);
}

// ---- complete (mark termination as completed, set employee status to terminated) ----
if ($action === 'complete' && ($method === 'POST' || $method === 'PUT')) {
    $input = json_decode(file_get_contents('php://input'), true) ?: [];
    $id = (int)($input['id'] ?? $input['termination_id'] ?? $_GET['id'] ?? 0);
    $employee_id = (int)($input['employee_id'] ?? 0);
    if ($id) {
        $stmt = $mysqli->prepare("UPDATE employee_terminations SET status = 'completed', completed_at = NOW() WHERE id = ? AND status = 'pending'");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        if ($stmt->affected_rows) {
            $r = $mysqli->query("SELECT employee_id FROM employee_terminations WHERE id = $id");
            if ($r && $row = $r->fetch_assoc()) $employee_id = (int)$row['employee_id'];
        }
    } elseif ($employee_id) {
        $r = $mysqli->query("SELECT id FROM employee_terminations WHERE employee_id = $employee_id AND status = 'pending' LIMIT 1");
        if ($r && $row = $r->fetch_assoc()) {
            $mysqli->query("UPDATE employee_terminations SET status = 'completed', completed_at = NOW() WHERE id = " . (int)$row['id']);
        }
    }
    if ($employee_id) {
        $mysqli->query("UPDATE employees SET status = 'terminated' WHERE employee_id = $employee_id");
    }
    jsonResponse(['success' => true, 'message' => 'Termination completed']);
}

// ---- cancel (cancel a pending termination) ----
if ($action === 'cancel' && ($method === 'POST' || $method === 'PUT')) {
    $input = json_decode(file_get_contents('php://input'), true) ?: [];
    $id = (int)($input['id'] ?? $_GET['id'] ?? 0);
    $employee_id = 0;
    if ($id) {
        $r = $mysqli->query("SELECT employee_id FROM employee_terminations WHERE id = $id AND status = 'pending'");
        if ($r && $row = $r->fetch_assoc()) $employee_id = (int)$row['employee_id'];
        $mysqli->query("UPDATE employee_terminations SET status = 'cancelled' WHERE id = $id AND status = 'pending'");
        if ($employee_id) {
            $mysqli->query("UPDATE employees SET status = 'active' WHERE employee_id = $employee_id");
        }
    }
    jsonResponse(['success' => true, 'message' => 'Termination cancelled']);
}

// ---- reports (summary for Reports tab) ----
if ($action === 'get_reports') {
    $month = (int)($_GET['month'] ?? date('n'));
    $year = (int)($_GET['year'] ?? date('Y'));
    $stmt = $mysqli->prepare("SELECT COUNT(*) AS c FROM employees WHERE " . $statusCol . " = 'terminated' AND MONTH(updated_at) = ? AND YEAR(updated_at) = ?");
    $stmt->bind_param('ii', $month, $year);
    $stmt->execute();
    $thisMonth = (int)$stmt->get_result()->fetch_assoc()['c'];
    $stmt = $mysqli->query("SELECT COUNT(*) AS c FROM employees WHERE " . $statusCol . " = 'terminated'");
    $total = (int)$stmt->fetch_assoc()['c'];
    $byType = [];
    $r = $mysqli->query("SELECT termination_type, COUNT(*) AS c FROM employee_terminations WHERE status = 'completed' GROUP BY termination_type");
    while ($row = $r->fetch_assoc()) $byType[$row['termination_type']] = (int)$row['c'];
    jsonResponse(['success' => true, 'reports' => ['this_month' => $thisMonth, 'total_terminated' => $total, 'by_type' => $byType]]);
}

jsonResponse(['success' => false, 'message' => 'Invalid action']);
