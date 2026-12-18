-- Smart Attendance System Database Schema - PostgreSQL
-- Run this in PostgreSQL: psql -U postgres -d smart_attendance -f database_pgsql.sql

-- Create database (run as postgres superuser first)
-- CREATE DATABASE smart_attendance;
-- \c smart_attendance;

-- ============================================================
-- TYPES / ENUMS
-- ============================================================

CREATE TYPE student_year AS ENUM (
    '1st Year', '2nd Year', '3rd Year', '4th Year', 
    'M.Sc 1st Year', 'M.Sc 2nd Year'
);

CREATE TYPE student_status AS ENUM ('active', 'inactive');

CREATE TYPE attendance_status AS ENUM ('present', 'absent', 'late', 'manual');

CREATE TYPE marked_by AS ENUM ('system', 'admin');

CREATE TYPE email_status AS ENUM ('sent', 'failed', 'pending');

-- ============================================================
-- TABLES
-- ============================================================

-- 1. Departments Table
CREATE TABLE IF NOT EXISTS departments (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. Admins Table
CREATE TABLE IF NOT EXISTS admins (
    id SERIAL PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    full_name VARCHAR(100) NULL DEFAULT 'System Administrator',
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 3. Students Table
CREATE TABLE IF NOT EXISTS students (
    id SERIAL PRIMARY KEY,
    student_id VARCHAR(20) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    department_id INT NOT NULL REFERENCES departments(id) ON DELETE RESTRICT,
    year student_year NOT NULL,
    photo VARCHAR(255) NULL,
    email VARCHAR(100) NULL,
    phone VARCHAR(20) NULL,
    status student_status DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 4. Face Data Table (stores Float32Array descriptors for training)
CREATE TABLE IF NOT EXISTS face_data (
    id SERIAL PRIMARY KEY,
    student_id INT NOT NULL REFERENCES students(id) ON DELETE CASCADE,
    descriptor TEXT NOT NULL, -- JSON formatted 128 float array
    image_path VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 5. Attendance Table
CREATE TABLE IF NOT EXISTS attendance (
    id SERIAL PRIMARY KEY,
    student_id INT NOT NULL REFERENCES students(id) ON DELETE CASCADE,
    attendance_date DATE NOT NULL,
    attendance_time TIME NOT NULL,
    confidence DECIMAL(5,2) NULL,
    status attendance_status DEFAULT 'present',
    marked_by marked_by DEFAULT 'system',
    remarks VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (student_id, attendance_date)
);

-- 6. Activity Log Table
CREATE TABLE IF NOT EXISTS activity_log (
    id SERIAL PRIMARY KEY,
    admin_id INT NULL REFERENCES admins(id) ON DELETE SET NULL,
    action VARCHAR(100) NOT NULL,
    description TEXT NULL,
    ip_address VARCHAR(45) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 7. Email Notifications Table
CREATE TABLE IF NOT EXISTS email_notifications (
    id SERIAL PRIMARY KEY,
    student_id INT NOT NULL REFERENCES students(id) ON DELETE CASCADE,
    subject VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status email_status DEFAULT 'pending'
);

-- ============================================================
-- TRIGGERS for updated_at
-- ============================================================

CREATE OR REPLACE FUNCTION update_updated_at_column()
RETURNS TRIGGER AS $$
BEGIN
    NEW.updated_at = CURRENT_TIMESTAMP;
    RETURN NEW;
END;
$$ language 'plpgsql';

DROP TRIGGER IF EXISTS update_students_updated_at ON students;
CREATE TRIGGER update_students_updated_at
    BEFORE UPDATE ON students
    FOR EACH ROW
    EXECUTE FUNCTION update_updated_at_column();

-- ============================================================
-- INDEXES
-- ============================================================

CREATE INDEX IF NOT EXISTS idx_students_department ON students(department_id);
CREATE INDEX IF NOT EXISTS idx_students_student_id ON students(student_id);
CREATE INDEX IF NOT EXISTS idx_attendance_date ON attendance(attendance_date);
CREATE INDEX IF NOT EXISTS idx_attendance_student_date ON attendance(student_id, attendance_date);
CREATE INDEX IF NOT EXISTS idx_face_data_student ON face_data(student_id);
CREATE INDEX IF NOT EXISTS idx_activity_log_admin ON activity_log(admin_id);
CREATE INDEX IF NOT EXISTS idx_activity_log_created ON activity_log(created_at);
CREATE INDEX IF NOT EXISTS idx_email_notifications_student ON email_notifications(student_id);

-- ============================================================
-- SEED DATA
-- ============================================================

-- Insert departments
INSERT INTO departments (name, description) VALUES
    ('Computer Science', 'Department of Computer Science and IT'),
    ('Information Technology', 'Department of Information Technology'),
    ('Electronics', 'Department of Electronics and Communication'),
    ('Mathematics', 'Department of Mathematics'),
    ('Physics', 'Department of Physics')
ON CONFLICT (name) DO NOTHING;

-- Insert default admin account: username 'admin', password 'admin123' (hashed)
-- Password Hash: $2y$10$axJ.eAfsF2FO2DUU8sppMe2KGBZfGiZoiIc5zzHG4BpVueiQwfKSe
INSERT INTO admins (username, password, email, full_name) VALUES
    ('admin', '$2y$10$axJ.eAfsF2FO2DUU8sppMe2KGBZfGiZoiIc5zzHG4BpVueiQwfKSe', 'admin@smartattendance.edu', 'System Administrator')
ON CONFLICT (username) DO NOTHING;

-- ============================================================
-- SAMPLE / DUMMY DATA FOR TESTING
-- ============================================================

-- Insert sample students
INSERT INTO students (student_id, name, department_id, year, photo, email, phone, status) VALUES
    ('STU001', 'Aarav Sharma', 1, '3rd Year', 'uploads/profiles/default.png', 'aarav.sharma@example.com', '9876543201', 'active'),
    ('STU002', 'Priya Patel', 1, '3rd Year', 'uploads/profiles/default.png', 'priya.patel@example.com', '9876543202', 'active'),
    ('STU003', 'Rahul Verma', 2, '2nd Year', 'uploads/profiles/default.png', 'rahul.verma@example.com', '9876543203', 'active'),
    ('STU004', 'Ananya Iyer', 2, '2nd Year', 'uploads/profiles/default.png', 'ananya.iyer@example.com', '9876543204', 'active'),
    ('STU005', 'Rohan Nair', 3, '4th Year', 'uploads/profiles/default.png', 'rohan.nair@example.com', '9876543205', 'active'),
    ('STU006', 'Sneha Reddy', 3, '4th Year', 'uploads/profiles/default.png', 'sneha.reddy@example.com', '9876543206', 'active'),
    ('STU007', 'Vikram Singh', 4, '1st Year', 'uploads/profiles/default.png', 'vikram.singh@example.com', '9876543207', 'active'),
    ('STU008', 'Meera Joshi', 4, '1st Year', 'uploads/profiles/default.png', 'meera.joshi@example.com', '9876543208', 'active'),
    ('STU009', 'Karthik Raman', 5, 'M.Sc 1st Year', 'uploads/profiles/default.png', 'karthik.raman@example.com', '9876543209', 'active'),
    ('STU010', 'Divya Menon', 5, 'M.Sc 2nd Year', 'uploads/profiles/default.png', 'divya.menon@example.com', '9876543210', 'active'),
    ('STU011', 'Arjun Gupta', 1, '1st Year', 'uploads/profiles/default.png', 'arjun.gupta@example.com', '9876543211', 'active'),
    ('STU012', 'Pooja Das', 2, '3rd Year', 'uploads/profiles/default.png', 'pooja.das@example.com', '9876543212', 'active')
ON CONFLICT (student_id) DO UPDATE SET
    name = EXCLUDED.name,
    department_id = EXCLUDED.department_id,
    year = EXCLUDED.year,
    status = EXCLUDED.status;

-- Insert sample attendance records for Today (CURRENT_DATE)
INSERT INTO attendance (student_id, attendance_date, attendance_time, confidence, status, marked_by, remarks) VALUES
    (1, CURRENT_DATE, '08:52:14', 98.40, 'present', 'system', 'Face verified'),
    (2, CURRENT_DATE, '08:55:30', 97.20, 'present', 'system', 'Face verified'),
    (3, CURRENT_DATE, '08:58:05', 96.80, 'present', 'system', 'Face verified'),
    (4, CURRENT_DATE, '09:02:18', 99.10, 'present', 'system', 'Face verified'),
    (5, CURRENT_DATE, '09:05:42', 95.50, 'present', 'system', 'Face verified'),
    (6, CURRENT_DATE, '09:35:10', 93.50, 'late', 'system', 'Late arrival'),
    (7, CURRENT_DATE, '09:10:12', 96.00, 'present', 'system', 'Face verified'),
    (8, CURRENT_DATE, '10:00:00', NULL, 'absent', 'admin', 'Unexcused absence'),
    (9, CURRENT_DATE, '09:12:45', 94.70, 'present', 'system', 'Face verified'),
    (10, CURRENT_DATE, '09:42:55', 95.20, 'late', 'system', 'Late arrival'),
    (11, CURRENT_DATE, '09:14:20', 98.00, 'present', 'system', 'Face verified')
ON CONFLICT (student_id, attendance_date) DO UPDATE SET
    status = EXCLUDED.status,
    attendance_time = EXCLUDED.attendance_time,
    confidence = EXCLUDED.confidence;

-- Insert sample historical attendance for trend analysis (past 3 days)
INSERT INTO attendance (student_id, attendance_date, attendance_time, confidence, status, marked_by, remarks) VALUES
    (1, CURRENT_DATE - INTERVAL '1 day', '08:50:40', 98.10, 'present', 'system', 'Face verified'),
    (2, CURRENT_DATE - INTERVAL '1 day', '08:53:10', 97.60, 'present', 'system', 'Face verified'),
    (3, CURRENT_DATE - INTERVAL '1 day', '08:55:55', 96.70, 'present', 'system', 'Face verified'),
    (4, CURRENT_DATE - INTERVAL '1 day', '08:58:30', 98.90, 'present', 'system', 'Face verified'),
    (5, CURRENT_DATE - INTERVAL '1 day', '09:01:45', 96.50, 'present', 'system', 'Face verified'),
    (6, CURRENT_DATE - INTERVAL '1 day', '09:05:00', 97.00, 'present', 'system', 'Face verified'),
    (7, CURRENT_DATE - INTERVAL '1 day', '09:08:20', 98.40, 'present', 'system', 'Face verified'),
    (9, CURRENT_DATE - INTERVAL '1 day', '09:12:00', 95.80, 'present', 'system', 'Face verified'),
    (10, CURRENT_DATE - INTERVAL '1 day', '09:38:15', 93.40, 'late', 'system', 'Late arrival'),
    (11, CURRENT_DATE - INTERVAL '1 day', '09:15:30', 98.20, 'present', 'system', 'Face verified'),
    (12, CURRENT_DATE - INTERVAL '1 day', '09:19:10', 95.30, 'present', 'system', 'Face verified'),
    (1, CURRENT_DATE - INTERVAL '2 days', '08:51:00', 97.80, 'present', 'system', 'Face verified'),
    (2, CURRENT_DATE - INTERVAL '2 days', '08:54:20', 97.10, 'present', 'system', 'Face verified'),
    (3, CURRENT_DATE - INTERVAL '2 days', '08:56:50', 96.40, 'present', 'system', 'Face verified'),
    (4, CURRENT_DATE - INTERVAL '2 days', '08:59:15', 99.20, 'present', 'system', 'Face verified'),
    (5, CURRENT_DATE - INTERVAL '2 days', '09:36:40', 92.80, 'late', 'system', 'Late arrival'),
    (7, CURRENT_DATE - INTERVAL '2 days', '09:07:30', 98.30, 'present', 'system', 'Face verified'),
    (9, CURRENT_DATE - INTERVAL '2 days', '09:11:00', 95.10, 'present', 'system', 'Face verified'),
    (10, CURRENT_DATE - INTERVAL '2 days', '09:13:45', 96.00, 'present', 'system', 'Face verified'),
    (11, CURRENT_DATE - INTERVAL '2 days', '09:16:10', 97.90, 'present', 'system', 'Face verified'),
    (1, CURRENT_DATE - INTERVAL '3 days', '08:49:30', 98.50, 'present', 'system', 'Face verified'),
    (2, CURRENT_DATE - INTERVAL '3 days', '08:53:15', 96.90, 'present', 'system', 'Face verified'),
    (3, CURRENT_DATE - INTERVAL '3 days', '08:57:40', 97.30, 'present', 'system', 'Face verified'),
    (4, CURRENT_DATE - INTERVAL '3 days', '09:00:10', 98.80, 'present', 'system', 'Face verified'),
    (5, CURRENT_DATE - INTERVAL '3 days', '09:02:55', 96.10, 'present', 'system', 'Face verified'),
    (6, CURRENT_DATE - INTERVAL '3 days', '09:06:20', 95.70, 'present', 'system', 'Face verified'),
    (7, CURRENT_DATE - INTERVAL '3 days', '09:09:00', 97.90, 'present', 'system', 'Face verified'),
    (9, CURRENT_DATE - INTERVAL '3 days', '09:12:10', 96.30, 'present', 'system', 'Face verified'),
    (10, CURRENT_DATE - INTERVAL '3 days', '09:14:35', 95.50, 'present', 'system', 'Face verified'),
    (11, CURRENT_DATE - INTERVAL '3 days', '09:17:15', 98.00, 'present', 'system', 'Face verified'),
    (12, CURRENT_DATE - INTERVAL '3 days', '09:20:00', 94.20, 'present', 'system', 'Face verified')
ON CONFLICT (student_id, attendance_date) DO UPDATE SET
    status = EXCLUDED.status,
    attendance_time = EXCLUDED.attendance_time,
    confidence = EXCLUDED.confidence;
