<?php
/**
 * Document upload & manager API - humancapital2
 * GET: get_employees, get_my_documents (session), list (employer with filters)
 * POST: upload (employer: employeeId+docType; employee: session + doc_type)
 * PATCH: verify / reject document
 * DELETE: delete document
 */
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json');
// With credentials, browser requires a specific origin (not *). Reflect request origin.
if (!empty($_SERVER['HTTP_ORIGIN'])) {
    header('Access-Control-Allow-Origin: ' . $_SERVER['HTTP_ORIGIN']);
} else {
    header('Access-Control-Allow-Origin: *');
}
header('Access-Control-Allow-Methods: GET, POST, PATCH, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Credentials: true');

$host = 'localhost';
$dbname = 'humancapital2';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit(0);

function uploadRespond($ok, $msg, $doc = null) {
    $arr = ['success' => $ok, 'message' => $msg];
    if ($doc !== null) $arr['document'] = $doc;
    if (!empty($_POST['from_form'])) {
        header('Content-Type: text/html; charset=utf-8');
        echo '<!DOCTYPE html><html><body><script>try{window.parent.postMessage(' . json_encode($arr) . ',"*");}catch(e){}</script><p>Result sent. Return to your profile.</p></body></html>';
    } else {
        echo json_encode($arr);
    }
    exit;
}

ensureDocumentsTable($pdo);

// ----- GET -----
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? '';

    if ($action === 'get_employees') {
        try {
            $stmt = $pdo->query("
                SELECT employee_id, employee_code AS id, full_name AS name, position, department 
                FROM employees 
                WHERE (status = 'active' OR employment_status = 'active') 
                ORDER BY full_name
            ");
            $rows = $stmt->fetchAll();
            $employees = [];
            foreach ($rows as $r) {
                $employees[] = [
                    'id' => $r['id'],
                    'name' => $r['name'],
                    'employee_id' => (int)($r['employee_id'] ?? 0),
                    'employee_code' => $r['id'],
                    'full_name' => $r['name'],
                    'position' => $r['position'] ?? '',
                    'department' => $r['department'] ?? ''
                ];
            }
            echo json_encode(['success' => true, 'employees' => $employees, 'count' => count($employees)]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Error loading employees']);
        }
        exit;
    }

    if ($action === 'get_my_documents') {
        $empCode = $_GET['employee_code'] ?? '';
        if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true && ($_SESSION['user_type'] ?? '') === 'employee') {
            $empCode = $empCode ?: ($_SESSION['employee_code'] ?? '');
            if (!$empCode) {
                $empId = (int)($_SESSION['employee_id'] ?? $_SESSION['user_id'] ?? 0);
                if ($empId > 0) {
                    $stmt = $pdo->prepare("SELECT employee_code FROM employees WHERE employee_id = ?");
                    $stmt->execute([$empId]);
                    $row = $stmt->fetch();
                    $empCode = $row['employee_code'] ?? '';
                }
            }
        }
        if (!$empCode) {
            echo json_encode(['success' => false, 'message' => 'Employee not identified. Pass employee_code or log in again.']);
            exit;
        }
        // Ensure the code exists in employees (avoid arbitrary enumeration)
        $check = $pdo->prepare("SELECT employee_id FROM employees WHERE employee_code = ? LIMIT 1");
        $check->execute([$empCode]);
        if (!$check->fetch()) {
            echo json_encode(['success' => true, 'documents' => []]);
            exit;
        }
        try {
            $stmt = $pdo->prepare("
                SELECT d.id, d.employee_id, d.name, d.type, d.file_path, d.file_size, d.upload_date, d.status 
                FROM documents d 
                WHERE d.employee_id = ? 
                ORDER BY d.upload_date DESC
            ");
            $stmt->execute([$empCode]);
            $list = $stmt->fetchAll();
            $out = [];
            foreach ($list as $d) {
                $out[] = [
                    'id' => $d['id'],
                    'name' => $d['name'],
                    'type' => $d['type'],
                    'type_label' => docTypeLabel($d['type']),
                    'file_path' => $d['file_path'],
                    'file_size' => (int)$d['file_size'],
                    'upload_date' => $d['upload_date'],
                    'status' => $d['status'] ?? 'pending',
                    'verified' => ($d['status'] ?? 'pending') === 'verified'
                ];
            }
            echo json_encode(['success' => true, 'documents' => $out]);
        } catch (PDOException $e) {
            echo json_encode(['success' => true, 'documents' => []]);
        }
        exit;
    }

    if ($action === 'download') {
        $id = $_GET['id'] ?? $_GET['document_id'] ?? '';
        $type = $_GET['type'] ?? '';
        if (!$id || !$type) {
            header('HTTP/1.1 400 Bad Request');
            echo json_encode(['success' => false, 'message' => 'Missing id or type']);
            exit;
        }
        $stmt = $pdo->prepare("SELECT file_path, name FROM documents WHERE id = ? AND type = ?");
        $stmt->execute([$id, $type]);
        $doc = $stmt->fetch();
        if (!$doc) {
            header('HTTP/1.1 404 Not Found');
            exit;
        }
        $base = dirname(__FILE__) . '/';
        $path = $base . $doc['file_path'];
        if (strpos($doc['file_path'], 'uploads/') === 0) $path = $base . $doc['file_path'];
        if (!file_exists($path)) {
            header('HTTP/1.1 404 Not Found');
            exit;
        }
        $ext = strtolower(pathinfo($doc['name'], PATHINFO_EXTENSION));
        $ct = ['pdf' => 'application/pdf', 'doc' => 'application/msword', 'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'zip' => 'application/zip'];
        header('Content-Type: ' . ($ct[$ext] ?? 'application/octet-stream'));
        header('Content-Disposition: attachment; filename="' . basename($doc['name']) . '"');
        header('Content-Length: ' . filesize($path));
        readfile($path);
        exit;
    }

    // Employer: list all documents with filters
    $type = $_GET['type'] ?? 'all';
    $search = $_GET['search'] ?? '';
    $employeeId = $_GET['employee_id'] ?? '';
    $statusFilter = $_GET['status'] ?? '';

    $query = "
        SELECT d.id, d.employee_id, d.name, d.type, d.file_path, d.file_size, d.upload_date, d.status,
               e.full_name as employee_name, e.employee_code, e.department
        FROM documents d
        LEFT JOIN employees e ON d.employee_id = e.employee_code
        WHERE d.status != 'draft'
    ";
    $params = [];
    if ($type !== 'all') { $query .= " AND d.type = ?"; $params[] = $type; }
    if ($statusFilter !== '') { $query .= " AND d.status = ?"; $params[] = $statusFilter; }
    if ($employeeId !== '') { $query .= " AND d.employee_id = ?"; $params[] = $employeeId; }
    if ($search !== '') {
        $query .= " AND (e.full_name LIKE ? OR e.employee_code LIKE ? OR d.name LIKE ?)";
        $s = "%$search%";
        $params[] = $s; $params[] = $s; $params[] = $s;
    }
    $query .= " ORDER BY d.upload_date DESC";

    try {
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        $documents = [];
        foreach ($rows as $d) {
            $documents[] = [
                'document_id' => $d['id'],
                'id' => $d['id'],
                'document_name' => $d['name'],
                'document_type' => $d['type'],
                'employee_name' => $d['employee_name'],
                'employee_code' => $d['employee_code'],
                'department' => $d['department'],
                'upload_date' => $d['upload_date'],
                'file_size' => (int)$d['file_size'],
                'file_size_formatted' => formatFileSize((int)$d['file_size']),
                'verified' => ($d['status'] ?? 'pending') === 'verified',
                'status' => $d['status'] ?? 'pending',
                'file_icon' => 'bi-file-earmark-text'
            ];
        }
        echo json_encode(['success' => true, 'documents' => $documents, 'count' => count($documents)]);
    } catch (PDOException $e) {
        echo json_encode(['success' => true, 'documents' => []]);
    }
    exit;
}

// ----- POST Upload -----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // If POST body is empty, PHP may have rejected it (e.g. upload_max_filesize / post_max_size exceeded)
    if (empty($_POST) && empty($_FILES)) {
        uploadRespond(false, 'File too large (server limit) or no data received. Try a file under 8MB, or ask admin to increase upload_max_filesize and post_max_size in php.ini.');
    }

    $employeeId = $_POST['employeeId'] ?? $_POST['employeeCode'] ?? '';
    $docType = $_POST['docType'] ?? $_POST['documentType'] ?? '';
    $documentName = trim($_POST['documentName'] ?? $_POST['document_name'] ?? '');
    $source = $_POST['source'] ?? 'employer';

    if ($source === 'employee') {
        // Prefer session, but fall back to employeeCode passed from frontend
        $employeeCodeFromPost = $_POST['employeeCode'] ?? '';
        if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true && ($_SESSION['user_type'] ?? '') === 'employee') {
            $employeeId = $_SESSION['employee_code'] ?? $employeeCodeFromPost;
            if (!$employeeId) {
                $eid = (int)($_SESSION['employee_id'] ?? $_SESSION['user_id'] ?? 0);
                if ($eid > 0) {
                    $s = $pdo->prepare("SELECT employee_code FROM employees WHERE employee_id = ?");
                    $s->execute([$eid]);
                    $r = $s->fetch();
                    $employeeId = $r['employee_code'] ?? '';
                }
            }
        } else {
            // No valid employee session; allow fallback if employeeCode was provided
            if ($employeeCodeFromPost) {
                $employeeId = $employeeCodeFromPost;
            } else {
                uploadRespond(false, 'Not logged in as employee and no employee code provided. Please log in again from the login page.');
            }
        }
        if (!$employeeId) {
            uploadRespond(false, 'Could not identify employee. Please log out and log in again.');
        }
    }

    $file = $_FILES['document'] ?? $_FILES['file'] ?? null;
    if (empty($file) || empty($file['name']) || !isset($file['tmp_name'])) {
        $uploadError = isset($_FILES['document']['error']) ? $_FILES['document']['error'] : (isset($_FILES['file']['error']) ? $_FILES['file']['error'] : null);
        $errMsg = 'No file received. ';
        if ($uploadError !== null) {
            if ($uploadError === UPLOAD_ERR_INI_SIZE || $uploadError === UPLOAD_ERR_FORM_SIZE) $errMsg = 'File too large (max 10MB). ';
            elseif ($uploadError === UPLOAD_ERR_PARTIAL) $errMsg = 'File only partially uploaded. ';
            elseif ($uploadError === UPLOAD_ERR_NO_FILE) $errMsg = 'No file selected. ';
        }
        uploadRespond(false, $errMsg . 'Check file size and try again.');
    }

    if (empty($employeeId) || empty($docType)) {
        uploadRespond(false, 'Missing required fields (employee, type)');
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errMsg = 'File upload error';
        if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) $errMsg = 'File too large (max 10MB)';
        elseif ($file['error'] === UPLOAD_ERR_PARTIAL) $errMsg = 'File only partially uploaded';
        uploadRespond(false, $errMsg);
    }
    if ($file['size'] > 10 * 1024 * 1024) {
        uploadRespond(false, 'File too large (max 10MB)');
    }

    $allowedTypes = [
        'contract' => ['doc', 'docx', 'pdf'],
        'payslip' => ['pdf'],
        'employee-doc' => ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'zip'],
        'id_document' => ['pdf', 'jpg', 'jpeg', 'png'],
        'tax' => ['pdf'],
        'qualification' => ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'],
        'other' => ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png']
    ];
    $docType = strtolower($docType);
    $map = ['id' => 'id_document', 'bank' => 'other', 'medical' => 'other'];
    if (isset($map[$docType])) $docType = $map[$docType];
    if (!isset($allowedTypes[$docType])) $docType = 'other';
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedTypes[$docType])) {
        uploadRespond(false, 'Invalid file type for this document category');
    }

    $uploadDir = 'uploads/employee-docs/';
    $fullDir = dirname(__FILE__) . '/' . $uploadDir;
    if (!is_dir($fullDir)) {
        if (!@mkdir($fullDir, 0777, true)) {
            uploadRespond(false, 'Upload folder could not be created. Contact administrator.');
        }
    }
    if (!is_writable($fullDir)) {
        uploadRespond(false, 'Upload folder is not writable. Contact administrator.');
    }
    $newName = uniqid() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $file['name']);
    $relPath = $uploadDir . $newName;
    $fullPath = $fullDir . $newName;

    if (!move_uploaded_file($file['tmp_name'], $fullPath)) {
        uploadRespond(false, 'Failed to save file');
    }

    $stmt = $pdo->prepare("SELECT employee_code, full_name FROM employees WHERE employee_code = ?");
    $stmt->execute([$employeeId]);
    $emp = $stmt->fetch();
    if (!$emp) {
        @unlink($fullPath);
        uploadRespond(false, 'Employee not found');
    }

    $docId = 'DOC' . uniqid();
    $displayName = $documentName ?: $file['name'];
    $status = ($source === 'employee') ? 'draft' : 'pending';

    $stmt = $pdo->prepare("INSERT INTO documents (id, employee_id, name, type, file_path, file_size, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$docId, $employeeId, $displayName, $docType, $relPath, (int)$file['size'], $status]);

    $msg = $source === 'employee'
        ? 'Document saved. Click "Submit for review" to send it to your employer\'s document manager.'
        : 'Document uploaded successfully.';
    uploadRespond(true, $msg, ['id' => $docId, 'name' => $displayName, 'type' => $docType, 'status' => $status]);
}

// ----- PATCH Verify / Reject / Submit for review (employee) -----
if ($_SERVER['REQUEST_METHOD'] === 'PATCH') {
    $input = json_decode(file_get_contents('php://input'), true) ?: [];
    $id = $input['document_id'] ?? $input['id'] ?? '';
    $verified = $input['verified'] ?? null;
    $reject = isset($input['reject']) && $input['reject'];
    $submitForReview = isset($input['submit_for_review']) && $input['submit_for_review'];

    if (!$id) {
        echo json_encode(['success' => false, 'message' => 'Missing document id']);
        exit;
    }

    if ($submitForReview) {
        // Employee: submit draft to document manager (status -> pending)
        $empCodeInput = $input['employeeCode'] ?? $input['employee_code'] ?? '';
        $empCode = '';
        if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true && ($_SESSION['user_type'] ?? '') === 'employee') {
            $empCode = $_SESSION['employee_code'] ?? '';
            if (!$empCode && !empty($_SESSION['employee_id'])) {
                $s = $pdo->prepare("SELECT employee_code FROM employees WHERE employee_id = ?");
                $s->execute([(int)$_SESSION['employee_id']]);
                $r = $s->fetch();
                $empCode = $r['employee_code'] ?? '';
            }
        }
        // Fallback to employee code from request if session not available
        if (!$empCode && $empCodeInput) {
            $empCode = $empCodeInput;
        }
        if (!$empCode) {
            echo json_encode(['success' => false, 'message' => 'Employee not identified']);
            exit;
        }
        try {
            $stmt = $pdo->prepare("UPDATE documents SET status = 'pending' WHERE id = ? AND employee_id = ? AND status = 'draft'");
            $stmt->execute([$id, $empCode]);
            if ($stmt->rowCount()) {
                echo json_encode(['success' => true, 'message' => 'Document submitted for review. It is now in your employer\'s document manager.']);
            } else {
                $stmt = $pdo->prepare("SELECT status FROM documents WHERE id = ? AND employee_id = ?");
                $stmt->execute([$id, $empCode]);
                $row = $stmt->fetch();
                if ($row) {
                    echo json_encode(['success' => true, 'message' => 'Document was already submitted.']);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Document not found or you cannot submit it.']);
                }
            }
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Update failed']);
        }
        exit;
    }

    $newStatus = $reject ? 'rejected' : ($verified === true ? 'verified' : 'pending');
    try {
        $stmt = $pdo->prepare("UPDATE documents SET status = ?, reviewed_at = NOW() WHERE id = ?");
        $stmt->execute([$newStatus, $id]);
        if ($stmt->rowCount()) {
            echo json_encode(['success' => true, 'message' => $newStatus === 'verified' ? 'Document verified' : ($newStatus === 'rejected' ? 'Document rejected' : 'Updated')]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Document not found']);
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Update failed']);
    }
    exit;
}

// ----- DELETE -----
if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    $input = json_decode(file_get_contents('php://input'), true) ?: [];
    $docId = $input['document_id'] ?? $input['id'] ?? $_GET['id'] ?? '';
    $type = $input['type'] ?? $_GET['type'] ?? '';

    if (!$docId) {
        echo json_encode(['success' => false, 'message' => 'Missing document id']);
        exit;
    }
    try {
        $stmt = $pdo->prepare("SELECT file_path, type FROM documents WHERE id = ?");
        $stmt->execute([$docId]);
        $doc = $stmt->fetch();
        if (!$doc) {
            echo json_encode(['success' => false, 'message' => 'Document not found']);
            exit;
        }
        $type = $doc['type'];
        $fullPath = dirname(__FILE__) . '/' . $doc['file_path'];
        $pdo->prepare("DELETE FROM documents WHERE id = ?")->execute([$docId]);
        if (file_exists($fullPath)) @unlink($fullPath);
        echo json_encode(['success' => true, 'message' => 'Document deleted']);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Delete failed']);
    }
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid request']);

function ensureDocumentsTable($pdo) {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS documents (
            id VARCHAR(32) PRIMARY KEY,
            employee_id VARCHAR(50) NOT NULL,
            name VARCHAR(255) NOT NULL,
            type VARCHAR(50) NOT NULL,
            file_path VARCHAR(500) NOT NULL,
            file_size INT DEFAULT 0,
            status VARCHAR(20) DEFAULT 'pending',
            reviewed_at TIMESTAMP NULL,
            upload_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_employee (employee_id),
            INDEX idx_type (type),
            INDEX idx_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    try {
        $pdo->exec("ALTER TABLE documents ADD COLUMN status VARCHAR(20) DEFAULT 'pending'");
    } catch (PDOException $e) { /* already exists */ }
    try {
        $pdo->exec("ALTER TABLE documents ADD COLUMN reviewed_at TIMESTAMP NULL");
    } catch (PDOException $e) { /* already exists */ }
}

function docTypeLabel($type) {
    $m = ['contract' => 'Contract', 'payslip' => 'Payslip', 'employee-doc' => 'Document', 'id_document' => 'ID Document', 'tax' => 'Tax Document', 'qualification' => 'Qualification', 'other' => 'Other'];
    return $m[$type] ?? $type;
}

function formatFileSize($bytes) {
    if ($bytes >= 1048576) return number_format($bytes / 1048576, 1) . ' MB';
    if ($bytes >= 1024) return number_format($bytes / 1024, 1) . ' KB';
    return $bytes . ' bytes';
}
