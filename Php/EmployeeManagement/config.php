<?php
// config.php - Database Configuration

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'humancapital2');

// Create connection
function getDBConnection() {
    try {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        
        if ($conn->connect_error) {
            header('Content-Type: application/json');
            die(json_encode([
                'success' => false,
                'message' => 'Database connection failed: ' . $conn->connect_error
            ]));
        }
        
        $conn->set_charset("utf8mb4");
        return $conn;
    } catch (Exception $e) {
        header('Content-Type: application/json');
        die(json_encode([
            'success' => false,
            'message' => 'Database error: ' . $e->getMessage()
        ]));
    }
}

// Create database and tables if they don't exist
function initializeDatabase() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS);
    
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    
    // Create database
    $sql = "CREATE DATABASE IF NOT EXISTS " . DB_NAME;
    if (!$conn->query($sql)) {
        die("Error creating database: " . $conn->error);
    }
    
    $conn->select_db(DB_NAME);
    
    // Create employees table
    $sql = "CREATE TABLE IF NOT EXISTS employees (
        id INT AUTO_INCREMENT PRIMARY KEY,
        employee_code VARCHAR(50) UNIQUE NOT NULL,
        full_name VARCHAR(255) NOT NULL,
        email VARCHAR(255) UNIQUE NOT NULL,
        phone VARCHAR(20),
        id_number VARCHAR(13) NOT NULL,
        passport_number VARCHAR(50),
        address_street VARCHAR(255),
        address_city VARCHAR(100),
        address_province VARCHAR(100),
        address_postal_code VARCHAR(10),
        age INT,
        gender VARCHAR(10),
        department VARCHAR(100) NOT NULL,
        position VARCHAR(100) NOT NULL,
        employment_type VARCHAR(50) NOT NULL,
        start_date DATE NOT NULL,
        work_location VARCHAR(255),
        password VARCHAR(255) NOT NULL,
        status VARCHAR(20) DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        created_by VARCHAR(100)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    if (!$conn->query($sql)) {
        die("Error creating table: " . $conn->error);
    }
    
    // Create bulk_drafts table
    $sql = "CREATE TABLE IF NOT EXISTS bulk_drafts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        draft_name VARCHAR(255) NOT NULL,
        draft_data TEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    if (!$conn->query($sql)) {
        die("Error creating drafts table: " . $conn->error);
    }
    
    $conn->close();
    
    return true;
}

// Database already initialized via SQL import - no auto-create needed
// initializeDatabase();
?>