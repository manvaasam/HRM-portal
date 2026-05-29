<?php
// includes/sidebar.php - Reusable sidebar for admin & employee panel
?>
<aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <div class="brand-logo">
            <img src="<?= url('assets/images/manvaasam.jpeg') ?>" alt="Manvaasam Logo">
            <div class="brand-text">
                <h2>Manvaasam</h2>
                <p class="brand-subtitle">HRM PORTAL</p>
            </div>
        </div>
        <div id="sidebarToggle" class="sidebar-toggle-btn" onclick="toggleSidebar()">
            <i class="fas fa-bars"></i>
        </div>
    </div>

    <nav class="sidebar-nav">
        <?php 
        $uri = $_SERVER['REQUEST_URI'];
        $php_self = $_SERVER['PHP_SELF'];
        
        // Module detection for broad highlighting
        $is_sr_module = (strpos($uri, 'support_requests') !== false || strpos($php_self, 'support_requests') !== false);
        $is_okr_module = (strpos($uri, 'okr') !== false || strpos($php_self, 'okr') !== false);
        $is_task_module = (strpos($uri, 'tasks') !== false || strpos($php_self, 'tasks') !== false);
        $is_lms_module = (strpos($uri, 'lms') !== false || strpos($php_self, 'lms') !== false);
        $is_finance_module = (strpos($uri, 'finance') !== false || strpos($php_self, 'finance') !== false);
        $is_reim_module = (strpos($uri, 'reimbursement') !== false || strpos($php_self, 'reimbursement') !== false);

        // Fix: If admin is logged in, it should only be an "employee view" if we are NOT on an admin-accessible shared page
        $is_admin = isAdminLoggedIn();
        $is_employee_page = strpos($uri, '/employee/') !== false && !$is_admin;
        
        if ($is_admin): ?>
        <!-- Admin Menu -->
        <div class="nav-group">
            <p class="nav-group-label">MAIN</p>
            <ul class="sidebar-menu">
                <li>
                    <a href="<?= url('admin/dashboard') ?>" class="<?= isActivePage('admin/dashboard', 'modules') ?>">
                        <i class="fas fa-chart-pie"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li>
                    <a href="<?= url('admin/work_hours') ?>" class="<?= isActivePage('work_hours') ?>">
                        <i class="fas fa-stopwatch"></i>
                        <span>Team Work Hours</span>
                    </a>
                </li>
                <li>
                    <a href="<?= url('admin/process') ?>" class="<?= isActivePage('admin/process') ?>">
                        <i class="fas fa-project-diagram"></i>
                        <span>Process</span>
                    </a>
                </li>

                <li>
                    <a href="<?= url('modules/finance/admin/dashboard') ?>" class="<?= isActivePage('finance') ?>">
                        <i class="fas fa-wallet"></i>
                        <span>Sales/Finance</span>
                    </a>
                </li>
            </ul>
        </div>

        <div class="nav-group">
            <p class="nav-group-label">EMPLOYEES</p>
            <ul class="sidebar-menu">
                <li>
                    <a href="<?= url('admin/employees') ?>" class="<?= isActivePage('employees') ?>">
                        <i class="fas fa-users"></i>
                        <span>Employees</span>
                    </a>
                </li>
                <li>
                    <a href="<?= url('admin/departments') ?>" class="<?= isActivePage('departments') ?>">
                        <i class="fas fa-sitemap"></i>
                        <span>Departments</span>
                    </a>
                </li>
                <li>
                    <a href="<?= url('admin/documents') ?>" class="<?= isActivePage('documents') ?>">
                        <i class="fas fa-folder-open"></i>
                        <span>Documents</span>
                    </a>
                </li>
            </ul>
        </div>

        <div class="nav-group">
            <p class="nav-group-label">OPERATIONS</p>
            <ul class="sidebar-menu">
                <li>
                    <a href="<?= url('admin/projects') ?>" class="<?= isActivePage('admin/projects') ?>">
                        <i class="fas fa-briefcase"></i>
                        <span>Projects</span>
                    </a>
                </li>
                <li>
                    <a href="<?= url('modules/tasks/admin/tasks') ?>" class="<?= isActivePage('tasks') ?>">
                        <i class="fas fa-tasks"></i>
                        <span>Task Management</span>
                    </a>
                </li>
                <li>
                    <a href="<?= url('modules/okr/admin/objectives') ?>" class="<?= isActivePage('okr') ?>">
                        <i class="fas fa-bullseye"></i>
                        <span>Performance (OKR)</span>
                    </a>
                </li>
                <li>
                    <a href="<?= url('admin/attendance') ?>" class="<?= isActivePage('attendance') ?>">
                        <i class="fas fa-calendar-check"></i>
                        <span>Attendance</span>
                    </a>
                </li>
                <li>
                    <a href="<?= url('admin/leaves') ?>" class="<?= isActivePage('leaves') ?>">
                        <i class="fas fa-plane-departure"></i>
                        <span>Leave Requests</span>
                        <?php
                        global $pdo;
                        $pending = $pdo->query("SELECT COUNT(*) FROM leaves WHERE status='Pending'")->fetchColumn();
                        if ($pending > 0): ?>
                        <span class="badge-count"><?= $pending ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li>
                    <a href="<?= url('admin/shifts') ?>" class="<?= isActivePage('shifts') ?>">
                        <i class="fas fa-clock"></i>
                        <span>Shift Management</span>
                    </a>
                </li>
                <li>
                    <a href="<?= url('admin/holidays') ?>" class="<?= isActivePage('holidays') ?>">
                        <i class="fas fa-umbrella-beach"></i>
                        <span>Holidays</span>
                    </a>
                </li>
                <li>
                    <a href="<?= url('admin/leave_types') ?>" class="<?= isActivePage('leave_types') ?>">
                        <i class="fas fa-cog"></i>
                        <span>Leave Types</span>
                    </a>
                </li>
                <li>
                    <a href="<?= url('admin/assets') ?>" class="<?= isActivePage('assets') ?>">
                        <i class="fas fa-boxes-stacked"></i>
                        <span>Asset Management</span>
                    </a>
                </li>
                <li>
                    <a href="<?= url('modules/support_requests/admin/manage_requests') ?>" class="<?= isActivePage(['modules/support_requests/admin/manage_requests', 'modules/support_requests/shared/view_request']) ?>">
                        <i class="fas fa-headset"></i>
                        <span>Raise Request</span>
                    </a>
                </li>
                <li>
                    <a href="<?= url('modules/reimbursement/admin/index') ?>" class="<?= isActivePage('reimbursement') ?>">
                        <i class="fas fa-hand-holding-usd"></i>
                        <span>Reimbursements</span>
                    </a>
                </li>
                <li>
                    <a href="<?= url('admin/offboarding') ?>" class="<?= isActivePage('admin/offboarding') ?>">
                        <i class="fas fa-door-open"></i>
                        <span>Resignation Requests</span>
                    </a>
                </li>
            </ul>
        </div>

        <div class="nav-group">
            <p class="nav-group-label">LEARNING (LMS)</p>
            <ul class="sidebar-menu">
                <li>
                    <a href="<?= url('modules/lms/admin/manage_trainings') ?>" class="<?= isActivePage('manage_trainings') ?>">
                        <i class="fas fa-graduation-cap"></i>
                        <span>Manage Trainings</span>
                    </a>
                </li>
                <li>
                    <a href="<?= url('modules/lms/admin/reports') ?>" class="<?= isActivePage('lms/admin/reports') ?>">
                        <i class="fas fa-file-contract"></i>
                        <span>Training Reports</span>
                    </a>
                </li>
            </ul>
        </div>

        <div class="nav-group">
            <p class="nav-group-label">REPORTS</p>
            <ul class="sidebar-menu">
                <li>
                    <a href="<?= url('admin/reports') ?>" class="<?= isActivePage('admin/reports', 'lms/admin/reports') ?>">
                        <i class="fas fa-file-alt"></i>
                        <span>Reports</span>
                    </a>
                </li>
            </ul>
        </div>


<?php elseif (isEmployeeLoggedIn()): ?>
        <!-- Employee Menu -->
        <div class="nav-group">
            <p class="nav-group-label">MY PORTAL</p>
            <ul class="sidebar-menu">
                <li>
                    <a href="<?= url('employee/dashboard') ?>" class="<?= isActivePage('employee/dashboard') ?>">
                        <i class="fas fa-home"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li>
                    <a href="<?= url('employee/process') ?>" class="<?= isActivePage('employee/process') ?>">
                        <i class="fas fa-project-diagram"></i>
                        <span>Process</span>
                    </a>
                </li>
                <li>
                    <a href="<?= url('modules/okr/employee/my_objectives') ?>" class="<?= $is_okr_module ? 'active' : '' ?>">
                        <i class="fas fa-bullseye"></i>
                        <span>My OKRs</span>
                    </a>
                </li>
                <li>
                    <a href="<?= url('employee/profile') ?>" class="<?= isActivePage('profile') ?>">
                        <i class="fas fa-user-circle"></i>
                        <span>My Profile</span>
                    </a>
                </li>
                <li>
                    <a href="<?= url('employee/work_hours') ?>" class="<?= isActivePage('work_hours') ?>">
                        <i class="fas fa-stopwatch"></i>
                        <span>Team Work Hours</span>
                    </a>
                </li>
                <li>
                    <a href="<?= url('modules/tasks/employee/my_tasks') ?>" class="<?= $is_task_module ? 'active' : '' ?>">
                        <i class="fas fa-tasks"></i>
                        <span>My Tasks</span>
                    </a>
                </li>
                <li>
                    <a href="<?= url('employee/my_projects') ?>" class="<?= isActivePage('my_projects') ?>">
                        <i class="fas fa-briefcase"></i>
                        <span>My Projects</span>
                    </a>
                </li>
                
                <li>
                    <a href="<?= url('employee/attendance') ?>" class="<?= isActivePage('attendance') ?>">
                        <i class="fas fa-history"></i>
                        <span>My Attendance</span>
                    </a>
                </li>
                <li>
                    <a href="<?= url('employee/documents') ?>" class="<?= isActivePage('documents') ?>">
                        <i class="fas fa-file-invoice"></i>
                        <span>My Documents</span>
                    </a>
                </li>
                <li>
                    <a href="<?= url('modules/lms/employee/my_trainings') ?>" class="<?= $is_lms_module ? 'active' : '' ?>">
                        <i class="fas fa-book-reader"></i>
                        <span>My Trainings</span>
                    </a>
                </li>
                <li>
                    <a href="<?= url('employee/apply-leave') ?>" class="<?= isActivePage('apply-leave') ?>">
                        <i class="fas fa-paper-plane"></i>
                        <span>Apply Leave</span>
                    </a>
                </li>
                <li>
                    <a href="<?= url('employee/my_assets') ?>" class="<?= isActivePage('my_assets') ?>">
                        <i class="fas fa-laptop"></i>
                        <span>Asset & Support</span>
                    </a>
                </li>
                <li>
                    <a href="<?= url('modules/support_requests/employee/manage_requests') ?>" class="<?= ($is_sr_module && strpos($uri, 'team_requests') === false) ? 'active' : '' ?>">
                        <i class="fas fa-headset"></i>
                        <span>Support Requests</span>
                    </a>
                </li>
                <li>
                    <a href="<?= url('modules/reimbursement/employee/index') ?>" class="<?= $is_reim_module ? 'active' : '' ?>">
                        <i class="fas fa-hand-holding-usd"></i>
                        <span>My Reimbursements</span>
                    </a>
                </li>
                <li>
                    <a href="<?= url('employee/offboarding') ?>" class="<?= isActivePage('offboarding') ?>">
                        <i class="fas fa-door-open"></i>
                        <span>Leave Organization</span>
                    </a>
                </li>
                <li>
                    <a href="<?= url('employee/org_tree') ?>" class="<?= isActivePage('org_tree') ?>">
                        <i class="fas fa-sitemap"></i>
                        <span>Organization Tree</span>
                    </a>
                </li>
                <li>
                    <a href="<?= url('employee/holidays') ?>" class="<?= isActivePage('holidays') ?>">
                        <i class="fas fa-umbrella-beach"></i>
                        <span>Company Holidays</span>
                    </a>
                </li>

            </ul>
        </div>

        <?php if (isManager()):
            $mgr_counts = getManagerSidebarCounts();
            if (shouldShowManagerWelcome()) {
                dismissManagerWelcome();
            }
        ?>
        <div class="nav-group">
            <p class="nav-group-label">MANAGER PANEL</p>
            <ul class="sidebar-menu">
                <li>
                    <a href="<?= url('modules/tasks/employee/manage_tasks') ?>" class="<?= isActivePage('tasks/employee/manage_tasks') ?>">
                        <i class="fas fa-list-check"></i>
                        <span>Team Tasks</span>
                    </a>
                </li>
                <li>
                    <a href="<?= url('modules/okr/employee/manage_objectives') ?>" class="<?= isActivePage('okr/employee/manage_objectives') ?>">
                        <i class="fas fa-bullseye"></i>
                        <span>Team OKRs</span>
                    </a>
                </li>
                <li>
                    <a href="<?= url('employee/team-leaves') ?>" class="<?= isActivePage('employee/team-leaves') ?>">
                        <i class="fas fa-plane-departure"></i>
                        <span>Team Leaves</span>
                        <?php if ($mgr_counts['pending_leaves'] > 0): ?>
                        <span class="badge-count"><?= $mgr_counts['pending_leaves'] ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li>
                    <a href="<?= url('modules/support_requests/employee/team_requests') ?>" class="<?= ($is_sr_module && strpos($uri, 'team_requests') !== false) ? 'active' : '' ?>">
                        <i class="fas fa-headset"></i>
                        <span>Team Requests</span>
                        <?php if ($mgr_counts['pending_requests'] > 0): ?>
                        <span class="badge-count"><?= $mgr_counts['pending_requests'] ?></span>
                        <?php endif; ?>
                    </a>
                </li>
            </ul>
        </div>
        <?php endif; ?>

        <?php endif; ?>
    </nav>

    <div class="sidebar-footer">
        <?php if ($is_admin): ?>
        <a href="<?= url('admin/logout') ?>" class="logout-btn">
            <i class="fas fa-right-from-bracket"></i>
            <span>Logout Admin</span>
        </a>
        <?php else: ?>
        <a href="<?= url('employee/logout') ?>" class="logout-btn">
            <i class="fas fa-right-from-bracket"></i>
            <span>Logout</span>
        </a>
        <?php endif; ?>
    </div>
</aside>
