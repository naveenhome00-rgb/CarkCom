-- Add password reset columns to users table
-- Run this script to add password reset functionality

ALTER TABLE `users` 
ADD COLUMN `reset_token` varchar(255) DEFAULT NULL AFTER `status`,
ADD COLUMN `reset_token_expiry` timestamp NULL DEFAULT NULL AFTER `reset_token`,
ADD COLUMN `remember_token` varchar(255) DEFAULT NULL AFTER `reset_token_expiry`,
ADD COLUMN `token_expires` timestamp NULL DEFAULT NULL AFTER `remember_token`;

-- Add indexes for better performance
ALTER TABLE `users` 
ADD INDEX `idx_reset_token` (`reset_token`),
ADD INDEX `idx_reset_token_expiry` (`reset_token_expiry`),
ADD INDEX `idx_remember_token` (`remember_token`),
ADD INDEX `idx_token_expires` (`token_expires`);
