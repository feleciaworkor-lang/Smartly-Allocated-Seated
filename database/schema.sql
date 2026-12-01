CREATE DATABASE IF NOT EXISTS smartly_allocated_seat CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE smartly_allocated_seat;

CREATE TABLE IF NOT EXISTS roles (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  role_id INT UNSIGNED NOT NULL,
  name VARCHAR(150) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  failed_login_attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  locked_until DATETIME NULL,
  last_login_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (role_id) REFERENCES roles(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS faculties (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  code VARCHAR(20) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS departments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  faculty_id INT UNSIGNED NOT NULL,
  name VARCHAR(150) NOT NULL,
  code VARCHAR(20) NOT NULL UNIQUE,
  FOREIGN KEY (faculty_id) REFERENCES faculties(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS programmes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  department_id INT UNSIGNED NOT NULL,
  name VARCHAR(150) NOT NULL,
  code VARCHAR(20) NOT NULL,
  FOREIGN KEY (department_id) REFERENCES departments(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS courses (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  department_id INT UNSIGNED NOT NULL,
  code VARCHAR(30) NOT NULL,
  name VARCHAR(180) NOT NULL,
  credits TINYINT UNSIGNED NOT NULL DEFAULT 3,
  FOREIGN KEY (department_id) REFERENCES departments(id),
  UNIQUE KEY uq_course_code (code)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS classes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  course_id INT UNSIGNED NOT NULL,
  programme_id INT UNSIGNED NULL,
  name VARCHAR(100) NOT NULL,
  academic_year VARCHAR(20) NOT NULL,
  semester VARCHAR(20) NOT NULL,
  FOREIGN KEY (course_id) REFERENCES courses(id),
  FOREIGN KEY (programme_id) REFERENCES programmes(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS students (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  registration_number VARCHAR(50) NOT NULL,
  name VARCHAR(150) NOT NULL,
  email VARCHAR(190) NULL,
  special_seating_required TINYINT(1) NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS enrolments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  student_id INT UNSIGNED NOT NULL,
  class_id INT UNSIGNED NOT NULL,
  status ENUM('active','withdrawn') NOT NULL DEFAULT 'active',
  FOREIGN KEY (student_id) REFERENCES students(id),
  FOREIGN KEY (class_id) REFERENCES classes(id),
  UNIQUE KEY uq_enrolment (student_id,class_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS staff (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  name VARCHAR(150) NOT NULL,
  staff_number VARCHAR(50) NOT NULL UNIQUE,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS staff_availability (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  staff_id INT UNSIGNED NOT NULL,
  available_from DATETIME NOT NULL,
  available_to DATETIME NOT NULL,
  status ENUM('available','unavailable') NOT NULL DEFAULT 'available',
  FOREIGN KEY (staff_id) REFERENCES staff(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS halls (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  location VARCHAR(180) NOT NULL,
  rows_count SMALLINT UNSIGNED NOT NULL,
  columns_count SMALLINT UNSIGNED NOT NULL,
  usable_capacity SMALLINT UNSIGNED NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS seats (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  hall_id INT UNSIGNED NOT NULL,
  seat_number VARCHAR(30) NOT NULL,
  row_number SMALLINT UNSIGNED NOT NULL,
  column_number SMALLINT UNSIGNED NOT NULL,
  status ENUM('available','blocked','reserved','occupied') NOT NULL DEFAULT 'available',
  is_accessible TINYINT(1) NOT NULL DEFAULT 0,
  FOREIGN KEY (hall_id) REFERENCES halls(id),
  UNIQUE KEY uq_hall_seat (hall_id,seat_number)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS exam_periods (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  academic_year VARCHAR(20) NOT NULL,
  semester VARCHAR(20) NOT NULL,
  starts_on DATE NOT NULL,
  ends_on DATE NOT NULL,
  status ENUM('draft','active','closed') NOT NULL DEFAULT 'draft'
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS exam_sessions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  period_id INT UNSIGNED NULL,
  class_id INT UNSIGNED NOT NULL,
  exam_type ENUM('CAT','Final') NOT NULL,
  study_session ENUM('Day','Evening','Weekend') NOT NULL,
  starts_at DATETIME NOT NULL,
  ends_at DATETIME NOT NULL,
  duration_minutes SMALLINT UNSIGNED NOT NULL,
  status ENUM('draft','validated','approved','published','completed','cancelled') NOT NULL DEFAULT 'draft',
  instructions TEXT NULL,
  FOREIGN KEY (period_id) REFERENCES exam_periods(id),
  FOREIGN KEY (class_id) REFERENCES classes(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS exam_registrations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  exam_session_id BIGINT UNSIGNED NOT NULL,
  student_id INT UNSIGNED NOT NULL,
  status ENUM('eligible','withdrawn','absent') NOT NULL DEFAULT 'eligible',
  FOREIGN KEY (exam_session_id) REFERENCES exam_sessions(id),
  FOREIGN KEY (student_id) REFERENCES students(id),
  UNIQUE KEY uq_exam_student (exam_session_id,student_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS hall_allocations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  exam_session_id BIGINT UNSIGNED NOT NULL,
  hall_id INT UNSIGNED NOT NULL,
  allocation_version_id BIGINT UNSIGNED NULL,
  FOREIGN KEY (exam_session_id) REFERENCES exam_sessions(id),
  FOREIGN KEY (hall_id) REFERENCES halls(id),
  UNIQUE KEY uq_exam_hall (exam_session_id,hall_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS allocation_versions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  exam_session_id BIGINT UNSIGNED NOT NULL,
  version_number INT UNSIGNED NOT NULL,
  status ENUM('draft','approved','published','superseded') NOT NULL DEFAULT 'draft',
  created_by INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (exam_session_id) REFERENCES exam_sessions(id),
  FOREIGN KEY (created_by) REFERENCES users(id),
  UNIQUE KEY uq_exam_version (exam_session_id,version_number)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS allocation_runs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  exam_session_id BIGINT UNSIGNED NOT NULL,
  allocation_version_id BIGINT UNSIGNED NULL,
  status ENUM('running','succeeded','failed') NOT NULL,
  warnings_json JSON NULL,
  started_by INT UNSIGNED NOT NULL,
  started_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  completed_at DATETIME NULL,
  FOREIGN KEY (exam_session_id) REFERENCES exam_sessions(id),
  FOREIGN KEY (allocation_version_id) REFERENCES allocation_versions(id),
  FOREIGN KEY (started_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS seat_allocations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  exam_session_id BIGINT UNSIGNED NOT NULL,
  student_id INT UNSIGNED NOT NULL,
  seat_id BIGINT UNSIGNED NOT NULL,
  allocation_version_id BIGINT UNSIGNED NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (exam_session_id) REFERENCES exam_sessions(id),
  FOREIGN KEY (student_id) REFERENCES students(id),
  FOREIGN KEY (seat_id) REFERENCES seats(id),
  FOREIGN KEY (allocation_version_id) REFERENCES allocation_versions(id),
  INDEX idx_active_seat (exam_session_id,seat_id,is_active),
  INDEX idx_active_student (exam_session_id,student_id,is_active)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS invigilation_duties (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  exam_session_id BIGINT UNSIGNED NOT NULL,
  hall_id INT UNSIGNED NOT NULL,
  staff_id INT UNSIGNED NOT NULL,
  allocation_version_id BIGINT UNSIGNED NULL,
  status ENUM('assigned','completed','cancelled') NOT NULL DEFAULT 'assigned',
  FOREIGN KEY (exam_session_id) REFERENCES exam_sessions(id),
  FOREIGN KEY (hall_id) REFERENCES halls(id),
  FOREIGN KEY (staff_id) REFERENCES staff(id),
  UNIQUE KEY uq_duty (exam_session_id,hall_id,staff_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS attendance (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  exam_session_id BIGINT UNSIGNED NOT NULL,
  student_id INT UNSIGNED NOT NULL,
  status ENUM('present','absent','late') NOT NULL,
  marked_by INT UNSIGNED NOT NULL,
  marked_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (exam_session_id) REFERENCES exam_sessions(id),
  FOREIGN KEY (student_id) REFERENCES students(id),
  FOREIGN KEY (marked_by) REFERENCES users(id),
  UNIQUE KEY uq_attendance (exam_session_id,student_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS incidents (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  exam_session_id BIGINT UNSIGNED NOT NULL,
  student_id INT UNSIGNED NULL,
  reported_by INT UNSIGNED NOT NULL,
  category VARCHAR(80) NOT NULL,
  description TEXT NOT NULL,
  status ENUM('open','under_review','resolved') NOT NULL DEFAULT 'open',
  reported_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (exam_session_id) REFERENCES exam_sessions(id),
  FOREIGN KEY (student_id) REFERENCES students(id),
  FOREIGN KEY (reported_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notifications (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  title VARCHAR(150) NOT NULL,
  message TEXT NOT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS audit_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  title VARCHAR(150) NOT NULL,
  action VARCHAR(100) NOT NULL,
  entity_type VARCHAR(80) NULL,
  entity_id BIGINT UNSIGNED NULL,
  details_json JSON NULL,
  ip_address VARCHAR(45) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;
