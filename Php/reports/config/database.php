<?php
// Database configuration for reports - uses build12 humancapital2 database
require_once __DIR__ . '/../../config/database.php';

class ReportDatabase {
    private static $instance = null;
    private $connection;

    private function __construct() {
        $db = new Database();
        $this->connection = $db->getConnection();
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function getConnection() {
        return $this->connection;
    }
    
    // Report-specific queries (optional tables; return empty on missing table)
    public function getComplianceData($reportType, $timeframe = 'monthly') {
        try {
            $sql = "SELECT * FROM compliance_reports 
                    WHERE report_type = ? 
                    AND timeframe = ?
                    ORDER BY created_at DESC 
                    LIMIT 10";
            $stmt = $this->connection->prepare($sql);
            $stmt->execute([$reportType, $timeframe]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            return [];
        }
    }

    public function getReportStatistics($reportId) {
        try {
            $sql = "SELECT * FROM report_statistics WHERE report_id = ?";
            $stmt = $this->connection->prepare($sql);
            $stmt->execute([$reportId]);
            return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (Exception $e) {
            return null;
        }
    }
}
?>