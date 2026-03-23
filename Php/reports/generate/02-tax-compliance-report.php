<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tax Compliance Report | Q1 2024</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary: #1a1a2e;
            --secondary: #0f3460;
            --accent: #e94560;
            --gold: #d4af37;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --light-bg: #f8fafc;
            --white: #ffffff;
            --text-dark: #1e293b;
            --text-light: #64748b;
            --border: #e2e8f0;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 40px 20px;
            color: var(--text-dark);
            line-height: 1.6;
        }

        .report-container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            border-radius: 16px;
            overflow: hidden;
        }

        /* COVER PAGE */
        .cover-page {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            padding: 80px 60px;
            position: relative;
            overflow: hidden;
        }

        .cover-page::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -20%;
            width: 500px;
            height: 500px;
            background: radial-gradient(circle, rgba(212, 175, 55, 0.1) 0%, transparent 70%);
            border-radius: 50%;
        }

        .report-meta {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 60px;
            position: relative;
            z-index: 1;
        }

        .report-id {
            font-size: 13px;
            font-weight: 500;
            letter-spacing: 2px;
            opacity: 0.8;
            text-transform: uppercase;
        }

        .report-date {
            text-align: right;
            font-size: 13px;
            opacity: 0.8;
        }

        .cover-title {
            position: relative;
            z-index: 1;
            margin-bottom: 40px;
        }

        .cover-title h1 {
            font-family: 'Playfair Display', serif;
            font-size: 56px;
            font-weight: 700;
            line-height: 1.1;
            margin-bottom: 20px;
            letter-spacing: -1px;
        }

        .cover-title .subtitle {
            font-size: 22px;
            font-weight: 300;
            opacity: 0.9;
            letter-spacing: 1px;
        }

        .cover-details {
            position: relative;
            z-index: 1;
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 30px;
            margin-top: 80px;
            padding-top: 40px;
            border-top: 1px solid rgba(255,255,255,0.2);
        }

        .detail-item {
            opacity: 0.9;
        }

        .detail-label {
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            margin-bottom: 8px;
            opacity: 0.7;
        }

        .detail-value {
            font-size: 18px;
            font-weight: 600;
        }

        /* CONTENT SECTION */
        .content-section {
            padding: 60px;
        }

        .section-header {
            margin-bottom: 40px;
            padding-bottom: 20px;
            border-bottom: 2px solid var(--border);
        }

        .section-title {
            font-family: 'Playfair Display', serif;
            font-size: 32px;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 10px;
        }

        .section-subtitle {
            font-size: 16px;
            color: var(--text-light);
            font-weight: 400;
        }

        /* EXECUTIVE SUMMARY */
        .exec-summary {
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            padding: 50px;
            border-radius: 12px;
            margin-bottom: 50px;
        }

        .summary-text {
            font-size: 18px;
            line-height: 1.8;
            color: var(--text-dark);
            margin-bottom: 30px;
        }

        .highlights-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }

        .highlight-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            border-left: 4px solid var(--success);
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
        }

        .highlight-card:hover {
            transform: translateY(-5px);
        }

        .highlight-card.warning {
            border-left-color: var(--warning);
        }

        .highlight-card.success {
            border-left-color: var(--success);
        }

        .highlight-text {
            font-size: 15px;
            font-weight: 500;
            color: var(--text-dark);
        }

        /* METRICS DASHBOARD */
        .metrics-dashboard {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 25px;
            margin: 50px 0;
        }

        .metric-card {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            padding: 30px 25px;
            border-radius: 12px;
            color: white;
            position: relative;
            overflow: hidden;
        }

        .metric-card::after {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 150px;
            height: 150px;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            border-radius: 50%;
        }

        .metric-label {
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            opacity: 0.8;
            margin-bottom: 10px;
        }

        .metric-value {
            font-size: 36px;
            font-weight: 800;
            margin-bottom: 8px;
            position: relative;
            z-index: 1;
        }

        .metric-description {
            font-size: 13px;
            opacity: 0.9;
            position: relative;
            z-index: 1;
        }

        /* COMPLIANCE TABLE */
        .compliance-table-wrapper {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
            margin: 40px 0;
        }

        .compliance-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
        }

        .compliance-table thead {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
        }

        .compliance-table th {
            padding: 20px;
            text-align: left;
            font-weight: 600;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .compliance-table td {
            padding: 25px 20px;
            border-bottom: 1px solid var(--border);
        }

        .compliance-table tbody tr {
            transition: background-color 0.2s ease;
        }

        .compliance-table tbody tr:hover {
            background-color: var(--light-bg);
        }

        .tax-name {
            font-weight: 600;
            font-size: 16px;
            color: var(--primary);
            margin-bottom: 5px;
        }

        .tax-description {
            font-size: 13px;
            color: var(--text-light);
        }

        .score-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 60px;
            height: 60px;
            border-radius: 50%;
            font-size: 20px;
            font-weight: 700;
            background: linear-gradient(135deg, var(--success) 0%, #059669 100%);
            color: white;
        }

        .score-badge.warning {
            background: linear-gradient(135deg, var(--warning) 0%, #d97706 100%);
        }

        .score-badge.danger {
            background: linear-gradient(135deg, var(--danger) 0%, #dc2626 100%);
        }

        .status-pill {
            display: inline-block;
            padding: 8px 18px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .status-pill.compliant {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
        }

        .status-pill.pending {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning);
        }

        .status-pill.non-compliant {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
        }

        .risk-indicator {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .risk-dot {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: var(--success);
        }

        .risk-dot.medium {
            background: var(--warning);
        }

        .risk-dot.high {
            background: var(--danger);
        }

        .risk-text {
            font-size: 14px;
            font-weight: 500;
            text-transform: capitalize;
        }

        /* DEADLINES SECTION */
        .deadlines-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 25px;
            margin: 40px 0;
        }

        .deadline-card {
            background: white;
            border-radius: 12px;
            padding: 30px;
            border-left: 5px solid var(--success);
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }

        .deadline-card:hover {
            transform: translateX(5px);
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.15);
        }

        .deadline-card.warning {
            border-left-color: var(--warning);
        }

        .deadline-card.danger {
            border-left-color: var(--danger);
        }

        .deadline-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 20px;
        }

        .deadline-task {
            font-size: 18px;
            font-weight: 700;
            color: var(--primary);
        }

        .deadline-date {
            font-size: 15px;
            color: var(--text-light);
            margin-bottom: 10px;
        }

        .deadline-countdown {
            font-size: 13px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .deadline-countdown.success {
            color: var(--success);
        }

        .deadline-countdown.warning {
            color: var(--warning);
        }

        .deadline-countdown.danger {
            color: var(--danger);
        }

        /* RECOMMENDATIONS */
        .recommendations-section {
            background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
            padding: 50px;
            border-radius: 12px;
            margin: 50px 0;
        }

        .recommendations-title {
            font-family: 'Playfair Display', serif;
            font-size: 28px;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 30px;
        }

        .recommendation-list {
            display: grid;
            gap: 20px;
        }

        .recommendation-item {
            background: white;
            padding: 25px;
            border-radius: 10px;
            display: flex;
            align-items: start;
            gap: 20px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }

        .recommendation-number {
            flex-shrink: 0;
            width: 40px;
            height: 40px;
            background: var(--accent);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 18px;
        }

        .recommendation-text {
            font-size: 16px;
            line-height: 1.6;
            color: var(--text-dark);
            font-weight: 500;
        }

        /* SIGNATURE SECTION */
        .signature-section {
            margin-top: 80px;
            padding-top: 50px;
            border-top: 2px solid var(--border);
        }

        .signature-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 60px;
            margin-top: 40px;
        }

        .signature-block {
            text-align: center;
        }

        .signature-line {
            width: 100%;
            height: 2px;
            background: var(--primary);
            margin-bottom: 15px;
        }

        .signatory-name {
            font-size: 18px;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 5px;
        }

        .signatory-title {
            font-size: 14px;
            color: var(--text-light);
            margin-bottom: 3px;
        }

        .signatory-dept {
            font-size: 13px;
            color: var(--text-light);
            font-style: italic;
        }

        /* FOOTER */
        .report-footer {
            background: var(--primary);
            color: white;
            padding: 40px 60px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .footer-text {
            font-size: 13px;
            opacity: 0.8;
        }

        .page-number {
            font-size: 13px;
            font-weight: 600;
        }

        @media print {
            body {
                background: white;
                padding: 0;
            }
            
            .report-container {
                box-shadow: none;
            }
        }

        @media (max-width: 768px) {
            .content-section {
                padding: 30px;
            }

            .cover-page {
                padding: 40px 30px;
            }

            .metrics-dashboard,
            .deadlines-grid,
            .highlights-grid {
                grid-template-columns: 1fr;
            }

            .cover-title h1 {
                font-size: 36px;
            }

            .signature-grid {
                grid-template-columns: 1fr;
                gap: 40px;
            }
        }
    </style>
</head>
<body>
    <div class="report-container">
        <!-- COVER PAGE -->
        <div class="cover-page">
            <div class="report-meta">
                <div class="report-id">CR-TX-20240120-143527</div>
                <div class="report-date">
                    <div>Report Date</div>
                    <div style="font-weight: 600; margin-top: 5px;">January 20, 2024</div>
                </div>
            </div>

            <div class="cover-title">
                <h1>Tax Compliance<br>Report</h1>
                <div class="subtitle">PAYE, UIF, SDL & VAT Compliance Analysis</div>
            </div>

            <div class="cover-details">
                <div class="detail-item">
                    <div class="detail-label">Reporting Period</div>
                    <div class="detail-value">Q1 2024</div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Prepared For</div>
                    <div class="detail-value">Board of Directors</div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Department</div>
                    <div class="detail-value">Finance Department</div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Compliance Score</div>
                    <div class="detail-value">78% - Medium Risk</div>
                </div>
            </div>
        </div>

        <!-- EXECUTIVE SUMMARY -->
        <div class="content-section">
            <div class="section-header">
                <h2 class="section-title">Executive Summary</h2>
                <p class="section-subtitle">Comprehensive overview of tax compliance status</p>
            </div>

            <div class="exec-summary">
                <p class="summary-text">
                    The organization maintains moderate tax compliance with all major submissions completed. Strategic attention is required for timely PAYE submissions and comprehensive UIF documentation to achieve optimal compliance standards and mitigate potential regulatory exposure.
                </p>

                <div class="highlights-grid">
                    <div class="highlight-card success">
                        <div class="highlight-text">✓ VAT submissions 100% compliant</div>
                    </div>
                    <div class="highlight-card warning">
                        <div class="highlight-text">⚠ PAYE submission due in 3 days</div>
                    </div>
                    <div class="highlight-card warning">
                        <div class="highlight-text">⚠ SDL documentation incomplete</div>
                    </div>
                    <div class="highlight-card success">
                        <div class="highlight-text">↗ Overall improvement of 5%</div>
                    </div>
                </div>
            </div>

            <!-- METRICS DASHBOARD -->
            <div class="metrics-dashboard">
                <div class="metric-card">
                    <div class="metric-label">Tax Liabilities</div>
                    <div class="metric-value">R 2.4M</div>
                    <div class="metric-description">Current Quarter</div>
                </div>
                <div class="metric-card">
                    <div class="metric-label">Penalties Avoided</div>
                    <div class="metric-value">R 450K</div>
                    <div class="metric-description">This Year</div>
                </div>
                <div class="metric-card">
                    <div class="metric-label">Submission Accuracy</div>
                    <div class="metric-value">98.5%</div>
                    <div class="metric-description">Error Rate</div>
                </div>
                <div class="metric-card">
                    <div class="metric-label">Compliance Cost</div>
                    <div class="metric-value">R 125K</div>
                    <div class="metric-description">Annual</div>
                </div>
            </div>

            <!-- COMPLIANCE STATUS TABLE -->
            <div class="section-header" style="margin-top: 60px;">
                <h2 class="section-title">Detailed Compliance Analysis</h2>
                <p class="section-subtitle">Comprehensive breakdown by tax category</p>
            </div>

            <div class="compliance-table-wrapper">
                <table class="compliance-table">
                    <thead>
                        <tr>
                            <th>Tax Type</th>
                            <th style="text-align: center;">Score</th>
                            <th>Status</th>
                            <th>Risk Level</th>
                            <th>Last Submission</th>
                            <th>Next Due</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>
                                <div class="tax-name">PAYE (Pay-As-You-Earn)</div>
                                <div class="tax-description">Monthly employee tax deductions</div>
                            </td>
                            <td style="text-align: center;">
                                <div class="score-badge warning">85%</div>
                            </td>
                            <td>
                                <span class="status-pill pending">Pending</span>
                            </td>
                            <td>
                                <div class="risk-indicator">
                                    <div class="risk-dot medium"></div>
                                    <span class="risk-text">Medium</span>
                                </div>
                            </td>
                            <td>
                                <div style="color: var(--text-dark); font-weight: 500;">Jan 25, 2024</div>
                            </td>
                            <td>
                                <div style="color: var(--warning); font-weight: 600;">Feb 7</div>
                                <div style="font-size: 12px; color: var(--text-light);">(3 days)</div>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <div class="tax-name">UIF Contributions</div>
                                <div class="tax-description">Unemployment Insurance Fund</div>
                            </td>
                            <td style="text-align: center;">
                                <div class="score-badge">90%</div>
                            </td>
                            <td>
                                <span class="status-pill compliant">Compliant</span>
                            </td>
                            <td>
                                <div class="risk-indicator">
                                    <div class="risk-dot"></div>
                                    <span class="risk-text">Low</span>
                                </div>
                            </td>
                            <td>
                                <div style="color: var(--text-dark); font-weight: 500;">Jan 28, 2024</div>
                            </td>
                            <td>
                                <div style="color: var(--success); font-weight: 600;">Feb 28</div>
                                <div style="font-size: 12px; color: var(--text-light);">(38 days)</div>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <div class="tax-name">SDL (Skills Development)</div>
                                <div class="tax-description">Overdue submission</div>
                            </td>
                            <td style="text-align: center;">
                                <div class="score-badge danger">65%</div>
                            </td>
                            <td>
                                <span class="status-pill non-compliant">Non-Compliant</span>
                            </td>
                            <td>
                                <div class="risk-indicator">
                                    <div class="risk-dot high"></div>
                                    <span class="risk-text">High</span>
                                </div>
                            </td>
                            <td>
                                <div style="color: var(--text-dark); font-weight: 500;">Dec 15, 2023</div>
                            </td>
                            <td>
                                <div style="color: var(--danger); font-weight: 600;">Jan 31</div>
                                <div style="font-size: 12px; color: var(--danger);">(Overdue)</div>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <div class="tax-name">VAT Submissions</div>
                                <div class="tax-description">Value Added Tax</div>
                            </td>
                            <td style="text-align: center;">
                                <div class="score-badge">100%</div>
                            </td>
                            <td>
                                <span class="status-pill compliant">Compliant</span>
                            </td>
                            <td>
                                <div class="risk-indicator">
                                    <div class="risk-dot"></div>
                                    <span class="risk-text">Low</span>
                                </div>
                            </td>
                            <td>
                                <div style="color: var(--text-dark); font-weight: 500;">Jan 20, 2024</div>
                            </td>
                            <td>
                                <div style="color: var(--success); font-weight: 600;">Feb 28</div>
                                <div style="font-size: 12px; color: var(--text-light);">(38 days)</div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- UPCOMING DEADLINES -->
            <div class="section-header" style="margin-top: 60px;">
                <h2 class="section-title">Critical Deadlines</h2>
                <p class="section-subtitle">Upcoming tax submission requirements</p>
            </div>

            <div class="deadlines-grid">
                <div class="deadline-card warning">
                    <div class="deadline-header">
                        <div class="deadline-task">PAYE Submission</div>
                        <span class="status-pill pending">Pending</span>
                    </div>
                    <div class="deadline-date">Due: February 7, 2024</div>
                    <div class="deadline-countdown warning">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polyline points="12 6 12 12 16 14"></polyline>
                        </svg>
                        <span>3 days remaining</span>
                    </div>
                </div>

                <div class="deadline-card danger">
                    <div class="deadline-header">
                        <div class="deadline-task">SDL Payment</div>
                        <span class="status-pill non-compliant">Overdue</span>
                    </div>
                    <div class="deadline-date">Due: January 31, 2024</div>
                    <div class="deadline-countdown danger">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="12" y1="8" x2="12" y2="12"></line>
                            <line x1="12" y1="16" x2="12.01" y2="16"></line>
                        </svg>
                        <span>Immediate action required</span>
                    </div>
                </div>

                <div class="deadline-card">
                    <div class="deadline-header">
                        <div class="deadline-task">UIF Submission</div>
                        <span class="status-pill pending">Pending</span>
                    </div>
                    <div class="deadline-date">Due: February 28, 2024</div>
                    <div class="deadline-countdown success">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="20 6 9 17 4 12"></polyline>
                        </svg>
                        <span>38 days remaining</span>
                    </div>
                </div>

                <div class="deadline-card">
                    <div class="deadline-header">
                        <div class="deadline-task">VAT Submission</div>
                        <span class="status-pill compliant">On Track</span>
                    </div>
                    <div class="deadline-date">Due: February 28, 2024</div>
                    <div class="deadline-countdown success">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="20 6 9 17 4 12"></polyline>
                        </svg>
                        <span>38 days remaining</span>
                    </div>
                </div>
            </div>

            <!-- RECOMMENDATIONS -->
            <div class="recommendations-section">
                <h3 class="recommendations-title">Strategic Recommendations</h3>
                <div class="recommendation-list">
                    <div class="recommendation-item">
                        <div class="recommendation-number">1</div>
                        <div class="recommendation-text">Submit overdue SDL payment immediately to avoid penalties and maintain regulatory compliance</div>
                    </div>
                    <div class="recommendation-item">
                        <div class="recommendation-number">2</div>
                        <div class="recommendation-text">Prepare PAYE submission documentation for February 7 deadline with enhanced review protocols</div>
                    </div>
                    <div class="recommendation-item">
                        <div class="recommendation-number">3</div>
                        <div class="recommendation-text">Conduct comprehensive UIF calculations audit to ensure accuracy and documentation completeness</div>
                    </div>
                    <div class="recommendation-item">
                        <div class="recommendation-number">4</div>
                        <div class="recommendation-text">Schedule mandatory tax compliance training for finance team to strengthen internal controls</div>
                    </div>
                </div>
            </div>

            <!-- SIGNATURE SECTION -->
            <div class="signature-section">
                <div class="section-header" style="border: none; padding: 0; margin-bottom: 20px;">
                    <h2 class="section-title">Report Authorization</h2>
                </div>

                <div class="signature-grid">
                    <div class="signature-block">
                        <div class="signature-line"></div>
                        <div class="signatory-name">Alvin Matewa</div>
                        <div class="signatory-title">Chief Financial Officer</div>
                        <div class="signatory-dept">Finance Department</div>
                    </div>
                    <div class="signature-block">
                        <div class="signature-line"></div>
                        <div class="signatory-name">Gaone Matewa</div>
                        <div class="signatory-title">Tax Compliance Manager</div>
                        <div class="signatory-dept">Finance Department</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- FOOTER -->
        <div class="report-footer">
            <div class="footer-text">
                Confidential | Tax Compliance Report Q1 2024
            </div>
            <div class="page-number">
                Page 1 of 1
            </div>
        </div>
    </div>
</body>
</html>