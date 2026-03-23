<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POPIA Compliance Report | Q1 2024</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Lora:wght@600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --sa-navy: #003366;
            --sa-blue: #0066cc;
            --sa-green: #008751;
            --sa-gold: #ffc72c;
            --sa-red: #de3831;
            --emerald: #10b981;
            --amber: #f59e0b;
            --slate: #e74c3c;
            --charcoal: #1e293b;
            --smoke: #f1f5f9;
            --cloud: #f8fafc;
            --steel: #475569;
            --silver: #cbd5e1;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: linear-gradient(135deg, #0f2027 0%, #203a43 50%, #2c5364 100%);
            padding: 0;
            color: var(--charcoal);
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
        }

        .report-wrapper {
            max-width: 1400px;
            margin: 0 auto;
            background: white;
        }

        /* HERO COVER */
        .hero-cover {
            position: relative;
            background: linear-gradient(135deg, var(--sa-navy) 0%, #004080 100%);
            color: white;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .hero-cover::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 60%;
            height: 100%;
            background: 
                radial-gradient(circle at 20% 50%, rgba(0, 102, 204, 0.3) 0%, transparent 50%),
                radial-gradient(circle at 80% 80%, rgba(255, 199, 44, 0.15) 0%, transparent 50%);
        }

        .hero-cover::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 300px;
            background: linear-gradient(to top, rgba(0, 0, 0, 0.2), transparent);
        }

        .cover-header {
            padding: 60px 80px 40px;
            position: relative;
            z-index: 2;
        }

        .logo-section {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 40px;
        }

        .company-logo {
            font-size: 32px;
            font-weight: 900;
            letter-spacing: -1px;
            color: var(--sa-gold);
        }

        .report-badge {
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(10px);
            padding: 12px 24px;
            border-radius: 30px;
            font-size: 13px;
            font-weight: 600;
            letter-spacing: 1px;
            text-transform: uppercase;
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .cover-content {
            padding: 80px 80px 60px;
            position: relative;
            z-index: 2;
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .cover-eyebrow {
            font-size: 16px;
            font-weight: 600;
            letter-spacing: 3px;
            text-transform: uppercase;
            color: var(--sa-gold);
            margin-bottom: 20px;
            opacity: 0.95;
        }

        .cover-title {
            font-family: 'Lora', serif;
            font-size: 72px;
            font-weight: 700;
            line-height: 1.1;
            margin-bottom: 30px;
            letter-spacing: -2px;
        }

        .cover-subtitle {
            font-size: 28px;
            font-weight: 300;
            opacity: 0.9;
            margin-bottom: 50px;
            max-width: 700px;
        }

        .compliance-score-hero {
            display: inline-flex;
            align-items: center;
            gap: 30px;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            padding: 30px 50px;
            border-radius: 20px;
            border: 2px solid rgba(255, 255, 255, 0.2);
            margin-bottom: 60px;
        }

        .score-circle {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--sa-green) 0%, var(--emerald) 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            box-shadow: 0 10px 30px rgba(16, 185, 129, 0.3);
        }

        .score-number {
            font-size: 42px;
            font-weight: 900;
            line-height: 1;
        }

        .score-label {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 1px;
            opacity: 0.9;
        }

        .score-description {
            flex: 1;
        }

        .score-description h3 {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .score-description p {
            font-size: 15px;
            opacity: 0.85;
        }

        .cover-meta {
            padding: 40px 80px;
            background: rgba(0, 0, 0, 0.3);
            backdrop-filter: blur(10px);
            border-top: 1px solid rgba(255, 255, 255, 0.15);
            position: relative;
            z-index: 2;
        }

        .meta-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 40px;
        }

        .meta-item {
            padding: 15px 0;
        }

        .meta-label {
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            opacity: 0.7;
            margin-bottom: 8px;
        }

        .meta-value {
            font-size: 18px;
            font-weight: 700;
        }

        /* MAIN CONTENT */
        .main-content {
            padding: 80px;
        }

        .section {
            margin-bottom: 80px;
        }

        .section-header {
            margin-bottom: 50px;
            padding-bottom: 30px;
            border-bottom: 3px solid var(--sa-gold);
            position: relative;
        }

        .section-header::after {
            content: '';
            position: absolute;
            bottom: -3px;
            left: 0;
            width: 120px;
            height: 3px;
            background: var(--sa-blue);
        }

        .section-number {
            font-size: 14px;
            font-weight: 700;
            color: var(--sa-blue);
            letter-spacing: 2px;
            text-transform: uppercase;
            margin-bottom: 15px;
        }

        .section-title {
            font-family: 'Lora', serif;
            font-size: 42px;
            font-weight: 700;
            color: var(--sa-navy);
            margin-bottom: 15px;
        }

        .section-description {
            font-size: 18px;
            color: var(--steel);
            max-width: 800px;
        }

        /* EXECUTIVE SUMMARY */
        .exec-summary-box {
            background: linear-gradient(135deg, var(--cloud) 0%, #e0f2fe 100%);
            border-left: 6px solid var(--sa-blue);
            padding: 50px 60px;
            border-radius: 16px;
            margin-bottom: 50px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
        }

        .summary-text {
            font-size: 20px;
            line-height: 1.8;
            color: var(--charcoal);
            margin-bottom: 40px;
        }

        .highlights-container {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 25px;
        }

        .highlight-item {
            background: white;
            padding: 30px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            gap: 20px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
        }

        .highlight-item:hover {
            transform: translateX(8px);
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.12);
        }

        .highlight-item.success {
            border-left-color: var(--sa-green);
        }

        .highlight-icon {
            width: 56px;
            height: 56px;
            background: linear-gradient(135deg, var(--sa-green) 0%, var(--emerald) 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 24px;
            flex-shrink: 0;
        }

        .highlight-text {
            font-size: 16px;
            font-weight: 600;
            color: var(--charcoal);
            line-height: 1.5;
        }

        /* POPIA PRINCIPLES GRID */
        .principles-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 25px;
            margin-top: 40px;
        }

        .principle-card {
            background: white;
            border: 2px solid var(--silver);
            border-radius: 16px;
            padding: 30px 25px;
            text-align: center;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .principle-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--sa-blue) 0%, var(--sa-green) 100%);
            transform: scaleX(0);
            transform-origin: left;
            transition: transform 0.3s ease;
        }

        .principle-card:hover {
            border-color: var(--sa-blue);
            box-shadow: 0 12px 24px rgba(0, 102, 204, 0.15);
            transform: translateY(-5px);
        }

        .principle-card:hover::before {
            transform: scaleX(1);
        }

        .principle-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, rgba(0, 102, 204, 0.1) 0%, rgba(0, 135, 81, 0.1) 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            color: var(--sa-blue);
            font-size: 26px;
        }

        .principle-name {
            font-size: 15px;
            font-weight: 700;
            color: var(--sa-navy);
            margin-bottom: 20px;
            min-height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .principle-score {
            font-size: 36px;
            font-weight: 900;
            background: linear-gradient(135deg, var(--sa-green) 0%, var(--emerald) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 10px;
        }

        .principle-score.medium {
            background: linear-gradient(135deg, var(--amber) 0%, #d97706 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .principle-bar {
            width: 100%;
            height: 8px;
            background: var(--smoke);
            border-radius: 10px;
            overflow: hidden;
        }

        .principle-bar-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--sa-green) 0%, var(--emerald) 100%);
            border-radius: 10px;
            transition: width 1s ease;
        }

        .principle-bar-fill.medium {
            background: linear-gradient(90deg, var(--amber) 0%, #d97706 100%);
        }

        /* COMPLIANCE TABLE */
        .compliance-table-container {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            margin: 40px 0;
        }

        .compliance-table {
            width: 100%;
            border-collapse: collapse;
        }

        .compliance-table thead {
            background: linear-gradient(135deg, var(--sa-navy) 0%, #004080 100%);
        }

        .compliance-table th {
            padding: 24px 20px;
            text-align: left;
            color: white;
            font-weight: 700;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .compliance-table td {
            padding: 28px 20px;
            border-bottom: 1px solid var(--silver);
        }

        .compliance-table tbody tr {
            transition: background-color 0.2s ease;
        }

        .compliance-table tbody tr:hover {
            background-color: var(--cloud);
        }

        .requirement-cell {
            font-size: 16px;
            font-weight: 700;
            color: var(--sa-navy);
        }

        .score-cell {
            text-align: center;
        }

        .score-number-table {
            font-size: 32px;
            font-weight: 900;
            background: linear-gradient(135deg, var(--sa-green) 0%, var(--emerald) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .score-number-table.medium {
            background: linear-gradient(135deg, var(--amber) 0%, #d97706 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            border-radius: 25px;
            font-size: 13px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .status-badge.compliant {
            background: rgba(16, 185, 129, 0.15);
            color: var(--sa-green);
        }

        .status-badge.review {
            background: rgba(245, 158, 11, 0.15);
            color: var(--amber);
        }

        .risk-level {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-size: 14px;
            font-weight: 600;
        }

        .risk-dot {
            width: 14px;
            height: 14px;
            border-radius: 50%;
            background: var(--sa-green);
            box-shadow: 0 0 10px rgba(16, 185, 129, 0.5);
        }

        .risk-dot.medium {
            background: var(--amber);
            box-shadow: 0 0 10px rgba(245, 158, 11, 0.5);
        }

        /* DATA METRICS */
        .metrics-showcase {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 30px;
            margin: 50px 0;
        }

        .metric-box {
            background: linear-gradient(135deg, var(--sa-navy) 0%, #004080 100%);
            color: white;
            padding: 40px 30px;
            border-radius: 16px;
            position: relative;
            overflow: hidden;
            transition: transform 0.3s ease;
        }

        .metric-box:hover {
            transform: translateY(-8px);
        }

        .metric-box::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 150px;
            height: 150px;
            background: radial-gradient(circle, rgba(255, 199, 44, 0.2) 0%, transparent 70%);
        }

        .metric-label-text {
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            opacity: 0.85;
            margin-bottom: 15px;
            position: relative;
            z-index: 1;
        }

        .metric-value-text {
            font-size: 44px;
            font-weight: 900;
            margin-bottom: 12px;
            position: relative;
            z-index: 1;
        }

        .metric-trend {
            font-size: 14px;
            font-weight: 600;
            opacity: 0.9;
            position: relative;
            z-index: 1;
        }

        .metric-trend.positive {
            color: var(--sa-gold);
        }

        /* TIMELINE */
        .timeline-section {
            background: var(--smoke);
            padding: 50px;
            border-radius: 16px;
            margin: 50px 0;
        }

        .timeline {
            position: relative;
            padding-left: 40px;
        }

        .timeline::before {
            content: '';
            position: absolute;
            left: 15px;
            top: 0;
            bottom: 0;
            width: 3px;
            background: linear-gradient(180deg, var(--sa-blue) 0%, var(--sa-green) 100%);
        }

        .timeline-entry {
            position: relative;
            margin-bottom: 40px;
            padding-left: 40px;
        }

        .timeline-entry::before {
            content: '';
            position: absolute;
            left: -32px;
            top: 8px;
            width: 16px;
            height: 16px;
            background: var(--sa-gold);
            border: 4px solid white;
            border-radius: 50%;
            box-shadow: 0 0 0 4px var(--sa-blue);
            z-index: 2;
        }

        .timeline-date {
            font-size: 13px;
            font-weight: 700;
            color: var(--sa-blue);
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 10px;
        }

        .timeline-content {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        }

        .timeline-title {
            font-size: 17px;
            font-weight: 700;
            color: var(--sa-navy);
            margin-bottom: 8px;
        }

        .timeline-text {
            font-size: 15px;
            color: var(--steel);
            line-height: 1.6;
        }

        /* RECOMMENDATIONS */
        .recommendations-box {
            background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
            border-radius: 16px;
            padding: 50px 60px;
            margin: 50px 0;
            position: relative;
            overflow: hidden;
        }

        .recommendations-box::before {
            content: '⚡';
            position: absolute;
            top: 30px;
            right: 50px;
            font-size: 120px;
            opacity: 0.1;
        }

        .recommendations-title {
            font-family: 'Lora', serif;
            font-size: 32px;
            font-weight: 700;
            color: var(--sa-navy);
            margin-bottom: 35px;
            position: relative;
            z-index: 1;
        }

        .recommendation-list {
            display: grid;
            gap: 20px;
            position: relative;
            z-index: 1;
        }

        .recommendation-card {
            background: white;
            padding: 30px;
            border-radius: 12px;
            display: flex;
            align-items: start;
            gap: 25px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.07);
            transition: all 0.3s ease;
        }

        .recommendation-card:hover {
            transform: translateX(10px);
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.12);
        }

        .recommendation-num {
            flex-shrink: 0;
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, var(--sa-blue) 0%, var(--sa-green) 100%);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            font-weight: 900;
        }

        .recommendation-content {
            font-size: 17px;
            line-height: 1.7;
            color: var(--charcoal);
            font-weight: 500;
        }

        /* SIGNATURES */
        .signature-container {
            margin-top: 100px;
            padding-top: 60px;
            border-top: 3px solid var(--silver);
        }

        .signature-title {
            font-family: 'Lora', serif;
            font-size: 28px;
            font-weight: 700;
            color: var(--sa-navy);
            margin-bottom: 50px;
            text-align: center;
        }

        .signatures-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 80px;
        }

        .signature-block {
            text-align: center;
        }

        .signature-line {
            width: 100%;
            height: 2px;
            background: var(--sa-navy);
            margin-bottom: 20px;
        }

        .signatory-name {
            font-size: 20px;
            font-weight: 800;
            color: var(--sa-navy);
            margin-bottom: 8px;
        }

        .signatory-role {
            font-size: 15px;
            color: var(--steel);
            margin-bottom: 5px;
        }

        .signatory-dept {
            font-size: 14px;
            color: var(--steel);
            font-style: italic;
        }

        /* FOOTER */
        .report-footer {
            background: var(--sa-navy);
            color: white;
            padding: 50px 80px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .footer-info {
            font-size: 14px;
            opacity: 0.85;
        }

        .footer-page {
            font-size: 14px;
            font-weight: 600;
        }

        @media (max-width: 1200px) {
            .principles-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .metrics-showcase {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .main-content {
                padding: 40px 30px;
            }

            .cover-content {
                padding: 40px 30px;
            }

            .cover-title {
                font-size: 42px;
            }

            .principles-grid,
            .metrics-showcase,
            .highlights-container,
            .signatures-grid {
                grid-template-columns: 1fr;
            }

            .meta-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
    </style>
</head>
<body>
    <div class="report-wrapper">
        <!-- HERO COVER -->
        <div class="hero-cover">
            <div class="cover-header">
                <div class="logo-section">
                    <div class="company-logo">ENTERPRISE</div>
                    <div class="report-badge">Confidential Report</div>
                </div>
            </div>

            <div class="cover-content">
                <div class="cover-eyebrow">Protection of Personal Information Act</div>
                <h1 class="cover-title">POPIA Compliance<br>Report</h1>
                <p class="cover-subtitle">Data Protection & Privacy Compliance Analysis</p>

                <div class="compliance-score-hero">
                    <div class="score-circle">
                        <div class="score-number">95%</div>
                        <div class="score-label">Compliant</div>
                    </div>
                    <div class="score-description">
                        <h3>Excellent Compliance Status</h3>
                        <p>Industry-leading data protection practices with comprehensive privacy safeguards</p>
                    </div>
                </div>
            </div>

            <div class="cover-meta">
                <div class="meta-grid">
                    <div class="meta-item">
                        <div class="meta-label">Report ID</div>
                        <div class="meta-value">CR-PP-20240120-143527</div>
                    </div>
                    <div class="meta-item">
                        <div class="meta-label">Reporting Period</div>
                        <div class="meta-value">Q1 2024</div>
                    </div>
                    <div class="meta-item">
                        <div class="meta-label">Prepared For</div>
                        <div class="meta-value">Board of Directors</div>
                    </div>
                    <div class="meta-item">
                        <div class="meta-label">Risk Classification</div>
                        <div class="meta-value">Low Risk</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- MAIN CONTENT -->
        <div class="main-content">
            <!-- EXECUTIVE SUMMARY -->
            <div class="section">
                <div class="section-header">
                    <div class="section-number">01 — Executive Summary</div>
                    <h2 class="section-title">Comprehensive Overview</h2>
                    <p class="section-description">Strategic assessment of organizational compliance with South Africa's Protection of Personal Information Act</p>
                </div>

                <div class="exec-summary-box">
                    <p class="summary-text">
                        The organization demonstrates excellent compliance with the Protection of Personal Information Act (POPIA), achieving a 95% overall compliance score. Our comprehensive data protection framework, robust privacy safeguards, and proactive governance approach position us as an industry leader in information security and regulatory compliance.
                    </p>

                    <div class="highlights-container">
                        <div class="highlight-item success">
                            <div class="highlight-icon">✓</div>
                            <div class="highlight-text">95% overall POPIA compliance achieved</div>
                        </div>
                        <div class="highlight-item success">
                            <div class="highlight-icon">📋</div>
                            <div class="highlight-text">All data processing operations registered</div>
                        </div>
                        <div class="highlight-item success">
                            <div class="highlight-icon">🛡️</div>
                            <div class="highlight-text">Zero data breaches this quarter</div>
                        </div>
                        <div class="highlight-item success">
                            <div class="highlight-icon">⭐</div>
                            <div class="highlight-text">Industry-leading privacy practices</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- DATA METRICS -->
            <div class="metrics-showcase">
                <div class="metric-box">
                    <div class="metric-label-text">Personal Records</div>
                    <div class="metric-value-text">15,842</div>
                    <div class="metric-trend positive">Trend: +2%</div>
                </div>
                <div class="metric-box">
                    <div class="metric-label-text">Processing Systems</div>
                    <div class="metric-value-text">24</div>
                    <div class="metric-trend">Trend: 0%</div>
                </div>
                <div class="metric-box">
                    <div class="metric-label-text">Access Requests</div>
                    <div class="metric-value-text">42</div>
                    <div class="metric-trend positive">Trend: +15%</div>
                </div>
                <div class="metric-box">
                    <div class="metric-label-text">Security Incidents</div>
                    <div class="metric-value-text">0</div>
                    <div class="metric-trend">Trend: 0%</div>
                </div>
            </div>

            <!-- POPIA PRINCIPLES -->
            <div class="section">
                <div class="section-header">
                    <div class="section-number">02 — POPIA Principles</div>
                    <h2 class="section-title">Eight Core Principles</h2>
                    <p class="section-description">Comprehensive assessment of compliance with fundamental POPIA principles</p>
                </div>

                <div class="principles-grid">
                    <div class="principle-card">
                        <div class="principle-icon">👤</div>
                        <div class="principle-name">Accountability</div>
                        <div class="principle-score">98%</div>
                        <div class="principle-bar">
                            <div class="principle-bar-fill" style="width: 98%"></div>
                        </div>
                    </div>

                    <div class="principle-card">
                        <div class="principle-icon">⚙️</div>
                        <div class="principle-name">Processing Limitation</div>
                        <div class="principle-score">96%</div>
                        <div class="principle-bar">
                            <div class="principle-bar-fill" style="width: 96%"></div>
                        </div>
                    </div>

                    <div class="principle-card">
                        <div class="principle-icon">🎯</div>
                        <div class="principle-name">Purpose Specification</div>
                        <div class="principle-score">97%</div>
                        <div class="principle-bar">
                            <div class="principle-bar-fill" style="width: 97%"></div>
                        </div>
                    </div>

                    <div class="principle-card">
                        <div class="principle-icon">🔄</div>
                        <div class="principle-name">Further Processing</div>
                        <div class="principle-score">95%</div>
                        <div class="principle-bar">
                            <div class="principle-bar-fill" style="width: 95%"></div>
                        </div>
                    </div>

                    <div class="principle-card">
                        <div class="principle-icon">✅</div>
                        <div class="principle-name">Information Quality</div>
                        <div class="principle-score">99%</div>
                        <div class="principle-bar">
                            <div class="principle-bar-fill" style="width: 99%"></div>
                        </div>
                    </div>

                    <div class="principle-card">
                        <div class="principle-icon">🚪</div>
                        <div class="principle-name">Openness</div>
                        <div class="principle-score medium">94%</div>
                        <div class="principle-bar">
                            <div class="principle-bar-fill medium" style="width: 94%"></div>
                        </div>
                    </div>

                    <div class="principle-card">
                        <div class="principle-icon">🛡️</div>
                        <div class="principle-name">Security Safeguards</div>
                        <div class="principle-score">96%</div>
                        <div class="principle-bar">
                            <div class="principle-bar-fill" style="width: 96%"></div>
                        </div>
                    </div>

                    <div class="principle-card">
                        <div class="principle-icon">👥</div>
                        <div class="principle-name">Data Subject Participation</div>
                        <div class="principle-score medium">93%</div>
                        <div class="principle-bar">
                            <div class="principle-bar-fill medium" style="width: 93%"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- COMPLIANCE TABLE -->
            <div class="section">
                <div class="section-header">
                    <div class="section-number">03 — Detailed Analysis</div>
                    <h2 class="section-title">Compliance Requirements</h2>
                    <p class="section-description">Comprehensive breakdown of key POPIA compliance requirements and status</p>
                </div>

                <div class="compliance-table-container">
                    <table class="compliance-table">
                        <thead>
                            <tr>
                                <th>POPIA Requirement</th>
                                <th style="text-align: center;">Score</th>
                                <th>Status</th>
                                <th>Risk Level</th>
                                <th>Last Review</th>
                                <th>Details</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="requirement-cell">Information Officer Registration</td>
                                <td class="score-cell">
                                    <div class="score-number-table">100%</div>
                                </td>
                                <td>
                                    <span class="status-badge compliant">✓ Compliant</span>
                                </td>
                                <td>
                                    <div class="risk-level">
                                        <div class="risk-dot"></div>
                                        <span>Low</span>
                                    </div>
                                </td>
                                <td style="color: var(--steel); font-weight: 500;">Jan 5, 2024</td>
                                <td style="color: var(--steel);">Registered with Information Regulator</td>
                            </tr>
                            <tr>
                                <td class="requirement-cell">Data Processing Notices</td>
                                <td class="score-cell">
                                    <div class="score-number-table">98%</div>
                                </td>
                                <td>
                                    <span class="status-badge compliant">✓ Compliant</span>
                                </td>
                                <td>
                                    <div class="risk-level">
                                        <div class="risk-dot"></div>
                                        <span>Low</span>
                                    </div>
                                </td>
                                <td style="color: var(--steel); font-weight: 500;">Jan 10, 2024</td>
                                <td style="color: var(--steel);">All systems documented</td>
                            </tr>
                            <tr>
                                <td class="requirement-cell">Data Subject Rights</td>
                                <td class="score-cell">
                                    <div class="score-number-table">96%</div>
                                </td>
                                <td>
                                    <span class="status-badge compliant">✓ Compliant</span>
                                </td>
                                <td>
                                    <div class="risk-level">
                                        <div class="risk-dot"></div>
                                        <span>Low</span>
                                    </div>
                                </td>
                                <td style="color: var(--steel); font-weight: 500;">Jan 15, 2024</td>
                                <td style="color: var(--steel);">Access request procedures in place</td>
                            </tr>
                            <tr>
                                <td class="requirement-cell">Data Security Measures</td>
                                <td class="score-cell">
                                    <div class="score-number-table">94%</div>
                                </td>
                                <td>
                                    <span class="status-badge compliant">✓ Compliant</span>
                                </td>
                                <td>
                                    <div class="risk-level">
                                        <div class="risk-dot"></div>
                                        <span>Low</span>
                                    </div>
                                </td>
                                <td style="color: var(--steel); font-weight: 500;">Jan 20, 2024</td>
                                <td style="color: var(--steel);">Encryption & access controls</td>
                            </tr>
                            <tr>
                                <td class="requirement-cell">Third-Party Compliance</td>
                                <td class="score-cell">
                                    <div class="score-number-table medium">88%</div>
                                </td>
                                <td>
                                    <span class="status-badge review">⚠ Review</span>
                                </td>
                                <td>
                                    <div class="risk-level">
                                        <div class="risk-dot medium"></div>
                                        <span>Medium</span>
                                    </div>
                                </td>
                                <td style="color: var(--steel); font-weight: 500;">Jan 25, 2024</td>
                                <td style="color: var(--steel);">Vendor assessments pending</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- TIMELINE -->
            <div class="section">
                <div class="section-header">
                    <div class="section-number">04 — Activity Timeline</div>
                    <h2 class="section-title">Security & Privacy Events</h2>
                    <p class="section-description">Chronological overview of key compliance milestones and initiatives</p>
                </div>

                <div class="timeline-section">
                    <div class="timeline">
                        <div class="timeline-entry">
                            <div class="timeline-date">January 5, 2024</div>
                            <div class="timeline-content">
                                <div class="timeline-title">Information Officer Registration</div>
                                <div class="timeline-text">Successfully registered with the Information Regulator of South Africa</div>
                            </div>
                        </div>

                        <div class="timeline-entry">
                            <div class="timeline-date">January 15, 2024</div>
                            <div class="timeline-content">
                                <div class="timeline-title">Data Protection Training</div>
                                <div class="timeline-text">Completed comprehensive training for 150+ employees on POPIA requirements</div>
                            </div>
                        </div>

                        <div class="timeline-entry">
                            <div class="timeline-date">January 25, 2024</div>
                            <div class="timeline-content">
                                <div class="timeline-title">Security Audit Completed</div>
                                <div class="timeline-text">Third-party security assessment completed with zero critical vulnerabilities identified</div>
                            </div>
                        </div>

                        <div class="timeline-entry">
                            <div class="timeline-date">February 1, 2024</div>
                            <div class="timeline-content">
                                <div class="timeline-title">Privacy Policy Update</div>
                                <div class="timeline-text">Updated organizational privacy policies to align with latest regulatory guidance</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- RECOMMENDATIONS -->
            <div class="section">
                <div class="section-header">
                    <div class="section-number">05 — Strategic Recommendations</div>
                    <h2 class="section-title">Action Plan</h2>
                    <p class="section-description">Priority initiatives to enhance data protection and maintain compliance excellence</p>
                </div>

                <div class="recommendations-box">
                    <h3 class="recommendations-title">Privacy Enhancement Recommendations</h3>
                    <div class="recommendation-list">
                        <div class="recommendation-card">
                            <div class="recommendation-num">1</div>
                            <div class="recommendation-content">
                                Complete vendor security assessments by March 31 to ensure third-party data processors meet POPIA requirements
                            </div>
                        </div>

                        <div class="recommendation-card">
                            <div class="recommendation-num">2</div>
                            <div class="recommendation-content">
                                Update data retention policies to align with new Information Regulator guidance and industry best practices
                            </div>
                        </div>

                        <div class="recommendation-card">
                            <div class="recommendation-num">3</div>
                            <div class="recommendation-content">
                                Conduct quarterly privacy awareness training for all staff to maintain high compliance standards
                            </div>
                        </div>

                        <div class="recommendation-card">
                            <div class="recommendation-num">4</div>
                            <div class="recommendation-content">
                                Perform comprehensive annual POPIA compliance audit in Q3 with external legal review
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- SIGNATURES -->
            <div class="signature-container">
                <h3 class="signature-title">Report Authorization & Approval</h3>
                <div class="signatures-grid">
                    <div class="signature-block">
                        <div class="signature-line"></div>
                        <div class="signatory-name">Alvin Matewa</div>
                        <div class="signatory-role">Chief Information Security Officer</div>
                        <div class="signatory-dept">IT Security Department</div>
                    </div>
                    <div class="signature-block">
                        <div class="signature-line"></div>
                        <div class="signatory-name">Gaone Matewa</div>
                        <div class="signatory-role">Data Protection Officer</div>
                        <div class="signatory-dept">Legal & Compliance Department</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- FOOTER -->
        <div class="report-footer">
            <div class="footer-info">
                Confidential | POPIA Compliance Report Q1 2024
            </div>
            <div class="footer-page">
                Page 1 of 1
            </div>
        </div>
    </div>
</body>
</html>