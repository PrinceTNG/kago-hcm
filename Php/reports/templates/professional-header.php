
<?php
// Professional Report Header Template
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Load settings with fallback
$settings_paths = [
    __DIR__ . '/../config/settings.php',
    dirname(__DIR__) . '/config/settings.php'
];
$settings_loaded = false;
foreach ($settings_paths as $path) {
    if (file_exists($path)) {
        require_once $path;
        $settings_loaded = true;
        break;
    }
}
if (!$settings_loaded) {
    define('REPORT_COMPANY_NAME', 'Kago HC');
    define('REPORT_VERSION', '2.0.1');
    define('REPORT_COMPANY_ADDRESS', 'Professional Compliance Solutions');
    define('REPORT_COMPANY_WEBSITE', 'www.kagohc.co.za');
}

// Report metadata (should be set before including this template)
$title = $title ?? 'Compliance Report';
$subtitle = $subtitle ?? 'Regulatory Analysis & Assessment';
$report_id = $report_id ?? 'CR-' . date('Ymd-His');
$period = $period ?? date('F Y');
$prepared_for = $prepared_for ?? 'Board of Directors';
$department = $department ?? 'All Departments';
$compliance_score = $compliance_score ?? 0;
$risk_level = $risk_level ?? 'medium';

// Risk level display
$risk_color = [
    'low' => '#059669',
    'medium' => '#d97706',
    'high' => '#dc2626',
    'critical' => '#7c2d12'
];
$risk_label = [
    'low' => 'Low Risk',
    'medium' => 'Medium Risk',
    'high' => 'High Risk',
    'critical' => 'Critical Risk'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($title); ?> - <?php echo REPORT_COMPANY_NAME; ?></title>
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <style>
        <?php
        // Load professional CSS
        $css_paths = [
            __DIR__ . '/../../../Css/reports/professional-report.css',
            $_SERVER['DOCUMENT_ROOT'] . '/build/Css/reports/professional-report.css',
            dirname(__DIR__, 3) . '/Css/reports/professional-report.css'
        ];

        foreach ($css_paths as $path) {
            if (file_exists($path)) {
                echo file_get_contents($path);
                break;
            }
        }
        ?>
        
        /* Additional inline styles for icons */
        .bi { font-family: 'bootstrap-icons' !important; }
    </style>
</head>
<body class="report-body">
    <div class="report-container">
        
        <!-- COVER PAGE -->
        <div class="report-cover">
            <div class="cover-content">
                <div class="cover-logo">
                    <?php echo REPORT_COMPANY_NAME; ?>
                </div>
                
                <div class="cover-title">
                    <?php echo htmlspecialchars($title); ?>
                </div>
                
                <div class="cover-subtitle">
                    <?php echo htmlspecialchars($subtitle); ?>
                </div>
                
                <div class="cover-meta">
                    <div class="cover-meta-item">
                        <span class="cover-meta-label">Report ID</span>
                        <span class="cover-meta-value"><?php echo htmlspecialchars($report_id); ?></span>
                    </div>
                    
                    <div class="cover-meta-item">
                        <span class="cover-meta-label">Period</span>
                        <span class="cover-meta-value"><?php echo htmlspecialchars($period); ?></span>
                    </div>
                    
                    <div class="cover-meta-item">
                        <span class="cover-meta-label">Prepared For</span>
                        <span class="cover-meta-value"><?php echo htmlspecialchars($prepared_for); ?></span>
                    </div>
                    
                    <div class="cover-meta-item">
                        <span class="cover-meta-label">Department</span>
                        <span class="cover-meta-value"><?php echo htmlspecialchars($department); ?></span>
                    </div>
                    
                    <div class="cover-meta-item">
                        <span class="cover-meta-label">Compliance Score</span>
                        <span class="cover-meta-value"><?php echo $compliance_score; ?>%</span>
                    </div>
                    
                    <div class="cover-meta-item">
                        <span class="cover-meta-label">Risk Level</span>
                        <span class="cover-meta-value" style="color: <?php echo $risk_color[$risk_level] ?? '#64748b'; ?>;">
                            <?php echo $risk_label[$risk_level] ?? 'Medium Risk'; ?>
                        </span>
                    </div>
                </div>
            </div>
            
            <div class="cover-footer">
                <div class="cover-confidential">
                    <i class="bi bi-shield-lock"></i> Confidential
                </div>
                <div class="cover-date">
                    Generated: <?php echo date('F j, Y'); ?>
                </div>
            </div>
        </div>
        
        <!-- MAIN CONTENT STARTS HERE -->
        <div class="report-header">
            <div class="report-branding">
                <div class="report-logo">
                    <?php echo REPORT_COMPANY_NAME; ?>
                </div>
                <div class="report-company">
                    <?php echo REPORT_COMPANY_ADDRESS ?? 'Professional Compliance Solutions'; ?>
                </div>
            </div>
            
            <div class="report-meta">
                <div class="report-meta-row">
                    <span class="report-meta-label">Report ID:</span>
                    <span><?php echo htmlspecialchars($report_id); ?></span>
                </div>
                <div class="report-meta-row">
                    <span class="report-meta-label">Date:</span>
                    <span><?php echo date('F j, Y'); ?></span>
                </div>
                <div class="report-meta-row">
                    <span class="report-meta-label">Version:</span>
                    <span><?php echo REPORT_VERSION; ?></span>
                </div>
            </div>
        </div>
        
        <div class="report-title-main">
            <?php echo htmlspecialchars($title); ?>
        </div>
        
        <div class="report-subtitle-main">
            <?php echo htmlspecialchars($subtitle); ?>
        </div>
