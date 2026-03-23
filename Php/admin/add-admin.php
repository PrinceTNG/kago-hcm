<?php
// Use site-wide cookie path so session works across all pages
session_set_cookie_params(['path' => '/', 'lifetime' => 0]);
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

// Initialize response
$response = [
    'success' => false,
    'message' => '',
    'data' => []
];

try {
    $database = new Database();
    $pdo = $database->getConnection();
    
    // Get action from request
    $action = $_POST['action'] ?? $_GET['action'] ?? '';

    // REMOVED CSRF CHECK HERE - No validation for POST requests
    // You can keep session start for other purposes if needed

    if ($action === 'verify_key') {
        // Verify super admin key
        $superKey = $_POST['super_key'] ?? '';
        
        if (empty($superKey)) {
            $response['message'] = 'Super admin key is required';
            echo json_encode($response);
            exit;
        }
        
        // Check if key exists and is active
        $stmt = $pdo->prepare("
            SELECT sk.key_id, sk.created_by, sk.is_active,
                   a.full_name, a.email, a.role
            FROM admin_super_keys sk
            LEFT JOIN admin a ON sk.created_by = a.admin_id
            WHERE sk.super_key = ? AND sk.is_active = 1
        ");
        $stmt->execute([$superKey]);
        $keyData = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($keyData) {
            // DEBUG: Check what role we're getting
            error_log("Key creator role: " . $keyData['role']);
            
            // Check if creator is super_admin (with underscore as in your database)
            if ($keyData['role'] !== 'super_admin') {
                $response['message'] = 'Key creator role is: ' . $keyData['role'] . ' (expected: super_admin)';
                error_log("Key creator is not super_admin. Role found: " . $keyData['role']);
            } else {
                $response['success'] = true;
                $response['message'] = 'Key verified successfully';
                $response['data'] = [
                    'verified' => true,
                    'created_by' => $keyData['created_by'],
                    'creator_name' => $keyData['full_name'],
                    'creator_email' => $keyData['email']
                    // REMOVED: 'csrf_token' => generateCSRFToken()
                ];
            }
        } else {
            $response['message'] = 'Invalid or inactive super admin key';
        }
        
    } elseif ($action === 'check_email') {
        // Check if email exists
        $email = $_POST['email'] ?? '';
        
        if (empty($email)) {
            $response['message'] = 'Email is required';
            echo json_encode($response);
            exit;
        }
        
        // Validate email format
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $response['message'] = 'Invalid email format';
            echo json_encode($response);
            exit;
        }
        
        $stmt = $pdo->prepare("SELECT admin_id FROM admin WHERE email = ?");
        $stmt->execute([$email]);
        
        $response['success'] = true;
        $response['data']['exists'] = $stmt->fetch() !== false;
        
    } elseif ($action === 'create_admin') {
        // Create new admin
        error_log("Create admin action triggered");
        error_log("POST data: " . json_encode($_POST));
        
        $superKey = $_POST['super_key'] ?? '';
        $adminData = [
            'full_name' => trim($_POST['full_name'] ?? ''),
            'email' => trim($_POST['email'] ?? ''),
            'phone_number' => trim($_POST['phone_number'] ?? ''),
            'department' => $_POST['department'] ?? '',
            'role' => $_POST['role'] ?? 'hr_admin',
            'access_schedule' => $_POST['access_schedule'] ?? '24_7',
            'start_date' => $_POST['start_date'] ?? date('Y-m-d'),
            'password' => $_POST['password'] ?? '',
            'confirm_password' => $_POST['confirm_password'] ?? ''
        ];
        
        // Validate required fields
        $required = ['full_name', 'email', 'password', 'confirm_password'];
        foreach ($required as $field) {
            if (empty($adminData[$field])) {
                throw new Exception("{$field} is required");
            }
        }
        
        // Validate email
        if (!filter_var($adminData['email'], FILTER_VALIDATE_EMAIL)) {
            throw new Exception("Invalid email address");
        }
        
        // Check password match
        if ($adminData['password'] !== $adminData['confirm_password']) {
            throw new Exception("Passwords do not match");
        }
        
        // Check password strength
        if (strlen($adminData['password']) < 8) {
            throw new Exception("Password must be at least 8 characters long");
        }
        
        // Verify super key first
        $stmt = $pdo->prepare("
            SELECT created_by FROM admin_super_keys 
            WHERE super_key = ? AND is_active = 1
        ");
        $stmt->execute([$superKey]);
        $keyInfo = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$keyInfo) {
            throw new Exception("Invalid or inactive super admin key");
        }
        
        $createdBy = $keyInfo['created_by'];
        
        // Check if email already exists
        $stmt = $pdo->prepare("SELECT admin_id FROM admin WHERE email = ?");
        $stmt->execute([$adminData['email']]);
        if ($stmt->fetch()) {
            throw new Exception("Email already exists");
        }
        
        // Hash password
        $passwordHash = password_hash($adminData['password'], PASSWORD_DEFAULT);
        
        // Prepare permissions - handle both JSON string and array
        if (isset($_POST['permissions'])) {
            if (is_string($_POST['permissions'])) {
                $permissions = json_decode($_POST['permissions'], true);
            } else {
                $permissions = $_POST['permissions'];
            }
        } else {
            $permissions = [];
        }
        $permissionsJson = json_encode($permissions);
        
        // Start transaction
        $pdo->beginTransaction();
        
        try {
            // Insert admin
            $stmt = $pdo->prepare("
                INSERT INTO admin (
                    full_name, email, password_hash, phone_number,
                    department, role, permissions, access_schedule,
                    start_date, status, created_by, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'active', ?, NOW())
            ");
            
            $stmt->execute([
                $adminData['full_name'],
                $adminData['email'],
                $passwordHash,
                $adminData['phone_number'],
                $adminData['department'],
                $adminData['role'],
                $permissionsJson,
                $adminData['access_schedule'],
                $adminData['start_date'],
                $createdBy
            ]);
            
            $adminId = $pdo->lastInsertId();
            
            // Commit transaction first (so admin is created even if logging fails)
            $pdo->commit();
            
            // Log the action (optional - table may not exist)
            try {
                $logStmt = $pdo->prepare("
                    INSERT INTO admin_activity_log (
                        admin_id, action, description, created_at
                    ) VALUES (?, 'create_admin', ?, NOW())
                ");
                
                $description = "Created new admin: {$adminData['full_name']} ({$adminData['email']})";
                $logStmt->execute([$createdBy, $description]);
            } catch (Exception $logErr) {
                error_log("Activity log skipped (table may not exist): " . $logErr->getMessage());
            }
            
            // Generate welcome email template
            $welcomeEmail = generateWelcomeEmail($adminData['full_name'], $adminData['email']);
            
            $response['success'] = true;
            $response['message'] = 'Admin created successfully';
            $response['data'] = [
                'admin_id' => $adminId,
                'email' => $adminData['email'],
                'name' => $adminData['full_name'],
                'role' => $adminData['role'],
                'welcome_email' => $welcomeEmail
            ];
            
        } catch (Exception $e) {
            $pdo->rollBack();
            throw $e;
        }
        
    } elseif ($action === 'get_departments') {
        // Get list of departments
        $stmt = $pdo->prepare("SELECT DISTINCT department FROM admin WHERE department IS NOT NULL ORDER BY department");
        $stmt->execute();
        $departments = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        $response['success'] = true;
        $response['data']['departments'] = $departments;
        
    } elseif ($action === 'get_roles') {
        // Get available roles
        $roles = [
            ['value' => 'super_admin', 'label' => 'Super Administrator', 'description' => 'Full system access and control'],
            ['value' => 'hr_admin', 'label' => 'HR Administrator', 'description' => 'Manage employees, leave, and evaluations'],
            ['value' => 'payroll_admin', 'label' => 'Payroll Administrator', 'description' => 'Manage payroll and employee salaries'],
            ['value' => 'viewer', 'label' => 'Viewer', 'description' => 'Read-only access to employee data']
        ];
        
        $response['success'] = true;
        $response['data']['roles'] = $roles;
        
    } elseif ($action === 'get_permissions') {
        // Get available permissions
        $permissions = [
            ['value' => 'manage_employees', 'label' => 'Manage Employees', 'description' => 'Create, edit, view, and delete employee records'],
            ['value' => 'manage_admins', 'label' => 'Manage Admins', 'description' => 'Create and manage administrator accounts'],
            ['value' => 'manage_payroll', 'label' => 'Manage Payroll', 'description' => 'Process payroll and manage salaries'],
            ['value' => 'manage_assets', 'label' => 'Manage Assets', 'description' => 'Track and assign company assets'],
            ['value' => 'manage_leave', 'label' => 'Manage Leave', 'description' => 'Approve/reject leave requests'],
            ['value' => 'manage_evaluation', 'label' => 'Manage Evaluations', 'description' => 'Create and manage performance evaluations'],
            ['value' => 'manage_settings', 'label' => 'Manage Settings', 'description' => 'Configure system settings']
        ];
        
        $response['success'] = true;
        $response['data']['permissions'] = $permissions;
        
    } elseif ($action === 'generate_key') {
        // Generate a new super admin key (for super admins only)
        error_log("=== Generate Key Action Started ===");
        error_log("Session data: " . json_encode($_SESSION));
        
        // Check if user is logged in (support multiple session formats)
        $adminId = null;
        $email = null;
        
        // Try different session formats
        if (isset($_SESSION['admin_id']) && $_SESSION['admin_id'] != '0') {
            $adminId = $_SESSION['admin_id'];
        } elseif (isset($_SESSION['user_id']) && $_SESSION['user_id'] != '0') {
            $adminId = $_SESSION['user_id'];
        } elseif (isset($_SESSION['user_data']['user_id']) && $_SESSION['user_data']['user_id'] != '0') {
            $adminId = $_SESSION['user_data']['user_id'];
        }
        
        // Fallback to email lookup
        if (empty($adminId) || $adminId === '0') {
            $email = $_SESSION['email'] ?? $_SESSION['user_data']['email'] ?? '';
            if ($email) {
                $stmt = $pdo->prepare("SELECT admin_id, role FROM admin WHERE email = ? AND status = 'active' LIMIT 1");
                $stmt->execute([$email]);
                $admin = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($admin) {
                    $adminId = $admin['admin_id'];
                    // Fix session
                    $_SESSION['admin_id'] = $adminId;
                    $_SESSION['user_id'] = $adminId;
                    error_log("Resolved admin_id from email: " . $adminId);
                }
            }
        }
        
        if (empty($adminId)) {
            error_log("No admin_id found in session");
            $response['message'] = 'Unauthorized access. Please login first. Session: ' . json_encode([
                'has_admin_id' => isset($_SESSION['admin_id']),
                'has_user_id' => isset($_SESSION['user_id']),
                'has_email' => isset($_SESSION['email'])
            ]);
            echo json_encode($response);
            exit;
        }
        
        error_log("Using admin_id: " . $adminId);
        
        // Check if this admin is a super_admin
        $stmt = $pdo->prepare("SELECT role FROM admin WHERE admin_id = ?");
        $stmt->execute([$adminId]);
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);
        
        error_log("Admin role: " . ($admin['role'] ?? 'NOT FOUND'));
        
        if (!$admin || $admin['role'] !== 'super_admin') {
            $response['message'] = 'Only super admins can generate keys. Your role: ' . ($admin['role'] ?? 'unknown');
            echo json_encode($response);
            exit;
        }
        
        $expiresIn = $_POST['expires_in'] ?? 30; // Default 30 days
        
        // Generate random key
        $superKey = bin2hex(random_bytes(16));
        $expiresAt = date('Y-m-d H:i:s', strtotime("+{$expiresIn} days"));
        
        // Check which columns exist
        try {
            $columns = $pdo->query("SHOW COLUMNS FROM admin_super_keys")->fetchAll(PDO::FETCH_COLUMN);
            $hasExpiresAt = in_array('expires_at', $columns);
            $hasIsActive = in_array('is_active', $columns);
            
            // Build INSERT based on available columns
            $cols = ['super_key', 'created_by', 'created_at'];
            $vals = [$superKey, $adminId];
            $placeholders = '?, ?, NOW()';
            
            if ($hasExpiresAt) {
                $cols[] = 'expires_at';
                $vals[] = $expiresAt;
                $placeholders .= ', ?';
            } else {
                $expiresAt = null;
            }
            
            if ($hasIsActive) {
                $cols[] = 'is_active';
                $vals[] = 1;
                $placeholders .= ', ?';
            }
            
            $colsList = implode(', ', $cols);
            $stmt = $pdo->prepare("INSERT INTO admin_super_keys ($colsList) VALUES ($placeholders)");
            $stmt->execute($vals);
            
        } catch (Exception $e) {
            error_log("Key generation error: " . $e->getMessage());
            // Fallback to minimal insert
            try {
                $stmt = $pdo->prepare("INSERT INTO admin_super_keys (super_key, created_by, created_at) VALUES (?, ?, NOW())");
                $stmt->execute([$superKey, $adminId]);
                $expiresAt = null;
            } catch (Exception $fallbackErr) {
                throw new Exception("Failed to generate key: " . $fallbackErr->getMessage());
            }
        }
        
        $response['success'] = true;
        $response['message'] = 'Super admin key generated successfully';
        $response['data'] = [
            'key' => $superKey,
            'expires_at' => $expiresAt
        ];
        
    } else {
        $response['message'] = 'Invalid action';
    }
    
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
    error_log("Admin Creation Error: " . $e->getMessage());
}

echo json_encode($response);

// Helper function to generate welcome email content
function generateWelcomeEmail($name, $email) {
    $date = date('F j, Y');
    
    return <<<EMAIL
Subject: Welcome to Kago HC Admin Portal

Dear {$name},

Your administrator account has been successfully created.

Account Details:
- Email: {$email}
- Login URL: https://https://demohc.kago.digital/
- Created On: {$date}

For security reasons, you will be required to change your password upon first login.

If you have any questions or need assistance, please contact the system administrator.

Best regards,
Kago HC System Administrator
EMAIL;
}
?>