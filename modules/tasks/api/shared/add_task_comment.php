<?php
require_once '../../../../includes/db.php';
require_once '../../../../includes/auth.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$task_id = $_POST['task_id'] ?? 0;
$message = trim($_POST['message'] ?? '');

if (!$task_id || empty($message)) {
    echo json_encode(['success' => false, 'message' => 'Task ID and message are required.']);
    exit;
}

$is_admin = isAdminLoggedIn();
$sender_id = $is_admin ? $_SESSION['admin_id'] : $_SESSION['emp_id'];

try {
    // If not admin, verify the employee is assigned to this task, or created it, or is the manager of someone assigned to it
    if (!$is_admin) {
        $check_stmt = $pdo->prepare("
            SELECT 1 FROM task_assignments ta 
            WHERE ta.task_id = ? AND ta.employee_id = ?
            UNION
            SELECT 1 FROM tasks t 
            WHERE t.id = ? AND t.created_by = ? AND t.created_by_type = 'employee'
            UNION
            SELECT 1 FROM task_assignments ta
            JOIN employees e ON ta.employee_id = e.id
            WHERE ta.task_id = ? AND e.reporting_manager_id = ? AND e.status = 'Active'
        ");
        $check_stmt->execute([$task_id, $sender_id, $task_id, $sender_id, $task_id, $sender_id]);
        if (!$check_stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Access denied. You are not authorized to post comments to this task.']);
            exit;
        }
    }

    $stmt = $pdo->prepare("INSERT INTO task_comments (task_id, sender_id, is_admin, message) VALUES (?, ?, ?, ?)");
    $stmt->execute([$task_id, $sender_id, $is_admin ? 1 : 0, $message]);

    echo json_encode(['success' => true, 'message' => 'Comment added successfully.']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Failed to add comment: ' . $e->getMessage()]);
}
?>
