-- =====================================================
-- ATTENDANCE TABLE FOR KAGO HC SYSTEM
-- Updated to match PHP implementation requirements
-- =====================================================

-- Drop existing table if you want to recreate (CAREFUL!)
-- DROP TABLE IF EXISTS attendance;

-- Create attendance table with fields used by the PHP files
CREATE TABLE IF NOT EXISTS attendance (
  attendance_id INT AUTO_INCREMENT PRIMARY KEY,
  employee_id INT NOT NULL,
  employee_code VARCHAR(20) DEFAULT NULL,
  
  -- Date and time tracking
  attendance_date DATE NOT NULL COMMENT 'Date of attendance record',
  clock_in TIME DEFAULT NULL COMMENT 'Clock in time (HH:MM:SS)',
  clock_out TIME DEFAULT NULL COMMENT 'Clock out time (HH:MM:SS)',
  
  -- Work hours calculation
  work_hours DECIMAL(5,2) DEFAULT NULL COMMENT 'Total hours worked (calculated)',
  overtime_hours DECIMAL(5,2) DEFAULT 0.00 COMMENT 'Overtime hours',
  break_hours DECIMAL(5,2) DEFAULT 0.00 COMMENT 'Break duration in hours',
  
  -- Attendance status
  status ENUM('present', 'absent', 'late', 'leave', 'holiday', 'half_day', 'sick') 
    DEFAULT 'present' COMMENT 'Attendance status',
  
  -- Leave and absence details
  leave_type VARCHAR(100) DEFAULT NULL COMMENT 'Type of leave (annual, sick, etc)',
  leave_reason TEXT DEFAULT NULL COMMENT 'Reason for leave',
  late_reason TEXT DEFAULT NULL COMMENT 'Reason for being late',
  absent_reason TEXT DEFAULT NULL COMMENT 'Reason for absence',
  
  -- Notes and additional info
  notes TEXT DEFAULT NULL COMMENT 'Additional notes about attendance',
  location VARCHAR(200) DEFAULT NULL COMMENT 'Clock in/out location',
  device_info VARCHAR(500) DEFAULT NULL COMMENT 'Device used for clock in/out',
  ip_address VARCHAR(45) DEFAULT NULL COMMENT 'IP address of clock in/out',
  
  -- Approval tracking
  approved_by INT DEFAULT NULL COMMENT 'Admin who approved/verified',
  approved_at DATETIME DEFAULT NULL COMMENT 'When it was approved',
  
  -- Audit fields
  created_by INT DEFAULT NULL COMMENT 'Admin who created record',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  
  -- Foreign keys
  FOREIGN KEY (employee_id) REFERENCES employees(employee_id) ON DELETE CASCADE,
  
  -- Indexes for performance
  UNIQUE INDEX idx_employee_date (employee_id, attendance_date),
  INDEX idx_date (attendance_date),
  INDEX idx_status (status),
  INDEX idx_employee (employee_id),
  INDEX idx_clock_in (clock_in),
  INDEX idx_clock_out (clock_out),
  
  -- Constraints
  CONSTRAINT chk_work_hours CHECK (work_hours >= 0 AND work_hours <= 24),
  CONSTRAINT chk_overtime CHECK (overtime_hours >= 0 AND overtime_hours <= 12)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Employee attendance tracking with clock in/out support';

-- =====================================================
-- INDEXES FOR BETTER PERFORMANCE
-- =====================================================

-- Add additional indexes if they don't exist
CREATE INDEX IF NOT EXISTS idx_attendance_date_status ON attendance(attendance_date, status);
CREATE INDEX IF NOT EXISTS idx_employee_status ON attendance(employee_id, status);
CREATE INDEX IF NOT EXISTS idx_approved ON attendance(approved_by, approved_at);

-- =====================================================
-- LEAVE REQUESTS TABLE (for calendar integration)
-- =====================================================

CREATE TABLE IF NOT EXISTS leave_requests (
  leave_request_id INT AUTO_INCREMENT PRIMARY KEY,
  employee_id INT NOT NULL,
  
  -- Leave details
  leave_type ENUM('annual', 'sick', 'maternity', 'paternity', 'family_responsibility', 
                  'study', 'unpaid', 'compassionate', 'other') NOT NULL,
  start_date DATE NOT NULL,
  end_date DATE NOT NULL,
  number_of_days DECIMAL(4,1) NOT NULL,
  
  -- Request details
  reason TEXT NOT NULL,
  status ENUM('pending', 'approved', 'rejected', 'cancelled') DEFAULT 'pending',
  
  -- Approval tracking
  approved_by INT DEFAULT NULL,
  approved_at DATETIME DEFAULT NULL,
  rejection_reason TEXT DEFAULT NULL,
  
  -- Timestamps
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  
  -- Foreign keys
  FOREIGN KEY (employee_id) REFERENCES employees(employee_id) ON DELETE CASCADE,
  
  -- Indexes
  INDEX idx_employee (employee_id),
  INDEX idx_dates (start_date, end_date),
  INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Employee leave requests for calendar integration';

-- =====================================================
-- SAMPLE DATA FOR TESTING (Optional)
-- =====================================================

-- Insert sample attendance records (uncomment to use)
/*
INSERT INTO attendance (employee_id, employee_code, attendance_date, clock_in, clock_out, work_hours, status)
VALUES 
  (1, 'EMP001', CURDATE(), '09:00:00', '17:30:00', 8.5, 'present'),
  (1, 'EMP001', DATE_SUB(CURDATE(), INTERVAL 1 DAY), '09:15:00', '17:45:00', 8.5, 'late'),
  (1, 'EMP001', DATE_SUB(CURDATE(), INTERVAL 2 DAY), NULL, NULL, NULL, 'leave'),
  (2, 'EMP002', CURDATE(), '08:45:00', '17:00:00', 8.25, 'present'),
  (2, 'EMP002', DATE_SUB(CURDATE(), INTERVAL 1 DAY), NULL, NULL, NULL, 'absent');
*/

-- =====================================================
-- USEFUL QUERIES FOR TESTING
-- =====================================================

-- View all attendance records
-- SELECT * FROM attendance ORDER BY attendance_date DESC, employee_id;

-- View today's attendance
-- SELECT a.*, e.full_name, e.department 
-- FROM attendance a
-- JOIN employees e ON a.employee_id = e.employee_id
-- WHERE a.attendance_date = CURDATE();

-- View attendance for specific employee
-- SELECT * FROM attendance WHERE employee_id = 1 ORDER BY attendance_date DESC LIMIT 30;

-- View who is currently clocked in (clock_in but no clock_out)
-- SELECT a.*, e.full_name 
-- FROM attendance a
-- JOIN employees e ON a.employee_id = e.employee_id
-- WHERE a.attendance_date = CURDATE() 
-- AND a.clock_in IS NOT NULL 
-- AND a.clock_out IS NULL;

-- Calculate total work hours for a month
-- SELECT 
--   employee_id,
--   SUM(work_hours) as total_hours,
--   COUNT(*) as days_worked,
--   AVG(work_hours) as avg_hours
-- FROM attendance
-- WHERE attendance_date BETWEEN '2024-02-01' AND '2024-02-29'
-- AND status = 'present'
-- GROUP BY employee_id;
