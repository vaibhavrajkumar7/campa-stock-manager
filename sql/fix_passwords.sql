-- Fix default user passwords to use correct bcrypt hash for 'password'
-- Run this after the main database.sql if needed

USE campa_stock;

UPDATE users SET password = '$2y$10$TKh8H1.PfQ1qWqH4Vo3d4.PaJVkLnG8R1HlL6y8v3Oj7yJBQPBfCa' WHERE username = 'admin';
UPDATE users SET password = '$2y$10$TKh8H1.PfQ1qWqH4Vo3d4.PaJVkLnG8R1HlL6y8v3Oj7yJBQPBfCa' WHERE username = 'staff';
