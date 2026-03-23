// Js/leave-request-page.js
// Use window function pattern to avoid alpine:init race condition with bundle.js

// API base URL: always point to Php/leave (never to employer/leave/leave.php)
var LEAVE_API_BASE = (function () {
    var origin = window.location.origin || (window.location.protocol + '//' + window.location.host);
    var path = window.location.pathname || '';
    if (path.indexOf('/build12/') !== -1) {
        return origin + '/build12/Php/leave';
    }
    return origin + '/Php/leave';
})();

function leaveApp() {
    return {
        // State variables
        leaves: [],
        loading: true,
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
            end_date: '',
            search: ''
        },
        pagination: {
            currentPage: 1,
            pageSize: 10,
            totalLeaves: 0,
            totalPages: 1
        },
        showDetailsModal: false,
        showRejectModalFlag: false,
        selectedLeave: null,
        rejectionReason: '',
        rejecting: false,
        alert: {
            type: '',
            message: ''
        },

        init() {
            console.log('Leave Management Component Initialized');
            this.loadLeaves();
        },

        // Top-level aliases so HTML can use totalLeaves, currentPage, pageSize directly
        get totalLeaves() {
            return this.pagination.totalLeaves;
        },
        
        get currentPage() {
            return this.pagination.currentPage;
        },
        
        get pageSize() {
            return this.pagination.pageSize;
        },
        
        get totalPages() {
            return this.pagination.totalPages;
        },

        // COMPUTED PROPERTIES
        get computedTotalLeaves() {
            return this.pagination.totalLeaves;
        },
        
        get computedCurrentPage() {
            return this.pagination.currentPage;
        },
        
        get computedPageSize() {
            return this.pagination.pageSize;
        },
        
        get computedTotalPages() {
            return this.pagination.totalPages;
        },
        
        get hasActiveFilters() {
            return Object.values(this.filters).some(value => value !== '');
        },
        
        get filteredCount() {
            return this.leaves.length;
        },
        
        get pages() {
            const total = this.pagination.totalPages;
            const current = this.pagination.currentPage;
            const pages = [];
            
            // Show first 3 pages
            for (let i = 1; i <= Math.min(3, total); i++) {
                pages.push(i);
            }
            
            if (current > 5) {
                pages.push('...');
            }
            
            // Show pages around current
            for (let i = Math.max(4, current - 1); i <= Math.min(total - 3, current + 1); i++) {
                if (!pages.includes(i)) {
                    pages.push(i);
                }
            }
            
            if (current < total - 4) {
                pages.push('...');
            }
            
            // Show last 3 pages
            for (let i = Math.max(total - 2, current + 2); i <= total; i++) {
                if (!pages.includes(i) && i > 0) {
                    pages.push(i);
                }
            }
            
            return pages.filter((p, i, arr) => p === '...' ? arr.indexOf(p) === i : true);
        },

        async loadLeaves() {
            this.loading = true;
            try {
                const queryParams = new URLSearchParams({
                    page: this.pagination.currentPage,
                    limit: this.pagination.pageSize,
                    ...Object.fromEntries(
                        Object.entries(this.filters).filter(([_, value]) => value !== '')
                    )
                }).toString();

                const url = LEAVE_API_BASE + '/get-leaves.php?' + queryParams;
                console.log('Loading leaves from:', url);
                const response = await axios.get(url);
                
                if (response.data.success) {
                    this.leaves = response.data.data.leaves || [];
                    this.pagination.totalLeaves = response.data.data.total || 0;
                    this.pagination.totalPages = response.data.data.total_pages || response.data.data.pages || 1;
                    if (response.data.data.stats) {
                        this.stats = {
                            pending: response.data.data.stats.pending || 0,
                            approved: response.data.data.stats.approved || 0,
                            rejected: response.data.data.stats.rejected || 0,
                            total: response.data.data.stats.total ?? this.pagination.totalLeaves
                        };
                    }
                    console.log('Leaves loaded successfully:', this.leaves.length, 'records');
                } else {
                    console.error('API returned error:', response.data);
                    this.showAlert('error', response.data.message || response.data.error || 'Failed to load leave requests');
                }
            } catch (error) {
                console.error('Error loading leaves:', error);
                console.error('Error details:', error.response ? error.response.data : error.message);
                this.showAlert('error', 'Error loading leave requests: ' + (error.response ? error.response.status : error.message));
            } finally {
                this.loading = false;
            }
        },

        async viewLeaveDetails(leave) {
            try {
                const response = await axios.get(LEAVE_API_BASE + '/get-leaves.php?action=get&id=' + leave.leave_id);
                if (response.data.success) {
                    this.selectedLeave = response.data.data;
                    this.showDetailsModal = true;
                } else {
                    this.showAlert('error', response.data.message || 'Failed to load leave details');
                }
            } catch (error) {
                console.error('Error loading leave details:', error);
                this.showAlert('error', 'Error loading leave details');
            }
        },

        async approveLeave(leaveId) {
            if (!confirm('Are you sure you want to approve this leave request?')) return;
            try {
                const response = await axios.post(LEAVE_API_BASE + '/update-status.php', { action: 'approve', leave_id: leaveId }, { headers: { 'Content-Type': 'application/json' } });
                if (response.data.success) {
                    this.showAlert('success', response.data.message || 'Leave request approved successfully');
                    this.loadLeaves();
                    if (this.showDetailsModal) this.showDetailsModal = false;
                } else {
                    this.showAlert('error', response.data.message || 'Failed to approve leave request');
                }
            } catch (error) {
                console.error('Error approving leave:', error);
                this.showAlert('error', 'Error approving leave request');
            }
        },

        showRejectModal(leave) {
            this.selectedLeave = leave;
            this.rejectionReason = '';
            this.showRejectModalFlag = true;
        },

        async rejectLeave() {
            if (!this.rejectionReason.trim()) {
                this.showAlert('error', 'Please provide a rejection reason');
                return;
            }

            this.rejecting = true;

            try {
                const response = await axios.post(LEAVE_API_BASE + '/update-status.php', { action: 'reject', leave_id: this.selectedLeave.leave_id, reason: this.rejectionReason }, { headers: { 'Content-Type': 'application/json' } });
                if (response.data.success) {
                    this.showAlert('success', response.data.message || 'Leave request rejected successfully');
                    this.loadLeaves();
                    this.showRejectModalFlag = false;
                    if (this.showDetailsModal) this.showDetailsModal = false;
                } else {
                    this.showAlert('error', response.data.message || 'Failed to reject leave request');
                }
            } catch (error) {
                console.error('Error rejecting leave:', error);
                this.showAlert('error', 'Error rejecting leave request');
            } finally {
                this.rejecting = false;
            }
        },

        async cancelLeave(leaveId) {
            if (!confirm('Are you sure you want to cancel this leave request?')) return;
            try {
                const response = await axios.post(LEAVE_API_BASE + '/update-status.php', { action: 'cancel', leave_id: leaveId }, { headers: { 'Content-Type': 'application/json' } });
                if (response.data.success) {
                    this.showAlert('success', response.data.message || 'Leave request cancelled successfully');
                    this.loadLeaves();
                } else {
                    this.showAlert('error', response.data.message || 'Failed to cancel leave request');
                }
            } catch (error) {
                console.error('Error cancelling leave:', error);
                this.showAlert('error', 'Error cancelling leave request');
            }
        },

        goToPage(page) {
            if (page >= 1 && page <= this.pagination.totalPages) {
                this.pagination.currentPage = page;
                this.loadLeaves();
            }
        },

        nextPage() {
            if (this.pagination.currentPage < this.pagination.totalPages) {
                this.pagination.currentPage++;
                this.loadLeaves();
            }
        },

        prevPage() {
            if (this.pagination.currentPage > 1) {
                this.pagination.currentPage--;
                this.loadLeaves();
            }
        },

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

        getInitials(name) {
            if (!name) return '??';
            return name
                .split(' ')
                .map(word => word[0])
                .join('')
                .toUpperCase()
                .substring(0, 2);
        },

        getLeaveTypeLabel(typeCode) {
            const labels = {
                'annual': 'Annual Leave',
                'sick': 'Sick Leave',
                'maternity': 'Maternity Leave',
                'paternity': 'Paternity Leave',
                'study': 'Study Leave',
                'unpaid': 'Unpaid Leave',
                'other': 'Other Leave'
            };
            return labels[typeCode] || typeCode;
        },

        showAlert(type, message) {
            this.alert = { type, message };
            
            setTimeout(() => {
                this.alert.message = '';
            }, 5000);
        },

        resetFilters() {
            this.filters = {
                status: '',
                leave_type: '',
                start_date: '',
                end_date: '',
                search: ''
            };
            this.pagination.currentPage = 1;
            this.loadLeaves();
            this.showAlert('info', 'Filters reset to default');
        }
    };
}