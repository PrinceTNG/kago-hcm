<?php
header('Content-Type: application/json');

// Database connection (adjust with your actual credentials)
$host = "localhost";
$user = "root";
$pass = "";
$db   = "kago_hc_db";

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die(json_encode(["error" => "Connection failed"]));
}

$action = $_GET['action'] ?? '';

if ($action === 'get_all') {
    $result = $conn->query("SELECT * FROM documentation ORDER BY date_added DESC");
    $docs = [];
    
    while($row = $result->fetch_assoc()) {
        $docs[] = $row;
    }
    
    echo json_encode($docs);
}

$conn->close();
?>