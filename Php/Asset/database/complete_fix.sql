-- Complete fix for asset_assignments table
-- This adds all missing columns needed by the Asset API

USE humancapital2;

-- Add return_date if missing
ALTER TABLE asset_assignments 
ADD COLUMN IF NOT EXISTS return_date DATE NULL;

-- Add assignment_status if missing
ALTER TABLE asset_assignments 
ADD COLUMN IF NOT EXISTS assignment_status ENUM('active', 'returned', 'pending_return') DEFAULT 'active';

-- Add assigned_by if missing
ALTER TABLE asset_assignments 
ADD COLUMN IF NOT EXISTS assigned_by INT NULL COMMENT 'admin_id';

-- Add return_condition if missing
ALTER TABLE asset_assignments 
ADD COLUMN IF NOT EXISTS return_condition ENUM('new', 'good', 'fair', 'poor', 'damaged') NULL;

-- Add return_comments if missing
ALTER TABLE asset_assignments 
ADD COLUMN IF NOT EXISTS return_comments TEXT NULL;

-- Add return_attachment if missing
ALTER TABLE asset_assignments 
ADD COLUMN IF NOT EXISTS return_attachment VARCHAR(255) NULL;

-- Add indexes
ALTER TABLE asset_assignments 
ADD INDEX IF NOT EXISTS idx_assignment_status (assignment_status);

-- Set default status for existing records
UPDATE asset_assignments 
SET assignment_status = 'active' 
WHERE assignment_status IS NULL;
