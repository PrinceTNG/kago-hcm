<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type');

// Include your Database class
require_once '../config/database.php'; // Update with correct path

try {
    // Get database connection using your existing class
    $database = new Database();
    $pdo = $database->getConnection();
    
    // Get search parameters
    $searchTerm = isset($_GET['q']) ? trim($_GET['q']) : '';
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
    $showAll = isset($_GET['show_all']) && $_GET['show_all'] === 'true';
    
    // Build query based on search term
    if (empty($searchTerm) && !$showAll) {
        // Show recent/active employees when search is empty (on focus)
        $sql = "SELECT 
                    employee_id,
                    employee_code,
                    full_name,
                    email,
                    position,
                    department,
                    status,
                    CONCAT(full_name, ' (', employee_code, ') - ', department) as display_text
                FROM employees 
                WHERE status = 'active'
                ORDER BY created_at DESC 
                LIMIT :limit";
        
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    } else if (!empty($searchTerm)) {
        // Search with term
        $sql = "SELECT 
                    employee_id,
                    employee_code,
                    full_name,
                    email,
                    position,
                    department,
                    status,
                    id_number,
                    CONCAT(full_name, ' (', employee_code, ') - ', department) as display_text
                FROM employees 
                WHERE status = 'active'
                AND (
                    full_name LIKE :search 
                    OR employee_code LIKE :search 
                    OR id_number LIKE :search 
                    OR department LIKE :search
                    OR email LIKE :search
                    OR position LIKE :search
                )
                ORDER BY 
                    CASE 
                        WHEN full_name LIKE :search_start THEN 1
                        WHEN employee_code LIKE :search_start THEN 2
                        WHEN id_number LIKE :search_start THEN 3
                        ELSE 4
                    END,
                    full_name
                LIMIT :limit";
        
        $stmt = $pdo->prepare($sql);
        $searchParam = "%$searchTerm%";
        $searchStart = "$searchTerm%";
        $stmt->bindValue(':search', $searchParam);
        $stmt->bindValue(':search_start', $searchStart);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    } else {
        // Show all active employees (with pagination for show all)
        $sql = "SELECT 
                    employee_id,
                    employee_code,
                    full_name,
                    email,
                    position,
                    department,
                    status,
                    CONCAT(full_name, ' (', employee_code, ') - ', department) as display_text
                FROM employees 
                WHERE status = 'active'
                ORDER BY full_name 
                LIMIT :limit";
        
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    }
    
    $stmt->execute();
    $results = $stmt->fetchAll();
    
    // Format results
    $formattedResults = array_map(function($employee) {
        return [
            'id' => $employee['employee_id'],
            'code' => $employee['employee_code'],
            'name' => $employee['full_name'],
            'email' => $employee['email'],
            'position' => $employee['position'],
            'department' => $employee['department'],
            'status' => $employee['status'],
            'display_text' => $employee['display_text'],
            'profile_url' => 'employee-profile.html?id=' . $employee['employee_id']
        ];
    }, $results);
    
    echo json_encode([
        'success' => true,
        'data' => $formattedResults,
        'count' => count($formattedResults)
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Database error',
        'message' => $e->getMessage()
    ]);
}