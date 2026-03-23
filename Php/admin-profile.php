<?php
// admin.php
session_start();
header('Content-Type: application/json');

// Database configuration
$host = 'localhost';
$dbname = 'kagohc';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit();
}

// Check if user is logged in
function checkAdminAuth() {
    if (!isset($_SESSION['user_data']) || $_SESSION['user_data']['user_type'] !== 'admin') {
        return ['success' => false, 'message' => 'Unauthorized access'];
    }
    return ['success' => true, 'user' => $_SESSION['user_data']];
}

// Get admin profile data
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] === 'getProfile') {
    $auth = checkAdminAuth();
    if (!$auth['success']) {
        echo json_encode($auth);
        exit();
    }
    
    try {
        $admin_id = $auth['user']['user_id'];
        
        $sql = "SELECT admin_id, full_name, email, role, status, 
                       last_login, created_at,
                       DATE_FORMAT(created_at, '%b %d, %Y') as admin_since_formatted
                FROM admin 
                WHERE admin_id = ?";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$admin_id]);
        $admin = $stmt->fetch();
        
        if ($admin) {
            // Get admin statistics
            $stats_sql = "SELECT 
                (SELECT COUNT(*) FROM admin) as total_admins,
                (SELECT COUNT(*) FROM employees) as total_employees,
                (SELECT COUNT(*) FROM admin_activity WHERE admin_id = ?) as total_actions,
                (SELECT COUNT(*) FROM admin WHERE status = 'active') as active_admins";
            
            $stats_stmt = $pdo->prepare($stats_sql);
            $stats_stmt->execute([$admin_id]);
            $stats = $stats_stmt->fetch();
            
            // Get admin settings
            $settings_sql = "SELECT two_factor_auth, session_timeout, ip_restriction 
                            FROM admin_settings 
                            WHERE admin_id = ?";
            $settings_stmt = $pdo->prepare($settings_sql);
            $settings_stmt->execute([$admin_id]);
            $settings = $settings_stmt->fetch();
            
            // If no settings exist, create default
            if (!$settings) {
                $default_settings = [
                    'two_factor_auth' => 0,
                    'session_timeout' => 30,
                    'ip_restriction' => 0
                ];
                $insert_sql = "INSERT INTO admin_settings (admin_id, two_factor_auth, session_timeout, ip_restriction) 
                              VALUES (?, ?, ?, ?)";
                $insert_stmt = $pdo->prepare($insert_sql);
                $insert_stmt->execute([$admin_id, 0, 30, 0]);
                $settings = $default_settings;
            }
            
            // Get recent activity
            $activity_sql = "SELECT action, created_at 
                            FROM admin_activity 
                            WHERE admin_id = ? 
                            ORDER BY created_at DESC 
                            LIMIT 5";
            $activity_stmt = $pdo->prepare($activity_sql);
            $activity_stmt->execute([$admin_id]);
            $activities = $activity_stmt->fetchAll();
            
            echo json_encode([
                'success' => true,
                'admin' => $admin,
                'stats' => $stats,
                'settings' => $settings,
                'activities' => $activities
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Admin not found']);
        }
    } catch (Exception $e) {
        error_log("Get profile error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Database error']);
    }
    exit();
}

// Update admin profile
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action']) && $_GET['action'] === 'updateProfile') {
    $auth = checkAdminAuth();
    if (!$auth['success']) {
        echo json_encode($auth);
        exit();
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!$data) {
        echo json_encode(['success' => false, 'message' => 'No data received']);
        exit();
    }
    
    $admin_id = $auth['user']['user_id'];
    $full_name = filter_var($data['full_name'] ?? '', FILTER_SANITIZE_STRING);
    $email = filter_var($data['email'] ?? '', FILTER_SANITIZE_EMAIL);
    
    // Validate inputs
    if (empty($full_name) || empty($email)) {
        echo json_encode(['success' => false, 'message' => 'Full name and email are required']);
        exit();
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Invalid email format']);
        exit();
    }
    
    try {
        // Check if email already exists (for other admins)
        $check_sql = "SELECT admin_id FROM admin WHERE email = ? AND admin_id != ?";
        $check_stmt = $pdo->prepare($check_sql);
        $check_stmt->execute([$email, $admin_id]);
        
        if ($check_stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Email already exists']);
            exit();
        }
        
        // Start transaction
        $pdo->beginTransaction();
        
        // Update admin
        $update_sql = "UPDATE admin SET full_name = ?, email = ? WHERE admin_id = ?";
        $update_stmt = $pdo->prepare($update_sql);
        $update_stmt->execute([$full_name, $email, $admin_id]);
        
        // Update session data
        $_SESSION['user_data']['full_name'] = $full_name;
        $_SESSION['user_data']['email'] = $email;
        
        // Log activity
        $activity_sql = "INSERT INTO admin_activity (admin_id, action, created_at) 
                        VALUES (?, ?, NOW())";
        $activity_stmt = $pdo->prepare($activity_sql);
        $activity_stmt->execute([$admin_id, "Updated profile information"]);
        
        // Commit transaction
        $pdo->commit();
        
        echo json_encode([
            'success' => true, 
            'message' => 'Profile updated successfully',
            'admin' => [
                'full_name' => $full_name,
                'email' => $email
            ]
        ]);
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("Update profile error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Database error']);
    }
    exit();
}

// Change password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action']) && $_GET['action'] === 'changePassword') {
    $auth = checkAdminAuth();
    if (!$auth['success']) {
        echo json_encode($auth);
        exit();
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!$data) {
        echo json_encode(['success' => false, 'message' => 'No data received']);
        exit();
    }
    
    $admin_id = $auth['user']['user_id'];
    $current_password = $data['current_password'] ?? '';
    $new_password = $data['new_password'] ?? '';
    $confirm_password = $data['confirm_password'] ?? '';
    
    // Validate inputs
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        echo json_encode(['success' => false, 'message' => 'All password fields are required']);
        exit();
    }
    
    if ($new_password !== $confirm_password) {
        echo json_encode(['success' => false, 'message' => 'New passwords do not match']);
        exit();
    }
    
    if (strlen($new_password) < 8) {
        echo json_encode(['success' => false, 'message' => 'Password must be at least 8 characters long']);
        exit();
    }
    
    try {
        // Start transaction
        $pdo->beginTransaction();
        
        // Get current password hash
        $sql = "SELECT password_hash FROM admin WHERE admin_id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$admin_id]);
        $admin = $stmt->fetch();
        
        if (!$admin) {
            $pdo->rollBack();
            echo json_encode(['success' => false, 'message' => 'Admin not found']);
            exit();
        }
        
        // Verify current password
        if (!password_verify($current_password, $admin['password_hash'])) {
            $pdo->rollBack();
            echo json_encode(['success' => false, 'message' => 'Current password is incorrect']);
            exit();
        }
        
        // Hash new password
        $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);
        
        // Update password
        $update_sql = "UPDATE admin SET password_hash = ? WHERE admin_id = ?";
        $update_stmt = $pdo->prepare($update_sql);
        $update_stmt->execute([$new_password_hash, $admin_id]);
        
        // Log activity
        $activity_sql = "INSERT INTO admin_activity (admin_id, action, created_at) 
                        VALUES (?, ?, NOW())";
        $activity_stmt = $pdo->prepare($activity_sql);
        $activity_stmt->execute([$admin_id, "Changed password"]);
        
        // Commit transaction
        $pdo->commit();
        
        echo json_encode(['success' => true, 'message' => 'Password changed successfully']);
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("Change password error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Database error']);
    }
    exit();
}

// Update security settings
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action']) && $_GET['action'] === 'updateSecurity') {
    $auth = checkAdminAuth();
    if (!$auth['success']) {
        echo json_encode($auth);
        exit();
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!$data) {
        echo json_encode(['success' => false, 'message' => 'No data received']);
        exit();
    }
    
    $admin_id = $auth['user']['user_id'];
    $two_factor_auth = isset($data['two_factor_auth']) && $data['two_factor_auth'] ? 1 : 0;
    $session_timeout = intval($data['session_timeout'] ?? 30);
    $ip_restriction = isset($data['ip_restriction']) && $data['ip_restriction'] ? 1 : 0;
    
    // Validate session timeout
    if ($session_timeout < 5 || $session_timeout > 480) {
        echo json_encode(['success' => false, 'message' => 'Session timeout must be between 5 and 480 minutes']);
        exit();
    }
    
    try {
        // Start transaction
        $pdo->beginTransaction();
        
        // Check if settings exist
        $check_sql = "SELECT setting_id FROM admin_settings WHERE admin_id = ?";
        $check_stmt = $pdo->prepare($check_sql);
        $check_stmt->execute([$admin_id]);
        $exists = $check_stmt->fetch();
        
        if ($exists) {
            // Update existing settings
            $update_sql = "UPDATE admin_settings 
                          SET two_factor_auth = ?, 
                              session_timeout = ?, 
                              ip_restriction = ?,
                              updated_at = NOW()
                          WHERE admin_id = ?";
            $update_stmt = $pdo->prepare($update_sql);
            $update_stmt->execute([$two_factor_auth, $session_timeout, $ip_restriction, $admin_id]);
        } else {
            // Insert new settings
            $insert_sql = "INSERT INTO admin_settings (admin_id, two_factor_auth, session_timeout, ip_restriction) 
                          VALUES (?, ?, ?, ?)";
            $insert_stmt = $pdo->prepare($insert_sql);
            $insert_stmt->execute([$admin_id, $two_factor_auth, $session_timeout, $ip_restriction]);
        }
        
        // Log activity
        $activity_sql = "INSERT INTO admin_activity (admin_id, action, created_at) 
                        VALUES (?, ?, NOW())";
        $activity_stmt = $pdo->prepare($activity_sql);
        $activity_stmt->execute([
            $admin_id, 
            "Updated security settings: 2FA=" . ($two_factor_auth ? 'Enabled' : 'Disabled') . 
            ", Timeout=" . $session_timeout . "min, IP Restriction=" . ($ip_restriction ? 'Enabled' : 'Disabled')
        ]);
        
        // Commit transaction
        $pdo->commit();
        
        echo json_encode([
            'success' => true, 
            'message' => 'Security settings updated successfully',
            'settings' => [
                'two_factor_auth' => $two_factor_auth,
                'session_timeout' => $session_timeout,
                'ip_restriction' => $ip_restriction
            ]
        ]);
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("Update security error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Database error']);
    }
    exit();
}

// Get security settings (optional endpoint)
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] === 'getSecurity') {
    $auth = checkAdminAuth();
    if (!$auth['success']) {
        echo json_encode($auth);
        exit();
    }
    
    $admin_id = $auth['user']['user_id'];
    
    try {
        $sql = "SELECT two_factor_auth, session_timeout, ip_restriction 
                FROM admin_settings 
                WHERE admin_id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$admin_id]);
        $settings = $stmt->fetch();
        
        if ($settings) {
            echo json_encode(['success' => true, 'settings' => $settings]);
        } else {
            // Return default settings
            echo json_encode([
                'success' => true,
                'settings' => [
                    'two_factor_auth' => 0,
                    'session_timeout' => 30,
                    'ip_restriction' => 0
                ]
            ]);
        }
    } catch (Exception $e) {
        error_log("Get security error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Database error']);
    }
    exit();
}

// Default response
echo json_encode(['success' => false, 'message' => 'Invalid request']);