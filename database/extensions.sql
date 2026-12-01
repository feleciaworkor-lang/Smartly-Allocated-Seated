USE smartly_allocated_seat;

CREATE TABLE IF NOT EXISTS permissions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE,
  description VARCHAR(255) NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS role_permissions (
  role_id INT UNSIGNED NOT NULL,
  permission_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (role_id,permission_id),
  FOREIGN KEY (role_id) REFERENCES roles(id),
  FOREIGN KEY (permission_id) REFERENCES permissions(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS approvals (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  exam_session_id BIGINT UNSIGNED NOT NULL,
  allocation_version_id BIGINT UNSIGNED NOT NULL,
  reviewer_id INT UNSIGNED NULL,
  decision ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  comments TEXT NULL,
  reviewed_at DATETIME NULL,
  FOREIGN KEY (exam_session_id) REFERENCES exam_sessions(id),
  FOREIGN KEY (allocation_version_id) REFERENCES allocation_versions(id),
  FOREIGN KEY (reviewer_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS seat_verification_tokens (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  seat_allocation_id BIGINT UNSIGNED NOT NULL,
  token CHAR(64) NOT NULL UNIQUE,
  expires_at DATETIME NULL,
  revoked_at DATETIME NULL,
  FOREIGN KEY (seat_allocation_id) REFERENCES seat_allocations(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS system_settings (
  setting_key VARCHAR(100) PRIMARY KEY,
  setting_value TEXT NOT NULL,
  updated_by INT UNSIGNED NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (updated_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS backup_runs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  initiated_by INT UNSIGNED NOT NULL,
  status ENUM('running','succeeded','failed') NOT NULL,
  file_path VARCHAR(255) NULL,
  started_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  completed_at DATETIME NULL,
  FOREIGN KEY (initiated_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS login_history (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  email VARCHAR(190) NOT NULL,
  status ENUM('succeeded','failed') NOT NULL,
  ip_address VARCHAR(45) NULL,
  attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

INSERT IGNORE INTO permissions (name,description) VALUES
 ('examinations.manage','Manage examination schedules and allocations'),
 ('students.manage','Manage student records'),
 ('staff.manage','Manage staff records'),
 ('halls.manage','Manage examination halls and seats'),
 ('approvals.manage','Approve or reject examination arrangements'),
 ('attendance.manage','Record attendance and incidents'),
 ('reports.view','View official reports'),
 ('users.manage','Manage users and permissions'),
 ('settings.manage','Manage system settings and backups');

INSERT IGNORE INTO system_settings (setting_key,setting_value) VALUES
 ('invigilator_ratio','40'),
 ('minimum_invigilators','1'),
 ('seat_spacing','checkerboard'),
 ('approval_required','1');
