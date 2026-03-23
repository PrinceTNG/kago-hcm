<?php
// login.php - CORRECTED VERSION (No Remember Me)
// Use site-wide cookie path so session works on employer/admin-profile and other subpaths
session_set_cookie_params(['path' => '/', 'lifetime' => 0]);
session_start();

// Enable all errors for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

// Log file for debugging
$logFile = __DIR__ . '/login_debug.log';
function logDebug($message) {
    global $logFile;
    $logMessage = "[" . date('Y-m-d H:i:s') . "] " . $message . "\n";
    file_put_contents($logFile, $logMessage, FILE_APPEND);
    error_log($message); // Also log to PHP error log
}

// Log the start of the request
logDebug("=== Login Request Started ===");
logDebug("Request Method: " . $_SERVER['REQUEST_METHOD']);
logDebug("Request URI: " . $_SERVER['REQUEST_URI']);
logDebug("Session ID: " . session_id());
logDebug("Session Status: " . session_status());

// Set headers
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    logDebug("OPTIONS preflight request handled");
    http_response_code(200);
    exit();
}

// Database configuration - UPDATE THESE FOR YOUR ENVIRONMENT
$host = 'localhost';
$dbname = 'humancapital2';
$username = 'root';
$password = '';

// Test database connection
try {
    logDebug("Attempting database connection...");
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    logDebug("Database connection successful");
    
    // Check if tables exist
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    logDebug("Available tables: " . implode(', ', $tables));
    
} catch (PDOException $e) {
    $errorMsg = "Database connection failed: " . $e->getMessage();
    logDebug($errorMsg);
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => 'Database connection failed. Please try again later.',
        'debug' => $errorMsg
    ], JSON_PRETTY_PRINT);
    exit();
}

/**
 * SIMPLE LOGIN FUNCTION
 * Handles both admin and employee login
 */
function simpleLogin($pdo, $identifier, $password) {
    logDebug("Login attempt with identifier: $identifier");
    
    if (empty($identifier) || empty($password)) {
        return ['success' => false, 'message' => 'Email/ID and password are required'];
    }
    
    // Try admin login first (email only)
    $isEmail = filter_var($identifier, FILTER_VALIDATE_EMAIL);
    
    if ($isEmail) {
        logDebug("Identifier appears to be an email, trying admin login");
        try {
            $sql = "SELECT admin_id, full_name, email, password_hash, role, status 
                    FROM admin 
                    WHERE email = ? AND status = 'active'";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$identifier]);
            $user = $stmt->fetch();
            
            if ($user) {
                logDebug("Admin found: " . $user['email']);
                
                // Debug password verification
                logDebug("Stored hash: " . substr($user['password_hash'], 0, 20) . "...");
                logDebug("Input password: $password");
                
                if (password_verify($password, $user['password_hash'])) {
                    logDebug("Admin password verified successfully");
                    
                    // Update last login
                    $updateSql = "UPDATE admin SET last_login = NOW() WHERE admin_id = ?";
                    $updateStmt = $pdo->prepare($updateSql);
                    $updateStmt->execute([$user['admin_id']]);
                    
                    // Set session data
                    $_SESSION['user_id'] = $user['admin_id'];
                    $_SESSION['admin_id'] = $user['admin_id']; // for add-admin generate_key etc.
                    $_SESSION['user_type'] = 'admin';
                    $_SESSION['full_name'] = $user['full_name'];
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['role'] = $user['role'];
                    $_SESSION['logged_in'] = true;
                    $_SESSION['login_time'] = time();
                    
                    // Set session expiration to 8 hours
                    $_SESSION['expire_time'] = time() + (8 * 60 * 60); // 8 hours
                    
                    logDebug("Admin session created for user_id: " . $user['admin_id']);
                    
                    return [
                        'success' => true,
                        'message' => 'Admin login successful',
                        'user' => [
                            'user_id' => $user['admin_id'],
                            'full_name' => $user['full_name'],
                            'email' => $user['email'],
                            'user_type' => 'admin',
                            'role' => $user['role']
                        ],
                        'redirect_to' => 'employer/dashboard/dashboard.html'
                    ];
                } else {
                    logDebug("Admin password verification FAILED");
                }
            } else {
                logDebug("No admin found with email: $identifier");
            }
        } catch (Exception $e) {
            logDebug("Admin login error: " . $e->getMessage());
        }
    }
    
    // Try employee login (email, id_number, or employee_code)
    logDebug("Trying employee login...");
    try {
        // FIXED: Changed 'status' to 'employment_status' in both SELECT and WHERE clauses
        $sql = "SELECT employee_id, employee_code, full_name, email, password_hash, 
                      position, department, employment_status, id_number, phone
                FROM employees 
                WHERE (email = ? OR id_number = ? OR employee_code = ?) 
                AND employment_status = 'active'";
        
        logDebug("SQL query prepared for identifier: $identifier");
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$identifier, $identifier, $identifier]);
        $user = $stmt->fetch();
        
        if ($user) {
            logDebug("Employee found: " . $user['email'] . " (ID: " . $user['employee_id'] . ")");
            logDebug("Employment status: " . $user['employment_status']);
            logDebug("Stored hash: " . substr($user['password_hash'], 0, 20) . "...");
            
            // First, try password_verify
            if (password_verify($password, $user['password_hash'])) {
                logDebug("Employee password verified successfully via password_verify");
            } 
            // Fallback: if password is not hashed (for testing), try direct comparison
            else if ($password === $user['password_hash']) {
                logDebug("Employee password matched directly (unhashed)");
            }
            // Fallback: try default password
            else if ($password === 'password123' && password_verify($password, $user['password_hash'])) {
                logDebug("Employee password matched default password123");
            }
            else {
                logDebug("Employee password verification FAILED");
                logDebug("Input password: $password");
                return ['success' => false, 'message' => 'Invalid password for employee'];
            }
            
            // Update last login
            $updateSql = "UPDATE employees SET last_login = NOW() WHERE employee_id = ?";
            $updateStmt = $pdo->prepare($updateSql);
            $updateStmt->execute([$user['employee_id']]);
            
            // Set session data
            $_SESSION['user_id'] = $user['employee_id'];
            $_SESSION['employee_id'] = $user['employee_id'];
            $_SESSION['user_type'] = 'employee';
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['employee_code'] = $user['employee_code'];
            $_SESSION['position'] = $user['position'];
            $_SESSION['department'] = $user['department'];
            $_SESSION['logged_in'] = true;
            $_SESSION['login_time'] = time();
            
            // Set session expiration to 8 hours
            $_SESSION['expire_time'] = time() + (8 * 60 * 60); // 8 hours
            
            logDebug("Employee session created for user_id: " . $user['employee_id']);
            
            return [
                'success' => true,
                'message' => 'Employee login successful',
                'user' => [
                    'user_id' => $user['employee_id'],
                    'employee_code' => $user['employee_code'],
                    'full_name' => $user['full_name'],
                    'email' => $user['email'],
                    'user_type' => 'employee',
                    'position' => $user['position'],
                    'department' => $user['department'],
                    'phone' => $user['phone'],
                    'id_number' => $user['id_number']
                ],
                'redirect_to' => 'employee/dashboard/dashboard.html'
            ];
        } else {
            logDebug("No employee found with identifier: $identifier");
            
            // Check what's in the database for debugging
            $debugSql = "SELECT employee_id, email, employee_code, id_number, employment_status 
                         FROM employees 
                         WHERE email LIKE ? OR employee_code LIKE ? OR id_number LIKE ?
                         LIMIT 5";
            $debugStmt = $pdo->prepare($debugSql);
            $searchTerm = "%$identifier%";
            $debugStmt->execute([$searchTerm, $searchTerm, $searchTerm]);
            $sampleData = $debugStmt->fetchAll();
            logDebug("Search results for '$identifier': " . json_encode($sampleData));
            
            // Check if user exists but with wrong status
            $checkSql = "SELECT employee_id, email, employment_status 
                         FROM employees 
                         WHERE email = ? OR id_number = ? OR employee_code = ?";
            $checkStmt = $pdo->prepare($checkSql);
            $checkStmt->execute([$identifier, $identifier, $identifier]);
            $inactiveUser = $checkStmt->fetch();
            
            if ($inactiveUser) {
                logDebug("User exists but status is: " . $inactiveUser['employment_status']);
                return ['success' => false, 'message' => 'Account is not active. Current status: ' . $inactiveUser['employment_status']];
            }
        }
    } catch (Exception $e) {
        logDebug("Employee login error: " . $e->getMessage());
    }
    
    return ['success' => false, 'message' => 'Invalid login credentials. Please check your email/ID and password.'];
}

/**
 * Check if user is logged in
 */
function checkSession() {
    if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
        return false;
    }
    
    // Check session expiration
    if (isset($_SESSION['expire_time']) && time() > $_SESSION['expire_time']) {
        logDebug("Session expired for user_id: " . ($_SESSION['user_id'] ?? 'unknown'));
        session_destroy();
        return false;
    }
    
    // Update last activity
    $_SESSION['last_activity'] = time();
    return true;
}

/**
 * MAIN REQUEST HANDLER
 */
try {
    // Handle different actions
    if (isset($_GET['action'])) {
        $action = $_GET['action'];
        logDebug("Action requested: $action");
        
        switch ($action) {
            case 'check':
                if (checkSession()) {
                    $userData = [
                        'user_id' => $_SESSION['user_id'],
                        'user_type' => $_SESSION['user_type'],
                        'full_name' => $_SESSION['full_name'] ?? '',
                        'email' => $_SESSION['email'] ?? '',
                        'role' => $_SESSION['role'] ?? ''
                    ];
                    // Include employee-specific fields if available
                    if ($_SESSION['user_type'] === 'employee') {
                        $userData['employee_code'] = $_SESSION['employee_code'] ?? '';
                        $userData['position'] = $_SESSION['position'] ?? '';
                        $userData['department'] = $_SESSION['department'] ?? '';
                    }
                    $response = [
                        'success' => true,
                        'logged_in' => true,
                        'user' => $userData
                    ];
                    logDebug("Session check: User is logged in");
                } else {
                    $response = [
                        'success' => true,
                        'logged_in' => false,
                        'message' => 'Not logged in or session expired'
                    ];
                    logDebug("Session check: User is NOT logged in");
                }
                echo json_encode($response, JSON_PRETTY_PRINT);
                exit();
                
            case 'logout':
                logDebug("Logout requested for user_id: " . ($_SESSION['user_id'] ?? 'unknown'));
                session_destroy();
                echo json_encode([
                    'success' => true,
                    'message' => 'Logged out successfully'
                ], JSON_PRETTY_PRINT);
                exit();
                
            case 'debug':
                // Return debug information
                echo json_encode([
                    'success' => true,
                    'session' => $_SESSION,
                    'session_id' => session_id(),
                    'cookies' => $_COOKIE,
                    'server' => [
                        'REQUEST_METHOD' => $_SERVER['REQUEST_METHOD'],
                        'CONTENT_TYPE' => $_SERVER['CONTENT_TYPE'] ?? 'not set'
                    ]
                ], JSON_PRETTY_PRINT);
                exit();
                
            default:
                echo json_encode([
                    'success' => false,
                    'message' => 'Unknown action'
                ], JSON_PRETTY_PRINT);
                exit();
        }
    }
    
    // Handle login POST request
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        logDebug("Processing POST login request");
        
        // Get input data - support both JSON and form-encoded POST
        $rawInput = file_get_contents('php://input');
        logDebug("Raw input: $rawInput");
        logDebug("Content-Type: " . ($_SERVER['CONTENT_TYPE'] ?? 'not set'));
        
        $input = null;
        
        // First try $_POST (works for application/x-www-form-urlencoded)
        if (!empty($_POST)) {
            logDebug("Using \$_POST data");
            $input = $_POST;
        }
        // Then try JSON decode from raw input
        else if (!empty($rawInput)) {
            $input = json_decode($rawInput, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                logDebug("JSON decode error: " . json_last_error_msg());
                // Try parsing as URL-encoded string
                parse_str($rawInput, $parsed);
                if (!empty($parsed)) {
                    $input = $parsed;
                    logDebug("Parsed as URL-encoded");
                }
            } else {
                logDebug("Parsed as JSON");
            }
        }
        
        logDebug("Parsed input: " . json_encode($input));
        
        if (!$input) {
            echo json_encode([
                'success' => false,
                'message' => 'No login data received'
            ], JSON_PRETTY_PRINT);
            exit();
        }
        
        $identifier = trim($input['identifier'] ?? $input['email'] ?? '');
        $password = $input['password'] ?? '';
        
        logDebug("Login attempt - Identifier: '$identifier'");
        
        $result = simpleLogin($pdo, $identifier, $password);
        
        // Log the result
        if ($result['success']) {
            logDebug("Login SUCCESS for user: " . $result['user']['full_name']);
        } else {
            logDebug("Login FAILED: " . $result['message']);
        }
        
        echo json_encode($result, JSON_PRETTY_PRINT);
        exit();
    }
    
    // Handle GET request (show info)
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        echo json_encode([
            'success' => true,
            'message' => 'Login API is running',
            'endpoints' => [
                'POST /login.php' => 'Login with JSON {identifier, password}',
                'GET /login.php?action=check' => 'Check if user is logged in',
                'GET /login.php?action=logout' => 'Logout user',
                'GET /login.php?action=debug' => 'Debug session info'
            ],
            'session_status' => checkSession() ? 'active' : 'inactive',
            'timestamp' => date('Y-m-d H:i:s')
        ], JSON_PRETTY_PRINT);
        exit();
    }
    
} catch (Exception $e) {
    logDebug("Unhandled exception: " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'An unexpected error occurred',
        'error' => $e->getMessage()
    ], JSON_PRETTY_PRINT);
}

// If we reach here, it's an invalid request
logDebug("Invalid request reached end of script");
http_response_code(400);
echo json_encode([
    'success' => false,
    'message' => 'Invalid request',
    'timestamp' => date('Y-m-d H:i:s')
], JSON_PRETTY_PRINT);
?>