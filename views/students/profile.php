<?php
/**
 * Student Profile Card & Analytics View
 */

require_once __DIR__ . '/../../models/Student.php';
require_once __DIR__ . '/../../models/Attendance.php';

$studentModel = new Student($pdo);
$attendanceModel = new Attendance($pdo);

$id = (int)($_GET['id'] ?? 0);
$student = $studentModel->getById($id);

if (!$student) {
    echo '<div class="alert alert-danger">Student not found!</div>';
    return;
}

// 1. Fetch Attendance Logs for this Student
$logs = $attendanceModel->getStudentAttendanceLogs($student['id']);

// 3. Calculate Stats
$totalClasses = count($logs);
$presentCount = 0;
$lateCount = 0;
$absentCount = 0;

foreach ($logs as $log) {
    if ($log['status'] === 'present' || $log['status'] === 'manual') {
        $presentCount++;
    } elseif ($log['status'] === 'late') {
        $lateCount++;
    } elseif ($log['status'] === 'absent') {
        $absentCount++;
    }
}

// Combined present rate (present + late counts)
$attendedCount = $presentCount + $lateCount;
$attendanceRate = $totalClasses > 0 ? round(($attendedCount / $totalClasses) * 100, 1) : 0;
$photoUrl = !empty($student['photo']) ? 'public/' . $student['photo'] : 'public/uploads/profiles/default.png';
$pageTitle = 'Student Profile';
$pageSubtitle = 'View student details and attendance history.';
?>

<div class="container-fluid p-0">
    <!-- Core Grid -->
    <div class="row">
        <!-- 1. Left Column: Student details Card & Biometrics -->
        <div class="col-lg-4 mb-4">
            <!-- Details Card -->
            <div class="glass-card text-center mb-4">
                <img src="<?= $photoUrl ?>" alt="Student Photo" class="rounded-circle border border-primary p-1 shadow-md mb-3" style="width:130px; height:130px; object-fit:cover;">
                <h3 class="text-white"><?= escape($student['name']) ?></h3>
                <p class="text-secondary" style="font-size: 13px;"><?= escape($student['student_id']) ?></p>
                <span class="badge-glass badge-glass-present mb-3"><?= escape($student['year']) ?></span>
                
                <div class="text-start mt-3" style="font-size:13px;">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-secondary">Department:</span>
                        <span class="text-white font-weight-bold"><?= escape($student['department_name']) ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-secondary">Email:</span>
                        <span class="text-white"><?= escape($student['email'] ?: '-') ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-secondary">Phone:</span>
                        <span class="text-white"><?= escape($student['phone'] ?: '-') ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-secondary">Status:</span>
                        <span class="text-success" style="text-transform: capitalize; font-weight:600;"><i class="fas fa-circle me-1" style="font-size:9px;"></i><?= escape($student['status']) ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. Right Column: Attendance Analytics & Logs -->
        <div class="col-lg-8">
            <!-- Analytics Cards -->
            <div class="row mb-4">
                <div class="col-md-3 col-6 mb-3 mb-md-0">
                    <div class="glass-card text-center p-3">
                        <p class="text-secondary mb-1" style="font-size: 11px; text-transform: uppercase;">Presence Rate</p>
                        <h4 class="text-info font-weight-bold m-0"><?= $attendanceRate ?>%</h4>
                    </div>
                </div>
                <div class="col-md-3 col-6 mb-3 mb-md-0">
                    <div class="glass-card text-center p-3">
                        <p class="text-secondary mb-1" style="font-size: 11px; text-transform: uppercase;">Present</p>
                        <h4 class="text-success font-weight-bold m-0"><?= $presentCount ?></h4>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="glass-card text-center p-3">
                        <p class="text-secondary mb-1" style="font-size: 11px; text-transform: uppercase;">Late</p>
                        <h4 class="text-warning font-weight-bold m-0"><?= $lateCount ?></h4>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="glass-card text-center p-3">
                        <p class="text-secondary mb-1" style="font-size: 11px; text-transform: uppercase;">Absent</p>
                        <h4 class="text-danger font-weight-bold m-0"><?= $absentCount ?></h4>
                    </div>
                </div>
            </div>

            <!-- Attendance Logs List -->
            <div class="glass-card">
                <h5 class="text-white mb-3">Attendance History</h5>
                
                <div class="glass-table-container" style="max-height: 400px; overflow-y: auto;">
                    <table class="table-glass">
                        <thead>
                            <tr>
                                <th>Session Date</th>
                                <th>Checkin Time</th>
                                <th>Scan Score</th>
                                <th>Method</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($logs)): ?>
                                <tr>
                                    <td colspan="5" class="text-center text-secondary py-5">This student has no attendance sessions recorded.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($logs as $log): ?>
                                    <tr>
                                        <td class="font-weight-bold text-white"><?= date('l, d M Y', strtotime($log['attendance_date'])) ?></td>
                                        <td><?= date('h:i A', strtotime($log['attendance_time'])) ?></td>
                                        <td>
                                            <?php if ($log['confidence']): ?>
                                                <span class="text-info font-weight-bold"><?= round($log['confidence'] * 100) ?>%</span>
                                            <?php else: ?>
                                                <span class="text-secondary">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="text-secondary" style="font-size:12px;">
                                                <?= ($log['marked_by'] === 'system') ? 'Face Scanner' : 'Admin Override' ?>
                                            </span>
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
    </div>
</div>
