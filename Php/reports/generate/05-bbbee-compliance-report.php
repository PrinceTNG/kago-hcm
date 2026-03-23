<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BBBEE Compliance Report - Kago HC</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f0f2f5;
            line-height: 1.6;
            color: #1a1a1a;
        }

        .report-container {
            max-width: 1400px;
            margin: 0 auto;
            background: white;
        }

        /* Header Section */
        .report-header {
            background: linear-gradient(135deg, #006633 0%, #009245 50%, #FFB81C 100%);
            color: white;
            padding: 60px 80px;
            position: relative;
            overflow: hidden;
        }

        .report-header::before {
            content: '';
            position: absolute;
            top: -100px;
            right: -100px;
            width: 400px;
            height: 400px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
        }

        .report-header::after {
            content: '';
            position: absolute;
            bottom: -150px;
            left: -150px;
            width: 500px;
            height: 500px;
            background: rgba(0, 0, 0, 0.1);
            border-radius: 50%;
        }

        .header-content {
            position: relative;
            z-index: 1;
        }

        .company-info {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 40px;
        }

        .company-logo {
            font-size: 32px;
            font-weight: 800;
            letter-spacing: 2px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.2);
        }

        .report-meta {
            text-align: right;
            font-size: 14px;
            opacity: 0.95;
        }

        .report-title {
            font-size: 48px;
            font-weight: 800;
            margin-bottom: 15px;
            line-height: 1.2;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .report-subtitle {
            font-size: 24px;
            opacity: 0.95;
            font-weight: 300;
        }

        /* Level Badge */
        .bbbee-level-section {
            background: white;
            padding: 50px 80px;
            border-bottom: 4px solid #009245;
        }

        .level-container {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 60px;
            align-items: center;
        }

        .level-badge {
            background: linear-gradient(135deg, #006633 0%, #009245 100%);
            color: white;
            padding: 50px;
            border-radius: 20px;
            text-align: center;
            box-shadow: 0 10px 40px rgba(0, 102, 51, 0.3);
            position: relative;
            overflow: hidden;
        }

        .level-badge::before {
            content: '★';
            position: absolute;
            top: 20px;
            right: 20px;
            font-size: 80px;
            opacity: 0.1;
        }

        .level-label {
            font-size: 16px;
            text-transform: uppercase;
            letter-spacing: 3px;
            margin-bottom: 20px;
            opacity: 0.9;
        }

        .level-number {
            font-size: 120px;
            font-weight: 900;
            line-height: 1;
            margin-bottom: 10px;
        }

        .level-status {
            font-size: 18px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 2px;
        }

        .level-details {
            display: grid;
            gap: 25px;
        }

        .detail-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 10px;
            border-left: 4px solid #009245;
        }

        .detail-label {
            font-size: 14px;
            color: #666;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .detail-value {
            font-size: 20px;
            font-weight: 700;
            color: #006633;
        }

        /* Scorecard Section */
        .scorecard-section {
            padding: 60px 80px;
            background: #fafbfc;
        }

        .section-header {
            margin-bottom: 40px;
        }

        .section-title {
            font-size: 32px;
            font-weight: 700;
            color: #006633;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .section-title i {
            color: #FFB81C;
        }

        .section-subtitle {
            font-size: 16px;
            color: #666;
        }

        .scorecard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
        }

        .scorecard-item {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            border-top: 4px solid #009245;
            transition: transform 0.3s, box-shadow 0.3s;
        }

        .scorecard-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .scorecard-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 20px;
        }

        .element-name {
            font-size: 16px;
            font-weight: 700;
            color: #1a1a1a;
            line-height: 1.4;
        }

        .element-weight {
            background: #e8f5e9;
            color: #006633;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
        }

        .score-display {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 15px;
        }

        .score-value {
            font-size: 36px;
            font-weight: 800;
            color: #006633;
        }

        .score-max {
            font-size: 18px;
            color: #999;
        }

        .progress-container {
            width: 100%;
            margin-bottom: 15px;
        }

        .progress-bar {
            height: 12px;
            background: #e0e0e0;
            border-radius: 10px;
            overflow: hidden;
            position: relative;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #006633 0%, #009245 100%);
            border-radius: 10px;
            transition: width 0.8s ease;
            position: relative;
            overflow: hidden;
        }

        .progress-fill::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
            animation: shimmer 2s infinite;
        }

        @keyframes shimmer {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(100%); }
        }

        .compliance-status {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
        }

        .status-compliant {
            background: #d4edda;
            color: #155724;
        }

        .status-partial {
            background: #fff3cd;
            color: #856404;
        }

        .status-non-compliant {
            background: #f8d7da;
            color: #721c24;
        }

        /* Summary Section */
        .summary-section {
            padding: 60px 80px;
            background: white;
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 30px;
            margin-bottom: 50px;
        }

        .summary-card {
            background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%);
            padding: 35px 25px;
            border-radius: 15px;
            text-align: center;
            border: 2px solid #e9ecef;
            transition: all 0.3s;
        }

        .summary-card:hover {
            border-color: #009245;
            transform: translateY(-3px);
        }

        .summary-icon {
            font-size: 40px;
            margin-bottom: 15px;
            color: #009245;
        }

        .summary-value {
            font-size: 42px;
            font-weight: 800;
            color: #006633;
            margin-bottom: 8px;
        }

        .summary-label {
            font-size: 14px;
            color: #666;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 600;
        }

        /* Ownership Section */
        .ownership-section {
            padding: 60px 80px;
            background: #fafbfc;
        }

        .ownership-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
        }

        .ownership-card {
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.08);
        }

        .ownership-title {
            font-size: 20px;
            font-weight: 700;
            color: #006633;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .ownership-breakdown {
            display: grid;
            gap: 20px;
        }

        .ownership-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 0;
            border-bottom: 1px solid #e9ecef;
        }

        .ownership-item:last-child {
            border-bottom: none;
        }

        .ownership-category {
            font-size: 15px;
            color: #333;
            font-weight: 500;
        }

        .ownership-percentage {
            font-size: 24px;
            font-weight: 700;
            color: #009245;
        }

        /* Recommendations Section */
        .recommendations-section {
            padding: 60px 80px;
            background: white;
        }

        .recommendation-list {
            display: grid;
            gap: 20px;
        }

        .recommendation-item {
            background: #f8f9fa;
            padding: 25px 30px;
            border-radius: 12px;
            border-left: 5px solid #FFB81C;
            display: flex;
            gap: 20px;
        }

        .recommendation-icon {
            flex-shrink: 0;
            width: 50px;
            height: 50px;
            background: #FFB81C;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }

        .recommendation-content h4 {
            font-size: 18px;
            font-weight: 700;
            color: #1a1a1a;
            margin-bottom: 8px;
        }

        .recommendation-content p {
            font-size: 14px;
            color: #666;
            line-height: 1.6;
        }

        /* Footer */
        .report-footer {
            background: #1a1a1a;
            color: white;
            padding: 50px 80px;
            text-align: center;
        }

        .footer-content {
            max-width: 800px;
            margin: 0 auto;
        }

        .footer-logo {
            font-size: 28px;
            font-weight: 800;
            margin-bottom: 20px;
            letter-spacing: 2px;
        }

        .footer-text {
            font-size: 14px;
            opacity: 0.8;
            line-height: 1.8;
        }

        .footer-meta {
            margin-top: 30px;
            padding-top: 30px;
            border-top: 1px solid rgba(255,255,255,0.1);
            font-size: 13px;
            opacity: 0.7;
        }

        /* Print Styles */
        @media print {
            body {
                background: white;
            }
            .report-container {
                box-shadow: none;
            }
            .scorecard-item {
                page-break-inside: avoid;
            }
        }

        /* Responsive */
        @media (max-width: 1200px) {
            .report-header, .bbbee-level-section, .scorecard-section,
            .summary-section, .ownership-section, .recommendations-section,
            .report-footer {
                padding: 40px 40px;
            }

            .level-container {
                grid-template-columns: 1fr;
            }

            .summary-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .report-header, .bbbee-level-section, .scorecard-section,
            .summary-section, .ownership-section, .recommendations-section,
            .report-footer {
                padding: 30px 20px;
            }

            .report-title {
                font-size: 32px;
            }

            .level-number {
                font-size: 80px;
            }

            .summary-grid {
                grid-template-columns: 1fr;
            }

            .ownership-grid {
                grid-template-columns: 1fr;
            }

            .scorecard-grid {
                grid-template-columns: 1fr;
            }
        }

        .print-button {
            position: fixed;
            bottom: 30px;
            right: 30px;
            background: #006633;
            color: white;
            border: none;
            padding: 15px 30px;
            border-radius: 50px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            box-shadow: 0 4px 15px rgba(0, 102, 51, 0.4);
            transition: all 0.3s;
            z-index: 1000;
        }

        .print-button:hover {
            background: #009245;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0, 146, 69, 0.5);
        }

        @media print {
            .print-button {
                display: none;
            }
        }
    </style>
</head>
<body>
    <button class="print-button" onclick="window.print()">
        <i class="bi bi-printer"></i> Print Report
    </button>

    <div class="report-container">
        <!-- Header -->
        <div class="report-header">
            <div class="header-content">
                <div class="company-info">
                    <div class="company-logo">KAGO HC</div>
                    <div class="report-meta">
                        <div><strong>Report Date:</strong> January 20, 2026</div>
                        <div><strong>Verification Agency:</strong> SANAS Accredited</div>
                        <div><strong>Certificate No:</strong> BBBEE-2026-001234</div>
                    </div>
                </div>
                <h1 class="report-title">B-BBEE Compliance Report</h1>
                <p class="report-subtitle">Broad-Based Black Economic Empowerment Verification Certificate</p>
            </div>
        </div>

        <!-- BBBEE Level Section -->
        <div class="bbbee-level-section">
            <div class="level-container">
                <div class="level-badge">
                    <div class="level-label">B-BBEE Contributor Level</div>
                    <div class="level-number">4</div>
                    <div class="level-status">Contributor</div>
                </div>
                <div class="level-details">
                    <div class="detail-item">
                        <div>
                            <div class="detail-label">Total Score</div>
                        </div>
                        <div class="detail-value">88.45 / 100</div>
                    </div>
                    <div class="detail-item">
                        <div>
                            <div class="detail-label">Procurement Recognition</div>
                        </div>
                        <div class="detail-value">100%</div>
                    </div>
                    <div class="detail-item">
                        <div>
                            <div class="detail-label">Annual Turnover</div>
                        </div>
                        <div class="detail-value">R 450M</div>
                    </div>
                    <div class="detail-item">
                        <div>
                            <div class="detail-label">Measurement Period</div>
                        </div>
                        <div class="detail-value">12 Months</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Scorecard Section -->
        <div class="scorecard-section">
            <div class="section-header">
                <h2 class="section-title">
                    <i class="bi bi-clipboard-data"></i>
                    Generic Scorecard Breakdown
                </h2>
                <p class="section-subtitle">Performance across all five core elements of the B-BBEE Codes</p>
            </div>
            <div class="scorecard-grid">
                <!-- Ownership -->
                <div class="scorecard-item">
                    <div class="scorecard-header">
                        <div class="element-name">Ownership</div>
                        <div class="element-weight">25 Points</div>
                    </div>
                    <div class="score-display">
                        <div class="score-value">19.75</div>
                        <div class="score-max">/ 25</div>
                    </div>
                    <div class="progress-container">
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: 79%"></div>
                        </div>
                    </div>
                    <div class="compliance-status status-compliant">
                        <i class="bi bi-check-circle-fill"></i>
                        Compliant
                    </div>
                </div>

                <!-- Management Control -->
                <div class="scorecard-item">
                    <div class="scorecard-header">
                        <div class="element-name">Management Control</div>
                        <div class="element-weight">19 Points</div>
                    </div>
                    <div class="score-display">
                        <div class="score-value">14.25</div>
                        <div class="score-max">/ 19</div>
                    </div>
                    <div class="progress-container">
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: 75%"></div>
                        </div>
                    </div>
                    <div class="compliance-status status-compliant">
                        <i class="bi bi-check-circle-fill"></i>
                        Compliant
                    </div>
                </div>

                <!-- Skills Development -->
                <div class="scorecard-item">
                    <div class="scorecard-header">
                        <div class="element-name">Skills Development</div>
                        <div class="element-weight">20 Points</div>
                    </div>
                    <div class="score-display">
                        <div class="score-value">18.50</div>
                        <div class="score-max">/ 20</div>
                    </div>
                    <div class="progress-container">
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: 92.5%"></div>
                        </div>
                    </div>
                    <div class="compliance-status status-compliant">
                        <i class="bi bi-check-circle-fill"></i>
                        Compliant
                    </div>
                </div>

                <!-- Enterprise & Supplier Development -->
                <div class="scorecard-item">
                    <div class="scorecard-header">
                        <div class="element-name">Enterprise & Supplier Development</div>
                        <div class="element-weight">40 Points</div>
                    </div>
                    <div class="score-display">
                        <div class="score-value">28.50</div>
                        <div class="score-max">/ 40</div>
                    </div>
                    <div class="progress-container">
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: 71.25%"></div>
                        </div>
                    </div>
                    <div class="compliance-status status-partial">
                        <i class="bi bi-exclamation-circle-fill"></i>
                        Partial Compliance
                    </div>
                </div>

                <!-- Socio-Economic Development -->
                <div class="scorecard-item">
                    <div class="scorecard-header">
                        <div class="element-name">Socio-Economic Development</div>
                        <div class="element-weight">5 Points</div>
                    </div>
                    <div class="score-display">
                        <div class="score-value">4.45</div>
                        <div class="score-max">/ 5</div>
                    </div>
                    <div class="progress-container">
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: 89%"></div>
                        </div>
                    </div>
                    <div class="compliance-status status-compliant">
                        <i class="bi bi-check-circle-fill"></i>
                        Compliant
                    </div>
                </div>

                <!-- Priority Elements (Bonus) -->
                <div class="scorecard-item">
                    <div class="scorecard-header">
                        <div class="element-name">Priority Elements</div>
                        <div class="element-weight">+3 Bonus</div>
                    </div>
                    <div class="score-display">
                        <div class="score-value">+3.00</div>
                        <div class="score-max">/ 3</div>
                    </div>
                    <div class="progress-container">
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: 100%"></div>
                        </div>
                    </div>
                    <div class="compliance-status status-compliant">
                        <i class="bi bi-check-circle-fill"></i>
                        Achieved
                    </div>
                </div>
            </div>
        </div>

        <!-- Summary Statistics -->
        <div class="summary-section">
            <div class="section-header">
                <h2 class="section-title">
                    <i class="bi bi-graph-up-arrow"></i>
                    Key Performance Indicators
                </h2>
            </div>
            <div class="summary-grid">
                <div class="summary-card">
                    <div class="summary-icon"><i class="bi bi-people-fill"></i></div>
                    <div class="summary-value">67%</div>
                    <div class="summary-label">Black Ownership</div>
                </div>
                <div class="summary-card">
                    <div class="summary-icon"><i class="bi bi-person-badge"></i></div>
                    <div class="summary-value">54%</div>
                    <div class="summary-label">Black Management</div>
                </div>
                <div class="summary-card">
                    <div class="summary-icon"><i class="bi bi-mortarboard-fill"></i></div>
                    <div class="summary-value">4.8%</div>
                    <div class="summary-label">Skills Dev. Spend</div>
                </div>
                <div class="summary-card">
                    <div class="summary-icon"><i class="bi bi-building"></i></div>
                    <div class="summary-value">R 42M</div>
                    <div class="summary-label">B-BBEE Procurement</div>
                </div>
            </div>
        </div>

        <!-- Ownership Breakdown -->
        <div class="ownership-section">
            <div class="section-header">
                <h2 class="section-title">
                    <i class="bi bi-pie-chart-fill"></i>
                    Ownership Structure Analysis
                </h2>
            </div>
            <div class="ownership-grid">
                <div class="ownership-card">
                    <div class="ownership-title">
                        <i class="bi bi-diagram-3-fill"></i>
                        Direct Ownership
                    </div>
                    <div class="ownership-breakdown">
                        <div class="ownership-item">
                            <span class="ownership-category">Black People</span>
                            <span class="ownership-percentage">51.5%</span>
                        </div>
                        <div class="ownership-item">
                            <span class="ownership-category">Black Women</span>
                            <span class="ownership-percentage">28.3%</span>
                        </div>
                        <div class="ownership-item">
                            <span class="ownership-category">Black Designated Groups</span>
                            <span class="ownership-percentage">12.7%</span>
                        </div>
                        <div class="ownership-item">
                            <span class="ownership-category">Black New Entrants</span>
                            <span class="ownership-percentage">8.5%</span>
                        </div>
                    </div>
                </div>
                <div class="ownership-card">
                    <div class="ownership-title">
                        <i class="bi bi-person-workspace"></i>
                        Management Control
                    </div>
                    <div class="ownership-breakdown">
                        <div class="ownership-item">
                            <span class="ownership-category">Executive Management</span>
                            <span class="ownership-percentage">45.0%</span>
                        </div>
                        <div class="ownership-item">
                            <span class="ownership-category">Senior Management</span>
                            <span class="ownership-percentage">54.2%</span>
                        </div>
                        <div class="ownership-item">
                            <span class="ownership-category">Middle Management</span>
                            <span class="ownership-percentage">62.8%</span>
                        </div>
                        <div class="ownership-item">
                            <span class="ownership-category">Junior Management</span>
                            <span class="ownership-percentage">71.5%</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recommendations -->
        <div class="recommendations-section">
            <div class="section-header">
                <h2 class="section-title">
                    <i class="bi bi-lightbulb-fill"></i>
                    Strategic Recommendations
                </h2>
                <p class="section-subtitle">Areas for improvement to enhance B-BBEE status</p>
            </div>
            <div class="recommendation-list">
                <div class="recommendation-item">
                    <div class="recommendation-icon">
                        <i class="bi bi-building-add"></i>
                    </div>
                    <div class="recommendation-content">
                        <h4>Enhance Enterprise Development Spend</h4>
                        <p>Increase contributions to qualifying enterprise development initiatives by R5.2M to achieve maximum points (40/40). Focus on EME and QSE support programs to strengthen the supplier ecosystem.</p>
                    </div>
                </div>
                <div class="recommendation-item">
                    <div class="recommendation-icon">
                        <i class="bi bi-person-fill-gear"></i>
                    </div>
                    <div class="recommendation-content">
                        <h4>Executive Management Representation</h4>
                        <p>Improve black representation at executive level from 45% to 50% to achieve priority element threshold. Implement succession planning for C-suite positions.</p>
                    </div>
                </div>
                <div class="recommendation-item">
                    <div class="recommendation-icon">
                        <i class="bi bi-arrow-up-circle-fill"></i>
                    </div>
                    <div class="recommendation-content">
                        <h4>Procurement from QSEs and EMEs</h4>
                        <p>Increase preferential procurement from 51% black-owned suppliers by R8.5M to maximize supplier development points and support local businesses.</p>
                    </div>
                </div>
                <div class="recommendation-item">
                    <div class="recommendation-icon">
                        <i class="bi bi-mortarboard-fill"></i>
                    </div>
                    <div class="recommendation-content">
                        <h4>Skills Development Learnerships</h4>
                        <p>Maintain excellent performance in skills development. Continue investment in learnership programs and apprenticeships to sustain the current 92.5% compliance rate.</p>
                    </div>
                </div>
                <div class="recommendation-item">
                    <div class="recommendation-icon">
                        <i class="bi bi-hand-thumbs-up-fill"></i>
                    </div>
                    <div class="recommendation-content">
                        <h4>Youth Employment Initiative</h4>
                        <p>Expand youth employment program to capture additional bonus points. Target 15% increase in employees under 35 years through graduate recruitment and internship programs.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Additional Details Section -->
        <div class="summary-section" style="background: white;">
            <div class="section-header">
                <h2 class="section-title">
                    <i class="bi bi-award-fill"></i>
                    Compliance Achievements
                </h2>
            </div>
            <div class="scorecard-grid">
                <div class="scorecard-item" style="border-top-color: #FFB81C;">
                    <div class="scorecard-header">
                        <div class="element-name">Employment Equity</div>
                        <div class="element-weight">Achievement</div>
                    </div>
                    <div class="score-display">
                        <div class="score-value" style="color: #FFB81C;">85%</div>
                        <div class="score-max">Target</div>
                    </div>
                    <div class="progress-container">
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: 85%; background: linear-gradient(90deg, #FFB81C 0%, #FFA500 100%);"></div>
                        </div>
                    </div>
                    <div class="compliance-status status-compliant">
                        <i class="bi bi-trophy-fill"></i>
                        Exceeded Target
                    </div>
                </div>

                <div class="scorecard-item" style="border-top-color: #FFB81C;">
                    <div class="scorecard-header">
                        <div class="element-name">Women Employment</div>
                        <div class="element-weight">Achievement</div>
                    </div>
                    <div class="score-display">
                        <div class="score-value" style="color: #FFB81C;">48%</div>
                        <div class="score-max">of Workforce</div>
                    </div>
                    <div class="progress-container">
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: 96%; background: linear-gradient(90deg, #FFB81C 0%, #FFA500 100%);"></div>
                        </div>
                    </div>
                    <div class="compliance-status status-compliant">
                        <i class="bi bi-people-fill"></i>
                        Strong Performance
                    </div>
                </div>

                <div class="scorecard-item" style="border-top-color: #FFB81C;">
                    <div class="scorecard-header">
                        <div class="element-name">Disabled Employees</div>
                        <div class="element-weight">Achievement</div>
                    </div>
                    <div class="score-display">
                        <div class="score-value" style="color: #FFB81C;">3.2%</div>
                        <div class="score-max">of Workforce</div>
                    </div>
                    <div class="progress-container">
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: 64%; background: linear-gradient(90deg, #FFB81C 0%, #FFA500 100%);"></div>
                        </div>
                    </div>
                    <div class="compliance-status status-compliant">
                        <i class="bi bi-universal-access"></i>
                        Above Minimum
                    </div>
                </div>

                <div class="scorecard-item" style="border-top-color: #FFB81C;">
                    <div class="scorecard-header">
                        <div class="element-name">SED Contributions</div>
                        <div class="element-weight">Investment</div>
                    </div>
                    <div class="score-display">
                        <div class="score-value" style="color: #FFB81C;">R 3.8M</div>
                        <div class="score-max">Annual</div>
                    </div>
                    <div class="progress-container">
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: 89%; background: linear-gradient(90deg, #FFB81C 0%, #FFA500 100%);"></div>
                        </div>
                    </div>
                    <div class="compliance-status status-compliant">
                        <i class="bi bi-hand-holding-heart"></i>
                        Community Impact
                    </div>
                </div>
            </div>
        </div>

        <!-- Verification Details -->
        <div class="ownership-section">
            <div class="section-header">
                <h2 class="section-title">
                    <i class="bi bi-shield-check"></i>
                    Verification Details
                </h2>
            </div>
            <div class="ownership-grid">
                <div class="ownership-card">
                    <div class="ownership-title">
                        <i class="bi bi-file-earmark-check-fill"></i>
                        Certificate Information
                    </div>
                    <div class="ownership-breakdown">
                        <div class="ownership-item">
                            <span class="ownership-category">Issue Date</span>
                            <span class="ownership-percentage" style="font-size: 16px; font-weight: 600;">20 Jan 2026</span>
                        </div>
                        <div class="ownership-item">
                            <span class="ownership-category">Expiry Date</span>
                            <span class="ownership-percentage" style="font-size: 16px; font-weight: 600;">19 Jan 2027</span>
                        </div>
                        <div class="ownership-item">
                            <span class="ownership-category">Financial Year End</span>
                            <span class="ownership-percentage" style="font-size: 16px; font-weight: 600;">31 Dec 2025</span>
                        </div>
                        <div class="ownership-item">
                            <span class="ownership-category">Status</span>
                            <span class="ownership-percentage" style="font-size: 16px; font-weight: 600; color: #006633;">Valid</span>
                        </div>
                    </div>
                </div>
                <div class="ownership-card">
                    <div class="ownership-title">
                        <i class="bi bi-building-check"></i>
                        Verification Agency
                    </div>
                    <div class="ownership-breakdown">
                        <div class="ownership-item">
                            <span class="ownership-category">Agency Name</span>
                            <span class="ownership-percentage" style="font-size: 16px; font-weight: 600;">SANAS Accredited</span>
                        </div>
                        <div class="ownership-item">
                            <span class="ownership-category">Accreditation No.</span>
                            <span class="ownership-percentage" style="font-size: 16px; font-weight: 600;">BVA-2024-001</span>
                        </div>
                        <div class="ownership-item">
                            <span class="ownership-category">Lead Analyst</span>
                            <span class="ownership-percentage" style="font-size: 16px; font-weight: 600;">T. Mthembu</span>
                        </div>
                        <div class="ownership-item">
                            <span class="ownership-category">Contact</span>
                            <span class="ownership-percentage" style="font-size: 16px; font-weight: 600;">021 555 0123</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Year-on-Year Comparison -->
        <div class="scorecard-section">
            <div class="section-header">
                <h2 class="section-title">
                    <i class="bi bi-graph-up"></i>
                    Year-on-Year Performance Comparison
                </h2>
                <p class="section-subtitle">Tracking progress and continuous improvement</p>
            </div>
            <div class="scorecard-grid">
                <div class="scorecard-item">
                    <div class="scorecard-header">
                        <div class="element-name">2024 Performance</div>
                        <div class="element-weight" style="background: #fff3cd; color: #856404;">Level 5</div>
                    </div>
                    <div class="score-display">
                        <div class="score-value" style="color: #856404;">82.15</div>
                        <div class="score-max">/ 100</div>
                    </div>
                    <div class="progress-container">
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: 82.15%; background: linear-gradient(90deg, #d97706 0%, #f59e0b 100%);"></div>
                        </div>
                    </div>
                </div>

                <div class="scorecard-item">
                    <div class="scorecard-header">
                        <div class="element-name">2025 Performance</div>
                        <div class="element-weight" style="background: #d4edda; color: #155724;">Level 4</div>
                    </div>
                    <div class="score-display">
                        <div class="score-value">85.30</div>
                        <div class="score-max">/ 100</div>
                    </div>
                    <div class="progress-container">
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: 85.30%;"></div>
                        </div>
                    </div>
                </div>

                <div class="scorecard-item">
                    <div class="scorecard-header">
                        <div class="element-name">2026 Performance</div>
                        <div class="element-weight" style="background: #d4edda; color: #155724;">Level 4</div>
                    </div>
                    <div class="score-display">
                        <div class="score-value">88.45</div>
                        <div class="score-max">/ 100</div>
                    </div>
                    <div class="progress-container">
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: 88.45%;"></div>
                        </div>
                    </div>
                </div>

                <div class="scorecard-item" style="background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%); border-top-color: #10b981;">
                    <div class="scorecard-header">
                        <div class="element-name">Overall Improvement</div>
                        <div class="element-weight" style="background: #10b981; color: white;">+6.30</div>
                    </div>
                    <div class="score-display">
                        <div class="score-value" style="color: #10b981;">↑ 7.7%</div>
                        <div class="score-max">Growth</div>
                    </div>
                    <div class="compliance-status status-compliant">
                        <i class="bi bi-arrow-up-circle-fill"></i>
                        Positive Trajectory
                    </div>
                </div>
            </div>
        </div>

        <!-- Declaration -->
        <div class="summary-section" style="background: #fafbfc;">
            <div class="section-header">
                <h2 class="section-title">
                    <i class="bi bi-pen-fill"></i>
                    Declaration & Certification
                </h2>
            </div>
            <div class="ownership-card" style="background: white; border: 2px solid #009245;">
                <p style="font-size: 15px; line-height: 1.8; color: #333; margin-bottom: 25px;">
                    This B-BBEE Verification Certificate has been issued in accordance with the Department of Trade, Industry and Competition's (dtic) Codes of Good Practice on Broad-Based Black Economic Empowerment as gazetted on 11 October 2013 and amended on 16 October 2015.
                </p>
                <p style="font-size: 15px; line-height: 1.8; color: #333; margin-bottom: 25px;">
                    The information contained in this certificate has been independently verified and is accurate to the best of our knowledge. This certificate is valid for a period of 12 months from the date of issue, subject to any material changes in the measured entity's status.
                </p>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 40px; margin-top: 40px; padding-top: 30px; border-top: 1px solid #e9ecef;">
                    <div>
                        <div style="border-bottom: 2px solid #006633; padding-bottom: 10px; margin-bottom: 10px; width: 250px;">
                            <img src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='150' height='40'%3E%3Ctext x='0' y='30' font-family='cursive' font-size='24' fill='%23006633'%3ET. Mthembu%3C/text%3E%3C/svg%3E" alt="Signature">
                        </div>
                        <p style="font-weight: 700; color: #006633; margin-bottom: 5px;">Alvin Matewa</p>
                        <p style="font-size: 13px; color: #666;">Lead Verification Analyst</p>
                        <p style="font-size: 13px; color: #666;">SANAS Accredited BVA</p>
                    </div>
                    <div>
                        <div style="border-bottom: 2px solid #006633; padding-bottom: 10px; margin-bottom: 10px; width: 250px;">
                            <img src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='150' height='40'%3E%3Ctext x='0' y='30' font-family='cursive' font-size='24' fill='%23006633'%3ES. Naidoo%3C/text%3E%3C/svg%3E" alt="Signature">
                        </div>
                        <p style="font-weight: 700; color: #006633; margin-bottom: 5px;">Gaone Matewa</p>
                        <p style="font-size: 13px; color: #666;">Chief Executive Officer</p>
                        <p style="font-size: 13px; color: #666;">Kago HC Management</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="report-footer">
            <div class="footer-content">
                <div class="footer-logo">KAGO HC</div>
                <p class="footer-text">
                    Committed to transformation and economic empowerment. This B-BBEE Compliance Report demonstrates our dedication to building an inclusive economy and creating sustainable value for all stakeholders.
                </p>
                <div class="footer-meta">
                    <p>Report Generated: January 20, 2026 | Verification Period: January 2025 - December 2025</p>
                    <p style="margin-top: 10px;">For verification inquiries, contact: compliance@kagohc.co.za | +27 21 555 0100</p>
                    <p style="margin-top: 15px; font-size: 12px;">© 2026 Kago HC Management System. All rights reserved. | This document is confidential and proprietary.</p>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Animate progress bars on load
        window.addEventListener('load', function() {
            const progressBars = document.querySelectorAll('.progress-fill');
            progressBars.forEach((bar, index) => {
                setTimeout(() => {
                    const width = bar.style.width;
                    bar.style.width = '0';
                    setTimeout(() => {
                        bar.style.width = width;
                    }, 100);
                }, index * 100);
            });
        });

        // Add print styling
        window.addEventListener('beforeprint', function() {
            document.querySelectorAll('.progress-fill').forEach(bar => {
                bar.style.transition = 'none';
            });
        });

        window.addEventListener('afterprint', function() {
            document.querySelectorAll('.progress-fill').forEach(bar => {
                bar.style.transition = 'width 0.8s ease';
            });
        });
    </script>
</body>
</html></p>