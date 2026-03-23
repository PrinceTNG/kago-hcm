<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Skills Development Report - Kago HC</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary: #1e40af;
            --primary-dark: #1e3a8a;
            --danger: #dc2626;
            --critical: #7c2d12;
            --warning: #d97706;
            --success: #059669;
            --info: #0891b2;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f7fa;
            line-height: 1.6;
            color: #1a1a1a;
        }

        .report-container {
            max-width: 1400px;
            margin: 0 auto;
            background: white;
        }

        /* Header */
        .report-header {
            background: linear-gradient(135deg, #7c2d12 0%, #9a3412 50%, #dc2626 100%);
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
            width: 500px;
            height: 500px;
            background: rgba(255, 255, 255, 0.05);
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
            margin-bottom: 30px;
        }

        .company-logo {
            font-size: 28px;
            font-weight: 800;
            letter-spacing: 2px;
        }

        .alert-badge {
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(10px);
            padding: 12px 24px;
            border-radius: 30px;
            border: 2px solid rgba(255, 255, 255, 0.3);
            font-size: 14px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .report-title {
            font-size: 48px;
            font-weight: 900;
            margin-bottom: 15px;
            line-height: 1.2;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .report-subtitle {
            font-size: 22px;
            opacity: 0.95;
            font-weight: 300;
            margin-bottom: 30px;
        }

        .report-meta {
            display: flex;
            gap: 40px;
            font-size: 14px;
            opacity: 0.9;
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* Critical Banner */
        .critical-banner {
            background: linear-gradient(135deg, #450a0a 0%, #7c2d12 100%);
            padding: 40px 80px;
            border-bottom: 5px solid #dc2626;
        }

        .banner-content {
            display: flex;
            align-items: center;
            gap: 30px;
            color: white;
        }

        .banner-icon {
            font-size: 60px;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.6; }
        }

        .banner-text h2 {
            font-size: 28px;
            margin-bottom: 10px;
            font-weight: 800;
        }

        .banner-stats {
            display: flex;
            gap: 40px;
            margin-top: 20px;
        }

        .stat-item {
            text-align: center;
            padding: 15px 25px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            backdrop-filter: blur(10px);
        }

        .stat-value {
            font-size: 32px;
            font-weight: 900;
            margin-bottom: 5px;
        }

        .stat-label {
            font-size: 12px;
            opacity: 0.9;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        /* Section Styles */
        .content-section {
            padding: 60px 80px;
        }

        .section-alt {
            background: #fafbfc;
        }

        .section-title {
            font-size: 32px;
            font-weight: 700;
            color: var(--primary-dark);
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .section-subtitle {
            font-size: 16px;
            color: #64748b;
            margin-bottom: 40px;
        }

        /* Alert Cards */
        .alerts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 25px;
            margin: 30px 0;
        }

        .alert-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.08);
            border-top: 5px solid var(--danger);
            position: relative;
        }

        .alert-severity {
            position: absolute;
            top: 15px;
            right: 15px;
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .severity-critical {
            background: #7c2d12;
            color: white;
        }

        .severity-high {
            background: #dc2626;
            color: white;
        }

        .alert-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
        }

        .alert-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, rgba(220, 38, 38, 0.1), rgba(124, 45, 18, 0.1));
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            color: var(--danger);
        }

        .alert-title {
            font-size: 18px;
            font-weight: 700;
            color: var(--primary-dark);
        }

        .alert-details {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-top: 20px;
        }

        .detail-box {
            background: #f8fafc;
            padding: 12px;
            border-radius: 8px;
        }

        .detail-label {
            font-size: 11px;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 5px;
        }

        .detail-value {
            font-size: 16px;
            font-weight: 700;
            color: var(--primary-dark);
        }

        .penalty-amount {
            font-size: 20px;
            font-weight: 800;
            color: var(--danger);
        }

        /* Compliance Table */
        .compliance-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 2px 15px rgba(0,0,0,0.08);
        }

        .compliance-table thead {
            background: linear-gradient(135deg, #1e3a8a, #1e40af);
            color: white;
        }

        .compliance-table th {
            padding: 18px;
            text-align: left;
            font-weight: 600;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .compliance-table td {
            padding: 20px 18px;
            border-bottom: 1px solid #e2e8f0;
        }

        .compliance-table tbody tr:hover {
            background: #f8fafc;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .status-compliant {
            background: rgba(5, 150, 105, 0.1);
            color: var(--success);
        }

        .status-non-compliant {
            background: rgba(220, 38, 38, 0.1);
            color: var(--danger);
        }

        .progress-wrapper {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .score-number {
            font-size: 20px;
            font-weight: 800;
            min-width: 50px;
        }

        .progress-bar {
            flex: 1;
            height: 10px;
            background: #e2e8f0;
            border-radius: 10px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            border-radius: 10px;
            transition: width 1s ease;
        }

        /* Metrics Grid */
        .metrics-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 25px;
            margin: 30px 0;
        }

        .metric-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.08);
            border: 1px solid #e2e8f0;
        }

        .metric-label {
            font-size: 14px;
            color: #64748b;
            margin-bottom: 15px;
            font-weight: 600;
        }

        .metric-values {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .metric-current {
            font-size: 36px;
            font-weight: 900;
        }

        .metric-target {
            text-align: right;
        }

        .target-label {
            font-size: 12px;
            color: #64748b;
            margin-bottom: 3px;
        }

        .target-value {
            font-size: 18px;
            font-weight: 700;
            color: var(--primary-dark);
        }

        .metric-status {
            text-align: center;
            margin-top: 15px;
        }

        /* Impact Section */
        .impact-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 25px;
            padding: 40px;
            background: linear-gradient(135deg, rgba(124, 45, 18, 0.05), rgba(220, 38, 38, 0.05));
            border-radius: 16px;
            border: 2px solid rgba(220, 38, 38, 0.2);
        }

        .impact-card {
            background: white;
            padding: 30px 25px;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        }

        .impact-label {
            font-size: 13px;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 12px;
        }

        .impact-value {
            font-size: 32px;
            font-weight: 900;
            color: var(--danger);
        }

        /* Recovery Plan */
        .recovery-plan {
            background: linear-gradient(135deg, rgba(220, 38, 38, 0.08), rgba(239, 68, 68, 0.08));
            padding: 40px;
            border-radius: 16px;
            border: 3px solid var(--danger);
        }

        .plan-header {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid rgba(220, 38, 38, 0.2);
        }

        .plan-icon {
            font-size: 48px;
            color: var(--danger);
        }

        .plan-title {
            font-size: 28px;
            font-weight: 800;
            color: var(--danger);
        }

        .action-list {
            display: grid;
            gap: 20px;
        }

        .action-item {
            background: white;
            padding: 25px;
            border-radius: 12px;
            border-left: 5px solid var(--danger);
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: flex;
            gap: 20px;
        }

        .action-number {
            flex-shrink: 0;
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: var(--danger);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            font-weight: 900;
        }

        .action-content {
            flex: 1;
        }

        .action-title {
            font-size: 18px;
            font-weight: 700;
            color: var(--primary-dark);
            margin-bottom: 10px;
        }

        .action-meta {
            display: flex;
            gap: 25px;
            font-size: 13px;
            color: #64748b;
            flex-wrap: wrap;
        }

        .meta-tag {
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        /* Footer */
        .report-footer {
            background: #1a1a1a;
            color: white;
            padding: 50px 80px;
        }

        .footer-content {
            max-width: 1000px;
            margin: 0 auto;
            text-align: center;
        }

        .signatures-section {
            background: white;
            padding: 60px 80px;
            border-top: 3px solid var(--primary);
        }

        .signatures-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 40px;
            margin-top: 40px;
        }

        .signature-box {
            text-align: center;
            padding: 30px;
            background: #fafbfc;
            border-radius: 12px;
            border: 2px solid #e2e8f0;
        }

        .signature-line {
            border-bottom: 2px solid var(--primary-dark);
            height: 60px;
            margin-bottom: 15px;
            display: flex;
            align-items: flex-end;
            justify-content: center;
        }

        .signature-name {
            font-size: 18px;
            font-weight: 700;
            color: var(--primary-dark);
            margin-bottom: 5px;
        }

        .signature-title {
            font-size: 14px;
            color: #64748b;
        }

        .print-button {
            position: fixed;
            bottom: 30px;
            right: 30px;
            background: var(--danger);
            color: white;
            border: none;
            padding: 15px 30px;
            border-radius: 50px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            box-shadow: 0 4px 15px rgba(220, 38, 38, 0.4);
            transition: all 0.3s;
            z-index: 1000;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .print-button:hover {
            background: var(--critical);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(124, 45, 18, 0.5);
        }

        @media print {
            .print-button {
                display: none;
            }
        }

        @media (max-width: 1200px) {
            .report-header, .critical-banner, .content-section,
            .signatures-section, .report-footer {
                padding: 40px;
            }
        }

        @media (max-width: 768px) {
            .report-header, .critical-banner, .content-section,
            .signatures-section, .report-footer {
                padding: 30px 20px;
            }

            .report-title {
                font-size: 32px;
            }

            .alerts-grid, .metrics-grid {
                grid-template-columns: 1fr;
            }

            .banner-content {
                flex-direction: column;
                text-align: center;
            }

            .banner-stats {
                flex-direction: column;
                gap: 15px;
            }
        }
    </style>
</head>
<body>
    <button class="print-button" onclick="window.print()">
        <i class="bi bi-printer-fill"></i> Print Report
    </button>

    <div class="report-container">
        <!-- Header -->
        <div class="report-header">
            <div class="header-content">
                <div class="company-info">
                    <div class="company-logo">KAGO HC</div>
                    <div class="alert-badge">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                        CRITICAL COMPLIANCE ALERT
                    </div>
                </div>
                <h1 class="report-title">Skills Development Report</h1>
                <p class="report-subtitle">SDL Compliance & Training Program Analysis</p>
                <div class="report-meta">
                    <div class="meta-item">
                        <i class="bi bi-calendar3"></i>
                        <span><strong>Period:</strong> Q1 2024</span>
                    </div>
                    <div class="meta-item">
                        <i class="bi bi-file-text"></i>
                        <span><strong>Report ID:</strong> CR-SD-20240120</span>
                    </div>
                    <div class="meta-item">
                        <i class="bi bi-building"></i>
                        <span><strong>Department:</strong> HR & Learning</span>
                    </div>
                    <div class="meta-item">
                        <i class="bi bi-person-badge"></i>
                        <span><strong>For:</strong> Board of Directors</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Critical Banner -->
        <div class="critical-banner">
            <div class="banner-content">
                <div class="banner-icon">
                    <i class="bi bi-exclamation-octagon-fill"></i>
                </div>
                <div style="flex: 1;">
                    <h2>CRITICAL COMPLIANCE FAILURE IDENTIFIED</h2>
                    <p style="font-size: 16px; opacity: 0.95; margin-bottom: 0;">
                        Skills Development Levy (SDL) requirements not met. Immediate intervention required to avoid penalties and achieve compliance.
                    </p>
                    <div class="banner-stats">
                        <div class="stat-item">
                            <div class="stat-value">45%</div>
                            <div class="stat-label">SDL Compliance</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-value">R 280K</div>
                            <div class="stat-label">Potential Penalties</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-value">11 Days</div>
                            <div class="stat-label">Overdue</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-value">Critical</div>
                            <div class="stat-label">Risk Level</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Critical Alerts Section -->
        <div class="content-section">
            <h2 class="section-title">
                <i class="bi bi-bell-fill"></i>
                Critical Compliance Alerts
            </h2>
            <p class="section-subtitle">Immediate action required on the following non-compliance issues</p>

            <div class="alerts-grid">
                <div class="alert-card">
                    <div class="alert-severity severity-critical">Critical</div>
                    <div class="alert-header">
                        <div class="alert-icon">
                            <i class="bi bi-file-earmark-excel"></i>
                        </div>
                        <div class="alert-title">SDL Submission Overdue</div>
                    </div>
                    <p style="color: #64748b; margin-bottom: 20px;">
                        Monthly Skills Development Levy returns have not been submitted to SARS for the past 3 months.
                    </p>
                    <div class="alert-details">
                        <div class="detail-box">
                            <div class="detail-label">Due Date</div>
                            <div class="detail-value">Jan 31, 2024</div>
                        </div>
                        <div class="detail-box">
                            <div class="detail-label">Days Overdue</div>
                            <div class="detail-value" style="color: var(--danger);">10 Days</div>
                        </div>
                        <div class="detail-box" style="grid-column: 1 / -1;">
                            <div class="detail-label">Potential Penalty</div>
                            <div class="penalty-amount">R 85,000</div>
                        </div>
                    </div>
                </div>

                <div class="alert-card">
                    <div class="alert-severity severity-critical">Critical</div>
                    <div class="alert-header">
                        <div class="alert-icon">
                            <i class="bi bi-clipboard-x"></i>
                        </div>
                        <div class="alert-title">WSP/ATR Not Submitted</div>
                    </div>
                    <p style="color: #64748b; margin-bottom: 20px;">
                        Workplace Skills Plan and Annual Training Report submission deadline has passed.
                    </p>
                    <div class="alert-details">
                        <div class="detail-box">
                            <div class="detail-label">Due Date</div>
                            <div class="detail-value">Jan 30, 2024</div>
                        </div>
                        <div class="detail-box">
                            <div class="detail-label">Days Overdue</div>
                            <div class="detail-value" style="color: var(--danger);">11 Days</div>
                        </div>
                        <div class="detail-box" style="grid-column: 1 / -1;">
                            <div class="detail-label">Potential Penalty</div>
                            <div class="penalty-amount">R 120,000</div>
                        </div>
                    </div>
                </div>

                <div class="alert-card" style="border-top-color: #d97706;">
                    <div class="alert-severity severity-high">High</div>
                    <div class="alert-header">
                        <div class="alert-icon" style="background: linear-gradient(135deg, rgba(217, 119, 6, 0.1), rgba(245, 158, 11, 0.1)); color: #d97706;">
                            <i class="bi bi-cash-stack"></i>
                        </div>
                        <div class="alert-title">Insufficient Training Spend</div>
                    </div>
                    <p style="color: #64748b; margin-bottom: 20px;">
                        Training expenditure is below the minimum 6% of payroll threshold required for B-BBEE compliance.
                    </p>
                    <div class="alert-details">
                        <div class="detail-box">
                            <div class="detail-label">Due Date</div>
                            <div class="detail-value">Mar 31, 2024</div>
                        </div>
                        <div class="detail-box">
                            <div class="detail-label">Status</div>
                            <div class="detail-value" style="color: #d97706;">Pending</div>
                        </div>
                        <div class="detail-box" style="grid-column: 1 / -1;">
                            <div class="detail-label">Potential Penalty</div>
                            <div class="penalty-amount">R 75,000</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Compliance Status Table -->
        <div class="content-section section-alt">
            <h2 class="section-title">
                <i class="bi bi-clipboard-data"></i>
                Skills Development Compliance Status
            </h2>
            <p class="section-subtitle">Detailed breakdown of compliance requirements and current performance</p>

            <table class="compliance-table">
                <thead>
                    <tr>
                        <th>Compliance Requirement</th>
                        <th>Status</th>
                        <th>Score</th>
                        <th>Details</th>
                        <th>Deadline</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td style="font-weight: 700; color: var(--primary-dark);">SDL Payments</td>
                        <td>
                            <span class="status-badge status-non-compliant">
                                <i class="bi bi-x-circle-fill"></i>
                                Non-Compliant
                            </span>
                        </td>
                        <td>
                            <div class="progress-wrapper">
                                <div class="score-number" style="color: var(--danger);">40%</div>
                                <div class="progress-bar">
                                    <div class="progress-fill" style="width: 40%; background: var(--danger);"></div>
                                </div>
                            </div>
                        </td>
                        <td style="color: #64748b;">3 months of payments outstanding</td>
                        <td style="font-weight: 600;">Monthly</td>
                        <td>
                            <span style="padding: 5px 12px; background: rgba(220, 38, 38, 0.1); color: var(--danger); 
                                       border-radius: 20px; font-size: 11px; font-weight: 700; text-transform: uppercase;">
                                Urgent Action
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <td style="font-weight: 700; color: var(--primary-dark);">WSP Submission</td>
                        <td>
                            <span class="status-badge status-non-compliant">
                                <i class="bi bi-x-circle-fill"></i>
                                Non-Compliant
                            </span>
                        </td>
                        <td>
                            <div class="progress-wrapper">
                                <div class="score-number" style="color: var(--danger);">0%</div>
                                <div class="progress-bar">
                                    <div class="progress-fill" style="width: 0%; background: var(--danger);"></div>
                                </div>
                            </div>
                        </td>
                        <td style="color: #64748b;">Annual Training Report overdue</td>
                        <td style="font-weight: 600; color: var(--danger);">Jan 30, 2024</td>
                        <td>
                            <span style="padding: 5px 12px; background: rgba(220, 38, 38, 0.1); color: var(--danger); 
                                       border-radius: 20px; font-size: 11px; font-weight: 700; text-transform: uppercase;">
                                Urgent Action
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <td style="font-weight: 700; color: var(--primary-dark);">Training Spend (6% of payroll)</td>
                        <td>
                            <span class="status-badge status-non-compliant">
                                <i class="bi bi-x-circle-fill"></i>
                                Non-Compliant
                            </span>
                        </td>
                        <td>
                            <div class="progress-wrapper">
                                <div class="score-number" style="color: #d97706;">55%</div>
                                <div class="progress-bar">
                                    <div class="progress-fill" style="width: 55%; background: #d97706;"></div>
                                </div>
                            </div>
                        </td>
                        <td style="color: #64748b;">Only 3.3% of payroll spent on training</td>
                        <td style="font-weight: 600;">Mar 31, 2024</td>
                        <td>
                            <span style="padding: 5px 12px; background: rgba(217, 119, 6, 0.1); color: #d97706; 
                                       border-radius: 20px; font-size: 11px; font-weight: 700; text-transform: uppercase;">
                                High Priority
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <td style="font-weight: 700; color: var(--primary-dark);">PIVOTAL Training</td>
                        <td>
                            <span class="status-badge status-non-compliant">
                                <i class="bi bi-x-circle-fill"></i>
                                Non-Compliant
                            </span>
                        </td>
                        <td>
                            <div class="progress-wrapper">
                                <div class="score-number" style="color: var(--danger);">30%</div>
                                <div class="progress-bar">
                                    <div class="progress-fill" style="width: 30%; background: var(--danger);"></div>
                                </div>
                            </div>
                        </td>
                        <td style="color: #64748b;">Insufficient professional training programs</td>
                        <td style="font-weight: 600;">Mar 31, 2024</td>
                        <td>
                            <span style="padding: 5px 12px; background: rgba(220, 38, 38, 0.1); color: var(--danger); 
                                       border-radius: 20px; font-size: 11px; font-weight: 700; text-transform: uppercase;">
                                Urgent Action
                            </span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Financial Impact -->
        <div class="content-section">
            <h2 class="section-title">
                <i class="bi bi-cash-coin"></i>
                Financial Impact Analysis
            </h2>
            <p class="section-subtitle">Quantified impact of non-compliance on organizational finances and B-BBEE status</p>

            <div class="impact-grid">
                <div class="impact-card">
                    <div class="impact-label">SDL Arrears</div>
                    <div class="impact-value">R 180K</div>
                </div>
                <div class="impact-card">
                    <div class="impact-label">Potential Penalties</div>
                    <div class="impact-value">R 280K</div>
                </div>
                <div class="impact-card">
                    <div class="impact-label">Training Budget Shortfall</div>
                    <div class="impact-value">R 420K</div>
                </div>
                <div class="impact-card">
                    <div class="impact-label">B-BBEE Points Lost</div>
                    <div class="impact-value">18 pts</div>
                </div>
                <div class="impact-card">
                    <div class="impact-label">Estimated Level Drop</div>
                    <div class="impact-value" style="font-size: 20px;">Level 3 → 5</div>
                </div>
            </div>
        </div>

        <!-- Training Performance Metrics -->
        <div class="content-section section-alt">
            <h2 class="section-title">
                <i class="bi bi-graph-down"></i>
                Training Performance Metrics
            </h2>
            <p class="section-subtitle">Current training statistics compared to industry targets and compliance requirements</p>

            <div class="metrics-grid">
                <div class="metric-card">
                    <div class="metric-label">Employees Trained</div>
                    <div class="metric-values">
                        <div class="metric-current" style="color: var(--danger);">35%</div>
                        <div class="metric-target">
                            <div class="target-label">Target</div>
                            <div class="target-value">70%</div>
                        </div>
                    </div>
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: 50%; background: var(--danger);"></div>
                    </div>
                    <div class="metric-status">
                        <span class="status-badge status-non-compliant">
                            <i class="bi bi-arrow-down-circle"></i>
                            Below Target
                        </span>
                    </div>
                </div>

                <div class="metric-card">
                    <div class="metric-label">Training Hours/Employee</div>
                    <div class="metric-values">
                        <div class="metric-current" style="color: var(--danger);">8.5</div>
                        <div class="metric-target">
                            <div class="target-label">Target</div>
                            <div class="target-value">20</div>
                        </div>
                    </div>
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: 42.5%; background: var(--danger);"></div>
                    </div>
                    <div class="metric-status">
                        <span class="status-badge status-non-compliant">
                            <i class="bi bi-arrow-down-circle"></i>
                            Below Target
                        </span>
                    </div>
                </div>

                <div class="metric-card">
                    <div class="metric-label">Black Trainees</div>
                    <div class="metric-values">
                        <div class="metric-current" style="color: var(--danger);">42%</div>
                        <div class="metric-target">
                            <div class="target-label">Target</div>
                            <div class="target-value">85%</div>
                        </div>
                    </div>
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: 49.4%; background: var(--danger);"></div>
                    </div>
                    <div class="metric-status">
                        <span class="status-badge status-non-compliant">
                            <i class="bi bi-arrow-down-circle"></i>
                            Below Target
                        </span>
                    </div>
                </div>

                <div class="metric-card">
                    <div class="metric-label">Women Trainees</div>
                    <div class="metric-values">
                        <div class="metric-current" style="color: var(--danger);">38%</div>
                        <div class="metric-target">
                            <div class="target-label">Target</div>
                            <div class="target-value">50%</div>
                        </div>
                    </div>
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: 76%; background: #d97706;"></div>
                    </div>
                    <div class="metric-status">
                        <span class="status-badge status-non-compliant">
                            <i class="bi bi-arrow-down-circle"></i>
                            Below Target
                        </span>
                    </div>
                </div>

                <div class="metric-card">
                    <div class="metric-label">Disability Training</div>
                    <div class="metric-values">
                        <div class="metric-current" style="color: var(--danger);">0.5%</div>
                        <div class="metric-target">
                            <div class="target-label">Target</div>
                            <div class="target-value">3%</div>
                        </div>
                    </div>
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: 16.7%; background: var(--danger);"></div>
                    </div>
                    <div class="metric-status">
                        <span class="status-badge status-non-compliant">
                            <i class="bi bi-arrow-down-circle"></i>
                            Critical Gap
                        </span>
                    </div>
                </div>

                <div class="metric-card">
                    <div class="metric-label">Youth Employment</div>
                    <div class="metric-values">
                        <div class="metric-current" style="color: #d97706;">28%</div>
                        <div class="metric-target">
                            <div class="target-label">Target</div>
                            <div class="target-value">35%</div>
                        </div>
                    </div>
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: 80%; background: #d97706;"></div>
                    </div>
                    <div class="metric-status">
                        <span class="status-badge" style="background: rgba(217, 119, 6, 0.1); color: #d97706;">
                            <i class="bi bi-exclamation-circle"></i>
                            Needs Improvement
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Emergency Recovery Plan -->
        <div class="content-section">
            <div class="recovery-plan">
                <div class="plan-header">
                    <div class="plan-icon">
                        <i class="bi bi-activity"></i>
                    </div>
                    <div>
                        <div class="plan-title">EMERGENCY RECOVERY PLAN</div>
                        <p style="color: #64748b; margin: 5px 0 0 0; font-size: 16px;">
                            Immediate actions required to rectify compliance failures and avoid penalties
                        </p>
                    </div>
                </div>

                <div class="action-list">
                    <div class="action-item">
                        <div class="action-number">1</div>
                        <div class="action-content">
                            <div class="action-title">Immediate SDL Payment Arrangement with SARS</div>
                            <p style="color: #64748b; margin: 8px 0;">
                                Negotiate payment plan for R 180,000 arrears and submit outstanding returns immediately to avoid further penalties.
                            </p>
                            <div class="action-meta">
                                <div class="meta-tag">
                                    <i class="bi bi-clock-fill"></i>
                                    <strong>Timeline:</strong> 7 DAYS
                                </div>
                                <div class="meta-tag">
                                    <i class="bi bi-person-fill"></i>
                                    <strong>Owner:</strong> CEO
                                </div>
                                <div class="meta-tag">
                                    <i class="bi bi-flag-fill"></i>
                                    <strong>Priority:</strong> CRITICAL
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="action-item">
                        <div class="action-number">2</div>
                        <div class="action-content">
                            <div class="action-title">Emergency WSP/ATR Submission within 7 Days</div>
                            <p style="color: #64748b; margin: 8px 0;">
                                Compile and submit Workplace Skills Plan and Annual Training Report to the relevant SETA to minimize penalties.
                            </p>
                            <div class="action-meta">
                                <div class="meta-tag">
                                    <i class="bi bi-clock-fill"></i>
                                    <strong>Timeline:</strong> 7 DAYS
                                </div>
                                <div class="meta-tag">
                                    <i class="bi bi-person-fill"></i>
                                    <strong>Owner:</strong> CEO
                                </div>
                                <div class="meta-tag">
                                    <i class="bi bi-flag-fill"></i>
                                    <strong>Priority:</strong> CRITICAL
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="action-item">
                        <div class="action-number">3</div>
                        <div class="action-content">
                            <div class="action-title">Allocate Additional R 500K Training Budget</div>
                            <p style="color: #64748b; margin: 8px 0;">
                                Increase training budget allocation to meet minimum 6% of payroll requirement and close compliance gap.
                            </p>
                            <div class="action-meta">
                                <div class="meta-tag">
                                    <i class="bi bi-clock-fill"></i>
                                    <strong>Timeline:</strong> 30 DAYS
                                </div>
                                <div class="meta-tag">
                                    <i class="bi bi-person-fill"></i>
                                    <strong>Owner:</strong> HR Director
                                </div>
                                <div class="meta-tag">
                                    <i class="bi bi-flag-fill"></i>
                                    <strong>Priority:</strong> CRITICAL
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="action-item">
                        <div class="action-number">4</div>
                        <div class="action-content">
                            <div class="action-title">Implement Mandatory Training Compliance System</div>
                            <p style="color: #64748b; margin: 8px 0;">
                                Deploy automated tracking system to monitor training hours, compliance deadlines, and SDL payment schedules.
                            </p>
                            <div class="action-meta">
                                <div class="meta-tag">
                                    <i class="bi bi-clock-fill"></i>
                                    <strong>Timeline:</strong> 30 DAYS
                                </div>
                                <div class="meta-tag">
                                    <i class="bi bi-person-fill"></i>
                                    <strong>Owner:</strong> Compliance Manager
                                </div>
                                <div class="meta-tag">
                                    <i class="bi bi-flag-fill"></i>
                                    <strong>Priority:</strong> HIGH
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="action-item">
                        <div class="action-number">5</div>
                        <div class="action-content">
                            <div class="action-title">Appoint Dedicated Skills Development Facilitator</div>
                            <p style="color: #64748b; margin: 8px 0;">
                                Recruit full-time SDF to manage compliance, SETA relationships, and continuous training program development.
                            </p>
                            <div class="action-meta">
                                <div class="meta-tag">
                                    <i class="bi bi-clock-fill"></i>
                                    <strong>Timeline:</strong> 90 DAYS
                                </div>
                                <div class="meta-tag">
                                    <i class="bi bi-person-fill"></i>
                                    <strong>Owner:</strong> Compliance Manager
                                </div>
                                <div class="meta-tag">
                                    <i class="bi bi-flag-fill"></i>
                                    <strong>Priority:</strong> HIGH
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recommendations -->
        <div class="content-section section-alt">
            <h2 class="section-title">
                <i class="bi bi-lightbulb-fill"></i>
                Strategic Recommendations
            </h2>
            <p class="section-subtitle">Long-term strategies to ensure sustainable compliance and skills development excellence</p>

            <div style="display: grid; gap: 20px; margin-top: 30px;">
                <div style="background: white; padding: 30px; border-radius: 12px; border-left: 5px solid var(--primary); box-shadow: 0 2px 10px rgba(0,0,0,0.05);">
                    <h3 style="font-size: 20px; font-weight: 700; color: var(--primary-dark); margin-bottom: 15px; display: flex; align-items: center; gap: 10px;">
                        <i class="bi bi-calendar-check"></i>
                        Establish Quarterly Compliance Review Process
                    </h3>
                    <p style="color: #64748b; line-height: 1.8;">
                        Implement mandatory quarterly audits of all SDL and training compliance requirements. Establish early warning system for upcoming deadlines and automated reminders for key stakeholders.
                    </p>
                </div>

                <div style="background: white; padding: 30px; border-radius: 12px; border-left: 5px solid var(--success); box-shadow: 0 2px 10px rgba(0,0,0,0.05);">
                    <h3 style="font-size: 20px; font-weight: 700; color: var(--primary-dark); margin-bottom: 15px; display: flex; align-items: center; gap: 10px;">
                        <i class="bi bi-people"></i>
                        Develop Comprehensive Training Strategy
                    </h3>
                    <p style="color: #64748b; line-height: 1.8;">
                        Create annual training roadmap aligned with business objectives and compliance requirements. Focus on PIVOTAL programs, learnerships, and apprenticeships to maximize B-BBEE points.
                    </p>
                </div>

                <div style="background: white; padding: 30px; border-radius: 12px; border-left: 5px solid var(--info); box-shadow: 0 2px 10px rgba(0,0,0,0.05);">
                    <h3 style="font-size: 20px; font-weight: 700; color: var(--primary-dark); margin-bottom: 15px; display: flex; align-items: center; gap: 10px;">
                        <i class="bi bi-graph-up-arrow"></i>
                        Increase Training Budget Allocation
                    </h3>
                    <p style="color: #64748b; line-height: 1.8;">
                        Commit to minimum 6% of payroll for training expenditure, with phased increases to 8% over 24 months. Prioritize historically disadvantaged groups and disability inclusion programs.
                    </p>
                </div>

                <div style="background: white; padding: 30px; border-radius: 12px; border-left: 5px solid #d97706; box-shadow: 0 2px 10px rgba(0,0,0,0.05);">
                    <h3 style="font-size: 20px; font-weight: 700; color: var(--primary-dark); margin-bottom: 15px; display: flex; align-items: center; gap: 10px;">
                        <i class="bi bi-hand-thumbs-up"></i>
                        Strengthen SETA Relationship
                    </h3>
                    <p style="color: #64748b; line-height: 1.8;">
                        Engage proactively with relevant SETA to access discretionary grants, training support, and compliance guidance. Schedule bi-annual meetings to ensure alignment with sector priorities.
                    </p>
                </div>
            </div>
        </div>

        <!-- Signatures Section -->
        <div class="signatures-section">
            <h2 class="section-title">
                <i class="bi bi-pen"></i>
                Report Authorization
            </h2>
            <p class="section-subtitle">This report has been reviewed and approved by the following executives</p>

            <div class="signatures-grid">
                <div class="signature-box">
                    
                    <div class="signature-name">Alvin Matewa</div>
                    <div class="signature-title">Chief Executive Officer</div>
                    <div style="font-size: 12px; color: #64748b; margin-top: 8px;">Executive Management</div>
                    <div style="font-size: 11px; color: #059669; margin-top: 8px; font-weight: 600;">
                        <i class="bi bi-check-circle-fill"></i> Emergency approval granted
                    </div>
                </div>

                <div class="signature-box">
                    
                    <div class="signature-name">Gaone Matewa</div>
                    <div class="signature-title">HR Director</div>
                    <div style="font-size: 12px; color: #64748b; margin-top: 8px;">Human Resources</div>
                    <div style="font-size: 11px; color: #059669; margin-top: 8px; font-weight: 600;">
                        <i class="bi bi-check-circle-fill"></i> Recovery plan owner
                    </div>
                </div>

                <div class="signature-box">
                    
                    <div class="signature-name">Lunga Mthethwa</div>
                    <div class="signature-title">Skills Development Facilitator</div>
                    <div style="font-size: 12px; color: #64748b; margin-top: 8px;">Learning & Development</div>
                    <div style="font-size: 11px; color: #059669; margin-top: 8px; font-weight: 600;">
                        <i class="bi bi-check-circle-fill"></i> Implementation lead
                    </div>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="report-footer">
            <div class="footer-content">
                <div style="font-size: 28px; font-weight: 800; margin-bottom: 20px; letter-spacing: 2px;">
                    KAGO HC
                </div>
                <p style="font-size: 16px; opacity: 0.9; line-height: 1.8; margin-bottom: 30px;">
                    This Skills Development Report highlights critical compliance failures requiring immediate executive intervention. The recovery plan outlined must be implemented urgently to avoid significant financial penalties and B-BBEE level downgrade.
                </p>
                <div style="padding-top: 30px; border-top: 1px solid rgba(255,255,255,0.2); font-size: 14px; opacity: 0.8;">
                    <p><strong>Report Generated:</strong> January 20, 2026 | <strong>Period:</strong> Q1 2024</p>
                    <p style="margin-top: 10px;"><strong>For inquiries contact:</strong> compliance@kagohc.co.za | +27 21 555 0100</p>
                    <p style="margin-top: 15px; font-size: 12px;">
                        © 2026 Kago HC Management System. All rights reserved. | This document is confidential and for internal use only.
                    </p>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Animate progress bars on load
        window.addEventListener('load', function() {
            const progressBars = document.querySelectorAll('.progress-fill');
            progressBars.forEach((bar, index) => {
                const width = bar.style.width;
                bar.style.width = '0';
                setTimeout(() => {
                    bar.style.width = width;
                }, index * 100);
            });
        });

        // Disable transitions for print
        window.addEventListener('beforeprint', function() {
            document.querySelectorAll('.progress-fill').forEach(bar => {
                bar.style.transition = 'none';
            });
        });

        window.addEventListener('afterprint', function() {
            document.querySelectorAll('.progress-fill').forEach(bar => {
                bar.style.transition = 'width 1s ease';
            });
        });
    </script>
</body>
</html>
                            </div>
                        </td>
                        <td style="color: #64748b;">Workplace Skills Plan not submitted</td>
                        <td style="font-weight: 600; color: var(--danger);">Jan 30, 2024</td>
                        <td>
                            <span style="padding: 5px 12px; background: rgba(220, 38, 38, 0.1); color: var(--danger); 
                                       border-radius: 20px; font-size: 11px; font-weight: 700; text-transform: uppercase;">
                                Urgent Action
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <td style="font-weight: 700; color: var(--primary-dark);">ATR Submission</td>
                        <td>
                            <span class="status-badge status-non-compliant">
                                <i class="bi bi-x-circle-fill"></i>
                                Non-Compliant
                            </span>
                        </td>
                        <td>
                            <div class="progress-wrapper">
                                <div class="score-number" style="color: var(--danger);">0%</div>
                                <div class="progress-bar">
                                    <div class="progress-fill" style="width: 0%; background: var(--danger);"></div>
                                </div>