<?php
/**
 * Admin Logs API - returns paginated logs for admin-logs page.
 * Requires admin session (same as login.php: user_id, user_type = admin).
 */
session_start();
header('Content-Type: application/json');

// Check admin auth (match login.php session format)
if (!isset($_SESSION['user_id']) || ($_SESSION['user_type'] ?? '') !== 'admin') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

require_once __DIR__ . '/admin_logger.php';

try {
    $logger = new AdminLogger();
} catch (Exception $e) {
    // Table admin_logs may not exist yet
    error_log('AdminLogger init: ' . $e->getMessage());
    echo json_encode([
        'success' => true,
        'logs' => [],
        'total' => 0,
        'page' => 1,
        'pages' => 0,
        'stats' => ['total_actions' => 0, 'today_actions' => 0, 'active_admins' => 0, 'most_active_admin' => 'None'],
        'filters' => ['admins' => [], 'actions' => []]
    ]);
    exit;
}

try {
    
    $page = max(1, (int)($_GET['page'] ?? 1));
    $limit = min(100, max(1, (int)($_GET['limit'] ?? 20)));
    
    $filters = [];
    if (!empty($_GET['admin_id'])) $filters['admin_id'] = $_GET['admin_id'];
    if (!empty($_GET['action_type'])) $filters['action_type'] = $_GET['action_type'];
    if (!empty($_GET['start_date'])) $filters['start_date'] = $_GET['start_date'];
    if (!empty($_GET['end_date'])) $filters['end_date'] = $_GET['end_date'];
    if (!empty($_GET['search'])) $filters['search'] = $_GET['search'];
    
    $result = $logger->getLogs($filters, $page, $limit);
    
    $adminNames = $logger->getAdminNames();
    $actionTypes = $logger->getActionTypes();
    
    // Simple stats from current result (for full stats you could run separate count queries)
    $logs = $result['logs'];
    $today = date('Y-m-d');
    $todayCount = 0;
    $adminCounts = [];
    foreach ($logs as $log) {
        if (isset($log['created_at']) && substr($log['created_at'], 0, 10) === $today) {
            $todayCount++;
        }
        $name = $log['admin_name'] ?? 'Unknown';
        $adminCounts[$name] = ($adminCounts[$name] ?? 0) + 1;
    }
    arsort($adminCounts);
    $mostActive = empty($adminCounts) ? 'None' : array_key_first($adminCounts);
    
    echo json_encode([
        'success' => true,
        'logs' => $logs,
        'total' => (int)$result['total'],
        'page' => $result['page'],
        'pages' => (int)$result['pages'],
        'stats' => [
            'total_actions' => (int)$result['total'],
            'today_actions' => $todayCount,
            'active_admins' => count($adminNames),
            'most_active_admin' => $mostActive
        ],
        'filters' => [
            'admins' => $adminNames,
            'actions' => $actionTypes
        ]
    ]);
} catch (Exception $e) {
    error_log('Admin logs API error: ' . $e->getMessage());
    echo json_encode([
        'success' => true,
        'logs' => [],
        'total' => 0,
        'page' => 1,
        'pages' => 0,
        'stats' => ['total_actions' => 0, 'today_actions' => 0, 'active_admins' => 0, 'most_active_admin' => 'None'],
        'filters' => ['admins' => [], 'actions' => []]
    ]);
}
