-- Add admin response columns for approve/decline return requests. Run once.
USE humancapital2;

ALTER TABLE asset_assignments 
  ADD COLUMN admin_response VARCHAR(20) NULL COMMENT 'approved or declined',
  ADD COLUMN admin_reason TEXT NULL,
  ADD COLUMN responded_at TIMESTAMP NULL;
