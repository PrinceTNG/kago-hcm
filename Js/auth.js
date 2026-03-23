// auth.js - Authentication helper for Kago HC dashboard
class AuthManager {
  constructor() {
    this.authCheckInterval = null;
    this.sessionCheckInterval = 30000; // Check every 30 seconds
    this.warningThreshold = 300; // Show warning 5 minutes before expiry
    this.isChecking = false;
    this.authEndpoint = window.AUTH_ENDPOINT_OVERRIDE || "../Php/auth.php";
    this.loginPage = "https://demohc.kago.digital/index.html";

    // Initialize on DOM ready
    if (document.readyState === "loading") {
      document.addEventListener("DOMContentLoaded", () => this.init());
    } else {
      this.init();
    }
  }

  init() {
    console.log("Kago HC Auth Manager initialized");

    // Check authentication immediately
    this.checkAuth();

    // Set up periodic checks
    this.startSessionMonitor();

    // Set up event listeners for user activity
    this.setupActivityListeners();

    // Set up logout button if exists
    this.setupLogoutHandler();

    // Set up session warning
    this.setupSessionWarning();
  }

  async checkAuth(showAlert = false) {
    if (this.isChecking) return;

    this.isChecking = true;

    try {
      const response = await fetch(`${this.authEndpoint}?action=check`, {
        method: "GET",
        headers: {
          Accept: "application/json",
          "Cache-Control": "no-cache",
        },
        credentials: "include",
      });

      const data = await response.json();

      if (!data.success || !data.authenticated) {
        console.warn("User not authenticated, redirecting to login");
        this.handleUnauthenticated();
        return false;
      }

      // Store user info in localStorage for easy access
      if (data.user) {
        this.storeUserInfo(data.user);
      }

      // Update session timer
      if (data.session_remaining) {
        this.updateSessionTimer(data.session_remaining);
      }

      return true;
    } catch (error) {
      console.error("Auth check failed:", error);

      if (showAlert) {
        this.showError(
          "Connection error. Please check your internet connection.",
        );
      }

      return false;
    } finally {
      this.isChecking = false;
    }
  }

  storeUserInfo(user) {
    // Store in localStorage for easy access
    localStorage.setItem("user_id", user.user_id);
    localStorage.setItem("user_type", user.user_type);
    localStorage.setItem("user_name", user.full_name);
    localStorage.setItem("user_email", user.email);
    localStorage.setItem("user_role", user.role);
    localStorage.setItem("user_department", user.department || "");
    localStorage.setItem("user_position", user.position || "");

    // Update UI elements with user info
    this.updateUserUI(user);
  }

  updateUserUI(user) {
    // Update user name in header
    const userNameElements = document.querySelectorAll(
      '[x-text*="user_name"], [data-user-name]',
    );
    userNameElements.forEach((element) => {
      if (element.hasAttribute("x-text")) {
        // Alpine.js component
        const alpineContext = Alpine.$data(element);
        if (alpineContext) {
          alpineContext.userName = user.full_name;
        }
      } else {
        element.textContent = user.full_name;
      }
    });

    // Update user email
    const userEmailElements = document.querySelectorAll("[data-user-email]");
    userEmailElements.forEach((element) => {
      element.textContent = user.email;
    });

    // Update user role/type
    const userTypeElements = document.querySelectorAll("[data-user-type]");
    userTypeElements.forEach((element) => {
      element.textContent =
        user.user_type === "admin"
          ? "System Administrator"
          : user.user_type === "employee"
            ? "Employee"
            : user.role || "User";
    });

    // Update user avatar
    const avatarElements = document.querySelectorAll("[data-user-avatar]");
    avatarElements.forEach((element) => {
      if (user.full_name) {
        const initials = user.full_name
          .split(" ")
          .map((name) => name[0])
          .join("")
          .toUpperCase()
          .substring(0, 2);
        element.textContent = initials;
      }
    });
  }

  updateSessionTimer(secondsRemaining) {
    const minutes = Math.floor(secondsRemaining / 60);
    const seconds = secondsRemaining % 60;

    // Update session timer element if exists
    const timerElement = document.getElementById("session-timer");
    if (timerElement) {
      timerElement.textContent = `${minutes}:${seconds.toString().padStart(2, "0")}`;
      timerElement.title = `Session expires in ${minutes} minutes`;

      // Add warning class if time is low
      if (secondsRemaining < this.warningThreshold) {
        timerElement.classList.add("text-red-500", "animate-pulse");
        timerElement.classList.remove("text-gray-500");
      } else {
        timerElement.classList.remove("text-red-500", "animate-pulse");
        timerElement.classList.add("text-gray-500");
      }
    }

    // Show warning modal if time is low
    if (secondsRemaining < this.warningThreshold && secondsRemaining > 60) {
      this.showSessionWarning(secondsRemaining);
    }
  }

  async extendSession() {
    try {
      const response = await fetch(`${this.authEndpoint}?action=extend`, {
        method: "GET",
        headers: {
          Accept: "application/json",
        },
        credentials: "include",
      });

      const data = await response.json();

      if (data.success) {
        console.log("Session extended");
        this.hideSessionWarning();
        return true;
      }

      return false;
    } catch (error) {
      console.error("Failed to extend session:", error);
      return false;
    }
  }

  async logout() {
    try {
      const response = await fetch(`${this.authEndpoint}?action=logout`, {
        method: "GET",
        headers: {
          Accept: "application/json",
        },
        credentials: "include",
      });

      const data = await response.json();

      if (data.success) {
        // Clear localStorage
        localStorage.clear();

        // Redirect to login page
        window.location.href = this.loginPage;
      }
    } catch (error) {
      console.error("Logout failed:", error);
      // Still redirect to login page on error
      window.location.href = this.loginPage;
    }
  }

  handleUnauthenticated() {
    // Clear localStorage
    localStorage.clear();

    // Show message
    this.showError("Your session has expired. Please login again.");

    // Redirect to login page after delay
    setTimeout(() => {
      window.location.href = this.loginPage;
    }, 2000);
  }

  startSessionMonitor() {
    // Clear any existing interval
    if (this.authCheckInterval) {
      clearInterval(this.authCheckInterval);
    }

    // Start new interval
    this.authCheckInterval = setInterval(() => {
      this.checkAuth();
    }, this.sessionCheckInterval);
  }

  setupActivityListeners() {
    // Extend session on user activity
    const activities = ["mousemove", "keydown", "click", "scroll"];

    activities.forEach((eventName) => {
      document.addEventListener(
        eventName,
        () => {
          this.extendSessionOnActivity();
        },
        { passive: true },
      );
    });
  }

  extendSessionOnActivity() {
    // Debounce session extension to prevent too many requests
    if (!this.lastActivity || Date.now() - this.lastActivity > 60000) {
      // 1 minute
      this.extendSession();
      this.lastActivity = Date.now();
    }
  }

  setupLogoutHandler() {
    // Find logout buttons and attach handler
    document.addEventListener("click", (e) => {
      const logoutButton = e.target.closest(
        '[data-logout], [onclick*="logout"]',
      );
      if (logoutButton) {
        e.preventDefault();
        this.logout();
      }
    });
  }

  setupSessionWarning() {
    // Create session warning modal
    const warningHtml = `
            <div id="session-warning" class="fixed inset-0 z-[99999] hidden items-center justify-center bg-black/50 p-4">
                <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl dark:bg-gray-800">
                    <div class="mb-4 flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-full bg-orange-100 dark:bg-orange-900/20">
                            <i class="bi bi-clock text-lg text-orange-600 dark:text-orange-400"></i>
                        </div>
                        <div>
                            <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Session About to Expire</h3>
                            <p class="text-sm text-gray-600 dark:text-gray-300">Your session will expire in <span id="warning-timer">5:00</span></p>
                        </div>
                    </div>
                    
                    <p class="mb-6 text-sm text-gray-500 dark:text-gray-400">
                        For security reasons, your session will expire soon. Do you want to stay logged in?
                    </p>
                    
                    <div class="flex justify-end gap-3">
                        <button id="logout-now" class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-300">
                            Logout Now
                        </button>
                        <button id="extend-session" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">
                            Stay Logged In
                        </button>
                    </div>
                </div>
            </div>
        `;

    // Add to body if not already exists
    if (!document.getElementById("session-warning")) {
      document.body.insertAdjacentHTML("beforeend", warningHtml);

      // Add event listeners
      document
        .getElementById("extend-session")
        ?.addEventListener("click", () => {
          this.extendSession();
          this.hideSessionWarning();
        });

      document.getElementById("logout-now")?.addEventListener("click", () => {
        this.logout();
      });
    }
  }

  showSessionWarning(secondsRemaining) {
    const warningElement = document.getElementById("session-warning");
    const timerElement = document.getElementById("warning-timer");

    if (warningElement && timerElement) {
      const minutes = Math.floor(secondsRemaining / 60);
      const seconds = secondsRemaining % 60;

      timerElement.textContent = `${minutes}:${seconds.toString().padStart(2, "0")}`;
      warningElement.classList.remove("hidden");
      warningElement.classList.add("flex");
    }
  }

  hideSessionWarning() {
    const warningElement = document.getElementById("session-warning");
    if (warningElement) {
      warningElement.classList.add("hidden");
      warningElement.classList.remove("flex");
    }
  }

  showError(message) {
    // Create or show error toast
    let toast = document.getElementById("auth-error-toast");

    if (!toast) {
      toast = document.createElement("div");
      toast.id = "auth-error-toast";
      toast.className =
        "fixed top-4 right-4 z-[99999] max-w-sm rounded-lg bg-red-50 p-4 shadow-lg dark:bg-red-900/20";
      toast.innerHTML = `
                <div class="flex items-start gap-3">
                    <div class="flex h-6 w-6 items-center justify-center rounded-full bg-red-100 dark:bg-red-800">
                        <i class="bi bi-exclamation-circle text-sm text-red-600 dark:text-red-400"></i>
                    </div>
                    <div class="flex-1">
                        <p class="text-sm font-medium text-red-800 dark:text-red-300" id="auth-error-message"></p>
                    </div>
                    <button class="text-red-400 hover:text-red-600 dark:hover:text-red-300" onclick="this.parentElement.parentElement.remove()">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>
            `;
      document.body.appendChild(toast);
    }

    document.getElementById("auth-error-message").textContent = message;

    // Auto-remove after 5 seconds
    setTimeout(() => {
      if (toast && toast.parentNode) {
        toast.remove();
      }
    }, 5000);
  }

  // Public methods
  static async validate() {
    const auth = new AuthManager();
    return await auth.checkAuth(true);
  }

  static getUserInfo() {
    return {
      user_id: localStorage.getItem("user_id"),
      user_type: localStorage.getItem("user_type"),
      user_name: localStorage.getItem("user_name"),
      user_email: localStorage.getItem("user_email"),
      user_role: localStorage.getItem("user_role"),
      user_department: localStorage.getItem("user_department"),
      user_position: localStorage.getItem("user_position"),
    };
  }
}

// Initialize auth manager when DOM is ready
document.addEventListener("DOMContentLoaded", () => {
  window.authManager = new AuthManager();
});

// Export for module usage
if (typeof module !== "undefined" && module.exports) {
  module.exports = AuthManager;
}
