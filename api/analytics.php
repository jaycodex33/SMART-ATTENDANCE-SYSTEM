<?php
/**
 * Analytics API Endpoint
 * Provides JSON feeds for Chart.js charts on the Dashboard
 */

header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Attendance.php';

// Authenticate session
if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit();
}

$attendanceModel = new Attendance($pdo);
$action = $_GET['action'] ?? '';

// 1. GET METRICS SUMMARY (cards data)
if ($action === 'summary') {
    try {
        $summary = $attendanceModel->getAnalyticsSummary();
        echo json_encode(['success' => true, 'data' => $summary]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
    exit();
}

// 2. GET CHART DATA (Weekly trend & Department distribution)
if ($action === 'charts') {
    try {
        // Fetch weekly trend data
        $weeklyTrend = $attendanceModel->getWeeklyTrend();
        
        // Fetch department present data
        $deptData = $attendanceModel->getDepartmentAttendance();
        
        // Process weekly trend
        $weeklyLabels = [];
        $weeklyValues = [];
        foreach ($weeklyTrend as $day) {
            $weeklyLabels[] = $day['day'] . ' (' . date('d M', strtotime($day['date'])) . ')';
            $weeklyValues[] = $day['count'];
        }
        
        // Process department distribution
        $deptLabels = [];
        $deptValues = [];
        foreach ($deptData as $dept) {
            $deptLabels[] = $dept['department_name'];
            $deptValues[] = (int) $dept['present_count'];
        }
        
        echo json_encode([
            'success' => true,
            'weekly' => [
                'labels' => $weeklyLabels,
                'data' => $weeklyValues
            ],
            'department' => [
                'labels' => $deptLabels,
                'data' => $deptValues
            ]
        ]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
    exit();
}

// Invalid action
http_response_code(400);
echo json_encode(['success' => false, 'message' => 'Invalid action.']);
