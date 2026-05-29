<?php
require_once '../../../../includes/db.php';
require_once '../../../../includes/auth.php';

header('Content-Type: application/json');

if (!isEmployeeLoggedIn() || !isManager()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$manager_id = $_SESSION['emp_id'];
$task_id = intval($_POST['task_id'] ?? 0);

if (!$task_id) {
    echo json_encode(['success' => false, 'message' => 'Task ID is required.']);
    exit;
}

try {
    // Security check: Only allow manager who created the task to delete it
    $check = $pdo->prepare("SELECT 1 FROM tasks WHERE id = ? AND created_by = ? AND created_by_type = 'employee'");
    $check->execute([$task_id, $manager_id]);
    if (!$check->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized. You can only delete tasks you created.']);
        exit;
    }

    $pdo->beginTransaction();

    // Delete comments
    $stmt1 = $pdo->prepare("DELETE FROM task_comments WHERE task_id = ?");
    $stmt1->execute([$task_id]);

    // Delete assignments
    $stmt2 = $pdo->prepare("DELETE FROM task_assignments WHERE task_id = ?");
    $stmt2->execute([$task_id]);

    // Delete task
    $stmt3 = $pdo->prepare("DELETE FROM tasks WHERE id = ?");
    $stmt3->execute([$task_id]);

    $pdo->commit();
    echo json_encode(['success' => true, 'message' => 'Task deleted successfully.']);
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => 'Failed to delete task: ' . $e->getMessage()]);
}
?>
