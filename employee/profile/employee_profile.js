// employee_profile.js - Enhanced version for Alpine.js integration
class EmployeeProfileAPI {
  constructor() {
    this.baseUrl =
      "https://demohc.kago.digital/employee/Php/Profile/employee_profile.php";
  }

  async getAllEmployees() {
    try {
      const response = await fetch(`${this.baseUrl}?action=get_all_employees`);
      const data = await response.json();
      return data;
    } catch (error) {
      console.error("Error fetching employees:", error);
      throw error;
    }
  }

  async getEmployeeProfile(employeeId) {
    try {
      const response = await fetch(
        `${this.baseUrl}?action=get_employee_profile&id=${employeeId}`,
      );
      const data = await response.json();
      return data;
    } catch (error) {
      console.error("Error fetching employee profile:", error);
      throw error;
    }
  }

  async updateProfile(employeeId, updateData) {
    try {
      const response = await fetch(this.baseUrl, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
          action: "update_profile",
          employee_id: employeeId,
          ...updateData,
        }),
      });
      return await response.json();
    } catch (error) {
      console.error("Error updating profile:", error);
      throw error;
    }
  }

  async changePassword(employeeId, passwordData) {
    try {
      const response = await fetch(this.baseUrl, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
          action: "change_password",
          employee_id: employeeId,
          ...passwordData,
        }),
      });
      return await response.json();
    } catch (error) {
      console.error("Error changing password:", error);
      throw error;
    }
  }

  async updatePOPIAConsent(employeeId, consent) {
    try {
      const response = await fetch(this.baseUrl, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
          action: "update_popia_consent",
          employee_id: employeeId,
          consent: consent,
        }),
      });
      return await response.json();
    } catch (error) {
      console.error("Error updating POPIA consent:", error);
      throw error;
    }
  }

  async updateDataSharing(employeeId, consent) {
    try {
      const response = await fetch(this.baseUrl, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
          action: "update_data_sharing",
          employee_id: employeeId,
          consent: consent,
        }),
      });
      return await response.json();
    } catch (error) {
      console.error("Error updating data sharing:", error);
      throw error;
    }
  }
}

// Initialize the API client
const employeeAPI = new EmployeeProfileAPI();

// Expose to global scope
window.employeeAPI = employeeAPI;

// Modified to work with Alpine.js components
document.addEventListener("alpine:init", () => {
  Alpine.data("employeeProfile", () => ({
    // Basic UI state
    darkMode: false,
    sidebarToggle: false,
    loaded: true,
    selected: "Profile",
    page: "profile",
    notificationCount: 0,

    // Employee Profile specific state
    isProfileInfoModal: false,
    isProfileDetailsModal: false,
    isChangePasswordModal: false,
    isPOPIAConsentModal: false,
    isLoading: false,
    isSaving: false,
    employee: {},
    allEmployees: [],
    searchResults: [],
    searchTerm: "",
    selectedEmployeeId: "",
    editForm: {},

    // Password related state
    passwordStrength: 0,
    passwordForm: {
      current_password: "",
      new_password: "",
      confirm_password: "",
    },

    // POPIA Consent state
    popiaConsentForm: {
      consent: false,
      understood: false,
    },

    toast: {
      show: false,
      message: "",
      type: "success",
    },

    init() {
      // Initialize basic UI
      if (
        localStorage.getItem("darkMode") === "true" ||
        (!("darkMode" in localStorage) &&
          window.matchMedia("(prefers-color-scheme: dark)").matches)
      ) {
        this.darkMode = true;
        document.documentElement.classList.add("dark");
      } else {
        this.darkMode = false;
        document.documentElement.classList.remove("dark");
      }

      setTimeout(() => {
        this.loaded = false;
      }, 500);

      // Initialize employee profile
      this.initializeEmployeeProfile();
    },

    // Employee Profile Methods
    async initializeEmployeeProfile() {
      const urlParams = new URLSearchParams(window.location.search);
      const employeeId =
        urlParams.get("id") || localStorage.getItem("selectedEmployeeId") || "";

      await this.loadAllEmployees();

      if (employeeId) {
        this.selectedEmployeeId = employeeId;
        await this.loadEmployeeProfile(employeeId);
      }
    },

    async loadAllEmployees() {
      try {
        this.isLoading = true;
        const data = await employeeAPI.getAllEmployees();

        if (data.status === "success") {
          this.allEmployees = data.data;

          if (!this.selectedEmployeeId && this.allEmployees.length > 0) {
            this.selectedEmployeeId = this.allEmployees[0].id;
            await this.loadEmployeeProfile(this.selectedEmployeeId);
          }
        } else {
          this.showToast("Failed to load employee list", "error");
        }
      } catch (error) {
        this.showToast("Failed to load employee list", "error");
        // Remove fallback data - only use database
        this.allEmployees = [];
      } finally {
        this.isLoading = false;
      }
    },

    async loadEmployeeProfile(employeeId) {
      this.isLoading = true;
      try {
        const data = await employeeAPI.getEmployeeProfile(employeeId);

        if (data.status === "success") {
          this.employee = data.data;
          this.editForm = { ...data.data };

          localStorage.setItem("selectedEmployeeId", employeeId);
          document.title = `${this.employee.full_name} | Employee Profile - Kago HC`;

          const url = new URL(window.location);
          url.searchParams.set("id", employeeId);
          window.history.pushState({}, "", url);
        } else {
          this.showToast(data.message || "Failed to load profile", "error");
        }
      } catch (error) {
        this.showToast("Network error loading profile", "error");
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
      this.searchResults = this.allEmployees.filter((emp) => {
        return (
          emp.full_name?.toLowerCase().includes(term) ||
          emp.id?.toLowerCase().includes(term) ||
          emp.position?.toLowerCase().includes(term) ||
          emp.department?.toLowerCase().includes(term)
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
      this.clearSearch();
    },

    getInitials(fullName) {
      if (!fullName) return "JD";
      return fullName
        .split(" ")
        .map((name) => name[0])
        .join("")
        .toUpperCase()
        .substring(0, 2);
    },

    formatIDNumber(idNumber) {
      if (!idNumber) return "Not provided";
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

    formatDateTime(dateTimeString) {
      if (!dateTimeString || dateTimeString === "0000-00-00 00:00:00")
        return "Never";
      try {
        const date = new Date(dateTimeString);
        return date.toLocaleDateString("en-ZA", {
          year: "numeric",
          month: "short",
          day: "numeric",
          hour: "2-digit",
          minute: "2-digit",
        });
      } catch (e) {
        return "Invalid date";
      }
    },

    calculateTenure(startDate) {
      if (!startDate) return "0 years";

      const start = new Date(startDate);
      const now = new Date();
      const years = now.getFullYear() - start.getFullYear();
      const months = now.getMonth() - start.getMonth();

      let tenure = "";
      if (years > 0) {
        tenure += `${years} year${years > 1 ? "s" : ""}`;
        if (months > 0) {
          tenure += `, ${months} month${months > 1 ? "s" : ""}`;
        }
      } else if (months > 0) {
        tenure = `${months} month${months > 1 ? "s" : ""}`;
      } else {
        tenure = "Less than 1 month";
      }

      return tenure;
    },

    showToast(message, type = "success") {
      this.toast = { show: true, message, type };
      setTimeout(() => {
        this.toast.show = false;
      }, 3000);
    },

    // Modal Methods
    openEditModal(type) {
      this.editForm = { ...this.employee };
      if (type === "info") {
        this.isProfileInfoModal = true;
      } else {
        this.isProfileDetailsModal = true;
      }
    },

    openChangePasswordModal() {
      this.passwordForm = {
        current_password: "",
        new_password: "",
        confirm_password: "",
      };
      this.passwordStrength = 0;
      this.isChangePasswordModal = true;
    },

    openPOPIAConsentModal() {
      this.popiaConsentForm = {
        consent: this.employee.popia_consent || false,
        understood: this.employee.popia_consent || false,
      };
      this.isPOPIAConsentModal = true;
    },

    // Password Methods
    checkPasswordStrength() {
      let strength = 0;
      const password = this.passwordForm.new_password;

      if (password.length >= 8) strength++;
      if (/[A-Z]/.test(password)) strength++;
      if (/[0-9]/.test(password)) strength++;
      if (/[^A-Za-z0-9]/.test(password)) strength++;

      this.passwordStrength = strength;
    },

    isPasswordValid() {
      const pwd = this.passwordForm.new_password;
      return (
        pwd.length >= 8 &&
        /[A-Z]/.test(pwd) &&
        /[0-9]/.test(pwd) &&
        pwd === this.passwordForm.confirm_password
      );
    },

    async saveProfileInfo() {
      this.isSaving = true;
      try {
        const updateData = {
          phone: this.editForm.phone,
          bio: this.editForm.bio,
          facebook_url: this.editForm.facebook_url || this.editForm.facebook,
          twitter_url: this.editForm.twitter_url || this.editForm.twitter,
          linkedin_url: this.editForm.linkedin_url || this.editForm.linkedin,
          instagram_url: this.editForm.instagram_url || this.editForm.instagram,
        };

        if (updateData.phone && !this.validatePhone(updateData.phone)) {
          this.showToast(
            "Invalid phone format. Use format: +27XXXXXXXXX",
            "error",
          );
          this.isSaving = false;
          return;
        }

        const data = await employeeAPI.updateProfile(
          this.selectedEmployeeId,
          updateData,
        );

        if (data.status === "success") {
          this.showToast("Profile updated successfully", "success");
          this.isProfileInfoModal = false;
          await this.loadEmployeeProfile(this.selectedEmployeeId);
        } else {
          this.showToast(data.message || "Failed to update profile", "error");
        }
      } catch (error) {
        this.showToast("Network error. Please try again.", "error");
      } finally {
        this.isSaving = false;
      }
    },

    async changePassword() {
      if (!this.isPasswordValid()) {
        this.showToast(
          "Please ensure all password requirements are met",
          "error",
        );
        return;
      }

      if (
        this.passwordForm.new_password !== this.passwordForm.confirm_password
      ) {
        this.showToast("New passwords do not match", "error");
        return;
      }

      this.isSaving = true;
      try {
        const data = await employeeAPI.changePassword(this.selectedEmployeeId, {
          current_password: this.passwordForm.current_password,
          new_password: this.passwordForm.new_password,
        });

        if (data.status === "success") {
          this.showToast("Password updated successfully", "success");
          this.isChangePasswordModal = false;
          this.passwordForm = {
            current_password: "",
            new_password: "",
            confirm_password: "",
          };
          this.passwordStrength = 0;
        } else {
          this.showToast(data.message || "Failed to update password", "error");
        }
      } catch (error) {
        this.showToast("Network error. Please try again.", "error");
      } finally {
        this.isSaving = false;
      }
    },

    async savePOPIAConsent() {
      this.isSaving = true;
      try {
        const data = await employeeAPI.updatePOPIAConsent(
          this.selectedEmployeeId,
          this.popiaConsentForm.consent,
        );

        if (data.status === "success") {
          this.showToast("POPIA consent updated successfully", "success");
          this.isPOPIAConsentModal = false;
          await this.loadEmployeeProfile(this.selectedEmployeeId);
        } else {
          this.showToast(data.message || "Failed to update consent", "error");
        }
      } catch (error) {
        this.showToast("Network error. Please try again.", "error");
      } finally {
        this.isSaving = false;
      }
    },

    async toggleDataSharingConsent() {
      const newValue = !this.employee.data_sharing_consent;

      if (
        confirm(
          `Are you sure you want to ${newValue ? "allow" : "revoke"} data sharing?`,
        )
      ) {
        this.isSaving = true;
        try {
          const data = await employeeAPI.updateDataSharing(
            this.selectedEmployeeId,
            newValue,
          );

          if (data.status === "success") {
            this.showToast(data.message, "success");
            await this.loadEmployeeProfile(this.selectedEmployeeId);
          } else {
            this.showToast(
              data.message || "Failed to update data sharing",
              "error",
            );
          }
        } catch (error) {
          this.showToast("Network error. Please try again.", "error");
        } finally {
          this.isSaving = false;
        }
      }
    },

    // Validation Methods
    validatePhone(phone) {
      const phoneRegex = /^\+27[0-9]{9}$/;
      return phoneRegex.test(phone.replace(/\s/g, ""));
    },

    // Basic UI Methods
    toggleDarkMode() {
      this.darkMode = !this.darkMode;
      localStorage.setItem("darkMode", this.darkMode);
      if (this.darkMode) {
        document.documentElement.classList.add("dark");
      } else {
        document.documentElement.classList.remove("dark");
      }
    },

    logoutUser() {
      if (confirm('Are you sure you want to sign out?')) {
        fetch('../../Php/logout.php', { credentials: 'include' }).catch(() => {});
        localStorage.clear();
        sessionStorage.clear();
        window.location.href = '../../index.html';
      }
    },
  }));
});

// Initialize when DOM is loaded
document.addEventListener("DOMContentLoaded", () => {
  // The Alpine.js component will initialize automatically
  console.log("Employee Profile system ready");
});
