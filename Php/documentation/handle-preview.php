<?php
// Handle Document Preview
header('Content-Type: application/json');

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 0);

// Get document ID from request
$docId = isset($_GET['id']) ? sanitizeInput($_GET['id']) : null;

if (!$docId) {
    http_response_code(400);
    echo json_encode(['error' => 'Document ID is required']);
    exit;
}

// Document storage directory
$docsDir = __DIR__ . '/documents';

// Ensure directory exists
if (!is_dir($docsDir)) {
    mkdir($docsDir, 0755, true);
}

// Find file by document ID
$files = scandir($docsDir);
$foundFile = null;

foreach ($files as $file) {
    if ($file !== '.' && $file !== '..' && strpos($file, $docId) === 0) {
        $foundFile = $file;
        break;
    }
}

if (!$foundFile) {
    http_response_code(404);
    echo json_encode(['error' => 'Document not found']);
    exit;
}

$filePath = $docsDir . '/' . $foundFile;
$fileInfo = pathinfo($filePath);
$fileExtension = strtolower($fileInfo['extension']);

// Get file content based on type
$response = [
    'id' => $docId,
    'filename' => $foundFile,
    'type' => $fileExtension,
    'size' => filesize($filePath),
    'content' => null,
    'url' => 'documents/' . urlencode($foundFile)
];

// For text files, read content
if (in_array($fileExtension, ['txt', 'md', 'html'])) {
    $content = file_get_contents($filePath);
    // Limit content to first 5000 characters for preview
    $response['content'] = substr($content, 0, 5000);
    $response['hasMore'] = strlen($content) > 5000;
}

http_response_code(200);
echo json_encode($response);

function sanitizeInput($input) {
    return htmlspecialchars(stripslashes($input), ENT_QUOTES, 'UTF-8');
}
?>
