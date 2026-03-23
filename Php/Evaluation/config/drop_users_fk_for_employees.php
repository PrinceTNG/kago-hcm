<?php
/**
 * Run once: drops foreign keys that reference users table so Evaluation can store
 * employees.employee_id (HumanCapital) in user_id/employee_id/reviewer_id columns.
 * Run from browser: .../Php/Evaluation/config/drop_users_fk_for_employees.php
 */
require_once __DIR__ . '/database.php';
$db = Database::getInstance();
$conn = $db->getConnection();

$dbName = DB_NAME;
$result = $conn->query("
    SELECT TABLE_NAME, CONSTRAINT_NAME
    FROM information_schema.KEY_COLUMN_USAGE
    WHERE TABLE_SCHEMA = '" . $conn->real_escape_string($dbName) . "'
    AND REFERENCED_TABLE_NAME = 'users'
");
if (!$result) {
    die('Query failed: ' . $conn->error);
}

$dropped = [];
while ($row = $result->fetch_assoc()) {
    $table = $row['TABLE_NAME'];
    $constraint = $row['CONSTRAINT_NAME'];
    $sql = "ALTER TABLE `" . $conn->real_escape_string($table) . "` DROP FOREIGN KEY `" . $conn->real_escape_string($constraint) . "`";
    if ($conn->query($sql)) {
        $dropped[] = "$table.$constraint";
    } else {
        echo "Failed: $sql - " . $conn->error . "<br>";
    }
}

echo "<h2>Migration complete</h2><p>Dropped " . count($dropped) . " foreign key(s) that referenced users table.</p>";
echo "<pre>" . implode("\n", $dropped) . "</pre>";
echo "<p>Evaluation can now use employees.employee_id in those columns. <a href='../admin/dashboard.php'>Go to Dashboard</a></p>";
