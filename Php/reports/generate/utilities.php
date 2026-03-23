<?php
// reports/generate/utilities.php
require_once '../config/database.php';
require_once '../config/settings.php';

class ReportUtilities {
    
    // Generate PDF from HTML
    public static function generatePDF($html, $filename, $options = []) {
        require_once '../../vendor/autoload.php';
        
        $defaultOptions = [
            'format' => 'A4',
            'margin_top' => PDF_MARGIN_TOP,
            'margin_bottom' => PDF_MARGIN_BOTTOM,
            'margin_left' => PDF_MARGIN_LEFT,
            'margin_right' => PDF_MARGIN_RIGHT,
            'watermark' => REPORT_WATERMARK
        ];
        
        $options = array_merge($defaultOptions, $options);
        
        try {
            $mpdf = new \Mpdf\Mpdf([
                'mode' => 'utf-8',
                'format' => $options['format'],
                'default_font_size' => 11,
                'default_font' => 'dejavusans',
                'margin_left' => $options['margin_left'],
                'margin_right' => $options['margin_right'],
                'margin_top' => $options['margin_top'],
                'margin_bottom' => $options['margin_bottom'],
                'margin_header' => 10,
                'margin_footer' => 10,
                'tempDir' => sys_get_temp_dir()
            ]);
            
            // Add watermark if exists
            if (file_exists($options['watermark'])) {
                $mpdf->SetWatermarkImage($options['watermark'], 0.1);
                $mpdf->showWatermarkImage = true;
            }
            
            // Set document properties
            $mpdf->SetTitle($filename);
            $mpdf->SetAuthor(REPORT_COMPANY_NAME);
            $mpdf->SetCreator('Kago HC Report Generator');
            $mpdf->SetKeywords('compliance, report, regulatory');
            
            // Write HTML content
            $mpdf->WriteHTML($html);
            
            // Output PDF
            return $mpdf->Output($filename . '.pdf', 'D');
            
        } catch (Exception $e) {
            die('PDF Generation Error: ' . $e->getMessage());
        }
    }
    
    // Calculate compliance score
    public static function calculateComplianceScore($data) {
        if (empty($data)) return 0;
        
        $totalWeight = 0;
        $weightedScore = 0;
        
        foreach ($data as $item) {
            $weight = $item['weight'] ?? 1;
            $score = $item['score'] ?? 0;
            
            $totalWeight += $weight;
            $weightedScore += ($score * $weight);
        }
        
        return $totalWeight > 0 ? round($weightedScore / $totalWeight, 1) : 0;
    }
    
    // Determine risk level based on score
    public static function determineRiskLevel($score) {
        if ($score >= 90) return 'low';
        if ($score >= 70) return 'medium';
        if ($score >= 50) return 'high';
        return 'critical';
    }
    
    // Format currency
    public static function formatCurrency($amount) {
        return 'R ' . number_format($amount, 2, '.', ',');
    }
    
    // Get report data from database (returns [] if compliance_data table does not exist)
    public static function getReportData($reportType, $timeframe = 'monthly') {
        try {
            $db = ReportDatabase::getInstance()->getConnection();
            $sql = "SELECT * FROM compliance_data 
                    WHERE report_type = ? 
                    AND timeframe = ?
                    ORDER BY date DESC 
                    LIMIT 12";
            $stmt = $db->prepare($sql);
            $stmt->execute([$reportType, $timeframe]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            return [];
        }
    }
    
    // Generate unique report ID
    public static function generateReportId($type = 'CR') {
        return $type . '-' . date('Ymd') . '-' . strtoupper(substr(md5(uniqid()), 0, 6));
    }
    
    // Send report via email
    public static function emailReport($to, $subject, $reportPath, $message = '') {
        $boundary = md5(time());
        $headers = "From: compliance@kagohc.co.za\r\n";
        $headers .= "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: multipart/mixed; boundary=\"$boundary\"\r\n";
        
        $body = "--$boundary\r\n";
        $body .= "Content-Type: text/html; charset=UTF-8\r\n";
        $body .= "Content-Transfer-Encoding: 7bit\r\n\r\n";
        $body .= "<html><body>";
        $body .= "<h3>Compliance Report Attached</h3>";
        $body .= "<p>$message</p>";
        $body .= "<p>Report generated on " . date('F j, Y') . "</p>";
        $body .= "</body></html>\r\n";
        
        $body .= "--$boundary\r\n";
        $body .= "Content-Type: application/pdf; name=\"" . basename($reportPath) . "\"\r\n";
        $body .= "Content-Transfer-Encoding: base64\r\n";
        $body .= "Content-Disposition: attachment\r\n\r\n";
        $body .= chunk_split(base64_encode(file_get_contents($reportPath))) . "\r\n";
        $body .= "--$boundary--";
        
        return mail($to, $subject, $body, $headers);
    }
}
?>