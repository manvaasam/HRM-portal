<?php
require_once '../../../../includes/db.php';
require_once '../../../../includes/auth.php';

header('Content-Type: application/json');

if (!isEmployeeLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$employee_id = $_SESSION['emp_id'];
$task_id = $_POST['task_id'] ?? 0;
$status = $_POST['status'] ?? '';

// Employees can set their task to completed
$valid_statuses = ['pending', 'in_progress', 'completed'];

if (!$task_id || !in_array($status, $valid_statuses)) {
    echo json_encode(['success' => false, 'message' => 'Invalid task or status. Only Pending, In Progress, or Completed allowed.']);
    exit;
}

// Double-lock: check current status — if already completed, block update
$check = $pdo->prepare("SELECT status FROM task_assignments WHERE task_id = ? AND employee_id = ?");
$check->execute([$task_id, $employee_id]);
$current = $check->fetch();

if (!$current) {
    echo json_encode(['success' => false, 'message' => 'Task not assigned to you.']);
    exit;
}

if ($current['status'] === 'completed') {
    echo json_encode(['success' => false, 'message' => 'Task already completed. Only admin can change this.']);
    exit;
}

try {
    $stmt = $pdo->prepare("UPDATE task_assignments SET status = ?, updated_at = NOW() WHERE task_id = ? AND employee_id = ?");
    $stmt->execute([$status, $task_id, $employee_id]);

    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'Status updated successfully.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'No changes made or task not assigned to you.']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Failed to update status: ' . $e->getMessage()]);
}
?>
