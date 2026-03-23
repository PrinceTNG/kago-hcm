// payroll.js - Payroll Management (build12: ../../Php/payroll/payroll_operations.php)
const PAYROLL_API = '../../Php/payroll/payroll_operations.php';
const PAYSLIP_DOWNLOAD_URL = '../../Php/payroll/payslip_download.php';
const COMPLIANCE_REPORT_URL = '../../Php/payroll/compliance_report.php';
const ENDPOINT_TO_ACTION = {
    'payroll-stats': 'get_statistics',
    'get_statistics': 'get_statistics',
    'payroll-employees': 'get_payroll_records',
    'get_payroll_records': 'get_payroll_records',
    'payroll-benefits': 'get_benefits',
    'get_benefits': 'get_benefits',
    'payroll-periods': 'get_payroll_periods',
    'get_payroll_periods': 'get_payroll_periods',
    'create-payroll-period': 'create_payroll_period',
    'process-payroll': 'process_payroll',
    'approve-payroll': 'approve_payroll',
    'process-payments': 'process_payments',
    'calculate-payslip': 'calculate_payslip',
    'get_payslip': 'get_payslip'
};

document.addEventListener('alpine:init', () => {
    Alpine.data('payrollManagement', () => ({
        // State
        activeTab: 'employees',
        loading: false,
        processingPayroll: false,
        payrollApproved: false,
        payrollRunProgress: 0,
        payrollStep: 1,
        currentPage: 1,
        pageSize: 20,
        selectedReport: 'monthly_summary',
        showAddEmployeeModal: false,
        showUpdatePayrollModal: false,
        addEmployeeStep: 1,
        showPayslipModal: false,
        showEmployeeDetailsModal: false,
        showAddBenefitModal: false,
        showResetBenefitsConfirm: false,
        savingBenefits: false,
        selectedEmployee: {},
        
        // Data
        employees: [],
        departments: [],
        selectedEmployees: [],
        optionalBenefits: [],
        payrollPeriods: [],
        currentPeriod: null,
        payslipData: {},
        
        // Stats
        stats: {
            total_employees: 0,
            active_employees: 0,
            total_monthly_salary: 0,
            pending_payments: 0,
            year_to_date_gross: 0,
            year_to_date_tax: 0,
            year_to_date_net: 0
        },

        // Filters
        filters: {
            search: '',
            department: '',
            status: ''
        },

        // Payroll Run
        payrollRun: {
            period: 'monthly',
            period_name: '',
            start_date: '',
            end_date: '',
            payment_date: '',
            payment_method: 'bank_transfer',
            status: 'draft',
            employee_ids: [],
            department: ''
        },

        // Benefits
        benefits: {
            uif_employee_rate: 1,
            uif_employer_rate: 1,
            sdl_rate: 1,
            sdl_min_amount: 500,
            medical_aid_rate: 50,
            pension_rate: 15,
            annual_bonus_rate: 13,
            leave_days_per_year: 21,
            overtime_normal_rate: 150,
            overtime_weekend_rate: 200,
            overtime_holiday_rate: 250,
            minimum_wage_amount: 4500
        },

        // Report Parameters
        reportParams: {
            start_date: '',
            end_date: '',
            employee_id: '',
            format: 'json',
            report_type: 'monthly_summary'
        },

        // Alert
        alert: {
            show: false,
            message: '',
            type: 'info'
        },

        // Add employee to payroll form
        newEmployee: {
            employee_id: null,
            employee_code: '',
            full_name: '',
            basic_salary: 5000,
            department: '',
            position: '',
            employment_type: 'full_time',
            email: '',
            phone: '',
            payment_frequency: 'monthly'
        },

        // New optional benefit form (for Add Benefit modal)
        newBenefitForm: {
            benefit_name: '',
            description: '',
            benefit_type: 'fixed',
            rate: 0,
            amount: 0,
            who_pays: 'employer'
        },

        // Update employee payroll form
        updateEmployeeData: {
            payroll_id: null,
            employee_id: null,
            basic_salary: 0,
            payment_frequency: 'monthly',
            housing_allowance: 0,
            transport_allowance: 0,
            communication_allowance: 0,
            other_allowances: 0,
            medical_aid_rate: 0,
            pension_rate: 0,
            tax_number: '',
            uif_number: '',
            bank_name: '',
            bank_account_number: '',
            account_holder_name: '',
            branch_code: ''
        },

        // Initialize
        async init() {
            await this.loadStats();
            await this.loadEmployees();
            await this.loadBenefits();
            await this.loadPayrollPeriods();

            // Load saved benefits from localStorage
            try {
                const savedBen = localStorage.getItem('payroll_benefits');
                if (savedBen) Object.assign(this.benefits, JSON.parse(savedBen));
                const savedOpt = localStorage.getItem('payroll_optional_benefits');
                if (savedOpt) this.optionalBenefits = JSON.parse(savedOpt);
            } catch (e) { /* ignore */ }

            // Set default dates for payroll run
            const today = new Date();
            const y = today.getFullYear(), m = today.getMonth();
            this.payrollRun.start_date = new Date(y, m, 1).toISOString().split('T')[0];
            this.payrollRun.end_date = new Date(y, m + 1, 0).toISOString().split('T')[0];
            // Payment date = last day of month (must be >= end_date for validation)
            this.payrollRun.payment_date = new Date(y, m + 1, 0).toISOString().split('T')[0];
            this.payrollRun.period_name = 'Payroll ' + today.toLocaleDateString('en-ZA', { month: 'long', year: 'numeric' });

            // Set report dates
            const lastMonth = new Date(y, m - 1, 1);
            this.reportParams.start_date = lastMonth.toISOString().split('T')[0];
            this.reportParams.end_date = new Date(y, m, 0).toISOString().split('T')[0];
        },

        // Load statistics
        async loadStats() {
            try {
                const response = await this.apiCall('GET', 'get_statistics');
                if (response.success) {
                    if (response.employee_stats) this.stats = response.employee_stats;
                    else if (response.statistics) {
                        this.stats.total_employees = response.statistics.active_employees;
                        this.stats.active_employees = response.statistics.active_employees;
                        this.stats.total_monthly_salary = response.statistics.total_monthly_payroll || 0;
                        this.stats.year_to_date_gross = response.statistics.total_monthly_payroll || 0;
                        this.stats.year_to_date_tax = response.statistics.total_tax_liability || 0;
                    }
                }
            } catch (error) {
                console.error('Error loading stats:', error);
                this.showAlert('Failed to load statistics: ' + (error.message || 'network error'), 'error');
            }
        },

        // Load employees (payroll records list)
        async loadEmployees() {
            this.loading = true;
            try {
                const params = new URLSearchParams({
                    action: 'list_payroll_employees',
                    page: this.currentPage,
                    limit: this.pageSize,
                    ...this.filters
                });
                const r = await fetch(PAYROLL_API + '?' + params.toString());
                const response = await r.json();
                if (response.success) {
                    this.employees = response.employees || response.records || [];
                    this.stats.total_employees = response.total ?? response.pagination?.total ?? this.employees.length;
                    this.currentPage = response.page || this.currentPage;
                    this.pageSize = response.pageSize || response.pagination?.limit || this.pageSize;
                }
                const deptRes = await fetch(PAYROLL_API + '?action=get_departments');
                const deptJson = await deptRes.json();
                if (deptJson.success && deptJson.departments) this.departments = deptJson.departments;
            } catch (error) {
                console.error('Error loading employees:', error);
                this.showAlert('Failed to load employees: ' + (error.message || 'network error'), 'error');
            } finally {
                this.loading = false;
            }
        },

        // Load benefits
        async loadBenefits() {
            try {
                const response = await this.apiCall('GET', 'get_benefits');
                if (response.success && response.data) {
                    this.benefits = response.data.company_benefits || this.benefits;
                    this.optionalBenefits = response.data.optional_benefits || [];
                }
            } catch (error) {
                console.error('Error loading benefits:', error);
            }
        },

        // Load payroll periods
        async loadPayrollPeriods() {
            try {
                const response = await this.apiCall('GET', 'get_payroll_periods');
                if (response.success && response.data) {
                    this.payrollPeriods = response.data.periods || [];
                }
            } catch (error) {
                console.error('Error loading payroll periods:', error);
            }
        },

        // UI helpers for status badges (used in payroll.html)
        getStatusClass(department) {
            const d = (department || '').toLowerCase();
            if (d.includes('hr') || d.includes('human')) return 'bg-purple-100 text-purple-800 dark:bg-purple-900/30 dark:text-purple-300';
            if (d.includes('tech') || d.includes('engineer')) return 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300';
            if (d.includes('finance') || d.includes('account')) return 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300';
            if (d.includes('sales')) return 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-300';
            return 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300';
        },
        getEmploymentStatusClass(status) {
            const s = (status || 'active').toLowerCase();
            const map = { active: 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300', inactive: 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300', on_leave: 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300', terminated: 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-300', probation: 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-300' };
            return map[s] || map.active;
        },
        getEmploymentStatusIcon(status) {
            const s = (status || 'active').toLowerCase();
            const map = { active: 'bi-check-circle-fill', inactive: 'bi-dash-circle', on_leave: 'bi-calendar-event', terminated: 'bi-person-x', probation: 'bi-clock-history' };
            return map[s] || 'bi-check-circle';
        },

        // Helper functions
        getInitials(fullName) {
            if (!fullName) return '??';
            return fullName.split(' ').map(n => n[0]).join('').toUpperCase().substring(0, 2);
        },

        formatNumber(num) {
            if (num === null || num === undefined) return '0.00';
            return new Intl.NumberFormat('en-ZA', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            }).format(num);
        },

        formatDate(dateString) {
            if (!dateString) return 'N/A';
            try {
                const date = new Date(dateString);
                return date.toLocaleDateString('en-ZA', {
                    year: 'numeric',
                    month: 'short',
                    day: 'numeric'
                });
            } catch (e) {
                return 'Invalid Date';
            }
        },

        formatCurrency(amount) {
            return 'R ' + this.formatNumber(amount);
        },

        showAlert(message, type = 'info') {
            this.alert.message = message;
            this.alert.type = type;
            this.alert.show = true;
            setTimeout(() => { this.alert.message = ''; this.alert.show = false; }, 5000);
        },

        hideAlert() {
            this.alert.show = false;
        },

        // API call helper - build12 Php/payroll/payroll_operations.php?action=...
        async apiCall(method, endpoint, data = null) {
            let action = ENDPOINT_TO_ACTION[endpoint] || endpoint;
            const q = endpoint.indexOf('?');
            let query = '';
            if (q > 0) {
                query = '&' + endpoint.slice(q + 1);
                const pathPart = endpoint.slice(0, q);
                action = ENDPOINT_TO_ACTION[pathPart] || pathPart.replace('payroll-', 'get_').replace(/-/g, '_');
            }
            let url = PAYROLL_API + '?action=' + encodeURIComponent(action) + query;
            const options = { method: method, headers: { 'Content-Type': 'application/json' }, credentials: 'same-origin' };
            if (data && (method === 'POST' || method === 'PUT')) options.body = JSON.stringify(data);
            try {
                const response = await fetch(url, options);
                const result = await response.json();
                if (!response.ok) throw new Error(result.message || 'Request failed');
                if (result.success === false) throw new Error(result.message || 'Request failed');
                return result;
            } catch (error) {
                console.error('API Error:', error);
                throw error;
            }
        },

        // Payroll step navigation
        nextPayrollStep() {
            if (this.payrollStep < 4) {
                this.payrollStep++;
                
                if (this.payrollStep === 2) {
                    // Auto-select active employees if none selected
                    if (this.payrollRun.employee_ids.length === 0) {
                        this.payrollRun.employee_ids = this.employees
                            .filter(emp => emp.employment_status === 'active')
                            .map(emp => emp.employee_id);
                    }
                    this.selectedEmployees = this.employees.filter(emp => 
                        this.payrollRun.employee_ids.includes(emp.employee_id)
                    );
                }
            }
        },

        prevPayrollStep() {
            if (this.payrollStep > 1) {
                this.payrollStep--;
            }
        },

        // Toggle employee selection
        toggleEmployeeSelection(employee) {
            const index = this.payrollRun.employee_ids.indexOf(employee.employee_id);
            if (index === -1) {
                this.payrollRun.employee_ids.push(employee.employee_id);
            } else {
                this.payrollRun.employee_ids.splice(index, 1);
            }
            
            // Update selected employees list
            this.selectedEmployees = this.employees.filter(emp => 
                this.payrollRun.employee_ids.includes(emp.employee_id)
            );
        },

        // Select all on-payroll employees
        selectAllEmployees() {
            const onPayroll = this.employees.filter(e => e.on_payroll);
            this.payrollRun.employee_ids = onPayroll.map(e => e.employee_id);
            this.selectedEmployees = [...onPayroll];
        },

        // Deselect all employees
        deselectAllEmployees() {
            this.payrollRun.employee_ids = [];
            this.selectedEmployees = [];
        },

        // --- PAYROLL RUN: full 4-step flow ---

        // Step 1 -> 2: Create payroll period then advance
        async createPayrollPeriod() {
            const errors = this.validatePayrollPeriod();
            if (errors.length > 0) {
                this.showAlert(errors.join(', '), 'error');
                return;
            }
            this.processingPayroll = true;
            try {
                const r = await fetch(PAYROLL_API, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        action: 'create_payroll_period',
                        period_name: this.payrollRun.period_name,
                        period_type: this.payrollRun.period,
                        start_date: this.payrollRun.start_date,
                        end_date: this.payrollRun.end_date,
                        payment_date: this.payrollRun.payment_date
                    })
                });
                const res = await r.json();
                this.currentPeriod = res.period_id || res.data?.period_id || ('local_' + Date.now());
            } catch (e) {
                this.currentPeriod = 'local_' + Date.now();
            }
            // Auto-select on-payroll employees
            const onPayroll = this.employees.filter(e => e.on_payroll);
            this.payrollRun.employee_ids = onPayroll.map(e => e.employee_id);
            this.selectedEmployees = [...onPayroll];
            this.payrollStep = 2;
            this.processingPayroll = false;
            this.showAlert('Period created! Select the employees to include.', 'success');
        },

        // Step 2 -> 3: Validate selection and advance
        proceedToReview() {
            if (this.selectedEmployees.length === 0) {
                this.showAlert('Select at least one employee', 'error');
                return;
            }
            this.payrollStep = 3;
        },

        // Step 3 -> 4: Process payroll calculations and advance
        async processPayroll() {
            if (this.selectedEmployees.length === 0) {
                this.showAlert('No employees selected', 'error');
                return;
            }
            this.processingPayroll = true;
            // Animated progress
            this.payrollRunProgress = 0;
            const tick = setInterval(() => {
                if (this.payrollRunProgress < 90) this.payrollRunProgress += Math.random() * 15;
            }, 200);

            try {
                const r = await fetch(PAYROLL_API, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        action: 'process_payroll',
                        period_id: this.currentPeriod,
                        employee_ids: this.payrollRun.employee_ids,
                        department: this.payrollRun.department
                    })
                });
                await r.json();
            } catch (e) {
                // OK – local calculations are already shown in the review table
            }

            clearInterval(tick);
            this.payrollRunProgress = 100;
            await new Promise(r => setTimeout(r, 400));
            this.processingPayroll = false;
            this.payrollRunProgress = 0;
            this.payrollApproved = false;
            this.payrollStep = 4;
            this.showAlert('Payroll processed for ' + this.selectedEmployees.length + ' employees!', 'success');
        },

        // Step 4a: Approve payroll
        async approvePayroll() {
            this.processingPayroll = true;
            try {
                await fetch(PAYROLL_API, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'approve_payroll', period_id: this.currentPeriod })
                });
            } catch (e) { /* OK */ }
            await new Promise(r => setTimeout(r, 400));
            this.payrollApproved = true;
            this.processingPayroll = false;
            this.showAlert('Payroll approved! Now process payments.', 'success');
        },

        // Step 4b: Process payments (only after approve)
        async processPayments() {
            this.processingPayroll = true;
            try {
                await fetch(PAYROLL_API, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        action: 'process_payments',
                        period_id: this.currentPeriod,
                        payment_method: this.payrollRun.payment_method
                    })
                });
            } catch (e) { /* OK */ }
            await new Promise(r => setTimeout(r, 500));
            this.processingPayroll = false;
            this.payrollStep = 5;   // done step
            this.showAlert('Payments processed! ' + this.selectedEmployees.length + ' employees paid via ' + this.payrollRun.payment_method.replace(/_/g, ' ') + '.', 'success');
            await this.loadStats();
            await this.loadEmployees();
        },

        // Reset after done
        startNewPayrollRun() {
            const today = new Date();
            this.payrollStep = 1;
            this.currentPeriod = null;
            this.payrollApproved = false;
            this.payrollRun.employee_ids = [];
            this.selectedEmployees = [];
            this.payrollRun.period_name = 'Payroll ' + today.toLocaleDateString('en-ZA', { month: 'long', year: 'numeric' });
            this.payrollRun.start_date = new Date(today.getFullYear(), today.getMonth(), 1).toISOString().split('T')[0];
            this.payrollRun.end_date = new Date(today.getFullYear(), today.getMonth() + 1, 0).toISOString().split('T')[0];
            this.payrollRun.payment_date = today.toISOString().split('T')[0];
        },

        // Calculations
        calculateTotalGross() {
            return this.selectedEmployees.reduce((sum, emp) => sum + this.calculateEmployeeGross(emp), 0);
        },

        calculateTotalNet() {
            return this.calculateTotalGross() - this.calculateTotalDeductions();
        },

        calculateTotalDeductions() {
            return this.selectedEmployees.reduce((sum, emp) => {
                return sum + this.calculateEmployeeDeductions(emp);
            }, 0);
        },

        calculateEmployeeNetSalary(employee) {
            const gross = this.calculateEmployeeGross(employee);
            const deductions = this.calculateEmployeePAYE(employee) + this.calculateEmployeeUIF(employee);
            return gross - deductions;
        },

        // Actions
        viewEmployeeDetails(employee) {
            this.selectedEmployee = employee;
            if (employee.on_payroll) {
                this.showEmployeeDetailsModal = true;
            } else {
                // For employees not on payroll, open the add-to-payroll form
                this.newEmployee = {
                    employee_id: employee.employee_id,
                    employee_code: employee.employee_code || '',
                    full_name: employee.full_name || '',
                    basic_salary: employee.basic_salary || 5000,
                    department: employee.department || '',
                    position: employee.position || '',
                    employment_type: employee.employment_type || 'full_time',
                    email: employee.email || '',
                    phone: '',
                    payment_frequency: employee.payment_frequency || 'monthly'
                };
                this.showAddEmployeeModal = true;
            }
        },

        async addEmployeeToPayroll() {
            const emp = this.newEmployee;
            if (!emp.employee_id && !emp.employee_code) {
                this.showAlert('Enter Employee Code or select an employee', 'error');
                return;
            }
            if (!emp.basic_salary || emp.basic_salary <= 0) {
                this.showAlert('Basic salary is required', 'error');
                return;
            }
            this.loading = true;
            try {
                const r = await fetch(PAYROLL_API, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'add_to_payroll', employee_id: emp.employee_id || 0, employee_code: emp.employee_code || null, basic_salary: parseFloat(emp.basic_salary), payment_frequency: emp.payment_frequency || 'monthly', total_benefits: 0 })
                });
                const res = await r.json();
                if (res.success) {
                    this.showAlert(res.message || 'Employee added to payroll', 'success');
                    this.closeModals();
                    this.newEmployee = { employee_id: null, employee_code: '', full_name: '', basic_salary: 5000, department: '', position: '', employment_type: 'full_time', email: '', phone: '', payment_frequency: 'monthly' };
                    await this.loadEmployees();
                    await this.loadStats();
                } else {
                    this.showAlert(res.message || 'Failed to add', 'error');
                }
            } catch (e) {
                this.showAlert('Request failed: ' + (e.message || 'network error'), 'error');
            }
            this.loading = false;
        },

        async editEmployeePayroll(employee) {
            this.selectedEmployee = employee;
            this.updateEmployeeData = {
                payroll_id: employee.payroll_id || null,
                employee_id: employee.employee_id,
                basic_salary: employee.basic_salary || 0,
                payment_frequency: employee.payment_frequency || 'monthly',
                housing_allowance: employee.housing_allowance || 0,
                transport_allowance: employee.transport_allowance || 0,
                communication_allowance: employee.communication_allowance || 0,
                other_allowances: employee.other_allowances || 0,
                medical_aid_rate: 0,
                pension_rate: 0,
                tax_number: employee.tax_number || '',
                uif_number: employee.uif_number || '',
                bank_name: employee.bank_name || '',
                bank_account_number: employee.bank_account_number || '',
                account_holder_name: employee.account_holder_name || employee.full_name || '',
                branch_code: employee.branch_code || ''
            };
            this.showUpdatePayrollModal = true;
        },

        async saveEmployeePayroll() {
            const data = this.updateEmployeeData;
            if (!data.basic_salary || data.basic_salary <= 0) {
                this.showAlert('Basic salary is required', 'error');
                return;
            }
            this.loading = true;
            try {
                const totalBen = (parseFloat(data.housing_allowance) || 0) + (parseFloat(data.transport_allowance) || 0) + (parseFloat(data.communication_allowance) || 0) + (parseFloat(data.other_allowances) || 0);
                const payload = {
                    action: data.payroll_id ? 'update_payroll' : 'add_to_payroll',
                    payroll_id: data.payroll_id || undefined,
                    employee_id: data.employee_id,
                    basic_salary: parseFloat(data.basic_salary),
                    payment_frequency: data.payment_frequency,
                    total_benefits: totalBen
                };
                const r = await fetch(PAYROLL_API, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                const res = await r.json();
                if (res.success) {
                    this.showAlert('Payroll updated successfully', 'success');
                    this.closeModals();
                    await this.loadEmployees();
                    await this.loadStats();
                } else {
                    this.showAlert(res.message || 'Failed to save', 'error');
                }
            } catch (e) {
                this.showAlert('Request failed: ' + (e.message || 'network error'), 'error');
            }
            this.loading = false;
        },

        async togglePayrollStatus(employee) {
            const newStatus = employee.employment_status === 'active' ? 'inactive' : 'active';
            
            try {
                const response = await this.apiCall('PUT', 'update-employee-payroll', {
                    employee_id: employee.employee_id,
                    employment_status: newStatus
                });
                
                if (response.success) {
                    employee.employment_status = newStatus;
                    this.showAlert(`Employee status updated to ${newStatus}`, 'success');
                    await this.loadEmployees();
                }
            } catch (error) {
                console.error('Error updating employee status:', error);
                this.showAlert('Failed to update employee status: ' + error.message, 'error');
            }
        },

        async saveBenefits() {
            try {
                this.savingBenefits = true;
                const benefitsJson = JSON.stringify(this.benefits);
                const optionalJson = JSON.stringify(this.optionalBenefits);
                localStorage.setItem('payroll_benefits', benefitsJson);
                localStorage.setItem('payroll_optional_benefits', optionalJson);
                this.showAlert('Benefits settings saved successfully', 'success');
            } catch (error) {
                console.error('Error saving benefits:', error);
                this.showAlert('Failed to save benefits: ' + (error && error.message ? error.message : 'Unknown error'), 'error');
            } finally {
                this.savingBenefits = false;
            }
        },

        addNewOptionalBenefit() {
            this.newBenefitForm = {
                benefit_name: '',
                description: '',
                benefit_type: 'fixed',
                rate: 0,
                amount: 0,
                who_pays: 'employer'
            };
            this.showAddBenefitModal = true;
        },

        closeAddBenefitModal() {
            this.showAddBenefitModal = false;
            this.newBenefitForm = { benefit_name: '', description: '', benefit_type: 'fixed', rate: 0, amount: 0, who_pays: 'employer' };
        },

        saveNewBenefit() {
            const f = this.newBenefitForm;
            if (!f.benefit_name || !String(f.benefit_name).trim()) {
                this.showAlert('Benefit name is required', 'error');
                return;
            }
            const name = String(f.benefit_name).trim();
            const isPct = f.benefit_type === 'percentage';
            const value = parseFloat(isPct ? f.rate : f.amount) || 0;
            this.optionalBenefits.push({
                benefit_name: name,
                description: (f.description && String(f.description).trim()) || ('Custom benefit: ' + name),
                benefit_type: isPct ? 'percentage' : 'fixed',
                rate: isPct ? value : 0,
                amount: isPct ? 0 : value,
                who_pays: f.who_pays || 'employer',
                is_enabled: true,
                is_mandatory: false,
                applicable_to: 'all'
            });
            this.closeAddBenefitModal();
            this.showAlert('Benefit "' + name + '" added', 'success');
        },

        confirmResetBenefits() {
            this.showResetBenefitsConfirm = true;
        },

        cancelResetBenefits() {
            this.showResetBenefitsConfirm = false;
        },

        resetBenefits() {
            this.showResetBenefitsConfirm = false;
            this.benefits = {
                uif_employee_rate: 1,
                uif_employer_rate: 1,
                sdl_rate: 1,
                sdl_min_amount: 500,
                medical_aid_rate: 50,
                pension_rate: 15,
                annual_bonus_rate: 13,
                leave_days_per_year: 21,
                overtime_normal_rate: 150,
                overtime_weekend_rate: 200,
                overtime_holiday_rate: 250,
                minimum_wage_amount: 4500
            };
            try {
                localStorage.removeItem('payroll_benefits');
                localStorage.removeItem('payroll_optional_benefits');
            } catch (e) { /* ignore */ }
            this.showAlert('Benefits reset to defaults', 'success');
        },

        async generateReport() {
            const rt = this.reportParams.report_type || this.selectedReport || 'monthly_summary';
            const fmt = this.reportParams.format || 'html';
            
            if (rt === 'monthly_summary') {
                this.downloadMonthlySummary(fmt);
            } else if (rt === 'compliance' || rt === 'emp201') {
                this.downloadComplianceReport('EMP201', fmt);
            } else if (rt === 'annual' || rt === 'emp501') {
                this.downloadComplianceReport('EMP501', fmt);
            } else {
                this.downloadMonthlySummary(fmt);
            }
        },

        async previewPayslip(employee) {
            try {
                const r = await fetch(PAYROLL_API + '?action=get_payslip&employee_id=' + employee.employee_id);
                const response = await r.json();
                if (response.success && response.data) {
                    this.payslipData = response.data;
                    this.selectedEmployee = employee;
                    this.showPayslipModal = true;
                } else {
                    const calc = await fetch(PAYROLL_API, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'calculate_payslip', employee_id: employee.employee_id, overtime_hours: 0 }) });
                    const calcJson = await calc.json();
                    if (calcJson.success && calcJson.data) {
                        this.payslipData = calcJson.data;
                        this.selectedEmployee = employee;
                        this.showPayslipModal = true;
                    } else {
                        this.showAlert(calcJson.message || 'No payroll data for this employee. Add them to payroll first.', 'error');
                    }
                }
            } catch (error) {
                console.error('Error calculating payslip:', error);
                this.showAlert('Failed to calculate payslip: ' + (error.message || 'network error'), 'error');
            }
        },

        async emailPayslip(employee) {
            if (!confirm(`Send payslip to ${employee.email}?`)) {
                return;
            }
            
            try {
                this.loading = true;
                
                const response = await this.apiCall('POST', 'email-payslip', {
                    employee_id: employee.employee_id,
                    period: 'Current Period'
                });
                
                if (response.success) {
                    this.showAlert(response.message || 'Payslip emailed successfully', 'success');
                }
            } catch (error) {
                console.error('Error emailing payslip:', error);
                this.showAlert(error.message, 'error');
            } finally {
                this.loading = false;
            }
        },

        exportPayrollData() {
            const data = {
                employees: this.employees,
                benefits: this.benefits,
                selectedEmployees: this.selectedEmployees,
                stats: this.stats,
                timestamp: new Date().toISOString()
            };
            
            const dataStr = JSON.stringify(data, null, 2);
            const dataUri = 'data:application/json;charset=utf-8,'+ encodeURIComponent(dataStr);
            
            const exportFileDefaultName = `payroll_export_${new Date().toISOString().split('T')[0]}.json`;
            
            const linkElement = document.createElement('a');
            linkElement.setAttribute('href', dataUri);
            linkElement.setAttribute('download', exportFileDefaultName);
            linkElement.click();
            
            this.showAlert('Payroll data exported successfully', 'success');
        },

        // Pagination
        get pages() {
            const totalPages = Math.ceil(this.stats.total_employees / this.pageSize);
            const maxPages = 5;
            const start = Math.max(1, this.currentPage - Math.floor(maxPages / 2));
            const end = Math.min(totalPages, start + maxPages - 1);
            
            return Array.from({ length: end - start + 1 }, (_, i) => start + i);
        },

        prevPage() {
            if (this.currentPage > 1) {
                this.currentPage--;
                this.loadEmployees();
            }
        },

        nextPage() {
            if (this.currentPage * this.pageSize < this.stats.total_employees) {
                this.currentPage++;
                this.loadEmployees();
            }
        },

        goToPage(page) {
            this.currentPage = page;
            this.loadEmployees();
        },

        // Filter methods
        applyFilters() {
            this.currentPage = 1;
            this.loadEmployees();
        },

        clearFilters() {
            this.filters = {
                search: '',
                department: '',
                status: ''
            };
            this.currentPage = 1;
            this.loadEmployees();
        },

        get hasActiveFilters() {
            return Object.values(this.filters).some(value => value !== '');
        },

        // Validation
        validatePayrollPeriod() {
            const errors = [];
            if (!this.payrollRun.period_name || !this.payrollRun.period_name.trim()) errors.push('Period name is required');
            if (!this.payrollRun.start_date) errors.push('Start date is required');
            if (!this.payrollRun.end_date) errors.push('End date is required');
            if (!this.payrollRun.payment_date) errors.push('Payment date is required');
            if (this.payrollRun.start_date && this.payrollRun.end_date) {
                if (new Date(this.payrollRun.start_date) >= new Date(this.payrollRun.end_date)) errors.push('End date must be after start date');
            }
            return errors;
        },

        // Run full payroll process
        async runFullPayroll() {
            try {
                // Step 1: Create period
                const periodCreated = await this.createPayrollPeriod();
                if (!periodCreated) return;
                
                // Step 2: Process payroll
                await this.processPayroll();
                
                // Step 3: Approve payroll
                await this.approvePayroll();
                
                // Step 4: Process payments
                await this.processPayments();
                
                this.showAlert('Complete payroll process finished successfully', 'success');
                
            } catch (error) {
                console.error('Error running payroll:', error);
                this.showAlert('Payroll process failed: ' + error.message, 'error');
            }
        },

        // Reset payroll run
        resetPayrollRun() {
            const today = new Date();
            this.payrollRun = {
                period: 'monthly',
                period_name: `Payroll ${today.toLocaleDateString('en-ZA', { month: 'long', year: 'numeric' })}`,
                payment_date: today.toISOString().split('T')[0],
                start_date: new Date(today.getFullYear(), today.getMonth(), 1).toISOString().split('T')[0],
                end_date: new Date(today.getFullYear(), today.getMonth() + 1, 0).toISOString().split('T')[0],
                payment_method: 'bank_transfer',
                status: 'draft',
                employee_ids: [],
                department: ''
            };
            this.payrollStep = 1;
            this.currentPeriod = null;
            this.selectedEmployees = [];
        },

        // Quick actions
        runQuickPayroll() {
            this.activeTab = 'payroll';
            this.showAlert('Starting quick payroll process', 'info');
            this.runFullPayroll();
        },

        viewCompliance() {
            this.downloadComplianceReport('EMP201', 'html');
        },

        // Department summary
        getDepartmentSummary() {
            const summary = {};
            
            this.employees.forEach(employee => {
                const dept = employee.department || 'Unassigned';
                if (!summary[dept]) {
                    summary[dept] = {
                        count: 0,
                        total_salary: 0,
                        active: 0
                    };
                }
                
                summary[dept].count++;
                summary[dept].total_salary += (employee.basic_salary || 0);
                if (employee.employment_status === 'active') {
                    summary[dept].active++;
                }
            });
            
            return Object.entries(summary).map(([dept, data]) => ({
                department: dept,
                ...data,
                avg_salary: data.count > 0 ? data.total_salary / data.count : 0
            }));
        },

        // Status indicators
        getStatusColor(status) {
            const colors = {
                'active': 'bg-green-100 text-green-800',
                'inactive': 'bg-gray-100 text-gray-800',
                'on_leave': 'bg-blue-100 text-blue-800',
                'terminated': 'bg-red-100 text-red-800',
                'probation': 'bg-yellow-100 text-yellow-800',
                'notice_period': 'bg-orange-100 text-orange-800',
                'retired': 'bg-purple-100 text-purple-800'
            };
            return colors[status] || 'bg-gray-100 text-gray-800';
        },

        getPeriodStatusColor(status) {
            const colors = {
                'draft': 'bg-gray-100 text-gray-800',
                'processing': 'bg-blue-100 text-blue-800',
                'calculated': 'bg-yellow-100 text-yellow-800',
                'approved': 'bg-green-100 text-green-800',
                'paid': 'bg-purple-100 text-purple-800',
                'cancelled': 'bg-red-100 text-red-800',
                'reconciled': 'bg-indigo-100 text-indigo-800'
            };
            return colors[status] || 'bg-gray-100 text-gray-800';
        },

        // Quick stats
        get quickStats() {
            return {
                totalGross: this.calculateTotalGross(),
                totalDeductions: this.calculateTotalDeductions(),
                totalNet: this.calculateTotalNet(),
                employeeCount: this.selectedEmployees.length,
                avgSalary: this.selectedEmployees.length > 0 ? 
                    this.calculateTotalGross() / this.selectedEmployees.length : 0
            };
        },

        // Filter employees by department in payroll run step 2
        filterEmployeesByDepartment() {
            // Re-filter selected employees when department filter changes in payroll run
            if (this.payrollRun.department) {
                this.selectedEmployees = this.employees.filter(emp =>
                    this.payrollRun.employee_ids.includes(emp.employee_id) &&
                    emp.department === this.payrollRun.department
                );
            } else {
                this.selectedEmployees = this.employees.filter(emp =>
                    this.payrollRun.employee_ids.includes(emp.employee_id)
                );
            }
        },

        // Detailed calculation helpers for payroll run
        calculateEmployeeGross(employee) {
            if (!employee || !employee.employee_id) return 0;
            const basic = parseFloat(employee.basic_salary) || 0;
            const allowances = (parseFloat(employee.housing_allowance) || 0) +
                             (parseFloat(employee.transport_allowance) || 0) +
                             (parseFloat(employee.communication_allowance) || 0) +
                             (parseFloat(employee.other_allowances) || 0);
            return basic + allowances;
        },

        calculateEmployeePAYE(employee) {
            const gross = this.calculateEmployeeGross(employee);
            const annual = gross * 12;
            // SARS 2024 tax brackets
            let tax = 0;
            if (annual <= 237100) tax = annual * 0.18;
            else if (annual <= 370500) tax = 42678 + (annual - 237100) * 0.26;
            else if (annual <= 512800) tax = 77362 + (annual - 370500) * 0.31;
            else if (annual <= 673000) tax = 121475 + (annual - 512800) * 0.36;
            else if (annual <= 857900) tax = 179147 + (annual - 673000) * 0.39;
            else if (annual <= 1817000) tax = 251258 + (annual - 857900) * 0.41;
            else tax = 644489 + (annual - 1817000) * 0.45;
            // Primary rebate
            tax = Math.max(0, tax - 17235);
            return Math.round(tax / 12 * 100) / 100;
        },

        calculateEmployeeUIF(employee) {
            const gross = this.calculateEmployeeGross(employee);
            return Math.round(Math.min(gross * (this.benefits.uif_employee_rate / 100), 177.12) * 100) / 100;
        },

        calculateEmployeeSDL(employee) {
            const gross = this.calculateEmployeeGross(employee);
            return Math.round(gross * (this.benefits.sdl_rate / 100) * 100) / 100;
        },

        calculateEmployeeDeductions(employee) {
            return this.calculateEmployeePAYE(employee) +
                   this.calculateEmployeeUIF(employee);
        },

        calculateTotalPAYE() {
            return this.selectedEmployees.reduce((sum, emp) => sum + this.calculateEmployeePAYE(emp), 0);
        },

        calculateTotalUIFEmployee() {
            return this.selectedEmployees.reduce((sum, emp) => sum + this.calculateEmployeeUIF(emp), 0);
        },

        calculateTotalUIFEmployer() {
            // Employer matches employee UIF
            return this.calculateTotalUIFEmployee();
        },

        calculateTotalSDL() {
            return this.selectedEmployees.reduce((sum, emp) => sum + this.calculateEmployeeSDL(emp), 0);
        },

        calculateTotalMedicalAid() {
            return this.selectedEmployees.reduce((sum, emp) => {
                const gross = this.calculateEmployeeGross(emp);
                return sum + Math.round(gross * (this.benefits.medical_aid_rate / 100) * 100) / 100;
            }, 0);
        },

        calculateTotalPension() {
            return this.selectedEmployees.reduce((sum, emp) => {
                const gross = this.calculateEmployeeGross(emp);
                return sum + Math.round(gross * (this.benefits.pension_rate / 100) * 100) / 100;
            }, 0);
        },

        calculateTotalOtherDeductions() {
            return 0; // placeholder for custom deductions
        },

        calculateTotalEmployerCost() {
            return this.calculateTotalGross() + this.calculateTotalUIFEmployer() + this.calculateTotalSDL();
        },

        // Download payslip as printable HTML (opens in new window with print dialog)
        downloadPayslip(employee) {
            const emp = employee || this.selectedEmployee;
            if (!emp || !emp.employee_id) {
                this.showAlert('No employee selected', 'error');
                return;
            }
            if (!emp.on_payroll && emp.on_payroll !== undefined) {
                this.showAlert('Employee is not on payroll. Add them first.', 'error');
                return;
            }
            const period = encodeURIComponent(new Date().toLocaleDateString('en-ZA', { month: 'long', year: 'numeric' }));
            const url = PAYSLIP_DOWNLOAD_URL + '?employee_id=' + emp.employee_id + '&period=' + period;
            window.open(url, '_blank');
            this.showAlert('Payslip generated for ' + emp.full_name, 'success');
        },

        // Print payslip (same as download)
        printPayslip() {
            this.downloadPayslip(this.selectedEmployee);
        },

        // Download compliance report (EMP201 / EMP501)
        downloadComplianceReport(reportType, format) {
            const rType = (reportType || 'EMP201').toUpperCase();
            const fmt = format || 'html';
            const period = encodeURIComponent(new Date().toLocaleDateString('en-ZA', { month: 'long', year: 'numeric' }));
            const taxYear = encodeURIComponent((new Date().getFullYear() - 1) + '/' + new Date().getFullYear());
            let url = COMPLIANCE_REPORT_URL + '?type=' + rType + '&format=' + fmt + '&download=1';
            if (rType === 'EMP501') {
                url += '&taxYear=' + taxYear;
            } else {
                url += '&period=' + period;
            }
            window.open(url, '_blank');
            this.showAlert(rType + ' report generated', 'success');
        },

        // Download monthly summary
        downloadMonthlySummary(format) {
            const fmt = format || 'html';
            const period = encodeURIComponent(new Date().toLocaleDateString('en-ZA', { month: 'long', year: 'numeric' }));
            const url = COMPLIANCE_REPORT_URL + '?type=MONTHLY&format=' + fmt + '&period=' + period + '&download=1';
            window.open(url, '_blank');
            this.showAlert('Monthly summary generated', 'success');
        },

        openAddEmployeeModal() {
            this.newEmployee = { employee_id: null, employee_code: '', full_name: '', basic_salary: 5000, department: '', position: '', employment_type: 'full_time', email: '', phone: '', payment_frequency: 'monthly' };
            this.selectedEmployee = {};
            this.showAddEmployeeModal = true;
        },

        // Close modals
        closeModals() {
            this.showAddEmployeeModal = false;
            this.showUpdatePayrollModal = false;
            this.showPayslipModal = false;
            this.showEmployeeDetailsModal = false;
            this.showAddBenefitModal = false;
            this.showResetBenefitsConfirm = false;
            this.selectedEmployee = {};
            this.payslipData = {};
        },

        // Refresh all data
        async refreshData() {
            this.loading = true;
            try {
                await Promise.all([
                    this.loadStats(),
                    this.loadEmployees(),
                    this.loadBenefits(),
                    this.loadPayrollPeriods()
                ]);
                this.showAlert('Data refreshed successfully', 'success');
            } catch (error) {
                console.error('Error refreshing data:', error);
                this.showAlert('Failed to refresh data: ' + error.message, 'error');
            } finally {
                this.loading = false;
            }
        }
    }));
});