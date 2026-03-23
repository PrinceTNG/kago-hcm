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
    init() {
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

      // Load draft if exists
      this.loadDraft();

      console.log("Admin app initialized");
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
        const response = await axios.post(
          "../Php/admin/add-admin.php",
          {
            action: "verify_key",
            super_key: this.superKey,
          },
          {
            headers: {
              "Content-Type": "application/x-www-form-urlencoded",
            },
          },
        );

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
        const response = await axios.post("../Php/admin/add-admin.php", {
          action: "check_email",
          email: this.formData.email,
        });

        if (response.data.success) {
          this.emailStatus = response.data.data.exists ? "exists" : "available";
        } else {
          this.emailStatus = "";
          this.showAlert(response.data.message, "error");
        }
      } catch (error) {
        console.error("Email check error:", error);
        this.emailStatus = "";
        this.showAlert("Failed to check email. Please try again.", "error");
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
        this.passwordStrengthText = "Weak password";
      } else if (score <= 4) {
        this.passwordStrength = "fair";
        this.passwordStrengthText = "Fair password";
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
      const chars =
        "ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789!@#$%^&*()_+-=[]{}|;:,.<>?";
      let password = "";

      // Ensure at least one of each type
      password += this.getRandomChar("ABCDEFGHIJKLMNOPQRSTUVWXYZ");
      password += this.getRandomChar("abcdefghijklmnopqrstuvwxyz");
      password += this.getRandomChar("0123456789");
      password += this.getRandomChar("!@#$%^&*()_+-=[]{}|;:,.<>?");

      // Fill remaining characters
      for (let i = 4; i < 12; i++) {
        password += chars.charAt(Math.floor(Math.random() * chars.length));
      }

      // Shuffle the password
      password = password
        .split("")
        .sort(() => 0.5 - Math.random())
        .join("");

      this.formData.password = password;
      this.formData.confirm_password = password;
      this.checkPasswordStrength();
      this.showAlert("Strong password generated successfully!", "success");
    },

    getRandomChar(chars) {
      return chars.charAt(Math.floor(Math.random() * chars.length));
    },

    // Create Admin
    async createAdmin() {
      // Validate form
      if (!this.validateForm()) {
        return;
      }

      this.submitting = true;

      try {
        const response = await axios.post(
          "../Php/admin/add-admin.php",
          {
            action: "create_admin",
            super_key: this.superKey,
            ...this.formData,
            permissions: JSON.stringify(this.formData.permissions),
          },
          {
            headers: {
              "Content-Type": "application/x-www-form-urlencoded",
            },
          },
        );

        if (response.data.success) {
          this.showAlert("Admin created successfully!", "success");
          // Show welcome email preview if available
          if (response.data.data.welcome_email) {
            this.showWelcomeEmailPreview(response.data.data.welcome_email);
          }
          this.resetForm();
          // Removed redirection - user stays on current page
        } else {
          this.showAlert(response.data.message, "error");
        }
      } catch (error) {
        console.error("Create admin error:", error);
        this.showAlert("Failed to create admin. Please try again.", "error");
      } finally {
        this.submitting = false;
      }
    },

    // Show welcome email preview
    showWelcomeEmailPreview(emailContent) {
      // Create a modal or alert to show the email content
      const emailLines = emailContent.split("\n");
      const subject = emailLines[0].replace("Subject: ", "");
      const body = emailLines.slice(2).join("\n");

      const preview = `
        <div class="bg-white dark:bg-gray-800 p-4 rounded-lg shadow-lg">
          <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">Welcome Email Preview</h3>
          <div class="mb-2">
            <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Subject:</span>
            <span class="ml-2 text-gray-900 dark:text-white">${subject}</span>
          </div>
          <div class="border-t border-gray-200 dark:border-gray-700 pt-2">
            <pre class="text-sm text-gray-600 dark:text-gray-400 whitespace-pre-wrap">${body}</pre>
          </div>
        </div>
      `;

      // You could show this in a modal or as part of the success message
      console.log("Welcome Email Content:", emailContent);
      // For now, we'll just log it. You can implement modal display as needed.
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
        this.showAlert(
          "Email already exists. Please use a different email.",
          "error",
        );
        return false;
      }

      // Check password match
      if (this.formData.password !== this.formData.confirm_password) {
        this.showAlert("Passwords do not match", "error");
        return false;
      }

      // Check password length
      if (this.formData.password.length < 8) {
        this.showAlert("Password must be at least 8 characters long", "error");
        return false;
      }

      return true;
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
    },

    // Save as draft
    saveAsDraft() {
      const draft = {
        data: this.formData,
        saved_at: new Date().toISOString(),
      };
      localStorage.setItem("admin_draft", JSON.stringify(draft));
      this.showAlert("Form saved as draft", "info");
    },

    // Load draft
    loadDraft() {
      const draft = localStorage.getItem("admin_draft");
      if (draft) {
        try {
          const { data } = JSON.parse(draft);
          this.formData = { ...this.formData, ...data };
          this.showAlert("Draft loaded successfully", "info");
        } catch (error) {
          console.error("Error loading draft:", error);
        }
      }
    },

    // Clear draft
    clearDraft() {
      localStorage.removeItem("admin_draft");
      this.resetForm();
      this.showAlert("Draft cleared", "info");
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
