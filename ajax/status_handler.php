<?php
// ajax/status_handler.php
require_once '../includes/db.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $status = $_POST['status'] ?? '';
    $allowed = ['Active', 'Away', 'Offline', 'In Meeting', 'Busy'];

    if (!in_array($status, $allowed)) {
        echo json_encode(['success' => false, 'message' => 'Invalid status']);
        exit;
    }

    $old_status = '';
    $status_changed_at = '';
    
    if (isAdminLoggedIn()) {
        $admin_id = $_SESSION['admin_id'];
        $stmt = $pdo->prepare("SELECT current_status, status_changed_at FROM admins WHERE id = ?");
        $stmt->execute([$admin_id]);
        $adm = $stmt->fetch();
        $old_status = $adm['current_status'] ?? 'Offline';
        $status_changed_at = $adm['status_changed_at'] ?? date('Y-m-d H:i:s');

        $stmt = $pdo->prepare("UPDATE admins SET current_status = ?, status_changed_at = CURRENT_TIMESTAMP WHERE id = ?");
        $stmt->execute([$status, $admin_id]);
    } else {
        $emp_id = $_SESSION['emp_id'];
        $stmt = $pdo->prepare("SELECT current_status, status_changed_at FROM employees WHERE id = ?");
        $stmt->execute([$emp_id]);
        $row = $stmt->fetch();
        $old_status = $row['current_status'] ?? 'Offline';
        $status_changed_at = $row['status_changed_at'] ?? date('Y-m-d H:i:s');

        // IF switching FROM an INACTIVE status TO something ACTIVE, calculate the gain in idle time
        if (in_array($old_status, ['Away', 'Offline']) && !in_array($status, ['Away', 'Offline'])) {
            $start = strtotime($status_changed_at);
            $end = time();
            $diff_mins = floor(($end - $start) / 60);
            
            if ($diff_mins > 0) {
                // Update today's attendance idle_minutes
                $pdo->prepare("UPDATE attendance SET idle_minutes = idle_minutes + ? WHERE emp_id_fk = ? AND date = CURDATE() AND clock_out IS NULL")
                    ->execute([$diff_mins, $emp_id]);
            }
        }

        $stmt = $pdo->prepare("UPDATE employees SET current_status = ?, status_changed_at = CURRENT_TIMESTAMP WHERE id = ?");
        $stmt->execute([$status, $emp_id]);
    }

    echo json_encode(['success' => true, 'message' => 'Status updated to ' . $status]);
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}
