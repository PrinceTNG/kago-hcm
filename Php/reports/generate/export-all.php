<?php
// reports/generate/export-all.php
require_once 'utilities.php';

// Create ZIP file
$zip = new ZipArchive();
$zipFilename = 'Kago-HC-All-Reports-' . date('Y-m-d') . '.zip';

if ($zip->open($zipFilename, ZipArchive::CREATE | ZipArchive::OVERWRITE) === TRUE) {
    
    $reports = [
        '01-labor-law-report.php',
        '02-tax-compliance-report.php', 
        '03-popia-compliance-report.php',
        '04-workplace-safety-report.php',
        '05-bbbee-compliance-report.php',
        '06-skills-development-report.php'
    ];
    
    foreach ($reports as $report) {
        ob_start();
        include $report;
        $html = ob_get_clean();
        
        // Generate PDF
        require_once '../../vendor/autoload.php';
        $mpdf = new \Mpdf\Mpdf();
        $mpdf->WriteHTML($html);
        $pdfContent = $mpdf->Output('', 'S');
        
        $reportName = str_replace(['01-', '02-', '03-', '04-', '05-', '06-', '.php', '-'], 
                                  ['', '', '', '', '', '', '', ' '], $report);
        $reportName = ucwords($reportName) . ' Report.pdf';
        
        $zip->addFromString($reportName, $pdfContent);
    }
    
    // Add summary document
    $summary = "
        KAGO HC - ALL COMPLIANCE REPORTS
        Generated: " . date('F j, Y') . "
        
        This package contains all 6 compliance reports:
        
        1. Labor Law Compliance Report
        2. Tax Compliance Report  
        3. POPIA Compliance Report
        4. Workplace Safety Report
        5. BBBEE Compliance Report
        6. Skills Development Report
        
        CONFIDENTIAL - For Board of Directors Only
    ";
    
    $zip->addFromString('README.txt', $summary);
    
    $zip->close();
    
    // Download the ZIP file
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="' . $zipFilename . '"');
    header('Content-Length: ' . filesize($zipFilename));
    readfile($zipFilename);
    
    // Clean up
    unlink($zipFilename);
    
} else {
    die('Failed to create ZIP file');
}
?>