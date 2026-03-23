class AttendanceSystem {
  constructor() {
    this.apiUrl = "../../Php/attandance/employee-clock.php";
    this.calendarUrl = "../../Php/attandance/get_calendar_events.php";
    this.calendar = null;

    this.initialize();
  }

  async initialize() {
    // Only initialize the calendar for attendance view
    await this.initializeCalendar();
  }

  async initializeCalendar() {
    const calendarEl = document.getElementById("calendar");

    if (!calendarEl) {
      console.error("Calendar element not found");
      return;
    }

    this.calendar = new FullCalendar.Calendar(calendarEl, {
      initialView: "dayGridMonth",
      headerToolbar: {
        left: "prev,next today",
        center: "title",
        right: "dayGridMonth,timeGridWeek,timeGridDay",
      },
      events: async (info, successCallback, failureCallback) => {
        try {
          const start = info.startStr;
          const end = info.endStr;
          const employeeId = localStorage.getItem('employee_id');
          
          if (!employeeId) {
            failureCallback(new Error('Employee ID not found'));
            return;
          }

          const response = await fetch(
            `${this.calendarUrl}?employee_id=${employeeId}`,
          );
          const result = await response.json();
          
          if (result.status === 'success') {
            successCallback(result.data);
          } else {
            failureCallback(new Error(result.message || 'Failed to load calendar data'));
          }
        } catch (error) {
          failureCallback(error);
        }
      },
      eventContent: function (arg) {
        const event = arg.event;
        const eventDiv = document.createElement("div");
        eventDiv.className = "custom-event-content";

        let content = `
                    <div class="event-status">${event.title}</div>
                `;

        if (event.extendedProps.clock_in) {
          content += `
                        <div class="event-time">
                            ${event.extendedProps.clock_in}${event.extendedProps.clock_out ? " - " + event.extendedProps.clock_out : ""}
                        </div>
                    `;
        }

        eventDiv.innerHTML = content;
        return { domNodes: [eventDiv] };
      },
      eventClick: function (info) {
        const event = info.event;
        let details = `
                    <strong>Date:</strong> ${event.start.toLocaleDateString()}<br>
                    <strong>Status:</strong> ${event.title}<br>
                `;

        if (event.extendedProps.clock_in) {
          details += `<strong>Clock In:</strong> ${event.extendedProps.clock_in || "N/A"}<br>`;
          details += `<strong>Clock Out:</strong> ${event.extendedProps.clock_out || "N/A"}<br>`;
          details += `<strong>Hours:</strong> ${event.extendedProps.work_hours || "N/A"}<br>`;
        }

        if (event.extendedProps.note) {
          details += `<strong>Note:</strong> ${event.extendedProps.note}<br>`;
        }

        AttendanceSystem.showModal("Attendance Details", details);
      },
      height: 600,
      eventTimeFormat: {
        hour: "2-digit",
        minute: "2-digit",
        meridiem: false,
      },
    });

    this.calendar.render();
  }

  async applyFilters() {
    const startDate = document.getElementById("startDate").value;
    const endDate = document.getElementById("endDate").value;
    const status = document.getElementById("statusFilter").value;
    const employeeId = localStorage.getItem('employee_id');

    if (!employeeId) {
      this.showNotification("Employee ID not found. Please log in.", "error");
      return;
    }

    try {
      const response = await fetch(
        `${this.apiUrl}?action=attendance_records&start_date=${startDate}&end_date=${endDate}&status=${status}&employee_id=${employeeId}`,
      );
      const data = await response.json();

      if (data.success) {
        // You can display these records in a table or update the calendar
        console.log("Filtered records:", data.data);
        this.showNotification("Filters applied successfully", "success");

        // Refresh calendar
        if (this.calendar) {
          this.calendar.refetchEvents();
        }
      }
    } catch (error) {
      console.error("Error applying filters:", error);
      this.showNotification("Failed to apply filters", "error");
    }
  }

  async exportReport() {
    const startDate = document.getElementById("startDate").value;
    const endDate = document.getElementById("endDate").value;
    const employeeId = localStorage.getItem('employee_id');

    if (!employeeId) {
      this.showNotification("Employee ID not found. Please log in.", "error");
      return;
    }

    window.open(
      `${this.apiUrl}?action=export_report&start_date=${startDate}&end_date=${endDate}&employee_id=${employeeId}`,
      "_blank",
    );
  }

  showNotification(message, type = "info") {
    const notification = document.createElement("div");
    notification.className = `fixed top-4 right-4 z-50 p-4 rounded-lg shadow-lg ${
      type === "success"
        ? "bg-green-500"
        : type === "error"
          ? "bg-red-500"
          : "bg-blue-500"
    } text-white transform transition-all duration-300 translate-x-full`;

    notification.innerHTML = `
            <div class="flex items-center">
                <i class="bi ${
                  type === "success"
                    ? "bi-check-circle"
                    : type === "error"
                      ? "bi-exclamation-circle"
                      : "bi-info-circle"
                } mr-2"></i>
                <span>${message}</span>
            </div>
        `;

    document.body.appendChild(notification);

    // Trigger animation
    setTimeout(() => {
      notification.classList.remove("translate-x-full");
    }, 10);

    // Remove after 3 seconds
    setTimeout(() => {
      notification.classList.add("translate-x-full");
      setTimeout(() => {
        notification.remove();
      }, 300);
    }, 3000);
  }

  static showModal(title, content) {
    // Remove existing modal if any
    const existingModal = document.getElementById("attendanceModal");
    if (existingModal) {
      existingModal.remove();
    }

    const modal = document.createElement("div");
    modal.id = "attendanceModal";
    modal.className =
      "fixed inset-0 z-50 flex items-center justify-center bg-black/50";

    modal.innerHTML = `
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-xl w-full max-w-md mx-4">
                <div class="p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-lg font-semibold text-gray-800 dark:text-white">${title}</h3>
                        <button onclick="this.closest('#attendanceModal').remove()" class="text-gray-400 hover:text-gray-600">
                            <i class="bi bi-x-lg"></i>
                        </button>
                    </div>
                    <div class="text-gray-600 dark:text-gray-300">${content}</div>
                    <div class="mt-6 flex justify-end">
                        <button onclick="this.closest('#attendanceModal').remove()" class="px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600">
                            Close
                        </button>
                    </div>
                </div>
            </div>
        `;

    document.body.appendChild(modal);
  }

  async clockIn() {
    try {
      // Get employee_id from localStorage
      const employeeId = localStorage.getItem('employee_id');
      
      if (!employeeId) {
        this.showNotification("Employee ID not found. Please log in.", "error");
        return { success: false, message: "Employee ID not found" };
      }
      
      const response = await fetch(`${this.apiUrl}?action=clock_in`, {
        method: "POST",
        headers: {
          "Content-Type": "application/x-www-form-urlencoded",
        },
        body: `employee_id=${parseInt(employeeId)}&action=clock_in`,
        credentials: "include",
      });
      const result = await response.json();
      
      if (result.status === 'success') {
        this.showNotification(result.message, "success");
        // Refresh calendar to show today's clock in
        if (this.calendar) {
          this.calendar.refetchEvents();
        }
        return { success: true, message: result.message, data: result };
      } else {
        this.showNotification(result.message || "Failed to clock in", "error");
        return { success: false, message: result.message };
      }
    } catch (error) {
      console.error("Clock in error:", error);
      this.showNotification("Network error. Please try again.", "error");
      return { success: false, message: "Network error" };
    }
  }

  async clockOut() {
    try {
      // Get employee_id from localStorage
      const employeeId = localStorage.getItem('employee_id');
      
      if (!employeeId) {
        this.showNotification("Employee ID not found. Please log in.", "error");
        return { success: false, message: "Employee ID not found" };
      }
      
      const response = await fetch(`${this.apiUrl}?action=clock_out`, {
        method: "POST",
        headers: {
          "Content-Type": "application/x-www-form-urlencoded",
        },
        body: `employee_id=${parseInt(employeeId)}&action=clock_out`,
        credentials: "include",
      });
      const result = await response.json();
      
      if (result.status === 'success') {
        this.showNotification(result.message, "success");
        // Refresh calendar to show updated work hours
        if (this.calendar) {
          this.calendar.refetchEvents();
        }
        return { success: true, message: result.message, data: result };
      } else {
        this.showNotification(result.message || "Failed to clock out", "error");
        return { success: false, message: result.message };
      }
    } catch (error) {
      console.error("Clock out error:", error);
      this.showNotification("Network error. Please try again.", "error");
      return { success: false, message: "Network error" };
    }
  }

  async loadTodaysStatus() {
    try {
      const today = new Date().toISOString().split("T")[0];
      const employeeId = localStorage.getItem('employee_id');
      
      if (!employeeId) {
        return { success: false, message: 'Employee ID not found', isClockedIn: false };
      }
      
      const response = await fetch(
        `${this.apiUrl}?action=get_today_status&employee_id=${employeeId}`,
        {
          credentials: "include",
        }
      );
      
      if (!response.ok) {
        throw new Error(`HTTP error! status: ${response.status}`);
      }
      
      const result = await response.json();
      return result;
    } catch (error) {
      console.error("Load today status error:", error);
      // Return a safe default instead of null to prevent errors
      return { 
        success: false, 
        message: 'Failed to load status', 
        isClockedIn: false,
        error: error.message 
      };
    }
  }
}

// Initialize the system when DOM is loaded (only if not already initialized)
if (document.readyState === 'loading') {
  document.addEventListener("DOMContentLoaded", () => {
    if (!window.attendanceSystem) {
      window.attendanceSystem = new AttendanceSystem();
    }
  });
} else {
  // DOM already loaded
  if (!window.attendanceSystem) {
    window.attendanceSystem = new AttendanceSystem();
  }
}
