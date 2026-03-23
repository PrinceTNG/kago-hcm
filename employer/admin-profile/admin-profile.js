// Enhanced Admin Profile Management with Permissions
class AdminProfileManager {
  constructor() {
    this.adminId = localStorage.getItem("user_id");
    this.userRole = localStorage.getItem("user_role");
    this.permissions = this.loadPermissionsFromStorage();
    this.init();
  }

  async init() {
    this.setupEventListeners(); // always bind form so Edit Profile modal works
    if (!this.adminId) {
      console.error("No admin ID found in localStorage");
      this.showNotification("Please log in to access profile", "error");
      return;
    }

    await this.loadAdminData();
    await this.loadPermissionsFromServer();
    this.updateUIFromLocalStorage();
    this.updatePermissionUI();
  }

  loadPermissionsFromStorage() {
    try {
      return JSON.parse(localStorage.getItem("permissions") || "{}");
    } catch (e) {
      console.error("Error parsing permissions from storage:", e);
      return {};
    }
  }

  async loadAdminData() {
    try {
      const response = await fetch("admin-profile.php?action=getProfile", { credentials: "include" });
      console.log("Response status:", response.status);
      const data = await response.json();

      if (response.status === 401 || (data.success === false && data.message === "Unauthorized access")) {
        console.log("Session expired or unauthorized");
        this.showNotification("Session expired or unauthorized. Please log in again.", "error");
        return;
      }

      if (data.success) {
        console.log("Profile data loaded successfully");
        this.populateAdminData(data);
        this.updateLocalStorage(data.admin);
        
        // Update permissions from server response
        if (data.permissions) {
          this.permissions = data.permissions;
          this.savePermissionsToStorage();
        }
        
        this.showNotification("✅ Profile information loaded successfully", "success");
        
        // Load admin list if super admin
        if (this.userRole === 'super_admin') {
          await this.loadAllAdmins();
        }
      } else {
        console.error("Failed to load admin data:", data.message);
        this.showNotification(data.message || "Error loading profile data", "error");
      }
    } catch (error) {
      console.error("Error loading admin data:", error);
      this.showNotification("Network error loading profile", "error");
    }
  }

  async loadPermissionsFromServer() {
    try {
      const response = await fetch("admin-profile.php?action=getPermissions", { credentials: "include" });
      const data = await response.json();
      
      if (data.success) {
        this.permissions = data.permissions;
        this.userRole = data.role;
        this.savePermissionsToStorage();
        console.log("Permissions loaded from server:", this.permissions);
        this.updatePermissionUI();
      } else {
        console.warn("Could not load permissions:", data.message);
        // Use default permissions based on role
        this.permissions = this.getDefaultPermissionsForRole(this.userRole);
      }
    } catch (error) {
      console.error("Error loading permissions:", error);
      this.permissions = this.getDefaultPermissionsForRole(this.userRole);
    }
  }

  getDefaultPermissionsForRole(role) {
    const defaultPermissions = {
      manage_employees: false,
      manage_admins: false,
      manage_payroll: false,
      manage_assets: false,
      manage_leave: false,
      manage_evaluation: false,
      manage_settings: false
    };

    switch (role) {
      case 'super_admin':
        // Super admin has all permissions
        Object.keys(defaultPermissions).forEach(key => {
          defaultPermissions[key] = true;
        });
        break;
        
      case 'hr_admin':
        defaultPermissions.manage_employees = true;
        defaultPermissions.manage_leave = true;
        defaultPermissions.manage_evaluation = true;
        break;
        
      case 'payroll_admin':
        defaultPermissions.manage_employees = true;
        defaultPermissions.manage_payroll = true;
        break;
        
      case 'viewer':
        defaultPermissions.manage_employees = true;
        break;
    }
    
    return defaultPermissions;
  }

  savePermissionsToStorage() {
    localStorage.setItem("permissions", JSON.stringify(this.permissions));
    localStorage.setItem("user_role", this.userRole);
  }

  async loadAllAdmins() {
    try {
      const response = await fetch("admin-profile.php?action=getAllAdmins", { credentials: "include" });
      const data = await response.json();
      
      if (data.success) {
        console.log("All admins loaded:", data.admins);
        this.populateAdminsTable(data.admins);
      }
    } catch (error) {
      console.error("Error loading all admins:", error);
    }
  }

  populateAdminData(data) {
    const admin = data.admin;
    const stats = data.stats;
    const activities = data.activities;
    const settings = data.settings;

    // Update basic info
    this.updateElementText("[data-admin-name]", admin.full_name || "Admin User");
    this.updateElementText("[data-admin-email]", admin.email || "admin@kagohc.tng");
    this.updateElementText("[data-admin-role]", this.formatRole(admin.role) || "Admin");
    this.updateElementText("[data-admin-id]", admin.admin_id ? `ADM-${admin.admin_id.toString().padStart(3, "0")}` : "ADM-000");
    this.updateElementText("[data-admin-since]", admin.admin_since_formatted || this.formatDate(admin.created_at) || "Not set");
    this.updateElementText("[data-last-login]", admin.last_login ? this.formatTimeAgo(admin.last_login) : "Never");
    this.updateElementText("[data-last-login-full]", admin.last_login ? this.formatDate(admin.last_login) : "Never");

    // Update permissions summary
    this.updatePermissionsSummary(admin.permissions || this.permissions);

    // Update stats
    if (stats) {
      this.updateElementText("[data-total-actions]", stats.total_actions || "0");
    }

    // Update avatar and role
    this.updateAvatarInitials(admin.full_name || "Admin User");
    this.updateRoleBadge(admin.role);
    this.updateEmailPrefix(admin.email || "admin@kagohc.tng");

    // Update activity timeline
    this.updateActivityTimeline(activities);

    // Update security settings UI
    if (settings) {
      this.updateSecurityUI(settings);
    }

    // Fill form fields
    this.fillFormFields(admin, settings);
  }

  updatePermissionsSummary(permissions) {
    const summaryElement = document.querySelector("[data-permissions-summary]");
    if (!summaryElement) return;
    
    const activePermissions = Object.entries(permissions)
      .filter(([_, value]) => value === true)
      .map(([key]) => this.formatPermissionName(key));
    
    if (activePermissions.length > 0) {
      summaryElement.textContent = activePermissions.join(', ');
    } else {
      summaryElement.textContent = "No special permissions";
    }
  }

  formatPermissionName(permissionKey) {
    const names = {
      manage_employees: "Manage Employees",
      manage_admins: "Manage Administrators",
      manage_payroll: "Manage Payroll",
      manage_assets: "Manage Assets",
      manage_leave: "Manage Leave Requests",
      manage_evaluation: "Manage Evaluations",
      manage_settings: "Manage Settings"
    };
    return names[permissionKey] || permissionKey.replace('_', ' ').replace(/\b\w/g, l => l.toUpperCase());
  }

  updateActivityTimeline(activities) {
    const timelineContainer = document.querySelector(".activity-timeline");
    if (!timelineContainer) return;

    if (activities && activities.length > 0) {
      timelineContainer.innerHTML = "";
      activities.forEach(activity => {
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
    } else {
      timelineContainer.innerHTML = "";
      const emptyMsg = document.createElement("p");
      emptyMsg.className = "text-sm text-gray-500 dark:text-gray-400";
      emptyMsg.textContent = "No recent activity";
      timelineContainer.appendChild(emptyMsg);
    }
  }

  updatePermissionUI() {
    // Update UI elements based on permissions
    const permissionElements = document.querySelectorAll('[data-required-permission]');
    permissionElements.forEach(element => {
      const requiredPermission = element.getAttribute('data-required-permission');
      const action = element.getAttribute('data-permission-action') || 'show';
      
      if (action === 'show') {
        element.style.display = this.hasPermission(requiredPermission) ? '' : 'none';
      } else if (action === 'enable') {
        element.disabled = !this.hasPermission(requiredPermission);
        element.classList.toggle('opacity-50 cursor-not-allowed', !this.hasPermission(requiredPermission));
      }
    });

    // Show/hide super admin sections
    if (this.userRole === 'super_admin') {
      document.querySelectorAll('[data-super-admin]').forEach(el => {
        el.style.display = '';
      });
    }
  }

  hasPermission(permission) {
    // Super admin has all permissions
    if (this.userRole === 'super_admin') return true;
    
    // Check specific permission
    return this.permissions[permission] === true;
  }

  populateAdminsTable(admins) {
    const tableBody = document.querySelector("[data-admins-table-body]");
    if (!tableBody) return;
    
    tableBody.innerHTML = "";
    
    admins.forEach(admin => {
      const row = this.createAdminTableRow(admin);
      tableBody.appendChild(row);
    });
  }

  createAdminTableRow(admin) {
    const row = document.createElement("tr");
    const initials = admin.full_name.split(' ').map(n => n[0]).join('').toUpperCase().substring(0,2);
    const permissionsCount = Object.values(admin.permissions || {}).filter(p => p).length;
    
    row.innerHTML = `
      <td class="px-4 py-3">
        <div class="flex items-center">
          <div class="w-8 h-8 rounded-full bg-primary/10 flex items-center justify-center mr-3">
            <span class="text-sm font-medium text-primary">${initials}</span>
          </div>
          <div>
            <p class="font-medium text-gray-800 dark:text-white/90">${admin.full_name}</p>
            <p class="text-sm text-gray-500 dark:text-gray-400">${admin.email}</p>
          </div>
        </div>
      </td>
      <td class="px-4 py-3">
        <span class="px-2 py-1 text-xs rounded-full ${this.getRoleBadgeClass(admin.role)}">
          ${this.formatRole(admin.role)}
        </span>
      </td>
      <td class="px-4 py-3">
        <span class="px-2 py-1 text-xs rounded-full ${admin.status === 'active' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'}">
          ${admin.status}
        </span>
      </td>
      <td class="px-4 py-3 text-sm">
        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs bg-blue-100 text-blue-800">
          ${permissionsCount} permissions
        </span>
      </td>
      <td class="px-4 py-3 text-sm">${admin.created_date}</td>
      <td class="px-4 py-3">
        <div class="flex gap-2">
          <button onclick="adminProfileManager.editAdminPermissions(${admin.admin_id}, '${admin.full_name}', ${JSON.stringify(admin.permissions).replace(/"/g, '&quot;')})" 
                  class="px-3 py-1 text-xs bg-blue-100 text-blue-700 rounded-md hover:bg-blue-200 transition-colors">
            Edit Permissions
          </button>
          <button onclick="adminProfileManager.viewAdminDetails(${admin.admin_id})" 
                  class="px-3 py-1 text-xs bg-gray-100 text-gray-700 rounded-md hover:bg-gray-200 transition-colors">
            View Details
          </button>
        </div>
      </td>
    `;
    return row;
  }

  editAdminPermissions(adminId, adminName, currentPermissions) {
    this.currentEditingAdmin = { id: adminId, name: adminName };
    
    const modal = this.createPermissionsModal(adminName, currentPermissions);
    document.body.insertAdjacentHTML('beforeend', modal);
    
    // Add event listeners to modal buttons
    setTimeout(() => {
      document.querySelector('#savePermissionsBtn').addEventListener('click', () => this.savePermissions());
      document.querySelector('#closePermissionsModal').addEventListener('click', () => 
        document.querySelector('#permissionsModal').remove());
    }, 10);
  }

  createPermissionsModal(adminName, permissions) {
    return `
      <div id="permissionsModal" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50">
        <div class="bg-white dark:bg-gray-800 rounded-lg w-full max-w-md mx-4">
          <div class="p-6">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90 mb-2">
              Edit Permissions for ${adminName}
            </h3>
            <p class="text-sm text-gray-600 dark:text-gray-400 mb-6">
              Select the permissions to grant to this administrator.
            </p>
            
            <div class="space-y-4 max-h-96 overflow-y-auto">
              ${this.generatePermissionCheckboxes(permissions)}
            </div>
            
            <div class="flex justify-end gap-3 mt-8">
              <button id="closePermissionsModal" type="button"
                      class="px-4 py-2 text-sm text-gray-600 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-300">
                Cancel
              </button>
              <button id="savePermissionsBtn" type="button"
                      class="px-4 py-2 text-sm bg-primary text-white rounded-md hover:bg-primary/90 transition-colors">
                Save Permissions
              </button>
            </div>
          </div>
        </div>
      </div>
    `;
  }

  generatePermissionCheckboxes(permissions) {
    let html = '';
    for (const [key, label] of Object.entries(this.getPermissionLabels())) {
      const isChecked = permissions[key] ? 'checked' : '';
      html += `
        <div class="flex items-center p-3 hover:bg-gray-50 dark:hover:bg-gray-700/50 rounded-lg transition-colors">
          <input type="checkbox" id="perm-${key}" ${isChecked} 
                 class="h-4 w-4 text-primary border-gray-300 rounded focus:ring-primary">
          <label for="perm-${key}" class="ml-3 text-sm text-gray-700 dark:text-gray-300 flex-1">
            <span class="font-medium">${label}</span>
            <span class="block text-xs text-gray-500 dark:text-gray-400 mt-1">
              ${this.getPermissionDescription(key)}
            </span>
          </label>
        </div>
      `;
    }
    return html;
  }

  getPermissionLabels() {
    return {
      manage_employees: "Manage Employees",
      manage_admins: "Manage Administrators",
      manage_payroll: "Manage Payroll",
      manage_assets: "Manage Assets",
      manage_leave: "Manage Leave Requests",
      manage_evaluation: "Manage Evaluations",
      manage_settings: "Manage Settings"
    };
  }

  getPermissionDescription(key) {
    const descriptions = {
      manage_employees: "Create, edit, view, and delete employee records",
      manage_admins: "Create and manage administrator accounts",
      manage_payroll: "Process payroll, manage salaries, generate payslips",
      manage_assets: "Track, assign, and manage company assets",
      manage_leave: "Approve/reject leave requests, manage leave balances",
      manage_evaluation: "Create and manage employee performance evaluations",
      manage_settings: "Configure system settings and preferences"
    };
    return descriptions[key] || "";
  }

  async savePermissions() {
    if (!this.currentEditingAdmin) return;
    
    const permissions = {};
    const checkboxes = document.querySelectorAll('#permissionsModal [id^="perm-"]');
    
    checkboxes.forEach(checkbox => {
      const key = checkbox.id.replace('perm-', '');
      permissions[key] = checkbox.checked;
    });
    
    try {
      const response = await fetch("admin-profile.php?action=updatePermissions", {
        method: "POST",
        credentials: "include",
        headers: {
          "Content-Type": "application/json",
        },
        body: JSON.stringify({
          admin_id: this.currentEditingAdmin.id,
          permissions: permissions
        })
      });
      
      const result = await response.json();
      
      if (result.success) {
        this.showNotification("✅ Permissions updated successfully", "success");
        document.querySelector('#permissionsModal').remove();
        await this.loadAllAdmins(); // Refresh the list
      } else {
        this.showNotification(result.message || "Failed to update permissions", "error");
      }
    } catch (error) {
      console.error("Error saving permissions:", error);
      this.showNotification("Network error updating permissions", "error");
    }
  }

  viewAdminDetails(adminId) {
    // Implement detailed view modal
    this.showNotification("View admin details feature coming soon", "info");
  }

  setupEventListeners() {
    // Edit Profile Form is handled by window.saveEditProfileForm (form onsubmit)
    // Change Password Form is handled by window.saveChangePassword (form onsubmit)
    // -- both are wired via the onsubmit attribute in HTML, no duplicate listeners needed

    // Security Settings Form
    const securityForm = document.getElementById("securitySettingsForm");
    if (securityForm) {
      securityForm.addEventListener("submit", (e) => this.handleSecuritySettings(e));
    }

    // Refresh Permissions Button
    const refreshBtn = document.querySelector("[data-refresh-permissions]");
    if (refreshBtn) {
      refreshBtn.addEventListener("click", () => this.loadPermissionsFromServer());
    }

    // Manage Admins Button (Super Admin only)
    const manageAdminsBtn = document.querySelector("[data-manage-admins]");
    if (manageAdminsBtn && this.userRole === 'super_admin') {
      manageAdminsBtn.addEventListener("click", () => this.toggleAdminManagement());
    }

    // Existing buttons
    const resetPasswordBtn = document.querySelector("[data-reset-password]");
    if (resetPasswordBtn) {
      resetPasswordBtn.addEventListener("click", () => this.showResetPasswordModal());
    }

    const deactivateBtn = document.querySelector("[data-deactivate-account]");
    if (deactivateBtn) {
      deactivateBtn.addEventListener("click", () => this.confirmDeactivateAccount());
    }
  }

  toggleAdminManagement() {
    const adminManagementSection = document.querySelector("[data-admin-management]");
    if (adminManagementSection) {
      const isHidden = adminManagementSection.style.display === 'none';
      adminManagementSection.style.display = isHidden ? 'block' : 'none';
      
      if (isHidden) {
        this.loadAllAdmins();
      }
    }
  }

  // Utility methods
  updateElementText(selector, text) {
    document.querySelectorAll(selector).forEach(el => {
      el.textContent = text;
      el.classList.remove("loading-placeholder");
    });
  }

  updateAvatarInitials(fullName) {
    const initials = fullName.split(' ').map(n => n[0]).join('').toUpperCase().substring(0, 2);
    document.querySelectorAll("[data-admin-initials]").forEach(el => {
      el.textContent = initials;
      el.classList.remove("loading-placeholder");
    });
  }

  updateRoleBadge(role) {
    const badge = document.querySelector("[data-admin-role-badge]");
    if (!badge) return;

    badge.textContent = this.formatRole(role);
    badge.className = `admin-badge ${this.getRoleBadgeClass(role)}`;
    badge.classList.remove("loading-placeholder");
  }

  getRoleBadgeClass(role) {
    switch(role) {
      case 'super_admin': return 'badge-super-admin';
      case 'hr_admin': return 'badge-hr-admin';
      case 'payroll_admin': return 'badge-payroll-admin';
      default: return 'badge-viewer';
    }
  }

  updateEmailPrefix(email) {
    const prefix = email.split("@")[0];
    const element = document.querySelector("[data-admin-email-prefix]");
    if (element) {
      element.textContent = prefix;
      element.classList.remove("loading-placeholder");
    }
  }

  fillFormFields(admin, settings) {
    const editFullName = document.getElementById("editFullName");
    const editEmail = document.getElementById("editEmail");

    if (editFullName) editFullName.value = admin.full_name || "";
    if (editEmail) editEmail.value = admin.email || "";

    if (settings && settings.session_timeout) {
      const sessionTimeoutInput = document.querySelector('[name="session_timeout"]');
      if (sessionTimeoutInput) {
        sessionTimeoutInput.value = settings.session_timeout;
      }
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

  updateLocalStorage(adminData) {
    localStorage.setItem("user_name", adminData.full_name);
    localStorage.setItem("user_email", adminData.email);
    localStorage.setItem("user_role", adminData.role);
    if (adminData.admin_id) {
      localStorage.setItem("admin_id", adminData.admin_id);
    }
  }

  updateUIFromLocalStorage() {
    const userName = localStorage.getItem("user_name");
    const userEmail = localStorage.getItem("user_email");
    const userRole = localStorage.getItem("user_role");

    if (userName) {
      this.updateElementText("[data-user-name]", userName);
      this.updateAvatarInitials(userName);
    }
    if (userEmail) this.updateElementText("[data-user-email]", userEmail);
    if (userRole) this.updateElementText("[data-user-role]", this.formatRole(userRole));
  }

  // Form handlers (keep existing functionality)
  async handleEditProfile(e) {
    e.preventDefault();
    const form = e.target;
    const formData = new FormData(form);
    const data = Object.fromEntries(formData.entries());

    if (!data.full_name.trim() || !data.email.trim()) {
      this.showNotification("Full name and email are required", "error");
      return;
    }

    if (!this.validateEmail(data.email)) {
      this.showNotification("Please enter a valid email address", "error");
      return;
    }

    try {
      const response = await fetch("admin-profile.php?action=updateProfile", {
        method: "POST",
        credentials: "include",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(data),
      });

      const result = await response.json();
      if (result.success) {
        this.showNotification("✅ Profile information updated successfully", "success");
        if (result.admin) {
          localStorage.setItem("user_name", result.admin.full_name);
          localStorage.setItem("user_email", result.admin.email);
        }
        this.updateUIFromLocalStorage();
        await this.loadAdminData();
        const editSection = document.getElementById("editProfileSection");
        if (editSection) editSection.classList.add("hidden");
      } else {
        this.showNotification(result.message || "Failed to update profile", "error");
      }
    } catch (error) {
      console.error("Error updating profile:", error);
      this.showNotification("Network error updating profile", "error");
    }
  }

  async handleChangePassword(e) {
    e.preventDefault();
    const form = e.target;
    const formData = new FormData(form);
    const data = Object.fromEntries(formData.entries());

    if (!data.current_password || !data.new_password || !data.confirm_password) {
      this.showNotification("All password fields are required", "error");
      return;
    }

    if (data.new_password !== data.confirm_password) {
      this.showNotification("New passwords do not match", "error");
      return;
    }

    if (data.new_password.length < 8) {
      this.showNotification("Password must be at least 8 characters long", "error");
      return;
    }

    try {
      const response = await fetch("admin-profile.php?action=changePassword", {
        method: "POST",
        credentials: "include",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(data),
      });

      const result = await response.json();
      if (result.success) {
        this.showNotification("✅ Password changed successfully. Please log in again.", "success");
        form.reset();
      } else {
        this.showNotification(result.message || "Failed to change password", "error");
      }
    } catch (error) {
      console.error("Error changing password:", error);
      this.showNotification("Network error changing password", "error");
    }
  }

  async handleSecuritySettings(e) {
    e.preventDefault();
    const form = e.target;
    const formData = new FormData(form);
    const data = Object.fromEntries(formData.entries());

    const twoFactorCheckbox = form.querySelector('[name="two_factor_auth"]');
    const ipRestrictionCheckbox = form.querySelector('[name="ip_restriction"]');

    data.two_factor_auth = twoFactorCheckbox ? twoFactorCheckbox.checked : false;
    data.ip_restriction = ipRestrictionCheckbox ? ipRestrictionCheckbox.checked : false;
    data.session_timeout = parseInt(data.session_timeout) || 30;

    try {
      const response = await fetch("admin-profile.php?action=updateSecurity", {
        method: "POST",
        credentials: "include",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(data),
      });

      const result = await response.json();
      if (result.success) {
        let message = "✅ Security settings updated successfully";
        if (data.two_factor_auth) message += " - Two-factor authentication enabled";
        if (data.ip_restriction) message += " - IP restriction enabled";
        message += ` - Session timeout: ${data.session_timeout} minutes`;

        this.showNotification(message, "success");
        if (result.settings) {
          this.updateSecurityUI(result.settings);
        }
        await this.loadAdminData();
      } else {
        this.showNotification(result.message || "Failed to update security settings", "error");
      }
    } catch (error) {
      console.error("Error updating security settings:", error);
      this.showNotification("Network error updating security settings", "error");
    }
  }

  updateSecurityUI(settings) {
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

    const sessionTimeoutInput = document.querySelector('[name="session_timeout"]');
    if (sessionTimeoutInput && settings.session_timeout) {
      sessionTimeoutInput.value = settings.session_timeout;
    }

    const twoFACheckbox = document.querySelector('[name="two_factor_auth"]');
    const ipCheckbox = document.querySelector('[name="ip_restriction"]');

    if (twoFACheckbox) twoFACheckbox.checked = settings.two_factor_auth == 1;
    if (ipCheckbox) ipCheckbox.checked = settings.ip_restriction == 1;
  }

  validateEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
  }

  showNotification(message, type = "info") {
    document.querySelectorAll(".notification").forEach(el => el.remove());

    const notification = document.createElement("div");
    notification.className = `notification fixed top-4 right-4 z-99999 px-4 py-3 rounded-lg shadow-lg transition-all duration-300 ${
      type === "success" ? "bg-green-100 text-green-800 border border-green-200" :
      type === "error" ? "bg-red-100 text-red-800 border border-red-200" :
      type === "warning" ? "bg-yellow-100 text-yellow-800 border border-yellow-200" :
      "bg-blue-100 text-blue-800 border border-blue-200"
    }`;
    notification.textContent = message;

    document.body.appendChild(notification);

    setTimeout(() => {
      notification.style.transform = "translateX(0)";
      notification.style.opacity = "1";
    }, 10);

    setTimeout(() => {
      notification.style.transform = "translateX(100%)";
      notification.style.opacity = "0";
      setTimeout(() => notification.remove(), 300);
    }, 5000);
  }

  showResetPasswordModal() {
    if (window.Alpine && window.Alpine.store && window.Alpine.store("isAdminPermissionsModal") !== undefined) {
      window.Alpine.store("isAdminPermissionsModal", true);
    } else {
      const modal = document.querySelector('[x-show="isAdminPermissionsModal"]');
      if (modal) modal.style.display = "block";
    }
  }

  confirmDeactivateAccount() {
    if (confirm("Are you sure you want to deactivate your account? This action cannot be undone.")) {
      this.showNotification("✅ Account deactivation request sent to super admin.", "info");
    }
  }
}

// Global handler so Save Changes always works (called from form onsubmit)
window.saveEditProfileForm = async function(ev) {
  ev.preventDefault();
  const form = ev.target;
  const fullName = (form.querySelector('[name="full_name"]') || form.querySelector("#editFullName")).value.trim();
  const email = (form.querySelector('[name="email"]') || form.querySelector("#editEmail")).value.trim();
  if (!fullName || !email) {
    if (window.adminProfileManager) window.adminProfileManager.showNotification("Full name and email are required", "error");
    return;
  }
  const emailRe = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
  if (!emailRe.test(email)) {
    if (window.adminProfileManager) window.adminProfileManager.showNotification("Please enter a valid email address", "error");
    return;
  }
  try {
    console.log("Saving profile:", { full_name: fullName, email: email });
    const response = await fetch("admin-profile.php?action=updateProfile", {
      method: "POST",
      credentials: "include",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ full_name: fullName, email: email }),
    });
    const text = await response.text();
    console.log("Server response:", response.status, text);
    let result;
    try { result = JSON.parse(text); } catch (parseErr) {
      console.error("Response is not JSON:", text);
      alert("Server error. Check console for details.");
      return;
    }
    if (result.success) {
      console.log("Profile saved successfully:", result);
      // Show success notification
      var notif = document.createElement("div");
      notif.className = "notification fixed top-4 right-4 z-[99999] px-4 py-3 rounded-lg shadow-lg bg-green-100 text-green-800 border border-green-200";
      notif.textContent = "Profile updated successfully!";
      document.body.appendChild(notif);
      setTimeout(function() { notif.remove(); }, 4000);
      // Update storage
      if (result.admin) {
        localStorage.setItem("user_name", result.admin.full_name);
        localStorage.setItem("user_email", result.admin.email);
        try { sessionStorage.setItem("user_name", result.admin.full_name); sessionStorage.setItem("user_email", result.admin.email); } catch (e) {}
      }
      // Refresh page UI
      if (window.adminProfileManager) {
        window.adminProfileManager.updateUIFromLocalStorage();
        window.adminProfileManager.loadAdminData();
      }
      // Close inline section
      var section = document.getElementById("editProfileSection");
      if (section) section.classList.add("hidden");
    } else {
      console.warn("Save failed:", result);
      alert(result.message || "Failed to update profile");
    }
  } catch (err) {
    console.error("Update profile error", err);
    alert("Network error saving profile. Check console.");
  }
};

// Global handler for Change Password form
window.saveChangePassword = async function(ev) {
  ev.preventDefault();
  var form = ev.target;
  var currentPw = form.querySelector('[name="current_password"]').value;
  var newPw = form.querySelector('[name="new_password"]').value;
  var confirmPw = form.querySelector('[name="confirm_password"]').value;

  if (!currentPw || !newPw || !confirmPw) {
    alert("All password fields are required.");
    return;
  }
  if (newPw !== confirmPw) {
    alert("New passwords do not match.");
    return;
  }
  if (newPw.length < 8) {
    alert("Password must be at least 8 characters.");
    return;
  }

  var btn = document.getElementById("changePasswordBtn");
  if (btn) { btn.disabled = true; btn.textContent = "Updating..."; }

  try {
    console.log("Changing password...");
    var response = await fetch("admin-profile.php?action=changePassword", {
      method: "POST",
      credentials: "include",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ current_password: currentPw, new_password: newPw, confirm_password: confirmPw }),
    });
    var text = await response.text();
    console.log("Change password response:", response.status, text);
    var result;
    try { result = JSON.parse(text); } catch (e) {
      console.error("Not JSON:", text);
      alert("Server error. Check console.");
      return;
    }
    if (result.success) {
      // Show success
      var notif = document.createElement("div");
      notif.className = "notification fixed top-4 right-4 z-[99999] px-4 py-3 rounded-lg shadow-lg bg-green-100 text-green-800 border border-green-200";
      notif.textContent = "Password changed successfully!";
      document.body.appendChild(notif);
      setTimeout(function() { notif.remove(); }, 4000);
      // Clear form
      form.reset();
    } else {
      alert(result.message || "Failed to change password.");
    }
  } catch (err) {
    console.error("Change password error:", err);
    alert("Network error. Try again.");
  } finally {
    if (btn) { btn.disabled = false; btn.innerHTML = '<i class="bi-shield-lock"></i> Update Password'; }
  }
};

// Generate Super Admin Key
window.generateSuperAdminKey = async function() {
  if (!confirm("Generate a new super admin key? This key will be used to create new admin accounts.")) {
    return;
  }
  
  try {
    const response = await fetch("../../Php/admin/add-admin.php", {
      method: "POST",
      credentials: "include",
      headers: { "Content-Type": "application/x-www-form-urlencoded" },
      body: "action=generate_key&expires_in=365"
    });
    
    const result = await response.json();
    
    if (result.success) {
      // Show modal with the key
      const expiresText = result.data.expires_at ? `<p class="mt-2 text-xs text-gray-500 dark:text-gray-400">Expires: ${result.data.expires_at}</p>` : '';
      const modalHtml = `
        <div class="fixed inset-0 z-[999999] flex items-center justify-center p-4 bg-black/50">
          <div class="bg-white dark:bg-gray-800 rounded-xl shadow-2xl max-w-md w-full">
            <div class="p-6">
              <div class="text-center mb-4">
                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-blue-100 dark:bg-blue-900/30">
                  <i class="bi-key-fill text-2xl text-blue-600 dark:text-blue-400"></i>
                </div>
                <h3 class="mt-4 text-lg font-semibold text-gray-900 dark:text-white">Super Admin Key Generated</h3>
                <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">
                  Copy this key and keep it secure. You'll need it to create new admin accounts.
                </p>
              </div>
              
              <div class="mb-4 rounded-lg bg-gray-50 dark:bg-gray-900 p-4">
                <div class="flex items-center justify-between mb-2">
                  <span class="text-xs font-medium text-gray-500 dark:text-gray-400">Super Admin Key:</span>
                  <button onclick="navigator.clipboard.writeText('${result.data.key}'); this.innerHTML='<i class=\\'bi-check2\\'></i> Copied!'" class="text-xs text-blue-600 hover:text-blue-700 dark:text-blue-400">
                    <i class="bi-clipboard"></i> Copy
                  </button>
                </div>
                <div class="font-mono text-sm text-gray-900 dark:text-white break-all bg-white dark:bg-gray-800 p-2 rounded border border-gray-200 dark:border-gray-700">
                  ${result.data.key}
                </div>
                ${expiresText}
              </div>
              
              <div class="flex justify-center">
                <button 
                  onclick="this.closest('.fixed').remove()"
                  class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700"
                >
                  Done
                </button>
              </div>
            </div>
          </div>
        </div>
      `;
      
      const modalContainer = document.createElement('div');
      modalContainer.innerHTML = modalHtml;
      document.body.appendChild(modalContainer.firstElementChild);
      
      // Also show success notification
      if (window.adminProfileManager) {
        window.adminProfileManager.showNotification("Super admin key generated successfully!", "success");
      }
    } else {
      alert(result.message || "Failed to generate key");
    }
  } catch (err) {
    console.error("Generate key error:", err);
    alert("Network error generating key. Check console.");
  }
};

// Toggle inline Edit Profile + Change Password section
window.toggleEditProfileSection = function() {
  var section = document.getElementById("editProfileSection");
  if (!section) return;

  var isHidden = section.classList.contains("hidden");
  if (isHidden) {
    // Show section and pre-fill inputs
    section.classList.remove("hidden");
    var nameInput = document.getElementById("editFullName");
    var emailInput = document.getElementById("editEmail");
    if (nameInput) nameInput.value = localStorage.getItem("user_name") || sessionStorage.getItem("user_name") || "";
    if (emailInput) emailInput.value = localStorage.getItem("user_email") || sessionStorage.getItem("user_email") || "";
    // Scroll into view
    section.scrollIntoView({ behavior: "smooth", block: "start" });
  } else {
    section.classList.add("hidden");
  }
};

// Wire up close / cancel buttons for inline section
function setupInlineEditSection() {
  var closeBtn = document.getElementById("editProfileSectionClose");
  var cancelBtn = document.getElementById("editProfileCancelBtn");
  function hideSection() {
    var section = document.getElementById("editProfileSection");
    if (section) section.classList.add("hidden");
  }
  if (closeBtn) closeBtn.addEventListener("click", hideSection);
  if (cancelBtn) cancelBtn.addEventListener("click", hideSection);
}

// Initialize
document.addEventListener("DOMContentLoaded", () => {
  window.adminProfileManager = new AdminProfileManager();
  setupInlineEditSection();
});