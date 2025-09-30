-- Migration script to add location fields to users table
-- Run this in your database to add the new columns

ALTER TABLE users 
ADD COLUMN county VARCHAR(100) NULL,
ADD COLUMN subcounty VARCHAR(100) NULL,
ADD COLUMN ward VARCHAR(100) NULL,
ADD COLUMN constituency VARCHAR(100) NULL;

-- Verify the columns were added
DESCRIBE users;