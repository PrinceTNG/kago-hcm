// notification.js - Updated for Kago HC HTML system
document.addEventListener("DOMContentLoaded", function () {
  console.log("Kago HC Notification system initialized");

  // Fetch notifications on page load
  fetchNotifications();

  // Set up polling to refresh every 30 seconds
  let pollInterval = setInterval(fetchNotifications, 30000);

  // Expose functions globally
  window.fetchNotifications = fetchNotifications;
  window.markNotificationAsRead = markNotificationAsRead;
  window.markAllNotificationsAsRead = markAllNotificationsAsRead;

  // Clean up interval
  document.addEventListener("visibilitychange", function () {
    if (document.hidden) {
      clearInterval(pollInterval);
    } else {
      clearInterval(pollInterval);
      pollInterval = setInterval(fetchNotifications, 30000);
    }
  });
});

async function fetchNotifications() {
  try {
    console.log("Fetching notifications...");

    // Get user info from localStorage
    const userId = localStorage.getItem("user_id") || 1;
    const userType = localStorage.getItem("user_type") || "admin";

    const notifEndpoint = window.NOTIFICATION_ENDPOINT_OVERRIDE || '../Php/front-page/notification.php';
    const response = await fetch(
      `${notifEndpoint}?user_id=${userId}&user_type=${userType}&limit=10`,
      {
        method: "GET",
        headers: {
          Accept: "application/json",
          "Cache-Control": "no-cache",
        },
        cache: "no-cache",
      },
    );

    if (!response.ok) {
      throw new Error(`HTTP error! status: ${response.status}`);
    }

    const data = await response.json();
    console.log("Notifications received:", data.count || 0);

    if (data.success && data.data && data.data.length > 0) {
      updateNotificationDropdown(data.data);
      updateNotificationBadge(data.unread_count);
      updateNotificationIndicator(data.unread_count > 0);
    } else {
      showNoNotificationsMessage();
      updateNotificationBadge(0);
      updateNotificationIndicator(false);
    }
  } catch (error) {
    console.error("Error fetching notifications:", error);
    showErrorMessage(error.message);
  }
}

function updateNotificationDropdown(notifications) {
  const notificationList = document.querySelector(".notification-list");
  const countBadge = document.querySelector(".notification-count-badge");

  if (!notificationList) {
    console.error("Notification list element not found");
    return;
  }

  // Clear existing content
  notificationList.innerHTML = "";

  // Update count badge
  if (countBadge) {
    countBadge.textContent = notifications.length;
  }

  // Create new notification items
  notifications.forEach((notification) => {
    const notificationItem = createNotificationItem(notification);
    notificationList.appendChild(notificationItem);
  });

  // Update dropdown height based on content
  updateDropdownHeight(notifications.length);
}

function createNotificationItem(notification) {
  const item = document.createElement("li");
  const isUnread = !notification.is_read;

  // Get icon based on type
  const icon = getNotificationIcon(notification.type);
  const unreadClass = isUnread
    ? "border-l-4 border-l-blue-500 bg-blue-50 dark:bg-blue-900/10"
    : "";

  // Handle action URL - make it relative if needed
  let actionUrl = notification.action_url || "";
  if (
    actionUrl &&
    !actionUrl.startsWith("http") &&
    !actionUrl.startsWith("/")
  ) {
    // Make sure HTML files are accessible from notification dropdown
    if (actionUrl.includes(".html")) {
      actionUrl = "../" + actionUrl;
    }
  }

  item.innerHTML = `
        <div class="notification-item ${unreadClass} rounded-lg border border-gray-100 p-3 mb-2 dark:border-gray-800 transition-colors duration-200 hover:bg-gray-50 dark:hover:bg-white/5">
            <!-- Header with icon and time -->
            <div class="flex items-start justify-between mb-2">
                <div class="flex items-center gap-2">
                    <span class="text-lg">${icon}</span>
                    <h4 class="text-sm font-semibold text-gray-800 dark:text-white/90">
                        ${notification.title}
                    </h4>
                </div>
                <div class="flex items-center gap-2">
                    <span class="text-xs text-gray-500 dark:text-gray-400">
                        ${notification.time_ago}
                    </span>
                    ${
                      isUnread
                        ? `
                        <button onclick="markNotificationAsRead(${notification.id}); event.stopPropagation();" 
                                class="text-xs text-blue-500 hover:text-blue-600 dark:text-blue-400"
                                title="Mark as read">
                            <i class="bi bi-check-lg"></i>
                        </button>
                    `
                        : ""
                    }
                </div>
            </div>
            
            <!-- Simple message -->
            <p class="text-sm text-gray-600 dark:text-gray-300 mb-3">
                ${notification.message}
            </p>
            
            <!-- Minimal data badges -->
            ${renderMinimalDataBadges(notification.data)}
            
            <!-- Action button -->
            ${
              actionUrl
                ? `
                <div class="mt-3">
                    <a href="${actionUrl}" 
                       onclick="if(${isUnread}) { markNotificationAsRead(${notification.id}); }"
                       class="inline-flex items-center gap-1 text-xs font-medium text-blue-600 hover:text-blue-700 dark:text-blue-400 px-3 py-1.5 rounded-lg border border-gray-200 hover:border-blue-300 dark:border-gray-700 hover:bg-blue-50 dark:hover:bg-blue-900/10">
                        ${notification.action_text || "View"}
                        <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            `
                : ""
            }
            
            <!-- Type badge -->
            <div class="mt-2 flex items-center gap-1">
                <span class="inline-block px-2 py-0.5 text-xs rounded-full bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400">
                    ${formatNotificationType(notification.type)}
                </span>
                ${
                  notification.priority === "critical"
                    ? `
                    <span class="inline-block px-2 py-0.5 text-xs rounded-full bg-red-100 text-red-600 dark:bg-red-900/20 dark:text-red-400">
                        Critical
                    </span>
                `
                    : ""
                }
                ${
                  notification.priority === "high"
                    ? `
                    <span class="inline-block px-2 py-0.5 text-xs rounded-full bg-orange-100 text-orange-600 dark:bg-orange-900/20 dark:text-orange-400">
                        High Priority
                    </span>
                `
                    : ""
                }
            </div>
        </div>
    `;

  // Add click handler to mark as read when notification is clicked
  if (isUnread) {
    const notificationDiv = item.querySelector(".notification-item");
    notificationDiv.addEventListener("click", function (e) {
      // Don't mark as read if clicking on links or buttons
      if (!e.target.closest("a") && !e.target.closest("button")) {
        markNotificationAsRead(notification.id);
      }
    });
  }

  return item;
}

function renderMinimalDataBadges(data) {
  if (!data || typeof data !== "object") return "";

  let html = '<div class="flex flex-wrap gap-1 mb-2">';

  // Show only key data as badges
  if (data.days) {
    html += `<span class="inline-block px-2 py-0.5 text-xs rounded-full bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400">
              ${data.days} ${data.days === 1 ? "day" : "days"}
            </span>`;
  }

  if (data.leave_type) {
    const typeClass = getLeaveTypeClass(data.leave_type);
    html += `<span class="inline-block px-2 py-0.5 text-xs rounded-full ${typeClass}">
              ${formatLeaveType(data.leave_type)}
            </span>`;
  }

  if (data.month) {
    html += `<span class="inline-block px-2 py-0.5 text-xs rounded-full bg-purple-100 text-purple-600 dark:bg-purple-900/20 dark:text-purple-400">
              ${data.month}
            </span>`;
  }

  html += "</div>";
  return html;
}

function getLeaveTypeClass(leaveType) {
  const classes = {
    annual:
      "bg-green-100 text-green-600 dark:bg-green-900/20 dark:text-green-400",
    sick: "bg-yellow-100 text-yellow-600 dark:bg-yellow-900/20 dark:text-yellow-400",
    maternity:
      "bg-pink-100 text-pink-600 dark:bg-pink-900/20 dark:text-pink-400",
    paternity:
      "bg-blue-100 text-blue-600 dark:bg-blue-900/20 dark:text-blue-400",
    default: "bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400",
  };
  return classes[leaveType] || classes.default;
}

function getNotificationIcon(type) {
  const icons = {
    leave_request: "🏖️",
    admin_action: "⚙️",
    system: "📢",
    payroll: "💰",
    document: "📄",
    evaluation: "📊",
    asset: "💻",
    attendance: "📅",
    training: "🎓",
    security: "🔒",
    performance: "📈",
    report: "📋",
    employee: "👤",
    profile: "👤",
    default: "🔔",
  };
  return icons[type] || icons.default;
}

function formatNotificationType(type) {
  return type
    .split("_")
    .map((word) => word.charAt(0).toUpperCase() + word.slice(1))
    .join(" ");
}

function formatLeaveType(type) {
  const types = {
    annual: "Annual",
    sick: "Sick",
    maternity: "Maternity",
    paternity: "Paternity",
    study: "Study",
    unpaid: "Unpaid",
    other: "Other",
  };
  return types[type] || type.charAt(0).toUpperCase() + type.slice(1);
}

async function markNotificationAsRead(notificationId) {
  try {
    const formData = new FormData();
    formData.append("action", "mark_read");
    formData.append("notification_id", notificationId);
    formData.append("user_id", localStorage.getItem("user_id") || 1);

    const response = await fetch("../Php/front-page/notification.php", {
      method: "POST",
      body: formData,
    });

    const data = await response.json();

    if (data.success) {
      // Update UI immediately without full refresh
      const notificationItem = document.querySelector(
        `[onclick*="${notificationId}"]`,
      );
      if (notificationItem) {
        const notificationDiv = notificationItem.closest(".notification-item");
        if (notificationDiv) {
          notificationDiv.classList.remove(
            "border-l-4",
            "border-l-blue-500",
            "bg-blue-50",
            "dark:bg-blue-900/10",
          );
          notificationItem.remove();
        }
      }

      // Update badge count
      const currentCount = parseInt(
        document.querySelector(".notification-badge")?.textContent || "0",
      );
      if (currentCount > 0) {
        updateNotificationBadge(currentCount - 1);
      }
    }
  } catch (error) {
    console.error("Error marking notification as read:", error);
  }
}

async function markAllNotificationsAsRead() {
  try {
    const formData = new FormData();
    formData.append("action", "mark_all_read");
    formData.append("user_id", localStorage.getItem("user_id") || 1);
    formData.append("user_type", localStorage.getItem("user_type") || "admin");

    const response = await fetch("../Php/front-page/notification.php", {
      method: "POST",
      body: formData,
    });

    const data = await response.json();

    if (data.success) {
      // Update all notifications to appear as read
      document.querySelectorAll(".notification-item").forEach((item) => {
        item.classList.remove(
          "border-l-4",
          "border-l-blue-500",
          "bg-blue-50",
          "dark:bg-blue-900/10",
        );
      });

      // Remove all mark as read buttons
      document
        .querySelectorAll('button[onclick*="markNotificationAsRead"]')
        .forEach((btn) => btn.remove());

      // Update badge
      updateNotificationBadge(0);
      updateNotificationIndicator(false);
    }
  } catch (error) {
    console.error("Error marking all notifications as read:", error);
  }
}

function updateNotificationBadge(count) {
  const badge = document.querySelector(".notification-badge");
  if (!badge) {
    console.warn("Notification badge element not found");
    return;
  }

  if (count > 0) {
    badge.textContent = count > 99 ? "99+" : count;
    badge.style.display = "flex";

    // Update count badge in header too
    const countBadge = document.querySelector(".notification-count-badge");
    if (countBadge) {
      countBadge.textContent = count;
    }
  } else {
    badge.style.display = "none";

    // Update count badge in header
    const countBadge = document.querySelector(".notification-count-badge");
    if (countBadge) {
      countBadge.textContent = "0";
    }
  }
}

function updateNotificationIndicator(hasUnread) {
  // Find the ping indicator
  const pingSpan = document.querySelector(
    '[x-data*="dropdownOpen"] .bg-orange-400',
  );
  if (pingSpan) {
    pingSpan.style.display = hasUnread ? "flex" : "none";
  }

  // Update Alpine.js data if available
  const alpineComponent = document.querySelector('[x-data*="notifying"]');
  if (alpineComponent) {
    try {
      const alpineContext = Alpine.$data(alpineComponent);
      if (alpineContext && typeof alpineContext.notifying !== "undefined") {
        alpineContext.notifying = hasUnread;
      }
    } catch (e) {
      // Alpine might not be fully loaded yet
    }
  }
}

function updateDropdownHeight(notificationCount) {
  const dropdown = document.querySelector('[x-show="dropdownOpen"]');
  if (dropdown) {
    // Adjust height based on number of notifications
    const baseHeight = 480; // Base height in pixels
    const itemHeight = 120; // Approximate height per notification
    const maxHeight = 600; // Maximum height

    let calculatedHeight = baseHeight;
    if (notificationCount > 3) {
      calculatedHeight = Math.min(
        baseHeight + (notificationCount - 3) * 30,
        maxHeight,
      );
    }

    dropdown.style.height = `${calculatedHeight}px`;
  }
}

function showNoNotificationsMessage() {
  const notificationList = document.querySelector(".notification-list");
  if (!notificationList) return;

  notificationList.innerHTML = `
        <li class="p-8 text-center">
            <div class="text-gray-400 dark:text-gray-500">
                <div class="mx-auto h-16 w-16 flex items-center justify-center rounded-full bg-gray-100 dark:bg-gray-800 mb-4">
                    <i class="bi bi-bell text-2xl text-gray-300 dark:text-gray-600"></i>
                </div>
                <p class="text-sm font-medium text-gray-600 dark:text-gray-400">No notifications</p>
                <p class="text-xs text-gray-500 dark:text-gray-500 mt-1">You're all caught up!</p>
            </div>
        </li>
    `;

  // Update dropdown height for empty state
  updateDropdownHeight(0);
}

function showErrorMessage(errorMsg) {
  const notificationList = document.querySelector(".notification-list");
  if (!notificationList) return;

  notificationList.innerHTML = `
        <li class="p-8 text-center">
            <div class="text-gray-400 dark:text-gray-500">
                <div class="mx-auto h-16 w-16 flex items-center justify-center rounded-full bg-red-50 dark:bg-red-900/20 mb-4">
                    <i class="bi bi-exclamation-triangle text-2xl text-red-300 dark:text-red-600"></i>
                </div>
                <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Connection Error</p>
                <p class="text-xs text-gray-500 dark:text-gray-500 mt-1 mb-3">Unable to load notifications</p>
                <button onclick="fetchNotifications()" 
                        class="text-xs text-blue-500 hover:text-blue-600 dark:text-blue-400 px-3 py-1.5 rounded-lg border border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-white/5">
                    Try Again
                </button>
            </div>
        </li>
    `;
}

// Add CSS for better notification display
if (!document.querySelector("#notification-styles")) {
  const style = document.createElement("style");
  style.id = "notification-styles";
  style.textContent = `
    .notification-item {
      transition: all 0.2s ease;
    }
    
    .notification-item:hover {
      transform: translateY(-1px);
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
    }
    
    .custom-scrollbar {
      scrollbar-width: thin;
      scrollbar-color: #d1d5db transparent;
    }
    
    .custom-scrollbar::-webkit-scrollbar {
      width: 6px;
    }
    
    .custom-scrollbar::-webkit-scrollbar-track {
      background: transparent;
    }
    
    .custom-scrollbar::-webkit-scrollbar-thumb {
      background-color: #d1d5db;
      border-radius: 20px;
    }
    
    .dark .custom-scrollbar::-webkit-scrollbar-thumb {
      background-color: #4b5563;
    }
    
    .animate-pulse {
      animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
    }
    
    @keyframes pulse {
      0%, 100% {
        opacity: 1;
      }
      50% {
        opacity: .5;
      }
    }
  `;
  document.head.appendChild(style);
}
