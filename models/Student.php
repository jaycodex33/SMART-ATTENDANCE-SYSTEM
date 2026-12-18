<?php
/**
 * Student Model
 * Handles Student database operations
 */

class Student {
    private $db;

    public function __construct($pdo) {
        $this->db = $pdo;
    }

    /**
     * Get all students with optional filtering and search
     * @param array $filters [search, department_id, year, status]
     * @return array
     */
    public function getAll($filters = []) {
        $sql = "SELECT s.*, d.name as department_name 
                FROM students s 
                LEFT JOIN departments d ON s.department_id = d.id 
                WHERE 1=1";
        
        $params = [];

        if (!empty($filters['search'])) {
            $sql .= " AND (s.name ILIKE :search OR s.student_id ILIKE :search OR s.email ILIKE :search)";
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

        if (!empty($filters['status'])) {
            $sql .= " AND s.status = :status";
            $params['status'] = $filters['status'];
        }

        $sql .= " ORDER BY s.student_id ASC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Get student details by primary key ID (int)
     * @param int $id
     * @return array|false
     */
    public function getById($id) {
        $stmt = $this->db->prepare("
            SELECT s.*, d.name as department_name 
            FROM students s 
            LEFT JOIN departments d ON s.department_id = d.id 
            WHERE s.id = :id LIMIT 1
        ");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    /**
     * Get student details by Roll Number / Student ID (string)
     * @param string $studentId
     * @return array|false
     */
    public function getByStudentId($studentId) {
        $stmt = $this->db->prepare("
            SELECT s.*, d.name as department_name 
            FROM students s 
            LEFT JOIN departments d ON s.department_id = d.id 
            WHERE s.student_id = :student_id LIMIT 1
        ");
        $stmt->execute(['student_id' => $studentId]);
        return $stmt->fetch();
    }

    /**
     * Create new Student
     */
    public function create($studentId, $name, $departmentId, $year, $email, $phone, $photo) {
        $stmt = $this->db->prepare("
            INSERT INTO students (student_id, name, department_id, year, email, phone, photo, status) 
            VALUES (:student_id, :name, :department_id, :year, :email, :phone, :photo, 'active')
        ");
        $success = $stmt->execute([
            'student_id' => $studentId,
            'name' => $name,
            'department_id' => $departmentId,
            'year' => $year,
            'email' => $email,
            'phone' => $phone,
            'photo' => $photo
        ]);
        
        if ($success) {
            return $this->db->lastInsertId();
        }
        return false;
    }

    /**
     * Update Student Details
     */
    public function update($id, $studentId, $name, $departmentId, $year, $email, $phone, $photo = null) {
        if ($photo) {
            $stmt = $this->db->prepare("
                UPDATE students 
                SET student_id = :student_id, name = :name, department_id = :department_id, 
                    year = :year, email = :email, phone = :phone, photo = :photo
                WHERE id = :id
            ");
            return $stmt->execute([
                'id' => $id,
                'student_id' => $studentId,
                'name' => $name,
                'department_id' => $departmentId,
                'year' => $year,
                'email' => $email,
                'phone' => $phone,
                'photo' => $photo
            ]);
        } else {
            $stmt = $this->db->prepare("
                UPDATE students 
                SET student_id = :student_id, name = :name, department_id = :department_id, 
                    year = :year, email = :email, phone = :phone
                WHERE id = :id
            ");
            return $stmt->execute([
                'id' => $id,
                'student_id' => $studentId,
                'name' => $name,
                'department_id' => $departmentId,
                'year' => $year,
                'email' => $email,
                'phone' => $phone
            ]);
        }
    }

    /**
     * Delete Student
     * @param int $id
     * @return bool
     */
    public function delete($id) {
        // Fetch student first to delete profile photo if exists
        $student = $this->getById($id);
        if ($student) {
            $photoPath = __DIR__ . '/../public/' . $student['photo'];
            if (!empty($student['photo']) && file_exists($photoPath) && is_file($photoPath)) {
                @unlink($photoPath);
            }
        }
        
        $stmt = $this->db->prepare("DELETE FROM students WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }
}
