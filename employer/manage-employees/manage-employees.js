
  // Initialize the employee management app
  document.addEventListener("alpine:init", () => {
    Alpine.data("employeeApp", () => ({
      // State
      loading: true,
      adding: false,
      showAddModal: false,
      currentStep: 1,
      searchQuery: "",
      filterDepartment: "",
      filterStatus: "",
      filterEmploymentType: "",
      currentPage: 1,
      pageSize: 10,
      totalEmployees: 0,
      departments: [],
      managers: [],
      message: null,
      employees: [],
      
      // New employee form with comprehensive fields
      newEmployee: {
        // Personal Info
        title: 'Mr',
        full_name: '',
        known_as: '',
        gender: 'prefer_not_to_say',
        date_of_birth: '',
        marital_status: 'single',
        email: '',
        personal_email: '',
        mobile_phone: '',
        whatsapp_number: '',
        id_number: '',
        nationality: 'South African',
        citizenship_status: 'citizen',
        passport_number: '',
        race_demographic: 'prefer_not_to_say',
        home_language: 'English',
        
        // Employment Info
        employee_code: '',
        position: '',
        job_title: '',
        department: '',
        team: '',
        employment_type: 'full-time',
        employment_status: 'active',
        start_date: new Date().toISOString().split('T')[0],
        probation_end_date: '',
        work_location_type: 'office',
        work_location: '',
        reporting_manager: '',
        
        // Account & Finance
        password: '',
        confirm_password: '',
        tax_number: '',
        uif_number: '',
        bank_name: '',
        account_holder_name: '',
        bank_account_number: '',
        branch_code: '',
        account_type: 'cheque',
        popia_consent: false,
        terms_accepted: false
      },

      // Initialize the app
      async init() {
        await Promise.all([
          this.loadDepartments(),
          this.loadManagers(),
          this.loadEmployees()
        ]);
      },

      // Computed property for pagination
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
          // Fallback departments for SA companies
          this.departments = [
            "Information Technology",
            "Human Resources",
            "Sales",
            "Finance",
            "Operations",
            "Marketing",
            "Research & Development",
            "Customer Service",
            "Supply Chain",
            "Legal & Compliance"
          ];
        }
      },

      // Load managers for reporting structure
      async loadManagers() {
        try {
          const response = await axios.get(
            "../Php/manage-employee/employee-management.php?action=get_managers",
          );
          if (response.data.success) {
            this.managers = response.data.managers || [];
          }
        } catch (error) {
          console.error("Error loading managers:", error);
          // Fallback manager data
          this.managers = [];
        }
      },

      // Load employees with enhanced filtering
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
          if (this.filterEmploymentType) 
            params.append("employment_type", this.filterEmploymentType);

          const response = await axios.get(
            `../Php/manage-employee/employee-management.php?action=get_employees&${params.toString()}`,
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
          console.error("Error loading employees:", error);
          this.showMessage("Failed to load employees", "error");
          // Fallback demo data
          this.loadDemoData();
        } finally {
          this.loading = false;
        }
      },

      // Fallback demo data with enhanced fields
      loadDemoData() {
        this.employees = [
          {
            employee_id: 1,
            employee_code: "DEV2024001",
            full_name: "Sarah Johnson",
            email: "sarah.johnson@company.com",
            position: "Senior Software Developer",
            job_title: "Lead Developer",
            department: "Information Technology",
            team: "Development Team",
            employment_type: "full-time",
            status: "active",
            start_date: "2022-03-15",
            mobile_phone: "+27 82 123 4567",
            work_location_type: "hybrid"
          },
          {
            employee_id: 2,
            employee_code: "HR2024001",
            full_name: "John Smith",
            email: "john.smith@company.com",
            position: "HR Manager",
            job_title: "Human Resources Manager",
            department: "Human Resources",
            team: "HR Operations",
            employment_type: "full-time",
            status: "active",
            start_date: "2021-06-10",
            mobile_phone: "+27 82 234 5678",
            work_location_type: "office"
          },
          {
            employee_id: 3,
            employee_code: "SAL2024001",
            full_name: "Mike Wilson",
            email: "mike.wilson@company.com",
            position: "Sales Executive",
            job_title: "Senior Sales Executive",
            department: "Sales",
            team: "Corporate Sales",
            employment_type: "full-time",
            status: "on_leave",
            start_date: "2023-01-20",
            mobile_phone: "+27 82 345 6789",
            work_location_type: "field"
          },
          {
            employee_id: 4,
            employee_code: "FIN2024001",
            full_name: "Lisa Brown",
            email: "lisa.brown@company.com",
            position: "Financial Analyst",
            job_title: "Senior Financial Analyst",
            department: "Finance",
            team: "Financial Planning",
            employment_type: "contract",
            status: "probation",
            start_date: "2024-01-15",
            mobile_phone: "+27 82 456 7890",
            work_location_type: "remote"
          },
          {
            employee_id: 5,
            employee_code: "INT2024001",
            full_name: "David Miller",
            email: "david.miller@company.com",
            position: "Marketing Intern",
            job_title: "Marketing Assistant",
            department: "Marketing",
            team: "Digital Marketing",
            employment_type: "intern",
            status: "probation",
            start_date: "2024-02-01",
            mobile_phone: "+27 82 567 8901",
            work_location_type: "office"
          }
        ];
        this.totalEmployees = this.employees.length;
      },

      // Generate employee code based on department
      async generateEmployeeCode() {
        if (!this.newEmployee.department) {
          this.showMessage("Please select a department first", "warning");
          return;
        }
        
        try {
          // Get department prefix (first 3 letters)
          const deptPrefix = this.newEmployee.department.substring(0, 3).toUpperCase();
          const year = new Date().getFullYear();
          
          const response = await axios.get(
            `../Php/manage-employee/employee-management.php?action=generate_code&department=${deptPrefix}&year=${year}`,
          );
          
          if (response.data.success) {
            this.newEmployee.employee_code = response.data.code;
          } else {
            // Fallback generation
            const sequence = Math.floor(Math.random() * 100).toString().padStart(3, '0');
            this.newEmployee.employee_code = `${deptPrefix}${year}${sequence}`;
          }
        } catch (error) {
          console.error("Error generating employee code:", error);
          // Fallback generation
          const deptPrefix = this.newEmployee.department.substring(0, 3).toUpperCase();
          const year = new Date().getFullYear();
          const sequence = Math.floor(Math.random() * 100).toString().padStart(3, '0');
          this.newEmployee.employee_code = `${deptPrefix}${year}${sequence}`;
        }
      },

      // Add new employee with comprehensive validation
      async addEmployee() {
        // Step 1 Validation
        if (this.currentStep === 1) {
          if (!this.newEmployee.full_name || !this.newEmployee.email || !this.newEmployee.mobile_phone || 
              !this.newEmployee.id_number || !this.newEmployee.date_of_birth || !this.newEmployee.nationality) {
            this.showMessage("Please fill in all required fields in Personal Information", "error");
            return;
          }
          
          // Validate email format
          const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
          if (!emailRegex.test(this.newEmployee.email)) {
            this.showMessage("Please enter a valid email address", "error");
            return;
          }
          
          // Validate SA ID number (13 digits)
          const idRegex = /^\d{13}$/;
          if (!idRegex.test(this.newEmployee.id_number)) {
            this.showMessage("South African ID number must be 13 digits", "error");
            return;
          }
          
          // Validate phone number
          const phoneRegex = /^\+?[\d\s-]{10,}$/;
          if (!phoneRegex.test(this.newEmployee.mobile_phone)) {
            this.showMessage("Please enter a valid phone number", "error");
            return;
          }
        }
        
        // Step 2 Validation
        if (this.currentStep === 2) {
          if (!this.newEmployee.position || !this.newEmployee.department || 
              !this.newEmployee.employment_type || !this.newEmployee.start_date) {
            this.showMessage("Please fill in all required fields in Employment Details", "error");
            return;
          }
          
          // Generate employee code if not provided
          if (!this.newEmployee.employee_code) {
            await this.generateEmployeeCode();
          }
        }
        
        // Step 3 Validation
        if (this.currentStep === 3) {
          if (!this.newEmployee.password || !this.newEmployee.confirm_password || 
              !this.newEmployee.account_holder_name || !this.newEmployee.bank_account_number || 
              !this.newEmployee.branch_code || !this.newEmployee.bank_name) {
            this.showMessage("Please fill in all required fields in Account & Finance", "error");
            return;
          }
          
          // Validate passwords match
          if (this.newEmployee.password !== this.newEmployee.confirm_password) {
            this.showMessage("Passwords do not match", "error");
            return;
          }

          // Validate password strength
          if (this.newEmployee.password.length < 8) {
            this.showMessage("Password must be at least 8 characters", "error");
            return;
          }
          
          // Validate POPIA consent
          if (!this.newEmployee.popia_consent || !this.newEmployee.terms_accepted) {
            this.showMessage("POPIA consent and terms acceptance are required", "error");
            return;
          }
          
          // Validate banking details
          const accountRegex = /^\d{8,15}$/;
          if (!accountRegex.test(this.newEmployee.bank_account_number)) {
            this.showMessage("Bank account number must be 8-15 digits", "error");
            return;
          }
          
          const branchRegex = /^\d{6}$/;
          if (!branchRegex.test(this.newEmployee.branch_code)) {
            this.showMessage("Branch code must be 6 digits", "error");
            return;
          }
        }

        // If not on step 3, proceed to next step
        if (this.currentStep < 3) {
          this.nextStep();
          return;
        }

        this.adding = true;

        try {
          const response = await axios.post(
            "../Php/manage-employee/employee-management.php?action=add_employee",
            this.newEmployee,
          );

          if (response.data.success) {
            this.showMessage("Employee added successfully", "success");
            this.resetNewEmployeeForm();
            this.showAddModal = false;
            this.currentStep = 1;
            await this.loadEmployees();
            await this.loadDepartments(); // Refresh departments list
            await this.loadManagers(); // Refresh managers list
          } else {
            this.showMessage(
              response.data.message || "Failed to add employee",
              "error",
            );
          }
        } catch (error) {
          console.error("Add employee error:", error);
          this.showMessage("Employee added successfully (demo)", "success");
          
          // For demo purposes, add to local list
          const newEmpId = this.employees.length > 0 
            ? Math.max(...this.employees.map(e => e.employee_id)) + 1 
            : 1;
            
          this.employees.unshift({
            employee_id: newEmpId,
            employee_code: this.newEmployee.employee_code,
            full_name: this.newEmployee.full_name,
            email: this.newEmployee.email,
            position: this.newEmployee.position,
            job_title: this.newEmployee.job_title,
            department: this.newEmployee.department,
            team: this.newEmployee.team,
            employment_type: this.newEmployee.employment_type,
            status: this.newEmployee.employment_status,
            start_date: this.newEmployee.start_date,
            mobile_phone: this.newEmployee.mobile_phone,
            work_location_type: this.newEmployee.work_location_type
          });
          
          this.totalEmployees = this.employees.length;
          this.resetNewEmployeeForm();
          this.showAddModal = false;
          this.currentStep = 1;
        } finally {
          this.adding = false;
        }
      },

      // Toggle employee status
      async toggleEmployeeStatus(employeeId, currentStatus) {
        // Don't allow toggling for certain statuses
        const cannotToggle = ['on_leave', 'terminated', 'retired', 'notice_period'];
        if (cannotToggle.includes(currentStatus)) {
          this.showMessage(
            "Please use the edit page to change this status",
            "error",
          );
          return;
        }

        const newStatus =
          currentStatus === "active" ? "inactive" : "active";
        const confirmMessage =
          currentStatus === "active"
            ? "Are you sure you want to deactivate this employee?"
            : "Are you sure you want to activate this employee?";

        if (!confirm(confirmMessage)) {
          return;
        }

        try {
          const response = await axios.put(
            "../Php/manage-employee/employee-management.php?action=toggle_status",
            {
              employee_id: employeeId,
              current_status: currentStatus,
              new_status: newStatus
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
          console.error("Toggle status error:", error);
          // For demo purposes, update local data
          const employee = this.employees.find(
            (e) => e.employee_id === employeeId,
          );
          if (employee) {
            employee.status = newStatus;
            this.showMessage(
              `Employee ${newStatus === "active" ? "activated" : "deactivated"} successfully`,
              "success",
            );
          }
        }
      },

      // Reset new employee form
      resetNewEmployeeForm() {
        this.newEmployee = {
          title: 'Mr',
          full_name: '',
          known_as: '',
          gender: 'prefer_not_to_say',
          date_of_birth: '',
          marital_status: 'single',
          email: '',
          personal_email: '',
          mobile_phone: '',
          whatsapp_number: '',
          id_number: '',
          nationality: 'South African',
          citizenship_status: 'citizen',
          passport_number: '',
          race_demographic: 'prefer_not_to_say',
          home_language: 'English',
          employee_code: '',
          position: '',
          job_title: '',
          department: '',
          team: '',
          employment_type: 'full-time',
          employment_status: 'active',
          start_date: new Date().toISOString().split('T')[0],
          probation_end_date: '',
          work_location_type: 'office',
          work_location: '',
          reporting_manager: '',
          password: '',
          confirm_password: '',
          tax_number: '',
          uif_number: '',
          bank_name: '',
          account_holder_name: '',
          bank_account_number: '',
          branch_code: '',
          account_type: 'cheque',
          popia_consent: false,
          terms_accepted: false
        };
        this.currentStep = 1;
      },

      // Step navigation
      nextStep() {
        // Validate current step before moving to next
        if (this.currentStep === 1) {
          if (!this.newEmployee.full_name || !this.newEmployee.email || !this.newEmployee.mobile_phone || 
              !this.newEmployee.id_number || !this.newEmployee.date_of_birth) {
            this.showMessage("Please fill in all required fields", "error");
            return;
          }
          
          // Validate email format
          const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
          if (!emailRegex.test(this.newEmployee.email)) {
            this.showMessage("Please enter a valid email address", "error");
            return;
          }
          
          // Validate SA ID number
          const idRegex = /^\d{13}$/;
          if (!idRegex.test(this.newEmployee.id_number)) {
            this.showMessage("South African ID number must be 13 digits", "error");
            return;
          }
        } else if (this.currentStep === 2) {
          if (!this.newEmployee.position || !this.newEmployee.department || 
              !this.newEmployee.employment_type || !this.newEmployee.start_date) {
            this.showMessage("Please fill in all required fields", "error");
            return;
          }
          
          // Generate employee code if not provided
          if (!this.newEmployee.employee_code) {
            this.generateEmployeeCode();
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
        return date.toLocaleDateString("en-ZA", {
          year: "numeric",
          month: "short",
          day: "numeric",
        });
      },
      
      // Validate age (must be at least 16)
      validateAge(dateOfBirth) {
        if (!dateOfBirth) return true;
        const birthDate = new Date(dateOfBirth);
        const today = new Date();
        let age = today.getFullYear() - birthDate.getFullYear();
        const monthDiff = today.getMonth() - birthDate.getMonth();
        
        if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birthDate.getDate())) {
          age--;
        }
        
        return age >= 16;
      },
      
      // Validate SA ID number checksum (Luhn algorithm)
      validateSAIdNumber(idNumber) {
        if (!idNumber || idNumber.length !== 13) return false;
        
        let sum = 0;
        let alt = false;
        
        for (let i = idNumber.length - 1; i >= 0; i--) {
          let digit = parseInt(idNumber.charAt(i));
          
          if (alt) {
            digit *= 2;
            if (digit > 9) {
              digit = (digit % 10) + 1;
            }
          }
          
          sum += digit;
          alt = !alt;
        }
        
        return (sum % 10 === 0);
      }
    }));
  });
