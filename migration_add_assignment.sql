-- Migration: Add task assignment feature
-- Run this SQL to add user assignment to tasks

USE todo_list;

-- Add assigned_to column to taches table
ALTER TABLE taches 
ADD COLUMN assigned_to INT NULL,
ADD FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL;

-- Add user_id column to track who created the task
ALTER TABLE taches 
ADD COLUMN created_by INT NULL,
ADD FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL;

