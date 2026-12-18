<?php
/**
 * FaceData Model
 * Handles database representation of face-api.js descriptors
 */

class FaceData {
    private $db;

    public function __construct($pdo) {
        $this->db = $pdo;
    }

    /**
     * Save face descriptor
     * @param int $studentId - Database primary key of student
     * @param string $descriptor - JSON string representing the Float32Array
     * @param string $imagePath - Path to the training image captured
     * @return bool
     */
    public function saveDescriptor($studentId, $descriptor, $imagePath) {
        $stmt = $this->db->prepare("
            INSERT INTO face_data (student_id, descriptor, image_path) 
            VALUES (:student_id, :descriptor, :image_path)
        ");
        return $stmt->execute([
            'student_id' => $studentId,
            'descriptor' => $descriptor,
            'image_path' => $imagePath
        ]);
    }

    /**
     * Get descriptors for a specific student
     * @param int $studentId
     * @return array
     */
    public function getDescriptorsByStudentId($studentId) {
        $stmt = $this->db->prepare("SELECT * FROM face_data WHERE student_id = :student_id");
        $stmt->execute(['student_id' => $studentId]);
        return $stmt->fetchAll();
    }

    /**
     * Get count of face training sets for a student
     * @param int $studentId
     * @return int
     */
    public function getDescriptorCount($studentId) {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM face_data WHERE student_id = :student_id");
        $stmt->execute(['student_id' => $studentId]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Get all face descriptors with student name and roll number (student_id)
     * Loaded on the Attendance Scan page to initialize the FaceMatcher in face-api.js
     * @return array
     */
    public function getAllDescriptorsWithStudentInfo() {
        $sql = "SELECT fd.id, fd.student_id as student_db_id, fd.descriptor, s.student_id as roll_number, s.name as student_name, s.photo 
                FROM face_data fd 
                INNER JOIN students s ON fd.student_id = s.id 
                WHERE s.status = 'active'";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    /**
     * Get all active students along with whether they already have a descriptor cached
     * @return array
     */
    public function getActiveStudentsForRecognition() {
        $sql = "SELECT s.id as student_db_id, s.student_id as roll_number, s.name as student_name, s.photo,
                       (SELECT COUNT(*) FROM face_data fd WHERE fd.student_id = s.id) as descriptor_count
                FROM students s
                WHERE s.status = 'active'
                ORDER BY s.id ASC";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    /**
     * Clear all face training data for a student
     * @param int $studentId
     * @return bool
     */
    public function clearDescriptors($studentId) {
        // Fetch descriptors first to delete only legacy face crop files
        $descriptors = $this->getDescriptorsByStudentId($studentId);
        foreach ($descriptors as $desc) {
            if (!empty($desc['image_path']) && strpos($desc['image_path'], 'uploads/faces/') === 0) {
                $cropPath = __DIR__ . '/../public/' . $desc['image_path'];
                if (file_exists($cropPath) && is_file($cropPath)) {
                    @unlink($cropPath);
                }
            }
        }
        
        $stmt = $this->db->prepare("DELETE FROM face_data WHERE student_id = :student_id");
        return $stmt->execute(['student_id' => $studentId]);
    }

    /**
     * Delete individual face scan by ID
     * @param int $faceId
     * @return bool
     */
    public function deleteFaceScan($faceId) {
        $stmt = $this->db->prepare("SELECT image_path FROM face_data WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $faceId]);
        $imagePath = $stmt->fetchColumn();

        if ($imagePath && strpos($imagePath, 'uploads/faces/') === 0) {
            $filePath = __DIR__ . '/../public/' . $imagePath;
            if (file_exists($filePath) && is_file($filePath)) {
                @unlink($filePath);
            }
        }

        $stmt = $this->db->prepare("DELETE FROM face_data WHERE id = :id");
        return $stmt->execute(['id' => $faceId]);
    }
}
