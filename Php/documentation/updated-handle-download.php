<?php
// ============================================
// UPDATED HANDLE-DOWNLOAD.PHP
// ============================================
require_once 'generate-documentation.php';

// Handle Document Download
error_reporting(E_ALL);
ini_set('display_errors', 0);

// Get document ID from request
$docId = isset($_GET['id']) ? sanitizeInput($_GET['id']) : null;
$format = isset($_GET['format']) ? $_GET['format'] : 'file';

if (!$docId) {
    http_response_code(400);
    echo 'Document ID is required';
    exit;
}

// If requesting formatted documentation
if ($format === 'doc' || $format === 'print') {
    $generator = new DocumentationGenerator();
    
    ob_start();
    $generator->serveDocument($docId);
    $html = ob_get_clean();
    
    // Serve as HTML for printing
    header('Content-Type: text/html; charset=utf-8');
    echo $html;
    exit;
}

// Original file download logic below
$docsDir = __DIR__ . '/documents';

if (!is_dir($docsDir)) {
    http_response_code(404);
    echo 'Documents directory not found';
    exit;
}

$files = scandir($docsDir);
$foundFile = null;

foreach ($files as $file) {
    if ($file !== '.' && $file !== '..' && strpos($file, $docId) === 0) {
        $foundFile = $file;
        break;
    }
}

if (!$foundFile) {
    // If no file found, generate documentation instead
    $generator = new DocumentationGenerator();
    ob_start();
    $generator->serveDocument($docId);
    $html = ob_get_clean();
    header('Content-Type: text/html; charset=utf-8');
    echo $html;
    exit;
}

$filePath = $docsDir . '/' . $foundFile;

if (!file_exists($filePath) || !is_readable($filePath)) {
    http_response_code(404);
    echo 'File not found or not readable';
    exit;
}

$fileInfo = pathinfo($filePath);
$fileSize = filesize($filePath);
$fileName = $fileInfo['basename'];

header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . urlencode($fileName) . '"');
header('Content-Length: ' . $fileSize);
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

readfile($filePath);
exit;

function sanitizeInput($input) {
    return htmlspecialchars(stripslashes($input), ENT_QUOTES, 'UTF-8');
}
?>