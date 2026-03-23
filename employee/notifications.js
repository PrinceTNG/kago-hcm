// Notification System for Employee Pages - Standalone & Employee-Specific
class EmployeeNotificationManager {
  constructor() {
    this.notifications = [];
    this.unreadCount = 0;
    this.basePath = this.getBasePath();
    this.employeeId = this.getEmployeeId();
    this.init();
  }

  // Detect the correct base path for API calls
  getBasePath() {
    const path = window.location.pathname;
    const depth = (path.match(/\//g) || []).length - 2; // Count directory depth from build12
    return '../'.repeat(Math.max(0, depth)) + 'Php/';
  }

  // Get employee ID from session/localStorage
  getEmployeeId() {
    return localStorage.getItem('employee_id') || 
           localStorage.getItem('user_id') || 
           sessionStorage.getItem('employee_id') ||
           null;
  }

  init() {
    console.log('Employee Notification Manager initialized');
    console.log('Base path:', this.basePath);
    console.log('Employee ID:', this.employeeId);
    this.loadNotifications();
    this.updateUI();
    
    // Refresh notifications every 30 seconds
    setInterval(() => {
      this.loadNotifications();
    }, 30000);
  }

  // Load notifications (from API or mock data)
  async loadNotifications() {
    try {
      // Try to fetch from API first - ONLY employee notifications
      const response = await fetch(this.basePath + 'notifications.php?action=get_notifications', {
        method: 'GET',
        credentials: 'include'
      });
      
      if (response.ok) {
        const data = await response.json();
        if (data.success && data.notifications) {
          // Filter to ensure only employee notifications (double-check)
          this.notifications = data.notifications.filter(n => 
            !n.type.includes('admin') && 
            !n.type.includes('key_generated') &&
            !n.type.includes('admin_created')
          );
          this.unreadCount = this.notifications.filter(n => !n.read).length;
          console.log(`✅ Loaded ${this.notifications.length} employee notifications, ${this.unreadCount} unread`);
        } else {
          // Use employee-specific mock data if API fails
          this.loadEmployeeMockNotifications();
        }
      } else {
        // Use employee-specific mock data if API fails
        this.loadEmployeeMockNotifications();
      }
    } catch (error) {
      console.log('Using employee mock notifications (API not available):', error.message);
      this.loadEmployeeMockNotifications();
    }
    
    this.updateUI();
  }

  // Load employee-specific mock notifications (NO admin notifications)
  loadEmployeeMockNotifications() {
    const now = new Date();
    const today = new Date(now);
    const yesterday = new Date(now.setDate(now.getDate() - 1));
    const lastWeek = new Date(now.setDate(now.getDate() - 7));

    this.notifications = [
      {
        id: 1,
        type: 'leave_approved',
        title: 'Leave Request Approved ✅',
        message: 'Your annual leave request from Feb 15-17 has been approved. Enjoy your time off!',
        icon: 'bi-calendar-check-fill',
        iconColor: 'text-green-600',
        iconBg: 'bg-green-100 dark:bg-green-900/30',
        time: this.formatTime(new Date(today.setMinutes(today.getMinutes() - 15))),
        read: false,
        link: '../leave/leave.html'
      },
      {
        id: 2,
        type: 'payslip_ready',
        title: 'Payslip Available 💰',
        message: 'Your payslip for February 2026 is now available for download',
        icon: 'bi-file-earmark-text-fill',
        iconColor: 'text-blue-600',
        iconBg: 'bg-blue-100 dark:bg-blue-900/30',
        time: this.formatTime(new Date(today.setHours(today.getHours() - 2))),
        read: false,
        link: '../payroll/payroll.html'
      },
      {
        id: 3,
        type: 'banking_changed',
        title: 'Banking Details Updated 🏦',
        message: 'Your banking information has been updated successfully',
        icon: 'bi-bank',
        iconColor: 'text-purple-600',
        iconBg: 'bg-purple-100 dark:bg-purple-900/30',
        time: this.formatTime(yesterday),
        read: true,
        link: '../profile/profile.html'
      },
      {
        id: 4,
        type: 'clock_out',
        title: 'Clocked Out Successfully 🏠',
        message: 'You clocked out at 17:00. Total work hours: 8.5 hours. See you tomorrow!',
        icon: 'bi-clock-history',
        iconColor: 'text-teal-600',
        iconBg: 'bg-teal-100 dark:bg-teal-900/30',
        time: this.formatTime(yesterday),
        read: true,
        link: '../attandance/attandance.html'
      },
      {
        id: 5,
        type: 'asset_assigned',
        title: 'New Asset Assigned 📱',
        message: 'A new laptop (Dell XPS 15) has been assigned to you',
        icon: 'bi-laptop-fill',
        iconColor: 'text-orange-600',
        iconBg: 'bg-orange-100 dark:bg-orange-900/30',
        time: this.formatTime(lastWeek),
        read: true,
        link: '../MyAssets/my-assets.html'
      }
    ];

    this.unreadCount = this.notifications.filter(n => !n.read).length;
  }

  // Format time relative to now
  formatTime(date) {
    const now = new Date();
    const diff = now - date;
    const minutes = Math.floor(diff / 60000);
    const hours = Math.floor(diff / 3600000);
    const days = Math.floor(diff / 86400000);

    if (minutes < 1) return 'Just now';
    if (minutes < 60) return `${minutes}m ago`;
    if (hours < 24) return `${hours}h ago`;
    if (days < 7) return `${days}d ago`;
    return date.toLocaleDateString();
  }

  // Update UI with notifications
  updateUI() {
    // Update notification count badge
    const badge = document.querySelector('.notification-badge');
    const countBadge = document.querySelector('.notification-count-badge');
    const notifyIndicator = document.querySelector('.notification-list')?.closest('[x-data]');

    if (badge) {
      if (this.unreadCount > 0) {
        badge.style.display = 'flex';
        badge.textContent = this.unreadCount > 9 ? '9+' : this.unreadCount;
      } else {
        badge.style.display = 'none';
      }
    }

    if (countBadge) {
      countBadge.textContent = this.unreadCount;
    }

    // Update notification list
    const notificationList = document.querySelector('.notification-list');
    if (notificationList) {
      if (this.notifications.length === 0) {
        notificationList.innerHTML = `
          <li class="p-8 text-center">
            <div class="text-gray-400 dark:text-gray-500">
              <i class="bi bi-bell-slash text-4xl mb-2"></i>
              <p class="text-sm">No notifications yet</p>
            </div>
          </li>
        `;
      } else {
        notificationList.innerHTML = this.notifications.map(notification => `
          <li>
            <a
              href="${notification.link || '#'}"
              onclick="${notification.link ? '' : 'return false;'}"
              class="group flex items-start gap-3 rounded-lg p-3 transition-colors ${
                notification.read 
                  ? 'hover:bg-gray-50 dark:hover:bg-gray-700/50' 
                  : 'bg-blue-50 hover:bg-blue-100 dark:bg-blue-900/20 dark:hover:bg-blue-900/30'
              }"
              data-notification-id="${notification.id}"
            >
              <!-- Icon -->
              <div class="flex-shrink-0">
                <div class="flex h-10 w-10 items-center justify-center rounded-full ${notification.iconBg}">
                  <i class="bi ${notification.icon} ${notification.iconColor}"></i>
                </div>
              </div>

              <!-- Content -->
              <div class="flex-1 min-w-0">
                <div class="flex items-start justify-between gap-2">
                  <p class="text-sm font-semibold text-gray-800 dark:text-white/90 ${!notification.read ? 'font-bold' : ''}">
                    ${notification.title}
                  </p>
                  ${!notification.read ? '<span class="flex-shrink-0 h-2 w-2 rounded-full bg-blue-600"></span>' : ''}
                </div>
                <p class="mt-1 text-xs text-gray-600 dark:text-gray-400 line-clamp-2">
                  ${notification.message}
                </p>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-500">
                  ${notification.time}
                </p>
              </div>
            </a>
          </li>
        `).join('');

        // Add click handlers to mark as read
        notificationList.querySelectorAll('[data-notification-id]').forEach(item => {
          item.addEventListener('click', (e) => {
            const id = parseInt(item.getAttribute('data-notification-id'));
            this.markAsRead(id);
          });
        });
      }
    }
  }

  // Mark notification as read
  markAsRead(id) {
    const notification = this.notifications.find(n => n.id === id);
    if (notification && !notification.read) {
      notification.read = true;
      this.unreadCount = Math.max(0, this.unreadCount - 1);
      this.updateUI();

      // Send to server
      fetch(this.basePath + 'notifications.php', {
        method: 'POST',
        credentials: 'include',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'mark_read', notification_id: id })
      }).catch((error) => {
        console.error('Failed to mark notification as read:', error);
      });
    }
  }

  // Mark all as read
  markAllAsRead() {
    this.notifications.forEach(n => n.read = true);
    this.unreadCount = 0;
    this.updateUI();

    // Send to server
    fetch(this.basePath + 'notifications.php', {
      method: 'POST',
      credentials: 'include',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'mark_all_read' })
    }).catch((error) => {
      console.error('Failed to mark all notifications as read:', error);
    });
  }

  // Add new notification (for real-time updates)
  addNotification(notification) {
    notification.id = Date.now();
    notification.time = 'Just now';
    notification.read = false;
    this.notifications.unshift(notification);
    this.unreadCount++;
    this.updateUI();
  }
}

// Initialize employee notification manager when page loads
let employeeNotificationManager;
document.addEventListener('DOMContentLoaded', function() {
  employeeNotificationManager = new EmployeeNotificationManager();
  console.log('✅ Employee notification system ready - Standalone & Employee-Specific');
});

// Make it globally accessible
window.EmployeeNotificationManager = EmployeeNotificationManager;
window.getEmployeeNotificationManager = () => employeeNotificationManager;
