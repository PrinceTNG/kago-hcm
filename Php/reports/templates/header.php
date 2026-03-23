<?php
// reports/templates/00-header.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Try to load settings with fallback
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

// Define defaults if settings not loaded
if (!$settings_loaded) {
    define('REPORT_COMPANY_NAME', 'Kago HC');
    define('REPORT_VERSION', '2.0.1');
}

// Set default values
$report_title = $report_title ?? "Compliance Report";
$report_subtitle = $report_subtitle ?? "Executive Summary and Analysis";
$report_id = $report_id ?? "CR-" . date('Ymd-His');
$generated_date = date('F j, Y');
$period = date('F Y');
$department = $department ?? 'All Departments';
$risk_level = $risk_level ?? 'low';
$compliance_score = $compliance_score ?? 85;
$prepared_for = $prepared_for ?? 'Board of Directors, Kago HC';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($report_title); ?> | <?php echo REPORT_COMPANY_NAME; ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        <?php 
        // Include all stylesheets - try multiple path approaches
        $possible_paths = [
            __DIR__ . '/../../../Css/reports/',
            $_SERVER['DOCUMENT_ROOT'] . '/build/Css/reports/',
            dirname(__DIR__, 3) . '/Css/reports/'
        ];
        
        $css_base = '';
        foreach ($possible_paths as $path) {
            if (file_exists($path . 'report-core.css')) {
                $css_base = $path;
                break;
            }
        }
        
        // If CSS files found, include them
        if ($css_base && file_exists($css_base . 'report-core.css')) {
            echo file_get_contents($css_base . 'report-core.css');
            echo file_get_contents($css_base . 'charts.css');
            echo file_get_contents($css_base . 'tables.css');
            echo file_get_contents($css_base . 'components.css');
            echo file_get_contents($css_base . 'print.css');
        } else {
            // Fallback: minimal inline CSS
            echo '
            body { font-family: Arial, sans-serif; margin: 0; padding: 20px; }
            .report-container { max-width: 1200px; margin: 0 auto; }
            h1, h2, h3 { color: #1e293b; }
            table { width: 100%; border-collapse: collapse; margin: 20px 0; }
            th, td { padding: 12px; text-align: left; border: 1px solid #e2e8f0; }
            th { background: #f8fafc; font-weight: 600; }
            .badge { display: inline-block; padding: 4px 12px; border-radius: 12px; font-size: 12px; }
            .badge-success { background: #d1fae5; color: #065f46; }
            .badge-warning { background: #fef3c7; color: #92400e; }
            .badge-danger { background: #fee2e2; color: #991b1b; }
            ';
        }
        ?>
    </style>
</head>
<body class="report-body">
    <div class="report-container">
        <!-- Executive Header -->
        <div class="executive-header">
            <div class="company-branding">
                <div>
                    <!-- Company Logo -->
                    <svg width="200" height="70" viewBox="0 0 200 70" class="company-logo">
                        <defs>
                            <linearGradient id="logoGradient" x1="0%" y1="0%" x2="100%" y2="100%">
                                <stop offset="0%" stop-color="#1a56db" />
                                <stop offset="100%" stop-color="#7c3aed" />
                            </linearGradient>
                            <filter id="shadow" x="-20%" y="-20%" width="140%" height="140%">
                                <feDropShadow dx="0" dy="2" stdDeviation="3" flood-color="rgba(0,0,0,0.1)" />
                            </filter>
                        </defs>
                        <rect width="200" height="70" rx="15" fill="url(#logoGradient)" filter="url(#shadow)" />
                        <text x="100" y="42" text-anchor="middle" fill="white" font-family="Inter" font-size="28" font-weight="800">
                            KAGO HC
                        </text>
                        <text x="100" y="55" text-anchor="middle" fill="rgba(255,255,255,0.8)" font-family="Inter" font-size="12" font-weight="500">
                            HUMAN CAPITAL MANAGEMENT
                        </text>
                    </svg>
                </div>
                
                <div style="text-align: right;">
                    <div class="confidential-stamp">CONFIDENTIAL</div>
                    <div style="margin-top: 10px; font-size: 12px; color: #64748b;">
                        Report ID: <strong><?php echo $report_id; ?></strong><br>
                        Version: <?php echo REPORT_VERSION; ?>
                    </div>
                </div>
            </div>

            <h1 class="report-title"><?php echo htmlspecialchars($report_title); ?></h1>
            <div class="report-subtitle"><?php echo htmlspecialchars($report_subtitle); ?></div>

            <!-- Report Metadata -->
            <div class="report-meta">
                <div class="meta-card">
                    <div class="meta-label">Generated On</div>
                    <div class="meta-value"><?php echo $generated_date; ?></div>
                </div>
                
                <div class="meta-card">
                    <div class="meta-label">Reporting Period</div>
                    <div class="meta-value"><?php echo $period; ?></div>
                </div>
                
                <div class="meta-card">
                    <div class="meta-label">Department</div>
                    <div class="meta-value"><?php echo htmlspecialchars($department); ?></div>
                </div>
                
                <div class="meta-card">
                    <div class="meta-label">Risk Level</div>
                    <div class="meta-value">
                        <span class="risk-badge risk-<?php echo $risk_level; ?>">
                            <i class="bi bi-shield"></i>
                            <?php echo ucfirst($risk_level); ?>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Compliance Score Display -->
            <div class="score-display">
                <div class="score-circle-large">
                    <svg viewBox="0 0 36 36" class="circular-chart">
                        <path class="circle-bg"
                            d="M18 2.0845
                                a 15.9155 15.9155 0 0 1 0 31.831
                                a 15.9155 15.9155 0 0 1 0 -31.831"
                        />
                        <path class="circle-progress"
                            d="M18 2.0845
                                a 15.9155 15.9155 0 0 1 0 31.831
                                a 15.9155 15.9155 0 0 1 0 -31.831"
                            stroke-dasharray="<?php echo $compliance_score; ?>, 100"
                            style="stroke: <?php 
                                echo $compliance_score >= 90 ? 'var(--success)' : 
                                    ($compliance_score >= 70 ? 'var(--warning)' : 'var(--danger)'); 
                            ?>;"
                        />
                    </svg>
                    <div class="score-value-large"><?php echo $compliance_score; ?>%</div>
                </div>
                
                <div>
                    <h2 style="margin: 0 0 15px 0; color: var(--primary-dark); font-size: 24px;">
                        Executive Compliance Score
                    </h2>
                    <p style="color: #64748b; margin-bottom: 15px; line-height: 1.6;">
                        This score represents the organization's overall compliance with regulatory requirements. 
                        <?php if ($compliance_score >= 90): ?>
                        <strong>Excellent performance</strong> - exceeding industry standards.
                        <?php elseif ($compliance_score >= 70): ?>
                        <strong>Good performance</strong> - meeting all essential requirements.
                        <?php else: ?>
                        <strong>Attention required</strong> - immediate action needed.
                        <?php endif; ?>
                    </p>
                    <div style="display: flex; gap: 10px; margin-top: 20px;">
                        <span class="badge <?php 
                            echo $compliance_score >= 90 ? 'badge-success' : 
                                ($compliance_score >= 70 ? 'badge-warning' : 'badge-danger'); 
                        ?>">
                            <i class="bi <?php 
                                echo $compliance_score >= 90 ? 'bi-trophy' : 
                                    ($compliance_score >= 70 ? 'bi-check-circle' : 'bi-exclamation-triangle'); 
                            ?>"></i>
                            <?php echo $compliance_score >= 90 ? 'Industry Leader' : 
                                ($compliance_score >= 70 ? 'Meeting Standards' : 'Needs Improvement'); ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>
        <!-- End Executive Header -->