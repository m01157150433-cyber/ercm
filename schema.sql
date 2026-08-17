-- ============================================================================
-- ERCM Database Schema
-- Education Records and Coursework Management
-- ============================================================================
-- Fresh install:
--   mysql -u root < schema.sql
--
-- Default login: admin / admin123  |  teacher1 / admin123
-- Set $DB_NAME in config.php to: ercm
-- ============================================================================

CREATE DATABASE IF NOT EXISTS ercm
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE ercm;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS teaching_records;
DROP TABLE IF EXISTS subject_usage;
DROP TABLE IF EXISTS chapters;
DROP TABLE IF EXISTS subjects;
DROP TABLE IF EXISTS classes;
DROP TABLE IF EXISTS users;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------------
-- users — admin & teacher accounts
-- ---------------------------------------------------------------------------
CREATE TABLE users (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username      VARCHAR(100) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('admin', 'teacher') NOT NULL DEFAULT 'teacher',
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  last_login    DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_username (username),
  KEY idx_users_role (role),
  KEY idx_users_last_login (last_login)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='ERCM system users';

-- ---------------------------------------------------------------------------
-- classes — school form / class groups
-- ---------------------------------------------------------------------------
CREATE TABLE classes (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  class_name VARCHAR(100) NOT NULL,
  form_type  ENUM('Lower Form', 'Upper Form') NOT NULL DEFAULT 'Lower Form',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_classes_name_form (class_name, form_type),
  KEY idx_classes_form_type (form_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='School classes';

-- ---------------------------------------------------------------------------
-- subjects
-- ---------------------------------------------------------------------------
CREATE TABLE subjects (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  subject_name VARCHAR(150) NOT NULL,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_subjects_name (subject_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='School subjects';

-- ---------------------------------------------------------------------------
-- chapters — textbooks & chapters per subject
-- ---------------------------------------------------------------------------
CREATE TABLE chapters (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  subject_id       INT UNSIGNED NOT NULL,
  textbook_name    VARCHAR(255) NOT NULL,
  textbook_number  VARCHAR(50)  NOT NULL DEFAULT '',
  chapter_title    VARCHAR(255) NOT NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_chapters_subject_textbook_num (subject_id, textbook_number),
  KEY idx_chapters_subject (subject_id),
  KEY idx_chapters_textbook (textbook_name),
  CONSTRAINT fk_chapters_subject
    FOREIGN KEY (subject_id) REFERENCES subjects (id)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Textbook chapters';

-- ---------------------------------------------------------------------------
-- teaching_records — daily lesson plans / coursework records
-- ---------------------------------------------------------------------------
CREATE TABLE teaching_records (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  class_id       INT UNSIGNED NOT NULL,
  subject_id     INT UNSIGNED NOT NULL,
  textbook_name  VARCHAR(255) NOT NULL,
  chapter_id     INT UNSIGNED NOT NULL,
  topic          VARCHAR(500) NOT NULL,
  teaching_date  DATE NOT NULL,
  start_time     TIME NOT NULL,
  end_time       TIME NOT NULL,
  week_number    TINYINT UNSIGNED NOT NULL DEFAULT 1,
  notes          TEXT NULL,
  publisher_name VARCHAR(255) NOT NULL DEFAULT '',
  publisher_role VARCHAR(100) NOT NULL DEFAULT '',
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_records_date (teaching_date),
  KEY idx_records_class (class_id),
  KEY idx_records_subject (subject_id),
  KEY idx_records_chapter (chapter_id),
  KEY idx_records_publisher (publisher_name),
  KEY idx_records_date_class (teaching_date, class_id),
  CONSTRAINT fk_records_class
    FOREIGN KEY (class_id) REFERENCES classes (id)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_records_subject
    FOREIGN KEY (subject_id) REFERENCES subjects (id)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_records_chapter
    FOREIGN KEY (chapter_id) REFERENCES chapters (id)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Teaching & coursework records';

-- ---------------------------------------------------------------------------
-- subject_usage — optional usage tracking (manage_subject.php)
-- ---------------------------------------------------------------------------
CREATE TABLE subject_usage (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  subject_id INT UNSIGNED NOT NULL,
  used_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_usage_subject (subject_id),
  KEY idx_usage_used_at (used_at),
  CONSTRAINT fk_usage_subject
    FOREIGN KEY (subject_id) REFERENCES subjects (id)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Subject usage log';

-- ---------------------------------------------------------------------------
-- Seed data
-- Password for all demo users: admin123
-- ---------------------------------------------------------------------------

INSERT INTO users (username, password_hash, role) VALUES
  ('admin',    '$2y$10$zxwT.GgP4GQwPVOasOrO1ODbP7Wd3LqJY36EeLcRo.ltPAsZeS.h2', 'admin'),
  ('teacher1', '$2y$10$zxwT.GgP4GQwPVOasOrO1ODbP7Wd3LqJY36EeLcRo.ltPAsZeS.h2', 'teacher');

INSERT INTO classes (class_name, form_type) VALUES
  ('1 Amanah',  'Lower Form'),
  ('1 Bestari', 'Lower Form'),
  ('2 Cemerlang', 'Lower Form'),
  ('4 Tekun',   'Upper Form'),
  ('5 Jaya',    'Upper Form');

INSERT INTO subjects (subject_name) VALUES
  ('Mathematics'),
  ('Science'),
  ('English'),
  ('Bahasa Melayu'),
  ('History');

INSERT INTO chapters (subject_id, textbook_name, textbook_number, chapter_title) VALUES
  (1, 'Mathematics Form 1', '1.1', 'Numbers and Operations'),
  (1, 'Mathematics Form 1', '1.2', 'Fractions, Decimals and Percentages'),
  (2, 'Science Form 1', '2.1', 'Introduction to Science'),
  (2, 'Science Form 1', '2.2', 'Cell as a Unit of Life'),
  (3, 'English Form 1', '3.1', 'Greetings and Introductions'),
  (4, 'Bahasa Melayu Tingkatan 1', '4.1', 'Pengenalan Kepada Bahasa');

INSERT INTO teaching_records (
  class_id, subject_id, textbook_name, chapter_id, topic,
  teaching_date, start_time, end_time, week_number, notes,
  publisher_name, publisher_role
) VALUES
  (
    1, 1, 'Mathematics Form 1', 1,
    'Introduction to Whole Numbers',
    CURDATE(), '08:00:00', '09:00:00', WEEK(CURDATE(), 3),
    'Demo record — replace with real lesson data.',
    'teacher1', 'teacher'
  );
