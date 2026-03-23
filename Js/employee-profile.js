function employeeProfile() {
  return {
    // Page state
    page: "employeeProfile",
    loaded: true,
    darkMode: false,
    stickyMenu: false,
    sidebarToggle: false,
    scrollTop: false,
    isProfileInfoModal: false,
    isProfileDetailsModal: false,

    // Data state
    isLoading: false,
    isSaving: false,
    employee: {},
    allEmployees: [],
    searchResults: [],
    searchTerm: "",
    selectedEmployeeId: "",
    editForm: {},
    toast: {
      show: false,
      message: "",
      type: "success",
    },

    init() {
      // Initialize dark mode from localStorage
      this.darkMode = JSON.parse(localStorage.getItem("darkMode") || "false");

      // Get employee ID from URL or localStorage
      const urlParams = new URLSearchParams(window.location.search);
      const employeeId =
        urlParams.get("id") || localStorage.getItem("selectedEmployeeId") || "";

      // Load all employees for dropdown
      this.loadAllEmployees();

      // Load specific employee if ID exists
      if (employeeId) {
        this.selectedEmployeeId = employeeId;
        this.loadEmployeeProfile(employeeId);
      }

      // Watch for dark mode changes
      this.$watch("darkMode", (value) => {
        localStorage.setItem("darkMode", JSON.stringify(value));
      });
    },

    async loadAllEmployees() {
      try {
        const response = await fetch(
          "../Php/employee-profile/get_all_employees.php",
        );
        const data = await response.json();

        if (data.status === "success") {
          this.allEmployees = data.data;

          // If no employee is selected but we have employees, select the first one
          if (!this.selectedEmployeeId && this.allEmployees.length > 0) {
            this.selectedEmployeeId = this.allEmployees[0].id;
            this.loadEmployeeProfile(this.selectedEmployeeId);
          }
        } else {
          console.error("Error loading employees:", data.message);
          this.showToast("Failed to load employee list", "error");
        }
      } catch (error) {
        console.error("Error loading employees:", error);
        this.showToast("Failed to load employee list", "error");
      }
    },

    async loadEmployeeProfile(employeeId) {
      this.isLoading = true;
      try {
        const response = await fetch(
          `../Php/employee-profile/get_employee_profile.php?id=${employeeId}`,
        );
        const data = await response.json();

        if (data.status === "success") {
          this.employee = data.data;
          // Initialize edit form with current data
          this.editForm = { ...data.data };

          // Store in localStorage for persistence
          localStorage.setItem("selectedEmployeeId", employeeId);

          // Update page title
          document.title = `${this.employee.fullName} | Employee Profile - Kago HC`;

          // Update URL without reloading
          const url = new URL(window.location);
          url.searchParams.set("id", employeeId);
          window.history.pushState({}, "", url);
        } else {
          console.error("Error loading employee profile:", data.message);
          this.showToast(data.message || "Failed to load profile", "error");
          // Fallback to demo data
          this.loadDemoData();
        }
      } catch (error) {
        console.error("Error loading employee profile:", error);
        this.showToast("Network error. Loading demo data.", "error");
        this.loadDemoData();
      } finally {
        this.isLoading = false;
      }
    },

    async searchEmployees() {
      if (!this.searchTerm.trim()) {
        this.searchResults = [];
        return;
      }

      const term = this.searchTerm.toLowerCase().trim();

      // Filter from allEmployees
      this.searchResults = this.allEmployees.filter((emp) => {
        return (
          emp.fullName.toLowerCase().includes(term) ||
          emp.id.toLowerCase().includes(term) ||
          emp.position.toLowerCase().includes(term) ||
          emp.department.toLowerCase().includes(term)
        );
      });
    },

    clearSearch() {
      this.searchTerm = "";
      this.searchResults = [];
    },

    switchEmployee(employeeId) {
      if (!employeeId) return;

      this.selectedEmployeeId = employeeId;
      this.loadEmployeeProfile(employeeId);

      // Clear search if it was used
      this.clearSearch();
    },

    async saveProfileInfo() {
      this.isSaving = true;

      try {
        const response = await fetch(
          "../Php/employee-profile/update_employee_profile.php",
          {
            method: "PUT",
            headers: {
              "Content-Type": "application/json",
              Accept: "application/json",
            },
            body: JSON.stringify({
              id: this.employee.id,
              ...this.editForm,
            }),
          },
        );

        const data = await response.json();

        if (data.status === "success") {
          // Update local employee data
          this.employee = { ...this.editForm };

          // Update the employee in allEmployees list
          const index = this.allEmployees.findIndex(
            (e) => e.id === this.employee.id,
          );
          if (index !== -1) {
            this.allEmployees[index].fullName = this.editForm.fullName;
            this.allEmployees[index].position = this.editForm.position;
            this.allEmployees[index].department = this.editForm.department;
          }

          // Show success message
          this.showToast("Profile updated successfully!", "success");

          // Close modal
          this.isProfileInfoModal = false;
        } else {
          throw new Error(data.message);
        }
      } catch (error) {
        console.error("Error saving profile:", error);
        this.showToast(
          error.message || "Failed to save profile. Please try again.",
          "error",
        );
      } finally {
        this.isSaving = false;
      }
    },

    async saveEmploymentDetails() {
      this.isSaving = true;

      try {
        const response = await fetch(
          "../Php/employee-profile/update_employee_profile.php",
          {
            method: "PUT",
            headers: {
              "Content-Type": "application/json",
              Accept: "application/json",
            },
            body: JSON.stringify({
              id: this.employee.id,
              workLocation: this.editForm.workLocation,
              taxNumber: this.editForm.taxNumber,
              employmentType: this.editForm.employmentType,
              status: this.editForm.status,
              idNumber: this.editForm.idNumber,
              startDate: this.editForm.startDate,
            }),
          },
        );

        const data = await response.json();

        if (data.status === "success") {
          // Update local employee data
          Object.assign(this.employee, {
            workLocation: this.editForm.workLocation,
            taxNumber: this.editForm.taxNumber,
            employmentType: this.editForm.employmentType,
            status: this.editForm.status,
            idNumber: this.editForm.idNumber,
            startDate: this.editForm.startDate,
          });

          // Update status in allEmployees list
          const index = this.allEmployees.findIndex(
            (e) => e.id === this.employee.id,
          );
          if (index !== -1) {
            this.allEmployees[index].status = this.editForm.status;
          }

          this.showToast("Employment details updated successfully!", "success");
          this.isProfileDetailsModal = false;
        } else {
          throw new Error(data.message);
        }
      } catch (error) {
        console.error("Error saving employment details:", error);
        this.showToast(
          error.message || "Failed to save details. Please try again.",
          "error",
        );
      } finally {
        this.isSaving = false;
      }
    },

    openEditModal(type) {
      // Reset edit form to current employee data
      this.editForm = { ...this.employee };

      if (type === "info") {
        this.isProfileInfoModal = true;
      } else {
        this.isProfileDetailsModal = true;
      }
    },

    // Utility functions
    getInitials(fullName) {
      if (!fullName) return "JD";
      return fullName
        .split(" ")
        .map((name) => name[0])
        .join("")
        .toUpperCase()
        .substring(0, 2);
    },

    getFirstName(fullName) {
      if (!fullName) return "";
      return fullName.split(" ")[0];
    },

    getLastName(fullName) {
      if (!fullName) return "";
      const parts = fullName.split(" ");
      return parts.length > 1 ? parts.slice(1).join(" ") : "";
    },

    formatIDNumber(idNumber) {
      if (!idNumber) return "Not provided";
      // Format South African ID: 850101 5000 089
      return idNumber.replace(/(\d{6})(\d{4})(\d{3})/, "$1 $2 $3");
    },

    formatEmploymentType(type) {
      const types = {
        "full-time": "Full Time",
        "part-time": "Part Time",
        contract: "Contract",
        intern: "Intern",
      };
      return types[type] || type;
    },

    formatStatus(status) {
      const statusMap = {
        active: "Active",
        inactive: "Inactive",
        on_leave: "On Leave",
        terminated: "Terminated",
      };
      return (
        statusMap[status] || status.charAt(0).toUpperCase() + status.slice(1)
      );
    },

    formatDate(dateString) {
      if (!dateString) return "Not specified";
      const date = new Date(dateString);
      return date.toLocaleDateString("en-ZA", {
        year: "numeric",
        month: "long",
        day: "numeric",
      });
    },

    showToast(message, type = "success") {
      this.toast = { show: true, message, type };

      // Auto-hide toast after 3 seconds
      setTimeout(() => {
        this.toast.show = false;
      }, 3000);
    },

    getDepartmentClass(department) {
      const classes = {
        "Information Technology": "department-it",
        "Human Resources": "department-hr",
        Sales: "department-sales",
        Finance: "department-finance",
        Operations: "department-ops",
      };
      return classes[department] || "department-it";
    },

    loadDemoData() {
      // Fallback demo data (matching your example)
      this.employee = {
        id: "EMP001",
        fullName: "Sarah Johnson",
        email: "sarah.johnson@tngsolutions.co.za",
        phone: "+27 11 456 7890",
        idNumber: "8501015000089",
        position: "Senior Developer",
        department: "Information Technology",
        employmentType: "full-time",
        startDate: "2022-03-15",
        status: "active",
        workLocation: "Johannesburg, South Africa",
        taxNumber: "7503125894087",
        bio: "Senior Developer with 5+ years experience in web development",
        facebook: "https://facebook.com/",
        twitter: "https://x.com/",
        linkedin: "https://linkedin.com/",
        instagram: "https://instagram.com/",
      };
      this.editForm = { ...this.employee };
    },
  };
}
