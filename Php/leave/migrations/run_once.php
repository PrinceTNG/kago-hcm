<?php
/**
 * One-time setup: create leave_requests table if it does not exist.
 * Open in browser: http://localhost/build12/Php/leave/migrations/run_once.php
 * Then delete or restrict access to this file.
 */
header('Content-Type: text/plain; charset=utf-8');

require_once __DIR__ . '/../../config/database.php';

try {
    $database = new Database();
    $pdo = $database->getConnection();
    
    $pdo->exec("CREATE TABLE IF NOT EXISTS leave_requests (
        leave_id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        employee_id INT UNSIGNED NOT NULL,
        employee_code VARCHAR(50) NOT NULL,
        full_name VARCHAR(255) NOT NULL,
        department VARCHAR(255) DEFAULT NULL,
        leave_type VARCHAR(50) NOT NULL,
        start_date DATE NOT NULL,
        end_date DATE NOT NULL,
        total_days DECIMAL(5,2) NOT NULL DEFAULT 0,
        reason TEXT,
        status VARCHAR(20) NOT NULL DEFAULT 'pending',
        attachment_path VARCHAR(512) NULL DEFAULT NULL,
        rejection_reason TEXT NULL,
        submitted_at DATETIME NULL DEFAULT NULL,
        reviewed_by INT UNSIGNED NULL DEFAULT NULL,
        reviewed_at DATETIME NULL DEFAULT NULL,
        created_at DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_employee_id (employee_id),
        INDEX idx_status (status),
        INDEX idx_submitted_at (submitted_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    
    $check = $pdo->query("SHOW TABLES LIKE 'leave_requests'");
    if ($check && $check->rowCount() > 0) {
        echo "OK: leave_requests table exists. Leave portal is connected to the database.\n";
    } else {
        echo "Created: leave_requests table.\n";
    }
} catch (Exception $e) {
    http_response_code(500);
    echo "Error: " . $e->getMessage() . "\n";
    echo "Check that database humancapital2 exists and config in Php/config/database.php is correct (host, username, password).\n";
}
