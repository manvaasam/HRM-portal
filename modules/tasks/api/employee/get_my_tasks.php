<?php
require_once '../../../../includes/db.php';
require_once '../../../../includes/auth.php';

header('Content-Type: application/json');

if (!isEmployeeLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$employee_id = $_SESSION['emp_id'];

try {
    $stmt = $pdo->prepare("
        SELECT 
            t.id as task_id, t.title, t.description, t.priority, t.due_date, t.created_at,
            ta.status as my_status, ta.updated_at
        FROM tasks t
        JOIN task_assignments ta ON t.id = ta.task_id
        WHERE ta.employee_id = ?
        ORDER BY t.due_date ASC, t.created_at DESC
    ");
    $stmt->execute([$employee_id]);
    $tasks = $stmt->fetchAll();

    echo json_encode(['success' => true, 'tasks' => $tasks]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Failed to fetch tasks: ' . $e->getMessage()]);
}
?>
