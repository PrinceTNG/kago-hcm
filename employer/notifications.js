// Notification System for All Employer Pages
class NotificationManager {
  constructor() {
    this.notifications = [];
    this.unreadCount = 0;
    this.basePath = this.getBasePath();
    this.init();
  }

  // Detect the correct base path for API calls
  getBasePath() {
    const path = window.location.pathname;
    const depth = (path.match(/\//g) || []).length - 2; // Count directory depth from build12
    return '../'.repeat(Math.max(0, depth)) + 'Php/';
  }

  init() {
    console.log('Notification Manager initialized');
    console.log('Base path:', this.basePath);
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
      // Try to fetch from API first
      const response = await fetch(this.basePath + 'notifications.php?action=get_notifications', {
        method: 'GET',
        credentials: 'include'
      });
      
      if (response.ok) {
        const data = await response.json();
        if (data.success && data.notifications) {
          this.notifications = data.notifications;
          this.unreadCount = data.unread_count || 0;
          console.log(`Loaded ${this.notifications.length} notifications, ${this.unreadCount} unread`);
        } else {
          // Use mock data if API fails
          this.loadMockNotifications();
        }
      } else {
        // Use mock data if API fails
        this.loadMockNotifications();
      }
    } catch (error) {
      console.log('Using mock notifications (API not available):', error.message);
      this.loadMockNotifications();
    }
    
    this.updateUI();
  }

  // Load mock notifications for demo
  loadMockNotifications() {
    const now = new Date();
    const today = new Date(now);
    const yesterday = new Date(now.setDate(now.getDate() - 1));
    const lastWeek = new Date(now.setDate(now.getDate() - 7));

    this.notifications = [
      {
        id: 1,
        type: 'admin_created',
        title: 'New Admin Account Created',
        message: 'A new admin account has been created for John Doe (hr_admin)',
        icon: 'bi-person-plus-fill',
        iconColor: 'text-green-600',
        iconBg: 'bg-green-100 dark:bg-green-900/30',
        time: this.formatTime(new Date(today.setMinutes(today.getMinutes() - 15))),
        read: false,
        link: '../add-admin/add-admin.html'
      },
      {
        id: 2,
        type: 'password_changed',
        title: 'Password Changed',
        message: 'Your password was successfully changed',
        icon: 'bi-shield-check',
        iconColor: 'text-blue-600',
        iconBg: 'bg-blue-100 dark:bg-blue-900/30',
        time: this.formatTime(new Date(today.setHours(today.getHours() - 2))),
        read: false,
        link: null
      },
      {
        id: 3,
        type: 'key_generated',
        title: 'Super Admin Key Generated',
        message: 'A new super admin key was generated successfully',
        icon: 'bi-key-fill',
        iconColor: 'text-purple-600',
        iconBg: 'bg-purple-100 dark:bg-purple-900/30',
        time: this.formatTime(yesterday),
        read: true,
        link: null
      },
      {
        id: 4,
        type: 'login',
        title: 'New Login Detected',
        message: 'Login from new device: Chrome on Windows',
        icon: 'bi-box-arrow-in-right',
        iconColor: 'text-orange-600',
        iconBg: 'bg-orange-100 dark:bg-orange-900/30',
        time: this.formatTime(yesterday),
        read: true,
        link: null
      },
      {
        id: 5,
        type: 'system',
        title: 'System Update',
        message: 'System maintenance scheduled for this weekend',
        icon: 'bi-gear-fill',
        iconColor: 'text-gray-600',
        iconBg: 'bg-gray-100 dark:bg-gray-700',
        time: this.formatTime(lastWeek),
        read: true,
        link: null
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

// Initialize notification manager when page loads
let notificationManager;
document.addEventListener('DOMContentLoaded', function() {
  notificationManager = new NotificationManager();
  console.log('Notification system ready');
});

// Make it globally accessible
window.NotificationManager = NotificationManager;
window.getNotificationManager = () => notificationManager;
