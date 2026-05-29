<?php
require_once '../../../../includes/db.php';
require_once '../../../../includes/auth.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$task_id = $_GET['task_id'] ?? 0;

if (!$task_id) {
    echo json_encode(['success' => false, 'message' => 'Task ID is required.']);
    exit;
}

$is_admin = isAdminLoggedIn();
$user_id = $is_admin ? $_SESSION['admin_id'] : $_SESSION['emp_id'];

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
        $check_stmt->execute([$task_id, $user_id, $task_id, $user_id, $task_id, $user_id]);
        if (!$check_stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Access denied. You are not authorized to view comments for this task.']);
            exit;
        }
    }

    $stmt = $pdo->prepare("
        SELECT 
            tc.id, tc.message, tc.created_at, tc.is_admin, tc.sender_id,
            CASE 
                WHEN tc.is_admin = 1 THEN a.full_name
                ELSE CONCAT(e.first_name, ' ', e.last_name)
            END as sender_name
        FROM task_comments tc
        LEFT JOIN admins a ON tc.sender_id = a.id AND tc.is_admin = 1
        LEFT JOIN employees e ON tc.sender_id = e.id AND tc.is_admin = 0
        WHERE tc.task_id = ?
        ORDER BY tc.created_at ASC
    ");
    $stmt->execute([$task_id]);
    $comments = $stmt->fetchAll();

    echo json_encode(['success' => true, 'comments' => $comments, 'current_user_id' => $user_id, 'is_admin' => $is_admin]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Failed to fetch comments: ' . $e->getMessage()]);
}
?>
