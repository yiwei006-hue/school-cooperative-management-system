-- Migration: Add 'transfer' payment method to sales table
-- Run this if you already have the database

ALTER TABLE sales 
MODIFY COLUMN payment_method ENUM('cash','transfer') NOT NULL DEFAULT 'cash';
