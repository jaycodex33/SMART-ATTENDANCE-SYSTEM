<?php
/**
 * Student CRUD API Endpoint
 */

header('Content-Type: application/json');
ini_set('display_errors', '0');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Student.php';
require_once __DIR__ . '/../models/Admin.php';
require_once __DIR__ . '/../models/Department.php';
require_once __DIR__ . '/../models/FaceData.php';

// Authenticate session
if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit();
}

$studentModel = new Student($pdo);
$adminModel = new Admin($pdo);
$deptModel = new Department($pdo);
$faceDataModel = new FaceData($pdo);
$adminId = $_SESSION['admin_id'];

$action = $_GET['action'] ?? '';

// 1. ADD / CREATE STUDENT
if ($action === 'create' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF verification
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        echo json_encode(['success' => false, 'message' => 'CSRF verification failed.']);
        exit();
    }

    $studentId = sanitize_input($_POST['student_id'] ?? '');
    $name = sanitize_input($_POST['name'] ?? '');
    $rawDepartment = trim($_POST['department_id'] ?? '');
    $departmentId = ctype_digit($rawDepartment) ? (int)$rawDepartment : 0;
    if ($departmentId <= 0 && $rawDepartment !== '') {
        $fallbackDepartments = [
            'cse' => 'Computer Science (CSE)',
            'it' => 'Information Technology (IT)',
            'ece' => 'Electronics & Communication (ECE)',
            'eee' => 'Electrical & Electronics (EEE)',
            'mech' => 'Mechanical (MECH)',
            'civil' => 'Civil',
            'ai_ds' => 'AI & Data Science',
        ];
        if (isset($fallbackDepartments[$rawDepartment])) {
            $resolvedId = $deptModel->findOrCreateByName($fallbackDepartments[$rawDepartment]);
            if ($resolvedId) {
                $departmentId = $resolvedId;
            }
        }
    }
    $year = sanitize_input($_POST['year'] ?? '');
    $email = sanitize_input($_POST['email'] ?? '');
    $phone = sanitize_input($_POST['phone'] ?? '');

    // Validate fields
    if (empty($studentId) || empty($name) || empty($departmentId) || empty($year)) {
        echo json_encode(['success' => false, 'message' => 'Required fields are missing.']);
        exit();
    }

    try {
        if (!$deptModel->getById($departmentId)) {
            echo json_encode(['success' => false, 'message' => 'Selected department does not exist.']);
            exit();
        }

        // Check if Roll number exists
        if ($studentModel->getByStudentId($studentId)) {
            echo json_encode(['success' => false, 'message' => 'Student ID / Roll Number already exists.']);
            exit();
        }

        // Handle profile photo upload or webcam capture
        $photoRelativePath = 'uploads/profiles/default.png'; // default fallback
        $photoCaptured = $_POST['photo_captured'] ?? '';

        if (!empty($photoCaptured)) {
            if (preg_match('/^data:image\/(\w+);base64,/', $photoCaptured, $type)) {
                $base64Image = substr($photoCaptured, strpos($photoCaptured, ',') + 1);
                $type = strtolower($type[1]); // png, jpg, jpeg
                
                if (!in_array($type, ['png', 'jpg', 'jpeg'])) {
                    throw new Exception('Invalid image type in base64 data.');
                }
                
                $base64Image = base64_decode($base64Image);
                if ($base64Image === false) {
                    throw new Exception('Base64 decode failed.');
                }

                $uploadFileDir = __DIR__ . '/../public/uploads/profiles/';
                if (!is_dir($uploadFileDir)) {
                    mkdir($uploadFileDir, 0777, true);
                }
                $newFileName = $studentId . '_' . time() . '.' . $type;
                $dest_path = $uploadFileDir . $newFileName;

                if (file_put_contents($dest_path, $base64Image)) {
                    $photoRelativePath = 'uploads/profiles/' . $newFileName;
                } else {
                    throw new Exception('Failed to save captured photo.');
                }
            } else {
                throw new Exception('Invalid base64 image data URI format.');
            }
        } else if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            $fileTmpPath = $_FILES['photo']['tmp_name'];
            $fileName = $_FILES['photo']['name'];
            $fileSize = $_FILES['photo']['size'];
            $fileNameCmps = explode(".", $fileName);
            $fileExtension = strtolower(end($fileNameCmps));

            $allowedExtensions = ['jpg', 'jpeg', 'png'];
            if (in_array($fileExtension, $allowedExtensions)) {
                // Check size (max 5MB)
                if ($fileSize < 5 * 1024 * 1024) {
                    $uploadFileDir = __DIR__ . '/../public/uploads/profiles/';
                    if (!is_dir($uploadFileDir)) {
                        mkdir($uploadFileDir, 0777, true);
                    }
                    $newFileName = $studentId . '_' . time() . '.' . $fileExtension;
                    $dest_path = $uploadFileDir . $newFileName;

                    if (move_uploaded_file($fileTmpPath, $dest_path)) {
                        $photoRelativePath = 'uploads/profiles/' . $newFileName;
                    } else {
                        echo json_encode(['success' => false, 'message' => 'There was some error moving the file to upload directory.']);
                        exit();
                    }
                } else {
                    echo json_encode(['success' => false, 'message' => 'Upload failed. Image size must be less than 5MB.']);
                    exit();
                }
            } else {
                echo json_encode(['success' => false, 'message' => 'Upload failed. Allowed image types: JPG, JPEG, PNG.']);
                exit();
            }
        }

        $dbId = $studentModel->create($studentId, $name, $departmentId, $year, $email, $phone, $photoRelativePath);

        if ($dbId) {
            $faceDescriptor = $_POST['face_descriptor'] ?? '';
            if (!empty($faceDescriptor)) {
                $decodedDesc = json_decode($faceDescriptor);
                if (is_array($decodedDesc) && count($decodedDesc) === 128) {
                    try {
                        $faceDataModel->saveDescriptor($dbId, $faceDescriptor, $photoRelativePath);
                    } catch (Throwable $fdErr) {
                        // Scanner will auto-extract from profile photo if saving descriptor fails
                    }
                }
            }
            try {
                $adminModel->logActivity($adminId, 'Create Student', "Added student: $name ($studentId)");
            } catch (Throwable $logErr) {
                // Ignore activity log failures so student creation still succeeds
            }
            echo json_encode([
                'success' => true, 
                'message' => 'Student added successfully!', 
                'id' => $dbId,
                'redirect' => 'index.php?view=students'
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Database error. Failed to add student.']);
        }
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'message' => 'Error adding student: ' . $e->getMessage()]);
    }
    exit();
}

// 2. UPDATE / EDIT STUDENT
if ($action === 'update' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        echo json_encode(['success' => false, 'message' => 'CSRF verification failed.']);
        exit();
    }

    $id = (int)($_POST['id'] ?? 0);
    $studentId = sanitize_input($_POST['student_id'] ?? '');
    $name = sanitize_input($_POST['name'] ?? '');
    $departmentId = (int)($_POST['department_id'] ?? 0);
    $year = sanitize_input($_POST['year'] ?? '');
    $email = sanitize_input($_POST['email'] ?? '');
    $phone = sanitize_input($_POST['phone'] ?? '');

    if ($id <= 0 || empty($studentId) || empty($name) || empty($departmentId) || empty($year)) {
        echo json_encode(['success' => false, 'message' => 'Required fields are missing.']);
        exit();
    }

    // Verify existing student record
    $existingStudent = $studentModel->getById($id);
    if (!$existingStudent) {
        echo json_encode(['success' => false, 'message' => 'Student record not found.']);
        exit();
    }

    // Check unique student_id for other students
    $duplicate = $studentModel->getByStudentId($studentId);
    if ($duplicate && $duplicate['id'] != $id) {
        echo json_encode(['success' => false, 'message' => 'Student ID / Roll Number already taken by another student.']);
        exit();
    }

    // Handle photo update if any (webcam or file upload)
    $photoRelativePath = null;
    $photoCaptured = $_POST['photo_captured'] ?? '';

    if (!empty($photoCaptured)) {
        try {
            if (preg_match('/^data:image\/(\w+);base64,/', $photoCaptured, $type)) {
                $base64Image = substr($photoCaptured, strpos($photoCaptured, ',') + 1);
                $type = strtolower($type[1]); // png, jpg, jpeg
                
                if (!in_array($type, ['png', 'jpg', 'jpeg'])) {
                    throw new Exception('Invalid image type in base64 data.');
                }
                
                $base64Image = base64_decode($base64Image);
                if ($base64Image === false) {
                    throw new Exception('Base64 decode failed.');
                }

                $uploadFileDir = __DIR__ . '/../public/uploads/profiles/';
                if (!is_dir($uploadFileDir)) {
                    mkdir($uploadFileDir, 0777, true);
                }

                // Delete old profile picture if it's not the default
                if (!empty($existingStudent['photo']) && $existingStudent['photo'] !== 'uploads/profiles/default.png') {
                    $oldPhotoPath = __DIR__ . '/../public/' . $existingStudent['photo'];
                    if (file_exists($oldPhotoPath) && is_file($oldPhotoPath)) {
                        @unlink($oldPhotoPath);
                    }
                }

                $newFileName = $studentId . '_' . time() . '.' . $type;
                $dest_path = $uploadFileDir . $newFileName;

                if (file_put_contents($dest_path, $base64Image)) {
                    $photoRelativePath = 'uploads/profiles/' . $newFileName;
                } else {
                    throw new Exception('Failed to save captured photo.');
                }
            } else {
                throw new Exception('Invalid base64 image data URI format.');
            }
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Profile photo update error: ' . $e->getMessage()]);
            exit();
        }
    } else if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath = $_FILES['photo']['tmp_name'];
        $fileName = $_FILES['photo']['name'];
        $fileSize = $_FILES['photo']['size'];
        $fileNameCmps = explode(".", $fileName);
        $fileExtension = strtolower(end($fileNameCmps));

        $allowedExtensions = ['jpg', 'jpeg', 'png'];
        if (in_array($fileExtension, $allowedExtensions)) {
            if ($fileSize < 5 * 1024 * 1024) {
                $uploadFileDir = __DIR__ . '/../public/uploads/profiles/';
                
                // Delete old profile picture if it's not the default
                if (!empty($existingStudent['photo']) && $existingStudent['photo'] !== 'uploads/profiles/default.png') {
                    $oldPhotoPath = __DIR__ . '/../public/' . $existingStudent['photo'];
                    if (file_exists($oldPhotoPath) && is_file($oldPhotoPath)) {
                        @unlink($oldPhotoPath);
                    }
                }

                $newFileName = $studentId . '_' . time() . '.' . $fileExtension;
                $dest_path = $uploadFileDir . $newFileName;

                if (move_uploaded_file($fileTmpPath, $dest_path)) {
                    $photoRelativePath = 'uploads/profiles/' . $newFileName;
                }
            }
        }
    }

    $success = $studentModel->update($id, $studentId, $name, $departmentId, $year, $email, $phone, $photoRelativePath);

    if ($success) {
        if ($photoRelativePath !== null) {
            // Clear stale descriptors so scanner uses the newly uploaded profile photo
            try {
                $faceDataModel->clearDescriptors($id);
                $faceDescriptor = $_POST['face_descriptor'] ?? '';
                if (!empty($faceDescriptor)) {
                    $decodedDesc = json_decode($faceDescriptor);
                    if (is_array($decodedDesc) && count($decodedDesc) === 128) {
                        $faceDataModel->saveDescriptor($id, $faceDescriptor, $photoRelativePath);
                    }
                }
            } catch (Throwable $fdErr) {
                // Ignore descriptor refresh errors
            }
        }
        $adminModel->logActivity($adminId, 'Update Student', "Updated student details: $name ($studentId)");
        echo json_encode(['success' => true, 'message' => 'Student record updated successfully!', 'redirect' => 'index.php?view=students']);
    } else {
        echo json_encode(['success' => false, 'message' => 'No changes made or database update failed.']);
    }
    exit();
}

// 3. DELETE STUDENT
if ($action === 'delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    if (!$data) $data = $_POST;

    $id = (int)($data['id'] ?? 0);

    if ($id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid student ID.']);
        exit();
    }

    $student = $studentModel->getById($id);
    if (!$student) {
        echo json_encode(['success' => false, 'message' => 'Student not found.']);
        exit();
    }

    // Perform deletion (Cascade automatically deletes face_data and attendance records)
    $success = $studentModel->delete($id);

    if ($success) {
        $adminModel->logActivity($adminId, 'Delete Student', "Deleted student: {$student['name']} ({$student['student_id']})");
        echo json_encode(['success' => true, 'message' => 'Student deleted successfully!']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to delete student.']);
    }
    exit();
}

// 4. SEND LOW ATTENDANCE EMAIL SIMULATION
if ($action === 'send-alert-email' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    if (!$data) $data = $_POST;

    $studentDbId = (int)($data['student_id'] ?? 0);
    $email = sanitize_input($data['email'] ?? '');
    $rate = (float)($data['rate'] ?? 0);

    if ($studentDbId <= 0 || empty($email)) {
        echo json_encode(['success' => false, 'message' => 'Invalid parameters.']);
        exit();
    }

    $student = $studentModel->getById($studentDbId);
    if (!$student) {
        echo json_encode(['success' => false, 'message' => 'Student not found.']);
        exit();
    }

    // Log the notification in database
    $subject = "Warning: Low Attendance Alert - Smart Attendance System";
    $message = "Dear " . $student['name'] . ",\n\nThis is to notify you that your current attendance is " . $rate . "%, which is below the minimum required threshold of 75%. Please ensure you attend the upcoming classes to avoid disciplinary actions.\n\nSincerely,\nAcademic Office";

    $stmt = $pdo->prepare("
        INSERT INTO email_notifications (student_id, subject, message, status, sent_at) 
        VALUES (:student_id, :subject, :message, 'sent', CURRENT_TIMESTAMP)
    ");
    $success = $stmt->execute([
        'student_id' => $studentDbId,
        'subject' => $subject,
        'message' => $message
    ]);

    if ($success) {
        $adminModel->logActivity($adminId, 'Email Alert Sent', "Sent low attendance warning to {$student['name']} ({$student['student_id']}) - Rate: $rate%");
        echo json_encode(['success' => true, 'message' => 'Warning email sent successfully!']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to log email alert in database.']);
    }
    exit();
}

// Invalid request action
http_response_code(400);
echo json_encode(['success' => false, 'message' => 'Invalid request action.']);

