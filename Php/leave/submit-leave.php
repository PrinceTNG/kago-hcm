<?php
session_start();
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

$response = ['success' => false, 'message' => '', 'data' => null];

$allowed_types = ['application/pdf', 'image/jpeg', 'image/png', 'image/jpg', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
$max_size = 10 * 1024 * 1024; // 10MB

function ensureLeaveAttachmentColumn($pdo) {
    $check = $pdo->query("SHOW COLUMNS FROM leave_requests LIKE 'attachment_path'");
    if ($check && $check->rowCount() === 0) {
        try {
            $pdo->exec("ALTER TABLE leave_requests ADD COLUMN attachment_path VARCHAR(512) NULL DEFAULT NULL");
        } catch (Exception $e) {
            error_log("Leave attachment_path column: " . $e->getMessage());
        }
    }
}

try {
    $database = new Database();
    $pdo = $database->getConnection();
    ensureLeaveAttachmentColumn($pdo);

    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input)) $input = [];
    $raw_employee_id = trim($input['employee_id'] ?? $_POST['employee_id'] ?? '');
    $leave_type = trim($input['leave_type'] ?? $_POST['leave_type'] ?? '');
    $start_date = trim($input['start_date'] ?? $_POST['start_date'] ?? '');
    $end_date = trim($input['end_date'] ?? $_POST['end_date'] ?? '');
    $reason = trim($input['reason'] ?? $_POST['reason'] ?? '');

    // Resolve employee_id: support both numeric ID and employee_code (e.g. "EMP001")
    $employee_id = 0;
    if (is_numeric($raw_employee_id)) {
        $employee_id = intval($raw_employee_id);
    } elseif (!empty($raw_employee_id)) {
        // Try to look up by employee_code
        $codeLookup = $pdo->prepare("SELECT employee_id FROM employees WHERE employee_code = ? LIMIT 1");
        $codeLookup->execute([$raw_employee_id]);
        $found = $codeLookup->fetch(PDO::FETCH_ASSOC);
        if ($found) {
            $employee_id = intval($found['employee_id']);
        }
    }

    if (!$employee_id || !$leave_type || !$start_date || !$end_date || !$reason) {
        $response['message'] = 'Missing required fields: employee_id=' . $raw_employee_id . ', leave_type, start_date, end_date, reason';
        echo json_encode($response);
        exit;
    }

    $start = new DateTime($start_date);
    $end = new DateTime($end_date);
    $end->modify('+1 day');
    $interval = new DateInterval('P1D');
    $period = new DatePeriod($start, $interval, $end);
    $total_days = 0;
    foreach ($period as $d) {
        if ((int)$d->format('N') < 6) $total_days++;
    }

    if ($total_days <= 0) {
        $response['message'] = 'End date must be after start date';
        echo json_encode($response);
        exit;
    }

    $emp = $pdo->prepare("SELECT employee_id, employee_code, full_name, department FROM employees WHERE employee_id = ?");
    $emp->execute([$employee_id]);
    $empRow = $emp->fetch(PDO::FETCH_ASSOC);
    if (!$empRow) {
        $response['message'] = 'Employee not found';
        echo json_encode($response);
        exit;
    }

    $stmt = $pdo->prepare("INSERT INTO leave_requests (employee_id, employee_code, full_name, department, leave_type, start_date, end_date, total_days, reason, status, submitted_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())");
    $stmt->execute([
        $employee_id,
        $empRow['employee_code'],
        $empRow['full_name'],
        $empRow['department'],
        $leave_type,
        $start_date,
        $end_date,
        $total_days,
        $reason
    ]);

    $leave_id = (int)$pdo->lastInsertId();
    $attachment_path = null;

    if (!empty($_FILES['attachment']['tmp_name']) && is_uploaded_file($_FILES['attachment']['tmp_name'])) {
        $file = $_FILES['attachment'];
        if ($file['size'] > $max_size) {
            $response['message'] = 'File must be 10MB or less';
            echo json_encode($response);
            exit;
        }
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        if (!in_array($mime, $allowed_types)) {
            $response['message'] = 'Allowed types: PDF, JPG, PNG, DOC, DOCX';
            echo json_encode($response);
            exit;
        }
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION) ?: 'bin';
        $safe = preg_replace('/[^a-zA-Z0-9_-]/', '_', basename($file['name'], '.' . $ext));
        $dir = __DIR__ . '/uploads';
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        $basename = 'leave_' . $leave_id . '_' . time() . '_' . substr($safe, 0, 40) . '.' . strtolower($ext);
        $fullpath = $dir . '/' . $basename;
        if (move_uploaded_file($file['tmp_name'], $fullpath)) {
            $attachment_path = 'uploads/' . $basename;
            try {
                $up = $pdo->prepare("UPDATE leave_requests SET attachment_path = ? WHERE leave_id = ?");
                $up->execute([$attachment_path, $leave_id]);
            } catch (Exception $e) {
                @unlink($fullpath);
            }
        }
    }

    // Create employee notification for leave submission
    require_once __DIR__ . '/../employee-notifications-helper.php';
    createEmployeeNotification(
        $employee_id,
        'leave_submitted',
        'Leave Request Submitted 📅',
        "Your {$leave_type} leave request for {$total_days} days has been submitted and is pending approval",
        ['link' => '../leave/leave.html']
    );

    $response['success'] = true;
    $response['message'] = 'Leave request submitted successfully';
    $response['data'] = ['leave_id' => $leave_id, 'total_days' => $total_days, 'status' => 'pending', 'attachment_path' => $attachment_path];
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
    error_log("Submit Leave Error: " . $e->getMessage());
}

echo json_encode($response);
