<?php
// Report generation settings
define('REPORT_COMPANY_NAME', 'Kago HC');
define('REPORT_COMPANY_LOGO', '../reports/assets/logo.svg');
define('REPORT_WATERMARK', '../reports/assets/watermark.png');
define('REPORT_FOOTER_TEXT', 'Confidential - For Board of Directors Only');
define('REPORT_VERSION', '2.0.1');

// PDF settings
define('PDF_MARGIN_TOP', 30);
define('PDF_MARGIN_BOTTOM', 30);
define('PDF_MARGIN_LEFT', 25);
define('PDF_MARGIN_RIGHT', 25);

// Report types
$REPORT_TYPES = [
    'labor-law' => [
        'name' => 'Labor Law Compliance',
        'template' => '01-labor-law-report.php',
        'color' => '#1a56db'
    ],
    'tax' => [
        'name' => 'Tax Compliance',
        'template' => '02-tax-compliance-report.php',
        'color' => '#059669'
    ],
    'popia' => [
        'name' => 'POPIA Compliance',
        'template' => '03-popia-compliance-report.php',
        'color' => '#7c3aed'
    ],
    'safety' => [
        'name' => 'Workplace Safety',
        'template' => '04-workplace-safety-report.php',
        'color' => '#f59e0b'
    ],
    'bbbee' => [
        'name' => 'BBBEE Compliance',
        'template' => '05-bbbee-compliance-report.php',
        'color' => '#dc2626'
    ],
    'skills' => [
        'name' => 'Skills Development',
        'template' => '06-skills-development-report.php',
        'color' => '#0891b2'
    ]
];

// Risk level colors
$RISK_COLORS = [
    'low' => '#10b981',
    'medium' => '#f59e0b',
    'high' => '#ef4444',
    'critical' => '#7c2d12'
];

// Status icons
$STATUS_ICONS = [
    'compliant' => 'bi-check-circle-fill',
    'non-compliant' => 'bi-x-circle-fill',
    'pending' => 'bi-clock-fill',
    'review' => 'bi-exclamation-circle-fill'
];
?>