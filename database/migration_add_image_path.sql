-- Migration: Add image_path column to products table
-- Run this if you already have the database and need to add the image field

ALTER TABLE products 
ADD COLUMN image_path VARCHAR(255) NULL AFTER description;
