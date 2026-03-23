<?php
/**
 * Employee Notifications Helper
 * Utility functions to create employee-specific notifications
 */

require_once __DIR__ . '/config/database.php';

/**
 * Create a notification for an employee
 * 
 * @param int $employeeId The employee ID
 * @param string $type Notification type (leave_approved, banking_changed, etc.)
 * @param string $title Notification title
 * @param string $message Notification message
 * @param array $options Optional: icon, iconColor, iconBg, link
 * @return bool Success status
 */
function createEmployeeNotification($employeeId, $type, $title, $message, $options = []) {
    try {
        $database = new Database();
        $pdo = $database->getConnection();
        
        // Default icon settings based on type
        $iconDefaults = [
            'leave_submitted' => ['bi-calendar-plus', 'text-blue-600', 'bg-blue-100 dark:bg-blue-900/30'],
            'leave_approved' => ['bi-calendar-check-fill', 'text-green-600', 'bg-green-100 dark:bg-green-900/30'],
            'leave_rejected' => ['bi-calendar-x', 'text-red-600', 'bg-red-100 dark:bg-red-900/30'],
            'clock_in' => ['bi-clock-fill', 'text-green-600', 'bg-green-100 dark:bg-green-900/30'],
            'clock_out' => ['bi-clock-history', 'text-teal-600', 'bg-teal-100 dark:bg-teal-900/30'],
            'banking_changed' => ['bi-bank', 'text-purple-600', 'bg-purple-100 dark:bg-purple-900/30'],
            'profile_updated' => ['bi-person-check-fill', 'text-indigo-600', 'bg-indigo-100 dark:bg-indigo-900/30'],
            'payslip_ready' => ['bi-file-earmark-text-fill', 'text-blue-600', 'bg-blue-100 dark:bg-blue-900/30'],
            'asset_assigned' => ['bi-laptop-fill', 'text-orange-600', 'bg-orange-100 dark:bg-orange-900/30'],
            'password_changed' => ['bi-shield-check', 'text-green-600', 'bg-green-100 dark:bg-green-900/30'],
        ];
        
        $icon = $options['icon'] ?? $iconDefaults[$type][0] ?? 'bi-bell-fill';
        $iconColor = $options['iconColor'] ?? $iconDefaults[$type][1] ?? 'text-blue-600';
        $iconBg = $options['iconBg'] ?? $iconDefaults[$type][2] ?? 'bg-blue-100 dark:bg-blue-900/30';
        $link = $options['link'] ?? null;
        
        $stmt = $pdo->prepare("
            INSERT INTO notifications 
            (user_id, user_type, type, title, message, icon, icon_color, icon_bg, link) 
            VALUES (?, 'employee', ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $employeeId,
            $type,
            $title,
            $message,
            $icon,
            $iconColor,
            $iconBg,
            $link
        ]);
        
        return true;
    } catch (Exception $e) {
        error_log("Employee notification creation error: " . $e->getMessage());
        return false;
    }
}

/**
 * Create notification when banking details are changed
 */
function notifyBankingDetailsChanged($employeeId, $details = '') {
    return createEmployeeNotification(
        $employeeId,
        'banking_changed',
        'Banking Details Updated 🏦',
        $details ?: 'Your banking information has been updated successfully. Please verify the details.',
        ['link' => '../profile/profile.html']
    );
}

/**
 * Create notification when profile is updated
 */
function notifyProfileUpdated($employeeId, $fields = []) {
    $fieldList = !empty($fields) ? implode(', ', $fields) : 'profile information';
    return createEmployeeNotification(
        $employeeId,
        'profile_updated',
        'Profile Updated ✅',
        "Your {$fieldList} has been updated successfully.",
        ['link' => '../profile/profile.html']
    );
}

/**
 * Create notification when payslip is ready
 */
function notifyPayslipReady($employeeId, $period = '') {
    $message = $period 
        ? "Your payslip for {$period} is now available for download."
        : "Your new payslip is now available for download.";
    
    return createEmployeeNotification(
        $employeeId,
        'payslip_ready',
        'Payslip Available 💰',
        $message,
        ['link' => '../payroll/payroll.html']
    );
}

/**
 * Create notification when asset is assigned
 */
function notifyAssetAssigned($employeeId, $assetName = '') {
    $message = $assetName
        ? "A new asset ({$assetName}) has been assigned to you."
        : "A new asset has been assigned to you.";
    
    return createEmployeeNotification(
        $employeeId,
        'asset_assigned',
        'New Asset Assigned 📱',
        $message,
        ['link' => '../MyAssets/my-assets.html']
    );
}
