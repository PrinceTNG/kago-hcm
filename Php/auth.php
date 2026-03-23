<?php
// auth.php - Authentication script for Kago HC dashboard
session_start();

// Enable error logging (not display - it breaks JSON responses)
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Log file for debugging
$logFile = __DIR__ . '/auth_debug.log';
function logAuth($message) {
    global $logFile;
    $logMessage = "[" . date('Y-m-d H:i:s') . "] " . $message . "\n";
    file_put_contents($logFile, $logMessage, FILE_APPEND);
    error_log($message);
}

// Set headers
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Configuration
$loginPage = 'https://demohc.kago.digital/index.html';
$sessionTimeout = 3600; // 1 hour in seconds

/**
 * Check if user is authenticated
 */
function checkAuth() {
    global $sessionTimeout;
    
    logAuth("Checking authentication...");
    
    // Check if session variables exist
    if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
        logAuth("User not logged in (no session found)");
        return false;
    }
    
    // Check session expiration
    if (isset($_SESSION['login_time'])) {
        $elapsed = time() - $_SESSION['login_time'];
        
        if ($elapsed > $sessionTimeout) {
            logAuth("Session expired. Elapsed: {$elapsed}s, Timeout: {$sessionTimeout}s");
            destroySession();
            return false;
        }
        
        // Update last activity
        $_SESSION['last_activity'] = time();
    }
    
    // Check if user data exists
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type'])) {
        logAuth("User session data incomplete");
        return false;
    }
    
    logAuth("User authenticated: " . $_SESSION['user_id'] . " (" . $_SESSION['user_type'] . ")");
    return true;
}

/**
 * Destroy session and redirect to login
 */
function destroySession() {
    logAuth("Destroying session for user: " . ($_SESSION['user_id'] ?? 'unknown'));
    
    // Clear session data
    $_SESSION = array();
    
    // Destroy session cookie
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time() - 3600, '/');
    }
    
    // Destroy the session
    session_destroy();
}

/**
 * Redirect to login page
 */
function redirectToLogin() {
    global $loginPage;
    
    logAuth("Redirecting to login page: " . $loginPage);
    
    // For AJAX requests, return JSON response
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        echo json_encode([
            'success' => false,
            'redirect' => $loginPage,
            'message' => 'Session expired. Please login again.'
        ]);
        exit();
    }
    
    // For regular requests, redirect
    header('Location: ' . $loginPage);
    exit();
}

/**
 * Get current user information
 */
function getUserInfo() {
    if (!checkAuth()) {
        return null;
    }
    
    return [
        'user_id' => $_SESSION['user_id'],
        'user_type' => $_SESSION['user_type'],
        'full_name' => $_SESSION['full_name'] ?? '',
        'email' => $_SESSION['email'] ?? '',
        'role' => $_SESSION['role'] ?? '',
        'employee_code' => $_SESSION['employee_code'] ?? '',
        'department' => $_SESSION['department'] ?? '',
        'position' => $_SESSION['position'] ?? '',
        'login_time' => $_SESSION['login_time'] ?? '',
        'session_remaining' => getSessionRemainingTime()
    ];
}

/**
 * Get remaining session time
 */
function getSessionRemainingTime() {
    global $sessionTimeout;
    
    if (!isset($_SESSION['login_time'])) {
        return 0;
    }
    
    $elapsed = time() - $_SESSION['login_time'];
    $remaining = $sessionTimeout - $elapsed;
    
    return $remaining > 0 ? $remaining : 0;
}

/**
 * Extend session (reset timeout)
 */
function extendSession() {
    if (isset($_SESSION['login_time'])) {
        $_SESSION['login_time'] = time();
        logAuth("Session extended for user: " . $_SESSION['user_id']);
        return true;
    }
    return false;
}

/**
 * Main request handler
 */
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? $_POST['action'] ?? '';

logAuth("Auth request: Method={$method}, Action={$action}");

try {
    switch ($action) {
        case 'check':
            // Check authentication status
            if (checkAuth()) {
                echo json_encode([
                    'success' => true,
                    'authenticated' => true,
                    'user' => getUserInfo(),
                    'session_remaining' => getSessionRemainingTime()
                ]);
            } else {
                echo json_encode([
                    'success' => false,
                    'authenticated' => false,
                    'redirect' => $loginPage,
                    'message' => 'Not authenticated'
                ]);
            }
            break;
            
        case 'logout':
            // Logout user
            logAuth("Logout requested");
            destroySession();
            echo json_encode([
                'success' => true,
                'message' => 'Logged out successfully',
                'redirect' => $loginPage
            ]);
            break;
            
        case 'extend':
            // Extend session
            if (checkAuth() && extendSession()) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Session extended',
                    'session_remaining' => getSessionRemainingTime()
                ]);
            } else {
                echo json_encode([
                    'success' => false,
                    'message' => 'Failed to extend session',
                    'redirect' => $loginPage
                ]);
            }
            break;
            
        case 'info':
            // Get user info
            $userInfo = getUserInfo();
            if ($userInfo) {
                echo json_encode([
                    'success' => true,
                    'user' => $userInfo
                ]);
            } else {
                echo json_encode([
                    'success' => false,
                    'redirect' => $loginPage,
                    'message' => 'Not authenticated'
                ]);
            }
            break;
            
        default:
            // Default: check auth and handle accordingly
            if (!checkAuth()) {
                redirectToLogin();
            }
            
            // If no action specified and we're authenticated, return success
            echo json_encode([
                'success' => true,
                'authenticated' => true,
                'user' => getUserInfo()
            ]);
            break;
    }
} catch (Exception $e) {
    logAuth("Error in auth.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Authentication error',
        'error' => $e->getMessage()
    ]);
}
?>