<?php
/**
 * Application Entry Router
 * Smart Attendance System
 */

// 1. Initialize DB Connection & Security Core
require_once __DIR__ . '/config/database.php';
secure_session_start();

// 2. Fetch Routing View Parameter
$view = $_GET['view'] ?? 'dashboard';
$action = $_GET['action'] ?? '';

// 3. Authentication Route Guard
$loggedIn = is_logged_in();

if (!$logged_in = $loggedIn) {
    // If not logged in, force login view
    $view = 'login';
} else {
    // If logged in and hitting login, redirect to dashboard
    if ($view === 'login') {
        redirect('index.php?view=dashboard');
    }
}

// 4. Map Valid Views to File Paths
$viewPath = '';
switch ($view) {
    case 'login':
        $viewPath = 'views/login.php';
        break;
        
    case 'dashboard':
        $viewPath = 'views/dashboard.php';
        break;
        
    case 'students':
        if ($action === 'add') {
            $viewPath = 'views/students/add.php';
        } elseif ($action === 'edit') {
            $viewPath = 'views/students/edit.php';
        } elseif ($action === 'profile') {
            $viewPath = 'views/students/profile.php';
        } else {
            $viewPath = 'views/students/index.php';
        }
        break;
        
    case 'attendance':
        if ($action === 'scan') {
            $viewPath = 'views/attendance/scan.php';
        } else {
            $viewPath = 'views/attendance/index.php';
        }
        break;
        
    case 'reports':
        $viewPath = 'views/reports/index.php';
        break;
        
    default:
        // Page Not Found fallback
        $viewPath = 'views/404.php';
        break;
}

// Default page title values
$pageTitle = $pageSubtitle = '';

// 5. Render Layout Template
if ($view === 'login') {
    // Login view is standalone without header/sidebar decorations
    if (file_exists($viewPath)) {
        require_once $viewPath;
    } else {
        echo "Login view file is missing!";
    }
} else {
    // Capture view output first so $pageTitle/$pageSubtitle are set
    ob_start();
    if (file_exists($viewPath)) {
        require_once $viewPath;
    } else {
        require_once __DIR__ . '/views/404.php';
    }
    $viewContent = ob_get_clean();

    // Main Panel Layout
    require_once __DIR__ . '/views/layouts/header.php';
    require_once __DIR__ . '/views/layouts/sidebar.php';
    
    echo '<div class="main-wrapper" id="mainWrapper">';
    
    // Top navigation bar for logged-in panel (single unified header across all modules)
    ?>
    <nav class="top-navbar">
        <div class="navbar-left">
            <button class="nav-toggle-btn" id="sidebarToggleBtn" title="Toggle Navigation Menu">
                <i class="fas fa-bars"></i>
            </button>
            <div class="navbar-title">
                <h2 class="navbar-page-title mb-0" style="font-family: 'Outfit';"><?= escape($pageTitle) ?></h2>
                <?php if (!empty($pageSubtitle)): ?>
                    <p class="navbar-page-subtitle m-0" style="font-size:13px; color: var(--text-secondary);"><?= escape($pageSubtitle) ?></p>
                <?php endif; ?>
            </div>
        </div>
        <div class="navbar-right">
            <!-- Theme Mode Toggle (always visible) -->
            <button class="theme-toggle-btn" id="themeToggleBtn" title="Toggle Theme">
                <i class="fas fa-sun"></i>
            </button>

            <?php if ($view === 'dashboard'): ?>
                <!-- Dashboard: System Administrator -->
                <div class="user-profile-dropdown" onclick="location.href='index.php?view=dashboard'">
                    <img src="public/uploads/profiles/default.png" alt="Admin Photo">
                    <span class="d-none d-md-inline" style="font-size: 14px; font-weight: 500; color: var(--text-primary);">
                        <?= escape($_SESSION['admin_name'] ?? 'System Administrator') ?>
                    </span>
                </div>
            <?php elseif ($view === 'students'): ?>
                <!-- Student Details: Add Student button -->
                <button class="btn btn-glass btn-glass-primary" id="addStudentHeaderBtn" title="Add New Student">
                    <i class="fas fa-plus me-1"></i> Add Student
                </button>
            <?php endif; ?>
        </div>
    </nav>

    <!-- Add Student Modal (Student Details module) -->
    <div class="modal fade" id="addStudentModal" tabindex="-1" aria-labelledby="addStudentModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content glass-card">
                <form id="addStudentHeaderForm" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= get_csrf_token() ?>">
                    <div class="modal-header border-0 d-flex justify-content-between align-items-center">
                        <h5 class="modal-title text-white mb-0" id="addStudentModalLabel">
                            <i class="fas fa-plus me-2"></i> Add New Student
                        </h5>
                        <div class="d-flex align-items-center gap-2">
                            <div class="bulk-import-controls d-flex align-items-center gap-2">
                                <button type="button" class="btn btn-sm btn-glass btn-glass-secondary" id="downloadSampleExcelBtn" title="Download Sample Excel Template">
                                    <i class="fas fa-file-excel me-1"></i> Sample Excel
                                </button>
                                <button type="button" class="btn btn-sm btn-glass btn-glass-primary" id="bulkUploadBtn" title="Bulk Upload Students">
                                    <i class="fas fa-cloud-upload-alt me-1"></i> Bulk Upload
                                </button>
                            </div>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <!-- Student ID -->
                            <div class="col-md-6">
                                <label class="form-label-glass d-block mb-2">Student ID / Roll Number <span class="text-danger">*</span></label>
                                <input type="text" class="form-control-glass" name="student_id" placeholder="e.g. IT202601" required>
                            </div>
                            <!-- Name -->
                            <div class="col-md-6">
                                <label class="form-label-glass d-block mb-2">Full Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control-glass" name="name" placeholder="Enter full name" required>
                            </div>
                            <!-- Department -->
                            <div class="col-md-6">
                                <label class="form-label-glass d-block mb-2">Department <span class="text-danger">*</span></label>
                                <div class="position-relative">
                                    <select class="form-control-glass form-select-glass" name="department_id" required style="z-index: 1050;">
                                        <option value="" disabled selected>Select Department</option>
                                    <?php
                                    require_once __DIR__ . '/models/Department.php';
                                    $deptModel = new Department($pdo);
                                    $departments = $deptModel->getAll();
                                    foreach ($departments as $dept):
                                    ?>
                                        <option value="<?= $dept['id'] ?>"><?= escape($dept['name']) ?></option>
                                    <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <!-- Year -->
                            <div class="col-md-6">
                                <label class="form-label-glass d-block mb-2">Year of Study <span class="text-danger">*</span></label>
                                <select class="form-control-glass" name="year" required>
                                    <option value="">Select Year</option>
                                    <option value="1st Year">1st Year</option>
                                    <option value="2nd Year">2nd Year</option>
                                    <option value="3rd Year">3rd Year</option>
                                    <option value="4th Year">4th Year</option>
                                    <option value="M.Sc 1st Year">M.Sc 1st Year</option>
                                    <option value="M.Sc 2nd Year">M.Sc 2nd Year</option>
                                </select>
                            </div>
                            <!-- Email -->
                            <div class="col-md-6">
                                <label class="form-label-glass d-block mb-2">Email Address</label>
                                <input type="email" class="form-control-glass" name="email" placeholder="e.g. name@university.edu">
                            </div>
                            <!-- Phone -->
                            <div class="col-md-6">
                                <label class="form-label-glass d-block mb-2">Phone Number</label>
                                <input type="text" class="form-control-glass" name="phone" placeholder="e.g. +91 98765 43210">
                            </div>
                                                        <!-- Photo: Full Width Live Camera + File Upload -->
                            <div class="col-12">
                                <label class="form-label-glass d-block mb-2">Profile Photo</label>
                                <div class="photo-full-card glass-card p-3">
                                    <div class="d-flex flex-column align-items-center">
                                        <!-- Live Camera Preview -->
                                        <div class="camera-preview-wrap position-relative d-inline-block mb-3" style="width: 300px; height: 300px; border-radius: 50%; border: 6px solid var(--border-color); overflow: hidden; background: #000;">
                                            <video id="photoWebcamVideo" autoplay muted playsinline style="width: 100%; height: 100%; object-fit: cover; transform: scaleX(-1); border-radius: 50%;"></video>
                                            <canvas id="photoWebcamCanvas" class="d-none" width="600" height="600"></canvas>
                                            <div id="photoCameraStatus" class="position-absolute top-0 start-0 w-100 h-100 d-none align-items-center justify-content-center bg-dark bg-opacity-80 text-white rounded-50" style="border-radius: 50%;">
                                                <div class="text-center">
                                                    <div class="spinner-border text-white mb-3" style="width: 32px; height: 32px;"></div>
                                                    <div class="fw-semibold">Starting camera...</div>
                                                </div>
                                            </div>
                                            <!-- Photo preview overlay (shown after capture/upload) -->
                                            <div id="photoFinalOverlay" class="position-absolute top-0 start-0 w-100 h-100 d-none align-items-center justify-content-center bg-dark bg-opacity-60 rounded-50" style="border-radius: 50%;">
                                                <img id="photoFinalOverlayImg" src="" class="rounded-circle border border-primary p-2 shadow-lg" style="width: 80%; height: 80%; object-fit: cover;">
                                            </div>
                                        </div>
                                        <!-- Controls -->
                                        <div class="d-flex justify-content-center gap-2 mt-3 flex-wrap w-100">
                                            <input type="file" class="d-none" name="photo" accept="image/*" id="photoFileInput">
                                            <button type="button" class="btn btn-sm btn-glass btn-glass-secondary" id="photoStartCamBtn">
                                                <i class="fas fa-video me-1"></i> Start Camera
                                            </button>
                                            <button type="button" class="btn btn-sm btn-glass btn-glass-secondary" id="photoUploadBtn">
                                                <i class="fas fa-file-upload me-1"></i> Upload Photo
                                            </button>
                                            <button type="button" class="btn btn-sm btn-glass btn-glass-primary" id="photoCaptureBtn" disabled>
                                                <i class="fas fa-camera me-1"></i> Capture
                                            </button>
                                            <button type="button" class="btn btn-sm btn-glass btn-glass-secondary" id="photoRetakeBtn" style="display:none;">
                                                <i class="fas fa-redo me-1"></i> Retake
                                            </button>
                                            <button type="button" class="btn btn-sm btn-glass btn-glass-secondary" id="photoClearBtn" style="display:none;">
                                                <i class="fas fa-trash me-1"></i> Clear
                                            </button>
                                        </div>
                                        <div id="photoCameraMsg" class="mt-2" style="font-size: 12px;"></div>
                                        <input type="hidden" name="photo_captured" id="photoCapturedInput">
                                        <input type="hidden" name="face_descriptor" id="faceDescriptorInput">
                                    </div>
                                </div>
                                <small class="text-secondary mt-1 d-block" style="font-size:11px;">Use live camera or upload an image file to set the profile photo.</small>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="button" class="btn btn-glass btn-glass-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-glass btn-glass-primary" id="addStudentHeaderSubmitBtn">
                            <i class="fas fa-save me-1"></i> Save Student
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Face recognition models are preloaded in header.php for Add Student modal -->

    <script>
    // Add Student from header modal (Student Details module)
    const addStudentHeaderBtn = document.getElementById('addStudentHeaderBtn');
    const addStudentModal = document.getElementById('addStudentModal');
    const addStudentHeaderForm = document.getElementById('addStudentHeaderForm');
    const addStudentHeaderSubmitBtn = document.getElementById('addStudentHeaderSubmitBtn');

    if (addStudentHeaderBtn && addStudentModal) {
        // Open modal on button click
        addStudentHeaderBtn.addEventListener('click', function() {
            const bsModal = bootstrap.Modal.getOrCreateInstance(addStudentModal);
            bsModal.show();
        });
    }

        // Photo: File Upload or Live Camera Capture
    const photoFileInput = document.getElementById('photoFileInput');
    const photoStartCamBtn = document.getElementById('photoStartCamBtn');
    const photoCaptureBtn = document.getElementById('photoCaptureBtn');
    const photoRetakeBtn = document.getElementById('photoRetakeBtn');
    const photoClearBtn = document.getElementById('photoClearBtn');
    const photoUploadBtn = document.getElementById('photoUploadBtn');
    const photoWebcamVideo = document.getElementById('photoWebcamVideo');
    const photoWebcamCanvas = document.getElementById('photoWebcamCanvas');
    const photoCameraStatus = document.getElementById('photoCameraStatus');
    const photoCameraMsg = document.getElementById('photoCameraMsg');
    const photoCapturedInput = document.getElementById('photoCapturedInput');
    const photoFinalOverlay = document.getElementById('photoFinalOverlay');
    const photoFinalOverlayImg = document.getElementById('photoFinalOverlayImg');
    const faceDescriptorInput = document.getElementById('faceDescriptorInput');

    let photoStream = null;
    let photoCapturedBase64 = null;

    // Show/hide camera status overlay
    function setCameraStatus(show, msg) {
        if (photoCameraStatus) {
            photoCameraStatus.classList.toggle('d-none', !show);
            photoCameraStatus.classList.toggle('d-flex', show);
        }
        if (photoCameraMsg && msg) {
            photoCameraMsg.textContent = msg;
            photoCameraMsg.style.color = 'var(--text-secondary)';
        }
    }

    // Reset photo state
    function resetPhotoState() {
        stopPhotoCamera();
        photoCapturedBase64 = null;
        photoCapturedInput.value = '';
        photoFileInput.value = '';
        if (photoFinalOverlay) {
            photoFinalOverlay.classList.add('d-none');
            photoFinalOverlay.classList.remove('d-flex');
        }
        if (photoRetakeBtn) photoRetakeBtn.style.display = 'none';
        if (photoClearBtn) photoClearBtn.style.display = 'none';
        if (photoCameraMsg) photoCameraMsg.textContent = '';
        if (photoStartCamBtn) {
            photoStartCamBtn.innerHTML = '<i class="fas fa-video me-1"></i> Start Camera';
            photoStartCamBtn.className = 'btn btn-sm btn-glass btn-glass-secondary';
        }
        if (photoCaptureBtn) photoCaptureBtn.setAttribute('disabled', 'true');
        if (photoWebcamVideo) photoWebcamVideo.srcObject = null;
    }

    // Start camera
    function startPhotoCamera() {
        if (photoStream) return;
        setCameraStatus(true, 'Starting camera...');
        navigator.mediaDevices.getUserMedia({ video: { width: 320, height: 320, facingMode: 'user' }, audio: false })
            .then(stream => {
                photoStream = stream;
                photoWebcamVideo.srcObject = stream;
                setCameraStatus(false, '');
                photoCaptureBtn.removeAttribute('disabled');
                photoStartCamBtn.innerHTML = '<i class="fas fa-video-slash me-1"></i> Stop Camera';
                photoStartCamBtn.className = 'btn btn-sm btn-glass btn-glass-danger';
                photoRetakeBtn.style.display = 'none';
                photoClearBtn.style.display = 'none';
                photoFinalOverlay.classList.add('d-none');
                photoFinalOverlay.classList.remove('d-flex');
                photoCapturedBase64 = null;
                photoCapturedInput.value = '';
            })
            .catch(err => {
                console.error(err);
                setCameraStatus(false, '');
                photoCameraMsg.innerHTML = '<span style="color: var(--danger);">Camera access denied or unavailable.</span> <button type="button" class="btn btn-sm btn-glass btn-glass-secondary ms-2" id="photoRetryCamBtn" style="padding: 4px 10px; font-size: 11px;"><i class="fas fa-redo me-1"></i> Retry</button>';
                photoCameraMsg.style.color = 'var(--danger)';
                showToast('Webcam access failed. You can still upload a photo file.', 'warning');
                const retryBtn = document.getElementById('photoRetryCamBtn');
                if (retryBtn) {
                    retryBtn.addEventListener('click', function() {
                        photoCameraMsg.textContent = '';
                        startPhotoCamera();
                    });
                }
            });
    }

    // Stop camera
    function stopPhotoCamera() {
        if (photoStream) {
            photoStream.getTracks().forEach(track => track.stop());
            photoStream = null;
        }
        photoWebcamVideo.srcObject = null;
        photoCaptureBtn.setAttribute('disabled', 'true');
        photoStartCamBtn.innerHTML = '<i class="fas fa-video me-1"></i> Start Camera';
        photoStartCamBtn.className = 'btn btn-sm btn-glass btn-glass-secondary';
    }

    // Face recognition state
    let faceModelsLoaded = false;
    let faceDescriptorString = null;

    // Load face-api.js models when Add Student modal opens
    if (addStudentModal) {
        addStudentModal.addEventListener('show.bs.modal', async function() {
            if (faceModelsLoaded) return;
            try {
                await faceapi.nets.ssdMobilenetv1.loadFromUri('public/models');
                await faceapi.nets.faceLandmark68Net.loadFromUri('public/models');
                await faceapi.nets.faceRecognitionNet.loadFromUri('public/models');
                faceModelsLoaded = true;
                showToast('Face recognition models loaded.', 'success');
            } catch (err) {
                console.error('face-api model load failed:', err);
                showToast('Face recognition unavailable — photo upload will still work.', 'warning');
            }
        });
    }

    // Capture photo + extract face descriptor
    async function capturePhoto() {
        if (!photoStream) return;

        const captureBtn = document.getElementById('photoCaptureBtn');
        captureBtn.setAttribute('disabled', 'true');
        captureBtn.innerHTML = '<i class="fas fa-cog fa-spin me-1"></i> Processing...';

        photoWebcamCanvas.width = 600;
        photoWebcamCanvas.height = 600;
        const ctx = photoWebcamCanvas.getContext('2d');
        ctx.translate(photoWebcamCanvas.width, 0);
        ctx.scale(-1, 1);
        ctx.drawImage(photoWebcamVideo, 0, 0, photoWebcamCanvas.width, photoWebcamCanvas.height);
        ctx.setTransform(1, 0, 0, 1, 0, 0);
        const base64 = photoWebcamCanvas.toDataURL('image/jpeg', 0.95);

        photoCapturedBase64 = base64;
        photoCapturedInput.value = base64;
        photoFinalOverlayImg.src = base64;
        photoFinalOverlay.classList.remove('d-none');
        photoFinalOverlay.classList.add('d-flex');
        photoRetakeBtn.style.display = 'inline-block';
        photoClearBtn.style.display = 'inline-block';

        // Extract face descriptor using face-api.js
        faceDescriptorString = null;
        document.getElementById('faceDescriptorInput').value = '';

        if (faceModelsLoaded) {
            try {
                const detection = await faceapi.detectSingleFace(photoWebcamVideo)
                    .withFaceLandmarks()
                    .withFaceDescriptor();

                if (detection) {
                    faceDescriptorString = JSON.stringify(Array.from(detection.descriptor));
                    document.getElementById('faceDescriptorInput').value = faceDescriptorString;
                    photoCameraMsg.textContent = 'Face captured + face signature extracted. Ready to save.';
                    photoCameraMsg.style.color = 'var(--success)';
                    showToast('Face signature captured successfully!', 'success');
                } else {
                    photoCameraMsg.textContent = 'Face captured but no face detected in frame. Photo saved without face signature.';
                    photoCameraMsg.style.color = 'var(--warning)';
                    showToast('No face detected — photo saved without face signature.', 'warning');
                }
            } catch (err) {
                console.error('Face descriptor extraction failed:', err);
                photoCameraMsg.textContent = 'Face captured. Face signature extraction failed — photo saved without signature.';
                photoCameraMsg.style.color = 'var(--warning)';
            }
        } else {
            photoCameraMsg.textContent = 'Face captured. Face recognition not available — photo saved without signature.';
            photoCameraMsg.style.color = 'var(--warning)';
        }

        captureBtn.removeAttribute('disabled');
        captureBtn.innerHTML = '<i class="fas fa-camera me-1"></i> Capture';
    }

    // Clear captured photo
    function clearPhoto() {
        stopPhotoCamera();
        photoCapturedBase64 = null;
        photoCapturedInput.value = '';
        faceDescriptorString = null;
        document.getElementById('faceDescriptorInput').value = '';
        photoFinalOverlay.classList.add('d-none');
        photoFinalOverlay.classList.remove('d-flex');
        photoFileInput.value = '';
        photoRetakeBtn.style.display = 'none';
        photoClearBtn.style.display = 'none';
        photoCameraMsg.textContent = '';
    }

    // Replace photo (clear and start over)
    function replacePhoto() {
        clearPhoto();
        photoStartCamBtn.innerHTML = '<i class="fas fa-video me-1"></i> Start Camera';
    }

    // File input change handler (Upload Photo button triggers hidden input)
    if (photoFileInput) {
        photoFileInput.addEventListener('change', function() {
            if (this.files && this.files[0]) {
                const file = this.files[0];
                const reader = new FileReader();
                reader.onload = function(e) {
                    const img = new Image();
                    img.onload = function() {
                        const maxDim = 600;
                        let w = img.width;
                        let h = img.height;
                        if (w > maxDim || h > maxDim) {
                            if (w >= h) {
                                h = Math.round((h * maxDim) / w);
                                w = maxDim;
                            } else {
                                w = Math.round((w * maxDim) / h);
                                h = maxDim;
                            }
                        }
                        photoWebcamCanvas.width = w;
                        photoWebcamCanvas.height = h;
                        const ctx = photoWebcamCanvas.getContext('2d');
                        ctx.drawImage(img, 0, 0, w, h);
                        const compressed = photoWebcamCanvas.toDataURL('image/jpeg', 0.9);
                        photoCapturedBase64 = compressed;
                        photoCapturedInput.value = compressed;
                        photoFinalOverlayImg.src = compressed;
                        photoFileInput.value = '';
                        photoFinalOverlay.classList.remove('d-none');
                        photoFinalOverlay.classList.add('d-flex');
                        photoRetakeBtn.style.display = 'none';
                        photoClearBtn.style.display = 'inline-block';
                        photoCameraMsg.textContent = 'File selected. Ready to save.';
                        photoCameraMsg.style.color = 'var(--success)';
                        stopPhotoCamera();
                    };
                    img.onerror = function() {
                        photoCapturedBase64 = null;
                        photoCapturedInput.value = '';
                        photoFinalOverlayImg.src = e.target.result;
                        photoFinalOverlay.classList.remove('d-none');
                        photoFinalOverlay.classList.add('d-flex');
                        photoRetakeBtn.style.display = 'none';
                        photoClearBtn.style.display = 'inline-block';
                        photoCameraMsg.textContent = 'File selected. Ready to save.';
                        photoCameraMsg.style.color = 'var(--success)';
                        stopPhotoCamera();
                    };
                    img.src = e.target.result;
                };
                reader.readAsDataURL(file);
            }
        });
    }

    // Upload Photo button clicks hidden file input
    if (photoUploadBtn) {
        photoUploadBtn.addEventListener('click', function() {
            photoFileInput.click();
        });
    }

    // Button handlers
    if (photoStartCamBtn) {
        photoStartCamBtn.addEventListener('click', function() {
            if (photoStream) {
                stopPhotoCamera();
            } else {
                startPhotoCamera();
            }
        });
    }

    if (photoCaptureBtn) {
        photoCaptureBtn.addEventListener('click', capturePhoto);
    }

    if (photoRetakeBtn) {
        photoRetakeBtn.addEventListener('click', function() {
            photoCaptureBtn.removeAttribute('disabled');
            photoRetakeBtn.style.display = 'none';
            photoClearBtn.style.display = 'none';
            photoFinalOverlay.classList.add('d-none');
            photoFinalOverlay.classList.remove('d-flex');
            photoCapturedBase64 = null;
            photoCapturedInput.value = '';
            photoCameraMsg.textContent = 'Retaking...';
        });
    }

    if (photoClearBtn) {
        photoClearBtn.addEventListener('click', clearPhoto);
    }

    // Bulk Import Controls
    const downloadSampleExcelBtn = document.getElementById('downloadSampleExcelBtn');
    const bulkUploadBtn = document.getElementById('bulkUploadBtn');

    function createSampleAvatarBase64(initials, bgStart, bgEnd) {
        const canvas = document.createElement('canvas');
        canvas.width = 128;
        canvas.height = 128;
        const ctx = canvas.getContext('2d');

        // Background gradient
        const grad = ctx.createLinearGradient(0, 0, 128, 128);
        grad.addColorStop(0, bgStart);
        grad.addColorStop(1, bgEnd);
        ctx.fillStyle = grad;
        ctx.fillRect(0, 0, 128, 128);

        // Subtle avatar silhouette
        ctx.fillStyle = 'rgba(255, 255, 255, 0.25)';
        ctx.beginPath();
        ctx.arc(64, 46, 22, 0, Math.PI * 2);
        ctx.fill();
        ctx.beginPath();
        ctx.arc(64, 114, 42, Math.PI, 0);
        ctx.fill();

        // Initials label
        ctx.fillStyle = '#FFFFFF';
        ctx.font = 'bold 34px Arial, sans-serif';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillText(initials, 64, 66);

        return canvas.toDataURL('image/png').split(',')[1];
    }

    if (downloadSampleExcelBtn) {
        downloadSampleExcelBtn.addEventListener('click', async function() {
            if (typeof ExcelJS === 'undefined') {
                showToast('ExcelJS library not loaded. Please refresh and try again.', 'danger');
                return;
            }

            try {
                const wb = new ExcelJS.Workbook();
                const ws = wb.addWorksheet('Students');

                const GREEN_BANNER_BG = 'FFE2EFDA';
                const GREEN_HEADER_BG = 'FFD9EAD3';
                const GREEN_BORDER    = 'FF548235';
                const HEADER_SIDE_BDR = 'FFA9D08E';
                const GRID_BORDER     = 'FFD1D5DB';
                const DARK_TEXT       = 'FF1B4332';
                const BODY_TEXT       = 'FF1F2937';

                // Column widths
                ws.columns = [
                    { width: 25 }, // Student ID / Roll Number
                    { width: 22 }, // Full Name
                    { width: 28 }, // Department
                    { width: 18 }, // Year of Study
                    { width: 32 }, // Email Address
                    { width: 20 }, // Phone Number
                    { width: 18 }  // Profile Photo
                ];

                // ---- Row 1: Merged Title Banner (A1:G1) ----
                ws.mergeCells('A1:G1');
                const titleRow = ws.getRow(1);
                titleRow.height = 60;
                const titleCell = ws.getCell('A1');
                titleCell.value = 'Smart Attendance - Student Bulk Import Template';
                titleCell.font = { name: 'Calibri', size: 15, bold: true, color: { argb: DARK_TEXT } };
                titleCell.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };
                for (let c = 1; c <= 7; c++) {
                    const cell = titleRow.getCell(c);
                    cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: GREEN_BANNER_BG } };
                    cell.border = {
                        top: { style: 'thin', color: { argb: HEADER_SIDE_BDR } },
                        bottom: { style: 'thin', color: { argb: GREEN_BORDER } },
                        left: { style: 'thin', color: { argb: HEADER_SIDE_BDR } },
                        right: { style: 'thin', color: { argb: HEADER_SIDE_BDR } }
                    };
                }

                // ---- Row 2: Styled Header Row with Auto-Filter ----
                const headers = [
                    'Student ID / Roll Number',
                    'Full Name',
                    'Department',
                    'Year of Study',
                    'Email Address',
                    'Phone Number',
                    'Profile Photo'
                ];
                const headerRow = ws.getRow(2);
                headerRow.height = 26;
                headers.forEach((text, idx) => {
                    const cell = headerRow.getCell(idx + 1);
                    cell.value = text;
                    cell.font = { name: 'Calibri', size: 11, bold: true, color: { argb: DARK_TEXT } };
                    cell.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };
                    cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: GREEN_HEADER_BG } };
                    cell.border = {
                        top: { style: 'thin', color: { argb: GREEN_BORDER } },
                        bottom: { style: 'thin', color: { argb: GREEN_BORDER } },
                        left: { style: 'thin', color: { argb: HEADER_SIDE_BDR } },
                        right: { style: 'thin', color: { argb: HEADER_SIDE_BDR } }
                    };
                });
                ws.autoFilter = 'A2:G2';

                // ---- Rows 3-4: Sample Data Rows with Embedded Photos ----
                const sampleRows = [
                    {
                        values: ['IT202601', 'Aarav Sharma', 'Computer Science (CSE)', '1st Year', 'aarav.sharma@university.edu', '+91 98765 43210', ''],
                        avatar: createSampleAvatarBase64('AS', '#3B82F6', '#1D4ED8')
                    },
                    {
                        values: ['IT202602', 'Priya Patel', 'Information Technology (IT)', '2nd Year', 'priya.patel@university.edu', '+91 98765 43211', ''],
                        avatar: createSampleAvatarBase64('PP', '#10B981', '#047857')
                    }
                ];

                sampleRows.forEach((sample, idx) => {
                    const rowNumber = idx + 3;
                    const row = ws.getRow(rowNumber);
                    row.height = 68;

                    sample.values.forEach((val, colIdx) => {
                        const cell = row.getCell(colIdx + 1);
                        cell.value = val;
                        cell.font = { name: 'Calibri', size: 11, color: { argb: BODY_TEXT } };
                        cell.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };
                        cell.border = {
                            top: { style: 'thin', color: { argb: GRID_BORDER } },
                            bottom: { style: 'thin', color: { argb: GRID_BORDER } },
                            left: { style: 'thin', color: { argb: GRID_BORDER } },
                            right: { style: 'thin', color: { argb: GRID_BORDER } }
                        };
                    });

                    const imageId = wb.addImage({
                        base64: sample.avatar,
                        extension: 'png'
                    });
                    ws.addImage(imageId, {
                        tl: { col: 6.2, row: rowNumber - 1 + 0.08 },
                        ext: { width: 72, height: 72 }
                    });
                });

                const buffer = await wb.xlsx.writeBuffer();
                const blob = new Blob([buffer], {
                    type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
                });
                const url = URL.createObjectURL(blob);
                const link = document.createElement('a');
                link.href = url;
                link.download = 'Student_Bulk_Import_Template.xlsx';
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
                URL.revokeObjectURL(url);

                showToast('Formatted Excel template downloaded.', 'success');
            } catch (err) {
                console.error(err);
                showToast('Failed to generate Excel template.', 'danger');
            }
        });
    }

    if (bulkUploadBtn) {
        bulkUploadBtn.addEventListener('click', function() {
            const fileInput = document.createElement('input');
            fileInput.type = 'file';
            fileInput.accept = '.csv,.xls,.xlsx';
            fileInput.onchange = async function(e) {
                if (!this.files || !this.files[0]) return;
                const file = this.files[0];
                const formData = new FormData();
                formData.append('bulk_file', file);

                try {
                    const response = await fetch('api/students.php?action=bulk_create', {
                        method: 'POST',
                        body: formData
                    });
                    const result = await response.json();

                    if (result.success) {
                        showToast(result.message || 'Students imported successfully.', 'success');
                        setTimeout(() => { window.location.reload(); }, 800);
                    } else {
                        showToast(result.message || 'Bulk upload failed.', 'danger');
                    }
                } catch(err) {
                    console.error(err);
                    showToast('Network error during bulk upload.', 'danger');
                }
            };
            fileInput.click();
        });
    }
    // Handle form submit - ensure captured photo data is included
    if (addStudentHeaderForm) {
        addStudentHeaderForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            stopPhotoCamera();
            addStudentHeaderSubmitBtn.setAttribute('disabled', 'true');
            addStudentHeaderSubmitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';

            const formData = new FormData(this);

            try {
                const response = await fetch('api/students.php?action=create', {
                    method: 'POST',
                    body: formData
                });
                const rawText = await response.text();
                let result;
                try {
                    result = JSON.parse(rawText);
                } catch (parseErr) {
                    console.error('Non-JSON response from server:', response.status, rawText);
                    showToast('Server error while adding student. Please refresh and try again.', 'danger');
                    addStudentHeaderSubmitBtn.removeAttribute('disabled');
                    addStudentHeaderSubmitBtn.innerHTML = '<i class="fas fa-save me-1"></i> Save Student';
                    return;
                }

                if (result.success) {
                    addStudentHeaderForm.reset();
                    resetPhotoState();
                    const bsModal = bootstrap.Modal.getInstance(addStudentModal);
                    if (bsModal) bsModal.hide();
                    showToast(result.message || 'Student added successfully.', 'success');
                    setTimeout(() => { window.location.reload(); }, 800);
                } else {
                    showToast(result.message || 'Failed to add student.', 'danger');
                    addStudentHeaderSubmitBtn.removeAttribute('disabled');
                    addStudentHeaderSubmitBtn.innerHTML = '<i class="fas fa-save me-1"></i> Save Student';
                    if (response.status === 401) {
                        setTimeout(() => { window.location.href = 'index.php?view=login'; }, 1000);
                    }
                }
            } catch(err) {
                console.error(err);
                showToast('Network error while adding student.', 'danger');
                addStudentHeaderSubmitBtn.removeAttribute('disabled');
                addStudentHeaderSubmitBtn.innerHTML = '<i class="fas fa-save me-1"></i> Save Student';
            }
        });
    }

    // Modal lifecycle: reset photo state when modal closes
    if (addStudentModal) {
        addStudentModal.addEventListener('hidden.bs.modal', function () {
            resetPhotoState();
        });
    }

    window.addEventListener('beforeunload', function() {
        stopPhotoCamera();
    });
    </script>

    <main class="content-body">
        <?= $viewContent ?>
    </main>
    
    </div> <!-- End Main Wrapper -->
    <?php
    require_once __DIR__ . '/views/layouts/footer.php';
}
