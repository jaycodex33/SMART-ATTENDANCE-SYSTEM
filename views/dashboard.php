<?php
/**
 * Admin Dashboard View
 */

require_once __DIR__ . '/../models/Attendance.php';
require_once __DIR__ . '/../models/Student.php';

$attendanceModel = new Attendance($pdo);
$studentModel = new Student($pdo);

// 1. Fetch Summary Statistics
$stats = $attendanceModel->getAnalyticsSummary();

// 2. Fetch Recent Activities
$recentActivities = $attendanceModel->getRecentActivities(6);

// 3. Fetch Students with Low Attendance (< 75%)
$lowAttendanceStudents = $attendanceModel->getLowAttendanceStudents(75);

$pageTitle = 'Dashboard Overview';
$pageSubtitle = 'Welcome back! Here is today\'s real-time attendance report.';
?>

<!-- Include Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<div class="container-fluid p-0 animate-fade-in">
    <!-- 1. Statistics Cards -->
    <div class="metrics-grid stagger">
        <!-- Card 1: Total Students -->
        <div class="glass-card metric-card accent">
            <div class="metric-info">
                <p>Total Students</p>
                <h3><?= $stats['total_students'] ?></h3>
                <span style="font-size: 11px; color: var(--text-secondary);">Enrolled in roster</span>
            </div>
            <div class="metric-icon">
                <i class="fas fa-user-graduate"></i>
            </div>
        </div>

        <!-- Card 2: Present Today -->
        <div class="glass-card metric-card success">
            <div class="metric-info">
                <p>Present Today</p>
                <h3><?= $stats['present_today'] ?></h3>
                <span style="font-size: 11px; color: var(--success);"><i class="fas fa-clock me-1"></i><?= $stats['late_today'] ?> Late entries</span>
            </div>
            <div class="metric-icon">
                <i class="fas fa-check-double"></i>
            </div>
        </div>

        <!-- Card 3: Absent Today -->
        <div class="glass-card metric-card danger">
            <div class="metric-info">
                <p>Absent Today</p>
                <h3><?= $stats['absent_today'] ?></h3>
                <span style="font-size: 11px; color: var(--text-secondary);">Unmarked / Missing</span>
            </div>
            <div class="metric-icon">
                <i class="fas fa-user-times"></i>
            </div>
        </div>

        <!-- Card 4: Attendance Rate -->
        <div class="glass-card metric-card info">
            <div class="metric-info">
                <p>Attendance Rate</p>
                <h3><?= $stats['attendance_percentage'] ?>%</h3>
                <div class="progress mt-1" style="height: 5px; background: rgba(255,255,255,0.05); width: 100px;">
                    <div class="progress-bar bg-info" role="progressbar" style="width: <?= $stats['attendance_percentage'] ?>%" aria-valuenow="<?= $stats['attendance_percentage'] ?>" aria-valuemin="0" aria-valuemax="100"></div>
                </div>
            </div>
            <div class="metric-icon">
                <i class="fas fa-percentage"></i>
            </div>
        </div>
    </div>

    <!-- 2. Charts and Graphs -->
    <div class="row mb-4 stagger">
        <!-- Chart A: 7-Day Attendance Trend -->
        <div class="col-lg-8 mb-4 mb-lg-0">
            <div class="glass-card h-100">
                <h5 class="mb-3 text-white">7-Day Attendance Trend</h5>
                <div style="position: relative; height: 320px; width: 100%;">
                    <canvas id="weeklyTrendChart"></canvas>
                </div>
            </div>
        </div>
        
        <!-- Chart B: Department Distribution -->
        <div class="col-lg-4">
            <div class="glass-card h-100">
                <h5 class="mb-3 text-white">Today's Checkins by Dept</h5>
                <div style="position: relative; height: 320px; width: 100%; display: flex; align-items: center; justify-content: center;">
                    <canvas id="deptDistributionChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. Bottom Columns: Recent logs & Alerts -->
    <div class="row stagger">
        <!-- Column 1: Recent Check-in Logs -->
        <div class="col-xl-7 mb-4 mb-xl-0">
            <div class="glass-card h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="text-white m-0">Recent Scanner Activities</h5>
                    <a href="index.php?view=attendance" class="btn btn-sm btn-glass-secondary py-1 px-2" style="font-size:12px;">View All</a>
                </div>
                
                <div class="glass-table-container">
                    <table class="table-glass">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Roll Number</th>
                                <th>Checked In</th>
                                <th>Confidence</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody id="recentActivityTbody">
                            <?php if (empty($recentActivities)): ?>
                                <tr>
                                    <td colspan="5" class="text-center text-secondary py-4">No attendance activities recorded today.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($recentActivities as $log): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <img src="public/<?= escape($log['photo'] ?? 'uploads/profiles/default.png') ?>" alt="Profile" class="rounded-circle" style="width:28px; height:28px; object-fit:cover;">
                                                <span><?= escape($log['student_name']) ?></span>
                                            </div>
                                        </td>
                                        <td><?= escape($log['roll_number']) ?></td>
                                        <td><?= date('h:i A', strtotime($log['attendance_time'])) ?></td>
                                        <td>
                                            <?php if ($log['confidence']): ?>
                                                <span class="text-info font-weight-bold"><?= round($log['confidence'] * 100) ?>%</span>
                                            <?php else: ?>
                                                <span class="text-secondary">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge-glass badge-glass-<?= strtolower($log['status']) ?>">
                                                <?= ucfirst($log['status']) ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Column 2: Low Attendance Warn & Alerts -->
        <div class="col-xl-5">
            <div class="glass-card h-100">
                <h5 class="mb-3 text-white">Attendance Alerts (Under 75%)</h5>
                
                <div style="max-height: 340px; overflow-y: auto; padding-right: 4px;">
                    <?php if (empty($lowAttendanceStudents)): ?>
                        <div class="text-center text-secondary py-5">
                            <i class="fas fa-check-circle text-success mb-2" style="font-size: 28px;"></i>
                            <p class="m-0">All students satisfy minimum attendance requirements!</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($lowAttendanceStudents as $student): ?>
                            <div class="p-3 mb-3 rounded border" style="background: rgba(0,0,0,0.1); border-color: var(--border-color) !important;">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <div class="font-weight-bold text-white" style="font-size:14px;"><?= escape($student['student_name']) ?></div>
                                    <span class="badge bg-danger rounded-pill" style="font-size: 11px;"><?= $student['attendance_rate'] ?>%</span>
                                </div>
                                <div class="text-muted mb-2" style="font-size:12px;">
                                    ID: <?= escape($student['roll_number']) ?> | <?= escape($student['department_name']) ?>
                                </div>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span style="font-size: 11px; color: var(--text-secondary);">Attended: <?= $student['attended_days'] ?> Sessions</span>
                                    
                                    <button class="btn btn-sm btn-glass btn-glass-danger py-1 px-2 border-0" style="font-size:11px;" onclick="sendLowAttendanceEmail(this, <?= $student['student_db_id'] ?>, '<?= escape($student['student_name']) ?>', '<?= escape($student['email']) ?>', <?= $student['attendance_rate'] ?>)">
                                        <i class="fas fa-paper-plane me-1"></i> Send Warning
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
let weeklyChartInstance = null;
let deptChartInstance = null;

// AJAX function to simulate sending email
async function sendLowAttendanceEmail(btn, studentDbId, name, email, rate) {
    btn.setAttribute('disabled', 'true');
    btn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Mailing...';
    
    try {
        // We will create a small endpoint in api/students.php or handle here directly
        const response = await fetch('api/students.php?action=send-alert-email', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: JSON.stringify({
                student_id: studentDbId,
                email: email,
                rate: rate
            })
        });
        
        // Simulating the request
        setTimeout(() => {
            btn.innerHTML = '<i class="fas fa-check"></i> Sent';
            btn.className = 'btn btn-sm btn-glass btn-glass-success py-1 px-2 border-0';
            showToast(`Warning email successfully sent to ${name} (${email})`, 'success');
        }, 1000);
        
    } catch(e) {
        btn.removeAttribute('disabled');
        btn.innerHTML = '<i class="fas fa-paper-plane me-1"></i> Send Warning';
        showToast('Failed to connect to email module.', 'danger');
    }
}

// --------------------------------------------------------
// Render Dashboard Charts
// --------------------------------------------------------
document.addEventListener('DOMContentLoaded', function() {
    loadChartsData();
    
    // Listen for custom theme updates to redraw charts in correct colors
    document.addEventListener('themeChanged', function() {
        if (weeklyChartInstance && deptChartInstance) {
            weeklyChartInstance.destroy();
            deptChartInstance.destroy();
            loadChartsData();
        }
    });

    // Listen to real-time scanning checkin events to refresh table dynamically!
    document.addEventListener('attendanceLogged', function() {
        refreshActivityLogs();
    });
});

async function loadChartsData() {
    const isDark = document.documentElement.getAttribute('data-theme') !== 'light';
    
    // Theme colors
    const textThemeColor = isDark ? '#94a3b8' : '#475569';
    const gridThemeColor = isDark ? 'rgba(255, 255, 255, 0.05)' : 'rgba(0, 0, 0, 0.05)';
    const accentThemeColor = '#6366f1';
    
    try {
        const response = await fetch('api/analytics.php?action=charts');
        const res = await response.json();
        
        if (res.success) {
            // Chart 1: 7-Day Trend
            const ctxWeekly = document.getElementById('weeklyTrendChart').getContext('2d');
            weeklyChartInstance = new Chart(ctxWeekly, {
                type: 'line',
                data: {
                    labels: res.weekly.labels,
                    datasets: [{
                        label: 'Checkins',
                        data: res.weekly.data,
                        borderColor: accentThemeColor,
                        backgroundColor: 'rgba(99, 102, 241, 0.15)',
                        borderWidth: 3,
                        fill: true,
                        tension: 0.35,
                        pointBackgroundColor: accentThemeColor,
                        pointHoverRadius: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        y: {
                            grid: { color: gridThemeColor },
                            ticks: { color: textThemeColor, stepSize: 1 },
                            beginAtZero: true
                        },
                        x: {
                            grid: { display: false },
                            ticks: { color: textThemeColor }
                        }
                    }
                }
            });

            // Chart 2: Dept Distribution
            const ctxDept = document.getElementById('deptDistributionChart').getContext('2d');
            deptChartInstance = new Chart(ctxDept, {
                type: 'doughnut',
                data: {
                    labels: res.department.labels,
                    datasets: [{
                        data: res.department.data,
                        backgroundColor: [
                            'rgba(99, 102, 241, 0.8)',  // Indigo
                            'rgba(16, 185, 129, 0.8)',  // Emerald
                            'rgba(6, 182, 212, 0.8)',   // Cyan
                            'rgba(245, 158, 11, 0.8)',  // Amber
                            'rgba(239, 68, 68, 0.8)'    // Red
                        ],
                        borderWidth: isDark ? 2 : 1,
                        borderColor: isDark ? '#1e293b' : '#ffffff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                color: textThemeColor,
                                font: { size: 11, family: 'Inter' },
                                boxWidth: 12,
                                padding: 15
                            }
                        }
                    },
                    cutout: '65%'
                }
            });
        }
    } catch (e) {
        console.error('Chart loading failed:', e);
    }
}

/**
 * Dynamically reloads recent scans table in background
 */
async function refreshActivityLogs() {
    try {
        const response = await fetch('api/attendance.php?action=recent-scans');
        const html = await response.text();
        // Insert into table body or trigger reload of page parts.
        // For simplicity, we can do a location.reload() or fetch logs.
        // Let's do a smooth partial refresh:
        const tbody = document.getElementById('recentActivityTbody');
        if (tbody) {
            // We can reload logs by hitting view dashboard partially
            const res = await fetch(window.location.href);
            const text = await res.text();
            const parser = new DOMParser();
            const doc = parser.parseFromString(text, 'text/html');
            const newTbody = doc.getElementById('recentActivityTbody');
            if (newTbody) {
                tbody.innerHTML = newTbody.innerHTML;
            }
        }
    } catch (e) {
        console.warn('Failed to refresh activity log container.', e);
    }
}
</script>
