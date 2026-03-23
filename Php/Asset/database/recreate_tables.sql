-- Recreate asset tables with all required columns
-- IMPORTANT: This will delete existing asset data!
-- Only use if you haven't added important assets yet.

USE humancapital2;

-- Drop existing tables
DROP TABLE IF EXISTS asset_assignments;
DROP TABLE IF EXISTS assets;

-- Create assets table
CREATE TABLE assets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    asset_name VARCHAR(255) NOT NULL,
    asset_code VARCHAR(100) UNIQUE,
    asset_type VARCHAR(100) NOT NULL,
    serial_number VARCHAR(100),
    status ENUM('available', 'assigned', 'maintenance', 'retired', 'lost') DEFAULT 'available',
    `condition` ENUM('new', 'good', 'fair', 'poor', 'damaged') DEFAULT 'good',
    purchase_date DATE NOT NULL,
    purchase_price DECIMAL(10, 2),
    warranty_expiry DATE,
    notes TEXT,
    created_by INT NULL COMMENT 'admin_id from admin table',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_asset_code (asset_code),
    INDEX idx_status (status),
    INDEX idx_asset_type (asset_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Create asset_assignments table with ALL columns
CREATE TABLE asset_assignments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    asset_id INT NOT NULL,
    employee_id INT NOT NULL COMMENT 'employees.employee_id',
    assigned_date DATE NOT NULL,
    return_date DATE,
    assignment_status ENUM('active', 'returned', 'pending_return') DEFAULT 'active',
    assigned_by INT NULL COMMENT 'admin_id',
    return_condition ENUM('new', 'good', 'fair', 'poor', 'damaged'),
    return_comments TEXT,
    return_attachment VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (asset_id) REFERENCES assets(id) ON DELETE CASCADE,
    INDEX idx_asset_id (asset_id),
    INDEX idx_employee_id (employee_id),
    INDEX idx_assignment_status (assignment_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
