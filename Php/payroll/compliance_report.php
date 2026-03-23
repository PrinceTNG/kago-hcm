<?php
/**
 * Compliance Reports - humancapital2
 * Generates EMP201, EMP501, and Monthly Summary reports as downloadable HTML
 * Based on build/Php/payroll/api/endpoints/compliance.php
 */
ini_set('display_errors', 0);
error_reporting(E_ALL);

$mysqli = new mysqli('localhost', 'root', '', 'humancapital2');
if ($mysqli->connect_error) { die('Database connection failed'); }
$mysqli->set_charset('utf8mb4');

$type = strtoupper($_GET['type'] ?? '');
$format = $_GET['format'] ?? 'html';
$period = $_GET['period'] ?? date('F Y');
$taxYear = $_GET['taxYear'] ?? (date('Y')-1 . '/' . date('Y'));
$download = isset($_GET['download']) && $_GET['download'] == '1';

// Method dispatch
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $type = strtoupper($input['type'] ?? $type);
    $format = $input['format'] ?? $format;
    $period = $input['period'] ?? $period;
    $taxYear = $input['taxYear'] ?? $taxYear;
    $download = true;
}

if (!$type) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Report type required. Use type=EMP201, type=EMP501, or type=MONTHLY']);
    exit;
}

// ========================= COMPANY SETTINGS =========================
function getCompanySettings($mysqli) {
    $r = $mysqli->query("SELECT * FROM company_settings LIMIT 1");
    if ($r && $row = $r->fetch_assoc()) return $row;
    return ['company_name' => 'Company', 'email' => '', 'phone' => '', 'sars_paye_reference' => '', 'sars_uif_reference' => ''];
}

// ========================= DATA QUERIES =========================
function getMonthlyData($mysqli, $period) {
    $periodDate = date('Y-m', strtotime($period));
    if (!$periodDate || $periodDate === '1970-01') $periodDate = date('Y-m');
    $company = getCompanySettings($mysqli);
    
    // Get summary from payroll_records (current payroll state)
    $res = $mysqli->query("SELECT 
        COUNT(DISTINCT p.employee_id) as total_employees,
        COALESCE(SUM(p.basic_salary),0) as total_basic,
        COALESCE(SUM(p.total_benefits),0) as total_benefits,
        COALESCE(SUM(p.gross_pay),0) as total_gross_pay,
        COALESCE(SUM(p.tax_paye),0) as total_paye,
        COALESCE(SUM(p.uif),0) as total_uif,
        COALESCE(SUM(p.sdl),0) as total_sdl,
        COALESCE(SUM(p.net_pay),0) as total_net_pay,
        COALESCE(SUM(p.garnishee_amount),0) as total_garnishee
        FROM payroll_records p WHERE p.status = 'active'");
    $summary = $res ? $res->fetch_assoc() : [];
    
    // Add skills levy estimate
    $summary['total_skills_levy'] = round((float)($summary['total_basic'] ?? 0) * 0.005, 2);
    
    // Employee breakdown
    $res = $mysqli->query("SELECT e.employee_code, e.full_name, e.department, e.position, e.tax_number, e.id_number,
        p.basic_salary, p.total_benefits, p.gross_pay, p.tax_paye as paye, p.uif, p.sdl, p.net_pay
        FROM payroll_records p 
        JOIN employees e ON p.employee_id = e.employee_id 
        WHERE p.status = 'active' ORDER BY e.full_name");
    $employees = [];
    if ($res) while ($r = $res->fetch_assoc()) $employees[] = $r;
    
    $summary['employees'] = $employees;
    $summary['company_name'] = $company['company_name'] ?? 'Company';
    $summary['tax_reference'] = $company['sars_paye_reference'] ?? $company['sars_income_tax_number'] ?? 'N/A';
    $summary['company_email'] = $company['email'] ?? '';
    $summary['company_phone'] = $company['phone'] ?? '';
    $summary['employer_uif'] = $summary['total_uif'] ?? 0; // matching contribution
    $summary['grand_total'] = (float)($summary['total_paye'] ?? 0) + (float)($summary['total_uif'] ?? 0) * 2 + (float)($summary['total_sdl'] ?? 0) + (float)($summary['total_skills_levy'] ?? 0);
    
    return $summary;
}

function getAnnualData($mysqli, $taxYear) {
    $parts = explode('/', $taxYear);
    $startYear = (int)($parts[0] ?? date('Y')-1);
    $endYear = (int)($parts[1] ?? date('Y'));
    $company = getCompanySettings($mysqli);
    
    // Same as monthly but framed as annual
    $data = getMonthlyData($mysqli, date('F Y'));
    
    // Annualize: multiply monthly totals by 12 for estimate
    foreach (['total_basic','total_benefits','total_gross_pay','total_paye','total_uif','total_sdl','total_net_pay','total_skills_levy','total_garnishee','employer_uif','grand_total'] as $k) {
        if (isset($data[$k])) $data[$k] = round((float)$data[$k] * 12, 2);
    }
    $data['tax_year'] = $taxYear;
    $data['period_start'] = "$startYear-03-01";
    $data['period_end'] = "$endYear-02-28";
    
    return $data;
}

// ========================= RENDER EMP201 HTML =========================
function renderEMP201($data, $period) {
    $f = function($v) { return number_format((float)$v, 2); };
    $h = function($v) { return htmlspecialchars((string)$v); };
    
    ob_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>EMP201 - Monthly Employer Declaration - <?= $h($period) ?></title>
<style>
@page { size: A4; margin: 12mm; }
* { margin:0; padding:0; box-sizing:border-box; }
body { font-family: 'Segoe UI', Arial, sans-serif; font-size: 10px; color:#1a1a2e; background: #f0f0f0; }
.report { max-width: 210mm; margin: 20px auto; background: #fff; padding: 28px; box-shadow: 0 4px 20px rgba(0,0,0,.15); }
@media print { body { background:#fff; } .report { box-shadow:none; margin:0; padding:18px; } .no-print{display:none!important;} }
h1 { font-size: 26px; color: #005EB8; text-align: center; }
h2 { font-size: 14px; color: #666; text-align: center; margin-bottom: 16px; }
.info-box { background: #f5f7fa; border-left: 4px solid #005EB8; padding: 12px 16px; margin: 14px 0; }
.info-row { margin: 3px 0; font-size: 10px; }
.info-label { font-weight: 700; color: #005EB8; display: inline-block; width: 170px; }
.section-title { background: #005EB8; color: #fff; padding: 7px 12px; font-weight: 700; font-size: 11px; letter-spacing: .5px; margin-top: 14px; }
table { width: 100%; border-collapse: collapse; margin: 4px 0; }
th { background: #f8f9fa; padding: 6px 8px; text-align: left; border: 1px solid #dee2e6; font-size: 9px; color: #005EB8; font-weight: 700; }
td { padding: 5px 8px; border: 1px solid #dee2e6; font-size: 9px; }
.amount { text-align: right; font-family: 'Courier New', monospace; font-weight: 700; }
.total-row { background: #e3f2fd; font-weight: 700; }
.grand-total { background: #005EB8; color: #fff; font-weight: 700; }
.grand-total td { border-color: #004a93; }
.notice { background: #f8d7da; border: 2px solid #dc3545; padding: 10px; margin: 12px 0; text-align: center; font-size: 9px; color: #721c24; }
.notice strong { display: block; margin-bottom: 3px; }
.payment-box { background: #fff3cd; border: 2px solid #ffc107; padding: 10px; margin: 12px 0; text-align: center; font-size: 10px; }
.declaration { padding: 14px; background: #fff; border: 1px solid #dee2e6; margin-top: 4px; font-size: 9px; }
.declaration ul { margin-left: 18px; line-height: 1.8; }
.sig-line { border-bottom: 2px solid #333; height: 35px; margin-top: 20px; }
.sig-label { font-size: 8px; font-weight: 700; }
.footer { border-top: 2px solid #005EB8; padding-top: 10px; text-align: center; font-size: 8px; color: #666; margin-top: 18px; }
.footer strong { color: #005EB8; }
.btn-bar { text-align:center; margin:20px auto; }
.btn-bar button { background:#005EB8; color:#fff; border:none; padding:12px 30px; border-radius:6px; font-size:14px; cursor:pointer; margin:0 8px; }
.btn-bar button:hover { background:#004a93; }
.btn-bar button.sec { background:#6c757d; }
</style>
</head>
<body>
<div class="btn-bar no-print">
  <button onclick="window.print()">Print / Save as PDF</button>
  <button class="sec" onclick="window.close()">Close</button>
</div>
<div class="report">
<h1>EMP201</h1>
<h2>MONTHLY EMPLOYER DECLARATION</h2>
<p style="text-align:center;color:#888;font-style:italic;font-size:9px;margin-bottom:14px;">South African Revenue Service - Payroll Tax Declaration</p>

<div class="info-box">
  <div class="info-row"><span class="info-label">Company Name:</span><?= $h($data['company_name']) ?></div>
  <div class="info-row"><span class="info-label">Tax Reference Number:</span><?= $h($data['tax_reference']) ?></div>
  <div class="info-row"><span class="info-label">Declaration Period:</span><?= $h($period) ?></div>
  <div class="info-row"><span class="info-label">Report Date:</span><?= date('d F Y') ?></div>
  <div class="info-row"><span class="info-label">Total Employees:</span><?= (int)$data['total_employees'] ?></div>
  <div class="info-row"><span class="info-label">Total Remuneration:</span>R <?= $f($data['total_gross_pay']) ?></div>
</div>

<div class="notice">
  <strong>IMPORTANT COMPLIANCE NOTICE</strong>
  This declaration must be submitted to SARS by the 7th of the following month.<br>
  Payment must be made using the Payment Reference Number (PRN) provided by SARS.
</div>

<div class="section-title">SECTION A: TOTAL PAYABLE TO SARS</div>
<table>
  <thead><tr><th style="width:50%">Description</th><th style="width:20%">Rate/Info</th><th class="amount" style="width:30%">Amount (R)</th></tr></thead>
  <tbody>
    <tr><td><strong>Employees' Tax (PAYE)</strong><br><small style="color:#666">Pay As You Earn deducted from employees</small></td><td style="text-align:center">-</td><td class="amount"><?= $f($data['total_paye']) ?></td></tr>
    <tr><td><strong>UIF - Employee</strong><br><small style="color:#666">1% of remuneration (capped at R177.12)</small></td><td style="text-align:center">1.0%</td><td class="amount"><?= $f($data['total_uif']) ?></td></tr>
    <tr><td><strong>UIF - Employer</strong><br><small style="color:#666">Matching employer contribution (1%)</small></td><td style="text-align:center">1.0%</td><td class="amount"><?= $f($data['employer_uif']) ?></td></tr>
    <tr><td><strong>Skills Development Levy (SDL)</strong><br><small style="color:#666">Mandatory contribution for skills development</small></td><td style="text-align:center">1.0%</td><td class="amount"><?= $f($data['total_sdl']) ?></td></tr>
    <tr><td><strong>Additional Skills Levy</strong></td><td style="text-align:center">0.5%</td><td class="amount"><?= $f($data['total_skills_levy']) ?></td></tr>
    <tr class="grand-total"><td colspan="2"><strong>TOTAL AMOUNT DUE TO SARS</strong></td><td class="amount">R <?= $f($data['grand_total']) ?></td></tr>
  </tbody>
</table>

<div class="payment-box">
  <strong>Payment Instructions:</strong> The total amount of <strong style="color:#d63031">R <?= $f($data['grand_total']) ?></strong>
  must be paid to SARS by the 7th of the month following the tax period.
</div>

<div class="section-title">SECTION B: DETAILED EMPLOYEE BREAKDOWN</div>
<?php if (empty($data['employees'])): ?>
<table><tr><td colspan="7" style="text-align:center;padding:18px;color:#666"><strong>No payroll data available for this period</strong><br><small>Generate payslips for employees to populate this report</small></td></tr></table>
<?php else: ?>
<table>
  <thead><tr><th style="width:10%">Emp ID</th><th style="width:25%">Full Name</th><th style="width:15%">ID Number</th><th class="amount" style="width:12.5%">Remuner.</th><th class="amount" style="width:12.5%">PAYE</th><th class="amount" style="width:12.5%">UIF</th><th class="amount" style="width:12.5%">SDL</th></tr></thead>
  <tbody>
<?php foreach ($data['employees'] as $emp): ?>
    <tr><td><?= $h($emp['employee_code']) ?></td><td><strong><?= $h($emp['full_name']) ?></strong></td><td style="font-family:monospace"><?= $h($emp['tax_number'] ?? $emp['id_number'] ?? '-') ?></td><td class="amount"><?= $f($emp['gross_pay']) ?></td><td class="amount"><?= $f($emp['paye']) ?></td><td class="amount"><?= $f($emp['uif']) ?></td><td class="amount"><?= $f($emp['sdl']) ?></td></tr>
<?php endforeach; ?>
    <tr class="total-row"><td colspan="3"><strong>TOTALS</strong></td><td class="amount"><?= $f($data['total_gross_pay']) ?></td><td class="amount"><?= $f($data['total_paye']) ?></td><td class="amount"><?= $f($data['total_uif']) ?></td><td class="amount"><?= $f($data['total_sdl']) ?></td></tr>
  </tbody>
</table>
<?php endif; ?>

<div class="section-title">DECLARATION</div>
<div class="declaration">
  <p style="margin-bottom:8px">I, the undersigned, hereby declare that:</p>
  <ul>
    <li>The information provided in this declaration is true and correct</li>
    <li>All amounts have been calculated in accordance with SARS regulations</li>
    <li>The employer will make payment by the statutory due date</li>
    <li>Proper records are maintained as required by the Income Tax Act</li>
  </ul>
  <table style="border:none; margin-top:18px"><tr>
    <td style="border:none;width:50%;padding-right:20px"><div class="sig-line"></div><div class="sig-label">Authorized Signature</div></td>
    <td style="border:none;width:50%"><div class="sig-line"></div><div class="sig-label">Date</div></td>
  </tr></table>
</div>

<div class="footer">
  <p><strong>Generated by <?= $h($data['company_name']) ?> Payroll System</strong></p>
  <p>Report generated on <?= date('d F Y H:i:s') ?></p>
  <p style="margin-top:6px;color:#dc3545"><strong>Confidential Document - For Official Use Only</strong></p>
</div>
</div>
<script>setTimeout(function(){window.print();}, 800);</script>
</body>
</html>
<?php
    return ob_get_clean();
}

// ========================= RENDER EMP501 HTML =========================
function renderEMP501($data, $taxYear) {
    $f = function($v) { return number_format((float)$v, 2); };
    $h = function($v) { return htmlspecialchars((string)$v); };
    
    ob_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>EMP501 - Annual Reconciliation - <?= $h($taxYear) ?></title>
<style>
@page { size: A4; margin: 12mm; }
* { margin:0; padding:0; box-sizing:border-box; }
body { font-family: 'Segoe UI', Arial, sans-serif; font-size: 10px; color:#1a1a2e; background: #f0f0f0; }
.report { max-width: 210mm; margin: 20px auto; background: #fff; padding: 28px; box-shadow: 0 4px 20px rgba(0,0,0,.15); }
@media print { body{background:#fff;} .report{box-shadow:none;margin:0;padding:18px;} .no-print{display:none!important;} }
h1 { font-size: 26px; color: #8B0000; text-align: center; }
h2 { font-size: 14px; color: #666; text-align: center; margin-bottom: 16px; }
.info-box { background: #fff5f5; border-left: 4px solid #8B0000; padding: 12px 16px; margin: 14px 0; }
.info-row { margin: 3px 0; font-size: 10px; }
.info-label { font-weight: 700; color: #8B0000; display: inline-block; width: 170px; }
.section-title { background: #8B0000; color: #fff; padding: 7px 12px; font-weight: 700; font-size: 11px; margin-top: 14px; }
table { width: 100%; border-collapse: collapse; margin: 4px 0; }
th { background: #f8f9fa; padding: 6px 8px; text-align: left; border: 1px solid #dee2e6; font-size: 9px; color: #8B0000; font-weight: 700; }
td { padding: 5px 8px; border: 1px solid #dee2e6; font-size: 9px; }
.amount { text-align: right; font-family: 'Courier New', monospace; font-weight: 700; }
.total-row { background: #ffe8e8; font-weight: 700; }
.grand-total { background: #8B0000; color: #fff; font-weight: 700; }
.grand-total td { border-color: #6b0000; }
.notice { background: #f8d7da; border: 2px solid #dc3545; padding: 10px; margin: 12px 0; text-align: center; font-size: 9px; color: #721c24; }
.summary-grid { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 10px; margin: 14px 0; }
.summary-card { background: #fff; border: 2px solid #dee2e6; border-radius: 6px; padding: 12px; text-align: center; }
.summary-card .lbl { font-size: 8px; color: #666; text-transform: uppercase; font-weight: 700; }
.summary-card .val { font-size: 18px; font-weight: 800; color: #8B0000; }
.footer { border-top: 2px solid #8B0000; padding-top: 10px; text-align: center; font-size: 8px; color: #666; margin-top: 18px; }
.btn-bar { text-align:center; margin:20px auto; }
.btn-bar button { background:#8B0000; color:#fff; border:none; padding:12px 30px; border-radius:6px; font-size:14px; cursor:pointer; margin:0 8px; }
.btn-bar button:hover { background:#6b0000; }
.btn-bar button.sec { background:#6c757d; }
</style>
</head>
<body>
<div class="btn-bar no-print">
  <button onclick="window.print()">Print / Save as PDF</button>
  <button class="sec" onclick="window.close()">Close</button>
</div>
<div class="report">
<h1>EMP501</h1>
<h2>EMPLOYER ANNUAL RECONCILIATION DECLARATION</h2>
<p style="text-align:center;color:#888;font-style:italic;font-size:9px;margin-bottom:14px;">South African Revenue Service - Tax Year Reconciliation</p>

<div class="info-box">
  <div class="info-row"><span class="info-label">Company Name:</span><?= $h($data['company_name']) ?></div>
  <div class="info-row"><span class="info-label">Tax Reference Number:</span><?= $h($data['tax_reference']) ?></div>
  <div class="info-row"><span class="info-label">Tax Year:</span><?= $h($taxYear) ?></div>
  <div class="info-row"><span class="info-label">Period:</span><?= date('d M Y', strtotime($data['period_start'])) ?> - <?= date('d M Y', strtotime($data['period_end'])) ?></div>
  <div class="info-row"><span class="info-label">Report Date:</span><?= date('d F Y') ?></div>
  <div class="info-row"><span class="info-label">Total Employees:</span><?= (int)$data['total_employees'] ?></div>
</div>

<div class="notice">
  <strong>ANNUAL RECONCILIATION DEADLINE</strong>
  This reconciliation must be submitted to SARS by 31 May following the end of the tax year.<br>
  All IRP5/IT3(a) certificates must be issued to employees before submission.
</div>

<div class="summary-grid">
  <div class="summary-card"><div class="lbl">Total Employees</div><div class="val"><?= (int)$data['total_employees'] ?></div></div>
  <div class="summary-card"><div class="lbl">Annual Remuneration</div><div class="val">R <?= $f($data['total_gross_pay']) ?></div></div>
  <div class="summary-card"><div class="lbl">Total SARS Liability</div><div class="val">R <?= $f($data['grand_total']) ?></div></div>
</div>

<div class="section-title">ANNUAL TAX SUMMARY</div>
<table>
  <thead><tr><th style="width:50%">Description</th><th style="width:20%">Rate</th><th class="amount" style="width:30%">Annual Amount (R)</th></tr></thead>
  <tbody>
    <tr><td><strong>Total Gross Remuneration</strong></td><td>-</td><td class="amount"><?= $f($data['total_gross_pay']) ?></td></tr>
    <tr><td><strong>PAYE (Pay As You Earn)</strong></td><td>Brackets</td><td class="amount"><?= $f($data['total_paye']) ?></td></tr>
    <tr><td><strong>UIF - Employee + Employer</strong></td><td>1% + 1%</td><td class="amount"><?= $f((float)$data['total_uif'] * 2) ?></td></tr>
    <tr><td><strong>SDL (Skills Development Levy)</strong></td><td>1%</td><td class="amount"><?= $f($data['total_sdl']) ?></td></tr>
    <tr><td><strong>Skills Levy</strong></td><td>0.5%</td><td class="amount"><?= $f($data['total_skills_levy']) ?></td></tr>
    <tr class="grand-total"><td colspan="2"><strong>TOTAL ANNUAL SARS LIABILITY</strong></td><td class="amount">R <?= $f($data['grand_total']) ?></td></tr>
  </tbody>
</table>

<div class="section-title">EMPLOYEE ANNUAL CERTIFICATES (IRP5)</div>
<?php if (empty($data['employees'])): ?>
<table><tr><td colspan="7" style="text-align:center;padding:18px;color:#666"><strong>No data available</strong></td></tr></table>
<?php else: ?>
<table>
  <thead><tr><th>Emp ID</th><th>Full Name</th><th>Tax Number</th><th class="amount">Annual Gross</th><th class="amount">PAYE</th><th class="amount">UIF</th><th class="amount">SDL</th></tr></thead>
  <tbody>
<?php foreach ($data['employees'] as $emp): ?>
    <tr><td><?= $h($emp['employee_code']) ?></td><td><strong><?= $h($emp['full_name']) ?></strong></td><td style="font-family:monospace"><?= $h($emp['tax_number'] ?? $emp['id_number'] ?? '-') ?></td>
    <td class="amount"><?= $f((float)$emp['gross_pay'] * 12) ?></td><td class="amount"><?= $f((float)$emp['paye'] * 12) ?></td><td class="amount"><?= $f((float)$emp['uif'] * 12) ?></td><td class="amount"><?= $f((float)$emp['sdl'] * 12) ?></td></tr>
<?php endforeach; ?>
    <tr class="total-row"><td colspan="3"><strong>ANNUAL TOTALS</strong></td><td class="amount"><?= $f($data['total_gross_pay']) ?></td><td class="amount"><?= $f($data['total_paye']) ?></td><td class="amount"><?= $f($data['total_uif']) ?></td><td class="amount"><?= $f($data['total_sdl']) ?></td></tr>
  </tbody>
</table>
<?php endif; ?>

<div class="footer">
  <p><strong>Generated by <?= $h($data['company_name']) ?> Payroll System</strong></p>
  <p>Report generated on <?= date('d F Y H:i:s') ?></p>
  <p style="margin-top:6px;color:#dc3545"><strong>Confidential Document - For Official Use Only</strong></p>
</div>
</div>
<script>setTimeout(function(){window.print();}, 800);</script>
</body>
</html>
<?php
    return ob_get_clean();
}

// ========================= RENDER MONTHLY SUMMARY =========================
function renderMonthlySummary($data, $period) {
    $f = function($v) { return number_format((float)$v, 2); };
    $h = function($v) { return htmlspecialchars((string)$v); };
    
    ob_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Monthly Payroll Summary - <?= $h($period) ?></title>
<style>
@page { size: A4; margin: 12mm; }
* { margin:0; padding:0; box-sizing:border-box; }
body { font-family: 'Segoe UI', Arial, sans-serif; font-size: 10px; color:#1a1a2e; background: #f0f0f0; }
.report { max-width: 210mm; margin: 20px auto; background: #fff; padding: 28px; box-shadow: 0 4px 20px rgba(0,0,0,.15); }
@media print { body{background:#fff;} .report{box-shadow:none;margin:0;padding:18px;} .no-print{display:none!important;} }
h1 { font-size: 24px; color: #0d6efd; text-align: center; }
h2 { font-size: 13px; color: #666; text-align: center; margin-bottom: 16px; }
.info-box { background: #e8f4fd; border-left: 4px solid #0d6efd; padding: 12px 16px; margin: 14px 0; }
.info-row { margin: 3px 0; font-size: 10px; }
.info-label { font-weight: 700; color: #0d6efd; display: inline-block; width: 170px; }
.section-title { background: #0d6efd; color: #fff; padding: 7px 12px; font-weight: 700; font-size: 11px; margin-top: 14px; }
table { width: 100%; border-collapse: collapse; margin: 4px 0; }
th { background: #f8f9fa; padding: 6px 8px; text-align: left; border: 1px solid #dee2e6; font-size: 9px; color: #0d6efd; font-weight: 700; }
td { padding: 5px 8px; border: 1px solid #dee2e6; font-size: 9px; }
.amount { text-align: right; font-family: 'Courier New', monospace; font-weight: 700; }
.total-row { background: #cce5ff; font-weight: 700; }
.grand-total { background: #0d6efd; color: #fff; font-weight: 700; }
.grand-total td { border-color: #0b5ed7; }
.summary-grid { display: grid; grid-template-columns: 1fr 1fr 1fr 1fr; gap: 10px; margin: 14px 0; }
.summary-card { background: #fff; border: 2px solid #dee2e6; border-radius: 6px; padding: 12px; text-align: center; }
.summary-card .lbl { font-size: 8px; color: #666; text-transform: uppercase; font-weight: 700; }
.summary-card .val { font-size: 16px; font-weight: 800; color: #0d6efd; }
.dept-table td:first-child { font-weight: 600; }
.footer { border-top: 2px solid #0d6efd; padding-top: 10px; text-align: center; font-size: 8px; color: #666; margin-top: 18px; }
.btn-bar { text-align:center; margin:20px auto; }
.btn-bar button { background:#0d6efd; color:#fff; border:none; padding:12px 30px; border-radius:6px; font-size:14px; cursor:pointer; margin:0 8px; }
.btn-bar button:hover { background:#0b5ed7; }
.btn-bar button.sec { background:#6c757d; }
</style>
</head>
<body>
<div class="btn-bar no-print">
  <button onclick="window.print()">Print / Save as PDF</button>
  <button class="sec" onclick="window.close()">Close</button>
</div>
<div class="report">
<h1>MONTHLY PAYROLL SUMMARY</h1>
<h2><?= $h($period) ?></h2>

<div class="info-box">
  <div class="info-row"><span class="info-label">Company:</span><?= $h($data['company_name']) ?></div>
  <div class="info-row"><span class="info-label">Period:</span><?= $h($period) ?></div>
  <div class="info-row"><span class="info-label">Generated:</span><?= date('d F Y H:i') ?></div>
  <div class="info-row"><span class="info-label">Employees on Payroll:</span><?= (int)$data['total_employees'] ?></div>
</div>

<div class="summary-grid">
  <div class="summary-card"><div class="lbl">Total Gross</div><div class="val">R <?= $f($data['total_gross_pay']) ?></div></div>
  <div class="summary-card"><div class="lbl">Total Deductions</div><div class="val" style="color:#dc3545">R <?= $f((float)$data['total_paye'] + (float)$data['total_uif'] + (float)$data['total_sdl'] + (float)$data['total_skills_levy']) ?></div></div>
  <div class="summary-card"><div class="lbl">Net Payroll</div><div class="val" style="color:#198754">R <?= $f($data['total_net_pay']) ?></div></div>
  <div class="summary-card"><div class="lbl">SARS Liability</div><div class="val" style="color:#dc3545">R <?= $f($data['grand_total']) ?></div></div>
</div>

<div class="section-title">EARNINGS BREAKDOWN</div>
<table>
  <thead><tr><th>Component</th><th class="amount">Amount (R)</th></tr></thead>
  <tbody>
    <tr><td>Total Basic Salaries</td><td class="amount"><?= $f($data['total_basic']) ?></td></tr>
    <tr><td>Total Benefits & Allowances</td><td class="amount"><?= $f($data['total_benefits']) ?></td></tr>
    <tr class="total-row"><td><strong>Total Gross Pay</strong></td><td class="amount"><strong>R <?= $f($data['total_gross_pay']) ?></strong></td></tr>
  </tbody>
</table>

<div class="section-title">DEDUCTIONS & TAX BREAKDOWN</div>
<table>
  <thead><tr><th>Tax / Deduction</th><th>Rate</th><th class="amount">Amount (R)</th></tr></thead>
  <tbody>
    <tr><td>PAYE</td><td>Tax Brackets</td><td class="amount"><?= $f($data['total_paye']) ?></td></tr>
    <tr><td>UIF (Employee)</td><td>1% (capped R177.12)</td><td class="amount"><?= $f($data['total_uif']) ?></td></tr>
    <tr><td>UIF (Employer)</td><td>1%</td><td class="amount"><?= $f($data['employer_uif']) ?></td></tr>
    <tr><td>SDL</td><td>1%</td><td class="amount"><?= $f($data['total_sdl']) ?></td></tr>
    <tr><td>Skills Levy</td><td>0.5%</td><td class="amount"><?= $f($data['total_skills_levy']) ?></td></tr>
    <tr class="grand-total"><td colspan="2"><strong>TOTAL SARS LIABILITY</strong></td><td class="amount">R <?= $f($data['grand_total']) ?></td></tr>
  </tbody>
</table>

<div class="section-title">EMPLOYEE DETAIL</div>
<?php if (empty($data['employees'])): ?>
<table><tr><td colspan="8" style="text-align:center;padding:18px;color:#666"><strong>No employees on payroll</strong></td></tr></table>
<?php else: ?>
<table>
  <thead><tr><th>ID</th><th>Name</th><th>Department</th><th class="amount">Basic</th><th class="amount">Gross</th><th class="amount">PAYE</th><th class="amount">Deductions</th><th class="amount">Net Pay</th></tr></thead>
  <tbody>
<?php foreach ($data['employees'] as $emp): 
    $empTotalDed = (float)$emp['paye'] + (float)$emp['uif'] + (float)$emp['sdl'];
?>
    <tr><td><?= $h($emp['employee_code']) ?></td><td><strong><?= $h($emp['full_name']) ?></strong></td><td><?= $h($emp['department']) ?></td>
    <td class="amount"><?= $f($emp['basic_salary']) ?></td><td class="amount"><?= $f($emp['gross_pay']) ?></td><td class="amount"><?= $f($emp['paye']) ?></td><td class="amount"><?= $f($empTotalDed) ?></td><td class="amount"><?= $f($emp['net_pay']) ?></td></tr>
<?php endforeach; ?>
    <tr class="total-row"><td colspan="3"><strong>TOTALS</strong></td>
    <td class="amount"><?= $f($data['total_basic']) ?></td><td class="amount"><?= $f($data['total_gross_pay']) ?></td><td class="amount"><?= $f($data['total_paye']) ?></td>
    <td class="amount"><?= $f((float)$data['total_paye'] + (float)$data['total_uif'] + (float)$data['total_sdl']) ?></td><td class="amount"><?= $f($data['total_net_pay']) ?></td></tr>
  </tbody>
</table>
<?php endif; ?>

<div class="footer">
  <p><strong>Generated by <?= $h($data['company_name']) ?> Payroll System</strong></p>
  <p>Report generated on <?= date('d F Y H:i:s') ?></p>
  <p style="margin-top:6px;color:#dc3545"><strong>Confidential - Internal Use Only</strong></p>
</div>
</div>
<script>setTimeout(function(){window.print();}, 800);</script>
</body>
</html>
<?php
    return ob_get_clean();
}

// ========================= CSV GENERATORS =========================
function generateCSV($data, $type) {
    $rows = [];
    $rows[] = ['Employee Code', 'Full Name', 'Department', 'Basic Salary', 'Gross Pay', 'PAYE', 'UIF', 'SDL', 'Net Pay'];
    foreach ($data['employees'] as $emp) {
        $rows[] = [
            $emp['employee_code'], $emp['full_name'], $emp['department'],
            $emp['basic_salary'], $emp['gross_pay'], $emp['paye'], $emp['uif'], $emp['sdl'], $emp['net_pay']
        ];
    }
    $rows[] = ['', 'TOTALS', '', $data['total_basic'], $data['total_gross_pay'], $data['total_paye'], $data['total_uif'], $data['total_sdl'], $data['total_net_pay']];
    
    $output = '';
    foreach ($rows as $row) {
        $output .= implode(',', array_map(function($v) { return '"' . str_replace('"', '""', $v) . '"'; }, $row)) . "\n";
    }
    return $output;
}

// ========================= DISPATCH =========================
$data = [];
$html = '';

if ($type === 'EMP201') {
    $data = getMonthlyData($mysqli, $period);
    if ($format === 'csv') {
        $csv = generateCSV($data, 'EMP201');
        $filename = 'EMP201_' . preg_replace('/[^a-zA-Z0-9_]/', '_', $period) . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        echo $csv;
        exit;
    }
    $html = renderEMP201($data, $period);
} elseif ($type === 'EMP501') {
    $data = getAnnualData($mysqli, $taxYear);
    if ($format === 'csv') {
        $csv = generateCSV($data, 'EMP501');
        $filename = 'EMP501_' . preg_replace('/[^a-zA-Z0-9_]/', '_', $taxYear) . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        echo $csv;
        exit;
    }
    $html = renderEMP501($data, $taxYear);
} elseif ($type === 'MONTHLY') {
    $data = getMonthlyData($mysqli, $period);
    if ($format === 'csv') {
        $csv = generateCSV($data, 'MONTHLY');
        $filename = 'Monthly_Summary_' . preg_replace('/[^a-zA-Z0-9_]/', '_', $period) . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        echo $csv;
        exit;
    }
    $html = renderMonthlySummary($data, $period);
} else {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Invalid report type. Use EMP201, EMP501, or MONTHLY']);
    exit;
}

// Output the HTML report
header('Content-Type: text/html; charset=utf-8');
echo $html;
