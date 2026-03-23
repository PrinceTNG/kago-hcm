<?php
session_start();
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

$response = [
    'success' => false,
    'message' => '',
    'data' => []
];

// Ensure attachment_path column exists (run once)
function ensureLeaveAttachmentColumn($pdo) {
    $check = $pdo->query("SHOW COLUMNS FROM leave_requests LIKE 'attachment_path'");
    if ($check && $check->rowCount() === 0) {
        try {
            $pdo->exec("ALTER TABLE leave_requests ADD COLUMN attachment_path VARCHAR(512) NULL DEFAULT NULL");
        } catch (Exception $e) {
            error_log("Leave attachment_path column: " . $e->getMessage());
        }
    }
}

try {
    $database = new Database();
    $pdo = $database->getConnection();
    ensureLeaveAttachmentColumn($pdo);

    // Get filters from request
    $status = $_GET['status'] ?? '';
    $leave_type = $_GET['leave_type'] ?? '';
    $start_date = $_GET['start_date'] ?? '';
    $end_date = $_GET['end_date'] ?? '';
    $search = $_GET['search'] ?? '';
    // Support both numeric employee_id and employee_code (e.g. "EMP001")
    $raw_eid = trim($_GET['employee_id'] ?? '');
    $employee_id = 0;
    if (is_numeric($raw_eid)) {
        $employee_id = intval($raw_eid);
    } elseif (!empty($raw_eid)) {
        $codeLookup = $pdo->prepare("SELECT employee_id FROM employees WHERE employee_code = ? LIMIT 1");
        $codeLookup->execute([$raw_eid]);
        $found = $codeLookup->fetch(PDO::FETCH_ASSOC);
        if ($found) $employee_id = intval($found['employee_id']);
    }
    $page = max(1, intval($_GET['page'] ?? 1));
    $limit = intval($_GET['limit'] ?? 10);
    $offset = ($page - 1) * $limit;
    
    // Single leave by id (for employer view detail)
    $leave_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
    $action = $_GET['action'] ?? '';
    if ($action === 'get' && $leave_id > 0) {
        $singleSql = "SELECT l.*, e.position,
                DATE_FORMAT(l.start_date, '%d %b %Y') as formatted_start_date,
                DATE_FORMAT(l.end_date, '%d %b %Y') as formatted_end_date,
                DATE_FORMAT(l.submitted_at, '%d %b %Y %h:%i %p') as submitted_formatted,
                l.rejection_reason,
                a.full_name as reviewer_name
            FROM leave_requests l
            LEFT JOIN employees e ON l.employee_id = e.employee_id
            LEFT JOIN admin a ON l.reviewed_by = a.admin_id
            WHERE l.leave_id = ?";
        $singleStmt = $pdo->prepare($singleSql);
        $singleStmt->execute([$leave_id]);
        $one = $singleStmt->fetch(PDO::FETCH_ASSOC);
        if ($one) {
            echo json_encode(['success' => true, 'data' => $one]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Leave not found']);
        }
        exit;
    }
    
    // Build query with explicit column selection and formatted dates
    $sql = "SELECT 
                l.leave_id,
                l.employee_id,
                l.employee_code,
                l.full_name,
                l.department,
                l.leave_type,
                l.start_date,
                l.end_date,
                l.total_days,
                l.reason,
                l.status,
                l.attachment_path,
                l.rejection_reason,
                l.submitted_at,
                l.reviewed_by,
                l.reviewed_at,
                l.created_at,
                l.updated_at,
                e.position,
                a.full_name as reviewer_name,
                DATE_FORMAT(l.start_date, '%d %b %Y') as formatted_start_date,
                DATE_FORMAT(l.end_date, '%d %b %Y') as formatted_end_date,
                DATE_FORMAT(l.submitted_at, '%d %b %Y %h:%i %p') as submitted_formatted
            FROM leave_requests l
            LEFT JOIN employees e ON l.employee_id = e.employee_id
            LEFT JOIN admin a ON l.reviewed_by = a.admin_id
            WHERE 1=1";
    
    $params = [];
    
    if ($employee_id > 0) {
        $sql .= " AND l.employee_id = ?";
        $params[] = $employee_id;
    }
    
    if ($status && $status !== 'all') {
        $sql .= " AND l.status = ?";
        $params[] = $status;
    }
    
    if ($leave_type) {
        $sql .= " AND l.leave_type = ?";
        $params[] = $leave_type;
    }
    
    if ($start_date) {
        $sql .= " AND l.start_date >= ?";
        $params[] = $start_date;
    }
    
    if ($end_date) {
        $sql .= " AND l.end_date <= ?";
        $params[] = $end_date;
    }
    
    if ($search) {
        $sql .= " AND (l.full_name LIKE ? OR l.employee_code LIKE ? OR l.department LIKE ? OR e.position LIKE ?)";
        $searchTerm = "%$search%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }
    
    // Get total count (simplified)
    $countSql = "SELECT COUNT(*) as total FROM leave_requests l 
                 LEFT JOIN employees e ON l.employee_id = e.employee_id
                 WHERE 1=1";
    
    // Rebuild count query with same conditions
    $countConditions = [];
    $countParams = [];
    
    if ($status && $status !== 'all') {
        $countConditions[] = "l.status = ?";
        $countParams[] = $status;
    }
    
    if ($leave_type) {
        $countConditions[] = "l.leave_type = ?";
        $countParams[] = $leave_type;
    }
    
    if ($start_date) {
        $countConditions[] = "l.start_date >= ?";
        $countParams[] = $start_date;
    }
    
    if ($end_date) {
        $countConditions[] = "l.end_date <= ?";
        $countParams[] = $end_date;
    }
    
    if ($employee_id > 0) {
        $countConditions[] = "l.employee_id = ?";
        $countParams[] = $employee_id;
    }
    
    if ($search) {
        $countConditions[] = "(l.full_name LIKE ? OR l.employee_code LIKE ? OR l.department LIKE ? OR e.position LIKE ?)";
        $searchTerm = "%$search%";
        $countParams[] = $searchTerm;
        $countParams[] = $searchTerm;
        $countParams[] = $searchTerm;
        $countParams[] = $searchTerm;
    }
    
    if (count($countConditions) > 0) {
        $countSql .= " AND " . implode(" AND ", $countConditions);
    }
    
    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute($countParams);
    $total = $countStmt->fetchColumn();
    
    // Add ordering and pagination
    $sql .= " ORDER BY l.submitted_at DESC LIMIT " . intval($limit) . " OFFSET " . intval($offset);
    
    // Execute query
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $leaves = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $pages = $limit > 0 ? ceil($total / $limit) : 1;
    $stats = ['pending' => 0, 'approved' => 0, 'rejected' => 0, 'total' => (int)$total];
    if ($employee_id <= 0) {
        $statsStmt = $pdo->query("SELECT SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending, SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved, SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected FROM leave_requests");
        if ($statsStmt) {
            $row = $statsStmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $stats['pending'] = (int)($row['pending'] ?? 0);
                $stats['approved'] = (int)($row['approved'] ?? 0);
                $stats['rejected'] = (int)($row['rejected'] ?? 0);
            }
        }
    }
    
    // When fetching for one employee, compute leave balances (entitlement minus approved days used this year)
    $balances = null;
    if ($employee_id > 0) {
        $year = (int) date('Y');
        $sumStmt = $pdo->prepare("SELECT leave_type, COALESCE(SUM(total_days), 0) AS used FROM leave_requests WHERE employee_id = ? AND status = 'approved' AND YEAR(start_date) = ? GROUP BY leave_type");
        $sumStmt->execute([$employee_id, $year]);
        $usedByType = [];
        while ($r = $sumStmt->fetch(PDO::FETCH_ASSOC)) {
            $usedByType[$r['leave_type']] = (float) $r['used'];
        }
        $entitlements = ['annual' => 15, 'sick' => 30, 'family' => 3, 'maternity' => 120, 'paternity' => 10, 'study' => 10, 'unpaid' => 0, 'compulsory' => 5];
        $balances = [];
        foreach ($entitlements as $type => $allocated) {
            $used = isset($usedByType[$type]) ? $usedByType[$type] : 0;
            $remaining = $allocated - $used;
            $balances[$type] = $remaining > 0 ? (int) round($remaining) : 0;
        }
    }
    
    $response['success'] = true;
    $response['data'] = [
        'leaves' => $leaves,
        'total' => (int)$total,
        'page' => $page,
        'limit' => $limit,
        'pages' => $pages,
        'total_pages' => $pages,
        'stats' => $stats
    ];
    if ($balances !== null) {
        $response['data']['balances'] = $balances;
    }
    
} catch (PDOException $e) {
    $response['message'] = 'Database error: ' . $e->getMessage();
    $response['debug'] = (strpos($e->getMessage(), 'leave_requests') !== false)
        ? 'The leave_requests table may not exist. Run Php/leave/migrations/create_leave_requests.sql in your database.'
        : null;
    error_log("Get Leaves PDO Error: " . $e->getMessage());
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
    error_log("Get Leaves Error: " . $e->getMessage());
}

echo json_encode($response);
?>