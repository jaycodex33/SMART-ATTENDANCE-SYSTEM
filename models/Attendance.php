<?php
/**
 * Attendance Model
 * Handles database logging and reporting of attendance records
 */

class Attendance {
    private $db;

    public function __construct($pdo) {
        $this->db = $pdo;
    }

    /**
     * Mark a student as present/late/absent for a date
     */
    public function markAttendance($studentId, $date, $time, $confidence = null, $status = 'present', $markedBy = 'system', $remarks = null) {
        $stmt = $this->db->prepare("
            INSERT INTO attendance (student_id, attendance_date, attendance_time, confidence, status, marked_by, remarks) 
            VALUES (:student_id, :attendance_date, :attendance_time, :confidence, :status, :marked_by, :remarks)
        ");
        return $stmt->execute([
            'student_id' => $studentId,
            'attendance_date' => $date,
            'attendance_time' => $time,
            'confidence' => $confidence,
            'status' => $status,
            'marked_by' => $markedBy,
            'remarks' => $remarks
        ]);
    }

    /**
     * Check if student has attendance registered for a specific date
     */
    public function checkDuplicate($studentId, $date) {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) FROM attendance 
            WHERE student_id = :student_id AND attendance_date = :date
        ");
        $stmt->execute(['student_id' => $studentId, 'date' => $date]);
        return ((int) $stmt->fetchColumn()) > 0;
    }

    /**
     * Delete an attendance record
     */
    public function deleteAttendance($studentId, $date) {
        $stmt = $this->db->prepare("
            DELETE FROM attendance 
            WHERE student_id = :student_id AND attendance_date = :date
        ");
        return $stmt->execute(['student_id' => $studentId, 'date' => $date]);
    }

    /**
     * Manual correction by admin
     */
    public function manualCorrection($studentId, $date, $status, $remarks = null) {
        // Check if a record exists
        if ($this->checkDuplicate($studentId, $date)) {
            // Update
            $stmt = $this->db->prepare("
                UPDATE attendance 
                SET status = :status, marked_by = 'admin', remarks = :remarks, attendance_time = CURRENT_TIME
                WHERE student_id = :student_id AND attendance_date = :date
            ");
            return $stmt->execute([
                'status' => $status,
                'remarks' => $remarks,
                'student_id' => $studentId,
                'date' => $date
            ]);
        } else {
            // Insert
            return $this->markAttendance($studentId, $date, date('H:i:s'), null, $status, 'admin', $remarks);
        }
    }

    /**
     * Get Daily Attendance Roster
     * Lists ALL active students and shows their attendance status (if marked) for a specific date
     */
    public function getDailyAttendance($date, $filters = []) {
        $sql = "SELECT s.id as student_db_id, s.student_id as roll_number, s.name as student_name, 
                       s.year, d.name as department_name, 
                       a.attendance_time, a.confidence, a.status, a.marked_by, a.remarks
                FROM students s
                INNER JOIN departments d ON s.department_id = d.id
                LEFT JOIN attendance a ON s.id = a.student_id AND a.attendance_date = :date
                WHERE s.status = 'active'";
        
        $params = ['date' => $date];

        if (!empty($filters['search'])) {
            $sql .= " AND (s.name ILIKE :search OR s.student_id ILIKE :search)";
            $params['search'] = '%' . $filters['search'] . '%';
        }

        if (!empty($filters['department_id'])) {
            $sql .= " AND s.department_id = :department_id";
            $params['department_id'] = $filters['department_id'];
        }

        if (!empty($filters['year'])) {
            $sql .= " AND s.year = :year";
            $params['year'] = $filters['year'];
        }

        $sql .= " ORDER BY s.student_id ASC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Get Monthly Summary report for all students
     */
    public function getMonthlyAttendanceSummary($year, $month, $filters = []) {
        $daysInMonth = cal_days_in_month(CAL_GREGORIAN, $month, $year);
        $startDate = sprintf('%04d-%02d-01', $year, $month);
        $endDate = sprintf('%04d-%02d-%02d', $year, $month, $daysInMonth);

        $sql = "SELECT s.id as student_db_id, s.student_id as roll_number, s.name as student_name, 
                       d.name as department_name, s.year,
                       SUM(CASE WHEN a.status IN ('present', 'manual') THEN 1 ELSE 0 END) as present_days,
                       SUM(CASE WHEN a.status = 'late' THEN 1 ELSE 0 END) as late_days,
                       SUM(CASE WHEN a.status = 'absent' THEN 1 ELSE 0 END) as absent_days
                FROM students s
                INNER JOIN departments d ON s.department_id = d.id
                LEFT JOIN attendance a ON s.id = a.student_id AND a.attendance_date BETWEEN :start_date AND :end_date
                WHERE s.status = 'active'";
        
        $params = [
            'start_date' => $startDate,
            'end_date' => $endDate
        ];

        if (!empty($filters['search'])) {
            $sql .= " AND (s.name ILIKE :search OR s.student_id ILIKE :search)";
            $params['search'] = '%' . $filters['search'] . '%';
        }

        if (!empty($filters['department_id'])) {
            $sql .= " AND s.department_id = :department_id";
            $params['department_id'] = $filters['department_id'];
        }

        if (!empty($filters['year'])) {
            $sql .= " AND s.year = :year";
            $params['year'] = $filters['year'];
        }

        $sql .= " GROUP BY s.id, d.name ORDER BY s.student_id ASC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Get specific student's attendance log (for profile calendar)
     */
    public function getStudentAttendanceLogs($studentDbId) {
        $stmt = $this->db->prepare("
            SELECT * FROM attendance 
            WHERE student_id = :student_id 
            ORDER BY attendance_date DESC
        ");
        $stmt->execute(['student_id' => $studentDbId]);
        return $stmt->fetchAll();
    }

    /**
     * Get Analytics Summary (for Dashboard Cards)
     */
    public function getAnalyticsSummary() {
        $today = date('Y-m-d');
        
        // Total active students
        $stmt = $this->db->query("SELECT COUNT(*) FROM students WHERE status = 'active'");
        $totalStudents = (int) $stmt->fetchColumn();

        // Present today (present + late + manual status)
        $stmt = $this->db->prepare("
            SELECT COUNT(*) FROM attendance 
            WHERE attendance_date = :today AND status IN ('present', 'late', 'manual')
        ");
        $stmt->execute(['today' => $today]);
        $presentToday = (int) $stmt->fetchColumn();

        // Late today
        $stmt = $this->db->prepare("
            SELECT COUNT(*) FROM attendance 
            WHERE attendance_date = :today AND status = 'late'
        ");
        $stmt->execute(['today' => $today]);
        $lateToday = (int) $stmt->fetchColumn();

        // Total absent (Total active students - Present today)
        // Note: Students who are explicitly marked 'absent' OR don't have a record at all
        $absentToday = max(0, $totalStudents - $presentToday);

        // Attendance Percentage
        $attendancePercent = $totalStudents > 0 ? round(($presentToday / $totalStudents) * 100, 1) : 0;

        return [
            'total_students' => $totalStudents,
            'present_today' => $presentToday,
            'late_today' => $lateToday,
            'absent_today' => $absentToday,
            'attendance_percentage' => $attendancePercent
        ];
    }

    /**
     * Get recent activities log (both face recognition scans and manual marking)
     */
    public function getRecentActivities($limit = 5) {
        $sql = "SELECT a.*, s.name as student_name, s.student_id as roll_number, d.name as department_name, s.photo
                FROM attendance a
                INNER JOIN students s ON a.student_id = s.id
                INNER JOIN departments d ON s.department_id = d.id
                ORDER BY a.attendance_date DESC, a.attendance_time DESC
                LIMIT :limit";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Get low attendance list (For Dashboard warning and emails)
     */
    public function getLowAttendanceStudents($thresholdPercent = 75) {
        // Calculate the attendance rate for each active student
        // Count total school days active (days where at least 1 student was marked)
        $stmt = $this->db->query("SELECT COUNT(DISTINCT attendance_date) FROM attendance");
        $totalDays = (int) $stmt->fetchColumn();

        if ($totalDays === 0) return [];

        $sql = "SELECT * FROM (
                    SELECT s.id as student_db_id, s.student_id as roll_number, s.name as student_name, 
                           s.email, d.name as department_name,
                           COUNT(a.id) as attended_days,
                           ROUND((COUNT(a.id) * 100.0 / :total_days), 1) as attendance_rate
                    FROM students s
                    INNER JOIN departments d ON s.department_id = d.id
                    LEFT JOIN attendance a ON s.id = a.student_id AND a.status IN ('present', 'late', 'manual')
                    WHERE s.status = 'active'
                    GROUP BY s.id, d.name
                ) sub
                WHERE attendance_rate < :threshold
                ORDER BY attendance_rate ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':total_days', $totalDays, PDO::PARAM_INT);
        $stmt->bindValue(':threshold', $thresholdPercent, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Get 7-Day Attendance trend (Chart.js Line)
     */
    public function getWeeklyTrend() {
        $trend = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-$i days"));
            $dayName = date('D', strtotime($date));

            // Count present
            $stmt = $this->db->prepare("
                SELECT COUNT(*) FROM attendance 
                WHERE attendance_date = :date AND status IN ('present', 'late', 'manual')
            ");
            $stmt->execute(['date' => $date]);
            $count = (int) $stmt->fetchColumn();

            $trend[] = [
                'date' => $date,
                'day' => $dayName,
                'count' => $count
            ];
        }
        return $trend;
    }

    /**
     * Get Attendance distribution by Department (Chart.js Doughnut)
     */
    public function getDepartmentAttendance() {
        $today = date('Y-m-d');
        $sql = "SELECT d.name as department_name, 
                       SUM(CASE WHEN a.status IN ('present', 'late', 'manual') THEN 1 ELSE 0 END) as present_count
                FROM departments d
                LEFT JOIN students s ON d.id = s.department_id AND s.status = 'active'
                LEFT JOIN attendance a ON s.id = a.student_id AND a.attendance_date = :today
                GROUP BY d.id
                ORDER BY d.name ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['today' => $today]);
        return $stmt->fetchAll();
    }
}
