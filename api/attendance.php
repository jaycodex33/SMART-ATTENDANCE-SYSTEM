<?php
/**
 * Attendance API Endpoint
 */

header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Attendance.php';
require_once __DIR__ . '/../models/Student.php';
require_once __DIR__ . '/../models/Admin.php';

// Authenticate session
if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit();
}

$attendanceModel = new Attendance($pdo);
$studentModel = new Student($pdo);
$adminModel = new Admin($pdo);
$adminId = $_SESSION['admin_id'];

$action = $_GET['action'] ?? '';

// 1. MARK ATTENDANCE VIA FACE RECOGNITION (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'mark') {
    $data = json_decode(file_get_contents('php://input'), true);
    if (!$data) $data = $_POST;

    $studentDbId = (int)($data['student_id'] ?? 0);
    $confidence = isset($data['confidence']) ? (float)$data['confidence'] : null;

    if ($studentDbId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid student ID.']);
        exit();
    }

    $student = $studentModel->getById($studentDbId);
    if (!$student) {
        echo json_encode(['success' => false, 'message' => 'Student not found.']);
        exit();
    }

    $today = date('Y-m-d');
    $currentTime = date('H:i:s');

    $status = 'present';
    $lateTime = '09:30:00';
    if ($currentTime > $lateTime) {
        $status = 'late';
    }

    // Already marked today? (UNIQUE(student_id, attendance_date) would throw otherwise)
    if ($attendanceModel->checkDuplicate($studentDbId, $today)) {
        echo json_encode([
            'success' => false,
            'duplicate' => true,
            'message' => $student['name'] . ' is already marked for today.'
        ]);
        exit();
    }

    // Mark attendance
    $success = $attendanceModel->markAttendance(
        $studentDbId, 
        $today, 
        $currentTime, 
        $confidence, 
        $status, 
        'system',
        'Marked via Face Recognition'
    );

    if ($success) {
        // Return response with student data for frontend confirmation display
        echo json_encode([
            'success' => true,
            'message' => 'Attendance marked successfully!',
            'student_name' => $student['name'],
            'roll_number' => $student['student_id'],
            'department' => $student['department_name'],
            'photo' => $student['photo'],
            'time' => date('h:i A', strtotime($currentTime)),
            'status' => ucfirst($status)
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to log attendance in database.']);
    }
    exit();
}

// 2. MANUAL CORRECTION (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'manual') {
    // CSRF Check for web page forms
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        echo json_encode(['success' => false, 'message' => 'CSRF verification failed.']);
        exit();
    }

    $studentDbId = (int)($_POST['student_id'] ?? 0);
    $date = sanitize_input($_POST['attendance_date'] ?? '');
    $status = sanitize_input($_POST['status'] ?? '');
    $remarks = sanitize_input($_POST['remarks'] ?? '');

    if ($studentDbId <= 0 || empty($date) || empty($status)) {
        echo json_encode(['success' => false, 'message' => 'Required manual parameters are missing.']);
        exit();
    }

    $student = $studentModel->getById($studentDbId);
    if (!$student) {
        echo json_encode(['success' => false, 'message' => 'Student not found.']);
        exit();
    }

    // Ensure date is valid format
    if (!strtotime($date)) {
        echo json_encode(['success' => false, 'message' => 'Invalid date format.']);
        exit();
    }

    // Verify status type
    $allowedStatus = ['present', 'absent', 'late', 'manual'];
    if (!in_array($status, $allowedStatus)) {
        echo json_encode(['success' => false, 'message' => 'Invalid status selection.']);
        exit();
    }

    if ($status === 'absent') {
        // Deleting attendance is equivalent to absent, or logging explicitly as absent.
        // Our schema has 'absent' status in the enum, so we can save it.
        $success = $attendanceModel->manualCorrection($studentDbId, $date, 'absent', $remarks);
    } else {
        $success = $attendanceModel->manualCorrection($studentDbId, $date, $status, $remarks);
    }

    if ($success) {
        $adminModel->logActivity($adminId, 'Manual Attendance Edit', "Modified attendance for {$student['name']} ({$student['student_id']}) on $date to: " . ucfirst($status));
        echo json_encode([
            'success' => true,
            'message' => 'Attendance adjusted successfully!',
            'redirect' => 'index.php?view=attendance&date=' . $date
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to adjust attendance in database.']);
    }
    exit();
}

// Action not matched
http_response_code(400);
echo json_encode(['success' => false, 'message' => 'Invalid request action.']);
