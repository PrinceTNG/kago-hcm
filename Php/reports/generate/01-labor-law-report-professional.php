<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Labor Law Compliance Report - Q1 2024</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: #f8fafc;
            color: #1e293b;
            line-height: 1.6;
            padding: 0;
        }

        .report-container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
        }

        /* Cover Page */
        .cover-page {
            height: 100vh;
            background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 50%, #60a5fa 100%);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 60px;
            color: white;
            position: relative;
            overflow: hidden;
        }

        .cover-page::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -20%;
            width: 800px;
            height: 800px;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            border-radius: 50%;
        }

        .cover-header {
            position: relative;
            z-index: 2;
        }

        .company-logo {
            font-size: 24px;
            font-weight: 800;
            letter-spacing: -0.5px;
            margin-bottom: 40px;
        }

        .report-type {
            font-size: 14px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 2px;
            opacity: 0.9;
            margin-bottom: 20px;
        }

        .cover-title {
            position: relative;
            z-index: 2;
        }

        .cover-title h1 {
            font-size: 64px;
            font-weight: 900;
            line-height: 1.1;
            margin-bottom: 24px;
            letter-spacing: -2px;
        }

        .cover-subtitle {
            font-size: 24px;
            font-weight: 300;
            opacity: 0.95;
            margin-bottom: 40px;
        }

        .cover-meta {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 40px;
            margin-top: 60px;
        }

        .meta-item {
            border-top: 2px solid rgba(255,255,255,0.3);
            padding-top: 16px;
        }

        .meta-label {
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 1px;
            opacity: 0.8;
            margin-bottom: 8px;
        }

        .meta-value {
            font-size: 18px;
            font-weight: 700;
        }

        .cover-footer {
            position: relative;
            z-index: 2;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            opacity: 0.9;
        }

        /* Content Pages */
        .content-page {
            padding: 60px;
        }

        .page-header {
            border-bottom: 3px solid #e2e8f0;
            padding-bottom: 24px;
            margin-bottom: 48px;
        }

        .page-number {
            font-size: 12px;
            font-weight: 600;
            color: #64748b;
            margin-bottom: 8px;
        }

        .page-title {
            font-size: 36px;
            font-weight: 900;
            color: #0f172a;
            letter-spacing: -1px;
        }

        /* Executive Summary */
        .exec-summary {
            background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);
            border-radius: 16px;
            padding: 40px;
            margin-bottom: 48px;
            border-left: 6px solid #2563eb;
        }

        .summary-header {
            display: flex;
            align-items: center;
            gap: 16px;
            margin-bottom: 24px;
        }

        .summary-icon {
            width: 48px;
            height: 48px;
            background: #2563eb;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
        }

        .summary-title {
            font-size: 24px;
            font-weight: 800;
            color: #1e40af;
        }

        .summary-text {
            font-size: 16px;
            line-height: 1.8;
            color: #475569;
            margin-bottom: 32px;
        }

        /* KPI Cards */
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 24px;
            margin-bottom: 48px;
        }

        .kpi-card {
            background: white;
            border-radius: 16px;
            padding: 28px;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1), 0 2px 4px -1px rgba(0,0,0,0.06);
            border-top: 4px solid #e2e8f0;
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .kpi-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1), 0 10px 10px -5px rgba(0,0,0,0.04);
        }

        .kpi-card.success {
            border-top-color: #10b981;
        }

        .kpi-card.warning {
            border-top-color: #f59e0b;
        }

        .kpi-card.info {
            border-top-color: #3b82f6;
        }

        .kpi-label {
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #64748b;
            margin-bottom: 12px;
        }

        .kpi-value {
            font-size: 42px;
            font-weight: 900;
            color: #0f172a;
            line-height: 1;
            margin-bottom: 8px;
        }

        .kpi-trend {
            font-size: 14px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .kpi-trend.positive {
            color: #10b981;
        }

        .kpi-trend.negative {
            color: #ef4444;
        }

        .kpi-trend.neutral {
            color: #64748b;
        }

        /* Compliance Table */
        .compliance-section {
            margin-bottom: 48px;
        }

        .section-title {
            font-size: 28px;
            font-weight: 800;
            color: #0f172a;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .section-icon {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 20px;
        }

        .compliance-table {
            width: 100%;
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);
        }

        .compliance-table thead {
            background: linear-gradient(135deg, #1e40af 0%, #1e3a8a 100%);
            color: white;
        }

        .compliance-table th {
            padding: 20px 24px;
            text-align: left;
            font-size: 13px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .compliance-table td {
            padding: 24px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 14px;
        }

        .compliance-table tbody tr:hover {
            background: #f8fafc;
        }

        .status-badge {
            display: inline-block;
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .status-badge.compliant {
            background: #d1fae5;
            color: #065f46;
        }

        .status-badge.review {
            background: #fef3c7;
            color: #92400e;
        }

        .status-badge.non-compliant {
            background: #fee2e2;
            color: #991b1b;
        }

        .score-circle {
            width: 56px;
            height: 56px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            font-weight: 800;
        }

        .score-circle.high {
            background: #d1fae5;
            color: #065f46;
        }

        .score-circle.medium {
            background: #fef3c7;
            color: #92400e;
        }

        .score-circle.low {
            background: #fee2e2;
            color: #991b1b;
        }

        /* Detailed Findings */
        .findings-card {
            background: white;
            border-radius: 16px;
            padding: 32px;
            margin-bottom: 24px;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);
            border-left: 6px solid #e2e8f0;
        }

        .findings-card.success {
            border-left-color: #10b981;
        }

        .findings-card.warning {
            border-left-color: #f59e0b;
        }

        .findings-title {
            font-size: 20px;
            font-weight: 800;
            color: #0f172a;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .findings-list {
            list-style: none;
        }

        .findings-list li {
            padding: 12px 0;
            display: flex;
            align-items: flex-start;
            gap: 12px;
            border-bottom: 1px solid #f1f5f9;
        }

        .findings-list li:last-child {
            border-bottom: none;
        }

        .check-icon {
            width: 24px;
            height: 24px;
            background: #d1fae5;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #065f46;
            font-size: 14px;
            flex-shrink: 0;
            margin-top: 2px;
        }

        .warning-icon {
            width: 24px;
            height: 24px;
            background: #fef3c7;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #92400e;
            font-size: 14px;
            flex-shrink: 0;
            margin-top: 2px;
        }

        /* Risk Assessment */
        .risk-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 24px;
            margin-bottom: 48px;
        }

        .risk-card {
            background: white;
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .risk-info {
            flex: 1;
        }

        .risk-factor {
            font-size: 15px;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 8px;
        }

        .risk-mitigation {
            font-size: 13px;
            color: #64748b;
            line-height: 1.6;
        }

        /* Action Items */
        .priority-badge {
            padding: 4px 12px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .priority-badge.high {
            background: #fee2e2;
            color: #991b1b;
        }

        .priority-badge.medium {
            background: #fef3c7;
            color: #92400e;
        }

        .priority-badge.low {
            background: #dbeafe;
            color: #1e40af;
        }

        /* Recommendations Box */
        .recommendations-box {
            background: linear-gradient(135deg, #fef3c7 0%, #fef9e7 100%);
            border-radius: 16px;
            padding: 40px;
            border: 2px solid #f59e0b;
            margin-bottom: 48px;
        }

        .recommendations-header {
            display: flex;
            align-items: center;
            gap: 16px;
            margin-bottom: 24px;
        }

        .lightbulb {
            width: 48px;
            height: 48px;
            background: #f59e0b;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
        }

        .recommendations-title {
            font-size: 24px;
            font-weight: 800;
            color: #92400e;
        }

        .recommendations-list {
            list-style: none;
        }

        .recommendations-list li {
            padding: 16px 0;
            padding-left: 32px;
            position: relative;
            font-size: 15px;
            line-height: 1.6;
            color: #475569;
            border-bottom: 1px solid rgba(245, 158, 11, 0.2);
        }

        .recommendations-list li:last-child {
            border-bottom: none;
        }

        .recommendations-list li::before {
            content: '→';
            position: absolute;
            left: 0;
            color: #f59e0b;
            font-weight: 700;
            font-size: 18px;
        }

        /* Conclusion */
        .conclusion-box {
            background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%);
            border-radius: 16px;
            padding: 48px;
            color: white;
            margin: 48px 0;
        }

        .conclusion-title {
            font-size: 32px;
            font-weight: 900;
            margin-bottom: 24px;
        }

        .conclusion-text {
            font-size: 16px;
            line-height: 1.8;
            opacity: 0.95;
        }

        /* Footer */
        .report-footer {
            background: #0f172a;
            color: white;
            padding: 40px 60px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .footer-left {
            font-size: 12px;
            opacity: 0.7;
        }

        .footer-right {
            font-size: 12px;
            opacity: 0.7;
        }

        @media print {
            body {
                background: white;
            }
            .cover-page {
                page-break-after: always;
            }
            .content-page {
                page-break-inside: avoid;
            }
        }
    </style>
</head>
<body>
    <div class="report-container">
        <!-- COVER PAGE -->
        <div class="cover-page">
            <div class="cover-header">
                <div class="company-logo">ENTERPRISE GROUP</div>
                <div class="report-type">Confidential • Board Report</div>
            </div>

            <div class="cover-title">
                <h1>Labor Law<br>Compliance Report</h1>
                <div class="cover-subtitle">BCEA, LRA & EEA Regulatory Compliance Analysis</div>
                
                <div class="cover-meta">
                    <div class="meta-item">
                        <div class="meta-label">Reporting Period</div>
                        <div class="meta-value">Q1 2024</div>
                    </div>
                    <div class="meta-item">
                        <div class="meta-label">Report ID</div>
                        <div class="meta-value">CR-LL-240120</div>
                    </div>
                    <div class="meta-item">
                        <div class="meta-label">Classification</div>
                        <div class="meta-value">Confidential</div>
                    </div>
                </div>
            </div>

            <div class="cover-footer">
                <div>
                    <div style="font-size: 12px; opacity: 0.7; margin-bottom: 4px;">Prepared for</div>
                    <div style="font-size: 16px; font-weight: 700;">Board of Directors</div>
                </div>
                <div style="text-align: right;">
                    <div style="font-size: 12px; opacity: 0.7; margin-bottom: 4px;">Date Issued</div>
                    <div style="font-size: 16px; font-weight: 700;">20 January 2026</div>
                </div>
            </div>
        </div>

        <!-- EXECUTIVE SUMMARY PAGE -->
        <div class="content-page">
            <div class="page-header">
                <div class="page-number">PAGE 01</div>
                <h2 class="page-title">Executive Summary</h2>
            </div>

            <div class="exec-summary">
                <div class="summary-header">
                    <div class="summary-icon">★</div>
                    <div class="summary-title">Strategic Overview</div>
                </div>
                <div class="summary-text">
                    This comprehensive analysis confirms robust compliance with South African labor legislation across all operational divisions. The organization demonstrates exemplary adherence to the Basic Conditions of Employment Act (BCEA), Labour Relations Act (LRA), and Employment Equity Act (EEA), positioning the company favorably for sustained growth and minimal regulatory risk. Our overall compliance score of <strong>92%</strong> reflects continued excellence in regulatory adherence while identifying targeted areas for enhancement.
                </div>
            </div>

            <div class="kpi-grid">
                <div class="kpi-card success">
                    <div class="kpi-label">Overall Compliance</div>
                    <div class="kpi-value">92%</div>
                    <div class="kpi-trend positive">
                        <span>▲</span>
                        <span>+2% from Q4</span>
                    </div>
                </div>

                <div class="kpi-card success">
                    <div class="kpi-label">Critical Issues</div>
                    <div class="kpi-value">0</div>
                    <div class="kpi-trend positive">
                        <span>▼</span>
                        <span>-3 resolved</span>
                    </div>
                </div>

                <div class="kpi-card warning">
                    <div class="kpi-label">Pending Actions</div>
                    <div class="kpi-value">3</div>
                    <div class="kpi-trend neutral">
                        <span>▲</span>
                        <span>+1 from Q4</span>
                    </div>
                </div>

                <div class="kpi-card info">
                    <div class="kpi-label">Training Completion</div>
                    <div class="kpi-value">98%</div>
                    <div class="kpi-trend positive">
                        <span>▲</span>
                        <span>+5% increase</span>
                    </div>
                </div>
            </div>

            <div class="compliance-section">
                <div class="section-title">
                    <div class="section-icon">📊</div>
                    <span>Compliance Scorecard</span>
                </div>

                <table class="compliance-table">
                    <thead>
                        <tr>
                            <th>Legislation</th>
                            <th style="text-align: center;">Status</th>
                            <th style="text-align: center;">Score</th>
                            <th style="text-align: center;">Risk Level</th>
                            <th>Last Audit</th>
                            <th>Responsible Officer</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><strong>Basic Conditions of Employment Act (BCEA)</strong></td>
                            <td style="text-align: center;"><span class="status-badge compliant">Compliant</span></td>
                            <td style="text-align: center;"><div class="score-circle high">95%</div></td>
                            <td style="text-align: center;"><strong style="color: #10b981;">LOW</strong></td>
                            <td>15 Jan 2024</td>
                            <td><strong>HR Manager</strong></td>
                        </tr>
                        <tr>
                            <td><strong>Labour Relations Act (LRA)</strong></td>
                            <td style="text-align: center;"><span class="status-badge compliant">Compliant</span></td>
                            <td style="text-align: center;"><div class="score-circle high">94%</div></td>
                            <td style="text-align: center;"><strong style="color: #10b981;">LOW</strong></td>
                            <td>20 Jan 2024</td>
                            <td><strong>Legal Affairs</strong></td>
                        </tr>
                        <tr>
                            <td><strong>Employment Equity Act (EEA)</strong></td>
                            <td style="text-align: center;"><span class="status-badge review">Under Review</span></td>
                            <td style="text-align: center;"><div class="score-circle medium">88%</div></td>
                            <td style="text-align: center;"><strong style="color: #f59e0b;">MEDIUM</strong></td>
                            <td>10 Jan 2024</td>
                            <td><strong>EE Officer</strong></td>
                        </tr>
                        <tr>
                            <td><strong>Occupational Health & Safety Act (OHSA)</strong></td>
                            <td style="text-align: center;"><span class="status-badge compliant">Compliant</span></td>
                            <td style="text-align: center;"><div class="score-circle high">91%</div></td>
                            <td style="text-align: center;"><strong style="color: #10b981;">LOW</strong></td>
                            <td>25 Jan 2024</td>
                            <td><strong>Safety Manager</strong></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- DETAILED FINDINGS PAGE -->
        <div class="content-page">
            <div class="page-header">
                <div class="page-number">PAGE 02</div>
                <h2 class="page-title">Detailed Compliance Analysis</h2>
            </div>

            <div class="findings-card success">
                <div class="findings-title">
                    <span>✓</span>
                    <span>Basic Conditions of Employment Act (BCEA)</span>
                </div>
                <ul class="findings-list">
                    <li>
                        <div class="check-icon">✓</div>
                        <span>Working hours and overtime fully documented across all departments with 100% accuracy</span>
                    </li>
                    <li>
                        <div class="check-icon">✓</div>
                        <span>Leave management system operating effectively with automated compliance checks</span>
                    </li>
                    <li>
                        <div class="check-icon">✓</div>
                        <span>Payroll compliance verified for 100% of employees, including contractors</span>
                    </li>
                    <li>
                        <div class="check-icon">✓</div>
                        <span>No violations reported or identified during internal and external audits</span>
                    </li>
                </ul>
            </div>

            <div class="findings-card success">
                <div class="findings-title">
                    <span>✓</span>
                    <span>Labour Relations Act (LRA)</span>
                </div>
                <ul class="findings-list">
                    <li>
                        <div class="check-icon">✓</div>
                        <span>Dispute resolution mechanisms operating effectively with 95% internal resolution rate</span>
                    </li>
                    <li>
                        <div class="check-icon">✓</div>
                        <span>Union relations maintained professionally with regular consultation forums</span>
                    </li>
                    <li>
                        <div class="check-icon">✓</div>
                        <span>Disciplinary procedures fully aligned with LRA requirements and case law</span>
                    </li>
                    <li>
                        <div class="check-icon">✓</div>
                        <span>CCMA case statistics remain favorable with zero adverse rulings this quarter</span>
                    </li>
                </ul>
            </div>

            <div class="findings-card warning">
                <div class="findings-title">
                    <span>⚠</span>
                    <span>Employment Equity Act (EEA)</span>
                </div>
                <ul class="findings-list">
                    <li>
                        <div class="warning-icon">!</div>
                        <span><strong>Critical:</strong> Annual EE report requires submission by 28 February 2024</span>
                    </li>
                    <li>
                        <div class="check-icon">✓</div>
                        <span>Workforce demographics tracking on schedule with real-time dashboard implemented</span>
                    </li>
                    <li>
                        <div class="warning-icon">!</div>
                        <span>EE plan implementation at 87% completion - requires acceleration to meet targets</span>
                    </li>
                    <li>
                        <div class="warning-icon">!</div>
                        <span>Skills development targets need acceleration to align with annual objectives</span>
                    </li>
                </ul>
            </div>

            <div class="findings-card success">
                <div class="findings-title">
                    <span>✓</span>
                    <span>Occupational Health & Safety Act (OHSA)</span>
                </div>
                <ul class="findings-list">
                    <li>
                        <div class="check-icon">✓</div>
                        <span>All safety equipment inspections current with digital tracking system</span>
                    </li>
                    <li>
                        <div class="check-icon">✓</div>
                        <span>Zero lost-time incidents this quarter - best performance in 3 years</span>
                    </li>
                    <li>
                        <div class="check-icon">✓</div>
                        <span>Staff safety training completion at 98% with certification verification</span>
                    </li>
                    <li>
                        <div class="check-icon">✓</div>
                        <span>Emergency procedures tested and validated quarterly across all sites</span>
                    </li>
                </ul>
            </div>
        </div>

        <!-- RISK ASSESSMENT PAGE -->
        <div class="content-page">
            <div class="page-header">
                <div class="page-number">PAGE 03</div>
                <h2 class="page-title">Risk Assessment & Action Plan</h2>
            </div>

            <div class="compliance-section">
                <div class="section-title">
                    <div class="section-icon">🛡️</div>
                    <span>Risk Factor Analysis</span>
                </div>

                <div style="background: linear-gradient(135deg, #d1fae5 0%, #ecfdf5 100%); border-radius: 16px; padding: 40px; margin-bottom: 32px; border: 2px solid #10b981;">
                    <div style="display: flex; align-items: center; gap: 24px;">
                        <div style="width: 100px; height: 100px; background: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; box-shadow: 0 10px 25px rgba(0,0,0,0.1);">
                            <span style="font-size: 36px; font-weight: 900; color: #10b981;">LOW</span>
                        </div>
                        <div>
                            <h3 style="font-size: 28px; font-weight: 900; color: #065f46; margin-bottom: 12px;">Overall Risk Level: LOW</h3>
                            <p style="font-size: 15px; color: #475569; line-height: 1.7;">The organization maintains a low overall compliance risk profile with effective mitigation strategies in place across all regulatory frameworks.</p>
                        </div>
                    </div>
                </div>

                <div class="risk-grid">
                    <div class="risk-card">
                        <div class="risk-info">
                            <div class="risk-factor">EEA Compliance Deadline</div>
                            <div class="risk-mitigation">Report draft completed, final review scheduled for next week</div>
                        </div>
                        <span class="status-badge review">Medium</span>
                    </div>

                    <div class="risk-card">
                        <div class="risk-info">
                            <div class="risk-factor">LRA Dispute Potential</div>
                            <div class="risk-mitigation">Proactive engagement and resolution mechanisms functioning optimally</div>
                        </div>
                        <span class="status-badge compliant">Low</span>
                    </div>

                    <div class="risk-card">
                        <div class="risk-info">
                            <div class="risk-factor">BCEA Wage Adjustments</div>
                            <div class="risk-mitigation">Payroll system updated, implementation verified and tested</div>
                        </div>
                        <span class="status-badge compliant">Low</span>
                    </div>

                    <div class="risk-card">
                        <div class="risk-info">
                            <div class="risk-factor">Skills Development Lag</div>
                            <div class="risk-mitigation">Accelerated training schedule implemented with monthly tracking</div>
                        </div>
                        <span class="status-badge review">Medium</span>
                    </div>
                </div>
            </div>

            <div class="compliance-section">
                <div class="section-title">
                    <div class="section-icon">✓</div>
                    <span>Action Items & Timeline</span>
                </div>

                <table class="compliance-table">
                    <thead>
                        <tr>
                            <th>Priority</th>
                            <th>Action Required</th>
                            <th>Deadline</th>
                            <th>Responsible</th>
                            <th style="text-align: center;">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><span class="priority-badge high">High</span></td>
                            <td><strong>Submit Employment Equity report to Department of Labour</strong></td>
                            <td>28 Feb 2024</td>
                            <td>EE Officer</td>
                            <td style="text-align: center;"><span style="color: #f59e0b; font-weight: 600;">In Progress</span></td>
                        </tr>
                        <tr>
                            <td><span class="priority-badge high">High</span></td>
                            <td><strong>Update disability accommodation policy</strong></td>
                            <td>15 Mar 2024</td>
                            <td>HR Manager</td>
                            <td style="text-align: center;"><span style="color: #64748b; font-weight: 600;">Not Started</span></td>
                        </tr>
                        <tr>
                            <td><span class="priority-badge medium">Medium</span></td>
                            <td><strong>Complete LRA training for management team</strong></td>
                            <td>30 Apr 2024</td>
                            <td>Training Manager</td>
                            <td style="text-align: center;"><span style="color: #3b82f6; font-weight: 600;">Scheduled</span></td>
                        </tr>
                        <tr>
                            <td><span class="priority-badge medium">Medium</span></td>
                            <td><strong>Conduct comprehensive BCEA compliance audit</strong></td>
                            <td>30 Jun 2024</td>
                            <td>Compliance Officer</td>
                            <td style="text-align: center;"><span style="color: #3b82f6; font-weight: 600;">Scheduled</span></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- RECOMMENDATIONS & CONCLUSION PAGE -->
        <div class="content-page">
            <div class="page-header">
                <div class="page-number">PAGE 04</div>
                <h2 class="page-title">Strategic Recommendations</h2>
            </div>

            <div class="recommendations-box">
                <div class="recommendations-header">
                    <div class="lightbulb">💡</div>
                    <div class="recommendations-title">Board Recommendations</div>
                </div>

                <ul class="recommendations-list">
                    <li>Prioritize immediate submission of EEA report to meet the 28 February 2024 statutory deadline and avoid penalties</li>
                    <li>Accelerate skills development initiatives with quarterly milestone tracking to meet annual transformation targets</li>
                    <li>Schedule mandatory quarterly management training on LRA procedures to maintain dispute resolution excellence</li>
                    <li>Implement automated compliance monitoring dashboard with real-time alerts for proactive risk management</li>
                    <li>Review and update all HR policies for Q2 2024 legislative changes including sectoral determinations</li>
                    <li>Establish cross-functional compliance committee with monthly meetings to ensure sustained regulatory excellence</li>
                </ul>
            </div>

            <div class="compliance-section">
                <div class="section-title">
                    <div class="section-icon">🏆</div>
                    <span>Key Achievements</span>
                </div>

                <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 16px; margin-bottom: 40px;">
                    <div style="background: white; padding: 24px; border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); border-left: 4px solid #10b981;">
                        <div style="font-size: 13px; font-weight: 700; color: #10b981; margin-bottom: 8px;">LABOR RELATIONS</div>
                        <div style="font-size: 15px; color: #475569;">Zero labor disputes escalated to CCMA</div>
                    </div>
                    <div style="background: white; padding: 24px; border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); border-left: 4px solid #10b981;">
                        <div style="font-size: 13px; font-weight: 700; color: #10b981; margin-bottom: 8px;">TRAINING</div>
                        <div style="font-size: 15px; color: #475569;">98% compliance training completion rate</div>
                    </div>
                    <div style="background: white; padding: 24px; border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); border-left: 4px solid #10b981;">
                        <div style="font-size: 13px; font-weight: 700; color: #10b981; margin-bottom: 8px;">TECHNOLOGY</div>
                        <div style="font-size: 15px; color: #475569;">New automated leave management system deployed</div>
                    </div>
                    <div style="background: white; padding: 24px; border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); border-left: 4px solid #10b981;">
                        <div style="font-size: 13px; font-weight: 700; color: #10b981; margin-bottom: 8px;">AUDIT</div>
                        <div style="font-size: 15px; color: #475569;">Comprehensive BCEA audit with zero findings</div>
                    </div>
                    <div style="background: white; padding: 24px; border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); border-left: 4px solid #10b981;">
                        <div style="font-size: 13px; font-weight: 700; color: #10b981; margin-bottom: 8px;">CONTRACTS</div>
                        <div style="font-size: 15px; color: #475569;">Updated employment contracts for legislative changes</div>
                    </div>
                    <div style="background: white; padding: 24px; border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); border-left: 4px solid #10b981;">
                        <div style="font-size: 13px; font-weight: 700; color: #10b981; margin-bottom: 8px;">SAFETY</div>
                        <div style="font-size: 15px; color: #475569;">Zero lost-time incidents this quarter</div>
                    </div>
                </div>
            </div>

            <div class="conclusion-box">
                <div class="conclusion-title">Executive Conclusion</div>
                <div class="conclusion-text">
                    The organization demonstrates <strong>strong overall compliance</strong> with South African labor legislation, achieving a commendable 92% compliance score this quarter. Key strengths include exemplary BCEA and LRA compliance, effective dispute resolution mechanisms, and comprehensive documentation practices across all operational divisions.
                    <br><br>
                    <strong>Immediate attention is required</strong> for the EEA report submission deadline (28 February 2024) and skills development plan acceleration. With the recommended actions implemented, the organization is well-positioned to maintain its excellent compliance standing, minimize regulatory risks, and continue fostering a culture of legal excellence and employee relations.
                    <br><br>
                    The Board is advised to approve the proposed action items and allocate necessary resources to ensure sustained compliance excellence throughout 2024.
                </div>
            </div>
        </div>

        <!-- FOOTER -->
        <div class="report-footer">
            <div class="footer-left">
                © 2024 Enterprise Group • Confidential Board Report<br>
                Labor Law Compliance Division
            </div>
            <div class="footer-right">
                Report ID: CR-LL-240120<br>
                Generated: 20 January 2026
            </div>
        </div>
    </div>
</body>
</html>