<?php
// documentation/templates/doc-header.php
$doc_title = $doc_title ?? 'Kago HC Documentation';
$doc_category = $doc_category ?? 'General';
$doc_version = $doc_version ?? 'v2.4';
$doc_date = $doc_date ?? date('Y-m-d');
$doc_id = $doc_id ?? 'KAGO-' . date('Ymd-His');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $doc_title; ?> | Kago HC Documentation</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        :root {
            --primary: #1a56db;
            --primary-dark: #1e293b;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --gray-50: #f8fafc;
            --gray-100: #f1f5f9;
            --gray-200: #e2e8f0;
            --gray-300: #cbd5e1;
            --gray-400: #94a3b8;
            --gray-500: #64748b;
            --gray-600: #475569;
            --gray-700: #334155;
            --gray-800: #1e293b;
            --gray-900: #0f172a;
        }
        body {
            font-family: 'Inter', sans-serif;
            background: white;
            color: var(--gray-800);
            line-height: 1.6;
            padding: 0;
            margin: 0;
        }
        .doc-container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            padding: 40px 60px;
        }
        .doc-header {
            margin-bottom: 40px;
            padding-bottom: 20px;
            border-bottom: 2px solid var(--gray-200);
        }
        .doc-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        .doc-badge {
            display: inline-block;
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .doc-badge.legal { background: rgba(26, 86, 219, 0.1); color: var(--primary); }
        .doc-badge.tax { background: rgba(16, 185, 129, 0.1); color: var(--success); }
        .doc-badge.guide { background: rgba(124, 58, 237, 0.1); color: #7c3aed; }
        .doc-badge.compliance { background: rgba(245, 158, 11, 0.1); color: var(--warning); }
        .doc-title {
            font-size: 36px;
            font-weight: 700;
            color: var(--gray-900);
            margin-bottom: 15px;
            line-height: 1.2;
        }
        .doc-info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 30px;
            padding: 20px;
            background: var(--gray-50);
            border-radius: 12px;
        }
        .doc-info-item {
            display: flex;
            flex-direction: column;
        }
        .doc-info-label {
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--gray-500);
            margin-bottom: 5px;
        }
        .doc-info-value {
            font-size: 16px;
            font-weight: 600;
            color: var(--gray-800);
        }
        h1 { font-size: 32px; font-weight: 700; margin: 30px 0 15px; color: var(--gray-900); }
        h2 { font-size: 24px; font-weight: 700; margin: 25px 0 15px; color: var(--gray-800); }
        h3 { font-size: 20px; font-weight: 600; margin: 20px 0 10px; color: var(--gray-800); }
        .legal-box {
            background: linear-gradient(135deg, rgba(26, 86, 219, 0.05), rgba(124, 58, 237, 0.05));
            border-left: 4px solid var(--primary);
            padding: 25px;
            border-radius: 0 12px 12px 0;
            margin: 25px 0;
        }
        .warning-box {
            background: rgba(245, 158, 11, 0.05);
            border-left: 4px solid var(--warning);
            padding: 25px;
            border-radius: 0 12px 12px 0;
            margin: 25px 0;
        }
        .success-box {
            background: rgba(16, 185, 129, 0.05);
            border-left: 4px solid var(--success);
            padding: 25px;
            border-radius: 0 12px 12px 0;
            margin: 25px 0;
        }
        .doc-table {
            width: 100%;
            border-collapse: collapse;
            margin: 25px 0;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }
        .doc-table th {
            background: var(--gray-800);
            color: white;
            padding: 15px;
            text-align: left;
            font-weight: 600;
        }
        .doc-table td {
            padding: 15px;
            border-bottom: 1px solid var(--gray-200);
        }
        .doc-table tr:hover { background: var(--gray-50); }
        .checklist {
            list-style: none;
            padding-left: 0;
        }
        .checklist li {
            padding: 12px 0 12px 35px;
            position: relative;
            border-bottom: 1px solid var(--gray-200);
        }
        .checklist li:before {
            content: '□';
            position: absolute;
            left: 0;
            color: var(--gray-400);
            font-size: 18px;
        }
        .checklist li.checked:before {
            content: '✓';
            color: var(--success);
            font-weight: bold;
        }
        .doc-footer {
            margin-top: 60px;
            padding-top: 30px;
            border-top: 1px solid var(--gray-200);
            text-align: center;
            font-size: 12px;
            color: var(--gray-500);
        }
        .confidential-stamp {
            position: fixed;
            bottom: 30px;
            right: 30px;
            opacity: 0.1;
            font-size: 48px;
            font-weight: 800;
            color: var(--danger);
            transform: rotate(-15deg);
            pointer-events: none;
            z-index: 1000;
        }
        .no-print {
            position: fixed;
            bottom: 30px;
            left: 30px;
            z-index: 1001;
        }
        .print-btn {
            background: var(--primary);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 10px;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }
        .print-btn:hover {
            background: var(--gray-800);
            transform: translateY(-2px);
        }
        @media print {
            .no-print { display: none; }
            .confidential-stamp { opacity: 0.05; }
            body { background: white; }
            .doc-container { padding: 20px; box-shadow: none; }
        }
    </style>
</head>
<body>
    <div class="doc-container">
