-- Upgrade an EXISTING PTMS database for threaded comment replies + comment notifications
-- (safe to run more than once). Requires MariaDB 10.0.2+ (bundled with XAMPP).
-- New installs do not need this: database.sql already contains these changes.
USE project_management_system;

ALTER TABLE task_comments ADD COLUMN IF NOT EXISTS parent_id INT UNSIGNED NULL AFTER user_id;
ALTER TABLE task_comments ADD INDEX IF NOT EXISTS parent_id (parent_id);
ALTER TABLE notifications ADD COLUMN IF NOT EXISTS comment_id INT UNSIGNED NULL AFTER task_id;

SET @fk := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA=DATABASE() AND TABLE_NAME='task_comments' AND CONSTRAINT_NAME='fk_comment_parent');
SET @sql := IF(@fk=0, 'ALTER TABLE task_comments ADD CONSTRAINT fk_comment_parent FOREIGN KEY (parent_id) REFERENCES task_comments(id) ON DELETE CASCADE', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @fk := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA=DATABASE() AND TABLE_NAME='notifications' AND CONSTRAINT_NAME='fk_notif_comment');
SET @sql := IF(@fk=0, 'ALTER TABLE notifications ADD CONSTRAINT fk_notif_comment FOREIGN KEY (comment_id) REFERENCES task_comments(id) ON DELETE CASCADE', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
