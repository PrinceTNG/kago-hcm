<?php
// reports/generate/report-builder.php
require_once 'utilities.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $reportType = $input['report_type'] ?? 'comprehensive';
    $timeFrame = $input['time_frame'] ?? 'monthly';
    $format = $input['format'] ?? 'pdf';
    
    // Map report type to template
    $templateMap = [
        'labor-law' => '01-labor-law-report.php',
        'tax-compliance' => '02-tax-compliance-report.php',
        'popia-compliance' => '03-popia-compliance-report.php',
        'workplace-safety' => '04-workplace-safety-report.php',
        'bbbee-compliance' => '05-bbbee-compliance-report.php',
        'skills-development' => '06-skills-development-report.php'
    ];
    
    $template = $templateMap[$reportType] ?? '01-labor-law-report.php';
    
    // Generate HTML content
    ob_start();
    include $template;
    $html = ob_get_clean();
    
    // Generate filename
    $filename = 'Kago-HC-' . str_replace(' ', '-', ucwords(str_replace('-', ' ', $reportType))) . 
                '-Report-' . date('Y-m-d');
    
    // Always return HTML - browser will handle print-to-PDF
    header('Content-Type: text/html; charset=utf-8');
    echo $html;
    exit;
}

// If accessed directly, show form
?>
<!DOCTYPE html>
<html>
<head>
    <title>Report Builder</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; }
        select, input { padding: 8px; width: 300px; }
        button { padding: 10px 20px; background: #007bff; color: white; border: none; cursor: pointer; }
    </style>
</head>
<body>
    <h2>Generate Custom Report</h2>
    <form id="reportForm">
        <div class="form-group">
            <label>Report Type:</label>
            <select name="report_type">
                <option value="labor-law">Labor Law Compliance</option>
                <option value="tax-compliance">Tax Compliance</option>
                <option value="popia-compliance">POPIA Compliance</option>
                <option value="workplace-safety">Workplace Safety</option>
                <option value="bbbee-compliance">BBBEE Compliance</option>
                <option value="skills-development">Skills Development</option>
            </select>
        </div>
        
        <div class="form-group">
            <label>Time Frame:</label>
            <select name="time_frame">
                <option value="last-7-days">Last 7 Days</option>
                <option value="last-30-days">Last 30 Days</option>
                <option value="last-quarter">Last Quarter</option>
                <option value="last-6-months">Last 6 Months</option>
                <option value="last-year">Last Year</option>
            </select>
        </div>
        
        <div class="form-group">
            <label>Format:</label>
            <select name="format">
                <option value="pdf">PDF</option>
                <option value="html">HTML</option>
            </select>
        </div>
        
        <button type="submit">Generate Report</button>
    </form>
    
    <script>
        document.getElementById('reportForm').onsubmit = async function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const data = Object.fromEntries(formData);
            
            const response = await fetch('report-builder.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(data)
            });
            
            if (response.ok) {
                const blob = await response.blob();
                const url = window.URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = 'report-' + Date.now() + '.pdf';
                a.click();
            }
        };
    </script>
</body>
</html>