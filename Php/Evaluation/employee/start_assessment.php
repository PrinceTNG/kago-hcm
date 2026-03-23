<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/use_employees_data.php';

// Start session to get logged-in employee
if (session_status() === PHP_SESSION_NONE) { session_set_cookie_params(['path' => '/', 'lifetime' => 0]); session_start(); }
$_sessionEmpId = $_SESSION['employee_id'] ?? $_SESSION['user_id'] ?? null;

// Handle POST and redirect BEFORE any output (no header yet)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = Database::getInstance();
    if (useEmployeesTable($db)) {
        $e = getCurrentEmployee($db, $_sessionEmpId);
        $userId = $e ? (int)$e['id'] : 0;
    } else {
        $r = $db->query("SELECT id FROM users LIMIT 1");
        $userId = ($r && $r->num_rows) ? (int)$r->fetch_assoc()['id'] : 1;
    }
    if ($userId <= 0) $userId = 1;

    $cycle_id = intval($_POST['cycle_id'] ?? 0);
    $template_id = intval($_POST['template_id'] ?? 0);

    if ($cycle_id && $template_id) {
        // Drop FKs first so INSERT works when using employee_id (not users.id)
        if (useEmployeesTable($db)) {
            $fks = @$db->query("SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'performance_reviews' AND REFERENCED_TABLE_NAME = 'users'");
            if ($fks && $fks->num_rows > 0) {
                while ($row = $fks->fetch_assoc()) {
                    $name = $row['CONSTRAINT_NAME'];
                    $safeName = '`' . str_replace('`', '``', $name) . '`';
                    @$db->query("ALTER TABLE performance_reviews DROP FOREIGN KEY $safeName");
                }
            }
        }

        $existing = $db->query("SELECT id FROM performance_reviews WHERE employee_id = $userId AND cycle_id = $cycle_id AND review_type = 'self' LIMIT 1");
        if ($existing && $existing->num_rows > 0) {
            $review = $existing->fetch_assoc();
            header("Location: self_assessment.php?review_id=" . (int)$review['id']);
            exit;
        }

        $stmt = $db->prepare("INSERT INTO performance_reviews (employee_id, reviewer_id, cycle_id, template_id, review_type, status) VALUES (?, ?, ?, ?, 'self', 'not_started')");
        if (!$stmt) {
            header("Location: self_assessment.php?error=start_failed");
            exit;
        }
        $stmt->bind_param("iiii", $userId, $userId, $cycle_id, $template_id);
        if (!$stmt->execute()) {
            header("Location: self_assessment.php?error=start_failed");
            exit;
        }
        $review_id = (int)$db->lastInsertId();
        if ($review_id < 1) {
            $res = $db->query("SELECT LAST_INSERT_ID() as id");
            if ($res && $res->num_rows > 0) {
                $review_id = (int)$res->fetch_assoc()['id'];
            }
        }
        if ($review_id > 0) {
            header("Location: self_assessment.php?review_id=" . $review_id);
            exit;
        }
    }
    header("Location: self_assessment.php?error=invalid");
    exit;
}

header("Location: self_assessment.php");
exit;