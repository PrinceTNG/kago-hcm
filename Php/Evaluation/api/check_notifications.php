<?php
require_once '../config/database.php';

header('Content-Type: application/json');

// Get default user ID
$db = Database::getInstance();
$userResult = $db->query("SELECT id FROM users LIMIT 1");
$user = $userResult->fetch_assoc();
$userId = $user['id'] ?? 1;

$result = $db->query("SELECT COUNT(*) as count FROM notifications WHERE user_id = $userId AND is_read = 0");
$data = $result->fetch_assoc();

echo json_encode(['count' => intval($data['count'])]);
?>