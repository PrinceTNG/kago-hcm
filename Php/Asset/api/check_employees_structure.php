<?php
// Check the actual structure of the employees table
header('Content-Type: text/plain');

require_once '../config/database.php';

$conn = getDBConnection();
if (!$conn) {
    die("Database connection failed");
}

echo "=== Employees Table Structure ===\n\n";

$result = $conn->query("DESCRIBE employees");
if ($result) {
    echo "Columns in employees table:\n";
    while ($row = $result->fetch_assoc()) {
        echo "  - " . $row['Field'] . " (" . $row['Type'] . ")";
        if ($row['Key'] == 'PRI') {
            echo " [PRIMARY KEY]";
        }
        if ($row['Key'] == 'UNI') {
            echo " [UNIQUE]";
        }
        echo "\n";
    }
} else {
    echo "Failed to describe table: " . $conn->error;
}

echo "\n=== Sample Data ===\n\n";
$sample = $conn->query("SELECT * FROM employees LIMIT 1");
if ($sample && $sample->num_rows > 0) {
    $row = $sample->fetch_assoc();
    echo "Sample employee record:\n";
    foreach ($row as $key => $value) {
        echo "  $key: $value\n";
    }
}

closeDBConnection($conn);
?>
