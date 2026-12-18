<?php
/**
 * Daily Attendance Roster and Manual Adjustments View
 */

require_once __DIR__ . '/../../models/Attendance.php';
require_once __DIR__ . '/../../models/Department.php';
require_once __DIR__ . '/../../models/Student.php';

$attendanceModel = new Attendance($pdo);
$deptModel = new Department($pdo);
$studentModel = new Student($pdo);

// 1. Fetch parameters
$date = $_GET['date'] ?? date('Y-m-d');
$search = $_GET['search'] ?? '';
$deptId = $_GET['department_id'] ?? '';
$year = $_GET['year'] ?? '';

$filters = [
    'search' => $search,
    'department_id' => $deptId,
    'year' => $year
];

// 2. Fetch data lists
$records = $attendanceModel->getDailyAttendance($date, $filters);
$departments = $deptModel->getAll();

$pageTitle = 'Daily Attendance Logs';
$pageSubtitle = 'Review logs for ' . date('l, d F Y', strtotime($date)) . '. Perform overrides if necessary.';
?>

<div class="container-fluid p-0 animate-fade-in">
    <!-- Filters Section -->
    <div class="glass-card mb-4 py-3">
        <form method="GET" action="index.php" class="row g-3 align-items-end">
            <input type="hidden" name="view" value="attendance">
            
            <div class="col-md-3">
                <label class="form-label-glass" for="date">Session Date</label>
                <input type="date" class="form-control-glass" id="date" name="date" value="<?= escape($date) ?>">
            </div>

            <div class="col-md-3">
                <label class="form-label-glass" for="search">Search Student</label>
                <div class="position-relative">
                    <span class="position-absolute top-50 start-0 translate-middle-y ps-3 text-secondary" style="font-size:13px;"><i class="fas fa-search"></i></span>
                    <input type="text" class="form-control-glass ps-5" id="search" name="search" placeholder="Name or ID..." value="<?= escape($search) ?>">
                </div>
            </div>
            
            <div class="col-md-2">
                <label class="form-label-glass" for="department_id">Department</label>
                <select class="form-control-glass" id="department_id" name="department_id">
                    <option value="">All Depts</option>
                    <?php foreach ($departments as $dept): ?>
                        <option value="<?= $dept['id'] ?>" <?= ($deptId == $dept['id']) ? 'selected' : '' ?>><?= escape($dept['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="col-md-2">
                <label class="form-label-glass" for="year">Year</label>
                <select class="form-control-glass" id="year" name="year">
                    <option value="">All Years</option>
                    <option value="1st Year" <?= ($year === '1st Year') ? 'selected' : '' ?>>1st Year</option>
                    <option value="2nd Year" <?= ($year === '2nd Year') ? 'selected' : '' ?>>2nd Year</option>
                    <option value="3rd Year" <?= ($year === '3rd Year') ? 'selected' : '' ?>>3rd Year</option>
                    <option value="4th Year" <?= ($year === '4th Year') ? 'selected' : '' ?>>4th Year</option>
                    <option value="M.Sc 1st Year" <?= ($year === 'M.Sc 1st Year') ? 'selected' : '' ?>>M.Sc 1st Year</option>
                    <option value="M.Sc 2nd Year" <?= ($year === 'M.Sc 2nd Year') ? 'selected' : '' ?>>M.Sc 2nd Year</option>
                </select>
            </div>
            
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-glass btn-glass-primary w-100 justify-content-center">
                    Filter
                </button>
                <a href="index.php?view=attendance" class="btn btn-glass btn-glass-secondary" title="Reset filters">
                    <i class="fas fa-undo"></i>
                </a>
            </div>
        </form>
    </div>

    <!-- Attendance Roster list -->
    <div class="glass-card">
        <div class="glass-table-container">
            <table class="table-glass">
                <thead>
                    <tr>
                        <th style="width: 80px;">Photo</th>
                        <th>Student ID</th>
                        <th>Student Name</th>
                        <th>Department</th>
                        <th>Check-in Time</th>
                        <th>Match Score</th>
                        <th>Method</th>
                        <th>Status</th>
                        <th style="text-align: right; width: 120px;">Override</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($records)): ?>
                        <tr>
                            <td colspan="9" class="text-center text-secondary py-5">
                                <i class="fas fa-calendar-times d-block mb-2 style-2" style="font-size: 28px;"></i>
                                No active students registered or matched filters.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($records as $row): 
                            $photoUrl = !empty($row['photo']) ? 'public/' . $row['photo'] : 'public/uploads/profiles/default.png';
                            $status = $row['status'] ?: 'absent';
                        ?>
                            <tr>
                                <td>
                                    <img src="<?= $photoUrl ?>" alt="Profile" class="rounded shadow-sm border border-secondary" style="width:38px; height:38px; object-fit:cover;">
                                </td>
                                <td class="font-weight-bold text-white"><?= escape($row['roll_number']) ?></td>
                                <td>
                                    <div>
                                        <span><?= escape($row['student_name']) ?></span>
                                        <div class="text-muted" style="font-size:11px;"><?= escape($row['year']) ?></div>
                                    </div>
                                </td>
                                <td><?= escape($row['department_name']) ?></td>
                                <td><?= $row['attendance_time'] ? date('h:i A', strtotime($row['attendance_time'])) : '-' ?></td>
                                <td>
                                    <?php if ($row['confidence']): ?>
                                        <span class="text-info font-weight-bold"><?= round($row['confidence'] * 100) ?>%</span>
                                    <?php else: ?>
                                        <span class="text-secondary">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="text-secondary" style="font-size:12px;">
                                        <?php 
                                        if (!$row['status']) echo '-';
                                        elseif ($row['marked_by'] === 'system') echo 'Scanner';
                                        else echo 'Admin Override';
                                        ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge-glass badge-glass-<?= strtolower($status) ?>">
                                        <?= ucfirst($status) ?>
                                    </span>
                                </td>
                                <td style="text-align: right;">
                                    <!-- Manual Correction Button -->
                                    <button class="btn btn-sm btn-glass btn-glass-secondary" onclick="openManualCorrectionModal(<?= $row['student_db_id'] ?>, '<?= escape($row['student_name']) ?>', '<?= escape($row['roll_number']) ?>', '<?= $status ?>', '<?= escape($row['remarks'] ?? '') ?>')">
                                        <i class="fas fa-edit"></i> Adjust
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ==========================================================================
   Manual Correction Bootstrap Modal (Glassmorphic)
   ========================================================================== -->
<div class="modal fade" id="manualCorrectionModal" tabindex="-1" aria-labelledby="manualCorrectionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content glass-card p-0" style="border: 1px solid var(--border-color); background: var(--bg-secondary);">
            <div class="modal-header border-bottom-0 pb-0" style="padding: 24px 24px 10px;">
                <h5 class="modal-title text-white" id="manualCorrectionModalLabel" style="font-family: 'Outfit';">Adjust Attendance Log</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <form id="manualCorrectionForm">
                <div class="modal-body" style="padding: 10px 24px 24px;">
                    <!-- CSRF -->
                    <input type="hidden" name="csrf_token" value="<?= get_csrf_token() ?>">
                    <!-- Student details tracker -->
                    <input type="hidden" id="modalStudentId" name="student_id">
                    <input type="hidden" name="attendance_date" value="<?= escape($date) ?>">

                    <!-- Info displays -->
                    <div class="p-3 mb-3 rounded" style="background: rgba(0,0,0,0.15);">
                        <p class="m-0 text-white font-weight-bold" id="modalStudentName">-</p>
                        <small class="text-secondary" id="modalStudentRoll">-</small>
                        <span class="float-end text-secondary" style="font-size:12px;"><i class="fas fa-calendar me-1"></i><?= escape($date) ?></span>
                    </div>

                    <!-- Status Selection -->
                    <div class="mb-3">
                        <label class="form-label-glass" for="modalStatus">Attendance Status</label>
                        <select class="form-control-glass" id="modalStatus" name="status" required>
                            <option value="present">Present (Normal checkin)</option>
                            <option value="late">Late checkin</option>
                            <option value="absent">Absent</option>
                            <option value="manual">Manual override (Special presence)</option>
                        </select>
                    </div>

                    <!-- Remarks Text -->
                    <div class="mb-2">
                        <label class="form-label-glass" for="modalRemarks">Override Remarks / Reason</label>
                        <textarea class="form-control-glass" id="modalRemarks" name="remarks" rows="3" placeholder="Enter reason (e.g. sick leave, duty, camera glitch...)"></textarea>
                    </div>
                </div>

                <div class="modal-footer border-top-0 pt-0" style="padding: 0 24px 24px;">
                    <button type="submit" class="btn btn-glass btn-glass-primary w-100 justify-content-center" id="saveAdjustmentBtn">
                        Save Adjustments
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
let bootstrapModalInstance = null;

function openManualCorrectionModal(dbId, name, roll, currentStatus, remarks) {
    document.getElementById('modalStudentId').value = dbId;
    document.getElementById('modalStudentName').innerText = name;
    document.getElementById('modalStudentRoll').innerText = "Roll: " + roll;
    document.getElementById('modalRemarks').value = remarks;
    
    // Select current status
    const statusSelect = document.getElementById('modalStatus');
    statusSelect.value = currentStatus;
    
    // Show Modal
    const modalEl = document.getElementById('manualCorrectionModal');
    if (!bootstrapModalInstance) {
        bootstrapModalInstance = new bootstrap.Modal(modalEl);
    }
    bootstrapModalInstance.show();
}

document.getElementById('manualCorrectionForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const saveBtn = document.getElementById('saveAdjustmentBtn');
    saveBtn.setAttribute('disabled', 'true');
    saveBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
    
    const formData = new FormData(this);
    
    try {
        const response = await fetch('api/attendance.php?action=manual', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            showToast(result.message, 'success');
            // Hide modal
            if (bootstrapModalInstance) {
                bootstrapModalInstance.hide();
            }
            // Reload page to show modifications
            setTimeout(() => {
                window.location.reload();
            }, 800);
        } else {
            showToast(result.message || 'Failed to adjust log.', 'danger');
            saveBtn.removeAttribute('disabled');
            saveBtn.innerHTML = 'Save Adjustments';
        }
    } catch(err) {
        console.error(err);
        showToast('Network error while overriding log.', 'danger');
        saveBtn.removeAttribute('disabled');
        saveBtn.innerHTML = 'Save Adjustments';
    }
});
</script>
