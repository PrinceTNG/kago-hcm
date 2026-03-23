// Alpine.js component for the attendance observation dashboard
function attendanceApp() {
  return {
    // State
    loaded: true,
    darkMode: false,
    stickyMenu: false,
    sidebarToggle: false,
    scrollTop: false,

    // Modal states
    showDetailsModal: false,
    selectedAttendance: null,

    // Alert state
    alert: {
      message: "",
      type: "info",
    },

    // Stats
    stats: {
      totalEmployees: 50,
      todayPresent: 42,
      todayAbsent: 5,
      todayLate: 3,
      todayPercentage: 84,
      monthlyAverage: 88,
    },

    // Filters (matching HTML variable names)
    filters: {
      search: "",
      status: "",
      dateRange: "all",
      department: "all",
    },

    // Keep old names for backward compatibility
    searchQuery: "",
    filterOption: "all",
    dateRange: "all",

    // Data
    employees: [],
    departments: [],
    attendanceData: [],
    todayAttendanceList: [],   // Employees with an attendance record today
    todayNoClockInList: [],    // Employees who did NOT clock in today
    showAbsentList: false,     // Toggle to show the \"did not clock in\" list

    // Loading states
    loading: false,
    calendarLoading: false,
    calendarError: null,

    // Alert modal (for showAlert function)
    showAlertModal: false,
    alertModal: {
      type: "info",
      title: "",
      message: "",
      showConfirm: false,
      resolve: null,
    },

    // Calendar instance
    calendar: null,

    // Base URL for API
    apiBaseUrl: "../../Php/attandance/attendance.php",

    // Initialize
    async init() {
      console.log("Attendance tracker app initialized");
      
      // Wait for Alpine to be ready
      await this.$nextTick();

      try {
        // Load employees and departments (connects to same DB as attendance)
        await this.loadEmployees();
        await this.loadDepartments();

        // Load overview stats (today + monthly average)
        await this.loadStats();

        // Load today's attendance list (who attended)
        await this.loadTodayAttendanceList();

        // Initialize calendar
        this.initializeCalendar();
        
        // Sync filter variables
        this.syncFilters();
      } catch (error) {
        console.error("Initialization error:", error);
        this.showAlert(
          "Error",
          "Failed to initialize attendance dashboard",
          "error",
        );
      }
    },
    
    // Sync filter variables between old and new naming
    syncFilters() {
      this.$watch('filters.search', (val) => { this.searchQuery = val; });
      this.$watch('filters.status', (val) => { this.filterOption = val; });
      this.$watch('filters.dateRange', (val) => { this.dateRange = val; });
      this.$watch('searchQuery', (val) => { this.filters.search = val; });
      this.$watch('filterOption', (val) => { this.filters.status = val; });
      this.$watch('dateRange', (val) => { this.filters.dateRange = val; });
    },

    // Initialize calendar
    initializeCalendar() {
      const calendarEl = document.getElementById("calendar");

      if (!calendarEl) {
        console.error("Calendar element not found");
        this.calendarError = "Calendar element not found";
        return;
      }

      try {
        this.calendar = new FullCalendar.Calendar(calendarEl, {
          initialView: "dayGridMonth",
          headerToolbar: {
            left: "prev,next today",
            center: "title",
            right: "dayGridMonth,timeGridWeek,timeGridDay",
          },
          events: this.fetchEvents.bind(this),
          eventClick: this.handleEventClick.bind(this),
          eventContent: this.renderEventContent.bind(this),
          height: "auto",
          navLinks: true,
          editable: false,
          selectable: false,
          dayMaxEvents: true,
          weekends: true,
          eventDidMount: function(info) {
            // Add custom styling to events
            const status = info.event.extendedProps.status;
            if (status === "present") {
              info.el.style.borderLeft = "4px solid #10b981";
            } else if (status === "absent") {
              info.el.style.borderLeft = "4px solid #ef4444";
            } else if (status === "late") {
              info.el.style.borderLeft = "4px solid #f59e0b";
            } else if (status === "leave") {
              info.el.style.borderLeft = "4px solid #8b5cf6";
            } else if (status === "holiday") {
              info.el.style.borderLeft = "4px solid #6366f1";
            } else if (status === "half_day") {
              info.el.style.borderLeft = "4px solid #ec4899";
            }
          }
        });

        this.calendar.render();
      } catch (error) {
        console.error("Calendar initialization error:", error);
        this.calendarError = "Failed to initialize calendar";
      }
    },

    // Fetch events for calendar - View only
    async fetchEvents(info, successCallback, failureCallback) {
      this.calendarLoading = true;
      this.calendarError = null;

      try {
        // Format dates for API
        const startDate = new Date(info.startStr);
        const endDate = new Date(info.endStr);

        const params = new URLSearchParams({
          action: "all_attendance",
          start_date: startDate.toISOString().split("T")[0],
          end_date: endDate.toISOString().split("T")[0],
        });
        if (this.filters.department && this.filters.department !== "all") {
          params.set("department", this.filters.department);
        }

        const response = await fetch(`${this.apiBaseUrl}?${params}`, {
          headers: {
            Accept: "application/json",
          },
        });

        if (!response.ok) {
          throw new Error(`HTTP error! status: ${response.status}`);
        }

        const result = await response.json();

        if (result.status === 'success') {
          let filteredData = result.data;
          
          // Sync filter variables (optional filters applied client-side)
          const searchQuery = this.filters.search || this.searchQuery;
          const filterOption = this.filters.status || this.filterOption;
          const dateRange = this.filters.dateRange || this.dateRange;
          
          // Apply date range filter (so "Present Today" and "This Week" work)
          if (dateRange === 'today') {
            const today = new Date();
            const todayStr = today.getFullYear() + '-' + String(today.getMonth() + 1).padStart(2, '0') + '-' + String(today.getDate()).padStart(2, '0');
            filteredData = filteredData.filter(record => record.attendance_date === todayStr);
          } else if (dateRange === 'week') {
            const now = new Date();
            const day = now.getDay();
            const diffToMonday = day === 0 ? -6 : 1 - day;
            const monday = new Date(now);
            monday.setDate(now.getDate() + diffToMonday);
            const sunday = new Date(monday);
            sunday.setDate(monday.getDate() + 6);
            const pad = n => String(n).padStart(2, '0');
            const weekStart = monday.getFullYear() + '-' + pad(monday.getMonth() + 1) + '-' + pad(monday.getDate());
            const weekEnd = sunday.getFullYear() + '-' + pad(sunday.getMonth() + 1) + '-' + pad(sunday.getDate());
            filteredData = filteredData.filter(record => record.attendance_date >= weekStart && record.attendance_date <= weekEnd);
          }
          
          // Apply search filter
          if (searchQuery) {
            const search = searchQuery.toLowerCase();
            filteredData = filteredData.filter(record => 
              (record.full_name && record.full_name.toLowerCase().includes(search)) ||
              (record.employee_code && record.employee_code.toLowerCase().includes(search))
            );
          }
          
          // Apply status filter
          if (filterOption && filterOption !== 'all') {
            filteredData = filteredData.filter(record => record.status === filterOption);
          }
          
          const events = filteredData.map((record) => ({
            id: record.attendance_id,
            title: `${record.full_name} - ${record.status.toUpperCase()}`,
            start: record.attendance_date,
            allDay: true,
            extendedProps: {
              employee_id: record.employee_id,
              employee_name: record.full_name,
              employee_code: record.employee_code,
              status: record.status,
              department: record.department,
              position: record.position,
              clock_in: record.clock_in,
              clock_out: record.clock_out,
              work_hours: record.work_hours,
              leave_type: record.leave_type,
              leave_reason: record.leave_reason,
              late_reason: record.late_reason,
              absent_reason: record.absent_reason,
              half_day_reason: record.half_day_reason || "",
            },
            backgroundColor: this.getStatusColor(record.status),
            borderColor: this.getStatusColor(record.status),
            textColor: "#ffffff",
          }));

          successCallback(events);
        } else {
          throw new Error(result.message || "Failed to fetch attendance data");
        }
      } catch (error) {
        console.error("Error fetching attendance data:", error);
        this.calendarError = error.message;
        successCallback([]);
      } finally {
        this.calendarLoading = false;
      }
    },

    // Get status color
    getStatusColor(status) {
      const colors = {
        present: "#10b981",
        absent: "#ef4444",
        late: "#f59e0b",
        leave: "#8b5cf6",
        holiday: "#6366f1",
        half_day: "#ec4899",
      };
      return colors[status] || "#6b7280";
    },

    // Render event content - View only
    renderEventContent(eventInfo) {
      const event = eventInfo.event;
      const props = event.extendedProps;
      const status = props.status;

      let timeText = "";
      if (props.clock_in && status === 'present') {
        timeText = `<br><small>In: ${props.clock_in}`;
        if (props.clock_out) {
          timeText += ` | Out: ${props.clock_out}`;
        }
        if (props.work_hours) {
          timeText += ` | ${props.work_hours}h`;
        }
        timeText += `</small>`;
      }

      let reasonText = "";
      if (status === "leave" && props.leave_reason) {
        reasonText = `<br><small>${props.leave_reason.substring(0, 30)}${props.leave_reason.length > 30 ? '...' : ''}</small>`;
      } else if (status === "absent" && props.absent_reason) {
        reasonText = `<br><small>${props.absent_reason.substring(0, 30)}${props.absent_reason.length > 30 ? '...' : ''}</small>`;
      } else if (status === "late" && props.late_reason) {
        reasonText = `<br><small>${props.late_reason.substring(0, 30)}${props.late_reason.length > 30 ? '...' : ''}</small>`;
      } else if (status === "half_day" && props.half_day_reason) {
        reasonText = `<br><small>${props.half_day_reason.substring(0, 30)}${props.half_day_reason.length > 30 ? '...' : ''}</small>`;
      }

      let leaveTypeText = "";
      if (status === "leave" && props.leave_type) {
        leaveTypeText = `<br><small>Type: ${props.leave_type}</small>`;
      }

      return {
        html: `
          <div class="custom-event-content">
            <div class="event-employee">${props.employee_name}</div>
            <div class="event-status">
              ${status.toUpperCase()}
              ${timeText}
              ${leaveTypeText}
              ${reasonText}
            </div>
          </div>
        `,
      };
    },

    // Handle event click - View only (just show alert with details)
    handleEventClick(info) {
      const props = info.event.extendedProps;
      
      let details = `
        <strong>Employee:</strong> ${props.employee_name} (${props.employee_code})<br>
        <strong>Date:</strong> ${info.event.startStr.split("T")[0]}<br>
        <strong>Status:</strong> ${props.status.toUpperCase()}<br>
      `;
      
      if (props.department) {
        details += `<strong>Department:</strong> ${props.department}<br>`;
      }
      
      if (props.position) {
        details += `<strong>Position:</strong> ${props.position}<br>`;
      }
      
      // Show clock in/out times if present
      if (props.clock_in) {
        details += `<strong>Clock In:</strong> ${props.clock_in}<br>`;
      }
      
      if (props.clock_out) {
        details += `<strong>Clock Out:</strong> ${props.clock_out}<br>`;
      }
      
      if (props.work_hours) {
        details += `<strong>Work Hours:</strong> ${props.work_hours} hours<br>`;
      }
      
      if (props.leave_type) {
        details += `<strong>Leave Type:</strong> ${props.leave_type}<br>`;
      }
      
      if (props.leave_reason) {
        details += `<strong>Leave Reason:</strong> ${props.leave_reason}<br>`;
      }
      
      if (props.late_reason) {
        details += `<strong>Late Reason:</strong> ${props.late_reason}<br>`;
      }
      
      if (props.absent_reason) {
        details += `<strong>Absent Reason:</strong> ${props.absent_reason}<br>`;
      }
      
      if (props.half_day_reason) {
        details += `<strong>Half Day Reason:</strong> ${props.half_day_reason}<br>`;
      }

      this.showAlert(
        "Attendance Details",
        details,
        "info"
      );
    },

    // Load employees from same API as attendance (connects employees to employer attendance)
    async loadEmployees() {
      this.loading = true;
      try {
        const params = new URLSearchParams({ action: "get_employees" });
        const response = await fetch(`${this.apiBaseUrl}?${params}`, {
          headers: { Accept: "application/json" },
        });
        if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
        const result = await response.json();
        if (result.status === "success" && Array.isArray(result.data)) {
          this.employees = result.data;
        } else {
          this.employees = [];
        }
      } catch (error) {
        console.error("Error loading employees:", error);
        this.employees = [];
      } finally {
        this.loading = false;
      }
    },

    // Load departments from attendance API (for department filter)
    async loadDepartments() {
      try {
        const params = new URLSearchParams({ action: "get_departments" });
        const response = await fetch(`${this.apiBaseUrl}?${params}`, {
          headers: { Accept: "application/json" },
        });
        if (!response.ok) return;
        const result = await response.json();
        if (result.status === "success" && Array.isArray(result.data)) {
          this.departments = result.data;
        } else {
          this.departments = [];
        }
      } catch (error) {
        console.error("Error loading departments:", error);
        this.departments = [];
      }
    },

    // Refresh calendar and stats
    async refreshCalendar() {
      try {
        await this.loadStats();
        await this.loadTodayAttendanceList();
      } catch (e) {
        console.error("Error refreshing stats:", e);
      }

      if (this.calendar) {
        this.calendar.refetchEvents();
        this.showNotification('Calendar refreshed', 'success');
      } else {
        this.initializeCalendar();
      }
    },

    // Load overview stats (today + monthly average) from backend
    async loadStats() {
      try {
        const today = new Date();
        const todayStr = today.toISOString().split("T")[0];

        // 1) Daily summary for today
        const dailyParams = new URLSearchParams({
          action: "daily_summary",
          date: todayStr,
        });

        const dailyRes = await fetch(`${this.apiBaseUrl}?${dailyParams.toString()}`, {
          headers: { Accept: "application/json" },
        });

        if (dailyRes.ok) {
          const dailyJson = await dailyRes.json();
          if (dailyJson.status === "success" && dailyJson.data) {
            const d = dailyJson.data;
            const totalEmployees = d.total_employees || 0;
            const todayPresent = d.present_count || 0;
            const todayAbsent = d.absent_count || 0;
            const todayLate = d.late_count || 0;
            const todayPercentage =
              totalEmployees > 0
                ? Math.min(100, Math.round((todayPresent / totalEmployees) * 100))
                : 0;

            this.stats.totalEmployees = totalEmployees;
            this.stats.todayPresent = todayPresent;
            this.stats.todayAbsent = todayAbsent;
            this.stats.todayLate = todayLate;
            this.stats.todayPercentage = todayPercentage;
          }
        }

        // 2) Monthly average attendance
        const year = today.getFullYear();
        const month = String(today.getMonth() + 1).padStart(2, "0");
        const monthlyParams = new URLSearchParams({
          action: "monthly_report",
          year: year,
          month: month,
        });

        const monthlyRes = await fetch(`${this.apiBaseUrl}?${monthlyParams.toString()}`, {
          headers: { Accept: "application/json" },
        });

        if (monthlyRes.ok) {
          const monthlyJson = await monthlyRes.json();
          if (monthlyJson.status === "success" && Array.isArray(monthlyJson.data)) {
            let totalRatio = 0;
            let daysWithData = 0;

            monthlyJson.data.forEach((day) => {
              const total = day.total_employees || 0;
              const present = day.present_count || 0;
              if (total > 0) {
                // Cap ratio at 1 so we never show > 100% (e.g. from bad data)
                const ratio = Math.min(1, present / total);
                totalRatio += ratio;
                daysWithData++;
              }
            });

            this.stats.monthlyAverage =
              daysWithData > 0 ? Math.round((totalRatio / daysWithData) * 100) : 0;
          }
        }
      } catch (error) {
        console.error("Error loading attendance stats:", error);
      }
    },

    // Load list of all employees who attended today (for "Who attended today" and "did not clock in" sections)
    async loadTodayAttendanceList() {
      try {
        const today = new Date();
        const todayStr = today.toISOString().split("T")[0];
        const params = new URLSearchParams({
          action: "all_attendance",
          start_date: todayStr,
          end_date: todayStr,
        });
        if (this.filters.department && this.filters.department !== "all") {
          params.set("department", this.filters.department);
        }
        const response = await fetch(`${this.apiBaseUrl}?${params}`, {
          headers: { Accept: "application/json" },
        });
        if (!response.ok) throw new Error("Failed to fetch today's attendance");
        const result = await response.json();
        if (result.status === "success" && Array.isArray(result.data)) {
          // Sort: present first, then by name
          this.todayAttendanceList = result.data.sort((a, b) => {
            const order = { present: 0, late: 1, half_day: 2, leave: 3, holiday: 4, absent: 5 };
            const ai = order[a.status] ?? 6;
            const bi = order[b.status] ?? 6;
            if (ai !== bi) return ai - bi;
            return (a.full_name || "").localeCompare(b.full_name || "");
          });

          // Build map of today's attendance by employee_id to detect "no clock in"
          const byEmployee = new Map();
          result.data.forEach((row) => {
            const id = row.employee_id;
            if (!byEmployee.has(id)) byEmployee.set(id, []);
            byEmployee.get(id).push(row);
          });

          // Employees who did NOT clock in today:
          // - No attendance record at all today, OR
          // - All today's records for that employee have empty/null clock_in
          if (Array.isArray(this.employees) && this.employees.length > 0) {
            const noClockIn = [];
            this.employees.forEach((emp) => {
              const recs = byEmployee.get(emp.employee_id) || [];
              const hasClockIn = recs.some((r) => r.clock_in);
              if (!hasClockIn) {
                noClockIn.push(emp);
              }
            });
            // Sort absent list by name
            this.todayNoClockInList = noClockIn.sort((a, b) =>
              (a.full_name || "").localeCompare(b.full_name || "")
            );
          } else {
            this.todayNoClockInList = [];
          }
        } else {
          this.todayAttendanceList = [];
          this.todayNoClockInList = [];
        }
      } catch (error) {
        console.error("Error loading today attendance list:", error);
        this.todayAttendanceList = [];
        this.todayNoClockInList = [];
      }
    },

    // Apply filters
    applyFilters() {
      this.refreshCalendar();
    },

    // Clear all filters
    clearFilters() {
      this.searchQuery = "";
      this.filterOption = "all";
      this.dateRange = "all";
      this.filters.search = "";
      this.filters.status = "";
      this.filters.dateRange = "all";
      this.filters.department = "all";
      this.refreshCalendar();
      this.showNotification('Filters cleared', 'info');
    },
    
    // Quick filter presets
    quickFilterPresent() {
      this.filterOption = "present";
      this.dateRange = "today";
      this.filters.status = "present";
      this.filters.dateRange = "today";
      this.showAbsentList = false;
      this.refreshCalendar();
      if (this.calendar) {
        this.calendar.changeView('timeGridDay');
        this.calendar.gotoDate(new Date());
      }
      this.showNotification('Showing present employees today', 'info');
    },
    
    quickFilterAbsent() {
      this.filterOption = "absent";
      this.dateRange = "today";
      this.filters.status = "absent";
      this.filters.dateRange = "today";
      this.showAbsentList = true;
      this.refreshCalendar();
      this.showNotification('Showing employees who did not clock in today', 'info');

      // Smooth-scroll to the "did not clock in" section if it exists
      this.$nextTick(() => {
        const el = document.getElementById('no-clockin-section');
        if (el) {
          el.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
      });
    },
    
    quickFilterThisWeek() {
      this.filterOption = "";
      this.dateRange = "week";
      this.filters.status = "";
      this.filters.dateRange = "week";
      this.showAbsentList = false;
      this.refreshCalendar();
      if (this.calendar) {
        this.calendar.changeView('timeGridWeek');
        this.calendar.gotoDate(new Date());
      }
      this.showNotification('Showing this week\'s attendance', 'info');
    },
    
    // Load attendance (for compatibility with HTML)
    async loadAttendance() {
      this.refreshCalendar();
    },
    
    // Format date helper
    formatDate(dateString) {
      if (!dateString) return '';
      const date = new Date(dateString);
      return date.toLocaleDateString("en-US", {
        year: "numeric",
        month: "short",
        day: "numeric",
      });
    },
    
    // Update stats helper
    updateStats() {
      // In a real implementation, this would fetch from API
      // For now, keeping the sample stats
    },
    
    // Check if filters are active
    get hasActiveFilters() {
      return (this.filters.search && this.filters.search !== '') || 
             (this.filters.status && this.filters.status !== '' && this.filters.status !== 'all') || 
             (this.filters.dateRange && this.filters.dateRange !== 'all') ||
             (this.filters.department && this.filters.department !== 'all');
    },
    
    // View attendance details
    viewAttendanceDetails(event) {
      this.selectedAttendance = {
        employee_id: event.extendedProps.employee_id,
        employee_name: event.extendedProps.employee_name,
        employee_code: event.extendedProps.employee_code,
        department: event.extendedProps.department,
        position: event.extendedProps.position,
        date: event.start,
        status: event.extendedProps.status,
        check_in: event.extendedProps.clock_in,
        check_out: event.extendedProps.clock_out,
        total_hours: event.extendedProps.work_hours,
        overtime: event.extendedProps.overtime,
        notes: event.extendedProps.leave_reason || event.extendedProps.late_reason || event.extendedProps.absent_reason || ''
      };
      this.showDetailsModal = true;
    },
    
    // Export single attendance record
    exportAttendance(attendance) {
      if (!attendance) return;
      const data = `Employee: ${attendance.employee_name} (${attendance.employee_code})\nDate: ${this.formatDate(attendance.date)}\nStatus: ${attendance.status}\nDepartment: ${attendance.department || 'N/A'}\nPosition: ${attendance.position || 'N/A'}\nCheck In: ${attendance.check_in || 'N/A'}\nCheck Out: ${attendance.check_out || 'N/A'}\nTotal Hours: ${attendance.total_hours || 'N/A'}\nNotes: ${attendance.notes || 'N/A'}`;
      const blob = new Blob([data], { type: 'text/plain' });
      const url = window.URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = `attendance_${attendance.employee_code}_${this.formatDate(attendance.date)}.txt`;
      document.body.appendChild(a);
      a.click();
      document.body.removeChild(a);
      window.URL.revokeObjectURL(url);
      this.showNotification("Record exported successfully", "success");
    },
    
    // Show notification (toast message)
    showNotification(message, type = 'info') {
      // Create notification element
      const notification = document.createElement('div');
      notification.className = `fixed top-4 right-4 z-[99999] px-6 py-4 rounded-lg shadow-lg transform transition-all duration-300 translate-x-full ${
        type === 'success' ? 'bg-green-500 text-white' :
        type === 'error' ? 'bg-red-500 text-white' :
        type === 'warning' ? 'bg-yellow-500 text-white' :
        'bg-blue-500 text-white'
      }`;
      
      notification.innerHTML = `
        <div class="flex items-center gap-3">
          <i class="bi ${
            type === 'success' ? 'bi-check-circle' :
            type === 'error' ? 'bi-x-circle' :
            type === 'warning' ? 'bi-exclamation-triangle' :
            'bi-info-circle'
          } text-xl"></i>
          <span class="font-medium">${message}</span>
        </div>
      `;
      
      document.body.appendChild(notification);
      
      // Animate in
      setTimeout(() => {
        notification.classList.remove('translate-x-full');
      }, 10);
      
      // Auto-remove after 3 seconds
      setTimeout(() => {
        notification.classList.add('translate-x-full');
        setTimeout(() => notification.remove(), 300);
      }, 3000);
    },

    // Export filtered attendance data to CSV
    exportToCSV() {
      if (!this.calendar) return;
      
      const events = this.calendar.getEvents();
      if (events.length === 0) {
        this.showNotification('No data to export', 'warning');
        return;
      }
      
      // Create CSV content
      let csv = 'Employee Code,Employee Name,Date,Status,Clock In,Clock Out,Work Hours,Department,Position\n';
      
      events.forEach(event => {
        const props = event.extendedProps;
        csv += `"${props.employee_code}","${props.employee_name}","${event.startStr}","${props.status}","${props.clock_in || 'N/A'}","${props.clock_out || 'N/A'}","${props.work_hours || 'N/A'}","${props.department || ''}","${props.position || ''}"\n`;
      });
      
      // Download CSV
      const blob = new Blob([csv], { type: 'text/csv' });
      const url = window.URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = `attendance_export_${new Date().toISOString().split('T')[0]}.csv`;
      document.body.appendChild(a);
      a.click();
      document.body.removeChild(a);
      window.URL.revokeObjectURL(url);
      
      this.showNotification('Attendance data exported successfully', 'success');
    },
    
    // Print attendance report
    printReport() {
      if (!this.calendar) return;
      
      const events = this.calendar.getEvents();
      if (events.length === 0) {
        this.showNotification('No data to print', 'warning');
        return;
      }
      
      // Create print window
      const printWindow = window.open('', '_blank');
      printWindow.document.write(`
        <html>
        <head>
          <title>Attendance Report</title>
          <style>
            body { font-family: Arial, sans-serif; margin: 20px; }
            h1 { color: #2563eb; }
            table { width: 100%; border-collapse: collapse; margin-top: 20px; }
            th, td { border: 1px solid #ddd; padding: 12px; text-align: left; }
            th { background-color: #2563eb; color: white; }
            tr:nth-child(even) { background-color: #f9fafb; }
            .status-badge { 
              padding: 4px 8px; 
              border-radius: 4px; 
              font-size: 12px; 
              font-weight: bold; 
            }
            .status-present { background-color: #10b981; color: white; }
            .status-absent { background-color: #ef4444; color: white; }
            .status-late { background-color: #f59e0b; color: white; }
            .status-leave { background-color: #8b5cf6; color: white; }
            @media print {
              button { display: none; }
            }
          </style>
        </head>
        <body>
          <h1>Attendance Report</h1>
          <p>Generated on: ${new Date().toLocaleString()}</p>
          <p>Total Records: ${events.length}</p>
          <button onclick="window.print()" style="padding: 10px 20px; background: #2563eb; color: white; border: none; border-radius: 4px; cursor: pointer; margin-bottom: 20px;">Print Report</button>
          <table>
            <thead>
              <tr>
                <th>Date</th>
                <th>Employee</th>
                <th>Status</th>
                <th>Clock In</th>
                <th>Clock Out</th>
                <th>Hours</th>
                <th>Department</th>
              </tr>
            </thead>
            <tbody>
              ${events.map(event => {
                const props = event.extendedProps;
                return `
                  <tr>
                    <td>${event.startStr}</td>
                    <td>${props.employee_name} (${props.employee_code})</td>
                    <td><span class="status-badge status-${props.status}">${props.status.toUpperCase()}</span></td>
                    <td>${props.clock_in || 'N/A'}</td>
                    <td>${props.clock_out || 'N/A'}</td>
                    <td>${props.work_hours || 'N/A'}</td>
                    <td>${props.department || ''}</td>
                  </tr>
                `;
              }).join('')}
            </tbody>
          </table>
        </body>
        </html>
      `);
      printWindow.document.close();
      
      this.showNotification('Print preview opened', 'success');
    },

    // Show alert modal (for messages/errors only)
    showAlert(title, message, type = "info") {
      return new Promise((resolve) => {
        this.alertModal = {
          title,
          message,
          type,
          showConfirm: false,
          resolve,
        };

        this.showAlertModal = true;

        this.handleAlertConfirm = () => {
          this.showAlertModal = false;
          resolve(true);
        };
      });
    },

    // Handle alert confirm
    handleAlertConfirm() {
      if (this.alertModal.resolve) {
        this.alertModal.resolve(true);
      }
      this.showAlertModal = false;
    },
  };
}