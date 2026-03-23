<?php
// Delete Document
header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 0);

// Check request method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

// Get JSON data
$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['filename'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Filename is required']);
    exit;
}

$filename = sanitizeInput($data['filename']);
$docsDir = __DIR__ . '/documents';
$filePath = $docsDir . '/' . $filename;

// Security checks
if (!file_exists($filePath) || !is_file($filePath)) {
    http_response_code(404);
    echo json_encode(['error' => 'File not found']);
    exit;
}

// Verify file is in correct directory (prevent directory traversal)
if (realpath($filePath) === false || strpos(realpath($filePath), realpath($docsDir)) !== 0) {
    http_response_code(403);
    echo json_encode(['error' => 'Invalid file path']);
    exit;
}

// Don't allow deleting README.md
if ($filename === 'README.md') {
    http_response_code(403);
    echo json_encode(['error' => 'Cannot delete README file']);
    exit;
}

// Delete the file
if (unlink($filePath)) {
    http_response_code(200);
    echo json_encode(['success' => true, 'message' => 'Document deleted successfully']);
} else {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to delete file']);
}

function sanitizeInput($input) {
    return htmlspecialchars(stripslashes($input), ENT_QUOTES, 'UTF-8');
}
?>
