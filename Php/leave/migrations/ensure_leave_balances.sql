-- Ensure leave_balances table exists with columns used when deducting approved leave.
-- Run in MySQL if balance deduction fails. One balance row per employee per leave_type per year.

USE humancapital2;

CREATE TABLE IF NOT EXISTS leave_balances (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  employee_id INT UNSIGNED NOT NULL,
  leave_type VARCHAR(50) NOT NULL,
  year INT NOT NULL,
  days_taken DECIMAL(6,2) NOT NULL DEFAULT 0,
  days_remaining DECIMAL(6,2) NOT NULL DEFAULT 0,
  UNIQUE KEY uq_emp_type_year (employee_id, leave_type, year),
  INDEX idx_employee_year (employee_id, year)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- If table already exists but missing days_remaining, add it (run only if needed):
-- ALTER TABLE leave_balances ADD COLUMN IF NOT EXISTS days_remaining DECIMAL(6,2) NOT NULL DEFAULT 0 AFTER days_taken;
