<?php
/**
 * Attendance Reports Panel
 * Supports Print, PDF, and Excel exports
 */

require_once __DIR__ . '/../../models/Attendance.php';
require_once __DIR__ . '/../../models/Department.php';

$attendanceModel = new Attendance($pdo);
$deptModel = new Department($pdo);

// 1. Fetch filter params
$reportType = $_GET['report_type'] ?? 'daily';
$date = $_GET['date'] ?? date('Y-m-d');
$month = $_GET['month'] ?? date('m');
$year = $_GET['year'] ?? date('Y');
$deptId = $_GET['department_id'] ?? '';
$studyYear = $_GET['study_year'] ?? '';

$filters = [
    'department_id' => $deptId,
    'year' => $studyYear
];

// 2. Load lists
$departments = $deptModel->getAll();
$reportData = [];
$pageTitle = 'Reports Panel';
$pageSubtitle = 'Generate, format, print, and export attendance records.';

if ($reportType === 'daily') {
    $reportData = $attendanceModel->getDailyAttendance($date, $filters);
    $reportTitle = "Daily Attendance Report - " . date('d F Y', strtotime($date));
} else {
    $reportData = $attendanceModel->getMonthlyAttendanceSummary($year, $month, $filters);
    $monthName = date('F', mktime(0, 0, 0, $month, 10));
    $reportTitle = "Monthly Attendance Summary - {$monthName} {$year}";
}
?>

<!-- PDF and Excel JS Exporters CDN Links -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.6.0/jspdf.plugin.autotable.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>

<div class="container-fluid p-0 animate-fade-in print-container">
    <!-- Filters Section (Hidden on Print) -->
    <div class="glass-card mb-4 py-3 d-print-none">
        <form method="GET" action="index.php" class="row g-3 align-items-end">
            <input type="hidden" name="view" value="reports">
            
            <!-- Report Type -->
            <div class="col-md-2">
                <label class="form-label-glass" for="report_type">Report Type</label>
                <select class="form-control-glass" id="report_type" name="report_type" onchange="toggleReportFilters(this.value)">
                    <option value="daily" <?= ($reportType === 'daily') ? 'selected' : '' ?>>Daily Report</option>
                    <option value="monthly" <?= ($reportType === 'monthly') ? 'selected' : '' ?>>Monthly Summary</option>
                </select>
            </div>

            <!-- Date Filter (Daily only) -->
            <div class="col-md-2" id="dateFilterCol" style="<?= ($reportType === 'monthly') ? 'display:none;' : '' ?>">
                <label class="form-label-glass" for="date">Date</label>
                <input type="date" class="form-control-glass" id="date" name="date" value="<?= escape($date) ?>">
            </div>

            <!-- Month Filter (Monthly only) -->
            <div class="col-md-2" id="monthFilterCol" style="<?= ($reportType === 'daily') ? 'display:none;' : '' ?>">
                <label class="form-label-glass" for="month">Month</label>
                <select class="form-control-glass" id="month" name="month">
                    <?php for ($m = 1; $m <= 12; $m++): 
                        $val = str_pad($m, 2, '0', STR_PAD_LEFT);
                    ?>
                        <option value="<?= $val ?>" <?= ($month == $val) ? 'selected' : '' ?>><?= date('F', mktime(0, 0, 0, $m, 10)) ?></option>
                    <?php endfor; ?>
                </select>
            </div>

            <!-- Year Filter (Monthly only) -->
            <div class="col-md-2" id="yearFilterCol" style="<?= ($reportType === 'daily') ? 'display:none;' : '' ?>">
                <label class="form-label-glass" for="year">Year</label>
                <select class="form-control-glass" id="year" name="year">
                    <?php for ($y = date('Y'); $y >= date('Y') - 5; $y--): ?>
                        <option value="<?= $y ?>" <?= ($year == $y) ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
            </div>

            <!-- Department -->
            <div class="col-md-2">
                <label class="form-label-glass" for="department_id">Department</label>
                <select class="form-control-glass" id="department_id" name="department_id">
                    <option value="">All Departments</option>
                    <?php foreach ($departments as $dept): ?>
                        <option value="<?= $dept['id'] ?>" <?= ($deptId == $dept['id']) ? 'selected' : '' ?>><?= escape($dept['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Year of Study -->
            <div class="col-md-2">
                <label class="form-label-glass" for="study_year">Study Year</label>
                <select class="form-control-glass" id="study_year" name="study_year">
                    <option value="">All Years</option>
                    <option value="1st Year" <?= ($studyYear === '1st Year') ? 'selected' : '' ?>>1st Year</option>
                    <option value="2nd Year" <?= ($studyYear === '2nd Year') ? 'selected' : '' ?>>2nd Year</option>
                    <option value="3rd Year" <?= ($studyYear === '3rd Year') ? 'selected' : '' ?>>3rd Year</option>
                    <option value="4th Year" <?= ($studyYear === '4th Year') ? 'selected' : '' ?>>4th Year</option>
                    <option value="M.Sc 1st Year" <?= ($studyYear === 'M.Sc 1st Year') ? 'selected' : '' ?>>M.Sc 1st Year</option>
                    <option value="M.Sc 2nd Year" <?= ($studyYear === 'M.Sc 2nd Year') ? 'selected' : '' ?>>M.Sc 2nd Year</option>
                </select>
            </div>

            <!-- Filter Buttons -->
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-glass btn-glass-primary w-100 justify-content-center">
                    Filter
                </button>
            </div>
        </form>
    </div>

    <!-- Printable Report Document Container -->
    <div class="glass-card p-4 rounded shadow-md border" id="printableReportArea" style="background: var(--card-bg); border-color: var(--border-color);">
        <!-- Document Print Header (Only visible when printing or in export outputs) -->
        <div class="report-header mb-4 text-center">
            <h3 class="text-white mb-1" style="font-family: 'Outfit';"><?= SITE_NAME ?></h3>
            <h5 class="text-primary font-weight-bold mb-2" id="reportHeadingTitle"><?= escape($reportTitle) ?></h5>
            <p class="text-secondary m-0" style="font-size:12px;">Generated by System Administrator on <?= date('d M Y, h:i A') ?></p>
            <hr class="my-3" style="border-color: var(--border-color);">
        </div>

        <div class="glass-table-container">
            <table class="table-glass" id="reportTable">
                <thead>
                    <?php if ($reportType === 'daily'): ?>
                        <tr>
                            <th>Roll Number</th>
                            <th>Student Name</th>
                            <th>Department</th>
                            <th>Study Year</th>
                            <th>Checkin Time</th>
                            <th>Method</th>
                            <th>Status</th>
                        </tr>
                    <?php else: ?>
                        <tr>
                            <th>Roll Number</th>
                            <th>Student Name</th>
                            <th>Department</th>
                            <th>Study Year</th>
                            <th>Present Days</th>
                            <th>Late Days</th>
                            <th>Absent Days</th>
                            <th>Attendance Rate</th>
                        </tr>
                    <?php endif; ?>
                </thead>
                <tbody>
                    <?php if (empty($reportData)): ?>
                        <tr>
                            <td colspan="<?= ($reportType === 'daily') ? 7 : 8 ?>" class="text-center text-secondary py-5">
                                No records matched the specified filters.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($reportData as $row): ?>
                            <?php if ($reportType === 'daily'): 
                                $status = $row['status'] ?: 'absent';
                            ?>
                                <tr>
                                    <td class="font-weight-bold text-white"><?= escape($row['roll_number']) ?></td>
                                    <td><?= escape($row['student_name']) ?></td>
                                    <td><?= escape($row['department_name']) ?></td>
                                    <td><?= escape($row['year']) ?></td>
                                    <td><?= $row['attendance_time'] ? date('h:i A', strtotime($row['attendance_time'])) : '-' ?></td>
                                    <td>
                                        <span class="text-secondary" style="font-size:12px;">
                                            <?= !$row['status'] ? '-' : (($row['marked_by'] === 'system') ? 'Scanner' : 'Admin') ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge-glass badge-glass-<?= strtolower($status) ?>">
                                            <?= ucfirst($status) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php else: 
                                // Calculate rate
                                $totalDays = $row['present_days'] + $row['late_days'] + $row['absent_days'];
                                $attended = $row['present_days'] + $row['late_days'];
                                $rate = $totalDays > 0 ? round(($attended / $totalDays) * 100, 1) : 0;
                            ?>
                                <tr>
                                    <td class="font-weight-bold text-white"><?= escape($row['roll_number']) ?></td>
                                    <td><?= escape($row['student_name']) ?></td>
                                    <td><?= escape($row['department_name']) ?></td>
                                    <td><?= escape($row['year']) ?></td>
                                    <td class="text-success font-weight-bold"><?= $row['present_days'] ?></td>
                                    <td class="text-warning font-weight-bold"><?= $row['late_days'] ?></td>
                                    <td class="text-danger font-weight-bold"><?= $row['absent_days'] ?></td>
                                    <td class="font-weight-bold <?= ($rate < 75) ? 'text-danger' : 'text-info' ?>"><?= $rate ?>%</td>
                                </tr>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
/* CSS Media Query for browser native print configuration */
@media print {
    body {
        background: #ffffff !important;
        color: #000000 !important;
    }
    
    .sidebar, .top-navbar, .d-print-none, #toastContainer {
        display: none !important;
    }
    
    .main-wrapper {
        margin-left: 0 !important;
        height: auto !important;
        overflow-y: visible !important;
    }
    
    .content-body {
        padding: 0 !important;
    }
    
    .print-container {
        width: 100% !important;
    }

    #printableReportArea {
        border: none !important;
        box-shadow: none !important;
        background: #ffffff !important;
        padding: 0 !important;
        color: #000000 !important;
    }

    .report-header h3 {
        color: #000000 !important;
    }
    
    .table-glass {
        color: #000000 !important;
    }
    
    .table-glass th {
        background: #f1f5f9 !important;
        color: #0f172a !important;
        border-bottom: 2px solid #cbd5e1 !important;
    }
    
    .table-glass td {
        border-bottom: 1px solid #e2e8f0 !important;
        color: #334155 !important;
    }
    
    .badge-glass {
        border: none !important;
        padding: 0 !important;
        background: transparent !important;
        color: #000000 !important;
        font-weight: bold !important;
    }
    
    .text-white {
        color: #000000 !important;
    }
}
</style>

<script>
/**
 * Handles filtering visibility selectors
 */
function toggleReportFilters(type) {
    const dailyCol = document.getElementById('dateFilterCol');
    const monthCol = document.getElementById('monthFilterCol');
    const yearCol = document.getElementById('yearFilterCol');
    
    if (type === 'daily') {
        dailyCol.style.display = 'block';
        monthCol.style.display = 'none';
        yearCol.style.display = 'none';
    } else {
        dailyCol.style.display = 'none';
        monthCol.style.display = 'block';
        yearCol.style.display = 'block';
    }
}

/**
 * Dynamic Client-side Excel Exporter using SheetJS
 */
function exportToExcel() {
    const table = document.getElementById('reportTable');
    if (!table) return;
    
    const title = document.getElementById('reportHeadingTitle').innerText;
    
    // Create new workbook sheet
    const wb = XLSX.utils.book_new();
    const ws = XLSX.utils.table_to_sheet(table);
    
    XLSX.utils.book_append_sheet(wb, ws, "Attendance Report");
    
    // File download trigger
    const cleanFileName = title.replace(/[^a-z0-9]/gi, '_').toLowerCase();
    XLSX.writeFile(wb, `${cleanFileName}.xlsx`);
    showToast("Report spreadsheet generated and downloading.", "success");
}

/**
 * Dynamic Client-side PDF Exporter using jsPDF
 */
async function exportToPDF() {
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF('p', 'pt', 'a4'); // portrait, points, A4 size
    
    const title = document.getElementById('reportHeadingTitle').innerText;
    
    // Header texts
    doc.setFontSize(18);
    doc.setTextColor(15, 23, 42); // slate-900
    doc.text("Smart Attendance System", 40, 45);
    
    doc.setFontSize(12);
    doc.setTextColor(99, 102, 241); // indigo-500
    doc.text(title, 40, 65);
    
    doc.setFontSize(8);
    doc.setTextColor(148, 163, 184); // slate-400
    doc.text(`Generated: ${new Date().toLocaleString()}`, 40, 80);
    
    // Draw table
    doc.autoTable({
        html: '#reportTable',
        startY: 95,
        theme: 'striped',
        headStyles: { fillColor: [79, 70, 229] }, // Accent theme color
        styles: { fontSize: 9, cellPadding: 6 },
        didParseCell: function (data) {
            // Clean up html styling tags if present in export data
            if (data.cell.section === 'body') {
                data.cell.text[0] = data.cell.text[0].trim();
            }
        }
    });
    
    const cleanFileName = title.replace(/[^a-z0-9]/gi, '_').toLowerCase();
    doc.save(`${cleanFileName}.pdf`);
    showToast("Report document generated and downloading.", "success");
}
</script>
