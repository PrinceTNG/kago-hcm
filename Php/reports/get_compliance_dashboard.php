<?php
/**
 * Compliance dashboard API: trend chart data, upcoming deadlines, recent updates.
 * Used by employer/compliance/compliance.html.
 */
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

$response = ['status' => 'ok', 'trendData' => [], 'upcomingDeadlines' => [], 'recentUpdates' => []];

try {
    require_once __DIR__ . '/config/database.php';
    $db = ReportDatabase::getInstance();
    $conn = $db->getConnection();

    // --- Trend data: try compliance_reports or report history, else defaults ---
    $trendData = [];
    try {
        $stmt = $conn->query("
            SELECT report_type AS label, AVG(COALESCE(score, 0)) AS value, created_at
            FROM compliance_reports
            WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
            GROUP BY report_type, DATE_FORMAT(created_at, '%Y-%m')
            ORDER BY created_at ASC
            LIMIT 12
        ");
        if ($stmt) {
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if (count($rows) > 0) {
                $months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
                foreach ($rows as $r) {
                    $d = $r['created_at'] ?? null;
                    $label = $d ? $months[(int)date('n', strtotime($d)) - 1] : ($r['label'] ?? '');
                    $trendData[] = ['label' => $label, 'value' => (int)round((float)($r['value'] ?? 0))];
                }
            }
        }
    } catch (Exception $e) {
        $trendData = [];
    }
    if (count($trendData) === 0) {
        $trendData = [
            ['label' => 'Sep', 'value' => 78],
            ['label' => 'Oct', 'value' => 82],
            ['label' => 'Nov', 'value' => 85],
            ['label' => 'Dec', 'value' => 88],
            ['label' => 'Jan', 'value' => 86],
            ['label' => 'Feb', 'value' => 85],
        ];
    }
    $response['trendData'] = $trendData;

    // --- Upcoming deadlines: try table compliance_deadlines, else defaults ---
    $deadlines = [];
    try {
        $stmt = $conn->query("
            SELECT title, due_in_text AS dueIn, urgency
            FROM compliance_deadlines
            WHERE due_date >= CURDATE()
            ORDER BY due_date ASC
            LIMIT 10
        ");
        if ($stmt) {
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $r) {
                $deadlines[] = [
                    'title' => $r['title'] ?? '',
                    'dueIn' => $r['dueIn'] ?? '',
                    'urgency' => $r['urgency'] ?? 'medium',
                ];
            }
        }
    } catch (Exception $e) {
        $deadlines = [];
    }
    if (count($deadlines) === 0) {
        $deadlines = [
            ['title' => 'Tax Submission', 'dueIn' => '3 days', 'urgency' => 'high'],
            ['title' => 'EEA Report', 'dueIn' => '1 week', 'urgency' => 'high'],
            ['title' => 'SDL Payment', 'dueIn' => '2 weeks', 'urgency' => 'medium'],
        ];
    }
    $response['upcomingDeadlines'] = $deadlines;

    // --- Recent updates: try table compliance_updates, else defaults ---
    $updates = [];
    try {
        $stmt = $conn->query("
            SELECT title, type
            FROM compliance_updates
            ORDER BY created_at DESC
            LIMIT 10
        ");
        if ($stmt) {
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $r) {
                $updates[] = [
                    'title' => $r['title'] ?? '',
                    'type' => $r['type'] ?? 'info',
                ];
            }
        }
    } catch (Exception $e) {
        $updates = [];
    }
    if (count($updates) === 0) {
        $updates = [
            ['title' => 'POPIA compliance updated', 'type' => 'success'],
            ['title' => 'Skills Development alert', 'type' => 'alert'],
            ['title' => 'New labor laws added', 'type' => 'info'],
        ];
    }
    $response['recentUpdates'] = $updates;

} catch (Exception $e) {
    $response['status'] = 'error';
    $response['message'] = $e->getMessage();
    $response['trendData'] = [
        ['label' => 'Sep', 'value' => 78],
        ['label' => 'Oct', 'value' => 82],
        ['label' => 'Nov', 'value' => 85],
        ['label' => 'Dec', 'value' => 88],
        ['label' => 'Jan', 'value' => 86],
        ['label' => 'Feb', 'value' => 85],
    ];
    $response['upcomingDeadlines'] = [
        ['title' => 'Tax Submission', 'dueIn' => '3 days', 'urgency' => 'high'],
        ['title' => 'EEA Report', 'dueIn' => '1 week', 'urgency' => 'high'],
        ['title' => 'SDL Payment', 'dueIn' => '2 weeks', 'urgency' => 'medium'],
    ];
    $response['recentUpdates'] = [
        ['title' => 'POPIA compliance updated', 'type' => 'success'],
        ['title' => 'Skills Development alert', 'type' => 'alert'],
        ['title' => 'New labor laws added', 'type' => 'info'],
    ];
}

echo json_encode($response);
