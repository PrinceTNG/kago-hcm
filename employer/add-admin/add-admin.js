// add-admin.js
function adminApp() {
  return {
    // State
    loading: true,
    darkMode: false,
    keyVerified: false,
    superKey: "",
    showPassword: false,
    showConfirmPassword: false,
    verifyingKey: false,
    submitting: false,
    emailStatus: "",
    passwordStrength: "weak",
    passwordStrengthText: "Password strength",
    alert: {
      type: "",
      message: "",
    },
    departments: [],
    roles: [],
    permissions: [],

    // Form Data
    formData: {
      full_name: "",
      email: "",
      phone_number: "",
      department: "",
      role: "hr_admin",
      access_schedule: "24_7",
      start_date: new Date().toISOString().split("T")[0],
      permissions: [],
      password: "",
      confirm_password: "",
    },

    // Initialize
    async init() {
      // Set loading to false
      setTimeout(() => {
        this.loading = false;
      }, 500);

      // Check for dark mode preference
      if (
        localStorage.getItem("darkMode") === "true" ||
        (!("darkMode" in localStorage) &&
          window.matchMedia("(prefers-color-scheme: dark)").matches)
      ) {
        this.darkMode = true;
        document.documentElement.classList.add("dark");
      }

      // Load initial data
      await this.loadInitialData();
      
      // Load draft if exists
      this.loadDraft();

      console.log("Admin app initialized");
    },

    // Load initial data (departments, roles, permissions)
    async loadInitialData() {
      try {
        // Load departments
        const deptResponse = await axios.post("../../Php/admin/add-admin.php", {
          action: "get_departments",
        });
        if (deptResponse.data.success) {
          this.departments = deptResponse.data.data.departments || [];
        }

        // Load roles
        const rolesResponse = await axios.post("../../Php/admin/add-admin.php", {
          action: "get_roles",
        });
        if (rolesResponse.data.success) {
          this.roles = rolesResponse.data.data.roles || [];
        }

        // Load permissions
        const permResponse = await axios.post("../../Php/admin/add-admin.php", {
          action: "get_permissions",
        });
        if (permResponse.data.success) {
          this.permissions = permResponse.data.data.permissions || [];
        }
      } catch (error) {
        console.error("Error loading initial data:", error);
      }
    },

    // Toggle dark mode
    toggleDarkMode() {
      this.darkMode = !this.darkMode;
      localStorage.setItem("darkMode", this.darkMode);
      if (this.darkMode) {
        document.documentElement.classList.add("dark");
      } else {
        document.documentElement.classList.remove("dark");
      }
    },

    // Toggle key visibility
    toggleKeyVisibility() {
      const input = document.querySelector(
        'input[type="password"][x-model="superKey"]',
      );
      if (input) {
        input.type = input.type === "password" ? "text" : "password";
      }
    },

    // Verify Super Admin Key
    async verifySuperKey() {
      if (!this.superKey.trim()) {
        this.showAlert("Please enter super admin key", "error");
        return;
      }

      this.verifyingKey = true;

      try {
        const formData = new FormData();
        formData.append("action", "verify_key");
        formData.append("super_key", this.superKey);

        const response = await axios.post("../../Php/admin/add-admin.php", formData);

        if (response.data.success) {
          this.keyVerified = true;
          this.showAlert("Super admin key verified successfully!", "success");
        } else {
          this.showAlert(
            response.data.message || "Invalid super admin key",
            "error",
          );
        }
      } catch (error) {
        console.error("Verification error:", error);
        this.showAlert("Failed to verify key. Please try again.", "error");
      } finally {
        this.verifyingKey = false;
      }
    },

    // Check if email exists
    async checkEmailExists() {
      if (!this.formData.email || !this.validateEmail(this.formData.email)) {
        this.emailStatus = "";
        return;
      }

      try {
        const formData = new FormData();
        formData.append("action", "check_email");
        formData.append("email", this.formData.email);

        const response = await axios.post("../../Php/admin/add-admin.php", formData);

        if (response.data.success) {
          this.emailStatus = response.data.data.exists ? "exists" : "available";
          if (this.emailStatus === "exists") {
            this.showAlert("Email already exists in the system", "error");
          }
        } else {
          this.emailStatus = "";
          if (response.data.message) {
            this.showAlert(response.data.message, "error");
          }
        }
      } catch (error) {
        console.error("Email check error:", error);
        this.emailStatus = "";
        this.showAlert("Failed to check email availability", "error");
      }
    },

    // Validate email
    validateEmail(email) {
      const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
      return re.test(email);
    },

    // Check password strength
    checkPasswordStrength() {
      const password = this.formData.password;
      if (!password) {
        this.passwordStrength = "weak";
        this.passwordStrengthText = "Password strength";
        return;
      }

      let score = 0;

      // Length check
      if (password.length >= 8) score++;
      if (password.length >= 12) score++;

      // Complexity checks
      if (/[A-Z]/.test(password)) score++;
      if (/[a-z]/.test(password)) score++;
      if (/[0-9]/.test(password)) score++;
      if (/[^A-Za-z0-9]/.test(password)) score++;

      if (score <= 2) {
        this.passwordStrength = "weak";
        this.passwordStrengthText = "Weak password - minimum 8 chars with mixed case, numbers, symbols";
      } else if (score <= 4) {
        this.passwordStrength = "fair";
        this.passwordStrengthText = "Fair password - could be stronger";
      } else if (score <= 5) {
        this.passwordStrength = "good";
        this.passwordStrengthText = "Good password";
      } else {
        this.passwordStrength = "strong";
        this.passwordStrengthText = "Strong password";
      }
    },

    // Generate strong password
    generateStrongPassword() {
      const chars = {
        uppercase: "ABCDEFGHIJKLMNOPQRSTUVWXYZ",
        lowercase: "abcdefghijklmnopqrstuvwxyz",
        numbers: "0123456789",
        symbols: "!@#$%^&*()_+-=[]{}|;:,.<>?"
      };
      
      let password = "";

      // Ensure at least one of each type
      password += chars.uppercase[Math.floor(Math.random() * chars.uppercase.length)];
      password += chars.lowercase[Math.floor(Math.random() * chars.lowercase.length)];
      password += chars.numbers[Math.floor(Math.random() * chars.numbers.length)];
      password += chars.symbols[Math.floor(Math.random() * chars.symbols.length)];

      // Fill remaining characters with all possible characters
      const allChars = chars.uppercase + chars.lowercase + chars.numbers + chars.symbols;
      for (let i = 4; i < 12; i++) {
        password += allChars.charAt(Math.floor(Math.random() * allChars.length));
      }

      // Shuffle the password
      password = password.split("").sort(() => Math.random() - 0.5).join("");

      this.formData.password = password;
      this.formData.confirm_password = password;
      this.checkPasswordStrength();
      this.showAlert("Strong password generated successfully!", "success");
    },

    // Toggle permission
    togglePermission(permission) {
      if (this.formData.permissions.includes(permission)) {
        this.formData.permissions = this.formData.permissions.filter(p => p !== permission);
      } else {
        this.formData.permissions.push(permission);
      }
    },

    // Select all permissions
    selectAllPermissions() {
      if (this.formData.role === 'viewer') {
        this.showAlert('Viewers cannot have management permissions', 'error');
        return;
      }
      
      const allPerms = this.permissions.map(p => p.value);
      this.formData.permissions = [...allPerms];
      this.showAlert("All permissions selected", "info");
    },

    // Clear all permissions
    clearAllPermissions() {
      this.formData.permissions = [];
      this.showAlert("All permissions cleared", "info");
    },

    // Validate permissions based on role
    validatePermissions() {
      const role = this.formData.role;
      
      // Remove permissions based on role restrictions
      if (role !== 'super_admin') {
        // Non-super admins cannot have manage_admins or manage_settings
        this.formData.permissions = this.formData.permissions.filter(
          permission => !['manage_admins', 'manage_settings'].includes(permission)
        );
      }
      
      if (role === 'viewer') {
        // Viewers cannot have any management permissions
        this.formData.permissions = [];
      }
      
      // Add default permissions for roles
      const defaultPermissions = {
        'hr_admin': ['manage_employees', 'manage_leave'],
        'payroll_admin': ['manage_payroll']
      };
      
      if (defaultPermissions[role]) {
        defaultPermissions[role].forEach(perm => {
          if (!this.formData.permissions.includes(perm)) {
            this.formData.permissions.push(perm);
          }
        });
      }
      
      // Remove duplicates
      this.formData.permissions = [...new Set(this.formData.permissions)];
    },

    // Create Admin
    async createAdmin() {
      // Validate form
      if (!this.validateForm()) {
        return;
      }

      // Validate permissions based on role
      this.validatePermissions();

      this.submitting = true;

      try {
        const formData = new FormData();
        formData.append("action", "create_admin");
        formData.append("super_key", this.superKey);
        
        // Append all form data
        Object.keys(this.formData).forEach(key => {
          if (key === 'permissions') {
            formData.append(key, JSON.stringify(this.formData[key]));
          } else {
            formData.append(key, this.formData[key]);
          }
        });

        const response = await axios.post("../../Php/admin/add-admin.php", formData);

        if (response.data.success) {
          this.showAlert("Admin created successfully!", "success");
          
          // Show welcome email preview if available
          if (response.data.data.welcome_email) {
            this.showWelcomeEmailPreview(response.data.data.welcome_email);
          }
          
          // Reset form but keep super key
          this.resetForm();
          this.keyVerified = false;
          this.superKey = "";
          
          // Show success modal with admin details
          this.showSuccessModal(response.data.data);
        } else {
          this.showAlert(response.data.message, "error");
        }
      } catch (error) {
        console.error("Create admin error:", error);
        if (error.response?.data?.message) {
          this.showAlert(error.response.data.message, "error");
        } else {
          this.showAlert("Failed to create admin. Please try again.", "error");
        }
      } finally {
        this.submitting = false;
      }
    },

    // Show success modal
    showSuccessModal(adminData) {
      const modalHtml = `
        <div class="fixed inset-0 flex items-center justify-center p-4" style="z-index: 99999; background-color: rgba(0, 0, 0, 0.5);">
          <div class="bg-white dark:bg-gray-800 rounded-xl shadow-2xl max-w-md w-full border-4 border-green-500" style="max-height: 90vh; overflow-y: auto;">
            <div class="p-6">
              <div class="text-center mb-4">
                <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-green-100 dark:bg-green-900/30 border-2 border-green-500">
                  <svg class="h-10 w-10 text-green-600 dark:text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path>
                  </svg>
                </div>
                <h3 class="mt-4 text-xl font-bold text-gray-900 dark:text-white">Admin Account Created Successfully! 🎉</h3>
                <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">
                  The administrator account has been created and is ready for use.
                </p>
              </div>
              
              <div class="mb-4 rounded-lg bg-gradient-to-br from-green-50 to-blue-50 dark:from-gray-900 dark:to-gray-800 p-4 border-2 border-green-200 dark:border-green-800">
                <h4 class="mb-3 text-sm font-bold text-gray-800 dark:text-gray-200 flex items-center gap-2">
                  <svg class="h-5 w-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                  </svg>
                  Account Details:
                </h4>
                <div class="space-y-2 text-sm">
                  <div class="flex justify-between p-2 bg-white dark:bg-gray-700 rounded">
                    <span class="text-gray-600 dark:text-gray-400 font-medium">Name:</span>
                    <span class="font-bold text-gray-900 dark:text-white">${adminData.name}</span>
                  </div>
                  <div class="flex justify-between p-2 bg-white dark:bg-gray-700 rounded">
                    <span class="text-gray-600 dark:text-gray-400 font-medium">Email:</span>
                    <span class="font-bold text-gray-900 dark:text-white">${adminData.email}</span>
                  </div>
                  <div class="flex justify-between p-2 bg-white dark:bg-gray-700 rounded">
                    <span class="text-gray-600 dark:text-gray-400 font-medium">Role:</span>
                    <span class="font-bold text-blue-600 dark:text-blue-400">${this.formatRoleName(adminData.role)}</span>
                  </div>
                  <div class="flex justify-between p-2 bg-white dark:bg-gray-700 rounded">
                    <span class="text-gray-600 dark:text-gray-400 font-medium">Status:</span>
                    <span class="font-bold text-green-600 dark:text-green-400">✓ Active</span>
                  </div>
                </div>
              </div>
              
              <div class="flex flex-col sm:flex-row justify-center gap-3">
                <button 
                  onclick="this.closest('.fixed').remove()"
                  class="rounded-lg bg-blue-600 px-6 py-3 text-sm font-bold text-white hover:bg-blue-700 shadow-lg transition-all hover:scale-105"
                >
                  ✓ Done
                </button>
                <a 
                  href="../admin-profile/admin-profile.html"
                  class="rounded-lg border-2 border-blue-600 bg-white px-6 py-3 text-sm font-bold text-blue-600 hover:bg-blue-50 dark:border-blue-400 dark:bg-gray-700 dark:text-blue-400 dark:hover:bg-gray-600 shadow-lg transition-all hover:scale-105 text-center"
                >
                  👥 View All Admins
                </a>
              </div>
            </div>
          </div>
        </div>
      `;

      // Insert modal into DOM
      const modalContainer = document.createElement('div');
      modalContainer.innerHTML = modalHtml;
      document.body.appendChild(modalContainer.firstElementChild);
    },

    // Show welcome email preview
    showWelcomeEmailPreview(emailContent) {
      const emailLines = emailContent.split("\n");
      const subject = emailLines[0].replace("Subject: ", "");
      const body = emailLines.slice(2).join("\n");

      const modalHtml = `
        <div class="fixed inset-0 z-99999 flex items-center justify-center p-4 bg-black/50">
          <div class="bg-white dark:bg-gray-800 rounded-xl shadow-2xl max-w-2xl w-full max-h-[90vh] overflow-y-auto">
            <div class="p-6">
              <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Welcome Email Preview</h3>
                <button onclick="this.closest('.fixed').remove()" class="text-gray-400 hover:text-gray-600">
                  <i class="bi-x-lg"></i>
                </button>
              </div>
              <div class="mb-4 p-4 bg-gray-50 dark:bg-gray-900 rounded-lg">
                <div class="mb-2">
                  <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Subject:</span>
                  <span class="ml-2 text-gray-900 dark:text-white">${subject}</span>
                </div>
                <div class="border-t border-gray-200 dark:border-gray-700 pt-2">
                  <pre class="text-sm text-gray-600 dark:text-gray-400 whitespace-pre-wrap">${body}</pre>
                </div>
              </div>
              <div class="flex justify-end">
                <button onclick="this.closest('.fixed').remove()" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">
                  Close
                </button>
              </div>
            </div>
          </div>
        </div>
      `;

      const modalContainer = document.createElement('div');
      modalContainer.innerHTML = modalHtml;
      document.body.appendChild(modalContainer.firstElementChild);
    },

    // Validate form
    validateForm() {
      // Check if key is verified
      if (!this.keyVerified) {
        this.showAlert("Please verify super admin key first", "error");
        return false;
      }

      // Check required fields
      const required = ["full_name", "email", "password", "confirm_password"];
      for (const field of required) {
        if (!this.formData[field] || this.formData[field].trim() === "") {
          this.showAlert(`Please fill in ${field.replace("_", " ")}`, "error");
          return false;
        }
      }

      // Validate email
      if (!this.validateEmail(this.formData.email)) {
        this.showAlert("Please enter a valid email address", "error");
        return false;
      }

      // Check email availability
      if (this.emailStatus === "exists") {
        this.showAlert("Email already exists in the system", "error");
        return false;
      }

      // Check password match
      if (this.formData.password !== this.formData.confirm_password) {
        this.showAlert("Passwords do not match", "error");
        return false;
      }

      // Check password strength
      if (this.formData.password.length < 8) {
        this.showAlert("Password must be at least 8 characters long", "error");
        return false;
      }

      // Check for at least one uppercase, lowercase, number, and special character
      const password = this.formData.password;
      if (!/[A-Z]/.test(password)) {
        this.showAlert("Password must contain at least one uppercase letter", "error");
        return false;
      }
      if (!/[a-z]/.test(password)) {
        this.showAlert("Password must contain at least one lowercase letter", "error");
        return false;
      }
      if (!/[0-9]/.test(password)) {
        this.showAlert("Password must contain at least one number", "error");
        return false;
      }
      if (!/[^A-Za-z0-9]/.test(password)) {
        this.showAlert("Password must contain at least one special character", "error");
        return false;
      }

      // Validate phone number if provided
      if (this.formData.phone_number && !this.validatePhoneNumber(this.formData.phone_number)) {
        this.showAlert("Please enter a valid phone number", "error");
        return false;
      }

      return true;
    },

    // Validate phone number
    validatePhoneNumber(phone) {
      // Basic phone validation - allows international format
      const phoneRegex = /^[\+]?[1-9][\d]{0,15}$/;
      // Remove all non-digit characters except leading +
      const cleanPhone = phone.replace(/[^\d\+]/g, '');
      return phoneRegex.test(cleanPhone);
    },

    // Reset form
    resetForm() {
      this.formData = {
        full_name: "",
        email: "",
        phone_number: "",
        department: "",
        role: "hr_admin",
        access_schedule: "24_7",
        start_date: new Date().toISOString().split("T")[0],
        permissions: [],
        password: "",
        confirm_password: "",
      };
      this.emailStatus = "";
      this.passwordStrength = "weak";
      this.passwordStrengthText = "Password strength";
      this.showPassword = false;
      this.showConfirmPassword = false;
    },

    // Save as draft
    saveAsDraft() {
      const draft = {
        data: this.formData,
        saved_at: new Date().toISOString(),
        version: '1.0'
      };
      localStorage.setItem("admin_draft", JSON.stringify(draft));
      this.showAlert("Form saved as draft successfully", "info");
    },

    // Load draft
    loadDraft() {
      const draft = localStorage.getItem("admin_draft");
      if (draft) {
        try {
          const draftData = JSON.parse(draft);
          // Only load draft if it's recent (less than 7 days old)
          const savedDate = new Date(draftData.saved_at);
          const today = new Date();
          const daysDiff = (today - savedDate) / (1000 * 60 * 60 * 24);
          
          if (daysDiff < 7) {
            this.formData = { ...this.formData, ...draftData.data };
            // Update email status and password strength
            if (this.formData.email) {
              this.checkEmailExists();
            }
            if (this.formData.password) {
              this.checkPasswordStrength();
            }
            this.showAlert("Draft loaded successfully", "info");
          } else {
            localStorage.removeItem("admin_draft");
            this.showAlert("Draft expired and has been cleared", "info");
          }
        } catch (error) {
          console.error("Error loading draft:", error);
          localStorage.removeItem("admin_draft");
        }
      }
    },

    // Clear draft
    clearDraft() {
      localStorage.removeItem("admin_draft");
      this.resetForm();
      this.showAlert("Draft cleared", "info");
    },

    // Format permission name for display
    formatPermissionName(permission) {
      return permission
        .replace(/_/g, ' ')
        .replace(/\b\w/g, l => l.toUpperCase());
    },

    // Format role name for display
    formatRoleName(role) {
      const roleNames = {
        'super_admin': 'Super Administrator',
        'hr_admin': 'HR Administrator',
        'payroll_admin': 'Payroll Administrator',
        'viewer': 'Viewer'
      };
      return roleNames[role] || role.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
    },

    // Get permission description
    getPermissionDescription(permissionValue) {
      const perm = this.permissions.find(p => p.value === permissionValue);
      return perm ? perm.description : '';
    },

    // Show alert
    showAlert(message, type = "info") {
      this.alert = { type, message };

      // Auto-hide after 5 seconds
      setTimeout(() => {
        if (this.alert.message === message) {
          this.alert.message = "";
        }
      }, 5000);
    },
  };
}

// Register the component with Alpine.js
document.addEventListener("alpine:init", () => {
  Alpine.data("adminApp", adminApp);
});