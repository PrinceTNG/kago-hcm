<?php
/**
 * Dashboard stats API for employer dashboard.
 * Returns: employees, leave, payroll, assets, admins, birthdays, recent leave, asset status.
 */
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

$response = ['status' => 'error', 'message' => '', 'data' => null];

try {
    require_once __DIR__ . '/../config/database.php';
    $db = new Database();
    $conn = $db->getConnection();

    $data = [
        'total_employees' => 0,
        'employees_change_pct' => 0,
        'leave_total' => 0,
        'leave_pending' => 0,
        'leave_approved' => 0,
        'leave_rejected' => 0,
        'payroll_total' => 0,
        'payroll_formatted' => 'R 0',
        'assets_total' => 0,
        'assets_assigned_this_week' => 0,
        'asset_assigned' => 0,
        'asset_available' => 0,
        'asset_under_repair' => 0,
        'admins_total' => 0,
        'birthdays_count' => 0,
        'birthdays' => [],
        'recent_leave_requests' => [],
        'system_admins' => [],
    ];

    // --- Employees ---
    $stmt = $conn->query("SELECT COUNT(*) AS n FROM employees");
    if ($stmt) {
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $data['total_employees'] = (int)($row['n'] ?? 0);
    }
    try {
        $stmt = $conn->query("SELECT COUNT(*) AS n FROM employees WHERE created_at >= DATE_FORMAT(NOW(), '%Y-%m-01')");
        if ($stmt) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $thisMonth = (int)($row['n'] ?? 0);
            $prevTotal = max(0, $data['total_employees'] - $thisMonth);
            $data['employees_change_pct'] = $prevTotal > 0 ? round(($thisMonth / $prevTotal) * 100, 1) : ($thisMonth > 0 ? 100 : 0);
        }
    } catch (Exception $e) {
        $data['employees_change_pct'] = 0;
    }

    // --- Leave ---
    try {
        $stmt = $conn->query("SELECT 
            COUNT(*) AS total,
            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending,
            SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) AS approved,
            SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) AS rejected
            FROM leave_requests");
        if ($stmt) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $data['leave_total'] = (int)($row['total'] ?? 0);
            $data['leave_pending'] = (int)($row['pending'] ?? 0);
            $data['leave_approved'] = (int)($row['approved'] ?? 0);
            $data['leave_rejected'] = (int)($row['rejected'] ?? 0);
        }
    } catch (Exception $e) { /* table may not exist */ }

    // --- Payroll (this month) ---
    try {
        $stmt = $conn->query("SELECT COALESCE(SUM(net_pay), 0) AS s FROM payroll_records WHERE status = 'active' AND YEAR(updated_at) = YEAR(CURDATE()) AND MONTH(updated_at) = MONTH(CURDATE())");
        if ($stmt) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $data['payroll_total'] = (float)($row['s'] ?? 0);
        }
        if ($data['payroll_total'] == 0) {
            $stmt = $conn->query("SELECT COALESCE(SUM(net_pay), 0) AS s FROM payroll_records WHERE status = 'active'");
            if ($stmt) {
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                $data['payroll_total'] = (float)($row['s'] ?? 0);
            }
        }
    } catch (Exception $e) { }
    if ($data['payroll_total'] >= 1000000) {
        $data['payroll_formatted'] = 'R ' . number_format($data['payroll_total'] / 1000000, 1) . 'M';
    } else {
        $data['payroll_formatted'] = 'R ' . number_format($data['payroll_total'], 0);
    }

    // --- Assets ---
    try {
        $stmt = $conn->query("SELECT COUNT(*) AS n FROM assets");
        if ($stmt) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $data['assets_total'] = (int)($row['n'] ?? 0);
        }
        $stmt = $conn->query("SELECT COUNT(*) AS n FROM asset_assignments WHERE assigned_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) AND (assignment_status = 'active' OR assignment_status IS NULL)");
        if ($stmt) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $data['assets_assigned_this_week'] = (int)($row['n'] ?? 0);
        }
        $stmt = $conn->query("SELECT status, COUNT(*) AS cnt FROM assets GROUP BY status");
        if ($stmt) {
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $s = strtolower($row['status'] ?? '');
                $cnt = (int)($row['cnt'] ?? 0);
                if (strpos($s, 'assign') !== false || $s === 'active') $data['asset_assigned'] += $cnt;
                elseif (strpos($s, 'avail') !== false) $data['asset_available'] += $cnt;
                elseif (strpos($s, 'repair') !== false || strpos($s, 'maintain') !== false) $data['asset_under_repair'] += $cnt;
            }
        }
        if ($data['asset_assigned'] == 0 && $data['asset_available'] == 0 && $data['asset_under_repair'] == 0 && $data['assets_total'] > 0) {
            $data['asset_assigned'] = $data['assets_total'];
        }
    } catch (Exception $e) { }

    // --- Admins ---
    try {
        $stmt = $conn->query("SELECT COUNT(*) AS n FROM admin WHERE status = 'active'");
        if ($stmt) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $data['admins_total'] = (int)($row['n'] ?? 0);
        }
        $stmt = $conn->query("SELECT admin_id, full_name, role FROM admin WHERE status = 'active' ORDER BY full_name ASC LIMIT 10");
        if ($stmt) {
            $colors = ['bg-gradient-to-r from-blue-500 to-purple-600', 'bg-gradient-to-r from-green-500 to-emerald-600', 'bg-gradient-to-r from-orange-500 to-amber-600', 'bg-gradient-to-r from-red-500 to-pink-600'];
            $i = 0;
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $name = $row['full_name'] ?? '';
                $parts = preg_split('/\s+/', trim($name), 2);
                $initials = strlen($parts[0]) ? strtoupper(substr($parts[0], 0, 1)) : '';
                $initials .= (isset($parts[1]) && strlen($parts[1])) ? strtoupper(substr($parts[1], 0, 1)) : '';
                if (!$initials) $initials = 'A';
                $data['system_admins'][] = [
                    'id' => (int)$row['admin_id'],
                    'initials' => $initials,
                    'name' => $name,
                    'role' => $row['role'] ?? 'Admin',
                    'status' => 'offline',
                    'color' => $colors[$i % count($colors)],
                ];
                $i++;
            }
        }
    } catch (Exception $e) { }

    // --- Birthdays (next 60 days so "View all" shows more) ---
    try {
        $stmt = $conn->query("SELECT employee_id, full_name, position, date_of_birth FROM employees WHERE date_of_birth IS NOT NULL AND date_of_birth != '' AND (
            (DAYOFYEAR(date_of_birth) >= DAYOFYEAR(CURDATE()) AND DAYOFYEAR(date_of_birth) <= DAYOFYEAR(CURDATE()) + 60)
            OR (DAYOFYEAR(CURDATE()) + 60 > 365 AND DAYOFYEAR(date_of_birth) <= (DAYOFYEAR(CURDATE()) + 60) - 365)
        ) ORDER BY DAYOFYEAR(date_of_birth) ASC LIMIT 50");
        if ($stmt) {
            $colors = ['bg-gradient-to-r from-pink-500 to-purple-600', 'bg-gradient-to-r from-blue-500 to-cyan-600', 'bg-gradient-to-r from-green-500 to-emerald-600', 'bg-gradient-to-r from-orange-500 to-amber-600', 'bg-gradient-to-r from-purple-500 to-violet-600', 'bg-gradient-to-r from-red-500 to-pink-600', 'bg-gradient-to-r from-teal-500 to-cyan-600'];
            $base = new DateTime('now');
            $i = 0;
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $dob = $row['date_of_birth'];
                $d = DateTime::createFromFormat('Y-m-d', $dob);
                if (!$d) $d = new DateTime($dob);
                $d->setDate((int)$base->format('Y'), (int)$d->format('m'), (int)$d->format('d'));
                $days = (int)$base->diff($d)->days;
                if ($d < $base) $days = (int)$base->diff($d->modify('+1 year'))->days;
                $name = $row['full_name'] ?? '';
                $parts = preg_split('/\s+/', trim($name), 2);
                $initials = (strlen($parts[0]) ? strtoupper(substr($parts[0], 0, 1)) : '') . (isset($parts[1]) && strlen($parts[1]) ? strtoupper(substr($parts[1], 0, 1)) : '');
                if (!$initials) $initials = '?';
                $data['birthdays'][] = [
                    'id' => (int)$row['employee_id'],
                    'initials' => $initials,
                    'name' => $name,
                    'position' => $row['position'] ?? '',
                    'date' => $d->format('M j'),
                    'days_until' => $days === 0 ? 'Today' : ($days === 1 ? '1 day' : $days . ' days'),
                    'color' => $colors[$i % count($colors)],
                    'full_date' => $d->format('F j'),
                    'days_until_text' => $days === 0 ? 'Birthday today!' : ('Birthday in ' . $days . ' day' . ($days === 1 ? '' : 's')),
                ];
                $data['birthdays_count']++;
                $i++;
            }
        }
    } catch (Exception $e) { }

    // --- Recent leave requests ---
    try {
        $stmt = $conn->query("SELECT l.leave_id, l.employee_id, l.leave_type, l.status, e.full_name 
            FROM leave_requests l 
            LEFT JOIN employees e ON l.employee_id = e.employee_id 
            ORDER BY l.submitted_at DESC LIMIT 5");
        if ($stmt) {
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $name = $row['full_name'] ?? 'Unknown';
                $parts = preg_split('/\s+/', trim($name), 2);
                $initials = (strlen($parts[0]) ? strtoupper(substr($parts[0], 0, 1)) : '') . (isset($parts[1]) && strlen($parts[1]) ? strtoupper(substr($parts[1], 0, 1)) : '');
                if (!$initials) $initials = '?';
                $data['recent_leave_requests'][] = [
                    'id' => 'LR' . $row['leave_id'],
                    'initials' => $initials,
                    'name' => $name,
                    'type' => $row['leave_type'] ?? 'Leave',
                    'status' => $row['status'] ?? 'pending',
                ];
            }
        }
    } catch (Exception $e) { }

    $response['status'] = 'success';
    $response['data'] = $data;
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
