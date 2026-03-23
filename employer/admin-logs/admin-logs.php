<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

require_once '../config/database.php';
session_start();

// Check if user is authenticated
if (!isset($_SESSION['admin_id']) && !isset($_SERVER['HTTP_X_API_KEY'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$database = new Database();
$db = $database->getConnection();

// Function to create a log entry
function createAdminLog($db, $data) {
    $query = "INSERT INTO admin_activity_logs SET 
              admin_id = :admin_id,
              admin_name = :admin_name,
              action_type = :action_type,
              action_description = :action_description,
              table_affected = :table_affected,
              record_id = :record_id,
              ip_address = :ip_address,
              user_agent = :user_agent,
              request_url = :request_url,
              request_method = :request_method,
              request_data = :request_data,
              old_data = :old_data,
              new_data = :new_data";
    
    $stmt = $db->prepare($query);
    
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $requestUrl = $_SERVER['REQUEST_URI'] ?? '';
    $requestMethod = $_SERVER['REQUEST_METHOD'] ?? '';
    
    $stmt->bindParam(':admin_id', $data['admin_id']);
    $stmt->bindParam(':admin_name', $data['admin_name']);
    $stmt->bindParam(':action_type', $data['action_type']);
    $stmt->bindParam(':action_description', $data['action_description']);
    $stmt->bindParam(':table_affected', $data['table_affected']);
    $stmt->bindParam(':record_id', $data['record_id']);
    $stmt->bindParam(':ip_address', $ip);
    $stmt->bindParam(':user_agent', $userAgent);
    $stmt->bindParam(':request_url', $requestUrl);
    $stmt->bindParam(':request_method', $requestMethod);
    $stmt->bindParam(':request_data', json_encode($data['request_data'] ?? []));
    $stmt->bindParam(':old_data', json_encode($data['old_data'] ?? []));
    $stmt->bindParam(':new_data', json_encode($data['new_data'] ?? []));
    
    return $stmt->execute();
}

// Get logs with filters
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $filters = $_GET;
    
    $page = isset($filters['page']) ? (int)$filters['page'] : 1;
    $limit = isset($filters['limit']) ? (int)$filters['limit'] : 10;
    $offset = ($page - 1) * $limit;
    
    $query = "SELECT SQL_CALC_FOUND_ROWS * FROM admin_activity_logs WHERE 1=1";
    $params = [];
    
    if (!empty($filters['admin'])) {
        $query .= " AND admin_name LIKE :admin";
        $params[':admin'] = '%' . $filters['admin'] . '%';
    }
    
    if (!empty($filters['action_type'])) {
        $query .= " AND action_type = :action_type";
        $params[':action_type'] = $filters['action_type'];
    }
    
    if (!empty($filters['start_date'])) {
        $query .= " AND DATE(created_at) >= :start_date";
        $params[':start_date'] = $filters['start_date'];
    }
    
    if (!empty($filters['end_date'])) {
        $query .= " AND DATE(created_at) <= :end_date";
        $params[':end_date'] = $filters['end_date'];
    }
    
    if (!empty($filters['search'])) {
        $query .= " AND (action_description LIKE :search OR admin_name LIKE :search)";
        $params[':search'] = '%' . $filters['search'] . '%';
    }
    
    $query .= " ORDER BY created_at DESC LIMIT :limit OFFSET :offset";
    $params[':limit'] = $limit;
    $params[':offset'] = $offset;
    
    $stmt = $db->prepare($query);
    
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    
    $stmt->execute();
    $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get total count
    $totalStmt = $db->query("SELECT FOUND_ROWS()");
    $total = $totalStmt->fetchColumn();
    
    // Get stats
    $statsQuery = "SELECT 
        COUNT(*) as total_actions,
        SUM(CASE WHEN DATE(created_at) = CURDATE() THEN 1 ELSE 0 END) as today_actions,
        COUNT(DISTINCT admin_id) as active_admins,
        (SELECT admin_name FROM admin_activity_logs 
         GROUP BY admin_name 
         ORDER BY COUNT(*) DESC 
         LIMIT 1) as most_active_admin
        FROM admin_activity_logs";
    
    $statsStmt = $db->query($statsQuery);
    $stats = $statsStmt->fetch(PDO::FETCH_ASSOC);
    
    // Get unique admin names
    $adminsQuery = "SELECT DISTINCT admin_name FROM admin_activity_logs ORDER BY admin_name";
    $adminsStmt = $db->query($adminsQuery);
    $admins = $adminsStmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Get unique action types
    $actionsQuery = "SELECT DISTINCT action_type FROM admin_activity_logs ORDER BY action_type";
    $actionsStmt = $db->query($actionsQuery);
    $actions = $actionsStmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo json_encode([
        'success' => true,
        'logs' => $logs,
        'total' => $total,
        'page' => $page,
        'limit' => $limit,
        'stats' => $stats,
        'filters' => [
            'admins' => $admins,
            'actions' => $actions
        ]
    ]);
}

// Create a log entry
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!empty($data['admin_id']) && !empty($data['action_type']) && !empty($data['action_description'])) {
        $result = createAdminLog($db, $data);
        
        echo json_encode([
            'success' => $result,
            'message' => $result ? 'Log created successfully' : 'Failed to create log'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Missing required fields'
        ]);
    }
}
?>