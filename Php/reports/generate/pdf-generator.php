<?php
// reports/generate/pdf-generator.php
require_once '../../vendor/autoload.php';

use Mpdf\Mpdf;
use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;

class ExecutivePDFGenerator {
    private $mpdf;
    private $branding;
    
    public function __construct($branding = 'executive') {
        $this->branding = $branding;
        $this->initMPDF();
    }
    
    private function initMPDF() {
        $defaultConfig = (new ConfigVariables())->getDefaults();
        $fontDirs = $defaultConfig['fontDir'];
        
        $defaultFontConfig = (new FontVariables())->getDefaults();
        $fontData = $defaultFontConfig['fontdata'];
        
        $this->mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'default_font_size' => 11,
            'default_font' => 'inter',
            'margin_left' => 25,
            'margin_right' => 25,
            'margin_top' => 30,
            'margin_bottom' => 30,
            'margin_header' => 15,
            'margin_footer' => 15,
            'fontDir' => array_merge($fontDirs, [__DIR__ . '/../fonts']),
            'fontdata' => $fontData + [
                'inter' => [
                    'R' => 'Inter-Regular.ttf',
                    'B' => 'Inter-Bold.ttf',
                    'I' => 'Inter-Italic.ttf',
                    'BI' => 'Inter-BoldItalic.ttf'
                ]
            ],
            'tempDir' => sys_get_temp_dir(),
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
        ]);
        
        $this->setupBranding();
    }
    
    private function setupBranding() {
        // Add custom header/footer
        $this->mpdf->SetHTMLHeader('
            <div style="text-align: right; font-size: 10px; color: #64748b; border-bottom: 1px solid #e2e8f0; padding-bottom: 10px;">
                <strong>KAGO HC</strong> | Compliance Report | {DATE j-m-Y}
            </div>
        ');
        
        $this->mpdf->SetHTMLFooter('
            <div style="text-align: center; font-size: 9px; color: #94a3b8; border-top: 1px solid #e2e8f0; padding-top: 10px;">
                Page {PAGENO} of {nbpg} | CONFIDENTIAL | Generated for Board of Directors
            </div>
        ');
        
        // Set document properties
        $this->mpdf->SetTitle('Kago HC Compliance Report');
        $this->mpdf->SetAuthor('Kago HC Compliance System');
        $this->mpdf->SetCreator('Kago HC Executive Report Generator v2.0');
        $this->mpdf->SetSubject('Compliance Analysis and Reporting');
        $this->mpdf->SetKeywords('compliance, regulatory, board report, executive');
    }
    
    public function generateFromHTML($html, $filename = 'report.pdf') {
        // Add executive styling
        $styledHTML = $this->wrapWithExecutiveStyles($html);
        
        $this->mpdf->WriteHTML($styledHTML);
        
        // Output with executive filename
        $executiveFilename = 'Kago-HC-' . $filename . '-' . date('Y-m-d') . '.pdf';
        
        return [
            'content' => $this->mpdf->Output('', 'S'),
            'filename' => $executiveFilename
        ];
    }
    
    private function wrapWithExecutiveStyles($html) {
        $styles = '
            <style>
                body { 
                    font-family: Inter, sans-serif; 
                    line-height: 1.6;
                    color: #1e293b;
                }
                h1 { 
                    color: #1a56db;
                    font-size: 28pt;
                    margin-bottom: 10pt;
                    font-weight: 800;
                    background: linear-gradient(135deg, #1a56db, #7c3aed);
                    -webkit-background-clip: text;
                    -webkit-text-fill-color: transparent;
                }
                h2 { 
                    color: #374151;
                    font-size: 18pt;
                    border-bottom: 2px solid #e2e8f0;
                    padding-bottom: 5pt;
                    margin-top: 25pt;
                }
                .executive-box {
                    background: linear-gradient(135deg, #f8fafc, #f1f5f9);
                    border-radius: 8pt;
                    padding: 15pt;
                    margin: 15pt 0;
                    border-left: 4pt solid #1a56db;
                }
                .compliance-score {
                    font-size: 36pt;
                    font-weight: 800;
                    color: #10b981;
                    text-align: center;
                    margin: 20pt 0;
                }
                table {
                    width: 100%;
                    border-collapse: collapse;
                    margin: 15pt 0;
                }
                th {
                    background: linear-gradient(135deg, #1a56db, #3b82f6);
                    color: white;
                    padding: 8pt 10pt;
                    text-align: left;
                    font-weight: 600;
                }
                td {
                    padding: 8pt 10pt;
                    border-bottom: 1px solid #e2e8f0;
                }
                .risk-high {
                    color: #ef4444;
                    font-weight: 700;
                }
                .risk-medium {
                    color: #f59e0b;
                    font-weight: 700;
                }
                .risk-low {
                    color: #10b981;
                    font-weight: 700;
                }
                .page-break {
                    page-break-before: always;
                }
            </style>
        ';
        
        return $styles . $html;
    }
}

// Usage example for a report
function generateLaborLawPDF() {
    $generator = new ExecutivePDFGenerator();
    
    // Generate HTML content
    ob_start();
    include 'labor-law-report.php';
    $html = ob_get_clean();
    
    $result = $generator->generateFromHTML($html, 'Labor-Law-Compliance');
    
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $result['filename'] . '"');
    header('Content-Length: ' . strlen($result['content']));
    
    echo $result['content'];
    exit;
}