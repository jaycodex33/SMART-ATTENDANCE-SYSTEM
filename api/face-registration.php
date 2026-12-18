<?php
/**
 * Face Registration API Endpoint
 */

header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/FaceData.php';
require_once __DIR__ . '/../models/Student.php';
require_once __DIR__ . '/../models/Admin.php';

// Authenticate session
if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit();
}

$faceDataModel = new FaceData($pdo);
$studentModel = new Student($pdo);
$adminModel = new Admin($pdo);
$adminId = $_SESSION['admin_id'];

$action = $_GET['action'] ?? '';

// 1. GET ALL REGISTERED DESCRIPTORS AND ACTIVE STUDENT PHOTOS (For FaceMatcher initialization)
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'get-all') {
    try {
        $descriptors = $faceDataModel->getAllDescriptorsWithStudentInfo();
        $activeStudents = $faceDataModel->getActiveStudentsForRecognition();

        // Format the descriptors so they are sent as actual numeric arrays (decode the JSON)
        $formattedList = [];
        foreach ($descriptors as $desc) {
            $formattedList[] = [
                'id' => $desc['id'],
                'student_db_id' => $desc['student_db_id'],
                'roll_number' => $desc['roll_number'],
                'student_name' => $desc['student_name'],
                'photo' => $desc['photo'] ?? 'uploads/profiles/default.png',
                'descriptor' => json_decode($desc['descriptor']) // Decode descriptor JSON string to numeric array
            ];
        }

        $studentsList = [];
        foreach ($activeStudents as $stu) {
            $studentsList[] = [
                'student_db_id' => (int)$stu['student_db_id'],
                'roll_number' => $stu['roll_number'],
                'student_name' => $stu['student_name'],
                'photo' => $stu['photo'] ?? 'uploads/profiles/default.png',
                'has_descriptor' => ((int)$stu['descriptor_count'] > 0)
            ];
        }

        echo json_encode(['success' => true, 'data' => $formattedList, 'students' => $studentsList]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
    exit();
}

// 2. REGISTER A FACE FOR A STUDENT (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'register') {
    $data = json_decode(file_get_contents('php://input'), true);
    if (!$data) $data = $_POST;

    $studentDbId = (int)($data['student_id'] ?? 0);
    $descriptor = $data['descriptor'] ?? ''; // Float32Array JSON string
    $base64Image = $data['image'] ?? ''; // Optional Data URI of the face crop
    $useProfilePhoto = !empty($data['use_profile_photo']);

    if ($studentDbId <= 0 || empty($descriptor) || (empty($base64Image) && !$useProfilePhoto)) {
        echo json_encode(['success' => false, 'message' => 'Required registration data is missing.']);
        exit();
    }

    $student = $studentModel->getById($studentDbId);
    if (!$student) {
        echo json_encode(['success' => false, 'message' => 'Student not found.']);
        exit();
    }

    $imagePathRelative = !empty($student['photo']) ? $student['photo'] : 'uploads/profiles/default.png';
    if (!empty($base64Image)) {
        try {
            // Decode base64 image
            if (preg_match('/^data:image\/(\w+);base64,/', $base64Image, $type)) {
                $base64Image = substr($base64Image, strpos($base64Image, ',') + 1);
                $type = strtolower($type[1]); // png, jpg, jpeg
                
                if (!in_array($type, ['png', 'jpg', 'jpeg'])) {
                    throw new Exception('Invalid image type in base64 data.');
                }
                
                $base64Image = base64_decode($base64Image);
                if ($base64Image === false) {
                    throw new Exception('Base64 decode failed.');
                }
            } else {
                throw new Exception('Invalid base64 image data URI format.');
            }

            $facesDir = __DIR__ . '/../public/uploads/faces/';
            if (!is_dir($facesDir)) {
                mkdir($facesDir, 0777, true);
            }

            $newFileName = $student['student_id'] . '_face_' . uniqid() . '.' . $type;
            $destPath = $facesDir . $newFileName;
            
            if (file_put_contents($destPath, $base64Image)) {
                $imagePathRelative = 'uploads/faces/' . $newFileName;
            } else {
                throw new Exception('Failed to write decoded image to filesytem.');
            }

        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Image save error: ' . $e->getMessage()]);
            exit();
        }
    }

    // Save to face_data DB
    // Validate descriptor is valid JSON
    $decodedDescriptor = json_decode($descriptor);
    if (!is_array($decodedDescriptor) || count($decodedDescriptor) !== 128) {
        echo json_encode(['success' => false, 'message' => 'Descriptor format error: must be a 128-element float array.']);
        exit();
    }

    if ($useProfilePhoto) {
        $faceDataModel->clearDescriptors($studentDbId);
    }
    $success = $faceDataModel->saveDescriptor($studentDbId, $descriptor, $imagePathRelative);

    if ($success) {
        try {
            $adminModel->logActivity($adminId, 'Register Face Scan', "Cached face descriptor for student: {$student['name']} ({$student['student_id']})");
        } catch (Throwable $logErr) {
            // Ignore log errors
        }
        echo json_encode([
            'success' => true, 
            'message' => 'Face registered successfully!', 
            'count' => $faceDataModel->getDescriptorCount($studentDbId)
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to save descriptor to database.']);
    }
    exit();
}

// 3. CLEAR ALL FACE DATA FOR A STUDENT
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'clear') {
    $data = json_decode(file_get_contents('php://input'), true);
    if (!$data) $data = $_POST;

    $studentDbId = (int)($data['student_id'] ?? 0);

    if ($studentDbId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid student ID.']);
        exit();
    }

    $student = $studentModel->getById($studentDbId);
    if (!$student) {
        echo json_encode(['success' => false, 'message' => 'Student not found.']);
        exit();
    }

    $success = $faceDataModel->clearDescriptors($studentDbId);

    if ($success) {
        $adminModel->logActivity($adminId, 'Clear Face Data', "Cleared all face scans for student: {$student['name']} ({$student['student_id']})");
        echo json_encode(['success' => true, 'message' => 'All registered faces cleared for this student.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to clear face data.']);
    }
    exit();
}

// 4. DELETE INDIVIDUAL FACE SCAN
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'delete-scan') {
    $data = json_decode(file_get_contents('php://input'), true);
    if (!$data) $data = $_POST;

    $faceId = (int)($data['face_id'] ?? 0);
    $studentDbId = (int)($data['student_id'] ?? 0);

    if ($faceId <= 0 || $studentDbId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid face or student ID.']);
        exit();
    }

    $success = $faceDataModel->deleteFaceScan($faceId);

    if ($success) {
        echo json_encode([
            'success' => true, 
            'message' => 'Face scan deleted.',
            'count' => $faceDataModel->getDescriptorCount($studentDbId)
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to delete face scan.']);
    }
    exit();
}

// Bad request action
http_response_code(400);
echo json_encode(['success' => false, 'message' => 'Invalid request action.']);
