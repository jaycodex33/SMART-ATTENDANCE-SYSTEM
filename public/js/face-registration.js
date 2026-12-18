/**
 * Face Registration Script (Admin Panel)
 * Uses face-api.js to capture and enroll face descriptors
 */

let videoStream = null;
let isModelsLoaded = false;
let registrationInterval = null;
let isRegisterLoopProcessing = false;
const studentDbId = document.getElementById('studentDbId')?.value;
const studentRollNumber = document.getElementById('studentRollNumber')?.value;

const video = document.getElementById('video');
const canvas = document.getElementById('canvas');
const startBtn = document.getElementById('startCameraBtn');
const captureBtn = document.getElementById('captureFaceBtn');
const statusText = document.getElementById('scannerStatus');
const statusDot = document.getElementById('statusDot');
const progressCount = document.getElementById('progressCount');
const faceGallery = document.getElementById('faceGallery');

// Load models on page load
document.addEventListener('DOMContentLoaded', async function() {
    showToast('Loading Face Recognition Models...', 'info');
    updateStatus('Loading models...', 'warning');

    try {
        // Load weights from local relative path
        await faceapi.nets.ssdMobilenetv1.loadFromUri('public/models');
        await faceapi.nets.faceLandmark68Net.loadFromUri('public/models');
        await faceapi.nets.faceRecognitionNet.loadFromUri('public/models');
        
        isModelsLoaded = true;
        updateStatus('Models loaded. Ready to start camera.', 'info');
        showToast('Face recognition models loaded successfully.', 'success');
        
        if (startBtn) startBtn.removeAttribute('disabled');
    } catch (error) {
        console.error('Error loading face-api models:', error);
        updateStatus('Failed to load models: ' + error.message, 'danger');
        showToast('Failed to load face-api models: ' + error.message, 'danger');
    }
    
    // Set up camera listeners
    if (startBtn) {
        startBtn.addEventListener('click', startWebcam);
    }
    if (captureBtn) {
        captureBtn.addEventListener('click', captureFace);
    }
});

/**
 * Start webcam stream
 */
async function startWebcam() {
    if (!isModelsLoaded) {
        showToast('Please wait for models to load.', 'warning');
        return;
    }

    updateStatus('Accessing webcam...', 'warning');

    try {
        videoStream = await navigator.mediaDevices.getUserMedia({
            video: { 
                width: 640, 
                height: 480,
                facingMode: 'user'
            },
            audio: false
        });
        
        video.srcObject = videoStream;
        
        video.onloadedmetadata = () => {
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            startRegistrationLoop();
        };
        
        // Show scanning state
        document.querySelector('.scanner-viewport').classList.add('scanning');
        updateStatus('Camera active. Fit face inside guides and click "Capture Face".', 'success');
        statusDot.classList.add('active');
        
        if (captureBtn) captureBtn.removeAttribute('disabled');
        if (startBtn) startBtn.setAttribute('disabled', 'true');
        
    } catch (error) {
        console.error('Webcam access failed:', error);
        updateStatus('Camera blocked or not found.', 'danger');
        showToast('Could not access camera. Please allow camera access.', 'danger');
    }
}

/**
 * Stop webcam stream
 */
function stopWebcam() {
    if (registrationInterval) {
        clearInterval(registrationInterval);
        registrationInterval = null;
    }
    const ctx = canvas.getContext('2d');
    ctx.clearRect(0, 0, canvas.width, canvas.height);
    
    if (videoStream) {
        videoStream.getTracks().forEach(track => track.stop());
        videoStream = null;
    }
    video.srcObject = null;
    document.querySelector('.scanner-viewport').classList.remove('scanning');
    statusDot.classList.remove('active');
    if (startBtn) startBtn.removeAttribute('disabled');
    if (captureBtn) captureBtn.setAttribute('disabled', 'true');
}

/**
 * Capture frame, calculate descriptor, and upload to server
 */
async function captureFace() {
    if (!videoStream || !isModelsLoaded) return;

    updateStatus('Processing frame...', 'warning');
    captureBtn.setAttribute('disabled', 'true');
    
    // Pulse viewport to show capture action
    const viewport = document.querySelector('.scanner-viewport');
    viewport.classList.add('scan-success');
    setTimeout(() => viewport.classList.remove('scan-success'), 500);

    // Run face detection on the current video frame
    const detection = await faceapi.detectSingleFace(video)
        .withFaceLandmarks()
        .withFaceDescriptor();

    if (!detection) {
        updateStatus('No face detected. Adjust lighting or angle.', 'danger');
        showToast('Face not detected! Please look directly at the camera and ensure lighting is good.', 'danger');
        captureBtn.removeAttribute('disabled');
        return;
    }

    // Capture the face crop image
    const faceImageBase64 = getFaceCropBase64(detection.detection.box);
    const descriptorString = JSON.stringify(Array.from(detection.descriptor));

    // Upload to server
    updateStatus('Uploading face metrics...', 'warning');

    try {
        const response = await fetch('api/face-registration.php?action=register', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: JSON.stringify({
                student_id: studentDbId,
                descriptor: descriptorString,
                image: faceImageBase64
            })
        });

        const result = await response.json();

        if (result.success) {
            showToast('Face view enrolled successfully!', 'success');
            updateStatus('Face enrolled. You can capture more views.', 'success');
            
            // Update enrollment progress
            if (progressCount) {
                progressCount.innerText = result.count;
            }
            
            // Dynamic UI update: add face crop to thumbnail gallery
            addFaceThumbnailToGallery(faceImageBase64, result.count);
            
            // If they registered 3 or more faces, they are good
            if (result.count >= 3) {
                showToast('Robust face model created. Student is ready for scanning!', 'success');
            }
        } else {
            showToast(result.message || 'Failed to save face descriptor.', 'danger');
            updateStatus('Upload failed. Try again.', 'danger');
        }
    } catch (error) {
        console.error('Error uploading face data:', error);
        showToast('Network error while uploading face details.', 'danger');
        updateStatus('Upload failed. Try again.', 'danger');
    }
    
    captureBtn.removeAttribute('disabled');
}

/**
 * Helper: Crop the face from video stream and convert to Base64 image
 */
function getFaceCropBase64(box) {
    const ctx = canvas.getContext('2d');
    
    // Add margin around detected face box for saving a neat portrait
    const margin = 0.2; // 20% margin
    const x = Math.max(0, box.x - box.width * margin);
    const y = Math.max(0, box.y - box.height * margin);
    const w = Math.min(video.videoWidth - x, box.width * (1 + margin * 2));
    const h = Math.min(video.videoHeight - y, box.height * (1 + margin * 2));
    
    canvas.width = 150;
    canvas.height = 150;
    
    // Draw mirrored crop
    ctx.translate(canvas.width, 0);
    ctx.scale(-1, 1);
    
    ctx.drawImage(
        video, 
        x, y, w, h, 
        0, 0, canvas.width, canvas.height
    );
    
    // Reset transformation
    ctx.setTransform(1, 0, 0, 1, 0, 0);
    
    return canvas.toDataURL('image/jpeg', 0.9);
}

/**
 * Add thumbnail to visual grid on registration view
 */
function addFaceThumbnailToGallery(base64Image, count) {
    if (!faceGallery) return;
    
    // Remove "no face registered" text if there
    const placeholder = faceGallery.querySelector('.no-scans-placeholder');
    if (placeholder) {
        placeholder.remove();
    }
    
    const div = document.createElement('div');
    div.className = 'position-relative d-inline-block m-2';
    div.style.width = '70px';
    div.style.height = '70px';
    div.innerHTML = `
        <img src="${base64Image}" class="rounded shadow-sm border border-secondary" style="width: 100%; height: 100%; object-fit: cover;">
        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-primary" style="font-size: 9px;">#${count}</span>
    `;
    faceGallery.appendChild(div);
}

/**
 * Clear all registered face records
 */
async function clearAllFaces() {
    if (!confirm('Are you sure you want to clear all trained faces for this student? They will not be recognized by the attendance scanner.')) {
        return;
    }

    try {
        const response = await fetch('api/face-registration.php?action=clear', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: JSON.stringify({
                student_id: studentDbId
            })
        });

        const result = await response.json();

        if (result.success) {
            showToast('All registered face scans cleared.', 'success');
            if (progressCount) progressCount.innerText = '0';
            if (faceGallery) {
                faceGallery.innerHTML = '<div class="no-scans-placeholder text-muted w-100 py-3"><i class="fas fa-camera-retro d-block mb-1"></i> No face scans registered.</div>';
            }
        } else {
            showToast(result.message || 'Failed to clear faces.', 'danger');
        }
    } catch (error) {
        console.error('Error clearing face details:', error);
        showToast('Network error while resetting face data.', 'danger');
    }
}

/**
 * Update UI Status elements
 */
function updateStatus(text, type) {
    if (!statusText || !statusDot) return;
    statusText.innerText = text;
    statusDot.className = 'status-dot';
    
    if (type === 'success') {
        statusText.style.color = 'var(--success)';
        statusDot.classList.add('active');
        statusDot.style.background = 'var(--success)';
    } else if (type === 'danger') {
        statusText.style.color = 'var(--danger)';
        statusDot.style.background = 'var(--danger)';
    } else if (type === 'warning') {
        statusText.style.color = 'var(--warning)';
        statusDot.style.background = 'var(--warning)';
    } else {
        statusText.style.color = 'var(--text-secondary)';
        statusDot.style.background = 'var(--info)';
    }
}

/**
 * Live registration face mesh detection loop
 */
function startRegistrationLoop() {
    if (registrationInterval) clearInterval(registrationInterval);
    
    const displaySize = { width: video.videoWidth, height: video.videoHeight };
    faceapi.matchDimensions(canvas, displaySize);
    
    registrationInterval = setInterval(async () => {
        if (isRegisterLoopProcessing || !videoStream) return;
        isRegisterLoopProcessing = true;
        
        const detection = await faceapi.detectSingleFace(video)
            .withFaceLandmarks();
            
        const ctx = canvas.getContext('2d');
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        
        if (detection) {
            const resizedDetection = faceapi.resizeResults(detection, displaySize);
            drawFaceMesh(ctx, resizedDetection.landmarks);
        }
        
        isRegisterLoopProcessing = false;
    }, 150);
}

/**
 * Draw Delaunay Triangulation and landmark points in bright yellow style
 */
function drawFaceMesh(ctx, landmarks) {
    const points = landmarks.positions; // Array of 68 points { x, y }
    
    ctx.strokeStyle = 'rgba(34, 197, 94, 0.5)'; // Green lines with transparency
    ctx.lineWidth = 1;
    
    // Standard 68-point face triangulation indices
    const triangles = [
        // Left eye
        [36, 37, 41], [37, 38, 40], [38, 39, 40], [37, 40, 41],
        // Right eye
        [42, 43, 47], [43, 44, 46], [44, 45, 46], [43, 46, 47],
        // Eyebrows
        [17, 18, 36], [18, 19, 37], [19, 20, 38], [20, 21, 38], [21, 27, 39], [22, 27, 42], [22, 23, 43],
        [23, 24, 44], [24, 25, 44], [25, 26, 45],
        // Jaw & cheeks
        [0, 1, 17], [1, 2, 17], [2, 3, 18], [3, 4, 19], [4, 5, 20], [5, 6, 20], [6, 7, 21], 
        [7, 8, 27], [8, 9, 27], [9, 10, 27], [10, 11, 27], [11, 12, 26], [12, 13, 25], 
        [13, 14, 24], [14, 15, 23], [15, 16, 22],
        // Cheek connections
        [0, 17, 36], [1, 36, 41], [2, 36, 27], [2, 31, 27], [3, 31, 48], [4, 48, 58], [5, 58, 8],
        [16, 22, 45], [15, 45, 46], [14, 45, 27], [14, 35, 27], [13, 35, 54], [12, 54, 56], [11, 56, 8],
        // Nose
        [27, 28, 39], [28, 29, 39], [29, 30, 42], [29, 31, 39], [29, 35, 42],
        [31, 32, 48], [32, 33, 49], [33, 34, 50], [34, 35, 51],
        [30, 31, 32], [30, 32, 33], [30, 33, 34], [30, 34, 35],
        // Upper lip / under nose
        [31, 39, 48], [35, 42, 54], [31, 33, 51], [35, 33, 51],
        [48, 49, 31], [49, 50, 32], [50, 51, 33], [51, 52, 33], [52, 53, 34], [53, 54, 35],
        // Lips outer loop
        [48, 49, 60], [49, 50, 61], [50, 51, 62], [51, 52, 62], [52, 53, 63], [53, 54, 64],
        [54, 55, 64], [55, 56, 65], [56, 57, 66], [57, 58, 67], [58, 59, 67], [59, 48, 60],
        // Lips inner loop
        [60, 61, 67], [61, 62, 66], [62, 63, 65], [63, 64, 65], [64, 65, 66], [65, 66, 67],
        // Chin
        [48, 59, 58], [58, 57, 8], [57, 56, 8], [56, 55, 8], [55, 54, 8], [57, 8, 9], [56, 8, 10],
        [58, 59, 7], [59, 48, 6], [48, 5, 6], [54, 11, 10], [54, 12, 11]
    ];
    
    // Draw all triangles
    triangles.forEach(tri => {
        const p1 = points[tri[0]];
        const p2 = points[tri[1]];
        const p3 = points[tri[2]];
        
        if (p1 && p2 && p3) {
            ctx.beginPath();
            ctx.moveTo(p1.x, p1.y);
            ctx.lineTo(p2.x, p2.y);
            ctx.lineTo(p3.x, p3.y);
            ctx.closePath();
            ctx.stroke();
        }
    });
    
    // Draw points (green dots)
    ctx.fillStyle = '#22c55e'; // bright green
    points.forEach(pt => {
        ctx.beginPath();
        ctx.arc(pt.x, pt.y, 2, 0, 2 * Math.PI);
        ctx.fill();
    });
}
