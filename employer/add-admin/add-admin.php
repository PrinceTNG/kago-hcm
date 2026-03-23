<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

// Initialize response
$response = [
    'success' => false,
    'message' => '',
    'data' => []
];

try {
    // Enable error reporting for debugging (remove in production)
    error_reporting(E_ALL);
    ini_set('display_errors', 0);
    
    $database = new Database();
    $pdo = $database->getConnection();
    
    // Get action from request
    $action = $_POST['action'] ?? $_GET['action'] ?? '';
    
    // Log the action for debugging
    error_log("Admin Action: " . $action);

    if ($action === 'verify_key') {
        // Verify super admin key
        $superKey = trim($_POST['super_key'] ?? '');
        
        if (empty($superKey)) {
            throw new Exception('Super admin key is required');
        }
        
        // Check if super_keys table exists
        $tableExists = $pdo->query("SHOW TABLES LIKE 'admin_super_keys'")->rowCount() > 0;
        
        if (!$tableExists) {
            // Create the table if it doesn't exist
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS admin_super_keys (
                    key_id INT AUTO_INCREMENT PRIMARY KEY,
                    super_key VARCHAR(64) NOT NULL UNIQUE,
                    created_by INT,
                    is_active BOOLEAN DEFAULT TRUE,
                    expires_at DATETIME,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    INDEX idx_super_key (super_key),
                    INDEX idx_created_by (created_by),
                    FOREIGN KEY (created_by) REFERENCES admin(admin_id) ON DELETE SET NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        }
        
        // Check if key exists and is active
        $stmt = $pdo->prepare("
            SELECT sk.key_id, sk.created_by, sk.is_active, sk.expires_at,
                   a.full_name, a.email, a.role, a.permissions
            FROM admin_super_keys sk
            LEFT JOIN admin a ON sk.created_by = a.admin_id
            WHERE sk.super_key = ? AND sk.is_active = 1
        ");
        $stmt->execute([$superKey]);
        $keyData = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$keyData) {
            throw new Exception('Invalid or inactive super admin key');
        }
        
        // Check if key has expired
        if ($keyData['expires_at']) {
            $expiresAt = new DateTime($keyData['expires_at']);
            $now = new DateTime();
            if ($expiresAt < $now) {
                throw new Exception('Super admin key has expired');
            }
        }
        
        // Check if creator has permission
        $canVerify = false;
        if ($keyData['role'] === 'super_admin') {
            $canVerify = true;
        } else if (!empty($keyData['permissions'])) {
            $permissions = json_decode($keyData['permissions'], true);
            if (is_array($permissions) && isset($permissions['manage_admins']) && $permissions['manage_admins']) {
                $canVerify = true;
            }
        }
        
        if (!$canVerify) {
            throw new Exception('Key creator does not have permission to create admins');
        }
        
        $response['success'] = true;
        $response['message'] = 'Key verified successfully';
        $response['data'] = [
            'verified' => true,
            'created_by' => $keyData['created_by'],
            'creator_name' => $keyData['full_name'],
            'creator_email' => $keyData['email']
        ];
        
    } elseif ($action === 'check_email') {
        // Check if email exists
        $email = trim($_POST['email'] ?? '');
        
        if (empty($email)) {
            throw new Exception('Email is required');
        }
        
        // Validate email format
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Invalid email format');
        }
        
        $stmt = $pdo->prepare("SELECT admin_id FROM admin WHERE email = ? AND status != 'deleted'");
        $stmt->execute([$email]);
        
        $response['success'] = true;
        $response['data']['exists'] = $stmt->fetch() !== false;
        
    } elseif ($action === 'create_admin') {
        // Create new admin
        $superKey = trim($_POST['super_key'] ?? '');
        
        // Validate super key first
        $stmt = $pdo->prepare("
            SELECT created_by FROM admin_super_keys 
            WHERE super_key = ? AND is_active = 1 
            AND (expires_at IS NULL OR expires_at > NOW())
        ");
        $stmt->execute([$superKey]);
        $keyInfo = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$keyInfo) {
            throw new Exception('Invalid, expired, or inactive super admin key');
        }
        
        $createdBy = $keyInfo['created_by'];
        
        // Validate and sanitize input
        $adminData = [
            'full_name' => trim($_POST['full_name'] ?? ''),
            'email' => trim($_POST['email'] ?? ''),
            'phone_number' => trim($_POST['phone_number'] ?? ''),
            'department' => $_POST['department'] ?? null,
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
                throw new Exception(ucfirst(str_replace('_', ' ', $field)) . ' is required');
            }
        }
        
        // Validate email
        if (!filter_var($adminData['email'], FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Invalid email address');
        }
        
        // Check email availability
        $stmt = $pdo->prepare("SELECT admin_id FROM admin WHERE email = ? AND status != 'deleted'");
        $stmt->execute([$adminData['email']]);
        if ($stmt->fetch()) {
            throw new Exception('Email already exists in the system');
        }
        
        // Validate phone number if provided
        if (!empty($adminData['phone_number'])) {
            $cleanPhone = preg_replace('/[^\d\+]/', '', $adminData['phone_number']);
            if (!preg_match('/^[\+]?[1-9][\d]{0,15}$/', $cleanPhone)) {
                throw new Exception('Invalid phone number format');
            }
        }
        
        // Check password match
        if ($adminData['password'] !== $adminData['confirm_password']) {
            throw new Exception('Passwords do not match');
        }
        
        // Validate password strength
        $passwordError = validatePasswordStrength($adminData['password']);
        if ($passwordError) {
            throw new Exception($passwordError);
        }
        
        // Validate role
        $validRoles = ['super_admin', 'hr_admin', 'payroll_admin', 'viewer'];
        if (!in_array($adminData['role'], $validRoles)) {
            throw new Exception('Invalid role specified');
        }
        
        // Validate access schedule
        $validSchedules = ['24_7', 'business_hours', 'custom'];
        if (!in_array($adminData['access_schedule'], $validSchedules)) {
            throw new Exception('Invalid access schedule');
        }
        
        // Validate start date
        if (!empty($adminData['start_date'])) {
            $date = DateTime::createFromFormat('Y-m-d', $adminData['start_date']);
            if (!$date || $date->format('Y-m-d') !== $adminData['start_date']) {
                throw new Exception('Invalid start date format');
            }
        }
        
        // Prepare permissions
        $permissions = [];
        if (isset($_POST['permissions'])) {
            $permissionsInput = $_POST['permissions'];
            if (is_string($permissionsInput)) {
                $permissions = json_decode($permissionsInput, true);
            } else if (is_array($permissionsInput)) {
                $permissions = $permissionsInput;
            }
        }
        
        // Validate permissions based on role
        $permissions = validateRolePermissions($adminData['role'], $permissions);
        $permissionsJson = json_encode($permissions);
        
        // Hash password
        $passwordHash = password_hash($adminData['password'], PASSWORD_DEFAULT);
        
        // Start transaction
        $pdo->beginTransaction();
        
        try {
            // Insert admin
            $stmt = $pdo->prepare("
                INSERT INTO admin (
                    full_name, email, password_hash, phone_number,
                    department, role, permissions, access_schedule,
                    start_date, status, created_by, created_at, updated_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?, NOW(), NOW())
            ");
            
            $stmt->execute([
                $adminData['full_name'],
                $adminData['email'],
                $passwordHash,
                $adminData['phone_number'] ?: null,
                $adminData['department'] ?: null,
                $adminData['role'],
                $permissionsJson,
                $adminData['access_schedule'],
                $adminData['start_date'] ?: null,
                $createdBy
            ]);
            
            $adminId = $pdo->lastInsertId();
            
            // Create audit log
            logAdminActivity(
                $pdo,
                $createdBy,
                'create_admin',
                "Created new admin: {$adminData['full_name']} ({$adminData['email']}) with role: {$adminData['role']}",
                $_SERVER['REMOTE_ADDR'] ?? 'Unknown',
                $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'
            );
            
            // Generate welcome email
            $welcomeEmail = generateWelcomeEmail($adminData['full_name'], $adminData['email'], $adminData['role']);
            
            // Generate verification token for email
            $verificationToken = bin2hex(random_bytes(32));
            $verificationExpires = date('Y-m-d H:i:s', strtotime('+24 hours'));
            
            // Update admin with verification token
            $updateStmt = $pdo->prepare("
                UPDATE admin SET 
                    verification_token = ?,
                    verification_token_expires_at = ?,
                    updated_at = NOW()
                WHERE admin_id = ?
            ");
            $updateStmt->execute([$verificationToken, $verificationExpires, $adminId]);
            
            // Commit transaction
            $pdo->commit();
            
            $response['success'] = true;
            $response['message'] = 'Admin created successfully';
            $response['data'] = [
                'admin_id' => $adminId,
                'email' => $adminData['email'],
                'name' => $adminData['full_name'],
                'role' => $adminData['role'],
                'permissions' => $permissions,
                'verification_token' => $verificationToken,
                'welcome_email' => $welcomeEmail
            ];
            
        } catch (Exception $e) {
            $pdo->rollBack();
            throw $e;
        }
        
    } elseif ($action === 'get_departments') {
        // Get list of departments
        $stmt = $pdo->prepare("
            SELECT DISTINCT department 
            FROM admin 
            WHERE department IS NOT NULL 
            AND department != '' 
            AND status != 'deleted'
            ORDER BY department
        ");
        $stmt->execute();
        $departments = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        $response['success'] = true;
        $response['data']['departments'] = $departments;
        
    } elseif ($action === 'get_roles') {
        // Get available roles
        $response['success'] = true;
        $response['data']['roles'] = [
            ['value' => 'super_admin', 'label' => 'Super Administrator', 'description' => 'Full system access'],
            ['value' => 'hr_admin', 'label' => 'HR Administrator', 'description' => 'Manage employees and HR functions'],
            ['value' => 'payroll_admin', 'label' => 'Payroll Administrator', 'description' => 'Process payroll and manage salaries'],
            ['value' => 'viewer', 'label' => 'Viewer', 'description' => 'Read-only access']
        ];
        
    } elseif ($action === 'get_permissions') {
        // Get all available permissions
        $response['success'] = true;
        $response['data']['permissions'] = [
            [
                'value' => 'manage_employees',
                'label' => 'Manage Employees',
                'description' => 'Create, edit, and manage employee records',
                'category' => 'hr'
            ],
            [
                'value' => 'manage_admins',
                'label' => 'Manage Admins',
                'description' => 'Create and manage administrator accounts',
                'category' => 'admin'
            ],
            [
                'value' => 'manage_payroll',
                'label' => 'Manage Payroll',
                'description' => 'Process payroll and manage salary data',
                'category' => 'finance'
            ],
            [
                'value' => 'manage_assets',
                'label' => 'Manage Assets',
                'description' => 'Track and manage company assets',
                'category' => 'operations'
            ],
            [
                'value' => 'manage_leave',
                'label' => 'Manage Leave',
                'description' => 'Approve and manage leave requests',
                'category' => 'hr'
            ],
            [
                'value' => 'manage_evaluation',
                'label' => 'Manage Evaluation',
                'description' => 'Create and manage employee evaluations',
                'category' => 'hr'
            ],
            [
                'value' => 'manage_settings',
                'label' => 'Manage Settings',
                'description' => 'Configure system settings and preferences',
                'category' => 'admin'
            ]
        ];
        
    } elseif ($action === 'generate_key') {
        // Verify admin session
        if (!isset($_SESSION['admin_id'])) {
            throw new Exception('Unauthorized access. Please login first.');
        }
        
        $adminId = $_SESSION['admin_id'];
        
        // Check admin permissions
        $stmt = $pdo->prepare("SELECT role, permissions FROM admin WHERE admin_id = ? AND status = 'active'");
        $stmt->execute([$adminId]);
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$admin) {
            throw new Exception('Admin account not found or inactive');
        }
        
        $canGenerateKey = false;
        
        if ($admin['role'] === 'super_admin') {
            $canGenerateKey = true;
        } else if (!empty($admin['permissions'])) {
            $permissions = json_decode($admin['permissions'], true);
            if (is_array($permissions) && isset($permissions['manage_admins']) && $permissions['manage_admins']) {
                $canGenerateKey = true;
            }
        }
        
        if (!$canGenerateKey) {
            throw new Exception('Only super admins or admins with manage_admins permission can generate keys');
        }
        
        // Generate key
        $superKey = bin2hex(random_bytes(32));
        $expiresIn = $_POST['expires_in'] ?? 30;
        $expiresIn = min(max(1, intval($expiresIn)), 365);
        $expiresAt = date('Y-m-d H:i:s', strtotime("+{$expiresIn} days"));
        
        // Insert key
        $stmt = $pdo->prepare("
            INSERT INTO admin_super_keys (super_key, created_by, expires_at, created_at, is_active) 
            VALUES (?, ?, ?, NOW(), 1)
        ");
        $stmt->execute([$superKey, $adminId, $expiresAt]);
        
        // Log the action
        logAdminActivity(
            $pdo,
            $adminId,
            'generate_key',
            "Generated super admin key (expires in {$expiresIn} days)",
            $_SERVER['REMOTE_ADDR'] ?? 'Unknown',
            $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'
        );
        
        $response['success'] = true;
        $response['message'] = 'Super admin key generated successfully';
        $response['data'] = [
            'key' => $superKey,
            'expires_at' => $expiresAt,
            'expires_in_days' => $expiresIn,
            'created_by' => $adminId
        ];
        
    } else {
        throw new Exception('Invalid action requested');
    }
    
} catch (PDOException $e) {
    $response['message'] = 'Database error occurred. Please try again.';
    error_log("PDO Error: " . $e->getMessage());
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
    error_log("Error: " . $e->getMessage());
} finally {
    // Ensure response is sent
    echo json_encode($response);
    exit;
}

// Helper function to validate password strength
function validatePasswordStrength($password) {
    if (strlen($password) < 8) {
        return 'Password must be at least 8 characters long';
    }
    
    if (!preg_match('/[A-Z]/', $password)) {
        return 'Password must contain at least one uppercase letter';
    }
    
    if (!preg_match('/[a-z]/', $password)) {
        return 'Password must contain at least one lowercase letter';
    }
    
    if (!preg_match('/[0-9]/', $password)) {
        return 'Password must contain at least one number';
    }
    
    if (!preg_match('/[^A-Za-z0-9]/', $password)) {
        return 'Password must contain at least one special character';
    }
    
    return null;
}

// Helper function to validate permissions based on role
function validateRolePermissions($role, $permissions) {
    if (!is_array($permissions)) {
        $permissions = [];
    }
    
    // Define valid permissions
    $validPermissions = [
        'manage_employees',
        'manage_admins',
        'manage_payroll',
        'manage_assets',
        'manage_leave',
        'manage_evaluation',
        'manage_settings'
    ];
    
    // Filter out invalid permissions
    $permissions = array_intersect($permissions, $validPermissions);
    
    // Role-specific restrictions
    switch ($role) {
        case 'super_admin':
            // Super admin gets all permissions
            $permissions = $validPermissions;
            break;
            
        case 'hr_admin':
            // HR admin cannot manage other admins or settings
            $permissions = array_diff($permissions, ['manage_admins', 'manage_settings']);
            // Add default HR permissions
            if (!in_array('manage_employees', $permissions)) {
                $permissions[] = 'manage_employees';
            }
            if (!in_array('manage_leave', $permissions)) {
                $permissions[] = 'manage_leave';
            }
            break;
            
        case 'payroll_admin':
            // Payroll admin cannot manage admins or settings
            $permissions = array_diff($permissions, ['manage_admins', 'manage_settings']);
            // Add default payroll permission
            if (!in_array('manage_payroll', $permissions)) {
                $permissions[] = 'manage_payroll';
            }
            break;
            
        case 'viewer':
            // Viewer has no management permissions
            $permissions = [];
            break;
    }
    
    return array_values(array_unique($permissions));
}

// Helper function to log admin activity
function logAdminActivity($pdo, $adminId, $action, $description, $ipAddress, $userAgent) {
    try {
        // Check if admin_activity_log table exists
        $tableExists = $pdo->query("SHOW TABLES LIKE 'admin_activity_log'")->rowCount() > 0;
        
        if (!$tableExists) {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS admin_activity_log (
                    log_id INT AUTO_INCREMENT PRIMARY KEY,
                    admin_id INT,
                    action VARCHAR(50) NOT NULL,
                    description TEXT,
                    ip_address VARCHAR(45),
                    user_agent TEXT,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    INDEX idx_admin_id (admin_id),
                    INDEX idx_action (action),
                    INDEX idx_created_at (created_at),
                    FOREIGN KEY (admin_id) REFERENCES admin(admin_id) ON DELETE SET NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        }
        
        $stmt = $pdo->prepare("
            INSERT INTO admin_activity_log (admin_id, action, description, ip_address, user_agent, created_at)
            VALUES (?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([$adminId, $action, $description, $ipAddress, $userAgent]);
    } catch (Exception $e) {
        error_log("Failed to log activity: " . $e->getMessage());
    }
}

// Helper function to generate welcome email content
function generateWelcomeEmail($name, $email, $role) {
    $date = date('F j, Y');
    $roleName = ucwords(str_replace('_', ' ', $role));
    
    $emailTemplate = <<<EMAIL
Subject: Welcome to Kago HC Admin Portal

Dear {$name},

Your administrator account has been successfully created with the following details:

Account Information:
- Email Address: {$email}
- User Role: {$roleName}
- Account Status: Pending (requires email verification)
- Created Date: {$date}

Next Steps:
1. Check your email for the verification link
2. Click the verification link to activate your account
3. Login to the portal at: https://demohc.kago.digital/
4. Change your password on first login

Important Notes:
- You must verify your email within 24 hours
- For security, you'll be prompted to change your password on first login
- Keep your login credentials secure and confidential

If you encounter any issues or have questions, please contact:
- System Administrator: admin@kagohc.tng
- IT Support: support@kagohc.tng

Best regards,
Kago HC System Administration Team
Kago HC - TNG Solutions
EMAIL;

    return $emailTemplate;
}
?>