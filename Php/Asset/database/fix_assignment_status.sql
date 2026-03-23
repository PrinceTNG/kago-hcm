-- Fix asset_assignments table - add assignment_status column
-- Run this in phpMyAdmin if you get "Unknown column 'aa.assignment_status'" error

USE humancapital2;

-- Add assignment_status column (ignore error if it already exists)
ALTER TABLE asset_assignments 
ADD COLUMN assignment_status ENUM('active', 'returned', 'pending_return') DEFAULT 'active' 
AFTER return_date;

-- Add index for better performance
ALTER TABLE asset_assignments 
ADD INDEX idx_assignment_status (assignment_status);

-- Set status for existing records
UPDATE asset_assignments 
SET assignment_status = CASE 
    WHEN return_date IS NULL THEN 'active' 
    ELSE 'returned' 
END 
WHERE assignment_status IS NULL OR assignment_status = '';
