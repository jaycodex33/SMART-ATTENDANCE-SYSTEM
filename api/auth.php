<?php
/**
 * Auth API Endpoint
 */

header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Admin.php';

$adminModel = new Admin($pdo);
$action = $_GET['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    if (!$data) {
        $data = $_POST;
    }

    if ($action === 'login') {
        // Validate CSRF
        $csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($data['csrf_token'] ?? '');
        if (!verify_csrf_token($csrfToken)) {
            echo json_encode(['success' => false, 'message' => 'CSRF verification failed.']);
            exit();
        }

        $username = sanitize_input($data['username'] ?? '');
        $password = $data['password'] ?? '';

        if (empty($username) || empty($password)) {
            echo json_encode(['success' => false, 'message' => 'Username and password are required.']);
            exit();
        }

        $admin = $adminModel->verifyLogin($username, $password);

        if ($admin) {
            secure_session_start();
            session_regenerate_id(true);

            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_username'] = $admin['username'];
            $_SESSION['admin_name'] = $admin['full_name'];
            $_SESSION['last_activity'] = time();

            // Update last login
            $adminModel->updateLastLogin($admin['id']);
            
            // Log activity
            $adminModel->logActivity($admin['id'], 'Login', 'Admin logged in successfully');

            echo json_encode(['success' => true, 'redirect' => 'index.php?view=dashboard']);
        } else {
            // Log failed attempt
            $adminModel->logActivity(null, 'Failed Login Attempt', "Username: $username");
            echo json_encode(['success' => false, 'message' => 'Invalid username or password.']);
        }
        exit();
    }
}

if ($action === 'logout') {
    secure_session_start();
    $adminId = $_SESSION['admin_id'] ?? null;
    if ($adminId) {
        $adminModel->logActivity($adminId, 'Logout', 'Admin logged out');
    }
    
    session_unset();
    session_destroy();
    
    // Redirect or respond
    if (isset($_GET['ajax'])) {
        echo json_encode(['success' => true]);
    } else {
        header('Location: ../index.php?view=login');
        exit();
    }
    exit();
}

// Invalid request
http_response_code(400);
echo json_encode(['success' => false, 'message' => 'Invalid Request']);
