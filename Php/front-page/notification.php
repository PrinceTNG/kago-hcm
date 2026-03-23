<?php
// notification.php - Simplified notifications system for Kago HC
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type');

session_start();

// Include database
require_once '../config/database.php';

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    // Check if notifications table exists
    $checkTable = $conn->query("SHOW TABLES LIKE 'notifications'");
    if ($checkTable->rowCount() == 0) {
        createNotificationsTable($conn);
    }
    
    $method = $_SERVER['REQUEST_METHOD'];
    
    switch ($method) {
        case 'GET':
            handleGetNotifications($conn);
            break;
            
        case 'POST':
            handlePostNotifications($conn);
            break;
            
        default:
            http_response_code(405);
            echo json_encode([
                'success' => false,
                'message' => 'Method not allowed'
            ]);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Server error',
        'error' => $e->getMessage()
    ]);
}

function createNotificationsTable($conn) {
    $sql = "CREATE TABLE IF NOT EXISTS notifications (
        id INT PRIMARY KEY AUTO_INCREMENT,
        user_id INT NOT NULL,
        user_type ENUM('admin', 'employee', 'super_admin') NOT NULL,
        type VARCHAR(50) NOT NULL,
        title VARCHAR(255) NOT NULL,
        message TEXT NOT NULL,
        data JSON DEFAULT NULL,
        is_read BOOLEAN DEFAULT FALSE,
        priority ENUM('low', 'medium', 'high', 'critical') DEFAULT 'medium',
        action_url VARCHAR(500) DEFAULT NULL,
        action_text VARCHAR(100) DEFAULT NULL,
        created_by INT DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        read_at TIMESTAMP NULL DEFAULT NULL,
        
        INDEX idx_user (user_id, user_type),
        INDEX idx_type (type),
        INDEX idx_read (is_read),
        INDEX idx_priority (priority),
        INDEX idx_created_at (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    try {
        $conn->exec($sql);
    } catch (PDOException $e) {
        error_log("Error creating notifications table: " . $e->getMessage());
        throw $e;
    }
}

function handleGetNotifications($conn) {
    // Get user info - simplified
    $userId = $_SESSION['user_id'] ?? $_GET['user_id'] ?? 1;
    $userType = $_SESSION['user_type'] ?? $_GET['user_type'] ?? 'admin';
    
    // Get parameters
    $unreadOnly = isset($_GET['unread']) && $_GET['unread'] == 'true';
    $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 20;
    $type = $_GET['type'] ?? null;
    
    // Build SQL query
    $sql = "SELECT * FROM notifications WHERE user_id = :user_id AND user_type = :user_type";
    
    if ($unreadOnly) {
        $sql .= " AND is_read = FALSE";
    }
    
    if ($type) {
        $sql .= " AND type = :type";
    }
    
    $sql .= " ORDER BY FIELD(priority, 'critical', 'high', 'medium', 'low') DESC, created_at DESC LIMIT :limit";
    
    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
    $stmt->bindParam(':user_type', $userType, PDO::PARAM_STR);
    $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
    
    if ($type) {
        $stmt->bindParam(':type', $type, PDO::PARAM_STR);
    }
    
    $stmt->execute();
    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format notifications
    foreach ($notifications as &$notification) {
        if ($notification['data']) {
            $notification['data'] = json_decode($notification['data'], true);
        }
        $notification['time_ago'] = getTimeAgo($notification['created_at']);
    }
    
    // Get unread count
    $unreadCount = getUnreadCount($conn, $userId, $userType);
    
    echo json_encode([
        'success' => true,
        'data' => $notifications,
        'count' => count($notifications),
        'unread_count' => $unreadCount,
        'timestamp' => date('Y-m-d H:i:s')
    ]);
}

function handlePostNotifications($conn) {
    $action = $_POST['action'] ?? $_GET['action'] ?? '';
    
    switch ($action) {
        case 'mark_read':
            $notificationId = $_POST['notification_id'] ?? 0;
            $userId = $_SESSION['user_id'] ?? $_POST['user_id'] ?? 1;
            
            if ($notificationId) {
                $success = markAsRead($conn, $notificationId, $userId);
                echo json_encode([
                    'success' => $success,
                    'message' => $success ? 'Notification marked as read' : 'Failed'
                ]);
            }
            break;
            
        case 'mark_all_read':
            $userId = $_SESSION['user_id'] ?? $_POST['user_id'] ?? 1;
            $userType = $_SESSION['user_type'] ?? $_POST['user_type'] ?? 'admin';
            
            $success = markAllAsRead($conn, $userId, $userType);
            echo json_encode([
                'success' => $success,
                'message' => $success ? 'All marked as read' : 'Failed'
            ]);
            break;
            
        case 'create':
            // Create notification based on page and action
            $page = $_POST['page'] ?? '';
            $actionType = $_POST['action_type'] ?? '';
            
            if ($page && $actionType) {
                $result = createPageNotification($conn, $page, $actionType, $_POST);
                echo json_encode($result);
            } else {
                // Fallback: create generic notification
                $id = createNotification($conn, [
                    'user_id' => $_POST['user_id'] ?? 1,
                    'user_type' => $_POST['user_type'] ?? 'admin',
                    'type' => $_POST['type'] ?? 'system',
                    'title' => $_POST['title'] ?? 'New Notification',
                    'message' => $_POST['message'] ?? '',
                    'data' => isset($_POST['data']) ? json_decode($_POST['data'], true) : null,
                    'priority' => $_POST['priority'] ?? 'medium',
                    'action_url' => $_POST['action_url'] ?? null,
                    'action_text' => $_POST['action_text'] ?? null,
                    'created_by' => $_POST['created_by'] ?? null
                ]);
                
                echo json_encode([
                    'success' => !!$id,
                    'notification_id' => $id
                ]);
            }
            break;
            
        default:
            echo json_encode([
                'success' => false,
                'message' => 'Invalid action'
            ]);
    }
}

// Simplified notification creation
function createNotification($conn, $data) {
    $sql = "INSERT INTO notifications (
        user_id, user_type, type, title, message, data, 
        priority, action_url, action_text, created_by
    ) VALUES (
        :user_id, :user_type, :type, :title, :message, :data,
        :priority, :action_url, :action_text, :created_by
    )";
    
    $stmt = $conn->prepare($sql);
    
    $dataJson = isset($data['data']) ? json_encode($data['data']) : null;
    
    $params = [
        ':user_id' => $data['user_id'],
        ':user_type' => $data['user_type'],
        ':type' => $data['type'],
        ':title' => $data['title'],
        ':message' => $data['message'],
        ':data' => $dataJson,
        ':priority' => $data['priority'] ?? 'medium',
        ':action_url' => $data['action_url'] ?? null,
        ':action_text' => $data['action_text'] ?? null,
        ':created_by' => $data['created_by'] ?? null
    ];
    
    try {
        $stmt->execute($params);
        return $conn->lastInsertId();
    } catch (PDOException $e) {
        error_log("Notification creation failed: " . $e->getMessage());
        return false;
    }
}

// Create notifications based on HTML pages
function createPageNotification($conn, $page, $action, $data) {
    $notificationConfig = getNotificationConfig($page, $action, $data);
    
    if (!$notificationConfig) {
        return ['success' => false, 'message' => 'Invalid page or action'];
    }
    
    $id = createNotification($conn, $notificationConfig);
    
    return [
        'success' => !!$id,
        'notification_id' => $id,
        'message' => $id ? 'Notification created' : 'Failed'
    ];
}

// Notification configurations for each HTML page
function getNotificationConfig($page, $action, $data) {
    $configs = [
        // Manage Employees Page
        'manage-employees.html' => [
            'employee_added' => [
                'user_id' => 1, // Admin
                'user_type' => 'admin',
                'type' => 'employee',
                'title' => 'New Employee Added',
                'message' => $data['employee_name'] . ' joined ' . ($data['department'] ?? 'the company'),
                'data' => ['employee_id' => $data['employee_id'], 'department' => $data['department'] ?? ''],
                'priority' => 'medium',
                'action_url' => 'manage-employees.html',
                'action_text' => 'View',
                'created_by' => $data['admin_id'] ?? 1
            ],
            'employee_updated' => [
                'user_id' => $data['employee_id'],
                'user_type' => 'employee',
                'type' => 'profile',
                'title' => 'Profile Updated',
                'message' => 'Your profile has been updated',
                'priority' => 'low',
                'action_url' => 'employee-profile.html',
                'action_text' => 'View',
                'created_by' => $data['admin_id'] ?? 1
            ]
        ],
        
        // Leave Requests Page
        'leave-requests.html' => [
            'leave_submitted' => [
                'user_id' => 1, // Admin
                'user_type' => 'admin',
                'type' => 'leave',
                'title' => 'New Leave Request',
                'message' => $data['employee_name'] . ' submitted ' . $data['leave_type'] . ' leave',
                'data' => ['days' => $data['total_days'], 'leave_type' => $data['leave_type']],
                'priority' => 'medium',
                'action_url' => 'leave-requests.html',
                'action_text' => 'Review',
                'created_by' => $data['employee_id']
            ],
            'leave_approved' => [
                'user_id' => $data['employee_id'],
                'user_type' => 'employee',
                'type' => 'leave',
                'title' => 'Leave Approved',
                'message' => 'Your ' . $data['leave_type'] . ' leave was approved',
                'priority' => 'medium',
                'action_url' => 'employee-profile.html',
                'action_text' => 'View',
                'created_by' => $data['admin_id'] ?? 1
            ],
            'leave_rejected' => [
                'user_id' => $data['employee_id'],
                'user_type' => 'employee',
                'type' => 'leave',
                'title' => 'Leave Rejected',
                'message' => 'Your ' . $data['leave_type'] . ' leave was rejected',
                'priority' => 'high',
                'action_url' => 'employee-profile.html',
                'action_text' => 'Details',
                'created_by' => $data['admin_id'] ?? 1
            ]
        ],
        
        // Manage Payroll Page
        'manage-payroll.html' => [
            'payroll_processed' => [
                'user_id' => 1, // Admin
                'user_type' => 'admin',
                'type' => 'payroll',
                'title' => 'Payroll Processed',
                'message' => 'Payroll for ' . $data['period'] . ' completed',
                'priority' => 'low',
                'action_url' => 'manage-payroll.html',
                'action_text' => 'Report',
                'created_by' => $data['admin_id'] ?? 1
            ],
            'payslip_ready' => [
                'user_id' => $data['employee_id'],
                'user_type' => 'employee',
                'type' => 'payroll',
                'title' => 'Payslip Ready',
                'message' => 'Your ' . $data['period'] . ' payslip is ready',
                'priority' => 'medium',
                'action_url' => 'employee-profile.html',
                'action_text' => 'View',
                'created_by' => $data['admin_id'] ?? 1
            ]
        ],
        
        // Employee Evaluation Page
        'employee-evaluation.html' => [
            'evaluation_completed' => [
                'user_id' => $data['employee_id'],
                'user_type' => 'employee',
                'type' => 'evaluation',
                'title' => 'Evaluation Complete',
                'message' => 'Your performance evaluation is complete',
                'priority' => 'medium',
                'action_url' => 'employee-profile.html',
                'action_text' => 'Results',
                'created_by' => $data['admin_id'] ?? 1
            ]
        ],
        
        // Manage Assets Page
        'manage-assets.html' => [
            'asset_assigned' => [
                'user_id' => $data['employee_id'],
                'user_type' => 'employee',
                'type' => 'asset',
                'title' => 'Asset Assigned',
                'message' => $data['asset_name'] . ' assigned to you',
                'priority' => 'medium',
                'action_url' => 'employee-profile.html',
                'action_text' => 'View',
                'created_by' => $data['admin_id'] ?? 1
            ]
        ],
        
        // Manage Documents Page
        'manage-documents.html' => [
            'document_uploaded' => [
                'user_id' => $data['employee_id'],
                'user_type' => 'employee',
                'type' => 'document',
                'title' => 'Document Uploaded',
                'message' => 'New document added to your profile',
                'priority' => 'medium',
                'action_url' => 'employee-profile.html',
                'action_text' => 'View',
                'created_by' => $data['admin_id'] ?? 1
            ]
        ],
        
        // Track Attendance Page
        'track-attandance.html' => [
            'attendance_marked' => [
                'user_id' => $data['employee_id'],
                'user_type' => 'employee',
                'type' => 'attendance',
                'title' => 'Attendance Marked',
                'message' => ucfirst($data['status']) . ' - ' . $data['date'],
                'priority' => 'low',
                'action_url' => 'employee-profile.html',
                'action_text' => 'View',
                'created_by' => $data['admin_id'] ?? 1
            ]
        ],
        
        // Generate Reports Page
        'generate-reports.html' => [
            'report_generated' => [
                'user_id' => 1, // Admin
                'user_type' => 'admin',
                'type' => 'report',
                'title' => 'Report Generated',
                'message' => $data['report_name'] . ' report generated',
                'priority' => 'low',
                'action_url' => 'generate-reports.html',
                'action_text' => 'Download',
                'created_by' => $data['admin_id'] ?? 1
            ]
        ]
    ];
    
    return $configs[$page][$action] ?? null;
}

function markAsRead($conn, $notificationId, $userId) {
    $sql = "UPDATE notifications SET is_read = TRUE, read_at = NOW() WHERE id = :id AND user_id = :user_id";
    $stmt = $conn->prepare($sql);
    return $stmt->execute([':id' => $notificationId, ':user_id' => $userId]);
}

function markAllAsRead($conn, $userId, $userType) {
    $sql = "UPDATE notifications SET is_read = TRUE, read_at = NOW() WHERE user_id = :user_id AND user_type = :user_type AND is_read = FALSE";
    $stmt = $conn->prepare($sql);
    return $stmt->execute([':user_id' => $userId, ':user_type' => $userType]);
}

function getUnreadCount($conn, $userId, $userType) {
    $sql = "SELECT COUNT(*) as count FROM notifications WHERE user_id = :user_id AND user_type = :user_type AND is_read = FALSE";
    $stmt = $conn->prepare($sql);
    $stmt->execute([':user_id' => $userId, ':user_type' => $userType]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result['count'] ?? 0;
}

function getTimeAgo($timestamp) {
    $time = strtotime($timestamp);
    $now = time();
    $diff = $now - $time;
    
    if ($diff < 60) return 'just now';
    elseif ($diff < 3600) return floor($diff / 60) . ' min ago';
    elseif ($diff < 86400) return floor($diff / 3600) . ' hour ago';
    elseif ($diff < 604800) return floor($diff / 86400) . ' day ago';
    else return date('M d, Y', $time);
}

// Quick helper to send leave notification (for backward compatibility)
function notifyLeaveRequest($conn, $leaveData) {
    $notificationData = [
        'user_id' => 1,
        'user_type' => 'admin',
        'type' => 'leave',
        'title' => 'New Leave Request',
        'message' => $leaveData['employee_name'] . ' submitted ' . $leaveData['leave_type'] . ' leave',
        'data' => ['days' => $leaveData['total_days'], 'leave_type' => $leaveData['leave_type']],
        'priority' => 'medium',
        'action_url' => 'leave-requests.html',
        'action_text' => 'Review',
        'created_by' => $leaveData['employee_id']
    ];
    
    return [createNotification($conn, $notificationData)];
}
?>