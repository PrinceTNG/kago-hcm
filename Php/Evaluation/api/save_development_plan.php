<?php
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../employee/development.php');
    exit;
}

$db = Database::getInstance();

// Get default user ID
$userResult = $db->query("SELECT id FROM users LIMIT 1");
$user = $userResult->fetch_assoc();
$userId = $user['id'] ?? 1;

$title = sanitize($_POST['title']);
$development_area = sanitize($_POST['development_area']);
$description = sanitize($_POST['description']);
$action_items = sanitize($_POST['action_items']);
$success_criteria = sanitize($_POST['success_criteria']);
$start_date = !empty($_POST['start_date']) ? sanitize($_POST['start_date']) : null;
$target_date = !empty($_POST['target_date']) ? sanitize($_POST['target_date']) : null;

$stmt = $db->prepare("INSERT INTO development_plans (user_id, title, development_area, description, action_items, success_criteria, start_date, target_date, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'planned')");
$stmt->bind_param("isssssss", $userId, $title, $development_area, $description, $action_items, $success_criteria, $start_date, $target_date);
$stmt->execute();

header('Location: ../employee/development.php?success=created');
?>