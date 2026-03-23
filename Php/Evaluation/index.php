<?php
require_once 'config/database.php';

// Get default user to determine which dashboard to show
$db = Database::getInstance();
$userResult = $db->query("SELECT role FROM users LIMIT 1");
$user = $userResult->fetch_assoc();

$role = $user['role'] ?? 'admin';

// Redirect based on role
if (in_array($role, ['admin', 'manager', 'hr'])) {
    redirect('admin/dashboard.php');
} else {
    redirect('employee/dashboard.php');
}
?>