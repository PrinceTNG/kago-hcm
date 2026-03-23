<?php
/**
 * Payslip Download - humancapital2
 * Generates a professional HTML payslip that auto-opens print dialog
 * When called by logged-in employee, uses session employee_id (secure).
 */
ini_set('display_errors', 0);
error_reporting(E_ALL);
session_start();

$mysqli = new mysqli('localhost', 'root', '', 'humancapital2');
if ($mysqli->connect_error) { die('Database connection failed'); }
$mysqli->set_charset('utf8mb4');

// Detect status column
$statusCol = 'status';
$r = $mysqli->query("SHOW COLUMNS FROM employees LIKE 'employment_status'");
if ($r && $r->num_rows > 0) $statusCol = 'employment_status';

$empId = (int)($_GET['employee_id'] ?? 0);
$period = $_GET['period'] ?? date('F Y');

// If logged in as employee, use session employee_id only (so they can only download their own)
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true && ($_SESSION['user_type'] ?? '') === 'employee') {
    $empId = (int)($_SESSION['employee_id'] ?? $_SESSION['user_id'] ?? 0);
}
if (!$empId) { die('employee_id required'); }

// Get employee + payroll record - try extended columns first, fallback to basic
$extSql = "SELECT p.*, e.employee_code, e.full_name, e.email, e.position, e.department, e.id_number, e.tax_number, e.bank_name, e.bank_account_number FROM payroll_records p JOIN employees e ON p.employee_id = e.employee_id WHERE p.employee_id = ?";
$basicSql = "SELECT p.*, e.employee_code, e.full_name, e.email, e.position, e.department FROM payroll_records p JOIN employees e ON p.employee_id = e.employee_id WHERE p.employee_id = ?";
$stmt = $mysqli->prepare($extSql);
if (!$stmt) $stmt = $mysqli->prepare($basicSql);
$stmt->bind_param('i', $empId);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
if (!$row) { die('No payroll record found for this employee'); }

// Get company settings
$company = ['company_name' => 'Company', 'email' => '', 'phone' => ''];
$cs = $mysqli->query("SELECT * FROM company_settings LIMIT 1");
if ($cs && $c = $cs->fetch_assoc()) $company = $c;

// Calculate PAYE from sars_tax_tables
$basic = (float)$row['basic_salary'];
$totalBenefits = (float)$row['total_benefits'];
$grossPay = (float)$row['gross_pay'];

// PAYE from brackets
$annualGross = $grossPay * 12;
$paye = 0;
$txRes = $mysqli->query("SELECT bracket_from, bracket_to, percentage, rebate FROM sars_tax_tables WHERE tax_year = " . (int)date('Y') . " AND tax_type = 'annual' ORDER BY bracket_from ASC");
$brackets = [];
if ($txRes) while ($b = $txRes->fetch_assoc()) $brackets[] = $b;
if (!empty($brackets)) {
    $cumTax = 0;
    foreach ($brackets as $b) {
        $from = (float)$b['bracket_from']; $to = $b['bracket_to'] ? (float)$b['bracket_to'] : 999999999;
        $rate = (float)$b['percentage'] / 100;
        if ($annualGross <= $from) break;
        if ($annualGross <= $to) { $cumTax += ($annualGross - $from) * $rate; break; }
        $cumTax += ($to - $from) * $rate;
    }
    $rebate = isset($brackets[0]['rebate']) ? (float)$brackets[0]['rebate'] : 17235;
    $paye = round(max(0, $cumTax - $rebate) / 12, 2);
} else {
    $paye = (float)$row['tax_paye'];
}

$uif = round(min($grossPay * 0.01, 177.12), 2);
$sdl = round($grossPay * 0.01, 2);
$skillsLevy = round($basic * 0.005, 2);
$garnishee = (float)($row['garnishee_amount'] ?? 0);
$totalDeductions = $paye + $uif + $sdl + $skillsLevy + $garnishee;
$netPay = round($grossPay - $totalDeductions, 2);

// Allowances
$housing = isset($row['housing_allowance']) ? (float)$row['housing_allowance'] : 0;
$transport = isset($row['transport_allowance']) ? (float)$row['transport_allowance'] : 0;
$communication = isset($row['communication_allowance']) ? (float)$row['communication_allowance'] : 0;
$otherAllow = isset($row['other_allowances']) ? (float)$row['other_allowances'] : 0;

// Benefits from employee_benefits table
$benItems = [];
$bStmt = $mysqli->prepare("SELECT benefit_name, amount FROM employee_benefits WHERE payroll_id = ? AND is_active = 1");
if ($bStmt) { $bStmt->bind_param('i', $row['payroll_id']); $bStmt->execute(); $bRes = $bStmt->get_result(); while ($b = $bRes->fetch_assoc()) $benItems[] = $b; }

// Build earnings items
$earnings = [['name' => 'Basic Salary', 'amount' => $basic]];
if ($housing > 0) $earnings[] = ['name' => 'Housing Allowance', 'amount' => $housing];
if ($transport > 0) $earnings[] = ['name' => 'Transport Allowance', 'amount' => $transport];
if ($communication > 0) $earnings[] = ['name' => 'Communication Allowance', 'amount' => $communication];
if ($otherAllow > 0) $earnings[] = ['name' => 'Other Allowances', 'amount' => $otherAllow];
foreach ($benItems as $b) if ((float)$b['amount'] > 0) $earnings[] = ['name' => $b['benefit_name'], 'amount' => (float)$b['amount']];

// Build deduction items
$deductions = [];
if ($paye > 0) $deductions[] = ['name' => 'PAYE (Pay As You Earn)', 'amount' => $paye];
if ($uif > 0) $deductions[] = ['name' => 'UIF (Unemployment Insurance)', 'amount' => $uif];
if ($sdl > 0) $deductions[] = ['name' => 'SDL (Skills Development Levy)', 'amount' => $sdl];
if ($skillsLevy > 0) $deductions[] = ['name' => 'Skills Levy', 'amount' => $skillsLevy];
if ($garnishee > 0) $deductions[] = ['name' => 'Garnishee Order', 'amount' => $garnishee];

$companyName = htmlspecialchars($company['company_name'] ?? 'Company');
$companyEmail = htmlspecialchars($company['email'] ?? '');
$companyPhone = htmlspecialchars($company['phone'] ?? '');
$empName = htmlspecialchars($row['full_name']);
$empCode = htmlspecialchars($row['employee_code']);
$empDept = htmlspecialchars($row['department']);
$empPosition = htmlspecialchars($row['position']);
$empTax = htmlspecialchars($row['tax_number'] ?? 'Not Provided');
$empBank = htmlspecialchars($row['bank_name'] ?? 'Not Provided');
$empAccount = isset($row['bank_account_number']) ? substr($row['bank_account_number'], 0, -4) . '****' : 'Not Provided';
$empBranch = htmlspecialchars($row['branch_code'] ?? '');
$paymentMethod = ucwords(str_replace('_', ' ', $row['payment_method'] ?? 'Bank Transfer'));
$payDate = date('d F Y');
$reference = 'PS-' . date('Ymd') . '-' . str_pad($empId, 5, '0', STR_PAD_LEFT);

function fmt($v) { return number_format((float)$v, 2); }

// Output HTML payslip
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Payslip - <?= $empName ?> - <?= $period ?></title>
<style>
@page { size: A4; margin: 15mm; }
* { margin: 0; padding: 0; box-sizing: border-box; }
body { font-family: 'Segoe UI', Arial, sans-serif; font-size: 11px; color: #1a1a2e; background: #f0f0f0; }
.payslip { max-width: 210mm; margin: 20px auto; background: #fff; padding: 30px; box-shadow: 0 4px 20px rgba(0,0,0,0.15); }
@media print { body { background: #fff; } .payslip { box-shadow: none; margin: 0; padding: 20px; } .no-print { display: none !important; } }

.header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 3px solid #005EB8; padding-bottom: 15px; margin-bottom: 20px; }
.header h1 { font-size: 28px; color: #005EB8; letter-spacing: 2px; }
.header .company { text-align: right; color: #555; font-size: 11px; }
.header .company strong { font-size: 16px; color: #1a1a2e; display: block; margin-bottom: 4px; }

.ref-bar { display: flex; justify-content: space-between; background: #f8f9fa; border: 1px solid #e9ecef; border-radius: 6px; padding: 10px 16px; margin-bottom: 18px; font-size: 11px; }
.ref-bar .label { color: #6c757d; font-weight: 600; } .ref-bar .value { color: #1a1a2e; font-weight: 700; }

.info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 20px; }
.info-box { border: 1px solid #e9ecef; border-radius: 8px; overflow: hidden; }
.info-box h3 { background: #005EB8; color: #fff; padding: 8px 14px; font-size: 12px; letter-spacing: 0.5px; }
.info-box table { width: 100%; } .info-box td { padding: 6px 14px; font-size: 11px; border-bottom: 1px solid #f0f0f0; }
.info-box td:first-child { color: #6c757d; width: 45%; } .info-box td:last-child { font-weight: 600; text-align: right; }

.section-title { background: #005EB8; color: #fff; padding: 8px 14px; font-size: 12px; font-weight: 700; letter-spacing: 0.5px; border-radius: 6px 6px 0 0; }

.table-wrap { border: 1px solid #e9ecef; border-top: 0; border-radius: 0 0 6px 6px; margin-bottom: 18px; overflow: hidden; }
.table-wrap table { width: 100%; border-collapse: collapse; }
.table-wrap th { background: #f8f9fa; padding: 8px 14px; text-align: left; font-size: 11px; color: #495057; border-bottom: 2px solid #dee2e6; }
.table-wrap th:last-child { text-align: right; }
.table-wrap td { padding: 7px 14px; border-bottom: 1px solid #f0f0f0; font-size: 11px; }
.table-wrap td:last-child { text-align: right; font-family: 'Courier New', monospace; font-weight: 600; }
.table-wrap .total-row { background: #e8f4fd; font-weight: 700; }
.table-wrap .total-row td { border-top: 2px solid #005EB8; }

.net-pay-box { background: linear-gradient(135deg, #005EB8, #0077cc); color: #fff; border-radius: 10px; padding: 22px 30px; display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
.net-pay-box .label { font-size: 16px; font-weight: 600; } .net-pay-box .amount { font-size: 32px; font-weight: 800; letter-spacing: 1px; }
.net-pay-box .sub { font-size: 11px; opacity: 0.85; margin-top: 4px; }

.employer-box { background: #fff8e1; border: 1px solid #ffc107; border-radius: 8px; padding: 14px 18px; margin-bottom: 18px; }
.employer-box h4 { font-size: 12px; color: #856404; margin-bottom: 8px; }
.employer-box .grid { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 10px; }
.employer-box .item { text-align: center; } .employer-box .item .lbl { font-size: 10px; color: #856404; } .employer-box .item .val { font-size: 14px; font-weight: 700; color: #664d03; }

.bank-box { background: #f8f9fa; border: 1px solid #e9ecef; border-radius: 8px; padding: 14px 18px; margin-bottom: 18px; }
.bank-box h4 { font-size: 12px; color: #495057; margin-bottom: 8px; }
.bank-box .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; font-size: 11px; }
.bank-box .lbl { color: #6c757d; } .bank-box .val { font-weight: 600; }

.footer { border-top: 2px solid #005EB8; padding-top: 12px; text-align: center; font-size: 10px; color: #6c757d; margin-top: 20px; }
.footer strong { color: #005EB8; }

.btn-bar { text-align: center; margin: 20px auto; }
.btn-bar button { background: #005EB8; color: #fff; border: none; padding: 12px 30px; border-radius: 6px; font-size: 14px; cursor: pointer; margin: 0 8px; }
.btn-bar button:hover { background: #004a93; }
.btn-bar button.sec { background: #6c757d; } .btn-bar button.sec:hover { background: #5a6268; }
</style>
</head>
<body>
<div class="btn-bar no-print">
  <button onclick="window.print()">🖨 Print / Save as PDF</button>
  <button class="sec" onclick="window.close()">Close</button>
</div>

<div class="payslip">
  <div class="header">
    <div>
      <h1>PAYSLIP</h1>
      <div style="color:#6c757d; font-size:10px; margin-top:4px;">South African Payroll Document</div>
    </div>
    <div class="company">
      <strong><?= $companyName ?></strong>
      <?php if ($companyPhone): ?><?= $companyPhone ?><br><?php endif; ?>
      <?php if ($companyEmail): ?><?= $companyEmail ?><?php endif; ?>
    </div>
  </div>

  <div class="ref-bar">
    <div><span class="label">Reference:</span> <span class="value"><?= $reference ?></span></div>
    <div><span class="label">Pay Period:</span> <span class="value"><?= htmlspecialchars($period) ?></span></div>
    <div><span class="label">Payment Date:</span> <span class="value"><?= $payDate ?></span></div>
  </div>

  <div class="info-grid">
    <div class="info-box">
      <h3>EMPLOYEE INFORMATION</h3>
      <table>
        <tr><td>Name</td><td><?= $empName ?></td></tr>
        <tr><td>Employee ID</td><td><?= $empCode ?></td></tr>
        <tr><td>Department</td><td><?= $empDept ?></td></tr>
        <tr><td>Position</td><td><?= $empPosition ?></td></tr>
        <tr><td>Tax Number</td><td><?= $empTax ?></td></tr>
      </table>
    </div>
    <div class="info-box">
      <h3>PAYMENT SUMMARY</h3>
      <table>
        <tr><td>Basic Salary</td><td>R <?= fmt($basic) ?></td></tr>
        <tr><td>Total Allowances</td><td>R <?= fmt($totalBenefits) ?></td></tr>
        <tr><td>Gross Pay</td><td>R <?= fmt($grossPay) ?></td></tr>
        <tr><td>Total Deductions</td><td style="color:#dc3545">- R <?= fmt($totalDeductions) ?></td></tr>
        <tr><td>Payment Method</td><td><?= $paymentMethod ?></td></tr>
      </table>
    </div>
  </div>

  <!-- Earnings -->
  <div class="section-title">EARNINGS</div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Description</th><th>Amount (R)</th></tr></thead>
      <tbody>
        <?php foreach ($earnings as $e): ?>
        <tr><td><?= htmlspecialchars($e['name']) ?></td><td><?= fmt($e['amount']) ?></td></tr>
        <?php endforeach; ?>
        <tr class="total-row"><td>Total Earnings (Gross Pay)</td><td>R <?= fmt($grossPay) ?></td></tr>
      </tbody>
    </table>
  </div>

  <!-- Deductions -->
  <div class="section-title" style="background:#dc3545;">DEDUCTIONS</div>
  <div class="table-wrap" style="border-color:#f5c6cb;">
    <table>
      <thead><tr><th>Description</th><th>Amount (R)</th></tr></thead>
      <tbody>
        <?php foreach ($deductions as $d): ?>
        <tr><td><?= htmlspecialchars($d['name']) ?></td><td><?= fmt($d['amount']) ?></td></tr>
        <?php endforeach; ?>
        <tr class="total-row" style="background:#fde8e8;"><td>Total Deductions</td><td>R <?= fmt($totalDeductions) ?></td></tr>
      </tbody>
    </table>
  </div>

  <!-- Net Pay -->
  <div class="net-pay-box">
    <div>
      <div class="label">NET PAY</div>
      <div class="sub">Amount payable to employee</div>
    </div>
    <div>
      <div class="amount">R <?= fmt($netPay) ?></div>
      <div class="sub" style="text-align:right">Payment Date: <?= $payDate ?></div>
    </div>
  </div>

  <!-- Bank Details -->
  <div class="bank-box">
    <h4>BANKING DETAILS</h4>
    <div class="grid">
      <div><span class="lbl">Bank:</span> <span class="val"><?= $empBank ?></span></div>
      <div><span class="lbl">Account:</span> <span class="val"><?= $empAccount ?></span></div>
      <div><span class="lbl">Branch Code:</span> <span class="val"><?= $empBranch ?></span></div>
      <div><span class="lbl">Account Holder:</span> <span class="val"><?= $empName ?></span></div>
    </div>
  </div>

  <!-- Employer Contributions -->
  <div class="employer-box">
    <h4>EMPLOYER CONTRIBUTIONS (Not deducted from employee)</h4>
    <div class="grid">
      <div class="item"><div class="lbl">UIF (Employer)</div><div class="val">R <?= fmt($uif) ?></div></div>
      <div class="item"><div class="lbl">SDL</div><div class="val">R <?= fmt($sdl) ?></div></div>
      <div class="item"><div class="lbl">Total Employer Cost</div><div class="val">R <?= fmt($grossPay + $uif + $sdl) ?></div></div>
    </div>
  </div>

  <div class="footer">
    <p><strong>Generated by <?= $companyName ?> Payroll System</strong></p>
    <p>Report generated on <?= date('d F Y H:i:s') ?> | Ref: <?= $reference ?></p>
    <p style="margin-top:6px;color:#dc3545;"><strong>Confidential - For Employee Use Only</strong></p>
  </div>
</div>

<script>
// Auto-trigger print after short delay
setTimeout(function() { window.print(); }, 800);
</script>
</body>
</html>
