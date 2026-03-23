function employeeApp() {
  return {
    // State
    loading: true,
    adding: false,
    showAddModal: false,
    currentStep: 1,
    searchQuery: "",
    filterDepartment: "",
    filterStatus: "",
    currentPage: 1,
    pageSize: 10,
    totalEmployees: 0,
    departments: [],
    message: null,
    employees: [],
    newEmployee: {
      full_name: "",
      email: "",
      phone: "",
      id_number: "",
      employee_code: "",
      position: "",
      department: "",
      employment_type: "full-time",
      start_date: new Date().toISOString().split("T")[0],
      work_location: "",
      tax_number: "",
      password: "",
      confirm_password: "",
    },

    // Computed properties
    get pages() {
      const totalPages = Math.ceil(this.totalEmployees / this.pageSize);
      const maxVisiblePages = 5;
      const halfVisible = Math.floor(maxVisiblePages / 2);

      let startPage = Math.max(1, this.currentPage - halfVisible);
      let endPage = Math.min(totalPages, startPage + maxVisiblePages - 1);

      if (endPage - startPage + 1 < maxVisiblePages) {
        startPage = Math.max(1, endPage - maxVisiblePages + 1);
      }

      const pages = [];
      for (let i = startPage; i <= endPage; i++) {
        pages.push(i);
      }
      return pages;
    },

    // Initialize
    async init() {
      await this.loadDepartments();
      await this.loadEmployees();
    },

    // Get initials for avatar
    getInitials(fullName) {
      if (!fullName) return "??";
      return fullName
        .split(" ")
        .map((n) => n[0])
        .join("")
        .toUpperCase()
        .substring(0, 2);
    },

    // Load unique departments
    async loadDepartments() {
      try {
        const response = await axios.get(
          "../Php/manage-employee/employee-management.php?action=get_departments",
        );
        if (response.data.success) {
          this.departments = response.data.departments || [];
        }
      } catch (error) {
        console.error("Error loading departments:", error);
      }
    },

    // Load employees
    async loadEmployees() {
      this.loading = true;
      try {
        const params = new URLSearchParams();
        params.append("page", this.currentPage);
        params.append("limit", this.pageSize);
        if (this.searchQuery) params.append("search", this.searchQuery);
        if (this.filterDepartment)
          params.append("department", this.filterDepartment);
        if (this.filterStatus) params.append("status", this.filterStatus);

        const response = await axios.get(
          `../Php/manage-employee/employee-management.php?${params.toString()}`,
        );

        if (response.data.success) {
          this.employees = response.data.employees || [];
          this.totalEmployees = response.data.total || 0;
        } else {
          this.showMessage(
            response.data.message || "Failed to load employees",
            "error",
          );
        }
      } catch (error) {
        this.showMessage("Failed to load employees", "error");
        console.error("Error loading employees:", error);
      } finally {
        this.loading = false;
      }
    },

    // Add new employee
    async addEmployee() {
      // Validate required fields for step 1
      if (!this.newEmployee.full_name || !this.newEmployee.email) {
        this.currentStep = 1;
        this.showMessage("Please fill in all required fields", "error");
        return;
      }

      // Validate email format
      const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
      if (!emailRegex.test(this.newEmployee.email)) {
        this.currentStep = 1;
        this.showMessage("Please enter a valid email address", "error");
        return;
      }

      // Validate required fields for step 2
      if (!this.newEmployee.position || !this.newEmployee.department) {
        this.currentStep = 2;
        this.showMessage("Please fill in all required fields", "error");
        return;
      }

      // Validate passwords for step 3
      if (!this.newEmployee.password || !this.newEmployee.confirm_password) {
        this.currentStep = 3;
        this.showMessage("Please fill in all required fields", "error");
        return;
      }

      // Validate passwords match
      if (this.newEmployee.password !== this.newEmployee.confirm_password) {
        this.currentStep = 3;
        this.showMessage("Passwords do not match", "error");
        return;
      }

      // Validate password strength
      if (this.newEmployee.password.length < 6) {
        this.currentStep = 3;
        this.showMessage("Password must be at least 6 characters", "error");
        return;
      }

      this.adding = true;

      try {
        const response = await axios.post(
          "../Php/manage-employee/employee-management.php",
          this.newEmployee,
        );

        if (response.data.success) {
          this.showMessage("Employee added successfully", "success");
          this.resetNewEmployeeForm();
          this.showAddModal = false;
          this.currentStep = 1;
          await this.loadEmployees();
          await this.loadDepartments(); // Refresh departments list
        } else {
          this.showMessage(
            response.data.message || "Failed to add employee",
            "error",
          );
        }
      } catch (error) {
        this.showMessage("Failed to add employee. Please try again.", "error");
        console.error("Add employee error:", error);
      } finally {
        this.adding = false;
      }
    },

    // Toggle employee status (only for active/inactive)
    async toggleEmployeeStatus(employeeId, currentStatus) {
      // Don't allow toggling for on_leave or terminated statuses
      if (currentStatus === "on_leave" || currentStatus === "terminated") {
        this.showMessage(
          "Please use the edit page to change this status",
          "error",
        );
        return;
      }

      const newStatus = currentStatus === "active" ? "inactive" : "active";
      const confirmMessage =
        currentStatus === "active"
          ? "Are you sure you want to deactivate this employee?"
          : "Are you sure you want to activate this employee?";

      if (!confirm(confirmMessage)) {
        return;
      }

      try {
        const response = await axios.put(
          "../Php/manage-employee/employee-management.php",
          {
            employee_id: employeeId,
            status: newStatus,
          },
        );

        if (response.data.success) {
          this.showMessage(
            `Employee ${newStatus === "active" ? "activated" : "deactivated"} successfully`,
            "success",
          );
          await this.loadEmployees();
        } else {
          this.showMessage(
            response.data.message || "Failed to update employee status",
            "error",
          );
        }
      } catch (error) {
        this.showMessage(
          "Failed to update employee status. Please try again.",
          "error",
        );
        console.error("Toggle status error:", error);
      }
    },

    // Reset new employee form
    resetNewEmployeeForm() {
      this.newEmployee = {
        full_name: "",
        email: "",
        phone: "",
        id_number: "",
        employee_code: "",
        position: "",
        department: "",
        employment_type: "full-time",
        start_date: new Date().toISOString().split("T")[0],
        work_location: "",
        tax_number: "",
        password: "",
        confirm_password: "",
      };
      this.currentStep = 1;
    },

    // Step navigation
    nextStep() {
      // Validate current step before moving to next
      if (this.currentStep === 1) {
        if (!this.newEmployee.full_name || !this.newEmployee.email) {
          this.showMessage("Please fill in all required fields", "error");
          return;
        }
        // Validate email format
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(this.newEmployee.email)) {
          this.showMessage("Please enter a valid email address", "error");
          return;
        }
      } else if (this.currentStep === 2) {
        if (!this.newEmployee.position || !this.newEmployee.department) {
          this.showMessage("Please fill in all required fields", "error");
          return;
        }
      }

      if (this.currentStep < 3) {
        this.currentStep++;
      }
    },

    prevStep() {
      if (this.currentStep > 1) {
        this.currentStep--;
      }
    },

    // Pagination functions
    prevPage() {
      if (this.currentPage > 1) {
        this.currentPage--;
        this.loadEmployees();
      }
    },

    nextPage() {
      if (this.currentPage * this.pageSize < this.totalEmployees) {
        this.currentPage++;
        this.loadEmployees();
      }
    },

    goToPage(page) {
      this.currentPage = page;
      this.loadEmployees();
    },

    // Show message
    showMessage(text, type = "info") {
      this.message = { text, type };
      setTimeout(() => {
        this.message = null;
      }, 5000);
    },

    // Format date
    formatDate(dateString) {
      if (!dateString) return "Not set";
      const date = new Date(dateString);
      return date.toLocaleDateString("en-US", {
        year: "numeric",
        month: "short",
        day: "numeric",
      });
    },
  };
}
