<?php
/**
 * Face Recognition Live Scanning Terminal View (Kiosk Mode)
 */
?>

<?php
$pageTitle = 'Real-Time Face Scanner';
$pageSubtitle = 'Webcam scanning station. Look directly at the camera to check in.';
?>

<div class="container-fluid p-0">
    <div class="scanner-layout">
        <!-- 1. Camera Viewport Column -->
        <div class="scanner-main">
            <div class="scanner-card">
                <div class="scanner-viewport-wrapper">
                    <div class="scanner-viewport">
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
                            <!-- Top HUD Bar -->
                            <div class="scanner-hud-status">
                                <span class="status-dot" id="statusDot"></span>
                                <span id="scannerStatus">Loading models...</span>
                            </div>
                            
                            <!-- Middle Guideline Bracket -->
                            <div class="scanner-hud-guides"></div>
                        </div>
                        
                        <!-- Neon Sweep Scan Line -->
                        <div class="scanner-scan-line"></div>
                    </div>
                </div>

                <!-- Controlling Actions -->
                <div class="scanner-controls">
                    <button class="btn btn-glass btn-glass-primary" id="startCameraBtn" disabled>
                        <i class="fas fa-play me-1"></i> Start Scanner
                    </button>
                    <button class="btn btn-glass btn-glass-danger" id="stopCameraBtn" disabled>
                        <i class="fas fa-stop me-1"></i> Stop Scanner
                    </button>
                </div>
            </div>
        </div>

        <!-- 2. Verification HUD Column -->
        <div class="scanner-sidebar">
            <!-- Student Verified Card -->
            <div class="glass-card verification-card" id="studentInfoCard">
                <div class="verification-header">
                    <div class="verification-icon">
                        <i class="fas fa-id-card"></i>
                    </div>
                    <div>
                        <h5 class="text-white mb-0">Live Verification</h5>
                        <p class="text-secondary mb-0 small">Scan a face to identify</p>
                    </div>
                </div>
                
                <div class="verification-avatar">
                    <img src="public/uploads/profiles/default.png" alt="Scanned Student Profile" id="hudPhoto" class="rounded-circle border border-secondary p-1 shadow-md" style="width: 120px; height: 120px; object-fit: cover;">
                    <div class="verification-pulse" id="verificationPulse"></div>
                </div>
                
                <h3 class="text-white mt-3 mb-1" id="hudName">Waiting...</h3>
                <p class="text-secondary mb-3" id="hudRoll">-</p>
                
                <div class="verification-divider"></div>
                
                <div class="verification-details">
                    <div class="detail-row">
                        <span class="detail-label"><i class="fas fa-building me-1"></i> Department</span>
                        <span class="detail-value text-white" id="hudDept">-</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label"><i class="fas fa-clock me-1"></i> Scan Time</span>
                        <span class="detail-value text-white" id="hudTime">-</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label"><i class="fas fa-check-circle me-1"></i> Status</span>
                        <span id="hudStatus" class="badge-glass badge-glass-manual">Unverified</span>
                    </div>
                </div>
            </div>

            <!-- Quick Stats Card -->
            <div class="glass-card stats-card mt-3">
                <h6 class="text-white mb-3"><i class="fas fa-chart-line text-primary me-1"></i> Today's Activity</h6>
                <div class="stats-grid">
                    <div class="stat-item">
                        <span class="stat-value text-white" id="statTotal">0</span>
                        <span class="stat-label text-secondary">Total Scans</span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-value text-success" id="statPresent">0</span>
                        <span class="stat-label text-secondary">Present</span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-value text-warning" id="statDuplicate">0</span>
                        <span class="stat-label text-secondary">Duplicates</span>
                    </div>
                </div>
            </div>

            <!-- Scanner Guide Card -->
            <div class="glass-card guide-card mt-3">
                <h6 class="text-white mb-3"><i class="fas fa-info-circle text-info me-1"></i> Scanner Guide</h6>
                <ul class="text-secondary ps-3 mb-0 guide-list">
                    <li><span class="guide-icon"><i class="fas fa-circle"></i></span> Face the camera directly</li>
                    <li><span class="guide-icon"><i class="fas fa-circle"></i></span> Ensure good lighting, no backlight</li>
                    <li><span class="guide-icon"><i class="fas fa-circle"></i></span> Keep still during scan</li>
                    <li><span class="guide-icon"><i class="fas fa-circle"></i></span> 8s lockout after each scan</li>
                    <li><span class="guide-icon"><i class="fas fa-circle"></i></span> Audio confirms check-in</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<!-- Load Scanner Recognition Controller -->
<script src="public/js/face-recognition.js"></script>
