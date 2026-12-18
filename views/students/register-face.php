<?php
/**
 * Biometric Face Training View
 */

require_once __DIR__ . '/../../models/Student.php';
require_once __DIR__ . '/../../models/FaceData.php';

$studentModel = new Student($pdo);
$faceModel = new FaceData($pdo);

$id = (int)($_GET['id'] ?? 0);
$student = $studentModel->getById($id);

if (!$student) {
    echo '<div class="alert alert-danger">Student not found!</div>';
    return;
}

$scansCount = $faceModel->getDescriptorCount($student['id']);
$existingScans = $faceModel->getDescriptorsByStudentId($student['id']);
$photoUrl = !empty($student['photo']) ? 'public/' . $student['photo'] : 'public/uploads/profiles/default.png';

$pageTitle = 'Enroll Facial Biometrics';
$pageSubtitle = 'Register face descriptors for ' . escape($student['name']) . ' (ID: ' . escape($student['student_id']) . ')';
?>

<div class="container-fluid p-0">
    <!-- Hidden input trackers -->
    <input type="hidden" id="studentDbId" value="<?= $student['id'] ?>">
    <input type="hidden" id="studentRollNumber" value="<?= escape($student['student_id']) ?>">

    <div class="row">
        <!-- Camera Viewport Card -->
        <div class="col-lg-7 mb-4 mb-lg-0">
            <div class="glass-card text-center">
                <!-- Webcam viewport container -->
                <div class="scanner-viewport mb-3">
                    <video id="video" class="scanner-video" autoplay muted playsinline></video>
                    <canvas id="canvas" class="scanner-canvas"></canvas>
                    
                    <!-- Animated corner brackets -->
                    <div class="scanner-corners" aria-hidden="true">
                        <span class="corner tl"></span>
                        <span class="corner tr"></span>
                        <span class="corner bl"></span>
                        <span class="corner br"></span>
                    </div>
                    
                    <div class="scanner-hud">
                        <!-- Top status indicators -->
                        <div class="scanner-hud-status">
                            <span class="status-dot" id="statusDot"></span>
                            <span id="scannerStatus">System loading...</span>
                        </div>
                        
                        <!-- Middle guidelines helper -->
                        <div class="scanner-hud-guides"></div>
                    </div>
                    
                    <!-- Scan indicator line -->
                    <div class="scanner-scan-line"></div>
                </div>

                <!-- Capture buttons -->
                <div class="d-flex justify-content-center gap-3">
                    <button class="btn btn-glass btn-glass-secondary" id="startCameraBtn" disabled>
                        <i class="fas fa-video me-1"></i> Start Camera
                    </button>
                    <button class="btn btn-glass btn-glass-primary" id="captureFaceBtn" disabled>
                        <i class="fas fa-camera me-1"></i> Capture Face
                    </button>
                    <button class="btn btn-glass btn-glass-danger" onclick="clearAllFaces()" <?= ($scansCount === 0) ? 'disabled' : '' ?> id="clearFacesBtn">
                        <i class="fas fa-trash me-1"></i> Reset Faces
                    </button>
                </div>
            </div>
        </div>

        <!-- Instructions & Gallery Column -->
        <div class="col-lg-5">
            <!-- Instructions Card -->
            <div class="glass-card mb-4">
                <h5 class="text-white mb-3"><i class="fas fa-info-circle text-primary me-1"></i> Enrollment Guide</h5>
                <ol class="text-secondary ps-3 mb-0" style="font-size:13px; line-height: 1.8;">
                    <li>Ensure the environment has <strong>good lighting</strong>. Face should not be in shadows.</li>
                    <li>Click <strong>"Start Camera"</strong> and allow browser camera permissions if prompted.</li>
                    <li>Align the face inside the circular viewport guide overlays.</li>
                    <li>Click <strong>"Capture Face"</strong>. The scan results will immediately add to the gallery.</li>
                    <li><span class="text-white">Tip:</span> Capture <strong>at least 3 samples</strong> from different angles (e.g., center view, slight left, slight right, smile) to form a robust facial recognition signature.</li>
                </ol>
            </div>

            <!-- Captured Thumbnail Roster Card -->
            <div class="glass-card">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="text-white m-0">Enrolled Face Samples</h5>
                    <div>
                        <span class="badge bg-primary rounded-pill" style="font-size: 12px;">
                            <span id="progressCount"><?= $scansCount ?></span> / 5 Captured
                        </span>
                    </div>
                </div>

                <!-- Gallery Grid -->
                <div class="d-flex flex-wrap justify-content-start gap-1 p-2 rounded" id="faceGallery" style="background: rgba(0,0,0,0.15); min-height: 90px;">
                    <?php if (empty($existingScans)): ?>
                        <div class="no-scans-placeholder text-muted w-100 py-3 text-center" style="font-size: 13px;">
                            <i class="fas fa-camera-retro d-block mb-1" style="font-size: 20px;"></i> No face scans registered.
                        </div>
                    <?php else: ?>
                        <?php foreach ($existingScans as $index => $scan): ?>
                            <div class="position-relative d-inline-block m-2" style="width: 70px; height: 70px;">
                                <img src="public/<?= escape($scan['image_path']) ?>" class="rounded shadow-sm border border-secondary" style="width: 100%; height: 100%; object-fit: cover;">
                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-primary" style="font-size: 9px;">#<?= $index + 1 ?></span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <div class="mt-4">
                    <a href="index.php?view=students" class="btn btn-glass btn-glass-secondary w-100 justify-content-center">
                        <i class="fas fa-check me-1"></i> Finish and Exit
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Load Custom biometric page logic -->
<script src="public/js/face-registration.js"></script>
