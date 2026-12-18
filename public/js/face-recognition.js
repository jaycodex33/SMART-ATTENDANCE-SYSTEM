/**
 * Face Recognition Attendance Scan Kiosk Script
 * Connects webcam to face-api.js and logs student attendance
 */

let videoStream = null;
let isModelsLoaded = false;
let studentDescriptors = []; // Loaded from database
let studentInfoMap = {};    // { studentDbId: { name, roll } } - global for label lookup
let faceMatcher = null;
let scanInterval = null;
let isProcessing = false;

// Cooldown dictionary to prevent double marking in the current session
const scanCooldown = {}; // { studentDbId: timestamp }
const COOLDOWN_MS = 8000; // 8 seconds lock per student

// Web Audio API context for feedback beeps
let audioCtx = null;

const video = document.getElementById('video');
const canvas = document.getElementById('canvas');
const statusText = document.getElementById('scannerStatus');
const statusDot = document.getElementById('statusDot');
const startBtn = document.getElementById('startCameraBtn');
const stopBtn = document.getElementById('stopCameraBtn');

// Student info HUD fields
const studentCard = document.getElementById('studentInfoCard');
const hudPhoto = document.getElementById('hudPhoto');
const hudName = document.getElementById('hudName');
const hudRoll = document.getElementById('hudRoll');
const hudDept = document.getElementById('hudDept');
const hudTime = document.getElementById('hudTime');
const hudStatus = document.getElementById('hudStatus');

// Load models and descriptors on page load
document.addEventListener('DOMContentLoaded', async function() {
    showToast('Initializing scanner, please wait...', 'info');
    updateStatus('Loading face-api models...', 'warning');

    try {
        // 1. Load weights
        await faceapi.nets.ssdMobilenetv1.loadFromUri('public/models');
        await faceapi.nets.faceLandmark68Net.loadFromUri('public/models');
        await faceapi.nets.faceRecognitionNet.loadFromUri('public/models');
        
        updateStatus('Loading enrolled student descriptors...', 'warning');
        
        // 2. Fetch descriptors from DB
        const response = await fetch('api/face-registration.php?action=get-all');
        const result = await response.json();
        
        if (result.success && result.data.length > 0) {
            studentDescriptors = result.data;
            
            // 3. Initialize Face Matcher
            initFaceMatcher();
            isModelsLoaded = true;
            updateStatus('System ready. Start camera to scan.', 'info');
            showToast('All facial profiles and models loaded successfully.', 'success');
            if (startBtn) startBtn.removeAttribute('disabled');
        } else {
            updateStatus('No face profiles enrolled yet.', 'danger');
            showToast('No student faces found in database. Enroll faces first!', 'warning');
            isModelsLoaded = true; // Still allow startup, but matcher is empty
            if (startBtn) startBtn.removeAttribute('disabled');
        }
    } catch (error) {
        console.error('Initialization error:', error);
        updateStatus('System initialization failed: ' + error.message, 'danger');
        showToast('Failed to initialize attendance scanner: ' + error.message, 'danger');
    }
    
    // Bind listeners
    if (startBtn) startBtn.addEventListener('click', startScanner);
    if (stopBtn) stopBtn.addEventListener('click', stopScanner);
});

/**
 * Initialize FaceMatcher with database data
 */
function initFaceMatcher() {
    // Group multiple descriptors per student
    const labeledDescriptorsMap = {}; // { studentDbId: [Float32Array] }
    studentInfoMap = {}; // Reset and populate global map
    
    studentDescriptors.forEach(item => {
        const id = item.student_db_id.toString();
        
        if (!labeledDescriptorsMap[id]) {
            labeledDescriptorsMap[id] = [];
            studentInfoMap[id] = {
                name: item.student_name,
                roll: item.roll_number
            };
        }
        
        // Ensure descriptor is a Float32Array
        labeledDescriptorsMap[id].push(new Float32Array(item.descriptor));
    });
    
    const labeledDescriptors = [];
    Object.keys(labeledDescriptorsMap).forEach(id => {
        labeledDescriptors.push(
            new faceapi.LabeledFaceDescriptors(id, labeledDescriptorsMap[id])
        );
    });
    
    // 0.6 is the default distance threshold. Lower is stricter.
    faceMatcher = new faceapi.FaceMatcher(labeledDescriptors, 0.6);
}

/**
 * Sound generation utility
 */
function playBeep(type = 'success') {
    try {
        if (!audioCtx) {
            audioCtx = new (window.AudioContext || window.webkitAudioContext)();
        }
        
        if (audioCtx.state === 'suspended') {
            audioCtx.resume();
        }
        
        const osc = audioCtx.createOscillator();
        const gain = audioCtx.createGain();
        
        osc.connect(gain);
        gain.connect(audioCtx.destination);
        
        if (type === 'success') {
            // High-pitch success beep
            osc.frequency.setValueAtTime(880, audioCtx.currentTime); // A5
            gain.gain.setValueAtTime(0.12, audioCtx.currentTime);
            osc.start();
            osc.stop(audioCtx.currentTime + 0.15);
        } else if (type === 'duplicate') {
            // Two rapid lower beeps
            osc.frequency.setValueAtTime(380, audioCtx.currentTime);
            gain.gain.setValueAtTime(0.08, audioCtx.currentTime);
            osc.start();
            osc.stop(audioCtx.currentTime + 0.08);
            
            setTimeout(() => {
                const osc2 = audioCtx.createOscillator();
                const gain2 = audioCtx.createGain();
                osc2.connect(gain2);
                gain2.connect(audioCtx.destination);
                osc2.frequency.setValueAtTime(380, audioCtx.currentTime);
                gain2.gain.setValueAtTime(0.08, audioCtx.currentTime);
                osc2.start();
                osc2.stop(audioCtx.currentTime + 0.08);
            }, 120);
        } else if (type === 'unknown') {
            // Short low buzz
            osc.frequency.setValueAtTime(150, audioCtx.currentTime);
            gain.gain.setValueAtTime(0.1, audioCtx.currentTime);
            osc.start();
            osc.stop(audioCtx.currentTime + 0.2);
        }
    } catch (e) {
        console.warn('Web Audio API not supported or user gesture missing:', e);
    }
}

/**
 * Start camera feed and process recognition loops
 */
async function startScanner() {
    if (!isModelsLoaded) return;
    
    updateStatus('Initializing webcam feed...', 'warning');
    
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
        
        const viewport = document.querySelector('.scanner-viewport');
        viewport.className = 'scanner-viewport scanning';
        
        updateStatus('Webcam active. Scanning faces...', 'success');
        statusDot.classList.add('active');
        
        if (startBtn) startBtn.setAttribute('disabled', 'true');
        if (stopBtn) stopBtn.removeAttribute('disabled');
        
        // Wait for video metadata to load so dimensions align
        video.onloadedmetadata = () => {
            // Setup canvas overlays
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            
            // Launch detection loop
            startLoop();
        };
        
    } catch (error) {
        console.error('Camera startup failed:', error);
        updateStatus('Webcam access failed.', 'danger');
        showToast('Webcam not found or permission blocked.', 'danger');
    }
}

/**
 * Clear scanner animations and camera feed
 */
function stopScanner() {
    if (scanInterval) {
        clearInterval(scanInterval);
        scanInterval = null;
    }
    
    stopWebcam();
    
    const ctx = canvas.getContext('2d');
    ctx.clearRect(0, 0, canvas.width, canvas.height);
    
    updateStatus('Scanner stopped.', 'info');
    if (startBtn) startBtn.removeAttribute('disabled');
    if (stopBtn) stopBtn.setAttribute('disabled', 'true');
}

function stopWebcam() {
    if (videoStream) {
        videoStream.getTracks().forEach(track => track.stop());
        videoStream = null;
    }
    video.srcObject = null;
    
    const viewport = document.querySelector('.scanner-viewport');
    viewport.className = 'scanner-viewport';
    statusDot.classList.remove('active');
}

/**
 * Loop at 150ms intervals to process faces
 */
function startLoop() {
    if (scanInterval) clearInterval(scanInterval);
    
    const displaySize = { width: video.videoWidth, height: video.videoHeight };
    faceapi.matchDimensions(canvas, displaySize);
    
    scanInterval = setInterval(async () => {
        if (isProcessing || !videoStream) return;
        
        isProcessing = true;
        
        const detections = await faceapi.detectAllFaces(video)
            .withFaceLandmarks()
            .withFaceDescriptors();
            
        const resizedDetections = faceapi.resizeResults(detections, displaySize);
        
        // Clear canvas
        const ctx = canvas.getContext('2d');
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        
        // Draw custom face meshes and frame boxes
        if (resizedDetections.length > 0) {
            resizedDetections.forEach(det => {
                if (det.landmarks) {
                    drawFaceMesh(ctx, det.landmarks);
                }
            });
        }
        
        if (faceMatcher && resizedDetections.length > 0) {
            for (let i = 0; i < resizedDetections.length; i++) {
                const detection = resizedDetections[i];
                const descriptor = detection.descriptor;
                const box = detection.detection.box;
                
                const bestMatch = faceMatcher.findBestMatch(descriptor);
                const studentDbIdStr = bestMatch.label;
                const distance = bestMatch.distance;
                
                let drawColor = '#ef4444'; // Red for unknown
                let label = 'Unknown';
                let confidencePercent = Math.round((1 - distance) * 100);
                
                if (studentDbIdStr !== 'unknown') {
                    // Match found
                    const studentDbId = parseInt(studentDbIdStr);
                    const isCooldown = checkCooldown(studentDbId);
                    const studentInfo = studentInfoMap[studentDbIdStr];
                    const studentName = studentInfo ? studentInfo.name : 'Student';
                    
                    label = studentName; // Show actual student name
                    drawColor = '#22c55e'; // Green during validation
                    
                    if (!isCooldown) {
                        // Mark present!
                        triggerMarkAttendance(studentDbId, distance);
                    } else {
                        label = `✓ ${studentName}`; // Checkmark when already logged
                        drawColor = '#10b981'; // Brighter green for cooldown (already verified)
                    }
                }
                
                // Draw custom box overlay
                ctx.strokeStyle = drawColor;
                ctx.lineWidth = 3;
                ctx.shadowColor = drawColor;
                ctx.shadowBlur = 8;
                ctx.strokeRect(box.x, box.y, box.width, box.height);
                
                // Reset shadow for text
                ctx.shadowBlur = 0;
                
                // Draw label box
                ctx.fillStyle = drawColor;
                ctx.fillRect(box.x, box.y - 25, box.width, 25);
                
                ctx.fillStyle = '#ffffff';
                ctx.font = 'bold 12px sans-serif';
                ctx.fillText(`${label} (${confidencePercent}%)`, box.x + 8, box.y - 8);
            }
        }
        
        isProcessing = false;
    }, 200);
}

/**
 * Check if student database ID is locked in cooldown
 */
function checkCooldown(studentDbId) {
    const now = Date.now();
    if (scanCooldown[studentDbId] && (now - scanCooldown[studentDbId] < COOLDOWN_MS)) {
        return true;
    }
    return false;
}

/**
 * POST request to register attendance in database
 */
async function triggerMarkAttendance(studentDbId, distance) {
    // Set immediate temporary local lock to prevent double sending before API responds
    scanCooldown[studentDbId] = Date.now();
    
    const confidence = (1 - distance).toFixed(4);
    
    try {
        const response = await fetch('api/attendance.php?action=mark', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: JSON.stringify({
                student_id: studentDbId,
                confidence: confidence
            })
        });
        
        const result = await response.json();
        const viewport = document.querySelector('.scanner-viewport');
        
        if (result.success) {
            // Success feed
            playBeep('success');
            viewport.className = 'scanner-viewport scanning scan-success';
            setTimeout(() => viewport.className = 'scanner-viewport scanning', 1500);
            
            showToast(`Present: ${result.student_name}!`, 'success');
            updateHUD(result);
            
            // Dispatch dynamic event to reload activity logs in dashboard if viewing
            document.dispatchEvent(new CustomEvent('attendanceLogged'));
        } else {
            if (result.message === 'Duplicate checked-in.') {
                // Already marked today
                playBeep('duplicate');
                viewport.className = 'scanner-viewport scanning scan-duplicate';
                setTimeout(() => viewport.className = 'scanner-viewport scanning', 1500);
                
                showToast(`${result.student_name}: Already checked in today.`, 'warning');
                
                // Render HUD as checkin exist
                updateHUD({
                    student_name: result.student_name,
                    roll_number: result.roll_number,
                    department: 'Verified Checkin',
                    photo: 'uploads/profiles/default.png',
                    time: 'Today',
                    status: 'Duplicate Checked'
                });
            } else {
                // Reset cooldown on absolute failure
                delete scanCooldown[studentDbId];
            }
        }
    } catch (e) {
        console.error('Error posting attendance:', e);
        delete scanCooldown[studentDbId]; // Reset cooldown
    }
}

/**
 * Update the info panel on the side of the scanner kiosk
 */
function updateHUD(data) {
    if (!studentCard) return;
    
    // Smooth opacity fade + card entrance
    studentCard.style.opacity = '0.3';
    studentCard.classList.remove('hud-in');
    void studentCard.offsetWidth;
    studentCard.classList.add('hud-in');
    
    setTimeout(() => {
        if (hudPhoto) hudPhoto.src = 'public/' + data.photo;
        if (hudName) hudName.innerText = data.student_name;
        if (hudRoll) hudRoll.innerText = data.roll_number;
        if (hudDept) hudDept.innerText = data.department;
        if (hudTime) hudTime.innerText = data.time;
        if (hudStatus) {
            hudStatus.innerText = data.status;
            if (data.status.toLowerCase() === 'present' || data.status.toLowerCase() === 'manual') {
                hudStatus.className = 'badge-glass badge-glass-present';
            } else if (data.status.toLowerCase() === 'late') {
                hudStatus.className = 'badge-glass badge-glass-late';
            } else {
                hudStatus.className = 'badge-glass badge-glass-manual';
            }
        }
        
        studentCard.style.opacity = '1';
    }, 150);
}

/**
 * Update HUD status text helper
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
 * Draw Delaunay Triangulation and landmark points in bright green style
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
