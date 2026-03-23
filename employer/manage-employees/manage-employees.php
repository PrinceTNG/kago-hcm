<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Database configuration
$host = 'localhost';
$dbname = 'humancapital2';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo json_encode([
        'success' => false, 
        'message' => 'Database connection failed: ' . $e->getMessage()
    ]);
    exit;
}

// Handle CORS preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// GET - Load documents and employees
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (isset($_GET['action']) && $_GET['action'] === 'get_employees') {
        try {
            // Get all active employees
            $stmt = $pdo->query("
                SELECT employee_code as id, full_name as name, position, department 
                FROM employees 
                WHERE status = 'active' 
                ORDER BY full_name
            ");
            
            $employees = $stmt->fetchAll();
            
            if (empty($employees)) {
                echo json_encode([
                    'success' => false, 
                    'message' => 'No active employees found in database'
                ]);
                exit;
            }
            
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
    
    // Get documents with filtering
    try {
        $type = $_GET['type'] ?? 'all';
        $search = $_GET['search'] ?? '';
        
        $query = "
            SELECT d.*, e.full_name as employee_name 
            FROM documents d 
            LEFT JOIN employees e ON d.employee_id = e.employee_code 
            WHERE 1=1
        ";
        
        $params = [];
        
        if ($type !== 'all') {
            $query .= " AND d.type = ?";
            $params[] = $type;
        }
        
        if (!empty($search)) {
            $query .= " AND (e.full_name LIKE ? OR e.employee_code LIKE ? OR d.name LIKE ?)";
            $searchTerm = "%$search%";
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }
        
        $query .= " ORDER BY d.upload_date DESC";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $documents = $stmt->fetchAll();
        
        echo json_encode([
            'success' => true,
            'documents' => $documents,
            'count' => count($documents)
        ]);
        
    } catch (PDOException $e) {
        // If documents table doesn't exist yet, return empty array
        echo json_encode([
            'success' => true,
            'documents' => [],
            'message' => 'No documents found'
        ]);
    }
    exit;
}

// POST - Upload document
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $employeeId = $_POST['employeeId'] ?? '';
        $docType = $_POST['docType'] ?? '';
        $documentName = $_POST['documentName'] ?? '';
        
        if (empty($employeeId) || empty($docType) || empty($_FILES['document'])) {
            echo json_encode(['success' => false, 'message' => 'Missing required fields']);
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
        
        $maxSize = 10 * 1024 * 1024;
        if ($fileSize > $maxSize) {
            echo json_encode(['success' => false, 'message' => 'File too large (max 10MB)']);
            exit;
        }
        
        $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $allowedExtensions = [];
        $uploadDir = '';
        
        switch ($docType) {
            case 'payslip':
                $allowedExtensions = ['pdf'];
                $uploadDir = 'uploads/payslips/';
                break;
            case 'contract':
                $allowedExtensions = ['doc', 'docx', 'pdf'];
                $uploadDir = 'uploads/contracts/';
                break;
            case 'employee-doc':
                $allowedExtensions = ['zip'];
                $uploadDir = 'uploads/employee-docs/';
                break;
            default:
                echo json_encode(['success' => false, 'message' => 'Invalid document type']);
                exit;
        }
        
        if (!in_array($fileExt, $allowedExtensions)) {
            $allowedStr = implode(', ', $allowedExtensions);
            echo json_encode(['success' => false, 'message' => "Invalid file type. Allowed: $allowedStr"]);
            exit;
        }
        
        // Create upload directory if it doesn't exist
        $fullUploadDir = dirname(__FILE__) . '/' . $uploadDir;
        if (!file_exists($fullUploadDir)) {
            mkdir($fullUploadDir, 0777, true);
        }
        
        // Generate unique filename
        $newFileName = uniqid() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $fileName);
        $uploadPath = $fullUploadDir . $newFileName;
        $relativePath = $uploadDir . $newFileName;
        
        // Move uploaded file
        if (move_uploaded_file($fileTmpName, $uploadPath)) {
            // Verify employee exists
            $stmt = $pdo->prepare("
                SELECT employee_code, full_name 
                FROM employees 
                WHERE employee_code = ? AND status = 'active'
            ");
            $stmt->execute([$employeeId]);
            $employee = $stmt->fetch();
            
            if (!$employee) {
                unlink($uploadPath); // Clean up uploaded file
                echo json_encode(['success' => false, 'message' => 'Employee not found or inactive']);
                exit;
            }
            
            // Create documents table if it doesn't exist
            $checkTable = $pdo->query("SHOW TABLES LIKE 'documents'");
            if ($checkTable->rowCount() == 0) {
                $createTableSQL = "
                    CREATE TABLE documents (
                        id VARCHAR(20) PRIMARY KEY,
                        employee_id VARCHAR(20) NOT NULL,
                        name VARCHAR(255) NOT NULL,
                        type ENUM('payslip', 'contract', 'employee-doc') NOT NULL,
                        file_path VARCHAR(500) NOT NULL,
                        file_size INT NOT NULL,
                        upload_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                        FOREIGN KEY (employee_id) REFERENCES employees(employee_code) ON DELETE CASCADE,
                        INDEX idx_type (type),
                        INDEX idx_employee (employee_id)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
                ";
                $pdo->exec($createTableSQL);
            }
            
            // Insert into database
            $stmt = $pdo->prepare("
                INSERT INTO documents 
                (id, employee_id, name, type, file_path, file_size) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            
            $docId = 'DOC' . uniqid();
            $stmt->execute([
                $docId,
                $employeeId,
                $documentName ?: $fileName,
                $docType,
                $relativePath,  // Store relative path
                $fileSize
            ]);
            
            echo json_encode([
                'success' => true,
                'message' => 'Document uploaded successfully',
                'document' => [
                    'id' => $docId,
                    'employeeId' => $employeeId,
                    'employeeName' => $employee['full_name'],
                    'name' => $documentName ?: $fileName,
                    'type' => $docType,
                    'date' => date('Y-m-d'),
                    'size' => formatFileSize($fileSize),
                    'filePath' => $relativePath
                ]
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to move uploaded file']);
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
    exit;
}

// DELETE - Delete document
if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    parse_str(file_get_contents("php://input"), $deleteVars);
    $docId = $deleteVars['id'] ?? '';
    $type = $deleteVars['type'] ?? '';
    
    if (empty($docId) || empty($type)) {
        echo json_encode(['success' => false, 'message' => 'Missing document ID or type']);
        exit;
    }
    
    try {
        $stmt = $pdo->prepare("SELECT file_path FROM documents WHERE id = ? AND type = ?");
        $stmt->execute([$docId, $type]);
        $doc = $stmt->fetch();
        
        if ($doc) {
            // Get full path
            $relativePath = $doc['file_path'];
            $fullPath = dirname(__FILE__) . '/' . $relativePath;
            
            $stmt = $pdo->prepare("DELETE FROM documents WHERE id = ? AND type = ?");
            $stmt->execute([$docId, $type]);
            
            if (file_exists($fullPath)) {
                unlink($fullPath);
            }
            
            echo json_encode(['success' => true, 'message' => 'Document deleted successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Document not found']);
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
    exit;
}

function formatFileSize($bytes) {
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 1) . ' MB';
    } elseif ($bytes >= 1024) {
        return number_format($bytes / 1024, 1) . ' KB';
    } else {
        return $bytes . ' bytes';
    }
}
?>