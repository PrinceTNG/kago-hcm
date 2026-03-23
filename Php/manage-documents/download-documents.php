<?php
// Database configuration
$host = 'localhost';
$dbname = 'humancapital2';
$username = 'root';
$password = '';


try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die('Database connection failed');
}

// Get document ID and type from query parameters
$docId = $_GET['id'] ?? '';
$docType = $_GET['type'] ?? '';

if (empty($docId) || empty($docType)) {
    die('Invalid request');
}

try {
    // Fetch document from database
    $stmt = $pdo->prepare("SELECT file_path, name FROM documents WHERE id = ? AND type = ?");
    $stmt->execute([$docId, $docType]);
    $document = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$document) {
        die('Document not found in database');
    }

    // Check if file exists
    $filePath = $document['file_path'];
    
    // Try to find the file in different possible locations
    if (!file_exists($filePath)) {
        // Try to reconstruct the path
        $basePath = dirname(__FILE__) . '/';
        
        // Check if it's a relative path
        if (strpos($filePath, 'uploads/') === 0) {
            $filePath = $basePath . $filePath;
        }
        
        // Check if it's just a filename
        if (basename($filePath) === $filePath) {
            $docTypeDir = '';
            switch ($docType) {
                case 'payslip': $docTypeDir = 'payslips/'; break;
                case 'contract': $docTypeDir = 'contracts/'; break;
                case 'employee-doc': $docTypeDir = 'employee-docs/'; break;
            }
            $filePath = $basePath . 'uploads/' . $docTypeDir . $filePath;
        }
    }

    if (!file_exists($filePath)) {
        die('File not found at: ' . $filePath);
    }

    // Set appropriate Content-Type based on file extension
    $fileName = $document['name'];
    $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    
    $contentTypes = [
        'pdf' => 'application/pdf',
        'doc' => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'zip' => 'application/zip'
    ];

    $contentType = $contentTypes[$fileExtension] ?? 'application/octet-stream';

    header('Content-Type: ' . $contentType);
    header('Content-Disposition: attachment; filename="' . $fileName . '"');
    header('Content-Length: ' . filesize($filePath));
    header('Cache-Control: must-revalidate');
    header('Pragma: public');
    header('Expires: 0');

    // Clear output buffer and send file
    ob_clean();
    flush();
    readfile($filePath);
    exit;
} catch (PDOException $e) {
    die('Database error: ' . $e->getMessage());
}
?>