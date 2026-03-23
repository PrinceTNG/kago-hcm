class AttendanceManager {
  constructor() {
    this.currentEvent = null;
    this.initializeCalendar();
    this.initializeEventListeners();
    this.loadEmployees();
    this.loadDepartments();
  }

  initializeCalendar() {
    const calendarEl = document.getElementById("calendar");

    this.calendar = new FullCalendar.Calendar(calendarEl, {
      initialView: "dayGridMonth",
      headerToolbar: {
        left: "prev,next today",
        center: "title",
        right: "dayGridMonth,timeGridWeek,timeGridDay",
      },
      events: this.fetchEvents.bind(this),
      eventClick: this.handleEventClick.bind(this),
      dateClick: this.handleDateClick.bind(this),
      eventContent: this.renderEventContent.bind(this),
      eventColor: "#3b82f6",
      eventDisplay: "block",
      height: "auto",
      navLinks: true,
      editable: true,
      selectable: true,
      selectMirror: true,
      dayMaxEvents: true,
      weekends: true,
      businessHours: {
        daysOfWeek: [1, 2, 3, 4, 5],
        startTime: "08:00",
        endTime: "17:00",
      },
    });

    this.calendar.render();
  }

  async fetchEvents(info, successCallback, failureCallback) {
    try {
      const params = new URLSearchParams({
        action: "get_attendance",
        start_date: info.startStr,
        end_date: info.endStr,
      });

      const response = await fetch(
        `../Php/attandance/attendance-api.php?${params}`,
      );
      const result = await response.json();

      if (result.success) {
        const events = result.data.map((record) => ({
          id: record.attendance_id,
          title: `${record.full_name} - ${record.status.toUpperCase()}`,
          start: record.attendance_date,
          allDay: true,
          extendedProps: {
            employee_id: record.employee_id,
            employee_name: record.full_name,
            employee_code: record.employee_code,
            status: record.status,
            clock_in: record.clock_in,
            clock_out: record.clock_out,
            work_hours: record.work_hours,
            department: record.department,
            position: record.position,
            leave_type: record.leave_type,
            leave_reason: record.leave_reason,
            late_reason: record.late_reason,
            absent_reason: record.absent_reason,
          },
          backgroundColor: this.getStatusColor(record.status),
          borderColor: this.getStatusColor(record.status),
          textColor: "#ffffff",
        }));

        successCallback(events);
      } else {
        console.error("Failed to fetch events:", result.message);
        successCallback([]);
      }
    } catch (error) {
      console.error("Error fetching events:", error);
      successCallback([]);
    }
  }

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
  }

  renderEventContent(eventInfo) {
    const event = eventInfo.event;
    const status = event.extendedProps.status;

    return {
      html: `
                <div class="custom-event-content">
                    <div class="event-employee">${event.extendedProps.employee_name}</div>
                    <div class="event-status">
                        ${status.toUpperCase()}
                        ${event.extendedProps.clock_in ? `<br>${event.extendedProps.clock_in.slice(0, 5)}` : ""}
                        ${event.extendedProps.work_hours ? `<br>${event.extendedProps.work_hours}h` : ""}
                    </div>
                </div>
            `,
    };
  }

  handleEventClick(info) {
    this.currentEvent = info.event;
    this.showEventModal("edit");
  }

  handleDateClick(info) {
    this.currentEvent = null;
    document.getElementById("event-start-date").value = info.dateStr;
    document.getElementById("event-end-date").value = info.dateStr;
    this.showEventModal("add");
  }

  showEventModal(mode) {
    const modal = document.getElementById("eventModal");
    const addBtn = document.querySelector(".btn-add-event");
    const updateBtn = document.querySelector(".btn-update-event");

    if (mode === "add") {
      addBtn.style.display = "inline-flex";
      updateBtn.style.display = "none";
      this.resetForm();
    } else {
      addBtn.style.display = "none";
      updateBtn.style.display = "inline-flex";
      this.populateForm();
    }

    modal.style.display = "flex";
  }

  resetForm() {
    document.getElementById("event-employee").value = "";
    document.getElementById("event-status").value = "";
    document.getElementById("event-start-date").value = "";
    document.getElementById("event-end-date").value = "";
  }

  populateForm() {
    if (!this.currentEvent) return;

    const props = this.currentEvent.extendedProps;

    document.getElementById("event-employee").value = props.employee_id;
    document.getElementById("event-status").value = props.status;
    document.getElementById("event-start-date").value =
      this.currentEvent.startStr.split("T")[0];
    document.getElementById("event-end-date").value =
      this.currentEvent.startStr.split("T")[0];
  }

  async loadEmployees() {
    try {
      const response = await fetch(
        "../Php/attandance/attendance-api.php?action=get_employees",
      );
      const result = await response.json();

      if (result.success) {
        const select = document.getElementById("event-employee");
        select.innerHTML = '<option value="">Select Employee</option>';

        result.data.forEach((employee) => {
          const option = document.createElement("option");
          option.value = employee.employee_id;
          option.textContent = `${employee.employee_code} - ${employee.full_name} (${employee.department})`;
          select.appendChild(option);
        });
      }
    } catch (error) {
      console.error("Error loading employees:", error);
    }
  }

  async loadDepartments() {
    try {
      const response = await fetch(
        "../Php/attandance/attendance-api.php?action=get_departments",
      );
      const result = await response.json();

      if (result.success) {
        const filterSelect = document.getElementById("department-filter");
        if (filterSelect) {
          filterSelect.innerHTML = '<option value="">All Departments</option>';

          result.data.forEach((dept) => {
            const option = document.createElement("option");
            option.value = dept;
            option.textContent = dept;
            filterSelect.appendChild(option);
          });
        }
      }
    } catch (error) {
      console.error("Error loading departments:", error);
    }
  }

  initializeEventListeners() {
    // Modal close button
    document.querySelector(".modal-close-btn").addEventListener("click", () => {
      document.getElementById("eventModal").style.display = "none";
    });

    // Close modal when clicking outside
    window.addEventListener("click", (event) => {
      const modal = document.getElementById("eventModal");
      if (event.target === modal) {
        modal.style.display = "none";
      }
    });

    // Add attendance button
    document
      .querySelector(".btn-add-event")
      .addEventListener("click", async () => {
        await this.addAttendance();
      });

    // Update attendance button
    document
      .querySelector(".btn-update-event")
      .addEventListener("click", async () => {
        await this.updateAttendance();
      });

    // Apply filters
    document
      .querySelector(".search-btn")
      .addEventListener("click", async (e) => {
        e.preventDefault();
        await this.applyFilters();
      });
  }

  async addAttendance() {
    const formData = {
      employee_id: document.getElementById("event-employee").value,
      status: document.getElementById("event-status").value,
      attendance_date: document.getElementById("event-start-date").value,
      clock_in: "",
      clock_out: "",
      leave_type: "",
      leave_reason: "",
      late_reason: "",
      absent_reason: "",
    };

    if (
      !formData.employee_id ||
      !formData.status ||
      !formData.attendance_date
    ) {
      alert("Please fill in all required fields");
      return;
    }

    try {
      const response = await fetch(
        "../Php/attandance/attendance-api.php?action=create",
        {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
          },
          body: JSON.stringify(formData),
        },
      );

      const result = await response.json();

      if (result.success) {
        alert("Attendance recorded successfully!");
        document.getElementById("eventModal").style.display = "none";
        this.calendar.refetchEvents();
      } else {
        alert("Error: " + result.message);
      }
    } catch (error) {
      console.error("Error adding attendance:", error);
      alert("An error occurred while saving attendance");
    }
  }

  async updateAttendance() {
    if (!this.currentEvent) return;

    const formData = {
      clock_in: this.currentEvent.extendedProps.clock_in || "",
      clock_out: this.currentEvent.extendedProps.clock_out || "",
      status: document.getElementById("event-status").value,
      leave_type: this.currentEvent.extendedProps.leave_type || "",
      leave_reason: this.currentEvent.extendedProps.leave_reason || "",
      late_reason: this.currentEvent.extendedProps.late_reason || "",
      absent_reason: this.currentEvent.extendedProps.absent_reason || "",
    };

    try {
      const response = await fetch(
        `../Php/attandance/attendance-api.php?action=update&id=${this.currentEvent.id}`,
        {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
          },
          body: JSON.stringify(formData),
        },
      );

      const result = await response.json();

      if (result.success) {
        alert("Attendance updated successfully!");
        document.getElementById("eventModal").style.display = "none";
        this.calendar.refetchEvents();
      } else {
        alert("Error: " + result.message);
      }
    } catch (error) {
      console.error("Error updating attendance:", error);
      alert("An error occurred while updating attendance");
    }
  }

  async applyFilters() {
    const searchInput = document.getElementById("search-input").value;
    const statusFilter = document.getElementById("filter-option").value;
    const dateRange = document.getElementById("date-range").value;
    const departmentFilter =
      document.getElementById("department-filter")?.value || "";

    // Calculate date range
    let startDate = "";
    let endDate = "";

    if (dateRange !== "all") {
      const today = new Date();
      switch (dateRange) {
        case "today":
          startDate = endDate = today.toISOString().split("T")[0];
          break;
        case "week":
          const firstDay = new Date(
            today.setDate(today.getDate() - today.getDay()),
          );
          const lastDay = new Date(
            today.setDate(today.getDate() - today.getDay() + 6),
          );
          startDate = firstDay.toISOString().split("T")[0];
          endDate = lastDay.toISOString().split("T")[0];
          break;
        case "month":
          startDate = new Date(today.getFullYear(), today.getMonth(), 1)
            .toISOString()
            .split("T")[0];
          endDate = new Date(today.getFullYear(), today.getMonth() + 1, 0)
            .toISOString()
            .split("T")[0];
          break;
      }
    }

    // Refetch events with filters
    const eventSource = this.calendar.getEventSources()[0];
    if (eventSource) {
      eventSource.refetch({
        employee_id: searchInput || "",
        status: statusFilter !== "all" ? statusFilter : "",
        start_date: startDate,
        end_date: endDate,
        department: departmentFilter,
      });
    }
  }
}

// Initialize when page loads
document.addEventListener("DOMContentLoaded", () => {
  new AttendanceManager();
});
