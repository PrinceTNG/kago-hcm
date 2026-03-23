<?php
// Get current user from PHP session (set by login.php). Falls back to first active employee for demo.
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['path' => '/', 'lifetime' => 0]);
    session_start();
}
$db = Database::getInstance();
require_once __DIR__ . '/../config/use_employees_data.php';

$includerFile = (function() {
    $bt = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 3);
    foreach ($bt as $frame) {
        if (isset($frame['file']) && $frame['file'] !== __FILE__) {
            return $frame['file'];
        }
    }
    return '';
})();
$isEmployeeSection = (strpos($includerFile, DIRECTORY_SEPARATOR . 'employee' . DIRECTORY_SEPARATOR) !== false || strpos($includerFile, '/employee/') !== false);

if ($isEmployeeSection && useEmployeesTable($db)) {
    // Read logged-in employee_id from PHP session (set by login.php)
    $sessionEmployeeId = $_SESSION['employee_id'] ?? $_SESSION['user_id'] ?? null;
    $emp = getCurrentEmployee($db, $sessionEmployeeId);
    if ($emp) {
        $user = $emp;
        $currentUser = [
            'id' => $emp['id'],
            'name' => $emp['full_name'],
            'email' => $emp['email'] ?? 'demo@example.com',
            'role' => 'employee',
            'initials' => getInitials($emp['first_name'], $emp['last_name'])
        ];
    } else {
        $user = null;
        $currentUser = ['id' => 0, 'name' => 'No Employee', 'email' => '', 'role' => 'employee', 'initials' => '--'];
    }
} else {
    if ($isEmployeeSection) {
        $userResult = $db->query("SELECT * FROM users WHERE role = 'employee' LIMIT 1");
    } else {
        $userResult = $db->query("SELECT * FROM users LIMIT 1");
    }
    $user = ($userResult && $userResult->num_rows > 0) ? $userResult->fetch_assoc() : null;
    if ($user) {
        $currentUser = [
            'id' => $user['id'],
            'name' => trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')),
            'email' => $user['email'] ?? 'demo@example.com',
            'role' => $user['role'] ?? 'admin',
            'initials' => getInitials($user['first_name'] ?? 'Demo', $user['last_name'] ?? 'User')
        ];
    } else {
        $userResult = $db->query("SELECT * FROM users LIMIT 1");
        $user = ($userResult && $userResult->num_rows > 0) ? $userResult->fetch_assoc() : null;
        if ($user) {
            $currentUser = [
                'id' => $user['id'],
                'name' => trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')),
                'email' => $user['email'] ?? 'demo@example.com',
                'role' => $user['role'] ?? 'admin',
                'initials' => getInitials($user['first_name'] ?? 'Demo', $user['last_name'] ?? 'User')
            ];
        } else {
            $user = null;
            $currentUser = ['id' => 1, 'name' => 'Demo User', 'email' => 'demo@example.com', 'role' => 'admin', 'initials' => 'DU'];
        }
    }
}

// Get unread notifications count (user_id column stores employees.employee_id when using employees table)
$notifResult = $db->query("SELECT COUNT(*) as count FROM notifications WHERE user_id = " . (int)$currentUser['id'] . " AND is_read = 0");
$unreadNotifications = ($notifResult && ($row = $notifResult->fetch_assoc())) ? (int)$row['count'] : 0;
?>
<!DOCTYPE html>
<html lang="en" x-data="{ 
    darkMode: localStorage.getItem('darkMode') === 'true',
    sidebarToggle: localStorage.getItem('sidebarToggle') === 'true',
    loaded: true,
    page: '<?php echo $currentPage ?? 'dashboard'; ?>'
}" 
x-init="$watch('darkMode', val => localStorage.setItem('darkMode', val)); $watch('sidebarToggle', val => localStorage.setItem('sidebarToggle', val))"
:class="darkMode ? 'dark' : ''">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle ?? 'Dashboard'; ?> - Kago HC KPI System</title>
    <script src="../../../Js/dark-mode-init.js"></script>
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@100..900&display=swap" rel="stylesheet">
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Alpine.js (plugins must load before Alpine) -->
    <script defer src="https://unpkg.com/@alpinejs/persist@3.x.x/dist/cdn.min.js"></script>
    <script defer src="https://unpkg.com/@alpinejs/collapse@3.x.x/dist/cdn.min.js"></script>
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
    
    <!-- Bootstrap Icons (for admin build12-style sidebar) -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <!-- ApexCharts -->
    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
    
    <style>
        body { font-family: 'Outfit', sans-serif; }
        
        .sidebar:hover { width: 290px; }
        .sidebar:hover .logo { display: block; }
        .sidebar:hover .logo-icon { display: none; }
        .sidebar:hover .sidebar-header { justify-content: space-between; }
        .sidebar:hover .menu-group-title { display: block; }
        .sidebar:hover .menu-group-icon { display: none; }
        .sidebar:hover .menu-item-text { display: inline; }
        .sidebar:hover .menu-item-arrow { display: block; }
        .sidebar:hover .menu-dropdown { display: flex; }
        
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
        
        .custom-scrollbar::-webkit-scrollbar { width: 6px; height: 6px; }
        .custom-scrollbar::-webkit-scrollbar-track { border-radius: 10px; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #d0d5dd; border-radius: 10px; }
        .dark .custom-scrollbar::-webkit-scrollbar-thumb { background: #344054; }
        
        /* Build12 theme utilities (header) */
        .text-theme-sm { font-size: 0.875rem; line-height: 1.25rem; }
        .text-theme-xs { font-size: 0.75rem; line-height: 1rem; }
        .shadow-theme-md { box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1), 0 2px 4px -2px rgba(0,0,0,0.1); }
        
        /* Progress bar animation */
        @keyframes progressAnimation {
            from { width: 0; }
        }
        .animate-progress { animation: progressAnimation 1s ease-out; }
        
        /* Card hover effects */
        .card-hover { transition: all 0.3s ease; }
        .card-hover:hover { transform: translateY(-2px); box-shadow: 0 12px 24px -4px rgba(16, 24, 40, 0.08); }
        
        /* Build12-style sidebar menu items */
        .menu-item { position: relative; display: flex; align-items: center; gap: 0.75rem; border-radius: 0.5rem; padding: 0.5rem 0.75rem; font-size: 0.875rem; font-weight: 500; }
        .menu-item-active { background-color: #ecf3ff; color: #465fff; }
        .dark .menu-item-active { background-color: rgba(70, 95, 255, 0.12); color: #7592ff; }
        .menu-item-inactive { color: #374151; }
        .menu-item-inactive:hover { background-color: #f3f4f6; color: #374151; }
        .dark .menu-item-inactive { color: #d1d5db; }
        .dark .menu-item-inactive:hover { background-color: rgba(255,255,255,0.05); color: #d1d5db; }
        .menu-dropdown-item { display: flex; align-items: center; gap: 0.75rem; border-radius: 0.5rem; padding: 0.5rem 0.75rem; font-size: 0.875rem; font-weight: 500; }
        .menu-dropdown-item-active { background-color: #ecf3ff; color: #465fff; }
        .dark .menu-dropdown-item-active { background-color: rgba(70, 95, 255, 0.12); color: #7592ff; }
        .menu-dropdown-item-inactive { color: #4b5563; }
        .menu-dropdown-item-inactive:hover { background-color: #f9fafb; color: #465fff; }
        .dark .menu-dropdown-item-inactive { color: #9ca3af; }
        .dark .menu-dropdown-item-inactive:hover { background-color: rgba(255,255,255,0.05); color: #7592ff; }
        .sidebar.translate-x-0 .menu-item-text,
        .sidebar.translate-x-0 .menu-group-title { display: inline; }
        .sidebar.-translate-x-full .menu-item-text,
        .sidebar.-translate-x-full .menu-group-title { display: none; }
        @media (min-width: 1024px) {
            .sidebar.lg\:translate-x-0 .menu-item-text,
            .sidebar.lg\:translate-x-0 .menu-group-title { display: inline; }
            .sidebar.lg\:w-\[90px\] .menu-item-text,
            .sidebar.lg\:w-\[90px\] .menu-group-title { display: none; }
        }
        
        /* Gradient backgrounds */
        .gradient-brand { background: linear-gradient(135deg, #465fff 0%, #7592ff 100%); }
        .gradient-success { background: linear-gradient(135deg, #12b76a 0%, #6ce9a6 100%); }
        .gradient-warning { background: linear-gradient(135deg, #f79009 0%, #fec84b 100%); }
        .gradient-error { background: linear-gradient(135deg, #f04438 0%, #fda29b 100%); }
    </style>
    
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: {
                        outfit: ['Outfit', 'sans-serif'],
                    },
                    colors: {
                        brand: {
                            25: '#f2f7ff',
                            50: '#ecf3ff',
                            100: '#dde9ff',
                            200: '#c2d6ff',
                            300: '#9cb9ff',
                            400: '#7592ff',
                            500: '#465fff',
                            600: '#3641f5',
                            700: '#2a31d8',
                            800: '#252dae',
                            900: '#262e89',
                            950: '#161950',
                        },
                        success: {
                            50: '#ecfdf3',
                            100: '#d1fadf',
                            500: '#12b76a',
                            600: '#039855',
                            700: '#027a48',
                        },
                        warning: {
                            50: '#fffaeb',
                            100: '#fef0c7',
                            500: '#f79009',
                            600: '#dc6803',
                        },
                        error: {
                            50: '#fef3f2',
                            100: '#fee4e2',
                            500: '#f04438',
                            600: '#d92d20',
                        }
                    }
                }
            }
        }
    </script>
</head>
<body class="relative text-base font-normal font-outfit bg-gray-50 dark:bg-gray-900">
    <!-- Preloader -->
    <div x-show="loaded" 
         x-init="window.addEventListener('DOMContentLoaded', () => {setTimeout(() => loaded = false, 500)})" 
         class="fixed left-0 top-0 z-[999999] flex h-screen w-screen items-center justify-center bg-white dark:bg-gray-900">
        <div class="h-16 w-16 animate-spin rounded-full border-4 border-solid border-brand-500 border-t-transparent"></div>
    </div>

    <!-- Overlay -->
    <div @click="sidebarToggle = false" 
         :class="sidebarToggle ? 'block lg:hidden' : 'hidden'" 
         class="fixed w-full h-screen z-[9998] bg-gray-900/50"></div>

    <div class="flex h-screen overflow-hidden">