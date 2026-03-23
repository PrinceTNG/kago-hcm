<?php
// ============================================
// KAGO HC DYNAMIC DOCUMENTATION GENERATOR
// COMPLETE VERSION - ALL 14 DOCUMENTS
// ============================================

class DocumentationGenerator {
    private $templatesDir;
    
    public function __construct() {
        $this->templatesDir = __DIR__ . '/templates/';
    }
    
    /**
     * Generate Labor Law Documentation (4 Documents)
     */
    public function generateLaborLawGuide($docId = 'LL001') {
        $documents = [
            'LL001' => [
                'id' => 'LL001',
                'name' => 'Basic Conditions of Employment Act Guide',
                'title' => 'Basic Conditions of Employment Act - Complete Guide',
                'category' => 'legal',
                'version' => 'v2.3',
                'date' => '2024-01-15',
                'pages' => 45,
                'size' => '2.1 MB',
                'act' => 'Basic Conditions of Employment Act',
                'act_year' => '1997',
                'description' => 'Comprehensive guide to working hours, leave, and employment conditions as per BCEA',
                'key_requirements' => [
                    'Maximum ordinary hours: 45 hours per week',
                    'Overtime: Voluntary and compensated at 1.5x normal rate',
                    'Weekly rest: At least 1 continuous day per week',
                    'Meal intervals: 30 minutes after 5 hours of work',
                    'Annual leave: 15 working days per year',
                    'Sick leave: 30 days in 3-year cycle',
                    'Maternity leave: 4 consecutive months',
                    'Family responsibility leave: 3 days per year',
                    'Night work: Restrictions and allowances apply'
                ],
                'compliance_deadlines' => [
                    ['requirement' => 'Annual Leave Records', 'date' => 'Ongoing', 'frequency' => 'Monthly'],
                    ['requirement' => 'Sick Leave Certificates', 'date' => 'Within 2 days', 'frequency' => 'As needed'],
                    ['requirement' => 'Overtime Records', 'date' => 'Monthly', 'frequency' => 'Monthly'],
                    ['requirement' => 'Employment Contracts', 'date' => 'First day of employment', 'frequency' => 'Once']
                ],
                'penalties' => [
                    'Fine up to R100,000 for non-compliance',
                    'Criminal charges for wilful violations',
                    'Compensation orders for affected employees',
                    'Compliance orders from Department of Employment and Labour'
                ]
            ],
            'LL002' => [
                'id' => 'LL002',
                'name' => 'Employment Equity Act Compliance',
                'title' => 'Employment Equity Act - Compliance Implementation',
                'category' => 'legal',
                'version' => 'v1.8',
                'date' => '2024-02-01',
                'pages' => 67,
                'size' => '3.4 MB',
                'act' => 'Employment Equity Act',
                'act_year' => '1998',
                'description' => 'Step-by-step guide to implementing employment equity in your organization',
                'key_requirements' => [
                    'Designated employer (50+ employees) must submit EE reports',
                    'Conduct workforce profile analysis',
                    'Prepare Employment Equity Plan',
                    'Consult with designated groups',
                    'Display EE notice at workplace',
                    'Submit annual report to Department of Employment and Labour',
                    'Appoint Senior Manager for EE implementation',
                    'Eliminate unfair discrimination in policies'
                ],
                'compliance_deadlines' => [
                    ['requirement' => 'EE Plan Submission', 'date' => 'Within 18 months', 'frequency' => 'Once'],
                    ['requirement' => 'Annual EE Report', 'date' => 'January 15', 'frequency' => 'Annually'],
                    ['requirement' => 'Workforce Analysis', 'date' => 'Ongoing', 'frequency' => 'Annual'],
                    ['requirement' => 'EE Committee Meeting', 'date' => 'Quarterly', 'frequency' => 'Quarterly']
                ],
                'penalties' => [
                    'Fines up to R1.5 million',
                    'Contractual debarment from government tenders',
                    'Named in public compliance notices',
                    'Director liability and personal fines',
                    'Compliance orders with strict timelines'
                ]
            ],
            'LL003' => [
                'id' => 'LL003',
                'name' => 'Labour Relations Act Handbook',
                'title' => 'Labour Relations Act Handbook',
                'category' => 'legal',
                'version' => 'v3.1',
                'date' => '2024-01-28',
                'pages' => 89,
                'size' => '4.2 MB',
                'act' => 'Labour Relations Act',
                'act_year' => '1995',
                'description' => 'Understanding unfair dismissals, strikes, and workplace dispute resolution',
                'key_requirements' => [
                    'Fair dismissal: Valid reason and fair procedure',
                    'Disciplinary code and procedure must be accessible',
                    'Employee right to representation',
                    'Written notice of disciplinary hearings',
                    'Appeal process must be available',
                    'Severance pay for operational requirements',
                    'Protected strike provisions and requirements',
                    'Collective bargaining rights'
                ],
                'compliance_deadlines' => [
                    ['requirement' => 'Dispute Referral to CCMA', 'date' => '30 days', 'frequency' => 'As needed'],
                    ['requirement' => 'Disciplinary Hearing', 'date' => 'Reasonable timeframe', 'frequency' => 'As needed'],
                    ['requirement' => 'Severance Payment', 'date' => 'Last working day', 'frequency' => 'When applicable'],
                    ['requirement' => 'Consultation period', 'date' => '60 days', 'frequency' => 'Retrenchments']
                ],
                'penalties' => [
                    'Reinstatement orders with back-pay',
                    'Compensation up to 24 months salary',
                    'Arbitration awards legally binding',
                    'Damages for unfair dismissal',
                    'Compliance orders from Labour Court'
                ]
            ],
            'LL004' => [
                'id' => 'LL004',
                'name' => 'Occupational Health & Safety Act',
                'title' => 'Occupational Health & Safety Act - Complete Guide',
                'category' => 'legal',
                'version' => 'v2.5',
                'date' => '2024-02-10',
                'pages' => 56,
                'size' => '2.8 MB',
                'act' => 'Occupational Health and Safety Act',
                'act_year' => '1993',
                'description' => 'Workplace safety requirements and compliance checklist for South African businesses',
                'key_requirements' => [
                    'Conduct risk assessments regularly',
                    'Appoint health and safety representatives',
                    'Establish health and safety committees',
                    'Provide safety training to employees',
                    'Maintain incident and accident registers',
                    'Display OHS Act poster at workplace',
                    'Provide appropriate PPE',
                    'Conduct workplace inspections',
                    'Investigate all workplace incidents'
                ],
                'compliance_deadlines' => [
                    ['requirement' => 'Incident Reporting', 'date' => 'Immediately', 'frequency' => 'As needed'],
                    ['requirement' => 'Risk Assessment', 'date' => 'Annually', 'frequency' => 'Annual'],
                    ['requirement' => 'Safety Training', 'date' => 'Ongoing', 'frequency' => 'As needed'],
                    ['requirement' => 'Inspections', 'date' => 'Monthly', 'frequency' => 'Monthly']
                ],
                'penalties' => [
                    'Fines up to R100,000 per incident',
                    'Imprisonment for serious violations',
                    'Work stoppage orders',
                    'Prohibition notices',
                    'Corporate and personal liability'
                ]
            ]
        ];
        
        return $this->renderDocumentation($documents[$docId] ?? $documents['LL001']);
    }
    
    /**
     * Generate Tax Documentation (3 Documents)
     */
    public function generateTaxGuide($docId = 'TL001') {
        $documents = [
            'TL001' => [
                'id' => 'TL001',
                'name' => 'PAYE Tax Guide 2024',
                'title' => 'PAYE Tax Guide 2024',
                'category' => 'tax',
                'version' => 'v4.2',
                'date' => '2024-01-20',
                'pages' => 38,
                'size' => '1.8 MB',
                'tax_type' => 'PAYE',
                'tax_year' => '2024',
                'description' => 'Complete guide to employee tax deductions, calculations, and submissions',
                'tax_rates' => [
                    ['bracket' => 'R0 - R95,375', 'rate' => '0% (Tax Threshold)'],
                    ['bracket' => 'R95,376 - R148,285', 'rate' => '18% of amount above R95,375'],
                    ['bracket' => 'R148,286 - R228,667', 'rate' => 'R9,525 + 25% above R148,285'],
                    ['bracket' => 'R228,668 - R341,232', 'rate' => 'R29,671 + 30% above R228,667'],
                    ['bracket' => 'R341,233 - R494,400', 'rate' => 'R63,441 + 35% above R341,232'],
                    ['bracket' => 'R494,401 - R676,800', 'rate' => 'R116,945 + 38% above R494,400'],
                    ['bracket' => 'R676,801 - R1,123,750', 'rate' => 'R186,267 + 41% above R676,800'],
                    ['bracket' => 'R1,123,751+', 'rate' => 'R368,137 + 45% above R1,123,750']
                ],
                'submission_dates' => [
                    ['period' => 'Monthly PAYE', 'deadline' => '7th of following month', 'notes' => 'Electronic submissions via eFiling'],
                    ['period' => 'IRP5/IT3(a)', 'deadline' => '31 May', 'notes' => 'Annual tax certificates to employees'],
                    ['period' => 'EMP501 Reconciliation', 'deadline' => '31 October', 'notes' => 'Bi-annual reconciliation'],
                    ['period' => 'Interim EMP501', 'deadline' => '31 May', 'notes' => 'First half reconciliation']
                ],
                'employer_responsibilities' => [
                    'Calculate PAYE correctly each month',
                    'Submit EMP201 returns monthly',
                    'Pay over tax to SARS by 7th of following month',
                    'Issue IRP5 certificates to employees',
                    'Maintain payroll records for 6 years',
                    'Submit EMP501 reconciliations bi-annually',
                    'Register as PAYE employer with SARS',
                    'Keep employee tax reference numbers'
                ]
            ],
            'TL002' => [
                'id' => 'TL002',
                'name' => 'UIF Contributions Guide',
                'title' => 'UIF Contributions Guide 2024',
                'category' => 'tax',
                'version' => 'v2.1',
                'date' => '2024-02-05',
                'pages' => 42,
                'size' => '2.3 MB',
                'tax_type' => 'UIF',
                'tax_year' => '2024',
                'description' => 'Understanding UIF calculations, submissions, and employee benefits',
                'tax_rates' => [
                    ['bracket' => 'Employee Contribution', 'rate' => '1% of gross salary'],
                    ['bracket' => 'Employer Contribution', 'rate' => '1% of gross salary'],
                    ['bracket' => 'Total Contribution', 'rate' => '2% of gross salary'],
                    ['bracket' => 'Monthly Earnings Cap', 'rate' => 'R17,712 per month'],
                    ['bracket' => 'Maximum Contribution', 'rate' => 'R354.24 per month']
                ],
                'submission_dates' => [
                    ['period' => 'Monthly UIF', 'deadline' => '7th of following month', 'notes' => 'Via EMP201'],
                    ['period' => 'UIF Declaration', 'deadline' => 'Monthly', 'notes' => 'Upload employee data via UIF portal'],
                    ['period' => 'UI-19 Submission', 'deadline' => 'Within 3 days', 'notes' => 'When employee terminates']
                ],
                'employer_responsibilities' => [
                    'Register with UIF as employer',
                    'Deduct 1% from employee salary',
                    'Contribute matching 1% employer portion',
                    'Submit monthly declarations via EMP201',
                    'Provide UI-19 forms for terminated employees',
                    'Keep records of all contributions for 6 years',
                    'Register new employees within 7 days',
                    'Update employee details when changed'
                ]
            ],
            'TL003' => [
                'id' => 'TL003',
                'name' => 'Skills Development Levies',
                'title' => 'Skills Development Levies (SDL) Guide 2024',
                'category' => 'tax',
                'version' => 'v1.9',
                'date' => '2024-01-30',
                'pages' => 29,
                'size' => '1.5 MB',
                'tax_type' => 'SDL',
                'tax_year' => '2024',
                'description' => 'SDL compliance, calculations, and submission requirements for 2024',
                'tax_rates' => [
                    ['bracket' => 'SDL Rate', 'rate' => '1% of payroll'],
                    ['bracket' => 'Monthly Exemption Threshold', 'rate' => 'R500,000 annual payroll'],
                    ['bracket' => 'SETA Allocation', 'rate' => '80% of total collected'],
                    ['bracket' => 'SARS Administration', 'rate' => '20% of total collected']
                ],
                'submission_dates' => [
                    ['period' => 'Monthly SDL', 'deadline' => '7th of following month', 'notes' => 'Via EMP201'],
                    ['period' => 'Annual Workplace Skills Plan', 'deadline' => '30 April', 'notes' => 'Submit to SETA'],
                    ['period' => 'Mandatory Grant Application', 'deadline' => '30 June', 'notes' => '50% levy recovery']
                ],
                'employer_responsibilities' => [
                    'Register with SARS for SDL',
                    'Register with relevant SETA',
                    'Calculate 1% of payroll monthly',
                    'Submit monthly EMP201 declarations',
                    'Develop Workplace Skills Plan',
                    'Apply for mandatory grants',
                    'Submit annual training reports',
                    'Maintain training records for audit'
                ]
            ]
        ];
        
        return $this->renderDocumentation($documents[$docId] ?? $documents['TL001']);
    }
    
    /**
     * Generate CRM Guide Documentation (4 Documents)
     */
    public function generateCRMGuide($docId = 'CG001') {
        $documents = [
            'CG001' => [
                'id' => 'CG001',
                'name' => 'Kago HC CRM User Manual',
                'title' => 'Kago HC CRM - Complete User Manual',
                'category' => 'guide',
                'version' => 'v3.4',
                'date' => '2024-02-15',
                'pages' => 124,
                'size' => '5.2 MB',
                'module_name' => 'System Overview',
                'description' => 'Complete user guide for navigating and using the Kago HC CRM system',
                'steps' => [
                    ['title' => 'System Login', 'description' => 'Access the Kago HC CRM via company URL with your credentials', 'note' => 'Two-factor authentication required for admin users'],
                    ['title' => 'Dashboard Navigation', 'description' => 'View KPIs, pending approvals, and recent activities', 'note' => 'Customizable widgets available'],
                    ['title' => 'User Profile Setup', 'description' => 'Configure your notification preferences and personal settings'],
                    ['title' => 'Role-Based Access', 'description' => 'Permissions are automatically applied based on user role'],
                    ['title' => 'System Settings', 'description' => 'Configure company preferences and global settings'],
                    ['title' => 'User Management', 'description' => 'Add, edit, or deactivate system users'],
                    ['title' => 'Audit Trail', 'description' => 'View system logs and user activity history']
                ],
                'tips' => [
                    'Use keyboard shortcuts: Alt+N for new record, Alt+S for save',
                    'Export reports in Excel, PDF, or CSV formats',
                    'Set up email notifications for critical alerts',
                    'Bookmark frequently accessed employee records',
                    'Use filters to narrow down large datasets',
                    'Schedule reports for automatic generation'
                ],
                'faqs' => [
                    ['question' => 'How do I reset my password?', 'answer' => 'Click "Forgot Password" on login page - reset link sent to registered email.'],
                    ['question' => 'Can I access the system on mobile?', 'answer' => 'Yes, Kago HC CRM is fully responsive and works on all devices.'],
                    ['question' => 'How often is data backed up?', 'answer' => 'Automated backups occur every 6 hours with 30-day retention.'],
                    ['question' => 'What browsers are supported?', 'answer' => 'Chrome, Firefox, Safari, and Edge - latest versions.'],
                    ['question' => 'Is there a mobile app?', 'answer' => 'Yes, available on iOS and Android app stores.']
                ]
            ],
            'CG002' => [
                'id' => 'CG002',
                'name' => 'Employee Management Module Guide',
                'title' => 'Employee Management Module Guide',
                'category' => 'guide',
                'version' => 'v2.8',
                'date' => '2024-02-08',
                'pages' => 78,
                'size' => '3.7 MB',
                'module_name' => 'Employee Management',
                'description' => 'Step-by-step instructions for managing employee records and data',
                'steps' => [
                    ['title' => 'Add New Employee', 'description' => 'Navigate to Employees > Add New Employee', 'note' => 'Required fields: Name, ID number, Position, Department'],
                    ['title' => 'Upload Employee Documents', 'description' => 'Use the Documents tab to upload contracts, IDs, and qualifications'],
                    ['title' => 'Set Employment Terms', 'description' => 'Define salary, leave entitlement, working hours, and probation period'],
                    ['title' => 'Assign Training', 'description' => 'Link employees to required compliance training modules'],
                    ['title' => 'Manage Employee Status', 'description' => 'Update employment status, promotions, transfers'],
                    ['title' => 'Emergency Contacts', 'description' => 'Record and maintain emergency contact information'],
                    ['title' => 'Skills & Qualifications', 'description' => 'Track employee skills, certifications, and qualifications']
                ],
                'tips' => [
                    'Bulk import employees using Excel template',
                    'Set automatic reminders for probation reviews',
                    'Use employee tags for custom grouping',
                    'Enable document expiry alerts for contracts and visas',
                    'Export employee data for payroll processing',
                    'Create custom employee fields for specific data needs'
                ],
                'faqs' => [
                    ['question' => 'Can I edit employee history?', 'answer' => 'Changes are logged in audit trail; direct edits require admin approval.'],
                    ['question' => 'How do I terminate an employee?', 'answer' => 'Use the Termination workflow under Employee Actions.'],
                    ['question' => 'Is there an employee self-service portal?', 'answer' => 'Yes, employees can update personal info and request leave.'],
                    ['question' => 'How do I bulk update employee data?', 'answer' => 'Use the Import/Export feature from the Employees menu.']
                ]
            ],
            'CG003' => [
                'id' => 'CG003',
                'name' => 'Payroll Processing Guide',
                'title' => 'Payroll Processing Guide',
                'category' => 'guide',
                'version' => 'v3.0',
                'date' => '2024-02-12',
                'pages' => 92,
                'size' => '4.1 MB',
                'module_name' => 'Payroll',
                'description' => 'How to process payroll, generate payslips, and handle tax calculations',
                'steps' => [
                    ['title' => 'Payroll Setup', 'description' => 'Configure tax tables, deductions, and company contributions', 'note' => 'Update tax tables annually'],
                    ['title' => 'Capture Hours', 'description' => 'Import attendance data or manually enter hours worked'],
                    ['title' => 'Process Payroll', 'description' => 'Run payroll calculation for selected period', 'note' => 'Verify totals before finalizing'],
                    ['title' => 'Review Exceptions', 'description' => 'Check for errors, missing data, or unusual amounts'],
                    ['title' => 'Generate Payslips', 'description' => 'Create individual employee payslips for distribution'],
                    ['title' => 'Bank File Export', 'description' => 'Export payment file for salary transfers'],
                    ['title' => 'SARS Submissions', 'description' => 'Generate EMP201 and EMP501 returns']
                ],
                'tips' => [
                    'Run a pre-payroll report to verify data',
                    'Set up payroll approval workflow',
                    'Use payslip templates with company branding',
                    'Schedule automatic payroll processing',
                    'Test payroll in sandbox before live processing',
                    'Keep payroll audit trail for compliance'
                ],
                'faqs' => [
                    ['question' => 'How are back-pays calculated?', 'answer' => 'Use the Retroactive Pay function in the Payroll menu.'],
                    ['question' => 'Can I process multiple payrolls per month?', 'answer' => 'Yes, for weekly, bi-weekly, or ad-hoc payments.'],
                    ['question' => 'How are overtime rates configured?', 'answer' => 'Set in Payroll Settings > Overtime Rules.'],
                    ['question' => 'Does the system generate IRP5 certificates?', 'answer' => 'Yes, at year-end or upon employee termination.']
                ]
            ],
            'CG004' => [
                'id' => 'CG004',
                'name' => 'Reporting & Analytics Guide',
                'title' => 'Reporting & Analytics Guide',
                'category' => 'guide',
                'version' => 'v2.2',
                'date' => '2024-02-18',
                'pages' => 65,
                'size' => '2.9 MB',
                'module_name' => 'Reporting',
                'description' => 'Creating custom reports and analyzing HR data within the CRM',
                'steps' => [
                    ['title' => 'Standard Reports', 'description' => 'Access pre-configured reports from the Reports menu'],
                    ['title' => 'Custom Report Builder', 'description' => 'Create personalized reports with specific fields and filters'],
                    ['title' => 'Data Visualization', 'description' => 'Generate charts and graphs from report data'],
                    ['title' => 'Schedule Reports', 'description' => 'Set up automatic report generation and email delivery'],
                    ['title' => 'Export Options', 'description' => 'Download reports in PDF, Excel, or CSV formats'],
                    ['title' => 'Dashboard Widgets', 'description' => 'Add report widgets to main dashboard']
                ],
                'tips' => [
                    'Save frequently used report templates',
                    'Use conditional formatting in Excel exports',
                    'Schedule compliance reports monthly',
                    'Share report links instead of exporting files',
                    'Combine multiple reports into dashboard views'
                ],
                'faqs' => [
                    ['question' => 'Can I create charts from report data?', 'answer' => 'Yes, use the Chart Wizard in the Report Builder.'],
                    ['question' => 'How far back can I report?', 'answer' => 'All historical data since system implementation.'],
                    ['question' => 'Are reports real-time?', 'answer' => 'Yes, reports reflect current data when generated.'],
                    ['question' => 'Can I restrict report access?', 'answer' => 'Yes, set permissions per user role in Security Settings.']
                ]
            ]
        ];
        
        return $this->renderDocumentation($documents[$docId] ?? $documents['CG001']);
    }
    
    /**
     * Generate Compliance Checklist Documentation (3 Documents)
     */
    public function generateComplianceChecklist($docId = 'CP001') {
        $documents = [
            'CP001' => [
                'id' => 'CP001',
                'name' => 'POPIA Compliance Checklist',
                'title' => 'POPIA Compliance Checklist',
                'category' => 'compliance',
                'version' => 'v2.0',
                'date' => '2024-02-01',
                'pages' => 23,
                'size' => '1.2 MB',
                'regulation' => 'POPIA',
                'checklist_title' => 'Protection of Personal Information Act Compliance',
                'description' => 'Complete checklist for ensuring POPIA compliance in HR processes',
                'checklist_items' => [
                    'Information & Transparency' => [
                        'Privacy notice available to all data subjects',
                        'Purpose of processing clearly stated',
                        'Information officer appointed and registered',
                        'Information officer contact details published',
                        'Retention periods communicated',
                        'Rights of data subjects explained',
                        'Consent records maintained'
                    ],
                    'Data Security' => [
                        'Access controls implemented',
                        'Encryption for sensitive data',
                        'Regular security audits conducted',
                        'Incident response plan in place',
                        'Data backup procedures documented',
                        'Firewall and antivirus protection',
                        'Secure disposal procedures'
                    ],
                    'Processing Limitations' => [
                        'Processing on lawful basis only',
                        'Consent obtained where required',
                        'Legitimate interests assessed',
                        'Data minimization practiced',
                        'Purpose limitation enforced',
                        'Processing agreements with operators',
                        'Cross-border transfer restrictions'
                    ],
                    'HR Specific Requirements' => [
                        'Employment contracts include POPIA consent clause',
                        'Employee records secured and access limited',
                        'CCTV usage policy displayed',
                        'Bioptic data consent obtained',
                        'Secure destruction of old records',
                        'Recruitment data retention policy',
                        'Medical information protected'
                    ]
                ]
            ],
            'CP002' => [
                'id' => 'CP002',
                'name' => 'BBBEE Compliance Guide',
                'title' => 'BBBEE Employment Equity & Compliance Guide',
                'category' => 'compliance',
                'version' => 'v1.5',
                'date' => '2024-01-25',
                'pages' => 58,
                'size' => '3.1 MB',
                'regulation' => 'BBBEE',
                'checklist_title' => 'BBBEE Employment Equity Scorecard',
                'description' => 'Understanding BBBEE requirements and scoring for HR departments',
                'checklist_items' => [
                    'Management Control' => [
                        'Black representation at board level',
                        'Black executive management representation',
                        'Black senior management representation',
                        'Black middle management representation',
                        'Black junior management representation',
                        'Black female representation targets',
                        'Black disabled representation'
                    ],
                    'Skills Development' => [
                        'Training expenditure on black employees',
                        'Learnerships for black employees',
                        'Bursaries for black students',
                        'Training programmes registered with SETA',
                        'Skills development facilitator appointed',
                        'Workplace skills plan submitted',
                        'Annual training report filed'
                    ],
                    'Employment Equity' => [
                        'EE plan in place and implemented',
                        'Annual EE report submitted',
                        'EE committee established',
                        'Workforce profile analysis completed',
                        'Employment equity policy documented',
                        'EE notice displayed at workplace',
                        'Consultation with employees conducted'
                    ],
                    'Preferential Procurement' => [
                        'Spend with B-BBEE compliant suppliers',
                        'Supplier verification records maintained',
                        'Procurement policy supports B-BBEE'
                    ]
                ]
            ],
            'CP003' => [
                'id' => 'CP003',
                'name' => 'Workplace Compliance Audit Template',
                'title' => 'Workplace Compliance Audit Template',
                'category' => 'compliance',
                'version' => 'v3.2',
                'date' => '2024-02-14',
                'pages' => 47,
                'size' => '2.4 MB',
                'regulation' => 'General Compliance',
                'checklist_title' => 'Comprehensive Workplace Compliance Audit',
                'description' => 'Template for conducting internal workplace compliance audits',
                'checklist_items' => [
                    'Employment Contracts' => [
                        'All employees have written contracts',
                        'Contracts include all required BCEA clauses',
                        'Probation periods clearly defined',
                        'Notice periods compliant with BCEA',
                        'Job descriptions accurate and current'
                    ],
                    'Leave Records' => [
                        'Annual leave records maintained',
                        'Sick leave certificates on file',
                        'Maternity/paternity leave processed correctly',
                        'Family responsibility leave tracked',
                        'Leave policy communicated to employees'
                    ],
                    'Working Hours' => [
                        'Ordinary hours do not exceed 45/week',
                        'Overtime authorized and compensated',
                        'Meal breaks provided and recorded',
                        'Weekly rest periods observed',
                        'Night work provisions applied'
                    ],
                    'Payroll Compliance' => [
                        'Minimum wage requirements met',
                        'PAYE calculated correctly',
                        'UIF contributions deducted and paid',
                        'SDL contributions calculated',
                        'Payslips issued to all employees',
                        'Wage payment records maintained'
                    ],
                    'Workplace Safety' => [
                        'Risk assessments conducted',
                        'Safety representatives appointed',
                        'Incident register maintained',
                        'First aid equipment available',
                        'Fire extinguishers serviced',
                        'Evacuation plan displayed',
                        'Safety training records kept'
                    ],
                    'Documentation' => [
                        'Employee files complete and secure',
                        'Workplace policies accessible',
                        'Compliance notices displayed',
                        'Previous audit findings resolved',
                        'Corrective action plans implemented'
                    ]
                ]
            ]
        ];
        
        return $this->renderDocumentation($documents[$docId] ?? $documents['CP001']);
    }
    
    /**
     * Get All Documents List for Admin Panel
     */
    public function getAllDocuments() {
        return [
            // Labor Laws (4)
            ['id' => 'LL001', 'name' => 'Basic Conditions of Employment Act Guide', 'category' => 'Labor Law', 'date' => '2024-01-15', 'pages' => 45, 'size' => '2.1 MB', 'version' => 'v2.3'],
            ['id' => 'LL002', 'name' => 'Employment Equity Act Compliance', 'category' => 'Labor Law', 'date' => '2024-02-01', 'pages' => 67, 'size' => '3.4 MB', 'version' => 'v1.8'],
            ['id' => 'LL003', 'name' => 'Labour Relations Act Handbook', 'category' => 'Labor Law', 'date' => '2024-01-28', 'pages' => 89, 'size' => '4.2 MB', 'version' => 'v3.1'],
            ['id' => 'LL004', 'name' => 'Occupational Health & Safety Act', 'category' => 'Labor Law', 'date' => '2024-02-10', 'pages' => 56, 'size' => '2.8 MB', 'version' => 'v2.5'],
            
            // Tax Laws (3)
            ['id' => 'TL001', 'name' => 'PAYE Tax Guide 2024', 'category' => 'Tax', 'date' => '2024-01-20', 'pages' => 38, 'size' => '1.8 MB', 'version' => 'v4.2'],
            ['id' => 'TL002', 'name' => 'UIF Contributions Guide', 'category' => 'Tax', 'date' => '2024-02-05', 'pages' => 42, 'size' => '2.3 MB', 'version' => 'v2.1'],
            ['id' => 'TL003', 'name' => 'Skills Development Levies', 'category' => 'Tax', 'date' => '2024-01-30', 'pages' => 29, 'size' => '1.5 MB', 'version' => 'v1.9'],
            
            // CRM Guides (4)
            ['id' => 'CG001', 'name' => 'Kago HC CRM User Manual', 'category' => 'CRM Guide', 'date' => '2024-02-15', 'pages' => 124, 'size' => '5.2 MB', 'version' => 'v3.4'],
            ['id' => 'CG002', 'name' => 'Employee Management Module Guide', 'category' => 'CRM Guide', 'date' => '2024-02-08', 'pages' => 78, 'size' => '3.7 MB', 'version' => 'v2.8'],
            ['id' => 'CG003', 'name' => 'Payroll Processing Guide', 'category' => 'CRM Guide', 'date' => '2024-02-12', 'pages' => 92, 'size' => '4.1 MB', 'version' => 'v3.0'],
            ['id' => 'CG004', 'name' => 'Reporting & Analytics Guide', 'category' => 'CRM Guide', 'date' => '2024-02-18', 'pages' => 65, 'size' => '2.9 MB', 'version' => 'v2.2'],
            
            // Compliance Guides (3)
            ['id' => 'CP001', 'name' => 'POPIA Compliance Checklist', 'category' => 'Compliance', 'date' => '2024-02-01', 'pages' => 23, 'size' => '1.2 MB', 'version' => 'v2.0'],
            ['id' => 'CP002', 'name' => 'BBBEE Compliance Guide', 'category' => 'Compliance', 'date' => '2024-01-25', 'pages' => 58, 'size' => '3.1 MB', 'version' => 'v1.5'],
            ['id' => 'CP003', 'name' => 'Workplace Compliance Audit Template', 'category' => 'Compliance', 'date' => '2024-02-14', 'pages' => 47, 'size' => '2.4 MB', 'version' => 'v3.2']
        ];
    }
    
    /**
     * Render Complete Documentation Page
     */
    private function renderDocumentation($document) {
        // Set variables for templates
        $doc_id = $document['id'];
        $doc_title = $document['title'];
        $doc_category = $document['category'];
        $doc_version = $document['version'];
        $doc_date = $document['date'];
        
        // Start output buffer
        ob_start();
        
        // Include header
        include $this->templatesDir . 'doc-header.php';
        
        // Document Title Section
        ?>
        <div class="doc-meta">
            <span class="doc-badge <?php echo $document['category']; ?>">
                <?php echo strtoupper($document['category']); ?>
            </span>
            <div style="color: var(--gray-500);">
                <i class="bi bi-calendar"></i> Updated: <?php echo date('M d, Y', strtotime($document['date'])); ?>
                <span style="margin-left: 15px;"><i class="bi bi-tag"></i> <?php echo $document['version']; ?></span>
                <span style="margin-left: 15px;"><i class="bi bi-file-earmark-text"></i> <?php echo $document['pages']; ?> pages</span>
            </div>
        </div>
        
        <h1 class="doc-title"><?php echo $document['title']; ?></h1>
        
        <div class="doc-info-grid">
            <div class="doc-info-item">
                <span class="doc-info-label">Document ID</span>
                <span class="doc-info-value"><?php echo $doc_id; ?></span>
            </div>
            <div class="doc-info-item">
                <span class="doc-info-label">Category</span>
                <span class="doc-info-value"><?php echo ucfirst($document['category']); ?></span>
            </div>
            <div class="doc-info-item">
                <span class="doc-info-label">Version</span>
                <span class="doc-info-value"><?php echo $document['version']; ?></span>
            </div>
            <div class="doc-info-item">
                <span class="doc-info-label">Effective Date</span>
                <span class="doc-info-value"><?php echo date('F j, Y', strtotime($document['date'])); ?></span>
            </div>
        </div>
        
        <p style="font-size: 16px; color: var(--gray-600); margin: 20px 0 30px;">
            <?php echo $document['description']; ?>
        </p>
        <?php
        
        // Render appropriate section based on category
        if ($document['category'] === 'legal') {
            $act_name = $document['act'] ?? '';
            $act_year = $document['act_year'] ?? '';
            $act_description = $document['description'] ?? '';
            $key_requirements = $document['key_requirements'] ?? [];
            $compliance_deadlines = $document['compliance_deadlines'] ?? [];
            $penalties = $document['penalties'] ?? [];
            include $this->templatesDir . 'doc-legal-section.php';
        }
        
        if ($document['category'] === 'tax') {
            $tax_type = $document['tax_type'] ?? '';
            $tax_year = $document['tax_year'] ?? '';
            $tax_rates = $document['tax_rates'] ?? [];
            $submission_dates = $document['submission_dates'] ?? [];
            $employer_responsibilities = $document['employer_responsibilities'] ?? [];
            include $this->templatesDir . 'doc-tax-section.php';
        }
        
        if ($document['category'] === 'guide') {
            $module_name = $document['module_name'] ?? '';
            $steps = $document['steps'] ?? [];
            $tips = $document['tips'] ?? [];
            $faqs = $document['faqs'] ?? [];
            include $this->templatesDir . 'doc-guide-section.php';
        }
        
        if ($document['category'] === 'compliance') {
            $checklist_title = $document['checklist_title'] ?? 'Compliance Checklist';
            $checklist_items = $document['checklist_items'] ?? [];
            $regulation = $document['regulation'] ?? 'Compliance';
            include $this->templatesDir . 'doc-checklist.php';
        }
        
        // Include footer
        include $this->templatesDir . 'doc-footer.php';
        
        return ob_get_clean();
    }
    
    /**
     * Serve Documentation as HTML
     */
    public function serveDocument($docId) {
        if (strpos($docId, 'LL') === 0) {
            echo $this->generateLaborLawGuide($docId);
        } elseif (strpos($docId, 'TL') === 0) {
            echo $this->generateTaxGuide($docId);
        } elseif (strpos($docId, 'CG') === 0) {
            echo $this->generateCRMGuide($docId);
        } elseif (strpos($docId, 'CP') === 0) {
            echo $this->generateComplianceChecklist($docId);
        } else {
            // Default to first document
            echo $this->generateLaborLawGuide('LL001');
        }
    }
}

// Handle direct requests
if (isset($_GET['doc'])) {
    $generator = new DocumentationGenerator();
    $generator->serveDocument($_GET['doc']);
    exit;
}

// Handle JSON request for all documents
if (isset($_GET['list']) && $_GET['list'] === 'all') {
    header('Content-Type: application/json');
    $generator = new DocumentationGenerator();
    echo json_encode($generator->getAllDocuments());
    exit;
}
?>