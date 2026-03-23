<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS, PATCH');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Credentials: true');

// Require database connection
require_once '../config/database.php';

// Handle CORS preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

try {
    $database = new Database();
    $pdo = $database->getConnection();
} catch (Exception $e) {
    echo json_encode([
        'success' => false, 
        'message' => 'Database connection failed: ' . $e->getMessage()
    ]);
    exit;
}

// Helper function to get employee ID from employee_code
function getEmployeeIdByCode($pdo, $employeeCode) {
    $stmt = $pdo->prepare("SELECT employee_id FROM employees WHERE employee_code = ? AND employment_status = 'active'");
    $stmt->execute([$employeeCode]);
    $result = $stmt->fetch();
    return $result ? $result['employee_id'] : null;
}

// GET - Load documents and employees
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Download a specific document
    if (isset($_GET['action']) && $_GET['action'] === 'download' && isset($_GET['document_id'])) {
        try {
            $documentId = $_GET['document_id'];
            
            $stmt = $pdo->prepare("
                SELECT d.*, e.full_name, e.employee_code
                FROM employee_documents d
                INNER JOIN employees e ON d.employee_id = e.employee_id
                WHERE d.document_id = ?
            ");
            $stmt->execute([$documentId]);
            $document = $stmt->fetch();
            
            if (!$document) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Document not found']);
                exit;
            }
            
            $filePath = $document['document_url'];
            
            // Check if file exists
            if (!file_exists($filePath)) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'File not found on server']);
                exit;
            }
            
            // Set appropriate headers for download
            $fileName = $document['document_name'] . '.' . pathinfo($filePath, PATHINFO_EXTENSION);
            
            header('Content-Description: File Transfer');
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . $fileName . '"');
            header('Expires: 0');
            header('Cache-Control: must-revalidate');
            header('Pragma: public');
            header('Content-Length: ' . filesize($filePath));
            
            readfile($filePath);
            exit;
            
        } catch (PDOException $e) {
            echo json_encode([
                'success' => false, 
                'message' => 'Error downloading document: ' . $e->getMessage()
            ]);
            exit;
        }
    }
    
    // Get employee list for dropdown
    if (isset($_GET['action']) && $_GET['action'] === 'get_employees') {
        try {
            $stmt = $pdo->query("
                SELECT employee_id, employee_code, full_name, position, department 
                FROM employees 
                WHERE employment_status = 'active' 
                ORDER BY full_name
            ");
            
            $employees = $stmt->fetchAll();
            
            echo json_encode([
                'success' => true,
                'employees' => $employees,
                'count' => count($employees)
            ]);
            
        } catch (PDOException $e) {
            echo json_encode([
                'success' => false, 
                'message' => 'Error loading employees: ' . $e->getMessage()
            ]);
        }
        exit;
    }
    
    // Get document types
    if (isset($_GET['action']) && $_GET['action'] === 'get_document_types') {
        echo json_encode([
            'success' => true,
            'types' => [
                ['value' => 'id', 'label' => 'ID Document'],
                ['value' => 'qualification', 'label' => 'Qualification'],
                ['value' => 'contract', 'label' => 'Employment Contract'],
                ['value' => 'payslip', 'label' => 'Payslip'],
                ['value' => 'medical', 'label' => 'Medical Certificate'],
                ['value' => 'tax', 'label' => 'Tax Document'],
                ['value' => 'bank', 'label' => 'Bank Details'],
                ['value' => 'other', 'label' => 'Other']
            ]
        ]);
        exit;
    }
    
    // Get documents with filtering
    try {
        $type = $_GET['type'] ?? 'all';
        $search = $_GET['search'] ?? '';
        $employeeId = $_GET['employee_id'] ?? '';
        $page = $_GET['page'] ?? 1;
        $limit = $_GET['limit'] ?? 20;
        $offset = ($page - 1) * $limit;
        
        $query = "
            SELECT 
                d.document_id,
                d.document_name,
                d.document_type,
                d.document_url,
                d.file_size,
                d.file_type,
                d.expiry_date,
                d.verified,
                d.created_at,
                e.employee_id,
                e.employee_code,
                e.full_name as employee_name,
                e.position,
                e.department
            FROM employee_documents d 
            INNER JOIN employees e ON d.employee_id = e.employee_id 
            WHERE 1=1
        ";
        
        $countQuery = "
            SELECT COUNT(*) as total 
            FROM employee_documents d 
            INNER JOIN employees e ON d.employee_id = e.employee_id 
            WHERE 1=1
        ";
        
        $params = [];
        $countParams = [];
        
        if ($type !== 'all') {
            $query .= " AND d.document_type = ?";
            $countQuery .= " AND d.document_type = ?";
            $params[] = $type;
            $countParams[] = $type;
        }
        
        if (!empty($search)) {
            $query .= " AND (e.full_name LIKE ? OR e.employee_code LIKE ? OR d.document_name LIKE ?)";
            $countQuery .= " AND (e.full_name LIKE ? OR e.employee_code LIKE ? OR d.document_name LIKE ?)";
            $searchTerm = "%$search%";
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $countParams[] = $searchTerm;
            $countParams[] = $searchTerm;
            $countParams[] = $searchTerm;
        }
        
        if (!empty($employeeId)) {
            $query .= " AND d.employee_id = ?";
            $countQuery .= " AND d.employee_id = ?";
            $params[] = $employeeId;
            $countParams[] = $employeeId;
        }
        
        $query .= " ORDER BY d.created_at DESC LIMIT ? OFFSET ?";
        $params[] = (int)$limit;
        $params[] = (int)$offset;
        
        // Get total count
        $stmt = $pdo->prepare($countQuery);
        $stmt->execute($countParams);
        $totalResult = $stmt->fetch();
        $total = $totalResult['total'];
        
        // Get documents
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $documents = $stmt->fetchAll();
        
        // Format document data
        foreach ($documents as &$doc) {
            $doc['download_url'] = $_SERVER['REQUEST_URI'] . '?action=download&document_id=' . $doc['document_id'];
            $doc['file_size_formatted'] = formatFileSize($doc['file_size']);
            $doc['upload_date'] = date('Y-m-d H:i', strtotime($doc['created_at']));
            
            // Determine icon based on file type
            $ext = pathinfo($doc['document_url'], PATHINFO_EXTENSION);
            $doc['file_icon'] = getFileIcon($ext);
        }
        
        echo json_encode([
            'success' => true,
            'documents' => $documents,
            'count' => count($documents),
            'total' => $total,
            'page' => (int)$page,
            'total_pages' => ceil($total / $limit)
        ]);
        
    } catch (PDOException $e) {
        // If employee_documents table doesn't exist yet, return empty array
        error_log('Error loading documents: ' . $e->getMessage());
        echo json_encode([
            'success' => true,
            'documents' => [],
            'count' => 0,
            'total' => 0,
            'message' => 'No documents found'
        ]);
    }
    exit;
}

// POST - Upload document
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $employeeCode = $_POST['employeeCode'] ?? '';
        $documentType = $_POST['documentType'] ?? '';
        $documentName = $_POST['documentName'] ?? '';
        $expiryDate = $_POST['expiryDate'] ?? null;
        
        if (empty($employeeCode) || empty($documentType) || empty($_FILES['document'])) {
            echo json_encode(['success' => false, 'message' => 'Missing required fields']);
            exit;
        }
        
        // Get employee ID from employee_code
        $employeeId = getEmployeeIdByCode($pdo, $employeeCode);
        if (!$employeeId) {
            echo json_encode(['success' => false, 'message' => 'Employee not found or inactive']);
            exit;
        }
        
        // Validate file
        $file = $_FILES['document'];
        $fileName = $file['name'];
        $fileTmpName = $file['tmp_name'];
        $fileSize = $file['size'];
        $fileError = $file['error'];
        
        if ($fileError !== UPLOAD_ERR_OK) {
            echo json_encode(['success' => false, 'message' => 'File upload error: ' . $fileError]);
            exit;
        }
        
        $maxSize = 10 * 1024 * 1024; // 10MB
        if ($fileSize > $maxSize) {
            echo json_encode(['success' => false, 'message' => 'File too large (max 10MB)']);
            exit;
        }
        
        $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $allowedExtensions = getAllowedExtensions($documentType);
        
        if (!in_array($fileExt, $allowedExtensions)) {
            $allowedStr = implode(', ', $allowedExtensions);
            echo json_encode(['success' => false, 'message' => "Invalid file type. Allowed: $allowedStr"]);
            exit;
        }
        
        // Create upload directory structure
        $year = date('Y');
        $month = date('m');
        $uploadDir = "uploads/documents/$year/$month/$employeeId/";
        $fullUploadDir = dirname(__FILE__) . '/' . $uploadDir;
        
        if (!file_exists($fullUploadDir)) {
            mkdir($fullUploadDir, 0777, true);
        }
        
        // Generate secure filename
        $uniqueId = uniqid();
        $safeName = preg_replace('/[^a-zA-Z0-9._-]/', '_', $fileName);
        $newFileName = $uniqueId . '_' . $safeName;
        $uploadPath = $fullUploadDir . $newFileName;
        $relativePath = $uploadDir . $newFileName;
        
        // Move uploaded file
        if (move_uploaded_file($fileTmpName, $uploadPath)) {
            // Get file type
            $fileType = mime_content_type($uploadPath);
            
            // Insert into employee_documents table
            $stmt = $pdo->prepare("
                INSERT INTO employee_documents 
                (employee_id, document_type, document_name, document_url, file_type, file_size, expiry_date, access_level) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $employeeId,
                $documentType,
                $documentName ?: pathinfo($fileName, PATHINFO_FILENAME),
                $relativePath,
                $fileType,
                $fileSize,
                $expiryDate ? date('Y-m-d', strtotime($expiryDate)) : null,
                'hr' // Default access level
            ]);
            
            $documentId = $pdo->lastInsertId();
            
            // Get employee details for response
            $stmt = $pdo->prepare("
                SELECT employee_code, full_name, position, department 
                FROM employees 
                WHERE employee_id = ?
            ");
            $stmt->execute([$employeeId]);
            $employee = $stmt->fetch();
            
            echo json_encode([
                'success' => true,
                'message' => 'Document uploaded successfully',
                'document' => [
                    'document_id' => $documentId,
                    'employee_code' => $employee['employee_code'],
                    'employee_name' => $employee['full_name'],
                    'document_name' => $documentName ?: $fileName,
                    'document_type' => $documentType,
                    'upload_date' => date('Y-m-d H:i:s'),
                    'file_size' => formatFileSize($fileSize),
                    'download_url' => $_SERVER['REQUEST_URI'] . '?action=download&document_id=' . $documentId
                ]
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to move uploaded file']);
        }
    } catch (PDOException $e) {
        error_log('Database error: ' . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    } catch (Exception $e) {
        error_log('Error: ' . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
    exit;
}

// PATCH - Update document verification status
if ($_SERVER['REQUEST_METHOD'] === 'PATCH') {
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($input['document_id']) || !isset($input['verified']) || !isset($input['admin_id'])) {
            echo json_encode(['success' => false, 'message' => 'Missing required fields']);
            exit;
        }
        
        $stmt = $pdo->prepare("
            UPDATE employee_documents 
            SET verified = ?, verified_by = ?, verified_date = CURDATE() 
            WHERE document_id = ?
        ");
        
        $stmt->execute([
            $input['verified'] ? 1 : 0,
            $input['admin_id'],
            $input['document_id']
        ]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Document verification status updated'
        ]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error updating document: ' . $e->getMessage()]);
    }
    exit;
}

// DELETE - Delete document
if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        $documentId = $input['document_id'] ?? '';
        
        if (empty($documentId)) {
            echo json_encode(['success' => false, 'message' => 'Missing document ID']);
            exit;
        }
        
        // Get document details before deleting
        $stmt = $pdo->prepare("SELECT document_url FROM employee_documents WHERE document_id = ?");
        $stmt->execute([$documentId]);
        $document = $stmt->fetch();
        
        if (!$document) {
            echo json_encode(['success' => false, 'message' => 'Document not found']);
            exit;
        }
        
        $filePath = $document['document_url'];
        
        // Delete from database
        $stmt = $pdo->prepare("DELETE FROM employee_documents WHERE document_id = ?");
        $stmt->execute([$documentId]);
        
        // Delete file if it exists
        if (file_exists($filePath)) {
            unlink($filePath);
        }
        
        echo json_encode(['success' => true, 'message' => 'Document deleted successfully']);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
    exit;
}

// Helper functions
function formatFileSize($bytes) {
    if ($bytes == 0) return '0 Bytes';
    
    $units = ['Bytes', 'KB', 'MB', 'GB'];
    $i = floor(log($bytes, 1024));
    
    return round($bytes / pow(1024, $i), 2) . ' ' . $units[$i];
}

function getAllowedExtensions($documentType) {
    $extensions = [
        'id' => ['pdf', 'jpg', 'jpeg', 'png'],
        'qualification' => ['pdf', 'jpg', 'jpeg', 'png'],
        'contract' => ['pdf', 'doc', 'docx'],
        'payslip' => ['pdf', 'jpg', 'jpeg', 'png'],
        'medical' => ['pdf', 'jpg', 'jpeg', 'png'],
        'tax' => ['pdf'],
        'bank' => ['pdf', 'jpg', 'jpeg', 'png'],
        'other' => ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png', 'txt']
    ];
    
    return $extensions[$documentType] ?? $extensions['other'];
}

function getFileIcon($extension) {
    $icons = [
        'pdf' => 'fa-file-pdf',
        'doc' => 'fa-file-word',
        'docx' => 'fa-file-word',
        'xls' => 'fa-file-excel',
        'xlsx' => 'fa-file-excel',
        'jpg' => 'fa-file-image',
        'jpeg' => 'fa-file-image',
        'png' => 'fa-file-image',
        'txt' => 'fa-file-alt'
    ];
    
    return $icons[$extension] ?? 'fa-file';
}
?>