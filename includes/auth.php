<?php
// includes/auth.php - Session management and access control
require_once __DIR__ . '/config.php';

if (session_status() === PHP_SESSION_NONE) {
    // SECURITY: Use secure session settings
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
        ini_set('session.cookie_secure', 1);
    }
    session_start();
}

function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']) && !empty($_SESSION['admin_id']);
}

function isEmployeeLoggedIn() {
    return isset($_SESSION['emp_id']) && !empty($_SESSION['emp_id']);
}

function isLoggedIn() {
    return isAdminLoggedIn() || isEmployeeLoggedIn();
}

function requireAdmin() {
    if (!isAdminLoggedIn()) {
        redirect('admin/login');
    }
}

function requireEmployee() {
    global $pdo;
    if (!isEmployeeLoggedIn()) {
        redirect('employee/login');
    }
    
    // Check if employee is still active
    $stmt = $pdo->prepare("SELECT status FROM employees WHERE id = ?");
    $stmt->execute([$_SESSION['emp_id']]);
    $status = $stmt->fetchColumn();
    
    if ($status !== 'Active') {
        session_destroy();
        redirect('employee/login?error=account_inactive');
    }
}

function requireLoggedIn() {
    if (isAdminLoggedIn()) return;
    if (isEmployeeLoggedIn()) {
        requireEmployee(); // This already handles the status check and redirect
    } else {
        redirect('login');
    }
}

function getAdminData() {
    return $_SESSION['admin'] ?? [];
}

function getEmployeeData() {
    return $_SESSION['employee'] ?? [];
}

function logout() {
    session_destroy();
    redirect('');
}

/**
 * Calculates available leaves based on carry-forward logic (1 day per month since joining)
 * @param int $emp_id
 * @return float
 */
function getAvailableLeaves($emp_id) {
    global $pdo;
    
    // Fetch Employee Joining Date
    $stmt = $pdo->prepare("SELECT join_date, created_at FROM employees WHERE id = ?");
    $stmt->execute([$emp_id]);
    $emp = $stmt->fetch();
    
    if (!$emp) return 0;
    
    // User requested to start carry-forward from May 2026 for existing employees.
    // For new employees joining after May 2026, it should start from their join date.
    $tracking_limit = new DateTime('2026-05-01');
    $join_date = new DateTime($emp['join_date'] ?: $emp['created_at']);
    
    // Effective Start Date = MAX(May 1st 2026, Join Date)
    $effective_start = ($join_date > $tracking_limit) ? $join_date : $tracking_limit;
    $current_date = new DateTime();
    
    if ($current_date < $effective_start) {
        return 0; // Joined in future
    }
    
    // 1. Calculate Total Earned (1 per month starting from effective_start)
    $interval = $effective_start->diff($current_date);
    $total_earned = ($interval->y * 12) + $interval->m + 1;
    
    // 2. Calculate Total Approved Paid Leaves used since effective_start
    $stmt = $pdo->prepare("SELECT SUM(paid_days) FROM leaves WHERE emp_id_fk = ? AND status = 'Approved' AND start_date >= ?");
    $stmt->execute([$emp_id, $effective_start->format('Y-m-d')]);
    $total_used = $stmt->fetchColumn() ?: 0;
    
    // 3. Result
    return max(0, (float)$total_earned - (float)$total_used);
}

function isManager() {
    if (!isEmployeeLoggedIn()) {
        return false;
    }
    global $pdo;
    $emp_id = (int)$_SESSION['emp_id'];

    $stmt = $pdo->prepare("SELECT is_manager, is_top_level, status FROM employees WHERE id = ?");
    $stmt->execute([$emp_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row || $row['status'] !== 'Active') {
        return false;
    }

    if ((int)$row['is_manager'] === 1 || (int)$row['is_top_level'] === 1) {
        return true;
    }

    $count_stmt = $pdo->prepare("SELECT COUNT(*) FROM employees WHERE reporting_manager_id = ? AND status = 'Active'");
    $count_stmt->execute([$emp_id]);
    return (int)$count_stmt->fetchColumn() > 0;
}

function getManagerReports($manager_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT id FROM employees WHERE reporting_manager_id = ? AND status = 'Active'");
    $stmt->execute([$manager_id]);
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

function getManagerReportCount($manager_id = null) {
    if ($manager_id === null) {
        $manager_id = (int)($_SESSION['emp_id'] ?? 0);
    }
    return count(getManagerReports($manager_id));
}

function isManagerOf($manager_id, $report_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM employees WHERE id = ? AND reporting_manager_id = ? AND status = 'Active'");
    $stmt->execute([$report_id, $manager_id]);
    return $stmt->fetchColumn() > 0;
}

function shouldShowManagerWelcome() {
    if (!isManager()) {
        return false;
    }
    global $pdo;
    $emp_id = (int)$_SESSION['emp_id'];
    try {
        $stmt = $pdo->prepare("SELECT manager_welcome_seen FROM employees WHERE id = ?");
        $stmt->execute([$emp_id]);
        return (int)$stmt->fetchColumn() === 0;
    } catch (Throwable $e) {
        return false;
    }
}

function dismissManagerWelcome() {
    if (!isEmployeeLoggedIn()) {
        return false;
    }
    global $pdo;
    $stmt = $pdo->prepare("UPDATE employees SET manager_welcome_seen = 1 WHERE id = ?");
    return $stmt->execute([(int)$_SESSION['emp_id']]);
}

function notifyManagerPromotion($employee_id, $employee_name = '') {
    $title = 'You are now a Manager';
    $message = 'Admin has assigned you as a reporting manager. You can manage Team Tasks, OKRs, Leaves, and Support Requests for employees assigned to you.';
    $link = 'modules/tasks/employee/manage_tasks';
    createNotification($employee_id, 'Employee', $title, $message, $link);
}

function getManagerSidebarCounts() {
    if (!isManager()) {
        return ['reports' => 0, 'pending_leaves' => 0, 'pending_requests' => 0];
    }
    global $pdo;
    $manager_id = (int)$_SESSION['emp_id'];

    $reports = getManagerReportCount($manager_id);

    $leave_stmt = $pdo->prepare("
        SELECT COUNT(*) FROM leaves l
        JOIN employees e ON l.emp_id_fk = e.id
        WHERE e.reporting_manager_id = ? AND e.status = 'Active' AND l.status = 'Pending'
    ");
    $leave_stmt->execute([$manager_id]);
    $pending_leaves = (int)$leave_stmt->fetchColumn();

    $req_stmt = $pdo->prepare("
        SELECT COUNT(*) FROM support_requests
        WHERE manager_id = ? AND status IN ('Pending', 'Close Requested')
    ");
    $req_stmt->execute([$manager_id]);
    $pending_requests = (int)$req_stmt->fetchColumn();

    return [
        'reports' => $reports,
        'pending_leaves' => $pending_leaves,
        'pending_requests' => $pending_requests,
    ];
}

/**
 * SECURITY: CSRF Protection
 */
function generateCsrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validateCsrfToken($token) {
    if (!isset($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

function csrfInput() {
    return '<input type="hidden" name="csrf_token" value="' . generateCsrfToken() . '">';
}

?>
