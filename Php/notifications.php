<?php
// notifications.php - Notification System API
session_set_cookie_params(['path' => '/', 'lifetime' => 0]);
session_start();

header('Content-Type: application/json');
require_once 'config/database.php';

// Check authentication
function checkAuth() {
    if (!isset($_SESSION['user_id'])) {
        return ['success' => false, 'message' => 'Unauthorized access'];
    }
    // Allow both admin and employee
    if (!in_array($_SESSION['user_type'], ['admin', 'employee'])) {
        return ['success' => false, 'message' => 'Unauthorized access'];
    }
    return ['success' => true];
}

$auth = checkAuth();
if (!$auth['success']) {
    echo json_encode($auth);
    exit();
}

try {
    $database = new Database();
    $pdo = $database->getConnection();
} catch (Exception $e) {
    error_log("Database connection failed: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit();
}

$action = $_POST['action'] ?? $_GET['action'] ?? 'get_notifications';
$response = ['success' => false, 'message' => 'Invalid action'];

try {
    // Create notifications table if it doesn't exist
    $pdo->exec("CREATE TABLE IF NOT EXISTS notifications (
        notification_id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        user_type ENUM('admin', 'employee') DEFAULT 'admin',
        type VARCHAR(50) NOT NULL,
        title VARCHAR(255) NOT NULL,
        message TEXT NOT NULL,
        icon VARCHAR(50),
        icon_color VARCHAR(50),
        icon_bg VARCHAR(50),
        link VARCHAR(255),
        is_read BOOLEAN DEFAULT FALSE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        read_at TIMESTAMP NULL,
        INDEX idx_user (user_id, user_type),
        INDEX idx_read (is_read),
        INDEX idx_created (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    if ($action === 'get_notifications') {
        // Get notifications for current user
        $userId = $_SESSION['user_id'];
        $userType = $_SESSION['user_type'];
        
        $stmt = $pdo->prepare("
            SELECT notification_id, type, title, message, icon, icon_color, icon_bg, 
                   link, is_read, created_at, read_at
            FROM notifications 
            WHERE user_id = ? AND user_type = ?
            ORDER BY created_at DESC
            LIMIT 50
        ");
        $stmt->execute([$userId, $userType]);
        $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Format notifications
        $formattedNotifications = [];
        foreach ($notifications as $notif) {
            $formattedNotifications[] = [
                'id' => $notif['notification_id'],
                'type' => $notif['type'],
                'title' => $notif['title'],
                'message' => $notif['message'],
                'icon' => $notif['icon'] ?: 'bi-bell-fill',
                'iconColor' => $notif['icon_color'] ?: 'text-blue-600',
                'iconBg' => $notif['icon_bg'] ?: 'bg-blue-100 dark:bg-blue-900/30',
                'link' => $notif['link'],
                'read' => (bool)$notif['is_read'],
                'time' => formatTime($notif['created_at'])
            ];
        }
        
        // Count unread
        $unreadStmt = $pdo->prepare("
            SELECT COUNT(*) as unread_count 
            FROM notifications 
            WHERE user_id = ? AND user_type = ? AND is_read = FALSE
        ");
        $unreadStmt->execute([$userId, $userType]);
        $unreadCount = $unreadStmt->fetch()['unread_count'];
        
        $response = [
            'success' => true,
            'notifications' => $formattedNotifications,
            'unread_count' => (int)$unreadCount
        ];
        
    } elseif ($action === 'mark_read') {
        // Mark single notification as read
        $data = json_decode(file_get_contents('php://input'), true);
        $notificationId = $data['notification_id'] ?? 0;
        $userId = $_SESSION['user_id'];
        
        $stmt = $pdo->prepare("
            UPDATE notifications 
            SET is_read = TRUE, read_at = NOW() 
            WHERE notification_id = ? AND user_id = ?
        ");
        $stmt->execute([$notificationId, $userId]);
        
        $response = ['success' => true, 'message' => 'Notification marked as read'];
        
    } elseif ($action === 'mark_all_read') {
        // Mark all notifications as read
        $userId = $_SESSION['user_id'];
        $userType = $_SESSION['user_type'];
        
        $stmt = $pdo->prepare("
            UPDATE notifications 
            SET is_read = TRUE, read_at = NOW() 
            WHERE user_id = ? AND user_type = ? AND is_read = FALSE
        ");
        $stmt->execute([$userId, $userType]);
        
        $response = ['success' => true, 'message' => 'All notifications marked as read'];
        
    } elseif ($action === 'create_notification') {
        // Create a new notification (for system use)
        $data = json_decode(file_get_contents('php://input'), true);
        
        $stmt = $pdo->prepare("
            INSERT INTO notifications 
            (user_id, user_type, type, title, message, icon, icon_color, icon_bg, link) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $data['user_id'],
            $data['user_type'] ?? 'admin',
            $data['type'],
            $data['title'],
            $data['message'],
            $data['icon'] ?? null,
            $data['icon_color'] ?? null,
            $data['icon_bg'] ?? null,
            $data['link'] ?? null
        ]);
        
        $response = ['success' => true, 'message' => 'Notification created'];
        
    } elseif ($action === 'delete_notification') {
        // Delete a notification
        $data = json_decode(file_get_contents('php://input'), true);
        $notificationId = $data['notification_id'] ?? 0;
        $userId = $_SESSION['user_id'];
        
        $stmt = $pdo->prepare("
            DELETE FROM notifications 
            WHERE notification_id = ? AND user_id = ?
        ");
        $stmt->execute([$notificationId, $userId]);
        
        $response = ['success' => true, 'message' => 'Notification deleted'];
        
    } else {
        $response = ['success' => false, 'message' => 'Invalid action'];
    }
    
} catch (Exception $e) {
    error_log("Notifications error: " . $e->getMessage());
    $response = ['success' => false, 'message' => $e->getMessage()];
}

echo json_encode($response);

// Helper function to format time
function formatTime($dateString) {
    $date = new DateTime($dateString);
    $now = new DateTime();
    $diff = $now->getTimestamp() - $date->getTimestamp();
    
    if ($diff < 60) return 'Just now';
    if ($diff < 3600) return floor($diff / 60) . 'm ago';
    if ($diff < 86400) return floor($diff / 3600) . 'h ago';
    if ($diff < 604800) return floor($diff / 86400) . 'd ago';
    
    return $date->format('M j, Y');
}
