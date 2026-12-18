<?php
/**
 * Edit Student Details Form
 */

require_once __DIR__ . '/../../models/Student.php';
require_once __DIR__ . '/../../models/Department.php';

$studentModel = new Student($pdo);
$deptModel = new Department($pdo);

$id = (int)($_GET['id'] ?? 0);
$student = $studentModel->getById($id);

if (!$student) {
    echo '<div class="alert alert-danger">Student not found!</div>';
    return;
}

$departments = $deptModel->getAll();
$hasProfilePhoto = !empty($student['photo']) && $student['photo'] !== 'uploads/profiles/default.png';
$photoUrl = !empty($student['photo']) ? 'public/' . $student['photo'] : 'public/uploads/profiles/default.png';

$pageTitle = 'Modify Student Profile';
$pageSubtitle = 'Update details for ' . escape($student['name']) . ' (' . escape($student['student_id']) . ')';
?>

<div class="container-fluid p-0">
    <div class="row">
        <!-- Details Column -->
        <div class="col-lg-8">
            <div class="glass-card mb-4">
                <h5 class="mb-3 text-white">Student Information</h5>
                <form id="editStudentForm" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= get_csrf_token() ?>">
                    <input type="hidden" name="id" value="<?= $student['id'] ?>">

                    <div class="row">
                        <!-- Student ID -->
                        <div class="col-md-6 mb-3">
                            <label for="student_id" class="form-label-glass">Student ID / Roll Number *</label>
                            <input type="text" class="form-control-glass" id="student_id" name="student_id" value="<?= escape($student['student_id']) ?>" required>
                        </div>
                        
                        <!-- Name -->
                        <div class="col-md-6 mb-3">
                            <label for="name" class="form-label-glass">Full Name *</label>
                            <input type="text" class="form-control-glass" id="name" name="name" value="<?= escape($student['name']) ?>" required>
                        </div>
                    </div>

                    <div class="row">
                        <!-- Department -->
                        <div class="col-md-6 mb-3">
                            <label for="department_id" class="form-label-glass">Department *</label>
                            <select class="form-control-glass" id="department_id" name="department_id" required>
                                <option value="">Select Department</option>
                                <?php foreach ($departments as $dept): ?>
                                    <option value="<?= $dept['id'] ?>" <?= ($student['department_id'] == $dept['id']) ? 'selected' : '' ?>><?= escape($dept['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Year -->
                        <div class="col-md-6 mb-3">
                            <label for="year" class="form-label-glass">Year of Study *</label>
                            <select class="form-control-glass" id="year" name="year" required>
                                <option value="1st Year" <?= ($student['year'] === '1st Year') ? 'selected' : '' ?>>1st Year</option>
                                <option value="2nd Year" <?= ($student['year'] === '2nd Year') ? 'selected' : '' ?>>2nd Year</option>
                                <option value="3rd Year" <?= ($student['year'] === '3rd Year') ? 'selected' : '' ?>>3rd Year</option>
                                <option value="4th Year" <?= ($student['year'] === '4th Year') ? 'selected' : '' ?>>4th Year</option>
                                <option value="M.Sc 1st Year" <?= ($student['year'] === 'M.Sc 1st Year') ? 'selected' : '' ?>>M.Sc 1st Year</option>
                                <option value="M.Sc 2nd Year" <?= ($student['year'] === 'M.Sc 2nd Year') ? 'selected' : '' ?>>M.Sc 2nd Year</option>
                            </select>
                        </div>
                    </div>

                    <div class="row">
                        <!-- Email -->
                        <div class="col-md-6 mb-3">
                            <label for="email" class="form-label-glass">Email Address</label>
                            <input type="email" class="form-control-glass" id="email" name="email" value="<?= escape($student['email']) ?>">
                        </div>

                        <!-- Phone -->
                        <div class="col-md-6 mb-3">
                            <label for="phone" class="form-label-glass">Phone Number</label>
                            <input type="text" class="form-control-glass" id="phone" name="phone" value="<?= escape($student['phone']) ?>">
                        </div>
                    </div>

                    <!-- Profile Photo Selection (File Upload or Camera) -->
                    <div class="mb-4">
                        <label class="form-label-glass d-block mb-2">Update Profile Photo (Leave blank to keep current)</label>
                        <div class="d-flex gap-2 mb-3">
                            <button type="button" class="btn btn-sm btn-glass btn-glass-primary w-50 justify-content-center" id="btn_select_upload">
                                <i class="fas fa-file-upload me-1"></i> Upload File
                            </button>
                            <button type="button" class="btn btn-sm btn-glass btn-glass-secondary w-50 justify-content-center" id="btn_select_camera">
                                <i class="fas fa-camera me-1"></i> Live Capture
                            </button>
                        </div>
                        
                        <!-- Upload File Input Panel -->
                        <div id="upload_panel" class="photo-panel">
                            <input type="file" class="form-control-glass" id="photo" name="photo" accept="image/*">
                            <small class="text-secondary mt-1 d-block" style="font-size:11px;">This image serves as the main display picture for the student.</small>
                        </div>

                        <!-- Webcam Capture Panel -->
                        <div id="camera_panel" class="photo-panel d-none text-center">
                            <div class="d-flex justify-content-center mb-3">
                                <div style="max-width: 240px; aspect-ratio: 1/1; border-radius: 50%; height: 240px; width: 240px; border: 4px solid var(--border-color); box-shadow: var(--shadow-lg); overflow: hidden; position: relative; background: #000; margin: 0 auto;">
                                    <video id="webcam_video" autoplay muted playsinline style="width: 100%; height: 100%; object-fit: cover; transform: scaleX(-1); border-radius: 50%;"></video>
                                    <canvas id="webcam_canvas" class="d-none"></canvas>
                                </div>
                            </div>
                            
                            <div class="d-flex justify-content-center gap-2 mb-3">
                                <button type="button" class="btn btn-sm btn-glass btn-glass-secondary" id="start_webcam_btn">
                                    <i class="fas fa-video me-1"></i> Start Camera
                                </button>
                                <button type="button" class="btn btn-sm btn-glass btn-glass-primary" id="capture_snapshot_btn" disabled>
                                    <i class="fas fa-camera me-1"></i> Take Snapshot
                                </button>
                            </div>
                            
                            <!-- Preview captured image -->
                            <div id="captured_preview_container" class="d-none text-center mt-2">
                                <span class="text-secondary d-block mb-1" style="font-size: 12px;">Captured Preview:</span>
                                <img id="captured_preview" class="rounded-circle border border-primary p-1" style="width: 100px; height: 100px; object-fit: cover;">
                            </div>
                            
                            <!-- Hidden input to store captured base64 data -->
                            <input type="hidden" name="photo_captured" id="photo_captured">
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="d-flex gap-3 mt-4">
                        <button type="submit" class="btn btn-glass btn-glass-primary w-100 justify-content-center" id="saveBtn">
                            <i class="fas fa-save me-1"></i> Save Updates
                        </button>
                        <a href="index.php?view=students" class="btn btn-glass btn-glass-secondary w-50 justify-content-center">
                            Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Sidebar Face Meta Column -->
        <div class="col-lg-4">
            <div class="glass-card text-center mb-4">
                <img src="<?= $photoUrl ?>" alt="Student Profile Photo" class="rounded-circle border border-primary p-1 shadow-md mb-3" style="width:140px; height:140px; object-fit:cover;">
                <h4 class="text-white"><?= escape($student['name']) ?></h4>
                <p class="text-secondary mb-3" style="font-size:13px;"><?= escape($student['student_id']) ?> | <?= escape($student['year']) ?></p>
                
                <hr style="border-color: var(--border-color);">
                
                <h5 class="h6 text-white text-start mb-2"><i class="fas fa-camera me-1"></i> Face Attendance Photo</h5>
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span style="font-size: 13px; color: var(--text-secondary);">Scanner Status:</span>
                    <?php if ($hasProfilePhoto): ?>
                        <span class="badge bg-success rounded-pill" style="font-size:12px;">Photo Ready</span>
                    <?php else: ?>
                        <span class="badge bg-warning text-dark rounded-pill" style="font-size:12px;">No Photo</span>
                    <?php endif; ?>
                </div>
                <small class="text-secondary d-block text-start" style="font-size:12px;">
                    The Face Scanner automatically uses this student's profile photo to mark attendance.
                </small>
            </div>
        </div>
    </div>
</div>

<script>
let stream = null;
const btnSelectUpload = document.getElementById('btn_select_upload');
const btnSelectCamera = document.getElementById('btn_select_camera');
const uploadPanel = document.getElementById('upload_panel');
const cameraPanel = document.getElementById('camera_panel');
const startWebcamBtn = document.getElementById('start_webcam_btn');
const captureSnapshotBtn = document.getElementById('capture_snapshot_btn');
const webcamVideo = document.getElementById('webcam_video');
const webcamCanvas = document.getElementById('webcam_canvas');
const photoCapturedInput = document.getElementById('photo_captured');
const capturedPreviewContainer = document.getElementById('captured_preview_container');
const capturedPreview = document.getElementById('captured_preview');

btnSelectUpload.addEventListener('click', function() {
    btnSelectUpload.className = 'btn btn-sm btn-glass btn-glass-primary w-50 justify-content-center';
    btnSelectCamera.className = 'btn btn-sm btn-glass btn-glass-secondary w-50 justify-content-center';
    uploadPanel.classList.remove('d-none');
    cameraPanel.classList.add('d-none');
    stopCamera();
});

btnSelectCamera.addEventListener('click', function() {
    btnSelectCamera.className = 'btn btn-sm btn-glass btn-glass-primary w-50 justify-content-center';
    btnSelectUpload.className = 'btn btn-sm btn-glass btn-glass-secondary w-50 justify-content-center';
    cameraPanel.classList.remove('d-none');
    uploadPanel.classList.add('d-none');
});

async function startCamera() {
    try {
        stream = await navigator.mediaDevices.getUserMedia({
            video: { width: 320, height: 320, facingMode: 'user' },
            audio: false
        });
        webcamVideo.srcObject = stream;
        captureSnapshotBtn.removeAttribute('disabled');
        startWebcamBtn.innerHTML = '<i class="fas fa-video-slash me-1"></i> Stop Camera';
        startWebcamBtn.className = 'btn btn-sm btn-glass btn-glass-danger';
    } catch (err) {
        console.error(err);
        showToast('Webcam access failed. Please grant permission.', 'danger');
    }
}

function stopCamera() {
    if (stream) {
        stream.getTracks().forEach(track => track.stop());
        stream = null;
    }
    webcamVideo.srcObject = null;
    captureSnapshotBtn.setAttribute('disabled', 'true');
    startWebcamBtn.innerHTML = '<i class="fas fa-video me-1"></i> Start Camera';
    startWebcamBtn.className = 'btn btn-sm btn-glass btn-glass-secondary';
}

startWebcamBtn.addEventListener('click', function() {
    if (stream) {
        stopCamera();
    } else {
        startCamera();
    }
});

captureSnapshotBtn.addEventListener('click', function() {
    if (!stream) return;
    
    webcamCanvas.width = 320;
    webcamCanvas.height = 320;
    const ctx = webcamCanvas.getContext('2d');
    
    ctx.translate(webcamCanvas.width, 0);
    ctx.scale(-1, 1);
    ctx.drawImage(webcamVideo, 0, 0, webcamCanvas.width, webcamCanvas.height);
    ctx.setTransform(1, 0, 0, 1, 0, 0);
    
    const base64Data = webcamCanvas.toDataURL('image/jpeg', 0.95);
    photoCapturedInput.value = base64Data;
    
    capturedPreview.src = base64Data;
    capturedPreviewContainer.classList.remove('d-none');
    
    showToast('Photo captured successfully!', 'success');
});

window.addEventListener('beforeunload', function() {
    stopCamera();
});

document.getElementById('editStudentForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    stopCamera();
    const saveBtn = document.getElementById('saveBtn');
    saveBtn.setAttribute('disabled', 'true');
    saveBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
    
    const formData = new FormData(this);
    
    try {
        const response = await fetch('api/students.php?action=update', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            showToast(result.message, 'success');
            setTimeout(() => {
                window.location.href = result.redirect;
            }, 1000);
        } else {
            showToast(result.message || 'Failed to update student.', 'danger');
            saveBtn.removeAttribute('disabled');
            saveBtn.innerHTML = '<i class="fas fa-save me-1"></i> Save Updates';
        }
    } catch(err) {
        console.error(err);
        showToast('Network error while processing updates.', 'danger');
        saveBtn.removeAttribute('disabled');
        saveBtn.innerHTML = '<i class="fas fa-save me-1"></i> Save Updates';
    }
});
</script>
