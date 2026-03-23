<?php
session_start();
require_once __DIR__ . '/../config/database.php';

$leave_id = isset($_GET['leave_id']) ? (int)$_GET['leave_id'] : 0;
if ($leave_id <= 0) {
    http_response_code(400);
    exit('Invalid leave ID');
}

try {
    $database = new Database();
    $pdo = $database->getConnection();
    $stmt = $pdo->prepare("SELECT attachment_path FROM leave_requests WHERE leave_id = ?");
    $stmt->execute([$leave_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row || empty($row['attachment_path'])) {
        http_response_code(404);
        exit('No attachment for this leave request');
    }
    $path = $row['attachment_path'];
    if (strpos($path, '..') !== false || substr($path, 0, 8) !== 'uploads/') {
        http_response_code(403);
        exit('Invalid path');
    }
    $full = __DIR__ . '/' . $path;
    if (!is_file($full)) {
        http_response_code(404);
        exit('File not found');
    }
    $mime = mime_content_type($full);
    $name = basename($path);
    header('Content-Type: ' . $mime);
    header('Content-Disposition: inline; filename="' . basename($name) . '"');
    header('Content-Length: ' . filesize($full));
    readfile($full);
    exit;
} catch (Exception $e) {
    http_response_code(500);
    exit('Error');
}
