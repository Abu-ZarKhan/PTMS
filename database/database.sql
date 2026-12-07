CREATE DATABASE IF NOT EXISTS project_management_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE project_management_system;
SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS admin_notifications, activity_logs, notifications, task_attachments, task_comments, deployments, task_qa_reviews, task_status_history, task_assignments, tasks, project_members, projects, users, roles;
SET FOREIGN_KEY_CHECKS=1;

CREATE TABLE roles (id TINYINT UNSIGNED PRIMARY KEY, name VARCHAR(30) NOT NULL UNIQUE) ENGINE=InnoDB;
INSERT INTO roles VALUES (1,'Admin'),(2,'Lead Developer'),(3,'Developer'),(4,'QA Engineer');

CREATE TABLE users (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(100) NOT NULL, username VARCHAR(50) NOT NULL UNIQUE, email VARCHAR(120) NULL,
 password VARCHAR(255) NOT NULL, role_id TINYINT UNSIGNED NOT NULL, is_active TINYINT(1) NOT NULL DEFAULT 1,
 last_login DATETIME NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 KEY (role_id), FOREIGN KEY (role_id) REFERENCES roles(id)
) ENGINE=InnoDB;

CREATE TABLE projects (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 code VARCHAR(30) NOT NULL UNIQUE, name VARCHAR(150) NOT NULL, description TEXT NULL,
 lead_id INT UNSIGNED NOT NULL, status ENUM('Planning','Active','On Hold','Completed','Cancelled') NOT NULL DEFAULT 'Planning',
 start_date DATE NOT NULL, expected_end DATE NULL, created_by INT UNSIGNED NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 KEY (lead_id), KEY (status), FOREIGN KEY (lead_id) REFERENCES users(id), FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE project_members (
 project_id INT UNSIGNED NOT NULL, user_id INT UNSIGNED NOT NULL, added_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (project_id,user_id),
 FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE, FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE tasks (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 task_code VARCHAR(20) NULL UNIQUE, project_id INT UNSIGNED NOT NULL, title VARCHAR(200) NOT NULL,
 category ENUM('New Feature','Enhancement','Bug','Change Request','Maintenance','Other') NOT NULL,
 priority ENUM('Low','Medium','High','Critical') NOT NULL DEFAULT 'Medium', description TEXT NULL,
 status ENUM('Open','Assigned','In Progress','Development Completed','QA Pending','QA In Progress','QA Rejected / Rework','QA Passed','Ready for Deployment','Production Deployed','Closed','On Hold') NOT NULL DEFAULT 'Open',
 developer_id INT UNSIGNED NULL, qa_id INT UNSIGNED NULL, due_date DATE NULL,
 dev_started_at DATETIME NULL, dev_completed_at DATETIME NULL, qa_approved_at DATETIME NULL, initial_deploy_date DATE NULL, closed_at DATETIME NULL,
 created_by INT UNSIGNED NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 KEY (project_id), KEY (status), KEY (developer_id), KEY (qa_id), KEY (due_date), KEY (initial_deploy_date),
 FOREIGN KEY (project_id) REFERENCES projects(id), FOREIGN KEY (developer_id) REFERENCES users(id),
 FOREIGN KEY (qa_id) REFERENCES users(id), FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE task_assignments (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, task_id INT UNSIGNED NOT NULL, assign_type ENUM('Developer','QA') NOT NULL,
 assigned_to INT UNSIGNED NOT NULL, assigned_by INT UNSIGNED NOT NULL, due_date DATE NULL, assigned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY (task_id), FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE, FOREIGN KEY (assigned_to) REFERENCES users(id), FOREIGN KEY (assigned_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE task_status_history (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, task_id INT UNSIGNED NOT NULL, old_status VARCHAR(40) NULL, new_status VARCHAR(40) NOT NULL,
 changed_by INT UNSIGNED NOT NULL, remarks VARCHAR(1000) NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY (task_id), FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE, FOREIGN KEY (changed_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE task_qa_reviews (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, task_id INT UNSIGNED NOT NULL, qa_id INT UNSIGNED NOT NULL, cycle_no SMALLINT UNSIGNED NOT NULL DEFAULT 1,
 result ENUM('Passed','Rejected') NOT NULL, remarks TEXT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY (task_id), KEY (qa_id), FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE, FOREIGN KEY (qa_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE deployments (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, task_id INT UNSIGNED NOT NULL, version VARCHAR(50) NULL, environment VARCHAR(30) NULL, remarks VARCHAR(1000) NULL,
 deployed_by INT UNSIGNED NOT NULL, deployed_at DATETIME NOT NULL, status VARCHAR(20) NOT NULL DEFAULT 'Completed', created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY (task_id), KEY (deployed_at), FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE, FOREIGN KEY (deployed_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE task_comments (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, task_id INT UNSIGNED NOT NULL, user_id INT UNSIGNED NOT NULL, parent_id INT UNSIGNED NULL, comment TEXT NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY (task_id), KEY (parent_id), FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE, FOREIGN KEY (user_id) REFERENCES users(id),
 CONSTRAINT fk_comment_parent FOREIGN KEY (parent_id) REFERENCES task_comments(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE task_attachments (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, task_id INT UNSIGNED NOT NULL, original_name VARCHAR(255) NOT NULL, stored_name VARCHAR(80) NOT NULL, file_size INT UNSIGNED NOT NULL,
 uploaded_by INT UNSIGNED NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY (task_id), FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE, FOREIGN KEY (uploaded_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE admin_notifications (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, notification_type VARCHAR(40) NOT NULL DEFAULT 'General Announcement',
 title VARCHAR(150) NOT NULL, body TEXT NOT NULL, audience VARCHAR(20) NOT NULL DEFAULT 'all', audience_detail VARCHAR(255) NULL,
 recipient_count INT UNSIGNED NOT NULL DEFAULT 0, created_by INT UNSIGNED NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY (created_at), KEY (notification_type), FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE notifications (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NOT NULL, task_id INT UNSIGNED NULL, comment_id INT UNSIGNED NULL, broadcast_id INT UNSIGNED NULL, notification_type VARCHAR(40) NULL,
 message VARCHAR(255) NOT NULL, is_read TINYINT(1) NOT NULL DEFAULT 0, read_at DATETIME NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, KEY (user_id,is_read), UNIQUE KEY uq_broadcast_user (broadcast_id,user_id),
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE, FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
 CONSTRAINT fk_notif_comment FOREIGN KEY (comment_id) REFERENCES task_comments(id) ON DELETE CASCADE,
 CONSTRAINT fk_notif_broadcast FOREIGN KEY (broadcast_id) REFERENCES admin_notifications(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE activity_logs (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NULL, project_id INT UNSIGNED NULL, task_id INT UNSIGNED NULL, action VARCHAR(60) NOT NULL, details VARCHAR(500) NULL,
 ip_address VARCHAR(45) NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, KEY (project_id), KEY (created_at), KEY (user_id)
) ENGINE=InnoDB;

-- Default admin: username admin / password Admin@123 (change after first login)
INSERT INTO users (name,username,email,password,role_id) VALUES ('System Administrator','admin','admin@example.com','$2y$10$Hy9SZQu/oGBEOqFqTNaKxuuh9fFoww.prSvEqNxzLcTVuCBOKk19O',1);
