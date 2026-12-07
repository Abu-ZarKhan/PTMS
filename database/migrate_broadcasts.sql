-- Upgrade an EXISTING PTMS database (safe to run more than once). Requires MariaDB 10.0.2+ (bundled with XAMPP).
-- New installs do not need this: database.sql already contains these changes.
USE project_management_system;

CREATE TABLE IF NOT EXISTS admin_notifications (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, notification_type VARCHAR(40) NOT NULL DEFAULT 'General Announcement',
 title VARCHAR(150) NOT NULL, body TEXT NOT NULL, audience VARCHAR(20) NOT NULL DEFAULT 'all', audience_detail VARCHAR(255) NULL,
 recipient_count INT UNSIGNED NOT NULL DEFAULT 0, created_by INT UNSIGNED NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY (created_at), KEY (notification_type), FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

ALTER TABLE notifications ADD COLUMN IF NOT EXISTS broadcast_id INT UNSIGNED NULL AFTER task_id;
ALTER TABLE notifications ADD COLUMN IF NOT EXISTS notification_type VARCHAR(40) NULL AFTER broadcast_id;
ALTER TABLE notifications ADD COLUMN IF NOT EXISTS read_at DATETIME NULL AFTER is_read;
ALTER TABLE notifications ADD UNIQUE INDEX IF NOT EXISTS uq_broadcast_user (broadcast_id, user_id);

SET @fk := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA=DATABASE() AND TABLE_NAME='notifications' AND CONSTRAINT_NAME='fk_notif_broadcast');
SET @sql := IF(@fk=0, 'ALTER TABLE notifications ADD CONSTRAINT fk_notif_broadcast FOREIGN KEY (broadcast_id) REFERENCES admin_notifications(id) ON DELETE CASCADE', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
