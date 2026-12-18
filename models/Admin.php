<?php
/**
 * Admin Model
 * Handles Administrator operations
 */

class Admin {
    private $db;

    public function __construct($pdo) {
        $this->db = $pdo;
    }

    /**
     * Verify Admin Credentials
     * @param string $username
     * @param string $password
     * @return array|false Admin record if valid, false otherwise
     */
    public function verifyLogin($username, $password) {
        $stmt = $this->db->prepare("SELECT * FROM admins WHERE username = :username LIMIT 1");
        $stmt->execute(['username' => $username]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password'])) {
            return $admin;
        }
        return false;
    }

    /**
     * Update last login timestamp
     * @param int $id
     * @return bool
     */
    public function updateLastLogin($id) {
        $stmt = $this->db->prepare("UPDATE admins SET last_login = CURRENT_TIMESTAMP WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }

    /**
     * Get Admin Details by ID
     * @param int $id
     * @return array|false
     */
    public function getById($id) {
        $stmt = $this->db->prepare("SELECT id, username, email, full_name, last_login, created_at FROM admins WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    /**
     * Log Admin Activity
     * @param int|null $adminId
     * @param string $action
     * @param string $description
     * @return bool
     */
    public function logActivity($adminId, $action, $description) {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
        $stmt = $this->db->prepare("INSERT INTO activity_log (admin_id, action, description, ip_address) VALUES (:admin_id, :action, :description, :ip_address)");
        return $stmt->execute([
            'admin_id' => $adminId,
            'action' => $action,
            'description' => $description,
            'ip_address' => $ip
        ]);
    }

    /**
     * Get Recent Activities
     * @param int $limit
     * @return array
     */
    public function getActivities($limit = 10) {
        $sql = "SELECT al.*, a.full_name as admin_name 
                FROM activity_log al 
                LEFT JOIN admins a ON al.admin_id = a.id 
                ORDER BY al.created_at DESC 
                LIMIT :limit";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
