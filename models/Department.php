<?php
/**
 * Department Model
 * Handles Department database interactions
 */

class Department {
    private $db;

    public function __construct($pdo) {
        $this->db = $pdo;
    }

    /**
     * Get all departments (seeds defaults if table is empty)
     * @return array
     */
    public function getAll() {
        $stmt = $this->db->query("SELECT * FROM departments ORDER BY name ASC");
        $departments = $stmt->fetchAll();

        if (empty($departments)) {
            $this->seedDefaults();
            $stmt = $this->db->query("SELECT * FROM departments ORDER BY name ASC");
            $departments = $stmt->fetchAll();
        }

        return $departments;
    }

    /**
     * Seed default departments when table is empty
     */
    public function seedDefaults() {
        $defaults = [
            ['Computer Science (CSE)', 'Department of Computer Science and Engineering'],
            ['Information Technology (IT)', 'Department of Information Technology'],
            ['Electronics & Communication (ECE)', 'Department of Electronics and Communication'],
            ['Electrical & Electronics (EEE)', 'Department of Electrical and Electronics'],
            ['Mechanical (MECH)', 'Department of Mechanical Engineering'],
            ['Civil', 'Department of Civil Engineering'],
            ['AI & Data Science', 'Department of Artificial Intelligence and Data Science']
        ];

        $stmt = $this->db->prepare("INSERT INTO departments (name, description) VALUES (:name, :description) ON CONFLICT (name) DO NOTHING");
        foreach ($defaults as $dept) {
            $stmt->execute(['name' => $dept[0], 'description' => $dept[1]]);
        }
    }

    /**
     * Find or create a department by name
     * @param string $name
     * @return int|false
     */
    public function findOrCreateByName($name) {
        $stmt = $this->db->prepare("SELECT id FROM departments WHERE name = :name LIMIT 1");
        $stmt->execute(['name' => $name]);
        $row = $stmt->fetch();
        if ($row) {
            return (int)$row['id'];
        }

        $insert = $this->db->prepare("INSERT INTO departments (name) VALUES (:name)");
        if ($insert->execute(['name' => $name])) {
            return (int)$this->db->lastInsertId();
        }
        return false;
    }

    /**
     * Get department details by ID
     * @param int $id
     * @return array|false
     */
    public function getById($id) {
        $stmt = $this->db->prepare("SELECT * FROM departments WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }
}
