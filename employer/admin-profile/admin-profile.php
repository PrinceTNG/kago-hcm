<?php
// admin.php - use same cookie path as login so session is shared
session_set_cookie_params(['path' => '/', 'lifetime' => 0]);
session_start();
header('Content-Type: application/json');

// Require the Database class
require_once '../config/database.php';

try {
    // Create database connection using the class
    $database = new Database();
    $pdo = $database->getConnection();
} catch (Exception $e) {
    // Don't expose database errors to users
    error_log("Database connection failed: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'System error. Please try again later.']);
    exit();
}

// Check if user is logged in (supports both login.php session format and legacy user_data)
function checkAdminAuth() {
    $user = null;
    if (isset($_SESSION['user_data']) && ($_SESSION['user_data']['user_type'] ?? '') === 'admin') {
        $user = $_SESSION['user_data'];
    } elseif (isset($_SESSION['user_id']) && ($_SESSION['user_type'] ?? '') === 'admin') {
        $user = [
            'user_id' => $_SESSION['user_id'],
            'user_type' => $_SESSION['user_type'],
            'full_name' => $_SESSION['full_name'] ?? '',
            'email' => $_SESSION['email'] ?? '',
            'role' => $_SESSION['role'] ?? ''
        ];
    }
    if (!$user) {
        return ['success' => false, 'message' => 'Unauthorized access'];
    }
    return ['success' => true, 'user' => $user];
}

// Resolve actual admin_id from session (session user_id can be 0 or mismatch DB; fallback to email)
function resolveAdminId($pdo, $auth) {
    $admin_id = $auth['user']['user_id'];
    $email = $auth['user']['email'] ?? $_SESSION['email'] ?? '';
    
    if (!empty($admin_id) && $admin_id !== '0') {
        $stmt = $pdo->prepare("SELECT admin_id FROM admin WHERE admin_id = ? LIMIT 1");
        $stmt->execute([$admin_id]);
        $row = $stmt->fetch();
        if ($row) {
            return (int) $row['admin_id'];
        }
    }
    if (!empty($email)) {
        $stmt = $pdo->prepare("SELECT admin_id FROM admin WHERE email = ? AND status = 'active' LIMIT 1");
        $stmt->execute([$email]);
        $row = $stmt->fetch();
        if ($row) {
            $resolved_id = (int) $row['admin_id'];
            // Fix session so future requests use correct id
            $_SESSION['user_id'] = $resolved_id;
            $_SESSION['admin_id'] = $resolved_id;
            return $resolved_id;
        }
    }
    return null;
}

// Helper function to get default permissions for a role
function getDefaultPermissionsForRole($role) {
    $defaultPermissions = [
        'manage_employees' => false,
        'manage_admins' => false,
        'manage_payroll' => false,
        'manage_assets' => false,
        'manage_leave' => false,
        'manage_evaluation' => false,
        'manage_settings' => false
    ];
    
    switch ($role) {
        case 'super_admin':
            // Super admin has all permissions
            foreach ($defaultPermissions as $key => $value) {
                $defaultPermissions[$key] = true;
            }
            break;
            
        case 'hr_admin':
            $defaultPermissions['manage_employees'] = true;
            $defaultPermissions['manage_leave'] = true;
            $defaultPermissions['manage_evaluation'] = true;
            break;
            
        case 'payroll_admin':
            $defaultPermissions['manage_employees'] = true; // Need to view employees
            $defaultPermissions['manage_payroll'] = true;
            break;
            
        case 'viewer':
            $defaultPermissions['manage_employees'] = true; // Read-only
            break;
    }
    
    return $defaultPermissions;
}

// Helper function to validate permissions
function validatePermissions($permissions) {
    $validKeys = [
        'manage_employees',
        'manage_admins',
        'manage_payroll',
        'manage_assets',
        'manage_leave',
        'manage_evaluation',
        'manage_settings'
    ];
    
    $validated = [];
    
    foreach ($validKeys as $key) {
        $validated[$key] = isset($permissions[$key]) ? (bool)$permissions[$key] : false;
    }
    
    return $validated;
}

// Get admin profile data (Updated with permissions)
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] === 'getProfile') {
    $auth = checkAdminAuth();
    if (!$auth['success']) {
        echo json_encode($auth);
        exit();
    }
    
    $admin_id = resolveAdminId($pdo, $auth);
    if ($admin_id === null) {
        echo json_encode(['success' => false, 'message' => 'Admin not found']);
        exit();
    }
    
    try {
        $sql = "SELECT admin_id, full_name, email, role, status, permissions,
                       last_login, created_at,
                       DATE_FORMAT(created_at, '%b %d, %Y') as admin_since_formatted
                FROM admin 
                WHERE admin_id = ?";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$admin_id]);
        $admin = $stmt->fetch();
        
        if ($admin) {
            // Parse permissions JSON or get defaults
            if ($admin['permissions']) {
                $permissions = json_decode($admin['permissions'], true);
            } else {
                $permissions = getDefaultPermissionsForRole($admin['role']);
            }
            
            // Get admin statistics
            $stats_sql = "SELECT 
                (SELECT COUNT(*) FROM admin) as total_admins,
                  (SELECT COUNT(*) FROM employees) as total_employees,
                  (SELECT COUNT(*) FROM admin_activity_log_log WHERE admin_id = ?) as total_actions,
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
                             FROM admin_activity_log_log 
                              WHERE admin_id = ?
                            ORDER BY created_at DESC 
                            LIMIT 5";
            $activity_stmt = $pdo->prepare($activity_sql);
            $activity_stmt->execute([$admin_id]);
            $activities = $activity_stmt->fetchAll();
            
            echo json_encode([
                'success' => true,
                'admin' => array_merge($admin, ['permissions_array' => $permissions]),
                'stats' => $stats,
                'settings' => $settings,
                'activities' => $activities,
                'permissions' => $permissions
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

// Get permissions only
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] === 'getPermissions') {
    $auth = checkAdminAuth();
    if (!$auth['success']) {
        echo json_encode($auth);
        exit();
    }
    
    $admin_id = resolveAdminId($pdo, $auth);
    if ($admin_id === null) {
        echo json_encode(['success' => false, 'message' => 'Admin not found']);
        exit();
    }
    
    try {
        $sql = "SELECT permissions, role FROM admin WHERE admin_id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$admin_id]);
        $admin = $stmt->fetch();
        
        if ($admin) {
            $permissions = [];
            if ($admin['permissions']) {
                $permissions = json_decode($admin['permissions'], true);
            } else {
                $permissions = getDefaultPermissionsForRole($admin['role']);
            }
            
            echo json_encode([
                'success' => true,
                'permissions' => $permissions,
                'role' => $admin['role']
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Admin not found']);
        }
    } catch (Exception $e) {
        error_log("Get permissions error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Database error']);
    }
    exit();
}

// Get all admins (for super admin to manage permissions)
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] === 'getAllAdmins') {
    $auth = checkAdminAuth();
    if (!$auth['success']) {
        echo json_encode($auth);
        exit();
    }
    
    $current_admin_id = resolveAdminId($pdo, $auth);
    if ($current_admin_id === null) {
        echo json_encode(['success' => false, 'message' => 'Admin not found']);
        exit();
    }
    
    // Check if user has permission to manage admins
    $permissions_sql = "SELECT permissions, role FROM admin WHERE admin_id = ?";
    $permissions_stmt = $pdo->prepare($permissions_sql);
    $permissions_stmt->execute([$current_admin_id]);
    $admin_data = $permissions_stmt->fetch();
    
    if ($admin_data) {
        $user_permissions = [];
        if ($admin_data['permissions']) {
            $user_permissions = json_decode($admin_data['permissions'], true);
        } else {
            $user_permissions = getDefaultPermissionsForRole($admin_data['role']);
        }
        
        // Only super admins or admins with manage_admins permission can access
        if ($admin_data['role'] !== 'super_admin' && (!$user_permissions || !isset($user_permissions['manage_admins']) || !$user_permissions['manage_admins'])) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized - Permission denied']);
            exit();
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Admin not found']);
        exit();
    }
    
    try {
        $sql = "SELECT admin_id, full_name, email, role, status, 
                       DATE_FORMAT(created_at, '%b %d, %Y') as created_date,
                       permissions
                FROM admin 
                ORDER BY full_name ASC";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
        $admins = $stmt->fetchAll();
        
        // Parse permissions for each admin
        foreach ($admins as &$admin) {
            if ($admin['permissions']) {
                $admin['permissions'] = json_decode($admin['permissions'], true);
            } else {
                $admin['permissions'] = getDefaultPermissionsForRole($admin['role']);
            }
        }
        
        echo json_encode([
            'success' => true,
            'admins' => $admins
        ]);
    } catch (Exception $e) {
        error_log("Get all admins error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Database error']);
    }
    exit();
}

// Update permissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action']) && $_GET['action'] === 'updatePermissions') {
    $auth = checkAdminAuth();
    if (!$auth['success']) {
        echo json_encode($auth);
        exit();
    }
    
    // Check if user has permission to manage admins
    $permissions_sql = "SELECT permissions, role FROM admin WHERE admin_id = ?";
    $permissions_stmt = $pdo->prepare($permissions_sql);
    $permissions_stmt->execute([$auth['user']['user_id']]);
    $admin_data = $permissions_stmt->fetch();
    
    if ($admin_data) {
        $user_permissions = [];
        if ($admin_data['permissions']) {
            $user_permissions = json_decode($admin_data['permissions'], true);
        } else {
            $user_permissions = getDefaultPermissionsForRole($admin_data['role']);
        }
        
        // Only super admins or admins with manage_admins permission can update permissions
        if ($admin_data['role'] !== 'super_admin' && (!$user_permissions || !isset($user_permissions['manage_admins']) || !$user_permissions['manage_admins'])) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized - Permission denied']);
            exit();
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Admin not found']);
        exit();
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!$data) {
        echo json_encode(['success' => false, 'message' => 'No data received']);
        exit();
    }
    
    $admin_id_to_update = $data['admin_id'] ?? null;
    $permissions = $data['permissions'] ?? [];
    $updated_by = $auth['user']['user_id'];
    
    if (!$admin_id_to_update) {
        echo json_encode(['success' => false, 'message' => 'Admin ID is required']);
        exit();
    }
    
    // Prevent updating own permissions if not super admin
    if ($admin_id_to_update == $updated_by && $admin_data['role'] !== 'super_admin') {
        echo json_encode(['success' => false, 'message' => 'Cannot update your own permissions']);
        exit();
    }
    
    // Validate permissions structure
    $valid_permissions = validatePermissions($permissions);
    if (!$valid_permissions) {
        echo json_encode(['success' => false, 'message' => 'Invalid permissions structure']);
        exit();
    }
    
    // Check if target admin exists
    $target_sql = "SELECT role FROM admin WHERE admin_id = ?";
    $target_stmt = $pdo->prepare($target_sql);
    $target_stmt->execute([$admin_id_to_update]);
    $target_admin = $target_stmt->fetch();
    
    if (!$target_admin) {
        echo json_encode(['success' => false, 'message' => 'Target admin not found']);
        exit();
    }
    
    // Non-super admins cannot modify super admin permissions
    if ($target_admin['role'] === 'super_admin' && $admin_data['role'] !== 'super_admin') {
        echo json_encode(['success' => false, 'message' => 'Cannot modify super admin permissions']);
        exit();
    }
    
    try {
        // Start transaction
        $pdo->beginTransaction();
        
        // Update permissions
        $permissions_json = json_encode($valid_permissions);
        $update_sql = "UPDATE admin SET permissions = ? WHERE admin_id = ?";
        $update_stmt = $pdo->prepare($update_sql);
        $update_stmt->execute([$permissions_json, $admin_id_to_update]);
        
        // Log activity
        $activity_sql = "INSERT INTO admin_activity_log (admin_id, action, created_at) 
                        VALUES (?, ?, NOW())";
        $activity_stmt = $pdo->prepare($activity_sql);
        $activity_stmt->execute([
            $updated_by, 
            "Updated permissions for admin ID: $admin_id_to_update"
        ]);
        
        // Commit transaction
        $pdo->commit();
        
        echo json_encode([
            'success' => true, 
            'message' => 'Permissions updated successfully',
            'permissions' => $valid_permissions
        ]);
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("Update permissions error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Database error']);
    }
    exit();
}

// Update admin profile
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action']) && $_GET['action'] === 'updateProfile') {
    error_log("=== Update Profile Action Started ===");
    error_log("Session data: " . json_encode($_SESSION));
    
    $auth = checkAdminAuth();
    if (!$auth['success']) {
        error_log("Auth failed: " . json_encode($auth));
        echo json_encode($auth);
        exit();
    }
    
    error_log("Auth successful: " . json_encode($auth['user']));
    
    $admin_id = resolveAdminId($pdo, $auth);
    error_log("Resolved admin_id: " . ($admin_id ?? 'NULL'));
    
    if ($admin_id === null) {
        error_log("Admin not found after resolveAdminId");
        echo json_encode(['success' => false, 'message' => 'Admin not found']);
        exit();
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!$data) {
        echo json_encode(['success' => false, 'message' => 'No data received']);
        exit();
    }
    // FILTER_SANITIZE_STRING removed in PHP 8.2 – use trim + htmlspecialchars instead
    $full_name = trim(htmlspecialchars($data['full_name'] ?? '', ENT_QUOTES, 'UTF-8'));
    $email = filter_var(trim($data['email'] ?? ''), FILTER_SANITIZE_EMAIL);
    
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
        
        // Update admin (no transaction needed – single update)
        $update_sql = "UPDATE admin SET full_name = ?, email = ? WHERE admin_id = ?";
        $update_stmt = $pdo->prepare($update_sql);
        $update_stmt->execute([$full_name, $email, $admin_id]);
        
        // Update session data (support both session formats)
        if (isset($_SESSION['user_data'])) {
            $_SESSION['user_data']['full_name'] = $full_name;
            $_SESSION['user_data']['email'] = $email;
        }
        $_SESSION['full_name'] = $full_name;
        $_SESSION['email'] = $email;
        
        // Log activity (optional – table may not exist yet)
        try {
            $activity_sql = "INSERT INTO admin_activity_log_log (admin_id, action, created_at) 
                            VALUES (?, ?, NOW())";
            $activity_stmt = $pdo->prepare($activity_sql);
            $activity_stmt->execute([$admin_id, "Updated profile information"]);
        } catch (Exception $logErr) {
            error_log("Activity log skipped (table may not exist): " . $logErr->getMessage());
        }
        
        echo json_encode([
            'success' => true, 
            'message' => 'Profile updated successfully',
            'admin' => [
                'full_name' => $full_name,
                'email' => $email
            ]
        ]);
    } catch (Exception $e) {
        error_log("Update profile error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
    exit();
}

// Change password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action']) && $_GET['action'] === 'changePassword') {
    error_log("=== Change Password Action Started ===");
    error_log("Session data: " . json_encode($_SESSION));
    
    $auth = checkAdminAuth();
    if (!$auth['success']) {
        error_log("Auth failed: " . json_encode($auth));
        echo json_encode($auth);
        exit();
    }
    
    error_log("Auth successful: " . json_encode($auth['user']));
    
    $admin_id = resolveAdminId($pdo, $auth);
    error_log("Resolved admin_id: " . ($admin_id ?? 'NULL'));
    
    if ($admin_id === null) {
        error_log("Admin not found after resolveAdminId");
        echo json_encode(['success' => false, 'message' => 'Admin not found']);
        exit();
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!$data) {
        echo json_encode(['success' => false, 'message' => 'No data received']);
        exit();
    }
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
        // Get current stored password (support both password_hash and password columns)
        $stmt = $pdo->prepare("SELECT * FROM admin WHERE admin_id = ? LIMIT 1");
        $stmt->execute([$admin_id]);
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$admin) {
            echo json_encode(['success' => false, 'message' => 'Admin not found']);
            exit();
        }
        
        $stored_hash = isset($admin['password_hash']) ? $admin['password_hash'] : ($admin['password'] ?? '');
        if ($stored_hash === '') {
            echo json_encode(['success' => false, 'message' => 'No password stored for this account']);
            exit();
        }
        
        // Verify current password (hashed or legacy plain text)
        $current_ok = false;
        if (password_verify($current_password, $stored_hash)) {
            $current_ok = true;
        } elseif ($current_password === $stored_hash) {
            $current_ok = true; // legacy plain text
        }
        if (!$current_ok) {
            echo json_encode(['success' => false, 'message' => 'Current password is incorrect']);
            exit();
        }
        
        $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);
        
        // Update: try password_hash column first, then password
        $updated = false;
        try {
            $update_sql = "UPDATE admin SET password_hash = ? WHERE admin_id = ?";
            $update_stmt = $pdo->prepare($update_sql);
            $update_stmt->execute([$new_password_hash, $admin_id]);
            $updated = $update_stmt->rowCount() > 0;
        } catch (Exception $e) {
            if (strpos($e->getMessage(), 'password_hash') !== false || strpos($e->getMessage(), 'Unknown column') !== false) {
                $update_sql = "UPDATE admin SET password = ? WHERE admin_id = ?";
                $update_stmt = $pdo->prepare($update_sql);
                $update_stmt->execute([$new_password_hash, $admin_id]);
                $updated = $update_stmt->rowCount() > 0;
            } else {
                throw $e;
            }
        }
        
        if (!$updated) {
            echo json_encode(['success' => false, 'message' => 'Password could not be updated. No row was changed.']);
            exit();
        }
        
        // Log activity (optional)
        try {
            $activity_stmt = $pdo->prepare("INSERT INTO admin_activity_log_log (admin_id, action, created_at) VALUES (?, ?, NOW())");
            $activity_stmt->execute([$admin_id, "Changed password"]);
        } catch (Exception $logErr) {
            error_log("Activity log skipped: " . $logErr->getMessage());
        }
        
        echo json_encode(['success' => true, 'message' => 'Password changed successfully']);
    } catch (Exception $e) {
        error_log("Change password error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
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
    
    $admin_id = resolveAdminId($pdo, $auth);
    if ($admin_id === null) {
        echo json_encode(['success' => false, 'message' => 'Admin not found']);
        exit();
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!$data) {
        echo json_encode(['success' => false, 'message' => 'No data received']);
        exit();
    }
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
        $activity_sql = "INSERT INTO admin_activity_log (admin_id, action, created_at) 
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

// Get security settings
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

// Check specific permission
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] === 'checkPermission') {
    $auth = checkAdminAuth();
    if (!$auth['success']) {
        echo json_encode($auth);
        exit();
    }
    
    $permission = $_GET['permission'] ?? '';
    $admin_id = $auth['user']['user_id'];
    
    if (empty($permission)) {
        echo json_encode(['success' => false, 'message' => 'Permission name is required']);
        exit();
    }
    
    try {
        $sql = "SELECT permissions, role FROM admin WHERE admin_id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$admin_id]);
        $admin = $stmt->fetch();
        
        if ($admin) {
            $permissions = [];
            if ($admin['permissions']) {
                $permissions = json_decode($admin['permissions'], true);
            } else {
                $permissions = getDefaultPermissionsForRole($admin['role']);
            }
            
            $hasPermission = false;
            
            // Super admin has all permissions
            if ($admin['role'] === 'super_admin') {
                $hasPermission = true;
            } elseif (isset($permissions[$permission])) {
                $hasPermission = $permissions[$permission];
            }
            
            echo json_encode([
                'success' => true,
                'hasPermission' => $hasPermission,
                'permission' => $permission
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Admin not found']);
        }
    } catch (Exception $e) {
        error_log("Check permission error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Database error']);
    }
    exit();
}

// Default response
echo json_encode(['success' => false, 'message' => 'Invalid request']);

// Close database connection
$pdo = null;
?>