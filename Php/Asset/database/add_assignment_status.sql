-- Add assignment_status column to asset_assignments table
-- Run this if you get "Unknown column 'aa.assignment_status'" error

USE humancapital2;

-- Check if column exists and add it if missing
ALTER TABLE asset_assignments 
ADD COLUMN IF NOT EXISTS assignment_status ENUM('active', 'returned', 'pending_return') DEFAULT 'active' 
AFTER return_date;

-- Add index for the status column if it doesn't exist
ALTER TABLE asset_assignments 
ADD INDEX IF NOT EXISTS idx_assignment_status (assignment_status);

-- Update any existing records to have 'active' status if return_date is NULL, otherwise 'returned'
UPDATE asset_assignments 
SET assignment_status = CASE 
    WHEN return_date IS NULL THEN 'active' 
    ELSE 'returned' 
END 
WHERE assignment_status IS NULL;
