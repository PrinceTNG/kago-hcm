<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Workplace Safety Report | Q1 2024</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700;900&family=Montserrat:wght@600;700;800&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --safety-red: #d32f2f;
            --safety-orange: #f57c00;
            --safety-yellow: #fbc02d;
            --safety-green: #388e3c;
            --alert-critical: #b71c1c;
            --alert-warning: #ff6f00;
            --alert-info: #0277bd;
            --charcoal: #212121;
            --steel-gray: #424242;
            --light-gray: #f5f5f5;
            --border-gray: #e0e0e0;
            --white: #ffffff;
        }

        body {
            font-family: 'Roboto', sans-serif;
            background: #fafafa;
            color: var(--charcoal);
            line-height: 1.6;
        }

        .safety-report {
            max-width: 1400px;
            margin: 0 auto;
            background: white;
        }

        /* CRITICAL ALERT COVER */
        .alert-cover {
            background: linear-gradient(135deg, #b71c1c 0%, #d32f2f 50%, #f44336 100%);
            color: white;
            padding: 0;
            position: relative;
            overflow: hidden;
        }

        .alert-cover::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -20%;
            width: 800px;
            height: 800px;
            background: repeating-linear-gradient(
                45deg,
                transparent,
                transparent 20px,
                rgba(255,255,255,0.03) 20px,
                rgba(255,255,255,0.03) 40px
            );
            animation: slide 20s linear infinite;
        }

        @keyframes slide {
            0% { transform: translate(0, 0); }
            100% { transform: translate(50px, 50px); }
        }

        .alert-header {
            padding: 40px 60px 30px;
            border-bottom: 1px solid rgba(255,255,255,0.2);
            position: relative;
            z-index: 2;
        }

        .alert-badge-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .company-name {
            font-family: 'Montserrat', sans-serif;
            font-size: 28px;
            font-weight: 800;
            letter-spacing: 1px;
        }

        .priority-badge {
            background: rgba(255,255,255,0.25);
            backdrop-filter: blur(10px);
            padding: 10px 25px;
            border-radius: 25px;
            border: 2px solid rgba(255,255,255,0.4);
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 2px;
            text-transform: uppercase;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .pulse-dot {
            width: 10px;
            height: 10px;
            background: white;
            border-radius: 50%;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.5; transform: scale(1.2); }
        }

        .alert-content {
            padding: 60px 60px 50px;
            position: relative;
            z-index: 2;
        }

        .alert-label {
            font-size: 14px;
            font-weight: 700;
            letter-spacing: 3px;
            text-transform: uppercase;
            margin-bottom: 15px;
            opacity: 0.9;
        }

        .alert-title {
            font-family: 'Montserrat', sans-serif;
            font-size: 64px;
            font-weight: 900;
            line-height: 1.1;
            margin-bottom: 25px;
            letter-spacing: -1px;
        }

        .alert-subtitle {
            font-size: 24px;
            font-weight: 300;
            opacity: 0.95;
            margin-bottom: 50px;
        }

        .critical-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 30px;
            margin-top: 50px;
        }

        .stat-box {
            background: rgba(0,0,0,0.2);
            backdrop-filter: blur(10px);
            padding: 30px;
            border-radius: 12px;
            border-left: 4px solid white;
        }

        .stat-number {
            font-size: 48px;
            font-weight: 900;
            line-height: 1;
            margin-bottom: 10px;
        }

        .stat-label {
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 1px;
            opacity: 0.9;
        }

        .alert-footer {
            background: rgba(0,0,0,0.25);
            padding: 30px 60px;
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 30px;
            position: relative;
            z-index: 2;
        }

        .footer-meta {
            border-left: 2px solid rgba(255,255,255,0.3);
            padding-left: 20px;
        }

        .footer-meta:first-child {
            border-left: none;
            padding-left: 0;
        }

        .footer-label {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            opacity: 0.7;
            margin-bottom: 8px;
        }

        .footer-value {
            font-size: 16px;
            font-weight: 700;
        }

        /* MAIN CONTENT */
        .main-content {
            padding: 70px 60px;
        }

        .section {
            margin-bottom: 70px;
        }

        .section-header {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 40px;
            padding-bottom: 20px;
            border-bottom: 3px solid var(--safety-red);
        }

        .section-icon {
            width: 50px;
            height: 50px;
            background: var(--safety-red);
            color: white;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }

        .section-title-group h2 {
            font-family: 'Montserrat', sans-serif;
            font-size: 36px;
            font-weight: 800;
            color: var(--charcoal);
            margin-bottom: 8px;
        }

        .section-title-group p {
            font-size: 16px;
            color: var(--steel-gray);
        }

        /* EXECUTIVE SUMMARY */
        .exec-alert {
            background: linear-gradient(135deg, #fff3e0 0%, #ffe0b2 100%);
            border: 2px solid var(--safety-orange);
            border-radius: 12px;
            padding: 40px;
            margin-bottom: 40px;
            position: relative;
            overflow: hidden;
        }

        .exec-alert::before {
            content: '⚠';
            position: absolute;
            right: 30px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 120px;
            opacity: 0.08;
        }

        .exec-summary-text {
            font-size: 20px;
            line-height: 1.8;
            color: var(--charcoal);
            font-weight: 500;
            margin-bottom: 35px;
            position: relative;
            z-index: 1;
        }

        .highlights-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            position: relative;
            z-index: 1;
        }

        .highlight-box {
            background: white;
            padding: 25px;
            border-radius: 10px;
            border-left: 5px solid var(--safety-red);
            display: flex;
            align-items: center;
            gap: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .highlight-box.warning {
            border-left-color: var(--safety-orange);
        }

        .highlight-icon-circle {
            width: 50px;
            height: 50px;
            background: var(--safety-red);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            flex-shrink: 0;
        }

        .highlight-box.warning .highlight-icon-circle {
            background: var(--safety-orange);
        }

        .highlight-text-content {
            font-size: 16px;
            font-weight: 600;
            color: var(--charcoal);
        }

        /* PERFORMANCE DASHBOARD */
        .metrics-dashboard {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 25px;
            margin: 40px 0;
        }

        .metric-card {
            background: white;
            border: 2px solid var(--border-gray);
            border-radius: 12px;
            padding: 30px 25px;
            text-align: center;
            position: relative;
            overflow: hidden;
            transition: all 0.3s ease;
        }

        .metric-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.12);
        }

        .metric-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--safety-green);
        }

        .metric-card.critical::before {
            background: var(--safety-red);
        }

        .metric-card.warning::before {
            background: var(--safety-orange);
        }

        .metric-title {
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            color: var(--steel-gray);
            margin-bottom: 15px;
            font-weight: 700;
        }

        .metric-value-large {
            font-size: 52px;
            font-weight: 900;
            color: var(--safety-green);
            line-height: 1;
            margin-bottom: 15px;
        }

        .metric-card.critical .metric-value-large {
            color: var(--safety-red);
        }

        .metric-card.warning .metric-value-large {
            color: var(--safety-orange);
        }

        .metric-details {
            font-size: 13px;
            color: var(--steel-gray);
            margin-bottom: 5px;
        }

        .metric-trend {
            font-size: 14px;
            font-weight: 700;
        }

        .trend-negative {
            color: var(--safety-red);
        }

        .trend-positive {
            color: var(--safety-green);
        }

        /* VIOLATIONS TABLE */
        .violations-container {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            margin: 40px 0;
        }

        .violations-table {
            width: 100%;
            border-collapse: collapse;
        }

        .violations-table thead {
            background: linear-gradient(135deg, var(--charcoal) 0%, var(--steel-gray) 100%);
        }

        .violations-table th {
            padding: 20px 16px;
            text-align: left;
            color: white;
            font-weight: 700;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .violations-table td {
            padding: 24px 16px;
            border-bottom: 1px solid var(--border-gray);
        }

        .violations-table tbody tr:hover {
            background: var(--light-gray);
        }

        .severity-badge {
            display: inline-block;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .severity-critical {
            background: rgba(183, 28, 28, 0.15);
            color: var(--alert-critical);
        }

        .severity-major {
            background: rgba(255, 111, 0, 0.15);
            color: var(--alert-warning);
        }

        .severity-minor {
            background: rgba(2, 119, 189, 0.15);
            color: var(--alert-info);
        }

        .violation-desc {
            font-weight: 600;
            color: var(--charcoal);
            font-size: 15px;
        }

        .location-text {
            color: var(--steel-gray);
            font-size: 14px;
        }

        .status-badge {
            display: inline-block;
            padding: 6px 14px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: 700;
        }

        .status-open {
            background: rgba(211, 47, 47, 0.15);
            color: var(--safety-red);
        }

        .status-progress {
            background: rgba(245, 124, 0, 0.15);
            color: var(--safety-orange);
        }

        .status-resolved {
            background: rgba(56, 142, 60, 0.15);
            color: var(--safety-green);
        }

        .due-date-text {
            font-weight: 600;
        }

        .overdue {
            color: var(--safety-red);
        }

        .urgent {
            color: var(--safety-orange);
        }

        .on-track {
            color: var(--safety-green);
        }

        /* COMPLIANCE AREAS */
        .compliance-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 25px;
            margin: 40px 0;
        }

        .compliance-card {
            background: white;
            border: 2px solid var(--border-gray);
            border-radius: 12px;
            padding: 30px;
            transition: all 0.3s ease;
        }

        .compliance-card:hover {
            border-color: var(--safety-red);
            box-shadow: 0 8px 20px rgba(0,0,0,0.12);
        }

        .compliance-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 20px;
        }

        .compliance-name {
            font-size: 18px;
            font-weight: 700;
            color: var(--charcoal);
        }

        .compliance-score-display {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 20px;
        }

        .score-circle-large {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: conic-gradient(var(--safety-green) 0deg, var(--safety-green) calc(3.6deg * var(--score)), var(--light-gray) calc(3.6deg * var(--score)));
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }

        .score-circle-large::before {
            content: attr(data-score) '%';
            position: absolute;
            width: 65px;
            height: 65px;
            background: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            font-weight: 900;
            color: var(--charcoal);
        }

        .progress-bar-container {
            flex: 1;
        }

        .progress-bar {
            width: 100%;
            height: 12px;
            background: var(--light-gray);
            border-radius: 10px;
            overflow: hidden;
            margin-bottom: 10px;
        }

        .progress-fill {
            height: 100%;
            background: var(--safety-green);
            border-radius: 10px;
            transition: width 1s ease;
        }

        .progress-fill.low {
            background: var(--safety-red);
        }

        .progress-fill.medium {
            background: var(--safety-orange);
        }

        .compliance-details {
            font-size: 14px;
            color: var(--steel-gray);
            margin-bottom: 15px;
            line-height: 1.6;
        }

        .compliance-audit {
            font-size: 12px;
            color: var(--steel-gray);
            font-style: italic;
        }

        /* INCIDENT TREND CHART */
        .chart-section {
            background: white;
            border-radius: 12px;
            padding: 40px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            margin: 40px 0;
        }

        .chart-title {
            font-family: 'Montserrat', sans-serif;
            font-size: 24px;
            font-weight: 700;
            color: var(--charcoal);
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .chart-bars {
            display: flex;
            align-items: flex-end;
            justify-content: center;
            height: 280px;
            gap: 50px;
            padding: 30px;
            border-bottom: 3px solid var(--charcoal);
            margin-bottom: 20px;
        }

        .chart-bar-wrapper {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            max-width: 100px;
        }

        .chart-bar {
            width: 100%;
            background: linear-gradient(180deg, var(--safety-red) 0%, #b71c1c 100%);
            border-radius: 8px 8px 0 0;
            position: relative;
            transition: all 0.3s ease;
        }

        .chart-bar:hover {
            opacity: 0.8;
            transform: scaleX(1.05);
        }

        .bar-value {
            position: absolute;
            top: -35px;
            left: 50%;
            transform: translateX(-50%);
            font-size: 22px;
            font-weight: 900;
            color: var(--safety-red);
        }

        .bar-label {
            margin-top: 15px;
            font-size: 14px;
            font-weight: 600;
            color: var(--steel-gray);
            text-align: center;
        }

        .chart-alert {
            background: rgba(211, 47, 47, 0.08);
            padding: 20px;
            border-radius: 8px;
            border-left: 4px solid var(--safety-red);
            text-align: center;
            color: var(--charcoal);
            font-weight: 600;
        }

        /* ACTION PLAN */
        .action-plan-section {
            background: linear-gradient(135deg, #ffebee 0%, #ffcdd2 100%);
            border: 2px solid var(--safety-red);
            border-radius: 12px;
            padding: 50px;
            margin: 50px 0;
        }

        .action-plan-title {
            font-family: 'Montserrat', sans-serif;
            font-size: 32px;
            font-weight: 800;
            color: var(--safety-red);
            margin-bottom: 35px;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .action-list {
            display: grid;
            gap: 20px;
        }

        .action-item {
            background: white;
            padding: 30px;
            border-radius: 10px;
            border-left: 5px solid var(--safety-red);
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
        }

        .action-item:hover {
            transform: translateX(8px);
            box-shadow: 0 4px 16px rgba(0,0,0,0.12);
        }

        .action-text {
            font-size: 17px;
            font-weight: 600;
            color: var(--charcoal);
            margin-bottom: 12px;
        }

        .action-meta {
            display: flex;
            gap: 25px;
            font-size: 13px;
            color: var(--steel-gray);
        }

        .priority-tag {
            font-weight: 700;
            padding: 4px 12px;
            border-radius: 12px;
            background: rgba(183, 28, 28, 0.12);
            color: var(--safety-red);
        }

        .priority-tag.high {
            background: rgba(245, 124, 0, 0.12);
            color: var(--safety-orange);
        }

        .priority-tag.medium {
            background: rgba(251, 192, 45, 0.12);
            color: var(--safety-yellow);
        }

        /* SIGNATURES */
        .signature-section {
            margin-top: 80px;
            padding-top: 50px;
            border-top: 2px solid var(--border-gray);
        }

        .signature-title {
            font-family: 'Montserrat', sans-serif;
            font-size: 24px;
            font-weight: 700;
            color: var(--charcoal);
            margin-bottom: 40px;
            text-align: center;
        }

        .signatures-row {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 60px;
        }

        .signature-box {
            text-align: center;
        }

        .signature-line {
            width: 100%;
            height: 2px;
            background: var(--charcoal);
            margin-bottom: 15px;
        }

        .signatory-name {
            font-size: 19px;
            font-weight: 700;
            color: var(--charcoal);
            margin-bottom: 6px;
        }

        .signatory-title {
            font-size: 15px;
            color: var(--steel-gray);
            margin-bottom: 4px;
        }

        .signatory-dept {
            font-size: 13px;
            color: var(--steel-gray);
            font-style: italic;
        }

        /* FOOTER */
        .report-footer {
            background: var(--charcoal);
            color: white;
            padding: 40px 60px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .footer-text {
            font-size: 13px;
            opacity: 0.9;
        }

        .footer-page {
            font-size: 13px;
            font-weight: 700;
        }

        @media (max-width: 1024px) {
            .metrics-dashboard {
                grid-template-columns: repeat(2, 1fr);
            }

            .critical-stats {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .main-content {
                padding: 40px 30px;
            }

            .alert-content {
                padding: 40px 30px;
            }

            .alert-title {
                font-size: 42px;
            }

            .metrics-dashboard,
            .compliance-grid,
            .highlights-grid,
            .signatures-row {
                grid-template-columns: 1fr;
            }

            .alert-footer {
                grid-template-columns: repeat(2, 1fr);
            }
        }
    </style>
</head>
<body>
    <div class="safety-report">
        <!-- CRITICAL ALERT COVER -->
        <div class="alert-cover">
            <div class="alert-header">
                <div class="alert-badge-row">
                    <div class="company-name">ENTERPRISE</div>
                    <div class="priority-badge">
                        <div class="pulse-dot"></div>
                        <span>Critical Action Required</span>
                    </div>
                </div>
            </div>

            <div class="alert-content">
                <div class="alert-label">OHSA Compliance & Safety Performance</div>
                <h1 class="alert-title">Workplace Safety<br>Report</h1>
                <p class="alert-subtitle">Critical violations identified requiring immediate corrective action</p>

                <div class="critical-stats">
                    <div class="stat-box">
                        <div class="stat-number">3</div>
                        <div class="stat-label">Critical Violations</div>
                    </div>
                    <div class="stat-box">
                        <div class="stat-number">65%</div>
                        <div class="stat-label">Compliance Score</div>
                    </div>
                    <div class="stat-box">
                        <div class="stat-number">+15%</div>
                        <div class="stat-label">Incident Increase</div>
                    </div>
                </div>
            </div>

            <div class="alert-footer">
                <div class="footer-meta">
                    <div class="footer-label">Report ID</div>
                    <div class="footer-value">CR-WS-20240120</div>
                </div>
                <div class="footer-meta">
                    <div class="footer-label">Period</div>
                    <div class="footer-value">Q1 2024</div>
                </div>
                <div class="footer-meta">
                    <div class="footer-label">Prepared For</div>
                    <div class="footer-value">Board of Directors</div>
                </div>
                <div class="footer-meta">
                    <div class="footer-label">Risk Level</div>
                    <div class="footer-value">High Risk</div>
                </div>
            </div>
        </div>

        <!-- MAIN CONTENT -->
        <div class="main-content">
            <!-- EXECUTIVE SUMMARY -->
            <div class="section">
                <div class="section-header">
                    <div class="section-icon">⚠</div>
                    <div class="section-title-group">
                        <h2>Executive Summary</h2>
                        <p>Critical safety assessment and strategic recommendations</p>
                    </div>
                </div>

                <div class="exec-alert">
                    <p class="exec-summary-text">
                        Critical attention required for workplace safety compliance. Multiple OHSA violations have been identified that demand immediate corrective action. Current safety performance falls significantly below industry standards and acceptable organizational thresholds. Employee wellbeing and regulatory compliance require urgent strategic intervention.
                    </p>

                    <div class="highlights-grid">
                        <div class="highlight-box">
                            <div class="highlight-icon-circle">⚠</div>
                            <div class="highlight-text-content">3 critical safety violations identified</div>
                        </div>
                        <div class="highlight-box warning">
                            <div class="highlight-icon-circle">📋</div>
                            <div class="highlight-text-content">Safety inspections overdue</div>
                        </div>
                        <div class="highlight-box warning">
                            <div class="highlight-icon-circle">🛡️</div>
                            <div class="highlight-text-content">PPE compliance at 78%</div>
                        </div>
                        <div class="highlight-box">
                            <div class="highlight-icon-circle">📉</div>
                            <div class="highlight-text-content">15% increase in safety incidents</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- PERFORMANCE DASHBOARD -->
            <div class="section">
                <div class="section-header">
                    <div class="section-icon">📊</div>
                    <div class="section-title-group">
                        <h2>Safety Performance Dashboard</h2>
                        <p>Key performance indicators and trend analysis</p>
                    </div>
                </div>

                <div class="metrics-dashboard">
                    <div class="metric-card critical">
                        <div class="metric-title">Lost Time Injuries</div>
                        <div class="metric-value-large">3</div>
                        <div class="metric-details">Target: 0</div>
                        <div class="metric-trend trend-negative">↑ +50%</div>
                    </div>

                    <div class="metric-card critical">
                        <div class="metric-title">Near Miss Reports</div>
                        <div class="metric-value-large">18</div>
                        <div class="metric-details">Target: <10</div>
                        <div class="metric-trend trend-negative">↑ +20%</div>
                    </div>

                    <div class="metric-card warning">
                        <div class="metric-title">Safety Inspections</div>
                        <div class="metric-value-large">65%</div>
                        <div class="metric-details">Target: 100%</div>
                        <div class="metric-trend trend-negative">↓ -10%</div>
                    </div>

                    <div class="metric-card warning">
                        <div class="metric-title">Training Completion</div>
                        <div class="metric-value-large">82%</div>
                        <div class="metric-details">Target: 95%</div>
                        <div class="metric-trend trend-positive">↑ +5%</div>
                    </div>
                </div>
            </div>

            <!-- VIOLATIONS TABLE -->
            <div class="section">
                <div class="section-header">
                    <div class="section-icon">🚨</div>
                    <div class="section-title-group">
                        <h2>Safety Violations & Corrective Actions</h2>
                        <p>Comprehensive listing of identified violations and remediation status</p>
                    </div>
                </div>

                <div class="violations-container">
                    <table class="violations-table">
                        <thead>
                            <tr>
                                <th>Severity</th>
                                <th>Violation Description</th>
                                <th>Location</th>
                                <th>Identified</th>
                                <th>Status</th>
                                <th>Due Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>
                                    <span class="severity-badge severity-critical">Critical</span>
                                </td>
                                <td>
                                    <div class="violation-desc">Inadequate machine guarding on production line 3</div>
                                </td>
                                <td class="location-text">Manufacturing Floor</td>
                                <td class="location-text">Jan 15, 2024</td>
                                <td>
                                    <span class="status-badge status-open">Open</span>
                                </td>
                                <td>
                                    <div class="due-date-text urgent">Feb 15</div>
                                    <div style="font-size: 12px; color: var(--steel-gray);">(26 days)</div>
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <span class="severity-badge severity-critical">Critical</span>
                                </td>
                                <td>
                                    <div class="violation-desc">Electrical safety violations in maintenance area</div>
                                </td>
                                <td class="location-text">Maintenance Department</td>
                                <td class="location-text">Jan 20, 2024</td>
                                <td>
                                    <span class="status-badge status-open">Open</span>
                                </td>
                                <td>
                                    <div class="due-date-text urgent">Feb 20</div>
                                    <div style="font-size: 12px; color: var(--steel-gray);">(31 days)</div>
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <span class="severity-badge severity-major">Major</span>
                                </td>
                                <td>
                                    <div class="violation-desc">Insufficient emergency lighting in warehouse</div>
                                </td>
                                <td class="location-text">Warehouse Section B</td>
                                <td class="location-text">Jan 25, 2024</td>
                                <td>
                                    <span class="status-badge status-progress">In Progress</span>
                                </td>
                                <td>
                                    <div class="due-date-text on-track">Mar 10</div>
                                    <div style="font-size: 12px; color: var(--steel-gray);">(49 days)</div>
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <span class="severity-badge severity-minor">Minor</span>
                                </td>
                                <td>
                                    <div class="violation-desc">Safety signage missing in storage areas</div>
                                </td>
                                <td class="location-text">Multiple Locations</td>
                                <td class="location-text">Jan 30, 2024</td>
                                <td>
                                    <span class="status-badge status-resolved">Resolved</span>
                                </td>
                                <td>
                                    <div class="due-date-text on-track">Feb 10</div>
                                    <div style="font-size: 12px; color: var(--steel-gray);">(Completed)</div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- COMPLIANCE AREAS -->
            <div class="section">
                <div class="section-header">
                    <div class="section-icon">✓</div>
                    <div class="section-title-group">
                        <h2>Safety Compliance Areas</h2>
                        <p>Detailed assessment of key safety compliance categories</p>
                    </div>
                </div>

                <div class="compliance-grid">
                    <div class="compliance-card">
                        <div class="compliance-header">
                            <div class="compliance-name">Machine Safety</div>
                            <span class="status-badge status-open">Non-Compliant</span>
                        </div>
                        <div class="compliance-score-display">
                            <div class="score-circle-large" data-score="58" style="--score: 58;">
                            </div>
                            <div class="progress-bar-container">
                                <div class="progress-bar">
                                    <div class="progress-fill low" style="width: 58%"></div>
                                </div>
                                <div style="font-size: 28px; font-weight: 900; color: var(--safety-red);">58%</div>
                            </div>
                        </div>
                        <div class="compliance-details">
                            Guarding and lockout/tagout deficiencies identified
                        </div>
                        <div class="compliance-audit">Last audit: Jan 15, 2024</div>
                    </div>

                    <div class="compliance-card">
                        <div class="compliance-header">
                            <div class="compliance-name">Electrical Safety</div>
                            <span class="status-badge status-open">Non-Compliant</span>
                        </div>
                        <div class="compliance-score-display">
                            <div class="score-circle-large" data-score="62" style="--score: 62;">
                            </div>
                            <div class="progress-bar-container">
                                <div class="progress-bar">
                                    <div class="progress-fill low" style="width: 62%"></div>
                                </div>
                                <div style="font-size: 28px; font-weight: 900; color: var(--safety-red);">62%</div>
                            </div>
                        </div>
                        <div class="compliance-details">
                            Wiring and equipment safety issues require attention
                        </div>
                        <div class="compliance-audit">Last audit: Jan 20, 2024</div>
                    </div>

                    <div class="compliance-card">
                        <div class="compliance-header">
                            <div class="compliance-name">PPE Compliance</div>
                            <span class="status-badge status-progress">Pending</span>
                        </div>
                        <div class="compliance-score-display">
                            <div class="score-circle-large" data-score="78" style="--score: 78;">
                            </div>
                            <div class="progress-bar-container">
                                <div class="progress-bar">
                                    <div class="progress-fill medium" style="width: 78%"></div>
                                </div>
                                <div style="font-size: 28px; font-weight: 900; color: var(--safety-orange);">78%</div>
                            </div>
                        </div>
                        <div class="compliance-details">
                            Personal protective equipment usage monitoring
                        </div>
                        <div class="compliance-audit">Last audit: Jan 25, 2024</div>
                    </div>

                    <div class="compliance-card">
                        <div class="compliance-header">
                            <div class="compliance-name">Emergency Preparedness</div>
                            <span class="status-badge status-resolved">Compliant</span>
                        </div>
                        <div class="compliance-score-display">
                            <div class="score-circle-large" data-score="85" style="--score: 85;">
                            </div>
                            <div class="progress-bar-container">
                                <div class="progress-bar">
                                    <div class="progress-fill" style="width: 85%"></div>
                                </div>
                                <div style="font-size: 28px; font-weight: 900; color: var(--safety-green);">85%</div>
                            </div>
                        </div>
                        <div class="compliance-details">
                            Evacuation plans and equipment properly maintained
                        </div>
                        <div class="compliance-audit">Last audit: Jan 30, 2024</div>
                    </div>

                    <div class="compliance-card">
                        <div class="compliance-header">
                            <div class="compliance-name">Chemical Safety</div>
                            <span class="status-badge status-progress">Pending</span>
                        </div>
                        <div class="compliance-score-display">
                            <div class="score-circle-large" data-score="72" style="--score: 72;">
                            </div>
                            <div class="progress-bar-container">
                                <div class="progress-bar">
                                    <div class="progress-fill medium" style="width: 72%"></div>
                                </div>
                                <div style="font-size: 28px; font-weight: 900; color: var(--safety-orange);">72%</div>
                            </div>
                        </div>
                        <div class="compliance-details">
                            Hazard communication and storage improvements needed
                        </div>
                        <div class="compliance-audit">Last audit: Feb 1, 2024</div>
                    </div>
                </div>
            </div>

            <!-- INCIDENT TREND CHART -->
            <div class="section">
                <div class="section-header">
                    <div class="section-icon">📈</div>
                    <div class="section-title-group">
                        <h2>Incident Trend Analysis</h2>
                        <p>Four-month historical incident tracking</p>
                    </div>
                </div>

                <div class="chart-section">
                    <div class="chart-bars">
                        <div class="chart-bar-wrapper">
                            <div class="chart-bar" style="height: 80px;">
                                <div class="bar-value">4</div>
                            </div>
                            <div class="bar-label">Oct 2023</div>
                        </div>

                        <div class="chart-bar-wrapper">
                            <div class="chart-bar" style="height: 60px;">
                                <div class="bar-value">3</div>
                            </div>
                            <div class="bar-label">Nov 2023</div>
                        </div>

                        <div class="chart-bar-wrapper">
                            <div class="chart-bar" style="height: 100px;">
                                <div class="bar-value">5</div>
                            </div>
                            <div class="bar-label">Dec 2023</div>
                        </div>

                        <div class="chart-bar-wrapper">
                            <div class="chart-bar" style="height: 140px;">
                                <div class="bar-value">7</div>
                            </div>
                            <div class="bar-label">Jan 2024</div>
                        </div>
                    </div>

                    <div class="chart-alert">
                        ⚠ Trend Analysis: Increasing incident rate detected - Immediate intervention required to reverse negative trajectory
                    </div>
                </div>
            </div>

            <!-- ACTION PLAN -->
            <div class="section">
                <div class="section-header">
                    <div class="section-icon">🎯</div>
                    <div class="section-title-group">
                        <h2>Strategic Action Plan</h2>
                        <p>Priority initiatives to improve safety performance</p>
                    </div>
                </div>

                <div class="action-plan-section">
                    <div class="action-plan-title">
                        <span>⚡</span>
                        <span>Safety Improvement Action Plan</span>
                    </div>

                    <div class="action-list">
                        <div class="action-item">
                            <div class="action-text">
                                Immediate corrective actions for critical violations - Deploy emergency response team for machine guarding and electrical safety issues
                            </div>
                            <div class="action-meta">
                                <span class="priority-tag">CRITICAL</span>
                                <span>Timeline: 7 days</span>
                                <span>Owner: Safety Manager</span>
                            </div>
                        </div>

                        <div class="action-item">
                            <div class="action-text">
                                Comprehensive safety audit of all facilities - Third-party assessment with detailed remediation plan
                            </div>
                            <div class="action-meta">
                                <span class="priority-tag">CRITICAL</span>
                                <span>Timeline: 7 days</span>
                                <span>Owner: Operations Director</span>
                            </div>
                        </div>

                        <div class="action-item">
                            <div class="action-text">
                                Enhanced PPE enforcement program - Real-time monitoring system and compliance tracking dashboard
                            </div>
                            <div class="action-meta">
                                <span class="priority-tag high">HIGH</span>
                                <span>Timeline: 30 days</span>
                                <span>Owner: Safety Team</span>
                            </div>
                        </div>

                        <div class="action-item">
                            <div class="action-text">
                                Safety leadership training for managers - Comprehensive certification program for all supervisory staff
                            </div>
                            <div class="action-meta">
                                <span class="priority-tag high">HIGH</span>
                                <span>Timeline: 30 days</span>
                                <span>Owner: HR Department</span>
                            </div>
                        </div>

                        <div class="action-item">
                            <div class="action-text">
                                Incident investigation process improvement - Root cause analysis methodology and prevention protocols
                            </div>
                            <div class="action-meta">
                                <span class="priority-tag medium">MEDIUM</span>
                                <span>Timeline: 90 days</span>
                                <span>Owner: Safety Committee</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- SIGNATURES -->
            <div class="signature-section">
                <div class="signature-title">Report Authorization & Approval</div>
                <div class="signatures-row">
                    <div class="signature-box">
                        <div class="signature-line"></div>
                        <div class="signatory-name">Robert Makhubu</div>
                        <div class="signatory-title">Safety Manager</div>
                        <div class="signatory-dept">Health & Safety Department</div>
                    </div>
                    <div class="signature-box">
                        <div class="signature-line"></div>
                        <div class="signatory-name">Gaone Matewa</div>
                        <div class="signatory-title">Operations Director</div>
                        <div class="signatory-dept">Operations Department</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- FOOTER -->
        <div class="report-footer">
            <div class="footer-text">
                Confidential | Workplace Safety Report Q1 2024
            </div>
            <div class="footer-page">
                Page 1 of 1
            </div>
        </div>
    </div>
</body>
</html>