<?php
/**
 * Departments List API Endpoint
 */

header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Department.php';

// Authenticate session
if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit();
}

$deptModel = new Department($pdo);

try {
    $departments = $deptModel->getAll();
    echo json_encode(['success' => true, 'data' => $departments]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
exit();
