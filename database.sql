-- Smart Attendance System Database Schema
-- Suitable for MySQL 8.x and MariaDB

CREATE DATABASE IF NOT EXISTS smart_attendance;
USE smart_attendance;

-- 1. Departments Table
CREATE TABLE IF NOT EXISTS departments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Admins Table
CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    full_name VARCHAR(100) NULL DEFAULT 'System Administrator',
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Students Table
CREATE TABLE IF NOT EXISTS students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id VARCHAR(20) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    department_id INT NOT NULL,
    year ENUM('1st Year','2nd Year','3rd Year','4th Year','M.Sc 1st Year','M.Sc 2nd Year') NOT NULL,
    photo VARCHAR(255) NULL,
    email VARCHAR(100) NULL,
    phone VARCHAR(20) NULL,
    status ENUM('active','inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Face Data Table (stores Float32Array descriptors for training)
CREATE TABLE IF NOT EXISTS face_data (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    descriptor TEXT NOT NULL, -- JSON formatted 128 float array
    image_path VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Attendance Table
CREATE TABLE IF NOT EXISTS attendance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    attendance_date DATE NOT NULL,
    attendance_time TIME NOT NULL,
    confidence DECIMAL(5,2) NULL,
    status ENUM('present','absent','late','manual') DEFAULT 'present',
    marked_by ENUM('system','admin') DEFAULT 'system',
    remarks VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_daily_attendance (student_id, attendance_date),
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Activity Log Table
CREATE TABLE IF NOT EXISTS activity_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admin_id INT NULL,
    action VARCHAR(100) NOT NULL,
    description TEXT NULL,
    ip_address VARCHAR(45) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Email Notifications Table
CREATE TABLE IF NOT EXISTS email_notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    subject VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('sent','failed','pending') DEFAULT 'pending',
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- SEED DATA
-- --------------------------------------------------------

-- Insert departments if not exist
INSERT INTO departments (id, name, description) VALUES
(1, 'Computer Science', 'Department of Computer Science and IT'),
(2, 'Information Technology', 'Department of Information Technology'),
(3, 'Electronics', 'Department of Electronics and Communication'),
(4, 'Mathematics', 'Department of Mathematics'),
(5, 'Physics', 'Department of Physics')
ON DUPLICATE KEY UPDATE name=name;

-- Insert default admin account: username 'admin', password 'admin123' (hashed)
-- Password Hash: $2y$10$WpZ6G9wD0Kqf26/2/C2iM.9G07nfe/1Dq1Tz2nZ.nBwLzWqVqD3eq
INSERT INTO admins (id, username, password, email, full_name) VALUES
(1, 'admin', '$2y$10$WpZ6G9wD0Kqf26/2/C2iM.9G07nfe/1Dq1Tz2nZ.nBwLzWqVqD3eq', 'admin@smartattendance.edu', 'System Administrator')
ON DUPLICATE KEY UPDATE username=username;

-- --------------------------------------------------------
-- SAMPLE / DUMMY DATA FOR TESTING
-- Populates: Total Students, Present Today, Absent Today, Attendance Rate
-- --------------------------------------------------------

-- Insert sample students
INSERT INTO students (id, student_id, name, department_id, year, photo, email, phone, status) VALUES
(1, 'STU001', 'Aarav Sharma', 1, '3rd Year', 'uploads/profiles/default.png', 'aarav.sharma@example.com', '9876543201', 'active'),
(2, 'STU002', 'Priya Patel', 1, '3rd Year', 'uploads/profiles/default.png', 'priya.patel@example.com', '9876543202', 'active'),
(3, 'STU003', 'Rahul Verma', 2, '2nd Year', 'uploads/profiles/default.png', 'rahul.verma@example.com', '9876543203', 'active'),
(4, 'STU004', 'Ananya Iyer', 2, '2nd Year', 'uploads/profiles/default.png', 'ananya.iyer@example.com', '9876543204', 'active'),
(5, 'STU005', 'Rohan Nair', 3, '4th Year', 'uploads/profiles/default.png', 'rohan.nair@example.com', '9876543205', 'active'),
(6, 'STU006', 'Sneha Reddy', 3, '4th Year', 'uploads/profiles/default.png', 'sneha.reddy@example.com', '9876543206', 'active'),
(7, 'STU007', 'Vikram Singh', 4, '1st Year', 'uploads/profiles/default.png', 'vikram.singh@example.com', '9876543207', 'active'),
(8, 'STU008', 'Meera Joshi', 4, '1st Year', 'uploads/profiles/default.png', 'meera.joshi@example.com', '9876543208', 'active'),
(9, 'STU009', 'Karthik Raman', 5, 'M.Sc 1st Year', 'uploads/profiles/default.png', 'karthik.raman@example.com', '9876543209', 'active'),
(10, 'STU010', 'Divya Menon', 5, 'M.Sc 2nd Year', 'uploads/profiles/default.png', 'divya.menon@example.com', '9876543210', 'active'),
(11, 'STU011', 'Arjun Gupta', 1, '1st Year', 'uploads/profiles/default.png', 'arjun.gupta@example.com', '9876543211', 'active'),
(12, 'STU012', 'Pooja Das', 2, '3rd Year', 'uploads/profiles/default.png', 'pooja.das@example.com', '9876543212', 'active')
ON DUPLICATE KEY UPDATE name=VALUES(name), department_id=VALUES(department_id), year=VALUES(year), status=VALUES(status);

-- Insert sample attendance records for Today (CURDATE())
INSERT INTO attendance (student_id, attendance_date, attendance_time, confidence, status, marked_by, remarks) VALUES
(1, CURDATE(), '08:52:14', 98.40, 'present', 'system', 'Face verified'),
(2, CURDATE(), '08:55:30', 97.20, 'present', 'system', 'Face verified'),
(3, CURDATE(), '08:58:05', 96.80, 'present', 'system', 'Face verified'),
(4, CURDATE(), '09:02:18', 99.10, 'present', 'system', 'Face verified'),
(5, CURDATE(), '09:05:42', 95.50, 'present', 'system', 'Face verified'),
(6, CURDATE(), '09:35:10', 93.50, 'late', 'system', 'Late arrival'),
(7, CURDATE(), '09:10:12', 96.00, 'present', 'system', 'Face verified'),
(8, CURDATE(), '10:00:00', NULL, 'absent', 'admin', 'Unexcused absence'),
(9, CURDATE(), '09:12:45', 94.70, 'present', 'system', 'Face verified'),
(10, CURDATE(), '09:42:55', 95.20, 'late', 'system', 'Late arrival'),
(11, CURDATE(), '09:14:20', 98.00, 'present', 'system', 'Face verified')
ON DUPLICATE KEY UPDATE status=VALUES(status), attendance_time=VALUES(attendance_time), confidence=VALUES(confidence);

-- Insert sample historical attendance for trend analysis (past 3 days)
INSERT INTO attendance (student_id, attendance_date, attendance_time, confidence, status, marked_by, remarks) VALUES
(1, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '08:50:40', 98.10, 'present', 'system', 'Face verified'),
(2, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '08:53:10', 97.60, 'present', 'system', 'Face verified'),
(3, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '08:55:55', 96.70, 'present', 'system', 'Face verified'),
(4, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '08:58:30', 98.90, 'present', 'system', 'Face verified'),
(5, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '09:01:45', 96.50, 'present', 'system', 'Face verified'),
(6, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '09:05:00', 97.00, 'present', 'system', 'Face verified'),
(7, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '09:08:20', 98.40, 'present', 'system', 'Face verified'),
(9, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '09:12:00', 95.80, 'present', 'system', 'Face verified'),
(10, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '09:38:15', 93.40, 'late', 'system', 'Late arrival'),
(11, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '09:15:30', 98.20, 'present', 'system', 'Face verified'),
(12, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '09:19:10', 95.30, 'present', 'system', 'Face verified'),
(1, DATE_SUB(CURDATE(), INTERVAL 2 DAY), '08:51:00', 97.80, 'present', 'system', 'Face verified'),
(2, DATE_SUB(CURDATE(), INTERVAL 2 DAY), '08:54:20', 97.10, 'present', 'system', 'Face verified'),
(3, DATE_SUB(CURDATE(), INTERVAL 2 DAY), '08:56:50', 96.40, 'present', 'system', 'Face verified'),
(4, DATE_SUB(CURDATE(), INTERVAL 2 DAY), '08:59:15', 99.20, 'present', 'system', 'Face verified'),
(5, DATE_SUB(CURDATE(), INTERVAL 2 DAY), '09:36:40', 92.80, 'late', 'system', 'Late arrival'),
(7, DATE_SUB(CURDATE(), INTERVAL 2 DAY), '09:07:30', 98.30, 'present', 'system', 'Face verified'),
(9, DATE_SUB(CURDATE(), INTERVAL 2 DAY), '09:11:00', 95.10, 'present', 'system', 'Face verified'),
(10, DATE_SUB(CURDATE(), INTERVAL 2 DAY), '09:13:45', 96.00, 'present', 'system', 'Face verified'),
(11, DATE_SUB(CURDATE(), INTERVAL 2 DAY), '09:16:10', 97.90, 'present', 'system', 'Face verified'),
(1, DATE_SUB(CURDATE(), INTERVAL 3 DAY), '08:49:30', 98.50, 'present', 'system', 'Face verified'),
(2, DATE_SUB(CURDATE(), INTERVAL 3 DAY), '08:53:15', 96.90, 'present', 'system', 'Face verified'),
(3, DATE_SUB(CURDATE(), INTERVAL 3 DAY), '08:57:40', 97.30, 'present', 'system', 'Face verified'),
(4, DATE_SUB(CURDATE(), INTERVAL 3 DAY), '09:00:10', 98.80, 'present', 'system', 'Face verified'),
(5, DATE_SUB(CURDATE(), INTERVAL 3 DAY), '09:02:55', 96.10, 'present', 'system', 'Face verified'),
(6, DATE_SUB(CURDATE(), INTERVAL 3 DAY), '09:06:20', 95.70, 'present', 'system', 'Face verified'),
(7, DATE_SUB(CURDATE(), INTERVAL 3 DAY), '09:09:00', 97.90, 'present', 'system', 'Face verified'),
(9, DATE_SUB(CURDATE(), INTERVAL 3 DAY), '09:12:10', 96.30, 'present', 'system', 'Face verified'),
(10, DATE_SUB(CURDATE(), INTERVAL 3 DAY), '09:14:35', 95.50, 'present', 'system', 'Face verified'),
(11, DATE_SUB(CURDATE(), INTERVAL 3 DAY), '09:17:15', 98.00, 'present', 'system', 'Face verified'),
(12, DATE_SUB(CURDATE(), INTERVAL 3 DAY), '09:20:00', 94.20, 'present', 'system', 'Face verified')
ON DUPLICATE KEY UPDATE status=VALUES(status), attendance_time=VALUES(attendance_time), confidence=VALUES(confidence);
