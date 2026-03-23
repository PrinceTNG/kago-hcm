class LeaveRequestsManager {
  constructor() {
    this.currentFilters = {
      status: "pending",
      type: "all",
    };
    this.currentLeaveId = null;

    this.init();
  }

  init() {
    this.loadLeaveRequests();
    this.setupEventListeners();
  }

  setupEventListeners() {
    // Filter button
    document
      .getElementById("filter-leaves-btn")
      .addEventListener("click", (e) => {
        e.stopPropagation();
        const dropdown = document.getElementById("filter-leaves-dropdown");
        dropdown.classList.toggle("hidden");
      });

    // Apply filter
    document.getElementById("apply-filter").addEventListener("click", () => {
      this.currentFilters.status =
        document.getElementById("filter-status").value;
      this.currentFilters.type = document.getElementById("filter-type").value;
      this.loadLeaveRequests();
      document.getElementById("filter-leaves-dropdown").classList.add("hidden");
    });

    // View all button
    document.getElementById("view-all-leaves").addEventListener("click", () => {
      window.location.href = "leave-management.html";
    });

    // Close dropdown when clicking outside
    document.addEventListener("click", (e) => {
      if (
        !e.target.closest("#filter-leaves-dropdown") &&
        !e.target.closest("#filter-leaves-btn")
      ) {
        document
          .getElementById("filter-leaves-dropdown")
          .classList.add("hidden");
      }
    });
  }

  async loadLeaveRequests() {
    const tableBody = document.getElementById("leave-requests-body");
    const loadingRow = document.getElementById("loading-row");
    const noLeavesMessage = document.getElementById("no-leaves-message");

    // Show loading
    loadingRow.classList.remove("hidden");
    noLeavesMessage.classList.add("hidden");

    try {
      const params = new URLSearchParams({
        status: this.currentFilters.status,
        leave_type: this.currentFilters.type,
        limit: 5,
      });

      const response = await fetch(
        `../Php/leave/get-leaves.php?${params}`,
      );
      const data = await response.json();

      if (data.success) {
        const leaves = data.data && data.data.leaves ? data.data.leaves : [];
        this.renderLeaveRequests(leaves);
        if (leaves.length === 0) {
          tableBody.innerHTML = "";
          noLeavesMessage.classList.remove("hidden");
        }
      } else {
        this.showError("Failed to load leave requests");
      }
    } catch (error) {
      console.error("Error loading leave requests:", error);
      this.showError("Network error. Please try again.");
    } finally {
      loadingRow.classList.add("hidden");
    }
  }

  renderLeaveRequests(leaveRequests) {
    const tableBody = document.getElementById("leave-requests-body");
    let html = "";

    leaveRequests.forEach((leave) => {
      const statusClass = this.getStatusClass(leave.status);
      const leaveTypeClass = this.getLeaveTypeClass(leave.leave_type);
      const avatarColor = this.getAvatarColor(leave.employee_id);

      html += `
                <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                    <td class="py-3">
                        <div class="flex items-center">
                            <div class="flex items-center gap-3">
                                <div class="flex h-10 w-10 items-center justify-center rounded-full ${avatarColor}">
                                    <span class="text-sm font-medium text-white">
                                        ${leave.full_name.charAt(0)}
                                    </span>
                                </div>
                                <div>
                                    <p class="text-sm font-medium text-gray-800 dark:text-white/90">
                                        ${leave.full_name}
                                    </p>
                                    <div class="flex items-center gap-1">
                                        <span class="text-xs text-gray-500 dark:text-gray-400">
                                            ${leave.employee_code}
                                        </span>
                                        <span class="text-xs text-gray-400">•</span>
                                        <span class="text-xs text-gray-500 dark:text-gray-400">
                                            ${leave.department}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </td>
                    <td class="py-3">
                        <div class="flex flex-col">
                            <span class="text-sm text-gray-800 dark:text-white/90 font-medium">
                                ${this.formatLeaveType(leave.leave_type)}
                            </span>
                            <span class="text-xs text-gray-500 dark:text-gray-400 truncate max-w-[150px]">
                                ${leave.reason.substring(0, 50)}${leave.reason.length > 50 ? "..." : ""}
                            </span>
                        </div>
                    </td>
                    <td class="py-3">
                        <div class="flex flex-col">
                            <span class="text-sm text-gray-800 dark:text-white/90">
                                ${leave.formatted_start_date} - ${leave.formatted_end_date}
                            </span>
                            <span class="text-xs text-gray-500 dark:text-gray-400">
                                ${leave.total_days} day${leave.total_days !== 1 ? "s" : ""}
                            </span>
                        </div>
                    </td>
                    <td class="py-3">
                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ${statusClass}">
                            ${leave.status.charAt(0).toUpperCase() + leave.status.slice(1)}
                        </span>
                    </td>
                    <td class="py-3">
                        <div class="flex items-center gap-2">
                            <button onclick="leaveManager.viewLeaveDetails(${leave.leave_id})" 
                                    class="rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300">
                                View
                            </button>
                            ${
                              leave.status === "pending"
                                ? `
                                <button onclick="leaveManager.approveLeave(${leave.leave_id})" 
                                        class="rounded-lg bg-green-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-green-700">
                                    Approve
                                </button>
                                <button onclick="leaveManager.rejectLeavePrompt(${leave.leave_id})" 
                                        class="rounded-lg bg-red-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-red-700">
                                    Reject
                                </button>
                            `
                                : ""
                            }
                        </div>
                    </td>
                </tr>
            `;
    });

    tableBody.innerHTML = html;
  }

  getStatusClass(status) {
    switch (status) {
      case "pending":
        return "bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-300";
      case "approved":
        return "bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300";
      case "rejected":
        return "bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-300";
      default:
        return "bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300";
    }
  }

  getLeaveTypeClass(type) {
    switch (type) {
      case "annual":
        return "bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300";
      case "sick":
        return "bg-purple-100 text-purple-800 dark:bg-purple-900/30 dark:text-purple-300";
      case "maternity":
        return "bg-pink-100 text-pink-800 dark:bg-pink-900/30 dark:text-pink-300";
      case "paternity":
        return "bg-indigo-100 text-indigo-800 dark:bg-indigo-900/30 dark:text-indigo-300";
      default:
        return "bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300";
    }
  }

  getAvatarColor(employeeId) {
    const colors = [
      "bg-blue-600",
      "bg-green-600",
      "bg-purple-600",
      "bg-pink-600",
      "bg-indigo-600",
      "bg-orange-600",
    ];
    return colors[employeeId % colors.length];
  }

  formatLeaveType(type) {
    const types = {
      annual: "Annual Leave",
      sick: "Sick Leave",
      maternity: "Maternity Leave",
      paternity: "Paternity Leave",
      study: "Study Leave",
      unpaid: "Unpaid Leave",
      other: "Other Leave",
    };
    return types[type] || type;
  }

  async viewLeaveDetails(leaveId) {
    try {
      const response = await fetch(
        `../Php/leave/get-leaves.php?action=get&id=${leaveId}`,
      );
      const data = await response.json();

      if (data.success) {
        this.currentLeaveId = leaveId;
        this.showLeaveModal(data.data);
      } else {
        this.showError("Failed to load leave details");
      }
    } catch (error) {
      console.error("Error loading leave details:", error);
      this.showError("Network error. Please try again.");
    }
  }

  showLeaveModal(leave) {
    const modal = document.getElementById("leave-details-modal");
    const content = document.getElementById("leave-details-content");
    const actionButtons = document.getElementById("action-buttons");

    // Format leave details
    const daysDiff =
      Math.ceil(
        (new Date(leave.end_date) - new Date(leave.start_date)) /
          (1000 * 60 * 60 * 24),
      ) + 1;

    content.innerHTML = `
            <div class="space-y-4">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <h4 class="text-sm font-medium text-gray-500 dark:text-gray-400">Employee</h4>
                        <p class="mt-1 text-gray-900 dark:text-white">${leave.full_name}</p>
                    </div>
                    <div>
                        <h4 class="text-sm font-medium text-gray-500 dark:text-gray-400">Employee Code</h4>
                        <p class="mt-1 text-gray-900 dark:text-white">${leave.employee_code}</p>
                    </div>
                    <div>
                        <h4 class="text-sm font-medium text-gray-500 dark:text-gray-400">Department</h4>
                        <p class="mt-1 text-gray-900 dark:text-white">${leave.department}</p>
                    </div>
                    <div>
                        <h4 class="text-sm font-medium text-gray-500 dark:text-gray-400">Position</h4>
                        <p class="mt-1 text-gray-900 dark:text-white">${leave.position}</p>
                    </div>
                </div>
                
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <h4 class="text-sm font-medium text-gray-500 dark:text-gray-400">Leave Type</h4>
                        <p class="mt-1">
                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ${this.getLeaveTypeClass(leave.leave_type)}">
                                ${this.formatLeaveType(leave.leave_type)}
                            </span>
                        </p>
                    </div>
                    <div>
                        <h4 class="text-sm font-medium text-gray-500 dark:text-gray-400">Status</h4>
                        <p class="mt-1">
                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ${this.getStatusClass(leave.status)}">
                                ${leave.status.charAt(0).toUpperCase() + leave.status.slice(1)}
                            </span>
                        </p>
                    </div>
                </div>
                
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <h4 class="text-sm font-medium text-gray-500 dark:text-gray-400">Start Date</h4>
                        <p class="mt-1 text-gray-900 dark:text-white">${leave.formatted_start_date}</p>
                    </div>
                    <div>
                        <h4 class="text-sm font-medium text-gray-500 dark:text-gray-400">End Date</h4>
                        <p class="mt-1 text-gray-900 dark:text-white">${leave.formatted_end_date}</p>
                    </div>
                    <div>
                        <h4 class="text-sm font-medium text-gray-500 dark:text-gray-400">Total Days</h4>
                        <p class="mt-1 text-gray-900 dark:text-white">${leave.total_days} day${leave.total_days !== 1 ? "s" : ""}</p>
                    </div>
                    <div>
                        <h4 class="text-sm font-medium text-gray-500 dark:text-gray-400">Submitted On</h4>
                        <p class="mt-1 text-gray-900 dark:text-white">${leave.submitted_formatted}</p>
                    </div>
                </div>
                
                <div>
                    <h4 class="text-sm font-medium text-gray-500 dark:text-gray-400">Reason for Leave</h4>
                    <p class="mt-2 rounded-lg bg-gray-50 p-3 text-gray-700 dark:bg-gray-700 dark:text-gray-300">${leave.reason}</p>
                </div>
                
                ${
                  leave.rejection_reason
                    ? `
                    <div>
                        <h4 class="text-sm font-medium text-gray-500 dark:text-gray-400">Rejection Reason</h4>
                        <p class="mt-2 rounded-lg bg-red-50 p-3 text-red-700 dark:bg-red-900/20 dark:text-red-300">${leave.rejection_reason}</p>
                    </div>
                `
                    : ""
                }
            </div>
        `;

    // Show/hide action buttons based on status
    if (leave.status === "pending") {
      actionButtons.classList.remove("hidden");
    } else {
      actionButtons.classList.add("hidden");
    }

    modal.classList.remove("hidden");
  }

  async approveLeave(leaveId) {
    if (!confirm("Are you sure you want to approve this leave request?")) {
      return;
    }

    try {
      const response = await fetch(
        "../Php/leave/update-status.php",
        {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({
            action: "approve",
            leave_id: leaveId,
          }),
        },
      );

      const data = await response.json();

      if (data.success) {
        this.showSuccess("Leave request approved successfully");
        this.loadLeaveRequests();
        this.closeLeaveModal();
      } else {
        this.showError(data.message || data.error || "Failed to approve leave request");
      }
    } catch (error) {
      console.error("Error approving leave:", error);
      this.showError("Network error. Please try again.");
    }
  }

  async rejectLeavePrompt(leaveId) {
    this.currentLeaveId = leaveId;
    const reason = prompt("Please enter reason for rejection:");

    if (reason) {
      await this.rejectLeave(leaveId, reason);
    }
  }

  async rejectLeave(leaveId, reason) {
    try {
      const response = await fetch(
        "../Php/leave/update-status.php",
        {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({
            action: "reject",
            leave_id: leaveId,
            reason: reason,
          }),
        },
      );

      const data = await response.json();

      if (data.success) {
        this.showSuccess("Leave request rejected successfully");
        this.loadLeaveRequests();
        this.closeLeaveModal();
      } else {
        this.showError(data.message || data.error || "Failed to reject leave request");
      }
    } catch (error) {
      console.error("Error rejecting leave:", error);
      this.showError("Network error. Please try again.");
    }
  }

  closeLeaveModal() {
    document.getElementById("leave-details-modal").classList.add("hidden");
    this.currentLeaveId = null;
  }

  showRejectForm() {
    document.getElementById("action-buttons").classList.add("hidden");
    document.getElementById("reject-form").classList.remove("hidden");
  }

  hideRejectForm() {
    document.getElementById("action-buttons").classList.remove("hidden");
    document.getElementById("reject-form").classList.add("hidden");
    document.getElementById("rejection-reason").value = "";
  }

  showSuccess(message) {
    this.showNotification(message, "success");
  }

  showError(message) {
    this.showNotification(message, "error");
  }

  showNotification(message, type) {
    const notification = document.createElement("div");
    notification.className = `fixed top-4 right-4 z-50 rounded-lg px-4 py-3 text-sm font-medium ${
      type === "success"
        ? "bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-300"
        : "bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-300"
    }`;
    notification.textContent = message;
    document.body.appendChild(notification);

    setTimeout(() => {
      notification.remove();
    }, 3000);
  }
}

// Initialize leave manager
let leaveManager;

document.addEventListener("DOMContentLoaded", () => {
  leaveManager = new LeaveRequestsManager();
});

// Global functions for modal
function closeLeaveModal() {
  if (leaveManager) leaveManager.closeLeaveModal();
}

function showRejectForm() {
  if (leaveManager) leaveManager.showRejectForm();
}

function hideRejectForm() {
  if (leaveManager) leaveManager.hideRejectForm();
}

function approveLeave() {
  if (leaveManager && leaveManager.currentLeaveId) {
    leaveManager.approveLeave(leaveManager.currentLeaveId);
  }
}

function rejectLeave() {
  const reason = document.getElementById("rejection-reason").value.trim();
  if (reason && leaveManager && leaveManager.currentLeaveId) {
    leaveManager.rejectLeave(leaveManager.currentLeaveId, reason);
  } else {
    alert("Please enter a reason for rejection");
  }
}
