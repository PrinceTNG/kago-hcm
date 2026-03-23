<?php
// migrate_address_fields.php - Add address and passport fields to existing database
// Run this file once to update your database schema

require_once 'config.php';

$conn = getDBConnection();

echo "<h2>Database Migration: Adding Address and Passport Fields</h2>";
echo "<pre>";

try {
    // Check if columns already exist
    $checkColumns = $conn->query("SHOW COLUMNS FROM employees LIKE 'passport_number'");
    
    if ($checkColumns->num_rows > 0) {
        echo "✓ Columns already exist. No migration needed.\n";
    } else {
        echo "Adding new columns to employees table...\n";
        
        // Add passport_number column
        $sql = "ALTER TABLE employees ADD COLUMN passport_number VARCHAR(50) AFTER id_number";
        if ($conn->query($sql)) {
            echo "✓ Added passport_number column\n";
        } else {
            echo "✗ Error adding passport_number: " . $conn->error . "\n";
        }
        
        // Add address_street column
        $sql = "ALTER TABLE employees ADD COLUMN address_street VARCHAR(255) AFTER passport_number";
        if ($conn->query($sql)) {
            echo "✓ Added address_street column\n";
        } else {
            echo "✗ Error adding address_street: " . $conn->error . "\n";
        }
        
        // Add address_city column
        $sql = "ALTER TABLE employees ADD COLUMN address_city VARCHAR(100) AFTER address_street";
        if ($conn->query($sql)) {
            echo "✓ Added address_city column\n";
        } else {
            echo "✗ Error adding address_city: " . $conn->error . "\n";
        }
        
        // Add address_province column
        $sql = "ALTER TABLE employees ADD COLUMN address_province VARCHAR(100) AFTER address_city";
        if ($conn->query($sql)) {
            echo "✓ Added address_province column\n";
        } else {
            echo "✗ Error adding address_province: " . $conn->error . "\n";
        }
        
        // Add address_postal_code column
        $sql = "ALTER TABLE employees ADD COLUMN address_postal_code VARCHAR(10) AFTER address_province";
        if ($conn->query($sql)) {
            echo "✓ Added address_postal_code column\n";
        } else {
            echo "✗ Error adding address_postal_code: " . $conn->error . "\n";
        }
        
        echo "\n✅ Migration completed successfully!\n";
    }
    
} catch (Exception $e) {
    echo "✗ Migration failed: " . $e->getMessage() . "\n";
}

$conn->close();

echo "</pre>";
echo "<p><a href='../../employer/manage-employees.html'>← Back to Manage Employees</a></p>";
?>
