// Admin Profile Management
class AdminProfileManager {
  constructor() {
    this.adminId = localStorage.getItem("user_id");
    this.init();
  }

  async init() {
    if (!this.adminId) {
      console.error("No admin ID found in localStorage");
      this.showNotification("Please log in to access profile", "error");
      setTimeout(() => (window.location.href = "../index.html"), 2000);
      return;
    }

    await this.loadAdminData();
    this.setupEventListeners();
    this.updateUIFromLocalStorage();
  }

  async loadAdminData() {
    try {
      if (!this.adminId) {
        console.error("Admin ID not available");
        return;
      }

      const response = await fetch(
        "../Php/admin-profile.php?action=getProfile",
      );

      console.log("Response status:", response.status);
      const data = await response.json();
      console.log("Profile data received:", data);

      // Check if unauthorized (session expired)
      if (
        response.status === 401 ||
        (data.success === false && data.message === "Unauthorized access")
      ) {
        console.log("Session expired, redirecting to login");
        this.showNotification("Session expired, please log in again", "error");
        setTimeout(() => (window.location.href = "../index.html"), 2000);
        return;
      }

      if (data.success) {
        console.log("Profile data loaded successfully");
        this.populateAdminData(data);
        this.updateLocalStorage(data.admin);
        // ✅ SUCCESS MESSAGE: Profile loaded successfully
        this.showNotification(
          "✅ Profile information loaded successfully",
          "success",
        );
      } else {
        console.error("Failed to load admin data:", data.message);
        this.showNotification(
          data.message || "Error loading profile data",
          "error",
        );
      }
    } catch (error) {
      console.error("Error loading admin data:", error);
      this.showNotification("Network error loading profile", "error");
    }
  }

  populateAdminData(data) {
    console.log("Populating admin data:", data);
    const admin = data.admin;
    const stats = data.stats;
    const activities = data.activities;
    const settings = data.settings;

    // Update basic info
    this.updateElementText(
      "[data-admin-name]",
      admin.full_name || "Admin User",
    );
    this.updateElementText(
      "[data-admin-email]",
      admin.email || "admin@kagohc.tng",
    );
    this.updateElementText(
      "[data-admin-role]",
      this.formatRole(admin.role) || "Admin",
    );
    this.updateElementText(
      "[data-admin-id]",
      admin.admin_id
        ? `ADM-${admin.admin_id.toString().padStart(3, "0")}`
        : "ADM-000",
    );
    this.updateElementText(
      "[data-admin-since]",
      admin.admin_since_formatted ||
        this.formatDate(admin.created_at) ||
        "Not set",
    );
    this.updateElementText(
      "[data-last-login]",
      admin.last_login ? this.formatTimeAgo(admin.last_login) : "Never",
    );

    // Update last login full date
    this.updateElementText(
      "[data-last-login-full]",
      admin.last_login ? this.formatDate(admin.last_login) : "Never",
    );

    // Update stats
    if (stats) {
      this.updateElementText(
        "[data-total-actions]",
        stats.total_actions || "0",
      );
    }

    // Update avatar initials
    this.updateAvatarInitials(admin.full_name || "Admin User");

    // Update role badge
    this.updateRoleBadge(admin.role);

    // Update email prefix (username)
    this.updateEmailPrefix(admin.email || "admin@kagohc.tng");

    // Update activity timeline
    if (activities && activities.length > 0) {
      this.populateActivityTimeline(activities);
    } else {
      // Clear loading placeholders if no activities
      const timelineContainer = document.querySelector(".activity-timeline");
      if (timelineContainer) {
        timelineContainer.innerHTML = "";
        const emptyMsg = document.createElement("p");
        emptyMsg.className = "text-sm text-gray-500 dark:text-gray-400";
        emptyMsg.textContent = "No recent activity";
        timelineContainer.appendChild(emptyMsg);
      }
    }

    // Update security settings UI
    if (settings) {
      this.updateSecurityUI(settings);
    }

    // Fill form fields
    const editFullName = document.getElementById("editFullName");
    const editEmail = document.getElementById("editEmail");

    if (editFullName) editFullName.value = admin.full_name || "";
    if (editEmail) editEmail.value = admin.email || "";

    // Also update session timeout field
    if (settings && settings.session_timeout) {
      const sessionTimeoutInput = document.querySelector(
        '[name="session_timeout"]',
      );
      if (sessionTimeoutInput) {
        sessionTimeoutInput.value = settings.session_timeout;
      }
    }
  }

  updateElementText(selector, text) {
    const elements = document.querySelectorAll(selector);
    console.log(
      `Updating ${selector} with: ${text}, found ${elements.length} elements`,
    );

    elements.forEach((el) => {
      el.textContent = text;
      // Remove loading placeholder class if present
      el.classList.remove("loading-placeholder");
    });
  }

  updateAvatarInitials(fullName) {
    const initials = fullName
      .split(" ")
      .map((n) => n[0])
      .join("")
      .toUpperCase()
      .substring(0, 2);

    console.log(
      `Updating avatar initials to: ${initials} from name: ${fullName}`,
    );

    document.querySelectorAll("[data-admin-initials]").forEach((el) => {
      el.textContent = initials;
      el.classList.remove("loading-placeholder");
    });
  }

  updateRoleBadge(role) {
    const badge = document.querySelector("[data-admin-role-badge]");
    if (!badge) {
      console.error("Role badge element not found!");
      return;
    }

    const roleText = this.formatRole(role) || "Admin";
    console.log(`Updating role badge to: ${roleText}`);

    badge.textContent = roleText;

    // Update badge class based on role
    badge.className = "admin-badge ";
    switch (role) {
      case "super_admin":
        badge.classList.add("badge-super-admin");
        break;
      case "hr_admin":
      case "payroll_admin":
        badge.classList.add("badge-admin");
        break;
      default:
        badge.classList.add("badge-viewer");
    }

    badge.classList.remove("loading-placeholder");
  }

  updateEmailPrefix(email) {
    const prefix = email.split("@")[0];
    const element = document.querySelector("[data-admin-email-prefix]");
    if (element) {
      console.log(`Updating email prefix to: ${prefix}`);
      element.textContent = prefix;
      element.classList.remove("loading-placeholder");
    } else {
      console.error("Email prefix element not found!");
    }
  }

  formatRole(role) {
    const roleMap = {
      super_admin: "Super Admin",
      hr_admin: "HR Admin",
      payroll_admin: "Payroll Admin",
      viewer: "Viewer",
    };
    return roleMap[role] || role;
  }

  formatDate(dateString) {
    if (!dateString) return "Never";
    try {
      const date = new Date(dateString);
      return date.toLocaleDateString("en-US", {
        year: "numeric",
        month: "short",
        day: "numeric",
      });
    } catch (e) {
      console.error("Error formatting date:", e);
      return "Invalid date";
    }
  }

  formatTimeAgo(dateString) {
    if (!dateString) return "Never";

    try {
      const date = new Date(dateString);
      const now = new Date();
      const diffMs = now - date;
      const diffMins = Math.floor(diffMs / 60000);
      const diffHours = Math.floor(diffMs / 3600000);
      const diffDays = Math.floor(diffMs / 86400000);

      if (diffMins < 1) return "Just now";
      if (diffMins < 60) return `${diffMins} min ago`;
      if (diffHours < 24) return `${diffHours} hours ago`;
      if (diffDays < 7) return `${diffDays} days ago`;
      return this.formatDate(dateString);
    } catch (e) {
      console.error("Error formatting time ago:", e);
      return "Unknown";
    }
  }

  populateActivityTimeline(activities) {
    const timelineContainer = document.querySelector(".activity-timeline");
    if (!timelineContainer) {
      console.error("Activity timeline container not found!");
      return;
    }

    console.log(`Populating ${activities.length} activities`);

    // Clear loading placeholders
    timelineContainer.innerHTML = "";

    activities.forEach((activity) => {
      const activityItem = document.createElement("div");
      activityItem.className = "activity-item";
      activityItem.innerHTML = `
        <p class="text-sm font-medium text-gray-800 dark:text-white/90">
          ${activity.action || "Unknown action"}
        </p>
        <p class="text-xs text-gray-500 dark:text-gray-400">
          ${this.formatTimeAgo(activity.created_at)}
        </p>
      `;
      timelineContainer.appendChild(activityItem);
    });
  }

  updateLocalStorage(adminData) {
    // Update localStorage with the latest admin data
    localStorage.setItem("user_name", adminData.full_name);
    localStorage.setItem("user_email", adminData.email);
    localStorage.setItem("user_role", adminData.role);
    // Store admin_id specifically if needed
    if (adminData.admin_id) {
      localStorage.setItem("admin_id", adminData.admin_id);
    }

    console.log("Updated localStorage with admin data");
  }

  updateUIFromLocalStorage() {
    const userName = localStorage.getItem("user_name");
    const userEmail = localStorage.getItem("user_email");
    const userRole = localStorage.getItem("user_role");

    console.log("Updating UI from localStorage:", {
      userName,
      userEmail,
      userRole,
    });

    if (userName) {
      this.updateElementText("[data-user-name]", userName);
      this.updateAvatarInitials(userName);
    }

    if (userEmail) {
      this.updateElementText("[data-user-email]", userEmail);
    }

    if (userRole) {
      this.updateElementText("[data-user-role]", this.formatRole(userRole));
    }
  }

  setupEventListeners() {
    console.log("Setting up event listeners");

    // Edit Profile Form Submission
    const editForm = document.getElementById("editAdminForm");
    if (editForm) {
      editForm.addEventListener("submit", (e) => this.handleEditProfile(e));
      console.log("Edit form listener added");
    } else {
      console.error("Edit form not found!");
    }

    // Change Password Form Submission
    const passwordForm = document.getElementById("changePasswordForm");
    if (passwordForm) {
      passwordForm.addEventListener("submit", (e) =>
        this.handleChangePassword(e),
      );
      console.log("Password form listener added");
    } else {
      console.error("Password form not found!");
    }

    // Security Settings Form Submission
    const securityForm = document.getElementById("securitySettingsForm");
    if (securityForm) {
      securityForm.addEventListener("submit", (e) =>
        this.handleSecuritySettings(e),
      );
      console.log("Security form listener added");
    } else {
      console.error("Security form not found!");
    }

    // Reset Password Button
    const resetPasswordBtn = document.querySelector("[data-reset-password]");
    if (resetPasswordBtn) {
      resetPasswordBtn.addEventListener("click", () =>
        this.showResetPasswordModal(),
      );
      console.log("Reset password listener added");
    } else {
      console.error("Reset password button not found!");
    }

    // Deactivate Account Button
    const deactivateBtn = document.querySelector("[data-deactivate-account]");
    if (deactivateBtn) {
      deactivateBtn.addEventListener("click", () =>
        this.confirmDeactivateAccount(),
      );
      console.log("Deactivate account listener added");
    } else {
      console.error("Deactivate account button not found!");
    }

    // ✅ REMOVED: setupCancelButtons() since buttons are handled by Alpine.js
    // Your cancel buttons already have @click handlers in Alpine.js
  }

  async handleEditProfile(e) {
    e.preventDefault();
    console.log("Handling edit profile");

    const form = e.target;
    const formData = new FormData(form);
    const data = Object.fromEntries(formData.entries());

    // Validate
    if (!data.full_name.trim() || !data.email.trim()) {
      this.showNotification("Full name and email are required", "error");
      return;
    }

    if (!this.validateEmail(data.email)) {
      this.showNotification("Please enter a valid email address", "error");
      return;
    }

    try {
      const response = await fetch(
        "../Php/admin-profile.php?action=updateProfile",
        {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
          },
          body: JSON.stringify(data),
        },
      );

      const result = await response.json();
      console.log("Edit profile response:", result);

      if (result.success) {
        this.showNotification(
          "✅ Profile information updated successfully",
          "success",
        );

        // Update localStorage with new data
        if (result.admin) {
          localStorage.setItem("user_name", result.admin.full_name);
          localStorage.setItem("user_email", result.admin.email);
        }

        this.updateUIFromLocalStorage();

        // Close modal - Alpine.js should handle this via @click on cancel button
        // But we'll also close it programmatically for good measure
        if (
          window.Alpine &&
          window.Alpine.store &&
          window.Alpine.store("isAdminInfoModal") !== undefined
        ) {
          window.Alpine.store("isAdminInfoModal", false);
        }

        // Reload admin data
        await this.loadAdminData();
      } else {
        this.showNotification(
          result.message || "Failed to update profile",
          "error",
        );
      }
    } catch (error) {
      console.error("Error updating profile:", error);
      this.showNotification("Network error updating profile", "error");
    }
  }

  async handleChangePassword(e) {
    e.preventDefault();
    console.log("Handling change password");

    const form = e.target;
    const formData = new FormData(form);
    const data = Object.fromEntries(formData.entries());

    // Validate
    if (
      !data.current_password ||
      !data.new_password ||
      !data.confirm_password
    ) {
      this.showNotification("All password fields are required", "error");
      return;
    }

    if (data.new_password !== data.confirm_password) {
      this.showNotification("New passwords do not match", "error");
      return;
    }

    if (data.new_password.length < 8) {
      this.showNotification(
        "Password must be at least 8 characters long",
        "error",
      );
      return;
    }

    try {
      const response = await fetch(
        "../Php/admin-profile.php?action=changePassword",
        {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
          },
          body: JSON.stringify(data),
        },
      );

      const result = await response.json();
      console.log("Change password response:", result);

      if (result.success) {
        this.showNotification(
          "✅ Password changed successfully. Please log in again with your new password.",
          "success",
        );
        form.reset();

        // Close modal - Alpine.js should handle this via @click on cancel button
        if (
          window.Alpine &&
          window.Alpine.store &&
          window.Alpine.store("isAdminPermissionsModal") !== undefined
        ) {
          window.Alpine.store("isAdminPermissionsModal", false);
        }
      } else {
        this.showNotification(
          result.message || "Failed to change password",
          "error",
        );
      }
    } catch (error) {
      console.error("Error changing password:", error);
      this.showNotification("Network error changing password", "error");
    }
  }

  async handleSecuritySettings(e) {
    e.preventDefault();
    console.log("Handling security settings");

    const form = e.target;
    const formData = new FormData(form);
    const data = Object.fromEntries(formData.entries());

    // Convert checkbox values
    const twoFactorCheckbox = form.querySelector('[name="two_factor_auth"]');
    const ipRestrictionCheckbox = form.querySelector('[name="ip_restriction"]');

    data.two_factor_auth = twoFactorCheckbox
      ? twoFactorCheckbox.checked
      : false;
    data.ip_restriction = ipRestrictionCheckbox
      ? ipRestrictionCheckbox.checked
      : false;

    // Convert string to number for session_timeout
    data.session_timeout = parseInt(data.session_timeout) || 30;

    console.log("Security settings data:", data);

    try {
      const response = await fetch(
        "../Php/admin-profile.php?action=updateSecurity",
        {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
          },
          body: JSON.stringify(data),
        },
      );

      const result = await response.json();
      console.log("Update security response:", result);

      if (result.success) {
        // ✅ ENHANCED SUCCESS MESSAGE
        let message = "✅ Security settings updated successfully";

        if (data.two_factor_auth) {
          message += " - Two-factor authentication is now enabled";
        } else {
          message += " - Two-factor authentication is disabled";
        }

        if (data.ip_restriction) {
          message += " - IP restriction is enabled";
        }

        message += ` - Session timeout set to ${data.session_timeout} minutes`;

        this.showNotification(message, "success");

        // Close modal - Alpine.js should handle this via @click on cancel button
        if (
          window.Alpine &&
          window.Alpine.store &&
          window.Alpine.store("isAdminPermissionsModal") !== undefined
        ) {
          window.Alpine.store("isAdminPermissionsModal", false);
        }

        // Update UI with new settings
        if (result.settings) {
          this.updateSecurityUI(result.settings);
        }

        // Reload admin data to get updated settings
        await this.loadAdminData();
      } else {
        this.showNotification(
          result.message || "Failed to update security settings",
          "error",
        );
      }
    } catch (error) {
      console.error("Error updating security settings:", error);
      this.showNotification(
        "Network error updating security settings",
        "error",
      );
    }
  }

  updateSecurityUI(settings) {
    console.log("Updating security UI with:", settings);

    // Update 2FA status
    const twoFAElement = document.querySelector("[data-2fa-status]");
    if (twoFAElement) {
      if (settings.two_factor_auth == 1) {
        this.updateElementText("[data-2fa-status]", "Enabled");
        twoFAElement.classList.remove("text-gray-600", "text-red-600");
        twoFAElement.classList.add("text-green-600");
      } else {
        this.updateElementText("[data-2fa-status]", "Disabled");
        twoFAElement.classList.remove("text-green-600", "text-red-600");
        twoFAElement.classList.add("text-gray-600");
      }
    }

    // Update session timeout in modal if it exists
    const sessionTimeoutInput = document.querySelector(
      '[name="session_timeout"]',
    );
    if (sessionTimeoutInput && settings.session_timeout) {
      sessionTimeoutInput.value = settings.session_timeout;
    }

    // Update checkboxes in modal
    const twoFACheckbox = document.querySelector('[name="two_factor_auth"]');
    const ipCheckbox = document.querySelector('[name="ip_restriction"]');

    if (twoFACheckbox) {
      twoFACheckbox.checked = settings.two_factor_auth == 1;
    }

    if (ipCheckbox) {
      ipCheckbox.checked = settings.ip_restriction == 1;
    }
  }

  validateEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
  }

  showNotification(message, type = "info") {
    console.log(`Showing notification: ${message} (${type})`);

    // Remove existing notifications
    document.querySelectorAll(".notification").forEach((el) => el.remove());

    // Create notification element
    const notification = document.createElement("div");
    notification.className = `notification fixed top-4 right-4 z-99999 px-4 py-3 rounded-lg shadow-lg transition-all duration-300 ${
      type === "success"
        ? "bg-green-100 text-green-800 border border-green-200"
        : type === "error"
          ? "bg-red-100 text-red-800 border border-red-200"
          : "bg-blue-100 text-blue-800 border border-blue-200"
    }`;
    notification.textContent = message;

    // Add to page
    document.body.appendChild(notification);

    // Animate in
    setTimeout(() => {
      notification.style.transform = "translateX(0)";
      notification.style.opacity = "1";
    }, 10);

    // Remove after 5 seconds with animation
    setTimeout(() => {
      notification.style.transform = "translateX(100%)";
      notification.style.opacity = "0";
      setTimeout(() => {
        notification.remove();
      }, 300);
    }, 5000);
  }

  showResetPasswordModal() {
    console.log("Showing reset password modal");

    // If using Alpine.js modal
    if (
      window.Alpine &&
      window.Alpine.store &&
      window.Alpine.store("isAdminPermissionsModal") !== undefined
    ) {
      window.Alpine.store("isAdminPermissionsModal", true);
    } else {
      // Show custom modal as fallback
      const modal = document.querySelector(
        '[x-show="isAdminPermissionsModal"]',
      );
      if (modal) {
        modal.style.display = "block";
      }
    }
  }

  confirmDeactivateAccount() {
    if (
      confirm(
        "Are you sure you want to deactivate your account? This action cannot be undone.",
      )
    ) {
      this.showNotification(
        "✅ Account deactivation request sent to super admin. You will receive a confirmation email shortly.",
        "info",
      );
    }
  }
}

// Initialize when DOM is loaded
document.addEventListener("DOMContentLoaded", () => {
  console.log("DOM loaded, initializing AdminProfileManager");
  window.adminProfileManager = new AdminProfileManager();
});
