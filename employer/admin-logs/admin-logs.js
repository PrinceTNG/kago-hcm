
// Admin Logs Alpine.js Component
function adminLogsApp() {
    return {
        loading: false,
        logs: [],
        selectedLog: null,
        showDetailsModal: false,
        alert: {
            message: "",
            type: "info",
        },
        stats: {
            total_actions: 0,
            today_actions: 0,
            active_admins: 0,
            most_active_admin: "None",
        },
        filters: {
            admin: "",
            action_type: "",
            start_date: "",
            end_date: "",
            search: "",
        },
        adminNames: [],
        actionTypes: [],
        currentPage: 1,
        pageSize: 10,
        totalLogs: 0,

        init() {
            console.log("Admin logs app initialized");
            this.loadLogs();
        },

        async loadLogs() {
            this.loading = true;
            try {
                // Build query string from filters (only include non-empty)
                const params = { page: this.currentPage, limit: this.pageSize };
                Object.entries(this.filters).forEach(([key, value]) => {
                    if (value !== "" && value != null) params[key] = value;
                });
                const queryParams = new URLSearchParams(params);

                const response = await fetch(`../../Php/admin-logs/get-logs.php?${queryParams}`, {
                    credentials: 'include'
                });

                if (!response.ok) {
                    throw new Error('Failed to fetch logs');
                }

                const data = await response.json();
                
                if (data.success) {
                    this.logs = data.logs;
                    this.totalLogs = data.total;
                    this.stats = data.stats;
                    this.adminNames = data.filters.admins;
                    this.actionTypes = data.filters.actions;
                    
                    this.showAlert("Admin logs loaded successfully", "success");
                } else {
                    throw new Error(data.message || 'Failed to load logs');
                }
            } catch (error) {
                console.error("Error loading logs:", error);
                this.showAlert("Failed to load admin logs", "error");
                
                // Fallback to sample data
                if (this.logs.length === 0) {
                    this.loadSampleData();
                }
            } finally {
                this.loading = false;
            }
        },

        loadSampleData() {
            // Sample data for demo purposes
            this.logs = [
                {
                    log_id: "LOG001",
                    admin_name: "John Smith",
                    action_type: "create",
                    action_description: "Created new employee record",
                    table_affected: "employees",
                    record_id: "EMP045",
                    ip_address: "192.168.1.100",
                    user_agent: "Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/120.0.0.0",
                    created_at: new Date().toISOString(),
                },
                // ... rest of sample data from original
            ];
            this.totalLogs = this.logs.length;
            this.updateStats();
        },

        updateStats() {
            const today = new Date().toDateString();
            const todayLogs = this.logs.filter(log => 
                new Date(log.created_at).toDateString() === today
            );
            
            const uniqueAdmins = [...new Set(this.logs.map(log => log.admin_name))];
            
            const adminCounts = {};
            this.logs.forEach(log => {
                adminCounts[log.admin_name] = (adminCounts[log.admin_name] || 0) + 1;
            });
            
            let mostActiveAdmin = "None";
            let maxActions = 0;
            Object.entries(adminCounts).forEach(([admin, count]) => {
                if (count > maxActions) {
                    maxActions = count;
                    mostActiveAdmin = admin;
                }
            });
            
            this.stats.total_actions = this.logs.length;
            this.stats.today_actions = todayLogs.length;
            this.stats.active_admins = uniqueAdmins.length;
            this.stats.most_active_admin = mostActiveAdmin;
        },

        async exportLogs() {
            try {
                this.showAlert("Exporting logs to CSV...", "info");
                
                const queryParams = new URLSearchParams({
                    export: 'csv',
                    ...Object.fromEntries(
                        Object.entries(this.filters).filter(([_, value]) => value !== "")
                    )
                });

                const response = await fetch(`../../api/admin-logs.php?${queryParams}`);
                const blob = await response.blob();
                
                // Create download link
                const url = window.URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = `admin-logs-${new Date().toISOString().split('T')[0]}.csv`;
                document.body.appendChild(a);
                a.click();
                window.URL.revokeObjectURL(url);
                document.body.removeChild(a);
                
                this.showAlert("Logs exported successfully", "success");
                
                // Log the export action
                await this.logExportAction();
            } catch (error) {
                console.error("Export error:", error);
                this.showAlert("Failed to export logs", "error");
            }
        },

        async logExportAction() {
            // Log the export action itself
            try {
                await fetch('../../api/admin-logs.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Authorization': `Bearer ${localStorage.getItem('token')}`
                    },
                    body: JSON.stringify({
                        admin_id: localStorage.getItem('admin_id'),
                        admin_name: localStorage.getItem('user_name'),
                        action_type: 'export',
                        action_description: 'Exported admin activity logs to CSV',
                        table_affected: 'admin_activity_logs'
                    })
                });
            } catch (error) {
                console.error('Failed to log export action:', error);
            }
        },

        formatDateTime(dateTimeString) {
            const date = new Date(dateTimeString);
            return date.toLocaleString("en-US", {
                year: "numeric",
                month: "short",
                day: "numeric",
                hour: "2-digit",
                minute: "2-digit",
            });
        },

        timeAgo(dateTimeString) {
            const date = new Date(dateTimeString);
            const now = new Date();
            const seconds = Math.floor((now - date) / 1000);
            
            if (seconds < 60) return "just now";
            
            const minutes = Math.floor(seconds / 60);
            if (minutes < 60) return `${minutes}m ago`;
            
            const hours = Math.floor(minutes / 60);
            if (hours < 24) return `${hours}h ago`;
            
            const days = Math.floor(hours / 24);
            if (days < 7) return `${days}d ago`;
            
            const weeks = Math.floor(days / 7);
            if (weeks < 4) return `${weeks}w ago`;
            
            return "long ago";
        },

        formatActionType(actionType) {
            const actionMap = {
                create: "Create",
                update: "Update",
                delete: "Delete",
                login: "Login",
                logout: "Logout",
                export: "Export",
                read: "View",
                view: "View",
                access: "Access",
                download: "Download",
                upload: "Upload",
                approve: "Approve",
                reject: "Reject",
                reset: "Reset"
            };
            return actionMap[actionType] || actionType.charAt(0).toUpperCase() + actionType.slice(1);
        },

        getInitials(name) {
            return name
                .split(" ")
                .map(part => part[0])
                .join("")
                .toUpperCase();
        },

        get filteredCount() {
            return this.logs.length;
        },

        get hasActiveFilters() {
            return Object.values(this.filters).some((value) => value !== "");
        },

        get pages() {
            const totalPages = Math.ceil(this.totalLogs / this.pageSize);
            return Array.from({ length: Math.min(totalPages, 5) }, (_, i) => i + 1);
        },

        prevPage() {
            if (this.currentPage > 1) {
                this.currentPage--;
                this.loadLogs();
            }
        },

        nextPage() {
            if (this.currentPage * this.pageSize < this.totalLogs) {
                this.currentPage++;
                this.loadLogs();
            }
        },

        goToPage(page) {
            this.currentPage = page;
            this.loadLogs();
        },

        showAlert(message, type = "info") {
            this.alert = { message, type };
            setTimeout(() => {
                this.alert.message = "";
            }, 5000);
        },

        // View log details
        viewLogDetails(log) {
            this.selectedLog = log;
            
            // Parse JSON data if it exists
            if (log.old_data && typeof log.old_data === 'string') {
                this.selectedLog.old_data = JSON.parse(log.old_data);
            }
            if (log.new_data && typeof log.new_data === 'string') {
                this.selectedLog.new_data = JSON.parse(log.new_data);
            }
            if (log.request_data && typeof log.request_data === 'string') {
                this.selectedLog.request_data = JSON.parse(log.request_data);
            }
            
            this.showDetailsModal = true;
        }
    };
}
