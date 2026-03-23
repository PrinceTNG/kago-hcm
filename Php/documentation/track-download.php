<?php
// Track Document Downloads for Analytics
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

$docId = isset($data['docId']) ? sanitizeInput($data['docId']) : null;
$docName = isset($data['docName']) ? sanitizeInput($data['docName']) : null;
$timestamp = isset($data['timestamp']) ? $data['timestamp'] : date('Y-m-d H:i:s');

if (!$docId || !$docName) {
    http_response_code(400);
    echo json_encode(['error' => 'docId and docName are required']);
    exit;
}

// Create logs directory if it doesn't exist
$logsDir = __DIR__ . '/download-logs';
if (!is_dir($logsDir)) {
    mkdir($logsDir, 0755, true);
}

// Log the download
$logEntry = [
    'timestamp' => $timestamp,
    'docId' => $docId,
    'docName' => $docName,
    'userAgent' => isset($_SERVER['HTTP_USER_AGENT']) ? sanitizeInput($_SERVER['HTTP_USER_AGENT']) : 'Unknown',
    'ipAddress' => getClientIP()
];

$logFile = $logsDir . '/downloads.log';
file_put_contents($logFile, json_encode($logEntry) . PHP_EOL, FILE_APPEND);

http_response_code(200);
echo json_encode([
    'success' => true,
    'message' => 'Download tracked successfully'
]);

function sanitizeInput($input) {
    return htmlspecialchars(stripslashes($input), ENT_QUOTES, 'UTF-8');
}

function getClientIP() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        return sanitizeInput($_SERVER['HTTP_CLIENT_IP']);
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ips = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        return sanitizeInput(trim($ips[0]));
    } else {
        return sanitizeInput($_SERVER['REMOTE_ADDR']);
    }
}
?>
