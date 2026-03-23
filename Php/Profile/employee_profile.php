<?php
// employee_profile.php - Clean Employee Profile API
header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 0);

// Enable CORS
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

session_start();

// Database Connection - same DB as rest of app (humancapital2)
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "humancapital2";
$conn = new mysqli($host, $user, $pass, $dbname);
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Database connection failed']);
    exit;
}
$conn->set_charset("utf8mb4");

// Get request method and action
$method = $_SERVER['REQUEST_METHOD'];

// Get action from URL or POST/JSON body
if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input)) $input = [];
    $action = $input['action'] ?? ($_POST['action'] ?? ($_GET['action'] ?? ''));
} else {
    $action = $_GET['action'] ?? '';
}

// Handle requests
try {
    switch ($method) {
        case 'GET':
            handleGetRequest($action, $conn);
            break;
        case 'POST':
            handlePostRequest($action, $conn);
            break;
        default:
            http_response_code(405);
            echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
            break;
    }
} catch (Exception $e) {
    error_log("API Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}

$conn->close();

// ========== GET Request Handler ==========
function handleGetRequest($action, $conn) {
    switch ($action) {
        case 'get_employee_profile':
            getEmployeeProfile($conn);
            break;
        case 'get_all_employees':
            getAllEmployees($conn);
            break;
        case 'get_banking_request_status':
            getBankingRequestStatus($conn);
            break;
        case 'get_pending_banking_requests':
            getPendingBankingRequests($conn);
            break;
        default:
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
            break;
    }
}

// ========== POST Request Handler ==========
function handlePostRequest($action, $conn) {
    // Photo upload uses multipart/form-data (FormData), not JSON
    if ($action === 'update_profile_photo') {
        $input = array_merge($_POST, ['employee_id' => $_POST['employee_id'] ?? null]);
        updateProfilePhoto($conn, $input);
        return;
    }
    
    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input)) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Invalid JSON input']);
        return;
    }
    
    switch ($action) {
        case 'update_personal_info':
        case 'update_profile':
            updateEmployeeProfile($conn, $input);
            break;
        case 'request_banking_update':
            requestBankingUpdate($conn, $input);
            break;
        case 'approve_banking_request':
            approveBankingRequest($conn, $input);
            break;
        case 'decline_banking_request':
            declineBankingRequest($conn, $input);
            break;
        case 'save_banking_details':
            saveBankingDetails($conn, $input);
            break;
        default:
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Invalid action: ' . $action]);
            break;
    }
}

// ========== Helpers: session is employee, only allow own profile ==========
function getSessionEmployeeId() {
    return isset($_SESSION['employee_id']) ? (int)$_SESSION['employee_id'] : (isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null);
}
function isSessionEmployee() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'employee';
}

// ========== GET Functions ==========
function getEmployeeProfile($conn) {
    try {
        if (!isset($_GET['id']) || empty($_GET['id'])) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Employee ID is required']);
            return;
        }

        $emp_id = intval($_GET['id']);
        if (isSessionEmployee()) {
            $session_emp_id = getSessionEmployeeId();
            if ($session_emp_id === null || $emp_id !== $session_emp_id) {
                http_response_code(403);
                echo json_encode(['status' => 'error', 'message' => 'You can only view your own profile']);
                return;
            }
        }

        // Use SELECT * so we work with any employees schema; only use keys that exist
        $sql = "SELECT * FROM employees WHERE employee_id = ?";
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            http_response_code(500);
            echo json_encode(['status' => 'error', 'message' => 'Database error']);
            error_log('getEmployeeProfile prepare failed: ' . $conn->error);
            return;
        }
        $stmt->bind_param("i", $emp_id);
        if (!$stmt->execute()) {
            http_response_code(500);
            echo json_encode(['status' => 'error', 'message' => 'Query failed']);
            error_log('getEmployeeProfile execute failed: ' . $stmt->error);
            $stmt->close();
            return;
        }
        $result = $stmt->get_result();
        $row = $result ? $result->fetch_assoc() : null;
        $stmt->close();

        if (!$row) {
            http_response_code(404);
            echo json_encode(['status' => 'error', 'message' => 'Employee not found']);
            return;
        }

        // Normalize keys the front-end expects (use only existing columns)
        $row['id'] = $row['employee_id'] ?? $row['id'] ?? null;
        $row['profile_picture'] = $row['profile_picture'] ?? $row['profile_photo'] ?? null;
        $fullName = isset($row['full_name']) ? trim($row['full_name']) : '';
        $names = array_values(array_filter(explode(' ', $fullName), function($n) { return trim($n) !== ''; }));

        $row['first_name'] = $names[0] ?? '';
        $row['last_name'] = count($names) > 1 ? implode(' ', array_slice($names, 1)) : '';
        $row['middle_name'] = $row['middle_name'] ?? '';
        $row['preferred_name'] = $row['preferred_name'] ?? '';

        $initials = '';
        for ($i = 0; $i < min(2, count($names)); $i++) {
            if (isset($names[$i][0])) $initials .= strtoupper($names[$i][0]);
        }
        $row['initials'] = $initials;

        $startDate = $row['start_date'] ?? null;
        if (!empty($startDate) && $startDate !== '0000-00-00') {
            try {
                $start = new DateTime($startDate);
                $now = new DateTime();
                $interval = $start->diff($now);
                $years = $interval->y;
                $months = $interval->m;
                if ($years > 0) {
                    $row['tenure'] = $years . ' year' . ($years > 1 ? 's' : '');
                    if ($months > 0) $row['tenure'] .= ', ' . $months . ' month' . ($months > 1 ? 's' : '');
                } elseif ($months > 0) {
                    $row['tenure'] = $months . ' month' . ($months > 1 ? 's' : '');
                } else {
                    $row['tenure'] = 'Less than a month';
                }
            } catch (Exception $e) {
                $row['tenure'] = 'Not available';
            }
        } else {
            $row['tenure'] = 'Not available';
        }

        // Ensure common fields exist for front-end
        $defaults = ['email' => '', 'phone' => '', 'id_number' => '', 'position' => '', 'department' => '', 'employment_type' => '', 'status' => 'active', 'work_location' => '', 'tax_number' => '', 'bio' => '', 'bank_name' => '', 'bank_account_number' => '', 'branch_code' => '', 'facebook_url' => '', 'twitter_url' => '', 'linkedin_url' => '', 'instagram_url' => '', 'popia_consent' => null, 'data_sharing_consent' => null, 'last_login' => null, 'created_at' => null, 'updated_at' => null];
        foreach ($defaults as $k => $v) {
            if (!array_key_exists($k, $row)) $row[$k] = $v;
        }

        echo json_encode(['status' => 'success', 'data' => $row]);
    } catch (Exception $e) {
        error_log('getEmployeeProfile: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Failed to load profile']);
    }
}

function getAllEmployees($conn) {
    $sql = "SELECT 
                employee_id, 
                employee_code, 
                full_name, 
                email, 
                phone, 
                position, 
                department,
                status, 
                employment_type,
                start_date,
                work_location
            FROM employees 
            WHERE status != 'terminated'";
    $params = [];
    $types = '';
    if (isSessionEmployee()) {
        $sid = getSessionEmployeeId();
        if ($sid === null) {
            echo json_encode(['status' => 'success', 'data' => [], 'count' => 0, 'timestamp' => date('Y-m-d H:i:s')]);
            return;
        }
        $sql .= " AND employee_id = ?";
        $params[] = $sid;
        $types .= 'i';
    }
    $sql .= " ORDER BY full_name ASC";

    if (count($params) > 0) {
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
    } else {
        $result = $conn->query($sql);
    }
    
    if (!$result) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Query failed']);
        return;
    }

    $employees = [];
    while ($row = $result->fetch_assoc()) {
        $row['id'] = $row['employee_id'];
        $fullName = $row['full_name'];
        $names = array_filter(explode(' ', $fullName), function($n) { return trim($n) !== ''; });
        $names = array_values($names);
        $initials = '';
        for ($i = 0; $i < min(2, count($names)); $i++) {
            if (isset($names[$i][0])) {
                $initials .= strtoupper($names[$i][0]);
            }
        }
        $row['initials'] = $initials;
        $employees[] = $row;
    }
    
    echo json_encode([
        'status' => 'success',
        'data' => $employees,
        'count' => count($employees),
        'timestamp' => date('Y-m-d H:i:s')
    ]);
}

// ========== POST Functions ==========
function updateEmployeeProfile($conn, $data) {
    if (!isset($data['employee_id']) || empty($data['employee_id'])) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Employee ID is required']);
        return;
    }

    $emp_id = intval($data['employee_id']);
    if (isSessionEmployee()) {
        $session_emp_id = getSessionEmployeeId();
        if ($session_emp_id === null || $emp_id !== $session_emp_id) {
            http_response_code(403);
            echo json_encode(['status' => 'error', 'message' => 'You can only update your own profile']);
            return;
        }
    }
    
    // Allowed fields employees can change (applies system-wide)
    $allowedFields = [
        'full_name', 'email', 'phone', 'bio',
        'facebook_url', 'twitter_url', 'linkedin_url', 'instagram_url'
    ];

    $updateParts = [];
    $types = '';
    $bindParams = [];

    if (isset($data['first_name']) || isset($data['last_name'])) {
        $first = trim($data['first_name'] ?? '');
        $last = trim($data['last_name'] ?? '');
        $full_name = $first . ($last !== '' ? ' ' . $last : '');
        if ($full_name !== '') {
            $updateParts[] = "full_name = ?";
            $types .= 's';
            $bindParams[] = $full_name;
        }
    }
    foreach ($allowedFields as $field) {
        if (isset($data[$field]) && $field !== 'full_name') {
            $updateParts[] = "$field = ?";
            $types .= 's';
            $bindParams[] = $data[$field];
        }
    }

    if (empty($updateParts)) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'No fields to update']);
        return;
    }

    $types .= 'i';
    $bindParams[] = $emp_id;
    $sql = "UPDATE employees SET " . implode(', ', $updateParts) . " WHERE employee_id = ?";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'SQL Error: ' . $conn->error]);
        return;
    }
    $stmt->bind_param($types, ...$bindParams);
    if ($stmt->execute()) {
        echo json_encode(['status' => 'success', 'message' => 'Profile updated successfully']);
    } else {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Update failed']);
    }
    $stmt->close();
}

function updateProfilePhoto($conn, $data) {
    if (!isset($data['employee_id']) || empty($data['employee_id'])) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Employee ID is required']);
        return;
    }
    $emp_id = intval($data['employee_id']);
    if (isSessionEmployee()) {
        $session_emp_id = getSessionEmployeeId();
        if ($session_emp_id === null || $emp_id !== $session_emp_id) {
            http_response_code(403);
            echo json_encode(['status' => 'error', 'message' => 'You can only update your own profile photo']);
            return;
        }
    }

    if (!isset($_FILES['profile_photo'])) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Profile photo is required']);
        return;
    }

    $file = $_FILES['profile_photo'];

    // Validate file
    if ($file['error'] !== UPLOAD_ERR_OK) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'File upload error']);
        return;
    }

    // Check file type
    $allowed = ['image/jpeg', 'image/png', 'image/jpg'];
    if (!in_array($file['type'], $allowed)) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Only JPG and PNG files are allowed']);
        return;
    }

    // Check file size (5MB max)
    if ($file['size'] > 5 * 1024 * 1024) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'File size exceeds 5MB limit']);
        return;
    }

    // Create upload directory if needed (relative to this script)
    $uploadDir = __DIR__ . '/../uploads/profiles/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png'])) {
        $ext = 'jpg';
    }
    $filename = 'emp_' . $emp_id . '_' . time() . '.' . $ext;
    $filepath = $uploadDir . $filename;
    $webPath = 'Php/uploads/profiles/' . $filename;

    // Move uploaded file
    if (!move_uploaded_file($file['tmp_name'], $filepath)) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Failed to upload file']);
        return;
    }

    // Update database (use profile_picture to match employer employee-profile)
    $sql = "UPDATE employees SET profile_picture = ? WHERE employee_id = ?";
    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Database error']);
        return;
    }

    $stmt->bind_param("si", $webPath, $emp_id);

    if ($stmt->execute()) {
        echo json_encode([
            'status' => 'success',
            'message' => 'Profile photo updated',
            'data' => ['profile_picture' => $webPath]
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Failed to update profile photo']);
    }

    $stmt->close();
}

// ========== Banking update request workflow ==========
function ensureBankingRequestsTable($conn) {
    $sql = "CREATE TABLE IF NOT EXISTS banking_update_requests (
        id INT AUTO_INCREMENT PRIMARY KEY,
        employee_id INT NOT NULL,
        status VARCHAR(20) NOT NULL DEFAULT 'pending',
        requested_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        reviewed_by INT DEFAULT NULL,
        reviewed_at DATETIME DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX(employee_id),
        INDEX(status)
    )";
    $conn->query($sql);
}

function getBankingRequestStatus($conn) {
    if (isSessionEmployee()) {
        $emp_id = getSessionEmployeeId();
        if (!$emp_id) {
            echo json_encode(['status' => 'success', 'data' => ['request_status' => null]]);
            return;
        }
    } else {
        $emp_id = isset($_GET['employee_id']) ? (int)$_GET['employee_id'] : null;
        if (!$emp_id) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'employee_id required']);
            return;
        }
    }
    ensureBankingRequestsTable($conn);
    $stmt = $conn->prepare("SELECT id, status, requested_at, reviewed_at FROM banking_update_requests WHERE employee_id = ? ORDER BY id DESC LIMIT 1");
    $stmt->bind_param("i", $emp_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    echo json_encode(['status' => 'success', 'data' => [
        'request_status' => $row ? $row['status'] : null,
        'request_id' => $row ? $row['id'] : null,
        'requested_at' => $row ? $row['requested_at'] : null,
        'reviewed_at' => $row ? $row['reviewed_at'] : null
    ]]);
}

function getPendingBankingRequests($conn) {
    $ut = $_SESSION['user_type'] ?? '';
    if ($ut !== 'admin' && $ut !== 'employer') {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
        return;
    }
    ensureBankingRequestsTable($conn);
    $employee_id = isset($_GET['employee_id']) ? (int)$_GET['employee_id'] : null;
    if ($employee_id) {
        $stmt = $conn->prepare("SELECT r.id, r.employee_id, r.status, r.requested_at, r.reviewed_at, e.full_name, e.employee_code FROM banking_update_requests r JOIN employees e ON r.employee_id = e.employee_id WHERE r.employee_id = ? AND r.status = 'pending' ORDER BY r.id DESC");
        $stmt->bind_param("i", $employee_id);
        $stmt->execute();
        $result = $stmt->get_result();
    } else {
        $result = $conn->query("SELECT r.id, r.employee_id, r.status, r.requested_at, r.reviewed_at, e.full_name, e.employee_code FROM banking_update_requests r JOIN employees e ON r.employee_id = e.employee_id WHERE r.status = 'pending' ORDER BY r.requested_at DESC");
    }
    $list = [];
    while ($row = $result->fetch_assoc()) $list[] = $row;
    if (isset($stmt)) $stmt->close();
    echo json_encode(['status' => 'success', 'data' => $list]);
}

function requestBankingUpdate($conn, $data) {
    if (isSessionEmployee()) {
        $emp_id = getSessionEmployeeId();
        if (!$emp_id) {
            http_response_code(403);
            echo json_encode(['status' => 'error', 'message' => 'Not logged in as employee']);
            return;
        }
    } else {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'Only employees can request banking updates']);
        return;
    }
    ensureBankingRequestsTable($conn);
    $stmt = $conn->prepare("SELECT id FROM banking_update_requests WHERE employee_id = ? AND status = 'pending' LIMIT 1");
    $stmt->bind_param("i", $emp_id);
    $stmt->execute();
    if ($stmt->get_result()->fetch_assoc()) {
        $stmt->close();
        echo json_encode(['status' => 'error', 'message' => 'You already have a pending request']);
        return;
    }
    $stmt->close();
    $stmt = $conn->prepare("INSERT INTO banking_update_requests (employee_id, status) VALUES (?, 'pending')");
    $stmt->bind_param("i", $emp_id);
    if ($stmt->execute()) {
        $stmt->close();
        echo json_encode(['status' => 'success', 'message' => 'Banking update request sent to HR. You will be notified when it is approved.']);
    } else {
        $stmt->close();
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Failed to submit request']);
    }
}

function approveBankingRequest($conn, $data) {
    $ut = $_SESSION['user_type'] ?? '';
    if ($ut !== 'admin' && $ut !== 'employer') {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
        return;
    }
    $request_id = isset($data['request_id']) ? (int)$data['request_id'] : 0;
    if (!$request_id) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'request_id required']);
        return;
    }
    ensureBankingRequestsTable($conn);
    $stmt = $conn->prepare("UPDATE banking_update_requests SET status = 'approved', reviewed_by = ?, reviewed_at = NOW() WHERE id = ? AND status = 'pending'");
    $admin_id = $_SESSION['user_id'] ?? 0;
    $stmt->bind_param("ii", $admin_id, $request_id);
    if ($stmt->execute() && $stmt->affected_rows > 0) {
        $stmt->close();
        echo json_encode(['status' => 'success', 'message' => 'Request approved. Employee can now update their banking details.']);
    } else {
        $stmt->close();
        echo json_encode(['status' => 'error', 'message' => 'Request not found or already processed']);
    }
}

function declineBankingRequest($conn, $data) {
    $ut = $_SESSION['user_type'] ?? '';
    if ($ut !== 'admin' && $ut !== 'employer') {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
        return;
    }
    $request_id = isset($data['request_id']) ? (int)$data['request_id'] : 0;
    if (!$request_id) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'request_id required']);
        return;
    }
    ensureBankingRequestsTable($conn);
    $stmt = $conn->prepare("UPDATE banking_update_requests SET status = 'declined', reviewed_by = ?, reviewed_at = NOW() WHERE id = ? AND status = 'pending'");
    $admin_id = $_SESSION['user_id'] ?? 0;
    $stmt->bind_param("ii", $admin_id, $request_id);
    if ($stmt->execute() && $stmt->affected_rows > 0) {
        $stmt->close();
        echo json_encode(['status' => 'success', 'message' => 'Request declined.']);
    } else {
        $stmt->close();
        echo json_encode(['status' => 'error', 'message' => 'Request not found or already processed']);
    }
}

function saveBankingDetails($conn, $data) {
    if (isSessionEmployee()) {
        $emp_id = getSessionEmployeeId();
        if (!$emp_id) {
            http_response_code(403);
            echo json_encode(['status' => 'error', 'message' => 'Not logged in']);
            return;
        }
    } else {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'Only employees can save their banking details']);
        return;
    }
    $bank_name = $data['bank_name'] ?? '';
    $bank_account_number = $data['bank_account_number'] ?? '';
    $branch_code = $data['branch_code'] ?? '';
    ensureBankingRequestsTable($conn);
    $stmt = $conn->prepare("SELECT id FROM banking_update_requests WHERE employee_id = ? AND status = 'approved' ORDER BY id DESC LIMIT 1");
    $stmt->bind_param("i", $emp_id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$row) {
        echo json_encode(['status' => 'error', 'message' => 'You need an approved request from HR before you can update banking details.']);
        return;
    }
    $request_id = $row['id'];
    $stmt = $conn->prepare("UPDATE employees SET bank_name = ?, bank_account_number = ?, branch_code = ?, updated_at = NOW() WHERE employee_id = ?");
    $stmt->bind_param("sssi", $bank_name, $bank_account_number, $branch_code, $emp_id);
    if (!$stmt->execute()) {
        $stmt->close();
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Failed to update banking details']);
        return;
    }
    $stmt->close();
    $stmt = $conn->prepare("UPDATE banking_update_requests SET status = 'completed' WHERE id = ?");
    $stmt->bind_param("i", $request_id);
    $stmt->execute();
    $stmt->close();
    echo json_encode(['status' => 'success', 'message' => 'Banking details updated successfully. They will appear on your profile and for HR.']);
}

?>
