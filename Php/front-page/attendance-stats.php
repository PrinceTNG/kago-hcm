<?php
// attendance-stats.php - Get attendance statistics for dashboard
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$host = 'localhost';
$dbname = 'kagohc';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Get last 7 days attendance data
    $sevenDaysAgo = date('Y-m-d', strtotime('-6 days'));
    $today = date('Y-m-d');
    
    // Get attendance summary for last 7 days
    $attendanceStmt = $pdo->prepare("
        SELECT 
            attendance_date,
            COUNT(*) as total_employees,
            SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_count,
            SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_count,
            SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late_count,
            SUM(CASE WHEN status = 'leave' THEN 1 ELSE 0 END) as leave_count,
            SUM(CASE WHEN status = 'half_day' THEN 1 ELSE 0 END) as half_day_count
        FROM attendance 
        WHERE attendance_date BETWEEN ? AND ?
        GROUP BY attendance_date 
        ORDER BY attendance_date
    ");
    $attendanceStmt->execute([$sevenDaysAgo, $today]);
    $dailyAttendance = $attendanceStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Fill in missing dates with zeros
    $attendanceData = [];
    for ($i = 6; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-$i days"));
        $dayName = date('D', strtotime($date)); // Mon, Tue, etc
        
        $found = false;
        foreach ($dailyAttendance as $day) {
            if ($day['attendance_date'] == $date) {
                $attendanceData[] = [
                    'date' => $date,
                    'day' => $dayName,
                    'present' => (int)$day['present_count'],
                    'absent' => (int)$day['absent_count'],
                    'late' => (int)$day['late_count'],
                    'leave' => (int)$day['leave_count'],
                    'half_day' => (int)$day['half_day_count'],
                    'total' => (int)$day['total_employees']
                ];
                $found = true;
                break;
            }
        }
        
        if (!$found) {
            // Get total active employees for this day
            $employeeStmt = $pdo->prepare("
                SELECT COUNT(*) as total 
                FROM employees 
                WHERE status IN ('active', 'on_leave')
                AND start_date <= ?
            ");
            $employeeStmt->execute([$date]);
            $totalEmployees = (int)$employeeStmt->fetch(PDO::FETCH_ASSOC)['total'];
            
            $attendanceData[] = [
                'date' => $date,
                'day' => $dayName,
                'present' => 0,
                'absent' => $totalEmployees,
                'late' => 0,
                'leave' => 0,
                'half_day' => 0,
                'total' => $totalEmployees
            ];
        }
    }
    
    // Get today's attendance summary
    $todayStmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present,
            SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent,
            SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late,
            SUM(CASE WHEN status = 'leave' THEN 1 ELSE 0 END) as on_leave,
            SUM(CASE WHEN status = 'half_day' THEN 1 ELSE 0 END) as half_day
        FROM attendance 
        WHERE attendance_date = ?
    ");
    $todayStmt->execute([$today]);
    $todaySummary = $todayStmt->fetch(PDO::FETCH_ASSOC);
    
    // Get total active employees
    $employeeStmt = $pdo->query("SELECT COUNT(*) as total FROM employees WHERE status IN ('active', 'on_leave')");
    $totalEmployees = (int)$employeeStmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Calculate attendance rate for last 7 days
    $attendanceRateStmt = $pdo->prepare("
        SELECT 
            ROUND(
                (SUM(CASE WHEN status IN ('present', 'late', 'half_day') THEN 1 ELSE 0 END) * 100.0) / 
                COUNT(*), 
                1
            ) as attendance_rate
        FROM attendance 
        WHERE attendance_date BETWEEN ? AND ?
    ");
    $attendanceRateStmt->execute([$sevenDaysAgo, $today]);
    $attendanceRate = $attendanceRateStmt->fetch(PDO::FETCH_ASSOC)['attendance_rate'] ?? 0;
    
    // Get late arrivals today
    $lateTodayStmt = $pdo->prepare("
        SELECT e.full_name, e.employee_code, a.clock_in, a.late_reason
        FROM attendance a
        JOIN employees e ON a.employee_id = e.employee_id
        WHERE a.attendance_date = ? 
        AND a.status = 'late'
        ORDER BY a.clock_in
        LIMIT 5
    ");
    $lateTodayStmt->execute([$today]);
    $lateArrivals = $lateTodayStmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'data' => [
            'daily_attendance' => $attendanceData,
            'today_summary' => [
                'total' => $todaySummary ? (int)$todaySummary['total'] : 0,
                'present' => $todaySummary ? (int)$todaySummary['present'] : 0,
                'absent' => $todaySummary ? (int)$todaySummary['absent'] : ($totalEmployees - ($todaySummary['present'] ?? 0)),
                'late' => $todaySummary ? (int)$todaySummary['late'] : 0,
                'on_leave' => $todaySummary ? (int)$todaySummary['on_leave'] : 0,
                'half_day' => $todaySummary ? (int)$todaySummary['half_day'] : 0
            ],
            'total_employees' => $totalEmployees,
            'attendance_rate' => (float)$attendanceRate,
            'late_arrivals' => $lateArrivals,
            'date_range' => [
                'start' => $sevenDaysAgo,
                'end' => $today,
                'days' => 7
            ]
        ],
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>