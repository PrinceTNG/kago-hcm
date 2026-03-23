-- Add attachment_path to leave_requests for supporting documents (e.g. sick note).
-- Run once: in MySQL e.g. SOURCE add_attachment_column.sql; or run the ALTER manually.
-- If column already exists, this will error; ignore or run once.
ALTER TABLE leave_requests ADD COLUMN attachment_path VARCHAR(512) NULL DEFAULT NULL;
