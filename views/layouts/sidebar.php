<?php
/**
 * Global Collapsible Sidebar Navigation Layout
 */
$currentView = $_GET['view'] ?? 'dashboard';
$currentAction = $_GET['action'] ?? '';
?>
<aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <i class="fas fa-fingerprint"></i>
        <h5>Smart Attendance</h5>
    </div>
    
    <ul class="sidebar-nav">
        <!-- Dashboard Link -->
        <li class="sidebar-nav-item <?= ($currentView === 'dashboard') ? 'active' : '' ?>">
            <a href="index.php?view=dashboard" class="sidebar-nav-link">
                <i class="fas fa-chart-line"></i>
                <span>Dashboard</span>
            </a>
        </li>
        
        <!-- Students Roster Link -->
        <li class="sidebar-nav-item <?= ($currentView === 'students') ? 'active' : '' ?>">
            <a href="index.php?view=students" class="sidebar-nav-link">
                <i class="fas fa-user-graduate"></i>
                <span>Student Details</span>
            </a>
        </li>
        
        <!-- Camera Scan terminal Link -->
        <li class="sidebar-nav-item <?= ($currentView === 'attendance' && $currentAction === 'scan') ? 'active' : '' ?>">
            <a href="index.php?view=attendance&action=scan" class="sidebar-nav-link">
                <i class="fas fa-video"></i>
                <span>Face Scanner</span>
            </a>
        </li>
        
        <!-- Attendance Records Link -->
        <li class="sidebar-nav-item <?= ($currentView === 'attendance' && $currentAction !== 'scan') ? 'active' : '' ?>">
            <a href="index.php?view=attendance" class="sidebar-nav-link">
                <i class="fas fa-calendar-check"></i>
                <span>Attendance Logs</span>
            </a>
        </li>
        
        <!-- Reports panel Link -->
        <li class="sidebar-nav-item <?= ($currentView === 'reports') ? 'active' : '' ?>">
            <a href="index.php?view=reports" class="sidebar-nav-link">
                <i class="fas fa-file-invoice"></i>
                <span>Reports Panel</span>
            </a>
        </li>
    </ul>
    
    <div class="sidebar-footer">
        <div class="admin-details mb-3" style="font-size: 12px; color: #64748b;">
            <p class="m-0 text-white font-weight-bold"><?= escape($_SESSION['admin_username'] ?? 'admin') ?></p>
            <p class="m-0 text-muted" style="font-size:10px;">ID: #00<?= escape($_SESSION['admin_id'] ?? '1') ?></p>
        </div>
        <a href="api/auth.php?action=logout" class="sidebar-nav-link btn btn-danger text-white w-100 justify-content-center p-2" style="background: var(--danger); border: none;">
            <i class="fas fa-sign-out-alt"></i>
            <span>Log Out</span>
        </a>
    </div>
</aside>
