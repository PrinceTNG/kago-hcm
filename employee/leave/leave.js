// Use window function pattern to avoid alpine:init race condition with bundle.js
function employeeLeaveApp() {
    return {
        // State variables
        employeeId: localStorage.getItem('employee_id') || 1, // Get from session in production
        leaves: [],
        loading: true,
        submitting: false,
        leaveBalance: {
            annual: 15,
            sick: 30,
            family: 3,
            maternity: 120,
            paternity: 10,
            study: 10,
            unpaid: 0
        },
        stats: {
            pending: 0,
            approved: 0,
            rejected: 0,
            total: 0
        },
        filters: {
            status: '',
            leave_type: '',
            start_date: '',
            end_date: ''
        },
        showNewLeaveModal: false,
        showDetailsModal: false,
        selectedLeave: null,
        alert: {
            type: '',
            message: ''
        },
        attachmentFile: null,
        attachmentFileName: '',
        
        // New leave form data (matches HTML form: leave_type string, start/end date, reason)
        newLeave: {
            leave_type: '',
            start_date: '',
            end_date: '',
            reason: '',
            total_days: 0
        },
        
        // Available leave types
        leaveTypes: [
            { id: 1, code: 'annual', name: 'Annual Leave', max_days: 15 },
            { id: 2, code: 'sick', name: 'Sick Leave', max_days: 30 },
            { id: 3, code: 'family', name: 'Family Responsibility Leave', max_days: 3 },
            { id: 4, code: 'maternity', name: 'Maternity Leave', max_days: 120 },
            { id: 5, code: 'paternity', name: 'Paternity Leave', max_days: 10 },
            { id: 6, code: 'study', name: 'Study Leave', max_days: 10 },
            { id: 7, code: 'unpaid', name: 'Unpaid Leave', max_days: 0 },
            { id: 8, code: 'compulsory', name: 'Compulsory Leave', max_days: 5 }
        ],

        init() {
            console.log('Employee Leave App Initialized');
            this.loadLeaves();
            this.calculateStats();
        },

        // Get API base URL - always use absolute path to Php/leave
        getApiBase() {
            const pathParts = window.location.pathname.split('/').filter(Boolean);
            const buildIdx = pathParts.indexOf('build12');
            if (buildIdx >= 0) {
                const basePath = '/' + pathParts.slice(0, buildIdx + 1).join('/') + '/Php/leave';
                return window.location.origin + basePath;
            }
            return window.location.origin + window.location.pathname.replace(/\/[^/]+\/[^/]+$/, '') + '/../../Php/leave';
        },

        // Load employee's leave requests (Php/leave)
        async loadLeaves() {
            this.loading = true;
            const base = this.getApiBase();
            try {
                const queryParams = new URLSearchParams({
                    employee_id: this.employeeId,
                    page: 1,
                    limit: 50,
                    ...Object.fromEntries(
                        Object.entries(this.filters).filter(([_, value]) => value !== '')
                    )
                }).toString();
                const url = `${base}/get-leaves.php?${queryParams}`;
                console.log('Loading employee leaves from:', url);
                const response = await axios.get(url);
                if (response.data.success) {
                    this.leaves = response.data.data.leaves || [];
                    this.stats.total = response.data.data.total || this.leaves.length;
                    this.calculateStats();
                    if (response.data.data.balances) {
                        this.leaveBalance = {
                            annual: response.data.data.balances.annual ?? this.leaveBalance.annual,
                            sick: response.data.data.balances.sick ?? this.leaveBalance.sick,
                            family: response.data.data.balances.family ?? this.leaveBalance.family,
                            maternity: response.data.data.balances.maternity ?? this.leaveBalance.maternity,
                            paternity: response.data.data.balances.paternity ?? this.leaveBalance.paternity,
                            study: response.data.data.balances.study ?? this.leaveBalance.study,
                            unpaid: response.data.data.balances.unpaid ?? this.leaveBalance.unpaid
                        };
                    }
                    console.log('Employee leaves loaded:', this.leaves.length, 'records');
                } else {
                    console.error('API returned error:', response.data);
                    this.showAlert('error', response.data.message || response.data.error || 'Failed to load leave requests');
                }
            } catch (error) {
                console.error('Error loading leaves:', error);
                console.error('Error details:', error.response ? error.response.data : error.message);
                this.showAlert('error', 'Error loading your leave requests: ' + (error.response ? error.response.status : error.message));
            } finally {
                this.loading = false;
            }
        },

        // Calculate statistics from current leaves
        calculateStats() {
            this.stats.pending = this.leaves.filter(leave => leave.status === 'pending').length;
            this.stats.approved = this.leaves.filter(leave => leave.status === 'approved').length;
            this.stats.rejected = this.leaves.filter(leave => leave.status === 'rejected').length;
            this.stats.total = this.leaves.length;
        },

        closeNewLeaveModal() {
            this.showNewLeaveModal = false;
            this.attachmentFile = null;
            this.attachmentFileName = '';
            const input = document.getElementById('leaveAttachmentInput');
            if (input) input.value = '';
        },

        // View leave details
        async viewLeaveDetails(leave) {
            this.selectedLeave = leave;
            this.showDetailsModal = true;
        },

        // Submit new leave request (Php/leave/submit-leave.php)
        async submitLeaveRequest() {
            console.log('submitLeaveRequest called', JSON.stringify(this.newLeave));
            this.calculateDays();
            if (!this.newLeave.leave_type || !this.newLeave.start_date || !this.newLeave.end_date || !this.newLeave.reason) {
                this.showAlert('error', 'Please fill in all required fields');
                return;
            }
            if (this.newLeave.total_days <= 0) {
                this.showAlert('error', 'End date must be after start date. Please check your dates.');
                return;
            }
            const employeeId = String(localStorage.getItem('employee_id') || this.employeeId || '').trim();
            if (!employeeId) {
                this.showAlert('error', 'Employee session missing. Please log in again.');
                return;
            }
            this.submitting = true;
            try {
                const base = this.getApiBase();
                const url = base + '/submit-leave.php';
                let res;
                if (this.attachmentFile) {
                    const form = new FormData();
                    form.append('employee_id', employeeId);
                    form.append('leave_type', this.newLeave.leave_type);
                    form.append('start_date', this.newLeave.start_date);
                    form.append('end_date', this.newLeave.end_date);
                    form.append('reason', this.newLeave.reason);
                    form.append('attachment', this.attachmentFile);
                    res = await axios.post(url, form);
                } else {
                    res = await axios.post(url, {
                        employee_id: employeeId,
                        leave_type: this.newLeave.leave_type,
                        start_date: this.newLeave.start_date,
                        end_date: this.newLeave.end_date,
                        reason: this.newLeave.reason
                    }, { headers: { 'Content-Type': 'application/json' } });
                }
                if (!res || !res.data || !res.data.success) throw new Error((res && res.data && res.data.message) || 'Submit failed');
                this.newLeave = { leave_type: '', start_date: '', end_date: '', reason: '', total_days: 0 };
                this.attachmentFile = null;
                this.attachmentFileName = '';
                const input = document.getElementById('leaveAttachmentInput');
                if (input) input.value = '';
                this.showNewLeaveModal = false;
                await this.loadLeaves();
                this.showAlert('success', res.data.message || 'Leave request submitted successfully!');
            } catch (error) {
                console.error('Error submitting leave:', error);
                const msg = error.response?.data?.message || error.message || 'Failed to submit leave request';
                this.showAlert('error', msg);
            } finally {
                this.submitting = false;
            }
        },

        // Cancel leave request (Php/leave/update-status.php)
        async cancelLeave(leaveId) {
            if (!confirm('Are you sure you want to cancel this leave request?')) return;
            try {
                const response = await axios.post(`${this.getApiBase()}/update-status.php`, { action: 'cancel', leave_id: leaveId }, { headers: { 'Content-Type': 'application/json' } });
                if (response.data.success) {
                    this.showAlert('success', response.data.message || 'Leave request cancelled successfully');
                    await this.loadLeaves();
                } else {
                    this.showAlert('error', response.data.message || response.data.error || 'Failed to cancel leave request');
                }
            } catch (error) {
                console.error('Error cancelling leave:', error);
                this.showAlert('error', 'Error cancelling leave request');
            }
        },

        // Calculate days between dates when dates change
        calculateDays() {
            if (this.newLeave.start_date && this.newLeave.end_date) {
                const start = new Date(this.newLeave.start_date);
                const end = new Date(this.newLeave.end_date);
                const diffTime = end.getTime() - start.getTime();
                const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24)) + 1;
                this.newLeave.total_days = diffDays > 0 ? diffDays : 0;
            } else {
                this.newLeave.total_days = 0;
            }
        },

        // Get available balance for selected leave type (used in form)
        getAvailableBalance() {
            return this.getLeaveBalance(this.newLeave.leave_type || '');
        },

        // Get leave balance by type code
        getLeaveBalance(leaveTypeCode) {
            switch (leaveTypeCode) {
                case 'annual': return this.leaveBalance.annual;
                case 'sick': return this.leaveBalance.sick;
                case 'family': return this.leaveBalance.family;
                case 'maternity': return this.leaveBalance.maternity;
                case 'paternity': return this.leaveBalance.paternity;
                case 'study': return this.leaveBalance.study;
                case 'unpaid': return this.leaveBalance.unpaid;
                default: return 0;
            }
        },

        // Reset new leave form
        resetNewLeaveForm() {
            this.newLeave = {
                leave_type: '',
                start_date: '',
                end_date: '',
                reason: '',
                total_days: 0
            };
        },

        // Format date for display
        formatDate(dateString) {
            if (!dateString) return 'N/A';
            try {
                const date = new Date(dateString);
                return date.toLocaleDateString('en-GB', {
                    day: '2-digit',
                    month: 'short',
                    year: 'numeric'
                });
            } catch (e) {
                return 'Invalid Date';
            }
        },

        // Format date and time
        formatDateTime(dateTimeString) {
            if (!dateTimeString) return 'N/A';
            try {
                const date = new Date(dateTimeString);
                return date.toLocaleDateString('en-GB', {
                    day: '2-digit',
                    month: 'short',
                    year: 'numeric',
                    hour: '2-digit',
                    minute: '2-digit'
                });
            } catch (e) {
                return 'Invalid Date';
            }
        },

        // Get leave type label
        getLeaveTypeLabel(typeCode) {
            const labels = {
                'annual': 'Annual Leave',
                'sick': 'Sick Leave',
                'family': 'Family Responsibility',
                'maternity': 'Maternity Leave',
                'paternity': 'Paternity Leave',
                'study': 'Study Leave',
                'unpaid': 'Unpaid Leave',
                'compulsory': 'Compulsory Leave',
                'other': 'Other Leave'
            };
            return labels[typeCode] || typeCode;
        },

        // Get leave type by code for form
        getLeaveTypeByCode(code) {
            return this.leaveTypes.find(type => type.code === code) || this.leaveTypes[0];
        },

        // Show alert message
        showAlert(type, message) {
            this.alert = { type, message };
            
            // Auto hide after 5 seconds
            setTimeout(() => {
                this.alert.message = '';
            }, 5000);
        },

        // Reset filters
        resetFilters() {
            this.filters = {
                status: '',
                leave_type: '',
                start_date: '',
                end_date: ''
            };
            this.loadLeaves();
            this.showAlert('info', 'Filters reset to default');
        },

        // Get status color
        getStatusColor(status) {
            switch(status) {
                case 'pending': return 'text-yellow-600 dark:text-yellow-400';
                case 'approved': return 'text-green-600 dark:text-green-400';
                case 'rejected': return 'text-red-600 dark:text-red-400';
                case 'cancelled': return 'text-gray-600 dark:text-gray-400';
                default: return 'text-gray-600 dark:text-gray-400';
            }
        },

        // Get status icon
        getStatusIcon(status) {
            switch(status) {
                case 'pending': return 'bi-clock';
                case 'approved': return 'bi-check-circle';
                case 'rejected': return 'bi-x-circle';
                case 'cancelled': return 'bi-slash-circle';
                default: return 'bi-question-circle';
            }
        },

        // Get leave type color
        getLeaveTypeColor(leaveType) {
            switch(leaveType) {
                case 'annual': return 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400';
                case 'sick': return 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400';
                case 'family': return 'bg-purple-100 text-purple-800 dark:bg-purple-900/30 dark:text-purple-400';
                case 'maternity': return 'bg-pink-100 text-pink-800 dark:bg-pink-900/30 dark:text-pink-400';
                case 'paternity': return 'bg-indigo-100 text-indigo-800 dark:bg-indigo-900/30 dark:text-indigo-400';
                case 'study': return 'bg-teal-100 text-teal-800 dark:bg-teal-900/30 dark:text-teal-400';
                case 'unpaid': return 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300';
                default: return 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-400';
            }
        }
    };
}