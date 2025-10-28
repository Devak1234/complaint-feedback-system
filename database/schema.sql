-- Complaint Management System - MySQL Schema and Seed Data
-- Run this in phpMyAdmin or MySQL CLI
-- USE complaint_db;

-- Drop tables in reverse dependency order
DROP VIEW IF EXISTS v_complaint_counts;
DROP TABLE IF EXISTS responses;
DROP TABLE IF EXISTS complaints;
DROP TABLE IF EXISTS feedback;
DROP TABLE IF EXISTS students;
DROP TABLE IF EXISTS faculty;
DROP TABLE IF EXISTS admins;

-- Users: students, faculty, admins
CREATE TABLE students (
  id INT AUTO_INCREMENT PRIMARY KEY,
  roll_no VARCHAR(50) UNIQUE,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(160) NOT NULL UNIQUE,
  department VARCHAR(120),
  year_level VARCHAR(20),
  password_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE faculty (
  id INT AUTO_INCREMENT PRIMARY KEY,
  employee_no VARCHAR(50) UNIQUE,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(160) NOT NULL UNIQUE,
  department VARCHAR(120),
  password_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE admins (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(160) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Complaints
CREATE TABLE complaints (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  title VARCHAR(200) NOT NULL,
  category ENUM('Academic','Infrastructure','Hostel','Canteen','Other') NOT NULL,
  description TEXT NOT NULL,
  attachment_path VARCHAR(255),
  assigned_faculty_id INT NULL,
  status ENUM('Pending','In Progress','Resolved') DEFAULT 'Pending',
  is_anonymous TINYINT(1) DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
  FOREIGN KEY (assigned_faculty_id) REFERENCES faculty(id) ON DELETE SET NULL
);

-- Admin/faculty responses on complaints
CREATE TABLE responses (
  id INT AUTO_INCREMENT PRIMARY KEY,
  complaint_id INT NOT NULL,
  responder_role ENUM('Admin','Faculty') NOT NULL,
  responder_id INT NOT NULL,
  note TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (complaint_id) REFERENCES complaints(id) ON DELETE CASCADE
);

-- Feedback
CREATE TABLE feedback (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  faculty_id INT NULL,
  course VARCHAR(160) NULL,
  rating TINYINT NOT NULL CHECK (rating BETWEEN 1 AND 5),
  comment TEXT,
  is_anonymous TINYINT(1) DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
  FOREIGN KEY (faculty_id) REFERENCES faculty(id) ON DELETE SET NULL
);

-- Seed data (password for all: Pass@123)
SET @pwd := '$2y$10$9z9o1nq1M3JHkqk1zv8OxeJrI7K5f0r8y3Q3iY1bQ7m5e0O0a3mQy';
-- The above is bcrypt for Pass@123 generated with PHP password_hash

INSERT INTO admins (name, email, password_hash) VALUES
('System Admin', 'admin@cms.test', @pwd);

INSERT INTO faculty (employee_no, name, email, department, password_hash) VALUES
('F001', 'Dr. Anika Rao', 'anika.rao@cms.test', 'Computer Science', @pwd),
('F002', 'Prof. Rahul Mehta', 'rahul.mehta@cms.test', 'Electrical', @pwd);

INSERT INTO students (roll_no, name, email, department, year_level, password_hash) VALUES
('S001', 'Dev Anand', 'dev.anand@cms.test', 'Computer Science', '3', @pwd),
('S002', 'Priya Singh', 'priya.singh@cms.test', 'Mechanical', '2', @pwd);

INSERT INTO complaints (student_id, title, category, description, assigned_faculty_id, status, is_anonymous)
VALUES
(1, 'Projector not working in Lab 2', 'Infrastructure', 'The projector flickers and shuts down frequently.', 1, 'In Progress', 0),
(2, 'Confusion in assignment grading', 'Academic', 'Grades posted do not match rubric.', 2, 'Pending', 1);

INSERT INTO feedback (student_id, faculty_id, course, rating, comment, is_anonymous) VALUES
(1, 1, 'Database Systems', 5, 'Great explanations and practical sessions.', 0),
(2, 2, 'Circuits I', 3, 'Needs more examples in lectures.', 1);

-- Simple views for analytics convenience
DROP VIEW IF EXISTS v_complaint_counts;
CREATE VIEW v_complaint_counts AS
SELECT category, status, COUNT(*) AS total
FROM complaints
GROUP BY category, status;


