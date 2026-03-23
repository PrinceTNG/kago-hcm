<?php
// Create sample notifications for employees
session_set_cookie_params(['path' => '/', 'lifetime' => 0]);
session_start();

require_once 'config/database.php';

try {
    $database = new Database();
    $pdo = $database->getConnection();
    
    echo "<h1>Creating Sample Employee Notifications</h1>";
    echo "<hr>";
    
    // Get all active employees
    $stmt = $pdo->query("SELECT employee_id, full_name, email FROM employees WHERE status = 'active' LIMIT 10");
    $employees = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($employees)) {
        echo "<p style='color: red;'>No active employees found!</p>";
        exit();
    }
    
    echo "<h2>Found " . count($employees) . " active employees</h2>";
    
    // Sample employee notifications
    $sampleNotifications = [
        [
            'type' => 'leave_approved',
            'title' => 'Leave Request Approved',
            'message' => 'Your leave request for 3 days has been approved',
            'icon' => 'bi-check-circle-fill',
            'icon_color' => 'text-green-600',
            'icon_bg' => 'bg-green-100 dark:bg-green-900/30',
            'link' => '../leave/leave.html'
        ],
        [
            'type' => 'payslip_ready',
            'title' => 'Payslip Available',
            'message' => 'Your payslip for February 2026 is now available',
            'icon' => 'bi-file-earmark-text-fill',
            'icon_color' => 'text-blue-600',
            'icon_bg' => 'bg-blue-100 dark:bg-blue-900/30',
            'link' => '../payroll/payroll.html'
        ],
        [
            'type' => 'asset_assigned',
            'title' => 'Asset Assigned',
            'message' => 'A new laptop has been assigned to you',
            'icon' => 'bi-laptop-fill',
            'icon_color' => 'text-purple-600',
            'icon_bg' => 'bg-purple-100 dark:bg-purple-900/30',
            'link' => '../MyAssets/my-assets.html'
        ],
        [
            'type' => 'profile_updated',
            'title' => 'Profile Updated',
            'message' => 'Your profile information has been updated',
            'icon' => 'bi-person-check-fill',
            'icon_color' => 'text-teal-600',
            'icon_bg' => 'bg-teal-100 dark:bg-teal-900/30',
            'link' => '../profile/profile.html'
        ],
        [
            'type' => 'reminder',
            'title' => 'Clock In Reminder',
            'message' => 'Don\'t forget to clock in for today',
            'icon' => 'bi-clock-fill',
            'icon_color' => 'text-orange-600',
            'icon_bg' => 'bg-orange-100 dark:bg-orange-900/30',
            'link' => '../attandance/attandance.html'
        ],
        [
            'type' => 'birthday',
            'title' => 'Happy Birthday! 🎉',
            'message' => 'Wishing you a wonderful birthday!',
            'icon' => 'bi-gift-fill',
            'icon_color' => 'text-pink-600',
            'icon_bg' => 'bg-pink-100 dark:bg-pink-900/30',
            'link' => null
        ]
    ];
    
    $insertStmt = $pdo->prepare("
        INSERT INTO notifications 
        (user_id, user_type, type, title, message, icon, icon_color, icon_bg, link, is_read) 
        VALUES (?, 'employee', ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    $totalCreated = 0;
    
    foreach ($employees as $employee) {
        echo "<h3>Creating notifications for: {$employee['full_name']} ({$employee['email']})</h3>";
        
        foreach ($sampleNotifications as $index => $notif) {
            // Make some read, some unread
            $isRead = ($index % 3 == 0) ? 1 : 0;
            
            $insertStmt->execute([
                $employee['employee_id'],
                $notif['type'],
                $notif['title'],
                $notif['message'],
                $notif['icon'],
                $notif['icon_color'],
                $notif['icon_bg'],
                $notif['link'],
                $isRead
            ]);
            
            $totalCreated++;
        }
        
        echo "<p style='color: green;'>✅ Created " . count($sampleNotifications) . " notifications</p>";
    }
    
    echo "<hr>";
    echo "<h2 style='color: green;'>✅ Success!</h2>";
    echo "<p>Created <strong>$totalCreated</strong> sample notifications for " . count($employees) . " employees</p>";
    
    echo "<h3>Next Steps:</h3>";
    echo "<ol>";
    echo "<li>Login as an employee (e.g., <code>employee@kagohc.com</code> / <code>Employee@123</code>)</li>";
    echo "<li>Go to any employee page (e.g., <a href='../employee/dashboard/dashboard.html'>Dashboard</a>)</li>";
    echo "<li>Look at the notification bell icon next to the dark mode button</li>";
    echo "<li>You should see a red badge with the number of unread notifications</li>";
    echo "<li>Click the bell to see your notifications</li>";
    echo "</ol>";
    
    echo "<hr>";
    echo "<h3>Employee Login Credentials:</h3>";
    echo "<table border='1' cellpadding='10' style='border-collapse: collapse; margin: 20px 0;'>";
    echo "<tr><th>Email</th><th>Password</th></tr>";
    echo "<tr><td>employee@kagohc.com</td><td>Employee@123</td></tr>";
    echo "<tr><td>kabelo.m@kagohc.co.za</td><td>kb12</td></tr>";
    echo "</table>";
    
} catch (Exception $e) {
    echo "<h2 style='color: red;'>Error</h2>";
    echo "<p>" . $e->getMessage() . "</p>";
}
?>
<style>
    body {
        font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        padding: 40px;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        min-height: 100vh;
    }
    h1, h2, h3 { color: #333; }
    a { color: #667eea; text-decoration: underline; }
    code {
        background: #f4f4f4;
        padding: 2px 6px;
        border-radius: 3px;
        font-family: 'Courier New', monospace;
    }
    table {
        background: white;
    }
    th {
        background: #667eea;
        color: white;
    }
</style>
