<?php
/**
 * Diagnostic: run while logged in as employee to verify session and upload limits.
 * Open in browser: http://localhost/build12/Php/manage-documents/upload-check.php
 */
session_start();
header('Content-Type: application/json; charset=utf-8');

$uploadMax = ini_get('upload_max_filesize');
$postMax = ini_get('post_max_size');

$out = [
    'session_id' => session_id(),
    'logged_in' => isset($_SESSION['logged_in']) && $_SESSION['logged_in'],
    'user_type' => $_SESSION['user_type'] ?? null,
    'employee_id' => $_SESSION['employee_id'] ?? null,
    'employee_code' => $_SESSION['employee_code'] ?? null,
    'user_id' => $_SESSION['user_id'] ?? null,
    'upload_max_filesize' => $uploadMax,
    'post_max_size' => $postMax,
    'upload_dir' => __DIR__ . '/uploads/employee-docs/',
    'upload_dir_exists' => is_dir(__DIR__ . '/uploads/employee-docs/'),
    'upload_dir_writable' => is_writable(__DIR__ . '/uploads/employee-docs/'),
];

if ($out['user_type'] !== 'employee' || !$out['employee_code']) {
    $out['message'] = 'Not logged in as employee, or missing employee_code. Log in from the main login page first, then try uploading again.';
} elseif (!$out['upload_dir_writable']) {
    $out['message'] = 'Upload folder is not writable. Fix folder permissions for uploads/employee-docs/.';
} else {
    $out['message'] = 'OK – session and upload folder look fine. Try uploading a PDF again.';
}

echo json_encode($out, JSON_PRETTY_PRINT);
