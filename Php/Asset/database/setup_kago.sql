-- Asset Management tables in humancapital2 (same DB as rest of build12)
-- Run once. Uses existing `employees` table for employee_id references.

USE humancapital2;

-- Assets table (no FK to users; created_by can be admin_id or NULL)
CREATE TABLE IF NOT EXISTS assets (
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

-- Asset assignments: employee_id = employees.employee_id (PK of employees)
CREATE TABLE IF NOT EXISTS asset_assignments (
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
    INDEX idx_status (assignment_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
