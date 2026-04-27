-- Create the database
CREATE DATABASE IF NOT EXISTS schoolresults;
USE schoolresults;

-- Drop all tables to start fresh (in correct order to avoid foreign key issues)
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS results;
DROP TABLE IF EXISTS subjects;
DROP TABLE IF EXISTS students;
DROP TABLE IF EXISTS classes;
DROP TABLE IF EXISTS admins;
SET FOREIGN_KEY_CHECKS = 1;

-- Create classes table
CREATE TABLE classes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    class_name VARCHAR(50) NOT NULL UNIQUE,
    description TEXT
);

-- Create admins table
CREATE TABLE admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    name VARCHAR(100) NOT NULL,
    role ENUM('admin', 'teacher') DEFAULT 'teacher',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create students table
CREATE TABLE students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    roll_no VARCHAR(20) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    class_id INT NOT NULL,
    section VARCHAR(10) NOT NULL DEFAULT 'A',
    email VARCHAR(100),
    phone VARCHAR(15),
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE
);

-- Create subjects table
CREATE TABLE subjects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    subject_code VARCHAR(20) NOT NULL,
    subject_name VARCHAR(100) NOT NULL,
    class_id INT NOT NULL,
    section VARCHAR(10) DEFAULT NULL,
    total_marks DECIMAL(5,2) NOT NULL DEFAULT 100.00,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
    UNIQUE KEY unique_subject_code_section (subject_code, class_id, section)
);

-- Create results table
CREATE TABLE results (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    subject_id INT NOT NULL,
    marks_obtained DECIMAL(5,2) NOT NULL,
    exam_type VARCHAR(50) NOT NULL DEFAULT 'Final Exam',
    exam_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_result (student_id, subject_id, exam_type, exam_date),
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE
);

-- Insert default classes
INSERT INTO classes (class_name, description) VALUES 
('Class 9', 'Ninth Grade'),
('Class 10', 'Tenth Grade'),
('Class 11', 'Eleventh Grade'),
('Class 12', 'Twelfth Grade');

-- Insert default admin accounts
-- Password for both: 'password'
INSERT INTO admins (username, password, name, role) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Super Admin', 'admin'),
('teacher1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Math Teacher', 'teacher');

-- Insert sample students
-- Password for all students: 'student123'
INSERT INTO students (roll_no, name, class_id, section, email, phone, password) VALUES 
('S1001', 'John Doe', 2, 'A', 'john@example.com', '1234567890', '$2y$10$K1K7V5jJ8V5V5V5V5V5V5.O5V5V5V5V5V5V5V5V5V5V5V5V5V5V5V'),
('S1002', 'Jane Smith', 2, 'B', 'jane@example.com', '0987654321', '$2y$10$L2L3V6jJ9V6V6V6V6V6V6.P6V6V6V6V6V6V6V6V6V6V6V6V6V6V6V'),
('S1003', 'Mike Johnson', 1, 'A', 'mike@example.com', '1122334455', '$2y$10$M3M4V7kK0V7V7V7V7V7V7.Q7V7V7V7V7V7V7V7V7V7V7V7V7V7V7V');

-- Insert sample subjects for Class 10 (class_id = 2)
INSERT INTO subjects (subject_code, subject_name, class_id, section, total_marks) VALUES 
('MATH10', 'Mathematics', 2, NULL, 100.00),        -- Available to all sections of Class 10
('SCI10', 'Science', 2, NULL, 100.00),              -- Available to all sections of Class 10
('ENG10', 'English', 2, 'A', 100.00),               -- Only for Section A of Class 10
('HIST10', 'History', 2, 'B', 100.00),              -- Only for Section B of Class 10
('COMP10', 'Computer Science', 2, NULL, 100.00);    -- Available to all sections of Class 10

-- Insert sample subjects for Class 9 (class_id = 1)
INSERT INTO subjects (subject_code, subject_name, class_id, section, total_marks) VALUES 
('MATH9', 'Mathematics', 1, NULL, 100.00),
('SCI9', 'Science', 1, NULL, 100.00),
('ENG9', 'English', 1, NULL, 100.00);

-- Insert sample results for John Doe (student_id = 1, Class 10 Section A)
INSERT INTO results (student_id, subject_id, marks_obtained, exam_type, exam_date) VALUES 
(1, 1, 85.50, 'Final Exam', '2025-09-15'),  -- Mathematics
(1, 2, 92.00, 'Final Exam', '2025-09-15'),  -- Science  
(1, 3, 78.25, 'Final Exam', '2025-09-15'),  -- English (Section A only)
(1, 5, 88.75, 'Final Exam', '2025-09-15');  -- Computer Science

-- Insert sample results for Jane Smith (student_id = 2, Class 10 Section B)
INSERT INTO results (student_id, subject_id, marks_obtained, exam_type, exam_date) VALUES 
(2, 1, 76.00, 'Final Exam', '2025-09-15'),  -- Mathematics
(2, 2, 84.50, 'Final Exam', '2025-09-15'),  -- Science
(2, 4, 91.25, 'Final Exam', '2025-09-15'),  -- History (Section B only)
(2, 5, 82.00, 'Final Exam', '2025-09-15');  -- Computer Science

-- Insert sample results for Mike Johnson (student_id = 3, Class 9 Section A)
INSERT INTO results (student_id, subject_id, marks_obtained, exam_type, exam_date) VALUES 
(3, 6, 89.00, 'Final Exam', '2025-09-15'),  -- Mathematics
(3, 7, 77.50, 'Final Exam', '2025-09-15'),  -- Science
(3, 8, 85.75, 'Final Exam', '2025-09-15');  -- English