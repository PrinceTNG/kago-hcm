function leaveApp() {
  return {
    // State
    loading: true,
    darkMode: false,
    leaves: [],
    stats: {
      pending: 0,
      approved: 0,
      rejected: 0,
      total: 0,
    },
    filters: {
      status: "",
      leave_type: "",
      start_date: "",
      end_date: "",
      search: "",
    },
    selectedLeave: null,
    showDetailsModal: false,
    showRejectModalFlag: false,
    rejectionReason: "",
    rejecting: false,
    alert: {
      type: "",
      message: "",
    },

    // Pagination
    currentPage: 1,
    pageSize: 10,
    totalLeaves: 0,
    filteredCount: 0,

    // Initialize
    async init() {
      // Check dark mode
      if (
        localStorage.getItem("darkMode") === "true" ||
        (!("darkMode" in localStorage) &&
          window.matchMedia("(prefers-color-scheme: dark)").matches)
      ) {
        this.darkMode = true;
        document.documentElement.classList.add("dark");
      }

      // Load leaves
      await this.loadLeaves();
      await this.loadStats();
      this.loading = false;
    },

    // Load leave statistics
    async loadStats() {
      try {
        const response = await axios.get("../Php/leave/get-stats.php");
        if (response.data.success) {
          this.stats = response.data.data;
        }
      } catch (error) {
        console.error("Error loading stats:", error);
      }
    },

    // Load leaves with filters
    async loadLeaves() {
      this.loading = true;
      try {
        const params = new URLSearchParams({
          page: this.currentPage,
          limit: this.pageSize,
          ...this.filters,
        });

        const response = await axios.get(
          `../Php/leave/get-leaves.php?${params}`,
        );

        if (response.data.success) {
          this.leaves = response.data.data.leaves || [];
          this.totalLeaves = response.data.data.total || 0;
          this.filteredCount = response.data.data.filtered || 0;
        } else {
          this.showAlert(
            response.data.message || "Failed to load leaves",
            "error",
          );
        }
      } catch (error) {
        console.error("Error loading leaves:", error);
        this.showAlert("Failed to load leave requests", "error");
      } finally {
        this.loading = false;
      }
    },

    // View leave details
    viewLeaveDetails(leave) {
      this.selectedLeave = leave;
      this.showDetailsModal = true;
    },

    // Approve leave
    async approveLeave(leaveId) {
      if (!confirm("Are you sure you want to approve this leave request?")) {
        return;
      }

      try {
        const response = await axios.post("../Php/leave/update-status.php", {
          action: "approve",
          leave_id: leaveId,
        });

        if (response.data.success) {
          this.showAlert("Leave request approved successfully", "success");
          await this.loadLeaves();
          await this.loadStats();
          this.showDetailsModal = false;
        } else {
          this.showAlert(
            response.data.message || "Failed to approve leave",
            "error",
          );
        }
      } catch (error) {
        console.error("Error approving leave:", error);
        this.showAlert("Failed to approve leave request", "error");
      }
    },

    // Show reject modal
    showRejectModal(leave) {
      this.selectedLeave = leave;
      this.rejectionReason = "";
      this.showRejectModalFlag = true;
    },

    // Reject leave
    async rejectLeave() {
      if (!this.rejectionReason.trim()) {
        this.showAlert("Please provide a rejection reason", "error");
        return;
      }

      this.rejecting = true;

      try {
        const response = await axios.post("../Php/leave/update-status.php", {
          action: "reject",
          leave_id: this.selectedLeave.leave_id,
          reason: this.rejectionReason,
        });

        if (response.data.success) {
          this.showAlert("Leave request rejected successfully", "success");
          await this.loadLeaves();
          await this.loadStats();
          this.showRejectModalFlag = false;
          this.showDetailsModal = false;
        } else {
          this.showAlert(
            response.data.message || "Failed to reject leave",
            "error",
          );
        }
      } catch (error) {
        console.error("Error rejecting leave:", error);
        this.showAlert("Failed to reject leave request", "error");
      } finally {
        this.rejecting = false;
      }
    },

    // Cancel leave
    async cancelLeave(leaveId) {
      if (!confirm("Are you sure you want to cancel this leave request?")) {
        return;
      }

      try {
        const response = await axios.post("../Php/leave/update-status.php", {
          action: "cancel",
          leave_id: leaveId,
        });

        if (response.data.success) {
          this.showAlert("Leave request cancelled successfully", "success");
          await this.loadLeaves();
          await this.loadStats();
        } else {
          this.showAlert(
            response.data.message || "Failed to cancel leave",
            "error",
          );
        }
      } catch (error) {
        console.error("Error cancelling leave:", error);
        this.showAlert("Failed to cancel leave request", "error");
      }
    },

    // Pagination
    get pages() {
      const totalPages = Math.ceil(this.totalLeaves / this.pageSize);
      const pages = [];
      const maxPages = 5;

      let startPage = Math.max(1, this.currentPage - Math.floor(maxPages / 2));
      let endPage = Math.min(totalPages, startPage + maxPages - 1);

      if (endPage - startPage + 1 < maxPages) {
        startPage = Math.max(1, endPage - maxPages + 1);
      }

      for (let i = startPage; i <= endPage; i++) {
        pages.push(i);
      }

      return pages;
    },

    prevPage() {
      if (this.currentPage > 1) {
        this.currentPage--;
        this.loadLeaves();
      }
    },

    nextPage() {
      if (this.currentPage * this.pageSize < this.totalLeaves) {
        this.currentPage++;
        this.loadLeaves();
      }
    },

    goToPage(page) {
      this.currentPage = page;
      this.loadLeaves();
    },

    // Helper methods
    getInitials(name) {
      if (!name) return "NN";
      return name
        .split(" ")
        .map((n) => n[0])
        .join("")
        .toUpperCase()
        .substring(0, 2);
    },

    getLeaveTypeLabel(type) {
      const labels = {
        annual: "Annual Leave",
        sick: "Sick Leave",
        maternity: "Maternity Leave",
        paternity: "Paternity Leave",
        study: "Study Leave",
        unpaid: "Unpaid Leave",
        other: "Other Leave",
      };
      return labels[type] || type;
    },

    formatDate(dateString) {
      if (!dateString) return "N/A";
      const date = new Date(dateString);
      return date.toLocaleDateString("en-ZA", {
        year: "numeric",
        month: "short",
        day: "numeric",
      });
    },

    formatDateTime(dateTimeString) {
      if (!dateTimeString) return "N/A";
      const date = new Date(dateTimeString);
      return date.toLocaleDateString("en-ZA", {
        year: "numeric",
        month: "short",
        day: "numeric",
        hour: "2-digit",
        minute: "2-digit",
      });
    },

    showAlert(message, type = "info") {
      this.alert = { type, message };
      setTimeout(() => {
        this.alert.message = "";
      }, 5000);
    },

    get hasActiveFilters() {
      return Object.values(this.filters).some((value) => value !== "");
    },
  };
}
