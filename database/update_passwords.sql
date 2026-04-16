-- Update passwords for admin and teacher1 accounts to '123456'
-- Run this SQL file in phpMyAdmin or MySQL client

USE school_coop;

-- Update admin password to '123456'
UPDATE users 
SET password_hash = '$2y$10$6uOOGyL7nM/xEc9vv1XBAOHsxHkmYKD4GIPMpu4/QgHnogixQ9Fvu',
    updated_at = NOW()
WHERE username = 'admin';

-- Update teacher1 password to '123456'
UPDATE users 
SET password_hash = '$2y$10$6uOOGyL7nM/xEc9vv1XBAOHsxHkmYKD4GIPMpu4/QgHnogixQ9Fvu',
    updated_at = NOW()
WHERE username = 'teacher1';
