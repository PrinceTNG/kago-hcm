-- Create leave_requests table for humancapital2 (employer/employee leave portal).
-- Run this in MySQL (e.g. phpMyAdmin) if the table does not exist.
-- Requires: database humancapital2, and tables `employees` and `admin` to exist.

USE humancapital2;

CREATE TABLE IF NOT EXISTS leave_requests (
  leave_id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  employee_id INT UNSIGNED NOT NULL,
  employee_code VARCHAR(50) NOT NULL,
  full_name VARCHAR(255) NOT NULL,
  department VARCHAR(255) DEFAULT NULL,
  leave_type VARCHAR(50) NOT NULL,
  start_date DATE NOT NULL,
  end_date DATE NOT NULL,
  total_days DECIMAL(5,2) NOT NULL DEFAULT 0,
  reason TEXT,
  status VARCHAR(20) NOT NULL DEFAULT 'pending',
  attachment_path VARCHAR(512) NULL DEFAULT NULL,
  rejection_reason TEXT NULL,
  submitted_at DATETIME NULL DEFAULT NULL,
  reviewed_by INT UNSIGNED NULL DEFAULT NULL,
  reviewed_at DATETIME NULL DEFAULT NULL,
  created_at DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_employee_id (employee_id),
  INDEX idx_status (status),
  INDEX idx_submitted_at (submitted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
