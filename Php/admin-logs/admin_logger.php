<?php
// admin_logger.php
require_once '../config/database.php';

class AdminLogger {
    private $pdo;
    
    public function __construct() {
        $database = new Database();
        $this->pdo = $database->getConnection();
    }
    
    /**
     * Log admin action
     */
    public function logAction($admin_id, $admin_name, $action_type, $description, $table = null, $record_id = null) {
        try {
            $ip_address = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
            $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
            
            $sql = "INSERT INTO admin_logs (admin_id, admin_name, action_type, action_description, table_affected, record_id, ip_address, user_agent) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                $admin_id,
                $admin_name,
                $action_type,
                $description,
                $table,
                $record_id,
                $ip_address,
                $user_agent
            ]);
            
            return true;
        } catch (Exception $e) {
            error_log("Admin Logger Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Common admin actions
     */
    public function logLogin($admin_id, $admin_name) {
        return $this->logAction($admin_id, $admin_name, 'login', 'Admin logged into the system');
    }
    
    public function logLogout($admin_id, $admin_name) {
        return $this->logAction($admin_id, $admin_name, 'logout', 'Admin logged out of the system');
    }
    
    public function logEmployeeCreate($admin_id, $admin_name, $employee_id, $employee_name) {
        return $this->logAction($admin_id, $admin_name, 'create', "Created employee: {$employee_name}", 'employees', $employee_id);
    }
    
    public function logEmployeeUpdate($admin_id, $admin_name, $employee_id, $employee_name) {
        return $this->logAction($admin_id, $admin_name, 'update', "Updated employee: {$employee_name}", 'employees', $employee_id);
    }
    
    public function logEmployeeStatusChange($admin_id, $admin_name, $employee_id, $employee_name, $new_status) {
        return $this->logAction($admin_id, $admin_name, 'status_change', "Changed status of {$employee_name} to {$new_status}", 'employees', $employee_id);
    }
    
    public function logLeaveApproval($admin_id, $admin_name, $leave_id, $employee_name, $action) {
        return $this->logAction($admin_id, $admin_name, 'leave_' . $action, "{$action} leave request for {$employee_name}", 'leave_requests', $leave_id);
    }
    
    public function logSettingsUpdate($admin_id, $admin_name, $setting_name) {
        return $this->logAction($admin_id, $admin_name, 'settings_update', "Updated setting: {$setting_name}", 'settings', null);
    }
    
    /**
     * Get admin logs
     */
    public function getLogs($filters = [], $page = 1, $limit = 20) {
        $sql = "SELECT * FROM admin_logs WHERE 1=1";
        $params = [];
        
        // Apply filters
        if (!empty($filters['admin_id'])) {
            $sql .= " AND admin_id = ?";
            $params[] = $filters['admin_id'];
        }
        
        if (!empty($filters['action_type'])) {
            $sql .= " AND action_type = ?";
            $params[] = $filters['action_type'];
        }
        
        if (!empty($filters['start_date'])) {
            $sql .= " AND DATE(created_at) >= ?";
            $params[] = $filters['start_date'];
        }
        
        if (!empty($filters['end_date'])) {
            $sql .= " AND DATE(created_at) <= ?";
            $params[] = $filters['end_date'];
        }
        
        if (!empty($filters['search'])) {
            $sql .= " AND (admin_name LIKE ? OR action_description LIKE ?)";
            $searchTerm = "%{$filters['search']}%";
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }
        
        // Get total count
        $countSql = "SELECT COUNT(*) FROM admin_logs WHERE 1=1" . substr($sql, strpos($sql, 'WHERE') + 5);
        $countStmt = $this->pdo->prepare($countSql);
        $countStmt->execute($params);
        $total = $countStmt->fetchColumn();
        
        // Apply pagination
        $offset = ($page - 1) * $limit;
        $sql .= " ORDER BY created_at DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        
        // Execute query
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        return [
            'logs' => $logs,
            'total' => $total,
            'page' => $page,
            'pages' => ceil($total / $limit)
        ];
    }
    
    /**
     * Get action types for filter dropdown
     */
    public function getActionTypes() {
        $sql = "SELECT DISTINCT action_type FROM admin_logs ORDER BY action_type";
        $stmt = $this->pdo->query($sql);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
    
    /**
     * Get admin names for filter dropdown
     */
    public function getAdminNames() {
        $sql = "SELECT DISTINCT admin_name FROM admin_logs ORDER BY admin_name";
        $stmt = $this->pdo->query($sql);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
}
?>