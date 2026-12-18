<?php
/**
 * Database Seeder Script
 * Seeds dummy / sample data for Students and Attendance records
 * Run from CLI: php seed.php
 * Or access via browser: http://localhost/FAT/seed.php
 */

require_once __DIR__ . '/config/database.php';

try {
    echo "Starting database seeding...\n";

    // 1. Ensure Departments exist
    $departments = [
        [1, 'Computer Science', 'Department of Computer Science and IT'],
        [2, 'Information Technology', 'Department of Information Technology'],
        [3, 'Electronics', 'Department of Electronics and Communication'],
        [4, 'Mathematics', 'Department of Mathematics'],
        [5, 'Physics', 'Department of Physics']
    ];

    $deptStmt = $pdo->prepare("
        INSERT INTO departments (id, name, description) 
        VALUES (?, ?, ?) 
        ON CONFLICT (id) DO UPDATE SET name = EXCLUDED.name, description = EXCLUDED.description
    ");
    foreach ($departments as $dept) {
        $deptStmt->execute($dept);
    }
    echo "✓ Departments verified.\n";

    // 2. Insert Dummy Students
    $students = [
        [1, 'STU001', 'Aarav Sharma', 1, '3rd Year', 'uploads/profiles/default.png', 'aarav.sharma@example.com', '9876543201', 'active'],
        [2, 'STU002', 'Priya Patel', 1, '3rd Year', 'uploads/profiles/default.png', 'priya.patel@example.com', '9876543202', 'active'],
        [3, 'STU003', 'Rahul Verma', 2, '2nd Year', 'uploads/profiles/default.png', 'rahul.verma@example.com', '9876543203', 'active'],
        [4, 'STU004', 'Ananya Iyer', 2, '2nd Year', 'uploads/profiles/default.png', 'ananya.iyer@example.com', '9876543204', 'active'],
        [5, 'STU005', 'Rohan Nair', 3, '4th Year', 'uploads/profiles/default.png', 'rohan.nair@example.com', '9876543205', 'active'],
        [6, 'STU006', 'Sneha Reddy', 3, '4th Year', 'uploads/profiles/default.png', 'sneha.reddy@example.com', '9876543206', 'active'],
        [7, 'STU007', 'Vikram Singh', 4, '1st Year', 'uploads/profiles/default.png', 'vikram.singh@example.com', '9876543207', 'active'],
        [8, 'STU008', 'Meera Joshi', 4, '1st Year', 'uploads/profiles/default.png', 'meera.joshi@example.com', '9876543208', 'active'],
        [9, 'STU009', 'Karthik Raman', 5, 'M.Sc 1st Year', 'uploads/profiles/default.png', 'karthik.raman@example.com', '9876543209', 'active'],
        [10, 'STU010', 'Divya Menon', 5, 'M.Sc 2nd Year', 'uploads/profiles/default.png', 'divya.menon@example.com', '9876543210', 'active'],
        [11, 'STU011', 'Arjun Gupta', 1, '1st Year', 'uploads/profiles/default.png', 'arjun.gupta@example.com', '9876543211', 'active'],
        [12, 'STU012', 'Pooja Das', 2, '3rd Year', 'uploads/profiles/default.png', 'pooja.das@example.com', '9876543212', 'active']
    ];

    $stuStmt = $pdo->prepare("
        INSERT INTO students (id, student_id, name, department_id, year, photo, email, phone, status) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?) 
        ON CONFLICT (id) DO UPDATE SET 
            name = EXCLUDED.name, 
            department_id = EXCLUDED.department_id, 
            year = EXCLUDED.year, 
            email = EXCLUDED.email, 
            phone = EXCLUDED.phone, 
            status = EXCLUDED.status
    ");
    foreach ($students as $stu) {
        $stuStmt->execute($stu);
    }
    $pdo->exec("SELECT setval(pg_get_serial_sequence('departments','id'), (SELECT MAX(id) FROM departments))");
    $pdo->exec("SELECT setval(pg_get_serial_sequence('students','id'), (SELECT MAX(id) FROM students))");
    echo "✓ 12 Sample Students inserted/verified.\n";

    // 3. Clear existing attendance records for the last 7 days to avoid duplicates
    $pdo->exec("DELETE FROM attendance WHERE attendance_date >= CURRENT_DATE - INTERVAL '6 days'");

    // 4. Insert Attendance records for the past 6 days + TODAY
    // Day offset 0 = today, 1 = yesterday, ..., 6 = 6 days ago
    $attendanceStmt = $pdo->prepare("
        INSERT INTO attendance (student_id, attendance_date, attendance_time, confidence, status, marked_by, remarks) 
        VALUES (:student_id, :attendance_date, :attendance_time, :confidence, :status, :marked_by, :remarks)
        ON CONFLICT (student_id, attendance_date) DO UPDATE SET 
            attendance_time = EXCLUDED.attendance_time, 
            confidence = EXCLUDED.confidence, 
            status = EXCLUDED.status, 
            marked_by = EXCLUDED.marked_by, 
            remarks = EXCLUDED.remarks
    ");

    $dayPlans = [
        // 6 days ago
        6 => [
            ['student_id' => 1, 'time' => '08:50:12', 'conf' => 97.5, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
            ['student_id' => 2, 'time' => '08:52:45', 'conf' => 96.8, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
            ['student_id' => 3, 'time' => '08:55:30', 'conf' => 98.1, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
            ['student_id' => 4, 'time' => '08:58:20', 'conf' => 95.4, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
            ['student_id' => 5, 'time' => '09:01:10', 'conf' => 97.0, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
            ['student_id' => 6, 'time' => '09:04:05', 'conf' => 96.2, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
            ['student_id' => 7, 'time' => '09:07:44', 'conf' => 98.9, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
            ['student_id' => 9, 'time' => '09:11:15', 'conf' => 94.6, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
            ['student_id' => 10, 'time' => '09:35:10', 'conf' => 92.5, 'status' => 'late', 'by' => 'system', 'rem' => 'Late arrival'],
            ['student_id' => 11, 'time' => '09:14:02', 'conf' => 97.8, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
            ['student_id' => 8, 'time' => '10:00:00', 'conf' => null, 'status' => 'absent', 'by' => 'admin', 'rem' => 'Sick leave'],
        ],
        // 5 days ago
        5 => [
            ['student_id' => 1, 'time' => '08:48:10', 'conf' => 98.2, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
            ['student_id' => 2, 'time' => '08:51:22', 'conf' => 97.4, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
            ['student_id' => 3, 'time' => '08:54:19', 'conf' => 96.5, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
            ['student_id' => 4, 'time' => '08:57:08', 'conf' => 99.0, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
            ['student_id' => 5, 'time' => '09:00:45', 'conf' => 95.8, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
            ['student_id' => 6, 'time' => '09:32:15', 'conf' => 93.1, 'status' => 'late', 'by' => 'system', 'rem' => 'Late arrival'],
            ['student_id' => 7, 'time' => '09:05:30', 'conf' => 97.6, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
            ['student_id' => 9, 'time' => '09:09:55', 'conf' => 95.0, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
            ['student_id' => 10, 'time' => '09:12:40', 'conf' => 96.7, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
            ['student_id' => 11, 'time' => '09:15:00', 'conf' => 98.5, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
            ['student_id' => 12, 'time' => '09:18:25', 'conf' => 94.9, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
        ],
        // 4 days ago
        4 => [
            ['student_id' => 1, 'time' => '08:53:11', 'conf' => 97.0, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
            ['student_id' => 2, 'time' => '08:55:00', 'conf' => 98.0, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
            ['student_id' => 3, 'time' => '08:56:45', 'conf' => 95.9, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
            ['student_id' => 5, 'time' => '09:01:22', 'conf' => 96.4, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
            ['student_id' => 6, 'time' => '09:03:50', 'conf' => 97.2, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
            ['student_id' => 7, 'time' => '09:08:15', 'conf' => 98.1, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
            ['student_id' => 8, 'time' => '09:10:30', 'conf' => 94.5, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
            ['student_id' => 9, 'time' => '09:13:00', 'conf' => 96.0, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
            ['student_id' => 11, 'time' => '09:16:40', 'conf' => 97.7, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
            ['student_id' => 12, 'time' => '09:40:12', 'conf' => 93.0, 'status' => 'late', 'by' => 'system', 'rem' => 'Late arrival'],
        ],
        // 3 days ago
        3 => [
            ['student_id' => 1, 'time' => '08:49:30', 'conf' => 98.5, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
            ['student_id' => 2, 'time' => '08:53:15', 'conf' => 96.9, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
            ['student_id' => 3, 'time' => '08:57:40', 'conf' => 97.3, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
            ['student_id' => 4, 'time' => '09:00:10', 'conf' => 98.8, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
            ['student_id' => 5, 'time' => '09:02:55', 'conf' => 96.1, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
            ['student_id' => 6, 'time' => '09:06:20', 'conf' => 95.7, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
            ['student_id' => 7, 'time' => '09:09:00', 'conf' => 97.9, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
            ['student_id' => 9, 'time' => '09:12:10', 'conf' => 96.3, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
            ['student_id' => 10, 'time' => '09:14:35', 'conf' => 95.5, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
            ['student_id' => 11, 'time' => '09:17:15', 'conf' => 98.0, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
            ['student_id' => 12, 'time' => '09:20:00', 'conf' => 94.2, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
        ],
        // 2 days ago
        2 => [
            ['student_id' => 1, 'time' => '08:51:00', 'conf' => 97.8, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
            ['student_id' => 2, 'time' => '08:54:20', 'conf' => 97.1, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
            ['student_id' => 3, 'time' => '08:56:50', 'conf' => 96.4, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
            ['student_id' => 4, 'time' => '08:59:15', 'conf' => 99.2, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
            ['student_id' => 5, 'time' => '09:36:40', 'conf' => 92.8, 'status' => 'late', 'by' => 'system', 'rem' => 'Late arrival'],
            ['student_id' => 7, 'time' => '09:07:30', 'conf' => 98.3, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
            ['student_id' => 9, 'time' => '09:11:00', 'conf' => 95.1, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
            ['student_id' => 10, 'time' => '09:13:45', 'conf' => 96.0, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
            ['student_id' => 11, 'time' => '09:16:10', 'conf' => 97.9, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
        ],
        // 1 day ago (Yesterday)
        1 => [
            ['student_id' => 1, 'time' => '08:50:40', 'conf' => 98.1, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
            ['student_id' => 2, 'time' => '08:53:10', 'conf' => 97.6, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
            ['student_id' => 3, 'time' => '08:55:55', 'conf' => 96.7, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
            ['student_id' => 4, 'time' => '08:58:30', 'conf' => 98.9, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
            ['student_id' => 5, 'time' => '09:01:45', 'conf' => 96.5, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
            ['student_id' => 6, 'time' => '09:05:00', 'conf' => 97.0, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
            ['student_id' => 7, 'time' => '09:08:20', 'conf' => 98.4, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
            ['student_id' => 9, 'time' => '09:12:00', 'conf' => 95.8, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
            ['student_id' => 10, 'time' => '09:38:15', 'conf' => 93.4, 'status' => 'late', 'by' => 'system', 'rem' => 'Late arrival'],
            ['student_id' => 11, 'time' => '09:15:30', 'conf' => 98.2, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
            ['student_id' => 12, 'time' => '09:19:10', 'conf' => 95.3, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
        ],
        // TODAY (Day offset 0)
        // 10 Present/Late, 2 Absent -> Attendance Rate: 83.3%
        0 => [
            ['student_id' => 1, 'time' => '08:52:14', 'conf' => 98.4, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
            ['student_id' => 2, 'time' => '08:55:30', 'conf' => 97.2, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
            ['student_id' => 3, 'time' => '08:58:05', 'conf' => 96.8, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
            ['student_id' => 4, 'time' => '09:02:18', 'conf' => 99.1, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
            ['student_id' => 5, 'time' => '09:05:42', 'conf' => 95.5, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
            ['student_id' => 6, 'time' => '09:35:10', 'conf' => 93.5, 'status' => 'late', 'by' => 'system', 'rem' => 'Late arrival'],
            ['student_id' => 7, 'time' => '09:10:12', 'conf' => 96.0, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
            ['student_id' => 8, 'time' => '10:00:00', 'conf' => null, 'status' => 'absent', 'by' => 'admin', 'rem' => 'Unexcused absence'],
            ['student_id' => 9, 'time' => '09:12:45', 'conf' => 94.7, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
            ['student_id' => 10, 'time' => '09:42:55', 'conf' => 95.2, 'status' => 'late', 'by' => 'system', 'rem' => 'Late arrival'],
            ['student_id' => 11, 'time' => '09:14:20', 'conf' => 98.0, 'status' => 'present', 'by' => 'system', 'rem' => 'Face verified'],
            // student_id 12 is unmarked (automatically absent)
        ]
    ];

    $totalInserted = 0;
    foreach ($dayPlans as $offset => $entries) {
        $targetDate = date('Y-m-d', strtotime("-$offset days"));
        foreach ($entries as $e) {
            $attendanceStmt->execute([
                ':student_id' => $e['student_id'],
                ':attendance_date' => $targetDate,
                ':attendance_time' => $e['time'],
                ':confidence' => $e['conf'],
                ':status' => $e['status'],
                ':marked_by' => $e['by'],
                ':remarks' => $e['rem']
            ]);
            $totalInserted++;
        }
    }
    echo "✓ {$totalInserted} Attendance records inserted across the past 7 days.\n";

    // 5. Verification - Fetch Analytics Summary directly
    require_once __DIR__ . '/models/Attendance.php';
    $attendanceModel = new Attendance($pdo);
    $summary = $attendanceModel->getAnalyticsSummary();

    echo "\n============================================\n";
    echo "       DASHBOARD SUMMARY VALUES VERIFICATION\n";
    echo "============================================\n";
    echo "  Total Students  : " . $summary['total_students'] . "\n";
    echo "  Present Today   : " . $summary['present_today'] . " (" . $summary['late_today'] . " late)\n";
    echo "  Absent Today    : " . $summary['absent_today'] . "\n";
    echo "  Attendance Rate : " . $summary['attendance_percentage'] . "%\n";
    echo "============================================\n";
    echo "Seeding completed successfully!\n";

} catch (Exception $e) {
    echo "Error during seeding: " . $e->getMessage() . "\n";
    exit(1);
}
