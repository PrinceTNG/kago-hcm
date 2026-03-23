<?php
/**
 * Asset API Auth Middleware
 * Uses same session as main build12 login (Php/login.php).
 * Session: user_id (admin_id or employee_id), user_type ('admin' | 'employee')
 */

if (!function_exists('checkAuth')) {
    function checkAuth() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        // TEMPORARY: Allow testing without login - create mock session
        if (empty($_SESSION['logged_in']) || empty($_SESSION['user_id'])) {
            // Detect if request is from employee side (check referer or request URI)
            $is_employee_request = false;
            if (isset($_SERVER['HTTP_REFERER']) && strpos($_SERVER['HTTP_REFERER'], '/employee/') !== false) {
                $is_employee_request = true;
            }
            if (isset($_SERVER['REQUEST_URI']) && strpos($_SERVER['REQUEST_URI'], '/employee/') !== false) {
                $is_employee_request = true;
            }
            
            if ($is_employee_request) {
                // Mock employee session for testing
                $_SESSION['logged_in'] = true;
                $_SESSION['user_id'] = 'EMP001'; // Will be resolved to numeric ID in endpoints
                $_SESSION['user_type'] = 'employee';
                $_SESSION['full_name'] = 'Test Employee';
                $_SESSION['email'] = 'employee@test.com';
            } else {
                // Mock admin session for testing
                $_SESSION['logged_in'] = true;
                $_SESSION['user_id'] = 1;
                $_SESSION['user_type'] = 'admin';
                $_SESSION['full_name'] = 'Test Admin';
                $_SESSION['email'] = 'admin@test.com';
            }
        }
        
        // Handle both numeric and string user_id (employee_code)
        $user_id = $_SESSION['user_id'];
        if (!is_numeric($user_id)) {
            // Keep as string, will be resolved in endpoints
            $user_id = $user_id;
        } else {
            $user_id = (int) $user_id;
        }
        
        return [
            'user_id'   => $user_id,
            'user_type' => $_SESSION['user_type'] === 'admin' ? 'employer' : 'employee',
            'full_name' => $_SESSION['full_name'] ?? '',
            'email'     => $_SESSION['email'] ?? ''
        ];
    }
}

if (!function_exists('checkEmployerAuth')) {
    function checkEmployerAuth() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        // TEMPORARY: Allow testing without login - create mock admin session
        if (empty($_SESSION['logged_in']) || empty($_SESSION['user_id'])) {
            $_SESSION['logged_in'] = true;
            $_SESSION['user_id'] = 1;
            $_SESSION['user_type'] = 'admin';
            $_SESSION['full_name'] = 'Test Admin';
            $_SESSION['email'] = 'admin@test.com';
        }
        
        if ($_SESSION['user_type'] !== 'admin') {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Unauthorized. Employer access required.']);
            exit;
        }
        
        return [
            'user_id'   => (int) $_SESSION['user_id'],
            'user_type' => 'employer',
            'full_name' => $_SESSION['full_name'] ?? '',
            'email'     => $_SESSION['email'] ?? ''
        ];
    }
}
