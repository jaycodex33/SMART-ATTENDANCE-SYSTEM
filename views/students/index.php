<?php
/**
 * Student Details/Roster View
 */

require_once __DIR__ . '/../../models/Student.php';
require_once __DIR__ . '/../../models/Department.php';

$studentModel = new Student($pdo);
$deptModel = new Department($pdo);

// 1. Fetch search filters
$search = $_GET['search'] ?? '';
$deptId = $_GET['department_id'] ?? '';
$year = $_GET['year'] ?? '';

$filters = [
    'search' => $search,
    'department_id' => $deptId,
    'year' => $year
];

// 2. Fetch lists
$students = $studentModel->getAll($filters);
$departments = $deptModel->getAll();

$pageTitle = 'Student Details';
$pageSubtitle = 'Manage student accounts and profile photos for face attendance.';
?>

<div class="container-fluid p-0">
    <!-- Filters Section -->
    <div class="glass-card mb-4 py-3">
        <form method="GET" action="index.php" class="row g-3 align-items-end">
            <!-- Keep router params -->
            <input type="hidden" name="view" value="students">
            
            <div class="col-md-4">
                <label class="form-label-glass" for="search">Search Student</label>
                <div class="position-relative">
                    <span class="position-absolute top-50 start-0 translate-middle-y ps-3 text-secondary" style="font-size:13px;"><i class="fas fa-search"></i></span>
                    <input type="text" class="form-control-glass ps-5" id="search" name="search" placeholder="Search by name, ID or email..." value="<?= escape($search) ?>">
                </div>
            </div>
            
            <div class="col-md-3">
                <label class="form-label-glass" for="department_id">Department</label>
                <select class="form-control-glass" id="department_id" name="department_id">
                    <option value="">All Departments</option>
                    <?php foreach ($departments as $dept): ?>
                        <option value="<?= $dept['id'] ?>" <?= ($deptId == $dept['id']) ? 'selected' : '' ?>><?= escape($dept['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="col-md-3">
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
                <a href="index.php?view=students" class="btn btn-glass btn-glass-secondary" title="Clear Filters">
                    <i class="fas fa-undo"></i>
                </a>
            </div>
        </form>
    </div>

    <!-- Student Table Grid -->
    <div class="glass-card">
        <div class="glass-table-container">
            <table class="table-glass">
                <thead>
                    <tr>
                        <th style="width: 80px;">Photo</th>
                        <th>Student ID</th>
                        <th>Full Name</th>
                        <th>Department</th>
                        <th>Year</th>
                        <th>Attendance Photo</th>
                        <th style="text-align: right; width: 170px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($students)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-secondary py-5">
                                <i class="fas fa-user-slash d-block mb-2 style-2" style="font-size: 28px;"></i>
                                No students found. Click "Add Student" to create a new profile.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($students as $student): 
                            $hasProfilePhoto = !empty($student['photo']) && $student['photo'] !== 'uploads/profiles/default.png';
                            $photoUrl = !empty($student['photo']) ? 'public/' . $student['photo'] : 'public/uploads/profiles/default.png';
                        ?>
                            <tr id="student-row-<?= $student['id'] ?>">
                                <td>
                                    <img src="<?= $photoUrl ?>" alt="Profile" class="rounded shadow-sm border border-secondary" style="width:40px; height:40px; object-fit:cover;">
                                </td>
                                <td class="font-weight-bold text-white"><?= escape($student['student_id']) ?></td>
                                <td>
                                    <div>
                                        <a href="index.php?view=students&action=profile&id=<?= $student['id'] ?>" class="text-white hover-accent" style="font-weight: 500;"><?= escape($student['name']) ?></a>
                                        <div class="text-muted" style="font-size:11px;"><?= escape($student['email']) ?></div>
                                    </div>
                                </td>
                                <td><?= escape($student['department_name']) ?></td>
                                <td><?= escape($student['year']) ?></td>
                                <td>
                                    <?php if ($hasProfilePhoto): ?>
                                        <span class="badge bg-success rounded-pill px-2 py-1" style="font-size:11px;">
                                            <i class="fas fa-check-circle me-1"></i>Photo Ready
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark rounded-pill px-2 py-1" style="font-size:11px;">
                                            <i class="fas fa-image me-1"></i>No Photo
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align: right;">
                                    <div class="d-inline-flex gap-2">
                                        <!-- Profile View -->
                                        <a href="index.php?view=students&action=profile&id=<?= $student['id'] ?>" class="btn btn-sm btn-glass btn-glass-secondary" title="View Profile and Analytics">
                                            <i class="fas fa-user"></i>
                                        </a>

                                        <!-- Edit Details -->
                                        <a href="index.php?view=students&action=edit&id=<?= $student['id'] ?>" class="btn btn-sm btn-glass btn-glass-secondary" title="Edit Student">
                                            <i class="fas fa-edit"></i>
                                        </a>

                                        <!-- Delete Student -->
                                        <button class="btn btn-sm btn-glass btn-glass-danger" onclick="deleteStudent(<?= $student['id'] ?>, '<?= escape($student['name']) ?>')" title="Delete Student">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
async function deleteStudent(id, name) {
    if (!confirm(`Are you sure you want to delete student: "${name}"? This will also wipe out all their face scans and attendance history forever.`)) {
        return;
    }

    try {
        const response = await fetch('api/students.php?action=delete', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: JSON.stringify({ id: id })
        });
        
        const result = await response.json();
        
        if (result.success) {
            showToast(`${name}'s profile and face models removed.`, 'success');
            const row = document.getElementById(`student-row-${id}`);
            if (row) {
                row.style.opacity = '0';
                row.style.transition = 'opacity 0.4s';
                setTimeout(() => row.remove(), 400);
            }
        } else {
            showToast(result.message || 'Failed to delete student.', 'danger');
        }
    } catch(e) {
        console.error(e);
        showToast('Network error while deleting student.', 'danger');
    }
}
</script>
