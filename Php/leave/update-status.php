<?php
session_start();
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

$response = ['success' => false, 'message' => ''];

$input = [];
if (strpos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false) {
    $input = json_decode(file_get_contents('php://input'), true) ?: [];
}
$action = $input['action'] ?? $_POST['action'] ?? '';
$leave_id = intval($input['leave_id'] ?? $_POST['leave_id'] ?? 0);
$reason = trim($input['reason'] ?? $input['rejection_reason'] ?? $_POST['reason'] ?? $_POST['rejection_reason'] ?? '');

try {
    $database = new Database();
    $pdo = $database->getConnection();
    
    if (!$leave_id) {
        throw new Exception('Leave ID is required');
    }
    
    if (!in_array($action, ['approve', 'reject', 'cancel'])) {
        throw new Exception('Invalid action');
    }
    
    // Resolve admin_id: check session first, then request body, then default to 1
    $admin_id = null;
    if (isset($_SESSION['admin_id'])) {
        $admin_id = intval($_SESSION['admin_id']);
    } elseif (!empty($input['admin_id'])) {
        $admin_id = intval($input['admin_id']);
    } else {
        // Default admin for static HTML frontends that don't use PHP sessions
        $adminCheck = $pdo->query("SELECT admin_id FROM admin LIMIT 1");
        $adminRow = $adminCheck ? $adminCheck->fetch(PDO::FETCH_ASSOC) : null;
        $admin_id = $adminRow ? intval($adminRow['admin_id']) : 1;
    }
    
    $pdo->beginTransaction();
    
    // Get leave details first
    $stmt = $pdo->prepare("SELECT * FROM leave_requests WHERE leave_id = ?");
    $stmt->execute([$leave_id]);
    $leave = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$leave) {
        throw new Exception('Leave request not found');
    }
    
    $now = date('Y-m-d H:i:s');
    
    if ($action === 'approve') {
        if ($leave['status'] !== 'pending') {
            throw new Exception('Only pending leaves can be approved');
        }
        
        // Update leave status
        $updateSql = "UPDATE leave_requests 
                      SET status = 'approved', 
                          reviewed_by = ?, 
                          reviewed_at = ?,
                          updated_at = ?
                      WHERE leave_id = ?";
        $stmt = $pdo->prepare($updateSql);
        $stmt->execute([$admin_id, $now, $now, $leave_id]);
        
        // Deduct approved days from employee leave balance (so remaining reduces)
        $total_days = (float) ($leave['total_days'] ?? 0);
        if ($total_days > 0 && in_array($leave['leave_type'], ['annual', 'sick', 'family', 'maternity', 'paternity', 'study'], true)) {
            $year = (int) date('Y');
            $emp_id = (int) $leave['employee_id'];
            $type = $leave['leave_type'];
            $entitlements = ['annual' => 15, 'sick' => 30, 'family' => 3, 'maternity' => 120, 'paternity' => 10, 'study' => 10];
            $allocated = $entitlements[$type] ?? 15;
            try {
                $check = $pdo->prepare("SELECT days_taken, days_remaining FROM leave_balances WHERE employee_id = ? AND leave_type = ? AND year = ?");
                $check->execute([$emp_id, $type, $year]);
                $row = $check->fetch(PDO::FETCH_ASSOC);
                if ($row !== false) {
                    $new_taken = (float) $row['days_taken'] + $total_days;
                    $new_remaining = (float) $row['days_remaining'] - $total_days;
                    if ($new_remaining < 0) $new_remaining = 0;
                    $upd = $pdo->prepare("UPDATE leave_balances SET days_taken = ?, days_remaining = ?, updated_at = ? WHERE employee_id = ? AND leave_type = ? AND year = ?");
                    $upd->execute([$new_taken, $new_remaining, $now, $emp_id, $type, $year]);
                } else {
                    $remaining = $allocated - $total_days;
                    if ($remaining < 0) $remaining = 0;
                    try {
                        $ins = $pdo->prepare("INSERT INTO leave_balances (employee_id, leave_type, year, days_taken, days_remaining) VALUES (?, ?, ?, ?, ?)");
                        $ins->execute([$emp_id, $type, $year, $total_days, $remaining]);
                    } catch (Exception $e2) {
                        error_log("Leave balance insert: " . $e2->getMessage());
                    }
                }
            } catch (Exception $e) {
                error_log("Leave balance update (approve): " . $e->getMessage());
            }
        }
        
        // Create employee notification for leave approval
        require_once __DIR__ . '/../employee-notifications-helper.php';
        createEmployeeNotification(
            $leave['employee_id'],
            'leave_approved',
            'Leave Request Approved ✅',
            "Your {$leave['leave_type']} leave request from {$leave['start_date']} to {$leave['end_date']} has been approved",
            ['link' => '../leave/leave.html']
        );
        
        $response['message'] = 'Leave approved successfully';
        
    } elseif ($action === 'reject') {
        if ($leave['status'] !== 'pending') {
            throw new Exception('Only pending leaves can be rejected');
        }
        if (empty($reason)) {
            throw new Exception('Rejection reason is required');
        }
        
        $updateSql = "UPDATE leave_requests 
                      SET status = 'rejected', 
                          reviewed_by = ?, 
                          reviewed_at = ?,
                          rejection_reason = ?,
                          updated_at = ?
                      WHERE leave_id = ?";
        $stmt = $pdo->prepare($updateSql);
        $stmt->execute([$admin_id, $now, $reason, $now, $leave_id]);
        
        // Create employee notification for leave rejection
        require_once __DIR__ . '/../employee-notifications-helper.php';
        createEmployeeNotification(
            $leave['employee_id'],
            'leave_rejected',
            'Leave Request Rejected ❌',
            "Your {$leave['leave_type']} leave request has been rejected. Reason: {$reason}",
            ['link' => '../leave/leave.html']
        );
        
        $response['message'] = 'Leave rejected successfully';
        
    } elseif ($action === 'cancel') {
        if ($leave['status'] !== 'pending') {
            throw new Exception('Only pending leaves can be cancelled');
        }
        
        $updateSql = "UPDATE leave_requests 
                      SET status = 'cancelled', 
                          updated_at = ?
                      WHERE leave_id = ?";
        $stmt = $pdo->prepare($updateSql);
        $stmt->execute([$now, $leave_id]);
        
        $response['message'] = 'Leave cancelled successfully';
        
    } else {
        throw new Exception('Invalid action');
    }
    
    $pdo->commit();
    $response['success'] = true;
    
} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $response['message'] = $e->getMessage();
    error_log("Update Leave Status Error: " . $e->getMessage());
}

echo json_encode($response);
