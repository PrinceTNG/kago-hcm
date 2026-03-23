<?php
session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../../config/database.php';
require_once '../middleware/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

try {
    $user = checkAuth();
    
    $conn = getDBConnection();
    if (!$conn) {
        throw new Exception('Database connection failed');
    }
    
    // Ensure asset tables exist (don't fail if they already do with different structure)
    @$conn->query("CREATE TABLE IF NOT EXISTS assets (
        id INT AUTO_INCREMENT PRIMARY KEY,
        asset_name VARCHAR(255) NOT NULL,
        asset_code VARCHAR(100),
        asset_type VARCHAR(100) NOT NULL,
        serial_number VARCHAR(100),
        status ENUM('available','assigned','maintenance','retired','lost') DEFAULT 'available',
        `condition` ENUM('new','good','fair','poor','damaged') DEFAULT 'good',
        purchase_date DATE NOT NULL,
        purchase_price DECIMAL(10,2),
        warranty_expiry DATE,
        notes TEXT,
        created_by INT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    @$conn->query("CREATE TABLE IF NOT EXISTS asset_assignments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        asset_id INT NOT NULL,
        employee_id INT NOT NULL,
        assigned_date DATE NOT NULL,
        return_date DATE,
        assignment_status ENUM('active','returned','pending_return') DEFAULT 'active',
        assigned_by INT NULL,
        return_condition ENUM('new','good','fair','poor','damaged'),
        return_comments TEXT,
        return_attachment VARCHAR(255),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_asset_id (asset_id),
        INDEX idx_employee_id (employee_id),
        INDEX idx_status (assignment_status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Get filter parameters
    $status = isset($_GET['status']) ? trim($_GET['status']) : null;
    $asset_type = isset($_GET['asset_type']) ? trim($_GET['asset_type']) : null;
    $search = isset($_GET['search']) ? trim($_GET['search']) : null;
    
    // Main query: include active and pending_return so assigned_to shows; returned moves off list
    $query = "SELECT a.*, 
              aa.employee_id,
              aa.assigned_date,
              aa.assignment_status,
              aa.id as assignment_id
              FROM assets a
              LEFT JOIN asset_assignments aa ON a.id = aa.asset_id AND aa.assignment_status IN ('active', 'pending_return')
              WHERE 1=1";
    
    $params = [];
    $types = '';
    
    if ($status !== null && $status !== '') {
        $query .= " AND a.status = ?";
        $params[] = $status;
        $types .= 's';
    }
    
    if ($asset_type !== null && $asset_type !== '') {
        $query .= " AND a.asset_type = ?";
        $params[] = $asset_type;
        $types .= 's';
    }
    
    if ($search !== null && $search !== '') {
        $query .= " AND (a.asset_name LIKE ? OR a.asset_code LIKE ? OR a.serial_number LIKE ?)";
        $search_term = "%$search%";
        $params[] = $search_term;
        $params[] = $search_term;
        $params[] = $search_term;
        $types .= 'sss';
    }
    
    $query .= " ORDER BY a.id DESC";
    
    $stmt = $conn->prepare($query);
    if (!$stmt) {
        throw new Exception('Query prepare failed: ' . $conn->error);
    }
    
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result === false) {
        throw new Exception('Query execute failed: ' . $stmt->error);
    }
    
    $assets = [];
    $employee_ids = [];
    while ($row = $result->fetch_assoc()) {
        $row['assigned_to'] = null;
        $row['asset_id'] = $row['id'] ?? null;
        if (!empty($row['employee_id'])) {
            $employee_ids[$row['employee_id']] = true;
        }
        $assets[] = $row;
    }
    $stmt->close();
    
    // Optionally resolve assigned_to names from employees table (if it exists and has id or employee_id)
    if (!empty($employee_ids)) {
        $emp_pk = 'id';
        $r = @$conn->query("SELECT 1 FROM employees LIMIT 1");
        if ($r) {
            $cols = @$conn->query("SHOW COLUMNS FROM employees LIKE 'id'");
            if (!$cols || $cols->num_rows === 0) {
                $emp_pk = 'employee_id';
            }
            $ids = array_keys($employee_ids);
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $emp_sql = "SELECT {$emp_pk} as id, full_name FROM employees WHERE {$emp_pk} IN ($placeholders)";
            $emp_stmt = $conn->prepare($emp_sql);
            if ($emp_stmt) {
                $emp_stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
                $emp_stmt->execute();
                $emp_res = $emp_stmt->get_result();
                $names = [];
                while ($e = $emp_res->fetch_assoc()) {
                    $names[$e['id']] = $e['full_name'];
                }
                $emp_stmt->close();
                foreach ($assets as &$a) {
                    if (!empty($a['employee_id']) && isset($names[$a['employee_id']])) {
                        $a['assigned_to'] = $names[$a['employee_id']];
                    }
                }
                unset($a);
            }
        }
    }
    
    // Statistics
    $stats_query = "SELECT 
                    COUNT(*) as total,
                    COALESCE(SUM(CASE WHEN status = 'available' THEN 1 ELSE 0 END), 0) as available,
                    COALESCE(SUM(CASE WHEN status = 'assigned' THEN 1 ELSE 0 END), 0) as assigned,
                    COALESCE(SUM(CASE WHEN status = 'maintenance' THEN 1 ELSE 0 END), 0) as maintenance,
                    COALESCE(SUM(CASE WHEN status = 'retired' THEN 1 ELSE 0 END), 0) as retired,
                    COALESCE(SUM(CASE WHEN status = 'lost' THEN 1 ELSE 0 END), 0) as lost
                    FROM assets";
    $stats_result = $conn->query($stats_query);
    $stats = $stats_result ? $stats_result->fetch_assoc() : ['total' => 0, 'available' => 0, 'assigned' => 0, 'maintenance' => 0, 'retired' => 0, 'lost' => 0];
    
    // Asset types for filter
    $asset_types = [];
    $types_result = $conn->query("SELECT DISTINCT asset_type FROM assets ORDER BY asset_type");
    if ($types_result) {
        while ($type = $types_result->fetch_assoc()) {
            $asset_types[] = $type['asset_type'];
        }
    }
    
    closeDBConnection($conn);
    
    echo json_encode([
        'success' => true,
        'data' => [
            'assets' => $assets,
            'stats' => $stats,
            'asset_types' => $asset_types
        ]
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
