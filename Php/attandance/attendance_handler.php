<?php
header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 0);

try {
    require_once '../db_connection.php';
    
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    
    if (!$data || !isset($data['action']) || !isset($data['employee_id'])) {
        throw new Exception('Missing required fields: action and employee_id');
    }
    
    $action = $data['action'];
    $employee_id = (int)$data['employee_id'];
    $today = date('Y-m-d');
    $now = date('H:i:s');
    
    // Debug: Log the values
    error_log("Action: $action, Employee ID: $employee_id, Date: $today, Time: $now");
    
    if ($action === 'clock_in') {
        // Check if already clocked in
        $check = $conn->prepare("SELECT attendance_id FROM attendance WHERE employee_id = ? AND attendance_date = ?");
        if (!$check) {
            throw new Exception('Prepare failed: ' . $conn->error);
        }
        $check->bind_param("is", $employee_id, $today);
        if (!$check->execute()) {
            throw new Exception('Execute failed: ' . $check->error);
        }
        
        if ($check->get_result()->num_rows > 0) {
            echo json_encode(['success' => false, 'message' => 'Already clocked in today.']);
            exit;
        }
        $check->close();
        
        // Determine Status (Late if after 09:05 AM)
        $status = (strtotime($now) > strtotime('08:05:00')) ? 'late' : 'present';
        
        // Insert Record with proper binding
        // i = int, s = string
        $stmt = $conn->prepare("INSERT INTO attendance (employee_id, attendance_date, clock_in, status) VALUES (?, ?, ?, ?)");
        if (!$stmt) {
            throw new Exception('Prepare failed: ' . $conn->error);
        }
        // Parameters: employee_id(int), attendance_date(string), clock_in(string), status(string)
        $stmt->bind_param("isss", $employee_id, $today, $now, $status);
        
        if ($stmt->execute()) {
            error_log("Clock in successful: Employee $employee_id at $now");
            echo json_encode(['success' => true, 'time' => $now, 'status' => $status]);
        } else {
            throw new Exception('Execute failed: ' . $stmt->error);
        }
        $stmt->close();
        
    } elseif ($action === 'clock_out') {
        // Update existing record with clock_out time
        $stmt = $conn->prepare("UPDATE attendance SET clock_out = ? WHERE employee_id = ? AND attendance_date = ? AND clock_out IS NULL");
        if (!$stmt) {
            throw new Exception('Prepare failed: ' . $conn->error);
        }
        $stmt->bind_param("sis", $now, $employee_id, $today);
        
        if (!$stmt->execute()) {
            throw new Exception('Execute failed: ' . $stmt->error);
        }
        
        if ($stmt->affected_rows > 0) {
            error_log("Clock out successful: Employee $employee_id at $now");
            echo json_encode(['success' => true, 'time' => $now]);
        } else {
            echo json_encode(['success' => false, 'message' => 'No active clock-in found.']);
        }
        $stmt->close();
        
    } else {
        throw new Exception('Invalid action: ' . $action);
    }
    
} catch (Exception $e) {
    http_response_code(400);
    error_log("Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
