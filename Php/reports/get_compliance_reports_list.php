<?php
/**
 * Returns the list of compliance reports for the employer compliance table.
 * Data is stored in compliance_report_list; table is created and seeded if missing.
 */
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

$response = ['status' => 'ok', 'reports' => []];

try {
    require_once __DIR__ . '/config/database.php';
    $db = ReportDatabase::getInstance();
    $conn = $db->getConnection();

    $conn->exec("
        CREATE TABLE IF NOT EXISTS compliance_report_list (
            report_id VARCHAR(20) PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            description VARCHAR(500) DEFAULT NULL,
            status VARCHAR(50) DEFAULT 'pending',
            risk_level VARCHAR(50) DEFAULT 'low',
            last_updated DATE DEFAULT NULL,
            score INT DEFAULT 0,
            department VARCHAR(100) DEFAULT NULL,
            icon VARCHAR(50) DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )
    ");

    $stmt = $conn->query("SELECT COUNT(*) AS n FROM compliance_report_list");
    $count = (int) $stmt->fetch(PDO::FETCH_ASSOC)['n'];

    if ($count === 0) {
        $defaults = [
            ['CR001', 'Labor Law Compliance Report', 'Comprehensive review of BCEA, LRA, and EEA compliance', 'compliant', 'low', '2024-02-20', 92, 'All Departments', 'bi-briefcase'],
            ['CR002', 'Tax Compliance Report', 'PAYE, UIF, and SDL compliance status', 'pending', 'medium', '2024-02-18', 78, 'Finance', 'bi-calculator'],
            ['CR003', 'POPIA Compliance Report', 'Data protection and privacy compliance', 'compliant', 'low', '2024-02-15', 95, 'All Departments', 'bi-shield-lock'],
            ['CR004', 'Workplace Safety Report', 'OHSA compliance and safety audits', 'review', 'high', '2024-02-10', 65, 'Operations', 'bi-cone-striped'],
            ['CR005', 'BBBEE Compliance Report', 'Broad-Based Black Economic Empowerment status', 'compliant', 'low', '2024-02-05', 88, 'HR', 'bi-globe'],
            ['CR006', 'Skills Development Report', 'SDL compliance and training programs', 'non-compliant', 'critical', '2024-02-01', 45, 'HR', 'bi-mortarboard'],
        ];
        $ins = $conn->prepare("
            INSERT INTO compliance_report_list (report_id, name, description, status, risk_level, last_updated, score, department, icon)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        foreach ($defaults as $row) {
            $ins->execute($row);
        }
    }

    $stmt = $conn->query("
        SELECT report_id AS id, name, description, status, risk_level AS riskLevel,
               last_updated AS lastUpdated, score, department, icon
        FROM compliance_report_list
        ORDER BY report_id
    ");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as &$r) {
        $r['lastUpdated'] = $r['lastUpdated'] ?: null;
        $r['score'] = (int) $r['score'];
    }
    $response['reports'] = $rows;

} catch (Exception $e) {
    $response['status'] = 'error';
    $response['message'] = $e->getMessage();
    $response['reports'] = [
        ['id' => 'CR001', 'name' => 'Labor Law Compliance Report', 'description' => 'Comprehensive review of BCEA, LRA, and EEA compliance', 'status' => 'compliant', 'riskLevel' => 'low', 'lastUpdated' => '2024-02-20', 'score' => 92, 'department' => 'All Departments', 'icon' => 'bi-briefcase'],
        ['id' => 'CR002', 'name' => 'Tax Compliance Report', 'description' => 'PAYE, UIF, and SDL compliance status', 'status' => 'pending', 'riskLevel' => 'medium', 'lastUpdated' => '2024-02-18', 'score' => 78, 'department' => 'Finance', 'icon' => 'bi-calculator'],
        ['id' => 'CR003', 'name' => 'POPIA Compliance Report', 'description' => 'Data protection and privacy compliance', 'status' => 'compliant', 'riskLevel' => 'low', 'lastUpdated' => '2024-02-15', 'score' => 95, 'department' => 'All Departments', 'icon' => 'bi-shield-lock'],
        ['id' => 'CR004', 'name' => 'Workplace Safety Report', 'description' => 'OHSA compliance and safety audits', 'status' => 'review', 'riskLevel' => 'high', 'lastUpdated' => '2024-02-10', 'score' => 65, 'department' => 'Operations', 'icon' => 'bi-cone-striped'],
        ['id' => 'CR005', 'name' => 'BBBEE Compliance Report', 'description' => 'Broad-Based Black Economic Empowerment status', 'status' => 'compliant', 'riskLevel' => 'low', 'lastUpdated' => '2024-02-05', 'score' => 88, 'department' => 'HR', 'icon' => 'bi-globe'],
        ['id' => 'CR006', 'name' => 'Skills Development Report', 'description' => 'SDL compliance and training programs', 'status' => 'non-compliant', 'riskLevel' => 'critical', 'lastUpdated' => '2024-02-01', 'score' => 45, 'department' => 'HR', 'icon' => 'bi-mortarboard'],
    ];
}

echo json_encode($response);
