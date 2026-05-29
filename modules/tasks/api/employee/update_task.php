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
$title = trim($_POST['title'] ?? '');
$description = trim($_POST['description'] ?? '');
$priority = $_POST['priority'] ?? 'medium';
$due_date = $_POST['due_date'] ?? null;

if (!$task_id || empty($title)) {
    echo json_encode(['success' => false, 'message' => 'Task ID and Title are required.']);
    exit;
}

try {
    // Security check: Only allow manager who created the task to update it
    $check = $pdo->prepare("SELECT 1 FROM tasks WHERE id = ? AND created_by = ? AND created_by_type = 'employee'");
    $check->execute([$task_id, $manager_id]);
    if (!$check->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized. You can only edit tasks you created.']);
        exit;
    }

    $stmt = $pdo->prepare("UPDATE tasks SET title = ?, description = ?, priority = ?, due_date = ? WHERE id = ?");
    $stmt->execute([$title, $description, $priority, $due_date ?: null, $task_id]);

    echo json_encode(['success' => true, 'message' => 'Task updated successfully.']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Failed to update task: ' . $e->getMessage()]);
}
?>
