<?php
/**
 * Employee payroll portal API - humancapital2
 * Returns payroll summary and payslips for the logged-in employee (session).
 * Must be called with session cookie (employee login).
 */
session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Credentials: true');

$response = ['success' => false, 'message' => '', 'summary' => null, 'payslips' => [], 'breakdown' => null, 'taxDocuments' => [], 'uifSubmissions' => []];

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || ($_SESSION['user_type'] ?? '') !== 'employee') {
    $response['message'] = 'Not logged in as employee';
    echo json_encode($response);
    exit;
}
if (isset($_SESSION['expire_time']) && time() > $_SESSION['expire_time']) {
    session_destroy();
    $response['message'] = 'Session expired';
    echo json_encode($response);
    exit;
}

$empId = (int)($_SESSION['employee_id'] ?? $_SESSION['user_id'] ?? 0);
if ($empId <= 0) {
    $response['message'] = 'Employee ID not found in session';
    echo json_encode($response);
    exit;
}

$mysqli = new mysqli('localhost', 'root', '', 'humancapital2');
if ($mysqli->connect_error) {
    $response['message'] = 'Database connection failed';
    echo json_encode($response);
    exit;
}
$mysqli->set_charset('utf8mb4');

// Get full payroll record (including optional allowance columns if present)
$stmt = $mysqli->prepare("SELECT p.* FROM payroll_records p WHERE p.employee_id = ? AND (p.status IS NULL OR p.status != 'terminated')");
$stmt->bind_param('i', $empId);
$stmt->execute();
$pr = $stmt->get_result()->fetch_assoc();

$grossPay = 0;
$netPay = 0;
$ytdEarnings = 0;
$breakdown = ['earnings' => [], 'deductions' => [], 'totalGross' => 0, 'totalDeductions' => 0];

if ($pr) {
    $grossPay = (float)$pr['gross_pay'];
    $netPay = (float)$pr['net_pay'];
    $ytdEarnings = $grossPay * 12;

    $basic = (float)$pr['basic_salary'];
    $totalBenefits = (float)$pr['total_benefits'];
    $paye = (float)$pr['tax_paye'];
    $uif = (float)$pr['uif'];
    $sdl = (float)$pr['sdl'];
    $garnishee = (float)($pr['garnishee_amount'] ?? 0);
    $skillsLevy = round($basic * 0.005, 2);

    $housing = isset($pr['housing_allowance']) ? (float)$pr['housing_allowance'] : 0;
    $transport = isset($pr['transport_allowance']) ? (float)$pr['transport_allowance'] : 0;
    $communication = isset($pr['communication_allowance']) ? (float)$pr['communication_allowance'] : 0;
    $otherAllow = isset($pr['other_allowances']) ? (float)$pr['other_allowances'] : 0;

    // Earnings: Basic + allowances (from optional columns) + benefits from employee_benefits
    $breakdown['earnings'][] = ['name' => 'Basic Salary', 'amount' => $basic];
    if ($housing > 0) $breakdown['earnings'][] = ['name' => 'Housing Allowance', 'amount' => $housing];
    if ($transport > 0) $breakdown['earnings'][] = ['name' => 'Travel Allowance', 'amount' => $transport];
    if ($communication > 0) $breakdown['earnings'][] = ['name' => 'Cell Phone Allowance', 'amount' => $communication];
    if ($otherAllow > 0) $breakdown['earnings'][] = ['name' => 'Other Allowances', 'amount' => $otherAllow];

    $benStmt = $mysqli->prepare("SELECT benefit_name, amount, employee_contribution FROM employee_benefits WHERE payroll_id = ? AND is_active = 1");
    $benStmt->bind_param('i', $pr['payroll_id']);
    $benStmt->execute();
    $benRes = $benStmt->get_result();
    $earningsSum = $basic + $housing + $transport + $communication + $otherAllow;
    while ($b = $benRes->fetch_assoc()) {
        $amt = (float)$b['amount'];
        $empContrib = (float)$b['employee_contribution'];
        if ($amt > 0) {
            $breakdown['earnings'][] = ['name' => $b['benefit_name'], 'amount' => $amt];
            $earningsSum += $amt;
        }
        if ($empContrib > 0) {
            $breakdown['deductions'][] = ['name' => $b['benefit_name'], 'amount' => -$empContrib, 'statutory' => false];
        }
    }
    // Reconcile earnings to gross_pay: if we have total_benefits but no itemized allowances, or sum < gross, add line
    if ($earningsSum < $grossPay && abs($earningsSum - $grossPay) > 0.01) {
        $diff = round($grossPay - $earningsSum, 2);
        $breakdown['earnings'][] = ['name' => ($totalBenefits > 0 && abs($diff - $totalBenefits) < 0.01) ? 'Allowances' : 'Other Allowances', 'amount' => $diff];
    }

    // Deductions: statutory first, then benefit deductions already added above
    $statutoryDeductions = [
        ['name' => 'PAYE (Income Tax)', 'amount' => -$paye, 'statutory' => true],
        ['name' => 'UIF', 'amount' => -$uif, 'statutory' => true],
    ];
    if ($sdl > 0) $statutoryDeductions[] = ['name' => 'SDL', 'amount' => -$sdl, 'statutory' => true];
    if ($skillsLevy > 0) $statutoryDeductions[] = ['name' => 'Skills Levy', 'amount' => -$skillsLevy, 'statutory' => true];
    $breakdown['deductions'] = array_merge($statutoryDeductions, $breakdown['deductions']);
    if ($garnishee > 0) $breakdown['deductions'][] = ['name' => 'Garnishee', 'amount' => -$garnishee, 'statutory' => false];

    $totalDeductionsSum = $paye + $uif + $sdl + $skillsLevy + $garnishee;
    $benStmt2 = $mysqli->prepare("SELECT employee_contribution FROM employee_benefits WHERE payroll_id = ? AND is_active = 1 AND employee_contribution > 0");
    $benStmt2->bind_param('i', $pr['payroll_id']);
    $benStmt2->execute();
    $bRes = $benStmt2->get_result();
    while ($bb = $bRes->fetch_assoc()) { $totalDeductionsSum += (float)$bb['employee_contribution']; }
    $breakdown['totalGross'] = $grossPay;
    $breakdown['totalDeductions'] = $totalDeductionsSum;
}
$response['breakdown'] = $breakdown;

// Next payment date from payroll_periods (next upcoming payment_date)
$nextPayDate = date('Y-m-d', strtotime('last day of this month'));
$periodRes = $mysqli->query("SELECT payment_date FROM payroll_periods WHERE payment_date >= CURDATE() AND status IN ('draft','calculated','approved','paid') ORDER BY payment_date ASC LIMIT 1");
if ($periodRes && $row = $periodRes->fetch_assoc()) {
    $nextPayDate = $row['payment_date'];
}

$response['summary'] = [
    'employee_id' => $empId,
    'latestNetPay' => $netPay,
    'currentSalary' => $netPay,
    'annualGross' => $ytdEarnings,
    'ytdEarnings' => $ytdEarnings,
    'nextPayDate' => $nextPayDate,
];

// Payslips: build from payroll_periods (paid/approved) using current employee gross/net
$payslips = [];
$periodRes = $mysqli->query("SELECT id, period_name, start_date, end_date, payment_date, status FROM payroll_periods WHERE status IN ('paid','approved','calculated') ORDER BY payment_date DESC LIMIT 24");
if ($periodRes) {
    $months = ['January','February','March','April','May','June','July','August','September','October','November','December'];
    $idx = 0;
    while ($row = $periodRes->fetch_assoc()) {
        $idx++;
        $payDate = $row['payment_date'];
        $monthNum = date('n', strtotime($payDate));
        $year = date('Y', strtotime($payDate));
        $payslips[] = [
            'id' => $row['id'] ?: $idx,
            'month' => $months[$monthNum - 1],
            'year' => (string)$year,
            'payment_date' => $payDate,
            'gross_salary' => $grossPay,
            'net_pay' => $netPay,
            'status' => ($row['status'] === 'paid' ? 'paid' : ($row['status'] === 'approved' ? 'approved' : 'calculated')),
            'period_name' => $row['period_name'] ?: ($months[$monthNum - 1] . ' ' . $year),
        ];
    }
}
$response['payslips'] = $payslips;

// Placeholder tax documents (can be extended with real table later)
$response['taxDocuments'] = [
    ['id' => 1, 'name' => 'IRP5 Tax Certificate ' . date('Y'), 'generated' => date('Y') . '-03-15'],
    ['id' => 2, 'name' => 'IRP5 Tax Certificate ' . (date('Y')-1), 'generated' => (date('Y')-1) . '-03-15'],
];

// Placeholder UIF (can be extended with real table later)
$response['uifSubmissions'] = [
    ['id' => 1, 'reference_number' => 'UIF-' . date('Y-m') . '-001', 'submission_period' => date('F Y'), 'status' => 'submitted', 'submitted_date' => date('Y-m-d'), 'report_available' => true],
];

$response['success'] = true;
$response['message'] = 'OK';
echo json_encode($response);
