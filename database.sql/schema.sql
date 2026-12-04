CREATE DATABASE IF NOT EXISTS internship_management CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE internship_management;

CREATE TABLE IF NOT EXISTS users (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(254) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('intern', 'supervisor', 'administrator') NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX users_role_active (role, is_active)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS remember_tokens (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  selector CHAR(24) NOT NULL UNIQUE,
  token_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT remember_tokens_user_fk FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX remember_tokens_expiry (expires_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS internships (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  intern_id BIGINT UNSIGNED NOT NULL UNIQUE,
  supervisor_id BIGINT UNSIGNED NOT NULL,
  start_date DATE NOT NULL,
  end_date DATE NULL,
  required_hours DECIMAL(7,2) NOT NULL DEFAULT 0.00,
  status ENUM('active', 'completed') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT internships_intern_fk FOREIGN KEY (intern_id) REFERENCES users(id),
  CONSTRAINT internships_supervisor_fk FOREIGN KEY (supervisor_id) REFERENCES users(id),
  INDEX internships_supervisor_status (supervisor_id, status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS tasks (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  intern_id BIGINT UNSIGNED NOT NULL,
  supervisor_id BIGINT UNSIGNED NOT NULL,
  title VARCHAR(180) NOT NULL,
  description TEXT NOT NULL,
  due_date DATE NULL,
  status ENUM('todo', 'in_progress', 'submitted', 'needs_revision', 'approved') NOT NULL DEFAULT 'todo',
  review_comment TEXT NULL,
  reviewed_at DATETIME NULL,
  reviewed_by BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT tasks_intern_fk FOREIGN KEY (intern_id) REFERENCES users(id),
  CONSTRAINT tasks_supervisor_fk FOREIGN KEY (supervisor_id) REFERENCES users(id),
  CONSTRAINT tasks_reviewer_fk FOREIGN KEY (reviewed_by) REFERENCES users(id),
  INDEX tasks_intern_status (intern_id, status),
  INDEX tasks_supervisor_status (supervisor_id, status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS attendance (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  intern_id BIGINT UNSIGNED NOT NULL,
  attendance_date DATE NOT NULL,
  clock_in TIME NOT NULL,
  clock_out TIME NULL,
  note VARCHAR(500) NULL,
  status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
  review_comment TEXT NULL,
  reviewed_at DATETIME NULL,
  reviewed_by BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT attendance_intern_fk FOREIGN KEY (intern_id) REFERENCES users(id),
  CONSTRAINT attendance_reviewer_fk FOREIGN KEY (reviewed_by) REFERENCES users(id),
  UNIQUE KEY attendance_intern_day (intern_id, attendance_date),
  INDEX attendance_day_status (attendance_date, status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS journal_entries (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  intern_id BIGINT UNSIGNED NOT NULL,
  entry_date DATE NOT NULL,
  summary TEXT NOT NULL,
  hours DECIMAL(4,2) NOT NULL,
  status ENUM('draft', 'submitted', 'needs_revision', 'approved') NOT NULL DEFAULT 'draft',
  review_comment TEXT NULL,
  reviewed_at DATETIME NULL,
  reviewed_by BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT journal_intern_fk FOREIGN KEY (intern_id) REFERENCES users(id),
  CONSTRAINT journal_reviewer_fk FOREIGN KEY (reviewed_by) REFERENCES users(id),
  UNIQUE KEY journal_intern_day (intern_id, entry_date),
  INDEX journal_intern_status (intern_id, status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS leave_requests (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  intern_id BIGINT UNSIGNED NOT NULL,
  start_date DATE NOT NULL,
  end_date DATE NOT NULL,
  reason TEXT NOT NULL,
  status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
  review_comment TEXT NULL,
  reviewed_at DATETIME NULL,
  reviewed_by BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT leave_intern_fk FOREIGN KEY (intern_id) REFERENCES users(id),
  CONSTRAINT leave_reviewer_fk FOREIGN KEY (reviewed_by) REFERENCES users(id),
  INDEX leave_intern_status (intern_id, status),
  INDEX leave_status_dates (status, start_date, end_date)
) ENGINE=InnoDB;
